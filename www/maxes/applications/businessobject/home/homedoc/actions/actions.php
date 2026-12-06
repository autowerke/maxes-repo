<?php
require_once ("../../../eat.php");


class Dashboard{
    public static function getDocumentAttachments() {
        try {
            $payload = Super::getParam("getDocumentAttachments");
            $ownerId = (int)($payload["ownerid"] ?? 0);
            $ownerTable = trim($payload["ownertable"] ?? '');

            $fsname = ContextPath::getFullHostName();
            $origPath = $fsname . "/attachments/";

            $files = [];
            if ($ownerId > 0 && !empty($ownerTable)) {
                $fileSet = (new Set())->useTransactionManager()
                    ->MboSetRemote("fileinfo")
                    ->where("ownerid = ? AND ownertable = ?", $ownerId, $ownerTable)
                    ->MboRemote("filename, description, uploaddate, type, filesize")
                    ->getMboSet();

                while ($fileinfo = $fileSet->fetch()) {
                    $filename = trim($fileinfo["filename"] ?? '');
                    if (empty($filename)) continue;

                    $files[] = [
                        "filename"    => $filename,
                        "description" => trim($fileinfo["description"] ?? ''),
                        "uploaddate"  => trim($fileinfo["uploaddate"] ?? ''),
                        "type"        => trim($fileinfo["type"] ?? ''),
                        "filesize"    => trim($fileinfo["filesize"] ?? ''),
                        "fullpath"    => $origPath . $filename
                    ];
                }
            }

            Super::sendJsonResponse("success", "Attachments loaded", ["files" => $files]);
        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }
    public static function getOwnerTeamStackedDistribution() {
        try {
            $payload = Super::getParam("getOwnerTeamStackedDistribution");
            $year = $payload["year"] ?? date('Y');
            // Tangkap target tabel dari klik KPI Card (default ke 'procedures' jika kosong)
            $targetTable = trim($payload["target_table"] ?? 'procedures');

            // Validasi nama tabel untuk keamanan (mencegah SQL Injection)
            $allowedTables = ['procedures', 'workinstr', 'docform'];
            if (!in_array($targetTable, $allowedTables)) {
                $targetTable = 'procedures';
            }

            $set = new Set();
            $teamStatusMap = []; 

            // Query dinamis berdasarkan tabel yang diklik di KPI Card
            $rs = (new Set())->useTransactionManager()
                ->MboSetRemote($targetTable)
                ->where("YEAR(enterdate) = ?", $year)
                ->MboRemote("ownerteam, status, COUNT(*) as total")
                ->group("ownerteam, status")
                ->getMboSet();

            while ($row = $rs->fetch()) {
                $team = trim($row['ownerteam'] ?? '');
                if (empty($team)) $team = 'UNASSIGNED';

                $st = strtolower(trim($row['status'] ?? 'draft'));
                if ($st === 'active') {
                    $statusKey = 'active';
                } elseif ($st === 'inactive') {
                    $statusKey = 'inactive';
                } else {
                    $statusKey = 'in_progress';
                }

                $count = (int)($row['total'] ?? 0);

                if (!isset($teamStatusMap[$team])) {
                    $teamStatusMap[$team] = ["active" => 0, "inactive" => 0, "in_progress" => 0];
                }
                $teamStatusMap[$team][$statusKey] += $count;
            }

            // Urutkan berdasarkan total terbanyak (ambil top 8)
            uasort($teamStatusMap, function($a, $b) {
                $totalA = $a['active'] + $a['inactive'] + $a['in_progress'];
                $totalB = $b['active'] + $b['inactive'] + $b['in_progress'];
                return $totalB - $totalA;
            });
            
            $teamStatusMap = array_slice($teamStatusMap, 0, 8, true);

            $teams = array_keys($teamStatusMap);
            
            // --- TAMBAHAN: Ambil Deskripsi Tim dari tabel teamdecree ---
            $teamDescriptions = [];
            if (!empty($teams)) {
                // Filter out 'UNASSIGNED' untuk query lookup
                $validTeams = array_filter($teams, function($t) { return $t !== 'UNASSIGNED'; });
                
                if (!empty($validTeams)) {
                    $decreeSet = (new Set())->useTransactionManager()
                        ->MboSetRemote("teamdecree")
                        ->whereIn("teamdecreenum", $validTeams)
                        ->MboRemote("teamdecreenum, decreetitle, description")
                        ->getMboSet()
                        ->fetchData();

                    foreach ($decreeSet as $dec) {
                        $tNum = trim($dec['teamdecreenum']);
                        // Prioritaskan decreetitle, jika kosong ambil description, jika kosong fallback ke kode tim
                        $title = trim($dec['decreetitle'] ?? '');
                        if (empty($title)) {
                            $title = trim($dec['description'] ?? '');
                        }
                        if (!empty($title)) {
                            $teamDescriptions[$tNum] = $title;
                        }
                    }
                }
            }

            // Pastikan setiap tim punya mapping deskripsi (jika tidak ada di teamdecree, gunakan kodenya sendiri atau 'Unassigned Team')
            $formattedDescriptions = [];
            $activeCounts = [];
            $inactiveCounts = [];
            $inProgressCounts = [];

            foreach ($teams as $t) {
                $activeCounts[] = $teamStatusMap[$t]['active'];
                $inactiveCounts[] = $teamStatusMap[$t]['inactive'];
                $inProgressCounts[] = $teamStatusMap[$t]['in_progress'];
                
                // Set deskripsi: jika ada di database gunakan itu, jika UNASSIGNED beri keterangan
                if ($t === 'UNASSIGNED') {
                    $formattedDescriptions[$t] = 'Unassigned Team Resources';
                } else {
                    $formattedDescriptions[$t] = $teamDescriptions[$t] ?? ('Team ' . $t);
                }
            }

            Super::sendJsonResponse("success", "Owner team status distribution loaded", [
                "year" => $year,
                "target_table" => $targetTable,
                "teams" => $teams,
                "descriptions" => $formattedDescriptions, // <-- Dikirim ke frontend
                "series" => [
                    "active" => $activeCounts,
                    "inactive" => $inactiveCounts,
                    "in_progress" => $inProgressCounts
                ]
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }

    public static function getKpiSummaryByYear() {
        try {
            $payload = Super::getParam("getKpiSummaryByYear");
            $year = $payload["year"] ?? date('Y');

            $set = new Set();
            
            // Modifikasi: $statusCondition diset default menjadi NULL
            $getCountByYearAndStatus = function($tableName, $statusCondition = NULL) use ($set, $year) {
                $query = (new Set())->useTransactionManager()->MboSetRemote($tableName);
                
                // Cek apakah status condition diisi atau NULL
                if ($statusCondition === NULL) {
                    // Jika NULL, hitung semua record berdasarkan tahun enterdate saja
                    $query->where("YEAR(enterdate) = ?", $year);
                } elseif (is_array($statusCondition)) {
                    // Jika berupa array (misal: ['new', 'in_progress'])
                    $placeholders = implode(',', array_fill(0, count($statusCondition), '?'));
                    $params = array_merge([$year], $statusCondition);
                    $query->where("YEAR(enterdate) = ? AND status IN ($placeholders)", ...$params);
                } else {
                    // Jika berupa string tunggal (misal: 'active')
                    $query->where("YEAR(enterdate) = ? AND status = ?", $year, $statusCondition);
                }

                return $query->MboRemote("1")->getMboSet()->counts();
            };

            // 1. Contoh jika ingin menghitung SEMUA record procedures pada tahun tersebut (tanpa filter status)
            // $totalProcCount = $getCountByYearAndStatus("procedures", NULL);

            // Atau tetap menggunakan filter status sesuai kebutuhan KPI kartu di atas:
            $activeProcCount = $getCountByYearAndStatus("procedures", null);
            $activeWiCount   = $getCountByYearAndStatus("workinstr", null);
            $activeFormCount = $getCountByYearAndStatus("docform", null);
            $activeSkCount   = $getCountByYearAndStatus("teamdecree", null);
            $openTicketCount = $getCountByYearAndStatus("docticket", null);//["new", "in_progress"]

            Super::sendJsonResponse("success", "KPI summary by year loaded", [
                "year" => $year,
                "procedures_count" => $activeProcCount,
                "workinstr_count" => $activeWiCount,
                "docform_count" => $activeFormCount,
                "teamdecree_count" => $activeSkCount,
                "docticket_count" => $openTicketCount
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }
        
    public static function getCategoryAndStatusDistribution() {
        try {
            $payload = Super::getParam("getCategoryAndStatusDistribution");
            $selectedManual = trim($payload["manualnum"] ?? 'DEFAULT');

            $set = new Set();

            // 1. Tentukan manual default jika 'DEFAULT' atau kosong
            if ($selectedManual === 'DEFAULT' || empty($selectedManual)) {
                $activeManual = (new Set())->useTransactionManager()
                    ->MboSetRemote("integmanual")
                    ->where("status = ?", "active")
                    ->MboRemote("integmanualnum")
                    ->limit(1)
                    ->getMboSet()
                    ->fetch();
                if (!$activeManual) {
                    $activeManual = (new Set())->useTransactionManager()
                        ->MboSetRemote("integmanual")
                        ->MboRemote("integmanualnum")
                        ->limit(1)
                        ->getMboSet()
                        ->fetch();
                }
                $selectedManual = trim($activeManual['integmanualnum'] ?? '');
            }

            // 2. Ambil daftar proceduresnum yang terikat ke manual ini
            $itemSet = (new Set())->useTransactionManager()
                ->MboSetRemote("integmanualitem")
                ->where("integmanualnum = ?", $selectedManual)
                ->MboRemote("proceduresnum")
                ->getMboSet()
                ->fetchData();

            $procedureNums = array_filter(array_unique(array_column($itemSet, 'proceduresnum')));

            $categoryCounts = [];
            $statusCounts = [
                "active" => 0,
                "pending" => 0,
                "draft" => 0,
                "inactive" => 0
            ];

            if (!empty($procedureNums)) {
                // Ambil data kategori dari tabel procedures
                $procSet = (new Set())->useTransactionManager()
                    ->MboSetRemote("procedures")
                    ->whereIn("proceduresnum", $procedureNums)
                    ->MboRemote("category, status")
                    ->getMboSet()
                    ->fetchData();

                foreach ($procSet as $p) {
                    $cat = trim($p['category'] ?? 'UNASSIGNED');
                    $st  = strtolower(trim($p['status'] ?? 'draft'));

                    // Hitung kategori
                    if (!isset($categoryCounts[$cat])) {
                        $categoryCounts[$cat] = 0;
                    }
                    $categoryCounts[$cat]++;

                    // Hitung status
                    if (isset($statusCounts[$st])) {
                        $statusCounts[$st]++;
                    } else {
                        $statusCounts['draft']++; // Fallback
                    }
                }
            }

            // Format data kategori untuk ECharts Bar Chart
            $catLabels = array_keys($categoryCounts);
            $catValues = array_values($categoryCounts);

            // Format data status untuk ECharts Donut Chart
            $statusData = [
                ["value" => $statusCounts['active'], "name" => "Active", "itemStyle" => ["color" => "#36b37e"]],
                ["value" => $statusCounts['pending'], "name" => "Pending", "itemStyle" => ["color" => "#ffab00"]],
                ["value" => $statusCounts['draft'], "name" => "Draft", "itemStyle" => ["color" => "#5e6c84"]],
                ["value" => $statusCounts['inactive'], "name" => "Inactive", "itemStyle" => ["color" => "#0065ff"]]
            ];

            Super::sendJsonResponse("success", "Category and status distribution loaded", [
                "selected_manual" => $selectedManual,
                "categories" => [
                    "labels" => $catLabels,
                    "values" => $catValues
                ],
                "statuses" => $statusData
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }

    /**
     * Helper 1: Skema, Kolom DataTables, dan Metadata Query per Tabel
     * 
     * @param string $targetTable Nama tabel target
     * @return array Konfigurasi PK, kolom select, kolom DataTables, dan kolom tanggal
     */
    private static function getTableSchemaConfig($targetTable) {
        $schemas = [
            'procedures' => [
                'pk'        => 'proceduresid', // Diubah ke ID integer
                'select'    => 'proceduresid as recordid, "procedures" as ownertable, proceduresnum, docidentifier, docname, category, status, ownerteam, enterdate',
                'date_cols' => ['enterdate'],
                'columns'   => [
                    ["title" => "ID", "data" => "recordid", "visible" => false],       // Disembunyikan tapi ada datanya
                    ["title" => "Table", "data" => "ownertable", "visible" => false],   // Disembunyikan tapi ada datanya
                    ["title" => "Procedure Num", "data" => "proceduresnum"],
                    ["title" => "Doc Identifier", "data" => "docidentifier"],
                    ["title" => "Document Name", "data" => "docname"],
                    ["title" => "Category", "data" => "category"],
                    ["title" => "Status", "data" => "status"],
                    ["title" => "Owner Team", "data" => "ownerteam"],
                    ["title" => "Enter Date", "data" => "enterdate"]
                ]
            ],
            'workinstr' => [
                'pk'        => 'workinstrid',
                'select'    => 'workinstrid as recordid, "workinstr" as ownertable, workinstrnum, proceduresnum, docidentifier, workinstrname, category, status, ownerteam, enterdate',
                'date_cols' => ['enterdate'],
                'columns'   => [
                    ["title" => "ID", "data" => "recordid", "visible" => false],
                    ["title" => "Table", "data" => "ownertable", "visible" => false],
                    ["title" => "Work Instr Num", "data" => "workinstrnum"],
                    ["title" => "Parent Proc", "data" => "proceduresnum"],
                    ["title" => "Doc Identifier", "data" => "docidentifier"],
                    ["title" => "Work Instr Name", "data" => "workinstrname"],
                    ["title" => "Category", "data" => "category"],
                    ["title" => "Status", "data" => "status"],
                    ["title" => "Owner Team", "data" => "ownerteam"],
                    ["title" => "Enter Date", "data" => "enterdate"]
                ]
            ],
            'docform' => [
                'pk'        => 'docformid',
                'select'    => 'docformid as recordid, "docform" as ownertable, docformnum, workinstrnum, docformidentifier, docformname, category, status, ownerteam, enterdate',
                'date_cols' => ['enterdate'],
                'columns'   => [
                    ["title" => "ID", "data" => "recordid", "visible" => false],
                    ["title" => "Table", "data" => "ownertable", "visible" => false],
                    ["title" => "Doc Form Num", "data" => "docformnum"],
                    ["title" => "Parent WI", "data" => "workinstrnum"],
                    ["title" => "Doc Identifier", "data" => "docformidentifier"],
                    ["title" => "Doc Form Name", "data" => "docformname"],
                    ["title" => "Category", "data" => "category"],
                    ["title" => "Status", "data" => "status"],
                    ["title" => "Owner Team", "data" => "ownerteam"],
                    ["title" => "Enter Date", "data" => "enterdate"]
                ]
            ],
            'teamdecree' => [
                'pk'        => 'teamdecreeid',
                'select'    => 'teamdecreeid as recordid, "teamdecree" as ownertable, teamdecreenum, description, status, enterdate',
                'date_cols' => ['enterdate'],
                'columns'   => [
                    ["title" => "ID", "data" => "recordid", "visible" => false],
                    ["title" => "Table", "data" => "ownertable", "visible" => false],
                    ["title" => "SK Num", "data" => "teamdecreenum"],
                    ["title" => "SK Title / Description", "data" => "description"],
                    ["title" => "Status", "data" => "status"],
                    ["title" => "Enter Date", "data" => "enterdate"]
                ]
            ],
            'docticket' => [
                'pk'        => 'docticketid',
                'select'    => 'docticketid as recordid, "docticket" as ownertable, docticketnum, doctickettitle, priority, status, reportedby, reporteddate',
                'date_cols' => ['reporteddate'],
                'columns'   => [
                    ["title" => "ID", "data" => "recordid", "visible" => false],
                    ["title" => "Table", "data" => "ownertable", "visible" => false],
                    ["title" => "Ticket Num", "data" => "docticketnum"],
                    ["title" => "Title", "data" => "doctickettitle"],
                    ["title" => "Priority", "data" => "priority"],
                    ["title" => "Status", "data" => "status"],
                    ["title" => "Reported By", "data" => "reportedby"],
                    ["title" => "Reported Date", "data" => "reporteddate"]
                ]
            ],
            'integmanual' => [
                'pk'        => 'integmanualid',
                'select'    => 'integmanualid as recordid, "integmanual" as ownertable, integmanualnum, docidentifier, manualtitle, edition, status, enterdate',
                'date_cols' => ['enterdate'],
                'columns'   => [
                    ["title" => "ID", "data" => "recordid", "visible" => false],
                    ["title" => "Table", "data" => "ownertable", "visible" => false],
                    ["title" => "Manual Num", "data" => "integmanualnum"],
                    ["title" => "Doc Identifier", "data" => "docidentifier"],
                    ["title" => "Manual Title", "data" => "manualtitle"],
                    ["title" => "Edition", "data" => "edition"],
                    ["title" => "Status", "data" => "status"],
                    ["title" => "Enter Date", "data" => "enterdate"]
                ]
            ]
        ];

        return $schemas[$targetTable] ?? $schemas['procedures'];
    }
    /**
     * Helper 2: Query & Filter Builder Terpusat (Sinkron dengan Doc Type & Owner Team)
     */
    private static function buildTableQuery($targetTable, $config, $payload) {
        $nodeId       = trim($payload["nodeid"] ?? '');
        $manualNum    = trim($payload["manualnum"] ?? 'DEFAULT');
        $clickedTeam  = trim($payload["ownerteam"] ?? '');
        $statusFilter = trim($payload["status_filter"] ?? '');
        $year         = trim($payload["year"] ?? date('Y'));

        $query = (new Set())->useTransactionManager()->MboSetRemote($targetTable);

        // Helper filter status identik (active, inactive, in_progress)
        $applyStatus = function($q, $st) {
            if ($st === 'active') {
                $q->where("LOWER(status) = ?", "active");
            } elseif ($st === 'inactive') {
                $q->where("LOWER(status) = ?", "inactive");
            } elseif ($st === 'in_progress') {
                $q->where("(LOWER(status) NOT IN ('active', 'inactive') OR status IS NULL)");
            }
        };

        // ====================================================================
        // KASUS 1: KLIK DARI KNOWLEDGE GRAPH NODE (Spesifik 1 Dokumen)
        // ====================================================================
        if (!empty($nodeId)) {
            $query->where("{$config['pk']} = ?", $nodeId);

        // ====================================================================
        // KASUS 2: TABEL INTEGMANUAL
        // ====================================================================
        } elseif ($targetTable === 'integmanual') {
            $manualTarget = (!empty($manualNum) && $manualNum !== 'DEFAULT') ? $manualNum : '';
            if (empty($manualTarget)) {
                $activeManual = (new Set())->useTransactionManager()
                    ->MboSetRemote("integmanual")
                    ->where("status = ?", "active")
                    ->MboRemote("integmanualnum")
                    ->limit(1)
                    ->getMboSet()
                    ->fetch();
                $manualTarget = trim($activeManual['integmanualnum'] ?? '');
            }
            $query->where("integmanualnum = ?", $manualTarget);

        // ====================================================================
        // KASUS 3: KLIK DARI CHART "RECORDS BY OWNER TEAM"
        // ====================================================================
        } elseif (!empty($clickedTeam)) {
            if (!empty($year)) $query->where("YEAR(enterdate) = ?", $year);
            if ($clickedTeam === 'UNASSIGNED') {
                $query->where("(ownerteam IS NULL OR ownerteam = '' OR ownerteam = 'UNASSIGNED')");
            } else {
                $query->where("ownerteam = ?", $clickedTeam);
            }
            if (!empty($statusFilter)) $applyStatus($query, $statusFilter);

        // ====================================================================
        // KASUS 4: KLIK DARI CHART "RECORDS BY DOC TYPE" (Terikat ke Manual!)
        // ====================================================================
        } elseif (!empty($statusFilter) && in_array($targetTable, ['procedures', 'workinstr', 'docform'])) {
            // 1. Tentukan manual aktif
            if ($manualNum === 'DEFAULT' || empty($manualNum)) {
                $activeM = (new Set())->useTransactionManager()
                    ->MboSetRemote("integmanual")
                    ->where("status = ?", "active")
                    ->MboRemote("integmanualnum")
                    ->limit(1)
                    ->getMboSet()
                    ->fetch();
                $manualNum = trim($activeM['integmanualnum'] ?? '');
            }

            // 2. Ambil list proceduresnum yang terikat ke manual ini
            $itemSet = (new Set())->useTransactionManager()
                ->MboSetRemote("integmanualitem")
                ->where("integmanualnum = ?", $manualNum)
                ->MboRemote("proceduresnum")
                ->getMboSet()
                ->fetchData();
            $procNums = array_filter(array_unique(array_column($itemSet, 'proceduresnum')));

            if (empty($procNums)) {
                // Jika manual tidak punya relasi, kosongkan hasil
                $query->where("1 = 0");
            } else {
                if ($targetTable === 'procedures') {
                    $query->whereIn("proceduresnum", $procNums);
                } elseif ($targetTable === 'workinstr') {
                    $query->whereIn("proceduresnum", $procNums);
                } elseif ($targetTable === 'docform') {
                    // Cari WI yang menginduk ke prosedur manual ini
                    $wiSet = (new Set())->useTransactionManager()
                        ->MboSetRemote("workinstr")
                        ->whereIn("proceduresnum", $procNums)
                        ->MboRemote("workinstrnum")
                        ->getMboSet()
                        ->fetchData();
                    $wiNums = array_filter(array_unique(array_column($wiSet, 'workinstrnum')));

                    if (!empty($wiNums)) {
                        $query->whereIn("workinstrnum", $wiNums);
                    } else {
                        $query->where("1 = 0");
                    }
                }
                // Terapkan filter status yang diklik
                $applyStatus($query, $statusFilter);
            }

        // ====================================================================
        // KASUS 5: KLIK DARI KPI CARD / DEFAULT TAHUN
        // ====================================================================
        } else {
            if (!empty($year)) $query->where("YEAR(enterdate) = ?", $year);
            if (!empty($statusFilter)) $applyStatus($query, $statusFilter);
        }

        return $query->MboRemote($config['select'])->getMboSet();
    }
    /**
     * Helper 3: Formatter & Transformer Data Otomatis untuk DataTables
     * 
     * @param object $mboSet Hasil eksekusi query dari Helper 2
     * @param array $config Konfigurasi skema dari Helper 1
     * @return array Data baris yang siap dikonsumsi plugin DataTables
     */
   
    private static function formatTableRecords($mboSet, $config) {
        $records  = [];

        // DEFENSIVE CHECK: Jika query gagal / bernilai false / bukan object, kembalikan [] secara aman
        if (!$mboSet || !is_object($mboSet) || !method_exists($mboSet, 'fetch')) {
            return $records;
        }

        $columns  = $config['columns'] ?? [];
        $dateCols = $config['date_cols'] ?? [];

        while ($row = $mboSet->fetch()) {
            $formattedRow = [];

            foreach ($columns as $col) {
                $field = $col['data'];
                $val   = $row[$field] ?? null;

                if (in_array($field, $dateCols)) {
                    $formattedRow[$field] = (!empty($val) && strtotime($val)) 
                        ? date('Y-m-d', strtotime($val)) 
                        : '-';
                } else {
                    $cleanVal = trim((string)($val ?? ''));
                    $formattedRow[$field] = ($cleanVal !== '') ? $cleanVal : '-';
                }
            }

            $records[] = $formattedRow;
        }

        return $records;
    }
    public static function getFilteredDocumentTableData() {
        try {
            $payload = Super::getParam("getFilteredDocumentTableData") ?? [];

            // 1. Sanitasi & berikan default aman jika payload kosong / string kosong ""
            $rawDocType = trim($payload["doctype_filter"] ?? '');
            $allowedTables = ['procedures', 'workinstr', 'docform', 'teamdecree', 'docticket', 'integmanual'];
            
            // Jika kosong atau tidak valid, paksa default ke 'procedures'
            $targetTable = (!empty($rawDocType) && in_array($rawDocType, $allowedTables)) 
                ? $rawDocType 
                : 'procedures';

            // Defaultkan tahun jika tidak dikirim dari JS
            $rawYear = trim($payload["year"] ?? '');
            $payload["year"] = !empty($rawYear) ? $rawYear : '2026';

            // 2. Ambil konfigurasi skema tabel (Helper 1)
            $config = self::getTableSchemaConfig($targetTable);

            // 3. Bangun query dan eksekusi (Helper 2)
            $mboSet = self::buildTableQuery($targetTable, $config, $payload);

            // 4. Transformasi data (Helper 3)
            $records = self::formatTableRecords($mboSet, $config);

            // 5. Kirim response JSON bersih ke frontend
            Super::sendJsonResponse("success", "Table schema & data loaded", [
                "columns" => $config['columns'],
                "data"    => $records
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }
    
    public static function getDocumentTypeRecordsFiltered() {
        try {
            $payload = Super::getParam("getDocumentTypeRecordsFiltered");
            $selectedManual = trim($payload["manualnum"] ?? 'DEFAULT');

            if ($selectedManual === 'DEFAULT' || empty($selectedManual)) {
                $activeManual = (new Set())->useTransactionManager()
                    ->MboSetRemote("integmanual")
                    ->where("status = ?", "active")
                    ->MboRemote("integmanualnum")
                    ->limit(1)
                    ->getMboSet()
                    ->fetch();
                if (!$activeManual) {
                    $activeManual = (new Set())->useTransactionManager()
                        ->MboSetRemote("integmanual")
                        ->MboRemote("integmanualnum")
                        ->limit(1)
                        ->getMboSet()
                        ->fetch();
                }
                $selectedManual = trim($activeManual['integmanualnum'] ?? '');
            }

            $itemSet = (new Set())->useTransactionManager()
                ->MboSetRemote("integmanualitem")
                ->where("integmanualnum = ?", $selectedManual)
                ->MboRemote("proceduresnum")
                ->getMboSet()
                ->fetchData();

            $procedureNums = array_filter(array_unique(array_column($itemSet, 'proceduresnum')));

            if (empty($procedureNums)) {
                Super::sendJsonResponse("success", "Filtered records loaded", [
                    "procedures" => ["active" => 0, "inactive" => 0, "in_progress" => 0, "total" => 0],
                    "workinstr"  => ["active" => 0, "inactive" => 0, "in_progress" => 0, "total" => 0],
                    "docform"    => ["active" => 0, "inactive" => 0, "in_progress" => 0, "total" => 0]
                ]);
                return;
            }

            // Status 'revised', 'pending', 'draft', 'new' dikelompokkan ke in_progress_count
            $procStats = (new Set())->useTransactionManager()
                ->MboSetRemote("procedures")
                ->whereIn("proceduresnum", $procedureNums)
                ->MboRemote("
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
                    SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_count,
                    SUM(CASE WHEN status IN ('draft', 'pending', 'in_progress', 'new', 'revised') THEN 1 ELSE 0 END) as in_progress_count,
                    COUNT(*) as total_count
                ")
                ->getMboSet()
                ->fetch();

            $procedureData = [
                "active" => (int)($procStats['active_count'] ?? 0),
                "inactive" => (int)($procStats['inactive_count'] ?? 0),
                "in_progress" => (int)($procStats['in_progress_count'] ?? 0),
                "total" => (int)($procStats['total_count'] ?? 0)
            ];

            $wiSet = (new Set())->useTransactionManager()
                ->MboSetRemote("workinstr")
                ->whereIn("proceduresnum", $procedureNums)
                ->MboRemote("workinstrnum")
                ->getMboSet()
                ->fetchData();

            $wiNums = array_filter(array_unique(array_column($wiSet, 'workinstrnum')));

            $workInstrData = ["active" => 0, "inactive" => 0, "in_progress" => 0, "total" => 0];
            if (!empty($wiNums)) {
                $wiStats = (new Set())->useTransactionManager()
                    ->MboSetRemote("workinstr")
                    ->whereIn("workinstrnum", $wiNums)
                    ->MboRemote("
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
                        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_count,
                        SUM(CASE WHEN status IN ('draft', 'pending', 'in_progress', 'new', 'revised') THEN 1 ELSE 0 END) as in_progress_count,
                        COUNT(*) as total_count
                    ")
                    ->getMboSet()
                    ->fetch();

                $workInstrData = [
                    "active" => (int)($wiStats['active_count'] ?? 0),
                    "inactive" => (int)($wiStats['inactive_count'] ?? 0),
                    "in_progress" => (int)($wiStats['in_progress_count'] ?? 0),
                    "total" => (int)($wiStats['total_count'] ?? 0)
                ];
            }

            $docFormData = ["active" => 0, "inactive" => 0, "in_progress" => 0, "total" => 0];
            if (!empty($wiNums)) {
                $formSet = (new Set())->useTransactionManager()
                    ->MboSetRemote("docform")
                    ->whereIn("workinstrnum", $wiNums)
                    ->MboRemote("docformnum")
                    ->getMboSet()
                    ->fetchData();

                $formNums = array_filter(array_unique(array_column($formSet, 'docformnum')));

                if (!empty($formNums)) {
                    $formStats = (new Set())->useTransactionManager()
                        ->MboSetRemote("docform")
                        ->whereIn("docformnum", $formNums)
                        ->MboRemote("
                            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
                            SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_count,
                            SUM(CASE WHEN status IN ('draft', 'pending', 'in_progress', 'new', 'revised') THEN 1 ELSE 0 END) as in_progress_count,
                            COUNT(*) as total_count
                        ")
                        ->getMboSet()
                        ->fetch();

                    $docFormData = [
                        "active" => (int)($formStats['active_count'] ?? 0),
                        "inactive" => (int)($formStats['inactive_count'] ?? 0),
                        "in_progress" => (int)($formStats['in_progress_count'] ?? 0),
                        "total" => (int)($formStats['total_count'] ?? 0)
                    ];
                }
            }

            Super::sendJsonResponse("success", "Filtered document type records loaded", [
                "selected_manual" => $selectedManual,
                "procedures" => $procedureData,
                "workinstr"  => $workInstrData,
                "docform"    => $docFormData
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }
    
    public static function getFilteredKnowledgeGraph() {
        try {
            $payload = Super::getParam("getFilteredKnowledgeGraph");
            $selectedManual = trim($payload["manualnum"] ?? 'DEFAULT');

            $nodes = [];
            $links = [];
            $nodeRegistry = [];

            // Base path server untuk attachments
            $fsname = ContextPath::getFullHostName(); 
            $origPath = $fsname . "/attachments/";

            // Helper function untuk mengambil data fileinfo berdasarkan recordid & ownertable
            $getAttachments = function($recordId, $ownerTable) use ($origPath) {
                $attachments = [];
                if (empty($recordId) || empty($ownerTable)) return $attachments;

                $fileSet = (new Set())->useTransactionManager()
                    ->MboSetRemote("fileinfo")
                    ->where("ownerid = ? AND ownertable = ?", $recordId, $ownerTable)
                    ->MboRemote("filename, description, uploaddate, type, filesize, sentby, receivedby")
                    ->getMboSet();

                while ($fileinfo = $fileSet->fetch()) {
                    $filename = trim($fileinfo["filename"] ?? '');
                    if (empty($filename)) continue;

                    $attachments[] = [
                        "filename"    => $filename,
                        "description" => trim($fileinfo["description"] ?? ''),
                        "uploaddate"  => trim($fileinfo["uploaddate"] ?? ''),
                        "type"        => trim($fileinfo["type"] ?? ''),
                        "filesize"    => trim($fileinfo["filesize"] ?? ''),
                        "fullpath"    => $origPath . $filename
                    ];
                }
                return $attachments;
            };

            // Helper addNode dengan penyematan tambahan attachments
            $addNode = function($name, $category, $size, $value, $targetTable, $recordId, $ownerTable, $description = '') use (&$nodes, &$nodeRegistry, $getAttachments) {
                $name = trim($name);
                if (!empty($name) && !isset($nodeRegistry[$name])) {
                    $nodeRegistry[$name] = true;
                    
                    // Ambil daftar file lampiran untuk node ini
                    $files = $getAttachments($recordId, $ownerTable);

                    $nodes[] = [
                        "name"         => $name,
                        "category"     => (int)$category,
                        "symbolSize"   => (int)$size,
                        "value"        => (string)$value,
                        "target_table" => $targetTable,
                        "recordid"     => (int)$recordId,
                        "ownertable"   => $ownerTable,
                        "description"  => trim($description),
                        "attachments"  => $files // <-- Disematkan langsung di metadata node KG!
                    ];
                }
            };

            // 1. Tentukan Manual yang akan digunakan
            if ($selectedManual === 'DEFAULT' || empty($selectedManual)) {
                $activeManual = (new Set())->useTransactionManager()
                    ->MboSetRemote("integmanual")
                    ->where("status = ?", "active")
                    ->MboRemote("integmanualnum")
                    ->limit(1)
                    ->getMboSet()
                    ->fetch();

                if (!$activeManual) {
                    $activeManual = (new Set())->useTransactionManager()
                        ->MboSetRemote("integmanual")
                        ->MboRemote("integmanualnum")
                        ->limit(1)
                        ->getMboSet()
                        ->fetch();
                }

                $selectedManual = trim($activeManual['integmanualnum'] ?? '');
            }

            if (empty($selectedManual)) {
                Super::sendJsonResponse("error", "No manual found.");
                return;
            }

            // 2. Ambil Data Manual Utama
            $manualData = (new Set())->useTransactionManager()
                ->MboSetRemote("integmanual")
                ->where("integmanualnum = ?", $selectedManual)
                ->MboRemote("integmanualid, integmanualnum, manualtitle, description, status")
                ->getMboSet()
                ->fetch();

            if (!$manualData) {
                Super::sendJsonResponse("error", "Manual '$selectedManual' not found.");
                return;
            }

            $mNum = trim($manualData['integmanualnum']);
            $mId  = (int)($manualData['integmanualid'] ?? 0);
            $mDesc = $manualData['manualtitle'] . (!empty($manualData['description']) ? ' - ' . $manualData['description'] : '');
            $addNode($mNum, 0, 55, "Manual: " . $manualData['manualtitle'] . " (" . $manualData['status'] . ")", "integmanual", $mId, "integmanual", $mDesc);

            // 3. Ambil Procedures yang terikat dengan Manual
            $itemSet = (new Set())->useTransactionManager()
                ->MboSetRemote("integmanualitem")
                ->where("integmanualnum = ?", $mNum)
                ->MboRemote("proceduresnum")
                ->getMboSet()
                ->fetchData();

            $procedureNums = array_filter(array_unique(array_column($itemSet, 'proceduresnum')));

            if (empty($procedureNums)) {
                Super::sendJsonResponse("success", "Single filtered graph loaded", [
                    "selected_manual" => $selectedManual,
                    "nodes" => $nodes, 
                    "links" => $links
                ]);
                return;
            }

            $procDetails = (new Set())->useTransactionManager()
                ->MboSetRemote("procedures")
                ->whereIn("proceduresnum", $procedureNums)
                ->MboRemote("proceduresid, proceduresnum, docname, description")
                ->getMboSet()
                ->fetchData();
            
            $procMap = [];
            foreach ($procDetails as $pd) {
                $pNum = trim($pd['proceduresnum']);
                $pDesc = !empty($pd['docname']) ? $pd['docname'] : ($pd['description'] ?? '');
                $procMap[$pNum] = [
                    "id"   => (int)($pd['proceduresid'] ?? 0),
                    "desc" => $pDesc
                ];
            }

            foreach ($procedureNums as $pNum) {
                $pId   = $procMap[$pNum]['id'] ?? 0;
                $pDesc = $procMap[$pNum]['desc'] ?? 'Procedure Document';
                $addNode($pNum, 1, 40, "Procedure", "procedures", $pId, "procedures", $pDesc);
                $links[] = ["source" => $mNum, "target" => $pNum, "label" => ["show" => true, "formatter" => "GOVERNS"]];
            }

            // 4. Ambil Work Instructions
            $wiSet = (new Set())->useTransactionManager()
                ->MboSetRemote("workinstr")
                ->whereIn("proceduresnum", $procedureNums)
                ->MboRemote("workinstrid, proceduresnum, workinstrnum, workinstrname, description")
                ->getMboSet()
                ->fetchData();

            $wiNums = [];
            foreach ($wiSet as $wi) {
                $wiNum = trim($wi['workinstrnum']);
                $pNum = trim($wi['proceduresnum']);
                $wiId  = (int)($wi['workinstrid'] ?? 0);
                $wiDesc = !empty($wi['workinstrname']) ? $wi['workinstrname'] : ($wi['description'] ?? '');
                if (!empty($wiNum)) {
                    $wiNums[] = $wiNum;
                    $addNode($wiNum, 2, 28, "Work Instruction", "workinstr", $wiId, "workinstr", $wiDesc);
                    $links[] = ["source" => $pNum, "target" => $wiNum, "label" => ["show" => true, "formatter" => "HAS_IK"]];
                }
            }
            $wiNums = array_unique($wiNums);

            // 5. Ambil Doc Forms
            if (!empty($wiNums)) {
                $formSet = (new Set())->useTransactionManager()
                    ->MboSetRemote("docform")
                    ->whereIn("workinstrnum", $wiNums)
                    ->MboRemote("docformid, workinstrnum, docformnum, docformname, description")
                    ->getMboSet()
                    ->fetchData();

                foreach ($formSet as $f) {
                    $fNum = trim($f['docformnum']);
                    $wiNum = trim($f['workinstrnum']);
                    $fId  = (int)($f['docformid'] ?? 0);
                    $fDesc = !empty($f['docformname']) ? $f['docformname'] : ($f['description'] ?? '');
                    if (!empty($fNum)) {
                        $addNode($fNum, 3, 20, "Doc Form", "docform", $fId, "docform", $fDesc);
                        $links[] = ["source" => $wiNum, "target" => $fNum, "label" => ["show" => true, "formatter" => "USES_FORM"]];
                    }
                }
            }

            Super::sendJsonResponse("success", "Single filtered graph loaded", [
                "selected_manual" => $selectedManual,
                "nodes" => $nodes, 
                "links" => $links
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }

    public static function getKnowledgeGraphData() {
        try {
            $nodes = [];
            $links = [];
            $nodeRegistry = []; 

            $addNode = function($name, $category, $size, $value, $targetTable, $recordId, $ownerTable, $description = '') use (&$nodes, &$nodeRegistry) {
                $name = trim($name);
                if (!empty($name) && !isset($nodeRegistry[$name])) {
                    $nodeRegistry[$name] = true;
                    $nodes[] = [
                        "name"         => $name,
                        "category"     => (int)$category,
                        "symbolSize"   => (int)$size,
                        "value"        => (string)$value,
                        "target_table" => $targetTable,
                        "recordid"     => (int)$recordId,
                        "ownertable"   => $ownerTable,
                        "description"  => trim($description)
                    ];
                }
            };

            // 1. Ambil Manuals (ikut select integmanualid)
            $manuals = (new Set())->useTransactionManager()
                ->MboSetRemote("integmanual")
                ->MboRemote("integmanualid, integmanualnum, manualtitle, description, status")
                ->getMboSet()
                ->fetchData();

            if (empty($manuals)) {
                Super::sendJsonResponse("success", "Knowledge graph data loaded", ["nodes" => [], "links" => []]);
                return;
            }

            $manualNums = array_column($manuals, 'integmanualnum');

            // 2. Relasi Manual -> Procedures
            $manualItems = (new Set())->useTransactionManager()
                ->MboSetRemote("integmanualitem")
                ->whereIn("integmanualnum", $manualNums)
                ->MboRemote("integmanualnum, proceduresnum")
                ->getMboSet()
                ->fetchData();

            // 3. Procedures (ikut select proceduresid)
            $procedures = (new Set())->useTransactionManager()
                ->MboSetRemote("procedures")
                ->MboRemote("proceduresid, proceduresnum, docname, description, ownerteam")
                ->getMboSet()
                ->fetchData();

            $procNums = array_column($procedures, 'proceduresnum');

            // 4. Work Instructions (ikut select workinstrid)
            $workInstructions = [];
            if (!empty($procNums)) {
                $workInstructions = (new Set())->useTransactionManager()
                    ->MboSetRemote("workinstr")
                    ->whereIn("proceduresnum", $procNums)
                    ->MboRemote("workinstrid, proceduresnum, workinstrnum, workinstrname, description")
                    ->getMboSet()
                    ->fetchData();
            }

            $wiNums = array_column($workInstructions, 'workinstrid'); // catatan: identifier name array column

            // 5. Doc Forms (ikut select docformid)
            $docForms = [];
            if (!empty($workInstructions)) {
                $wiNumList = array_column($workInstructions, 'workinstrnum');
                if (!empty($wiNumList)) {
                    $docForms = (new Set())->useTransactionManager()
                        ->MboSetRemote("docform")
                        ->whereIn("workinstrnum", $wiNumList)
                        ->MboRemote("docformid, workinstrnum, docformnum, docformname, description")
                        ->getMboSet()
                        ->fetchData();
                }
            }

            // Map in-memory
            $procMap = [];
            foreach ($procedures as $p) {
                $pNum = trim($p['proceduresnum']);
                $pDesc = !empty($p['docname']) ? $p['docname'] : ($p['description'] ?? '');
                $procMap[$pNum] = [
                    "id"    => (int)($p['proceduresid'] ?? 0),
                    "desc"  => $pDesc,
                    "owner" => trim($p['ownerteam'] ?? '')
                ];
            }

            $wiMap = [];
            foreach ($workInstructions as $wi) {
                $pNum = trim($wi['proceduresnum']);
                $wiNum = trim($wi['workinstrnum']);
                $wiId  = (int)($wi['workinstrid'] ?? 0);
                $wiDesc = !empty($wi['workinstrname']) ? $wi['workinstrname'] : ($wi['description'] ?? '');
                $wiMap[$pNum][] = [
                    "id"   => $wiId,
                    "num"  => $wiNum,
                    "desc" => $wiDesc
                ];
            }

            $formMap = [];
            foreach ($docForms as $f) {
                $wiNum = trim($f['workinstrnum']);
                $fNum = trim($f['docformnum']);
                $fId  = (int)($f['docformid'] ?? 0);
                $fDesc = !empty($f['docformname']) ? $f['docformname'] : ($f['description'] ?? '');
                $formMap[$wiNum][] = [
                    "id"   => $fId,
                    "num"  => $fNum,
                    "desc" => $fDesc
                ];
            }

            // Bangun Nodes & Links
            foreach ($manuals as $m) {
                $mNum = trim($m['integmanualnum']);
                $mId  = (int)($m['integmanualid'] ?? 0);
                $mDesc = $m['manualtitle'] . (!empty($m['description']) ? ' - ' . $m['description'] : '');
                $addNode($mNum, 0, 55, "Manual: " . ($m['manualtitle'] ?? ''), "integmanual", $mId, "integmanual", $mDesc);
            }

            foreach ($manualItems as $item) {
                $mNum = trim($item['integmanualnum']);
                $pNum = trim($item['proceduresnum']);
                if (!empty($mNum) && !empty($pNum)) {
                    $pId   = $procMap[$pNum]['id'] ?? 0;
                    $pDesc = $procMap[$pNum]['desc'] ?? 'Procedure Document';
                    $addNode($pNum, 1, 40, "Procedure", "procedures", $pId, "procedures", $pDesc);
                    $links[] = [
                        "source" => $mNum,
                        "target" => $pNum,
                        "label" => ["show" => true, "formatter" => "GOVERNS"]
                    ];
                }
            }

            foreach ($procedures as $p) {
                $pNum = trim($p['proceduresnum']);
                $pId   = $procMap[$pNum]['id'] ?? 0;
                $pDesc = $procMap[$pNum]['desc'] ?? 'Procedure Document';
                $addNode($pNum, 1, 40, "Procedure", "procedures", $pId, "procedures", $pDesc);

                $ownerTeam = $procMap[$pNum]['owner'] ?? '';
                if (!empty($ownerTeam)) {
                    // Catatan: Team decree menggunakan teamdecreenum / recordid opsional jika ada, default 0 jika tidak dicari
                    $addNode($ownerTeam, 4, 32, "Team Decree", "teamdecree", 0, "teamdecree", "Owner Team / Decree: " . $ownerTeam);
                    $links[] = [
                        "source" => $ownerTeam,
                        "target" => $pNum,
                        "label" => ["show" => true, "formatter" => "OWNED_BY"]
                    ];
                }

                if (isset($wiMap[$pNum])) {
                    foreach ($wiMap[$pNum] as $wi) {
                        $wiId   = $wi['id'];
                        $wiNum  = $wi['num'];
                        $wiDesc = $wi['desc'];
                        $addNode($wiNum, 2, 28, "Work Instruction", "workinstr", $wiId, "workinstr", $wiDesc);
                        $links[] = [
                            "source" => $pNum,
                            "target" => $wiNum,
                            "label" => ["show" => true, "formatter" => "HAS_IK"]
                        ];

                        if (isset($formMap[$wiNum])) {
                            foreach ($formMap[$wiNum] as $f) {
                                $fId   = $f['id'];
                                $fNum  = $f['num'];
                                $fDesc = $f['desc'];
                                $addNode($fNum, 3, 20, "Doc Form", "docform", $fId, "docform", $fDesc);
                                $links[] = [
                                    "source" => $wiNum,
                                    "target" => $fNum,
                                    "label" => ["show" => true, "formatter" => "USES_FORM"]
                                ];
                            }
                        }
                    }
                }
            }

            Super::sendJsonResponse("success", "Knowledge graph data loaded", [
                "nodes" => $nodes,
                "links" => $links
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }

    public static function getManualDropdownListByYear() {
        try {
            $payload = Super::getParam("getManualDropdownListByYear");
            $year = $payload["year"] ?? date('Y');

            $set = new Set();
            $manuals = [];

            // Ambil manual yang enterdate-nya sesuai dengan tahun yang dipilih
            $manualSet = $set->useTransactionManager()
                ->MboSetRemote("integmanual")
                ->where("YEAR(enterdate) = ?", $year)
                ->MboRemote("integmanualnum, manualtitle, edition, status")
                ->getMboSet();

            while ($m = $manualSet->fetch()) {
                $manuals[] = [
                    "num" => trim($m['integmanualnum']),
                    "title" => trim($m['manualtitle']),
                    "edition" => trim($m['edition']),
                    "status" => trim($m['status'])
                ];
            }

            Super::sendJsonResponse("success", "Manual dropdown list by year loaded", [
                "year" => $year,
                "manuals" => $manuals
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }

    public static function getManualDropdownList() {
        try {
            $set = new Set();
            $manuals = [];

            // Ambil data dari tabel integmanual (bisa difilter yang aktif saja atau semuanya)
            $manualSet = $set->useTransactionManager()
                ->MboSetRemote("integmanual")
                ->MboRemote("integmanualnum, manualtitle, edition, status")
                ->getMboSet();

            while ($m = $manualSet->fetch()) {
                $manuals[] = [
                    "num" => trim($m['integmanualnum']),
                    "title" => trim($m['manualtitle']),
                    "edition" => trim($m['edition']),
                    "status" => trim($m['status'])
                ];
            }

            Super::sendJsonResponse("success", "Manual dropdown list loaded", [
                "manuals" => $manuals
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }

   
    public static function getDocumentTypeRecords() {
        try {
            // Helper function yang dioptimalkan menggunakan Conditional Aggregation (1 Kueri per Tabel)
            $getCountsByTable = function($tableName) {
                // Sanitasi nama tabel untuk keamanan (menggunakan helper yang sudah ada di library)
                $safeTable = preg_replace('/[^a-zA-Z0-9_]/', '', $tableName);

                // Satu kueri pintar untuk menghitung semua status sekaligus di level database!
                $stats = (new Set())->useTransactionManager()
                    ->MboSetRemote($safeTable)
                    ->MboRemote("
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count,
                        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_count,
                        SUM(CASE WHEN status IN ('draft', 'pending', 'in_progress') THEN 1 ELSE 0 END) as in_progress_count,
                        COUNT(*) as total_count
                    ")
                    ->getMboSet()
                    ->fetch(); // Ambil satu baris hasil agregasi

                // Jika tabel kosong atau error, berikan nilai default 0
                $active = (int)($stats['active_count'] ?? 0);
                $inactive = (int)($stats['inactive_count'] ?? 0);
                $inProgress = (int)($stats['in_progress_count'] ?? 0);
                $total = (int)($stats['total_count'] ?? 0);

                return [
                    "active" => $active,
                    "inactive" => $inactive,
                    "in_progress" => $inProgress,
                    "total" => $total
                ];
            };

            // Ambil data untuk 3 entitas dokumen (Sekarang masing-masing hanya 1 kueri!)
            $procedureData = $getCountsByTable("procedures");
            $workInstrData = $getCountsByTable("workinstr");
            $docFormData   = $getCountsByTable("docform");

            Super::sendJsonResponse("success", "Document type records loaded", [
                "procedures" => $procedureData,
                "workinstr"  => $workInstrData,
                "docform"    => $docFormData
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }

    public static function getKpiSummary() {
        try {
            
            // 1. Hitung Active Procedures (status = 'active')
            $procSet = (new Set())->useTransactionManager()
                ->MboSetRemote("procedures")
                ->where("status = ?", "active")
                ->MboRemote("proceduresnum")
                ->getMboSet();
            $activeProcCount = $procSet->counts();

            // 2. Hitung Work Instructions (status = 'active')
            $wiSet = (new Set())->useTransactionManager()
                ->MboSetRemote("workinstr")
                ->where("status = ?", "active")
                ->MboRemote("workinstrnum")
                ->getMboSet();
            $activeWiCount = $wiSet->counts();

            // 3. Hitung Active Team Decrees / SK Tim (status = 'active')
            $skSet = (new Set())->useTransactionManager()
                ->MboSetRemote("teamdecree")->setRelationship("procedures", "teamdecree.teamdecreenum = procedures.ownerteam")
                ->where("teamdecree.status = ?", "active")
                ->MboRemote("teamdecree.teamdecreenum")
                ->MboRemote("procedures.proceduresnum")
                ->getMboSet();
              
            $activeSkCount = $skSet->counts();

            // 4. Hitung Open Change Requests / Doc Tickets (status IN ('new', 'in_progress'))
            // Menggunakan parameterized query dengan placeholder berulang atau logika aman
            $ticketSet = (new Set())->useTransactionManager()
                ->MboSetRemote("docticket")
                ->where("status = ? OR status = ?", "new", "in_progress")
                ->MboRemote("docticketnum")
                ->getMboSet();
            $openTicketCount = $ticketSet->counts();

            // Kirim response JSON bersih ke frontend
            Super::sendJsonResponse("success", "KPI data loaded successfully", [
                "procedures_count" => $activeProcCount,
                "workinstr_count" => $activeWiCount,
                "teamdecree_count" => $activeSkCount,
                "docticket_count" => $openTicketCount
            ]);

        } catch (Exception $e) {
            Super::sendJsonResponse("error", $e->getMessage());
        }
    }
    
}

?>