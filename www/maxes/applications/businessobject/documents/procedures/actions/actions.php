<?php
require_once ("../../../eat.php");

Class ActionSet {
	public static function showRecordAttachments()
	{
		try {
		
			$payload = Super::getParam("showRecordAttachments");
			
			$ownerid = $payload["id"] ?? null;
			$ownertable = $payload["table"] ?? null;

			if (empty($ownerid) || empty($ownertable)) {
				Super::sendJsonResponse("error", "Parameter id dan table diperlukan untuk memuat lampiran.");
				return;
			}

			$fsname = ContextPath::getFullHostName(); /* Contoh output: https://maxes.id/maxtest */
			$origPath = rtrim($fsname, '/') . "/attachments/"; 


			$fileSet = (new Set())->useTransactionManager()
				->MboSetRemote("fileinfo")
				->where("ownerid = ? AND ownertable = ?", $ownerid, $ownertable)
				->MboRemote("filename, description, type")
				->getMboSet();

			$files = $fileSet->fetchData();
			$formattedFiles = [];

			// 4. Looping untuk memetakan data dan menentukan ikon Font Awesome
			foreach ($files as $file) {
				$filename = $file['filename'] ?? '';
				// Ambil ekstensi dari kolom type atau fallback ke pathinfo filename
				$ext = strtolower($file['type'] ?? pathinfo($filename, PATHINFO_EXTENSION));
				
				// Default icon (Other)
				$iconClass = "fa-file-alt"; 

				// Deteksi jenis file untuk menentukan logo Font Awesome
				switch ($ext) {
					case 'pdf':
						$iconClass = "fa-file-pdf text-danger";
						break;
					case 'xls':
					case 'xlsx':
					case 'csv':
						$iconClass = "fa-file-excel text-success";
						break;
					case 'doc':
					case 'docx':
						$iconClass = "fa-file-word text-primary";
						break;
					case 'jpg':
					case 'jpeg':
					case 'png':
					case 'gif':
					case 'bmp':
					case 'webp':
						$iconClass = "fa-file-image text-info";
						break;
					case 'zip':
					case 'rar':
					case '7z':
						$iconClass = "fa-file-archive text-warning";
						break;
					default:
						$iconClass = "fa-file text-secondary";
						break;
				}

				$formattedFiles[] = [
					"filename" => $filename,
					"description" => $file['description'] ?? $filename,
					"url" => $origPath . $filename,
					"icon" => $iconClass
				];
			}

			// 5. Kirim respons sukses beserta data array file-nya
			Super::sendJsonResponse("success", "Attachments loaded successfully", $formattedFiles);

		} catch (Exception $e) {
			Super::sendJsonResponse("error", "Gagal memuat lampiran: " . $e->getMessage());
		}
	}
	public static function createTicket()
	{
		$tm = TransactionManager::getInstance();
		$tm->beginTransaction();

		try {
			$payload = Super::getParam("createTicket");
			
			$recordid = $payload["recordid"] ?? null;
			$docticketnum = $payload["newdocticketnum"] ?? null;
			$description = $payload["newdocticketdescription"] ?? null;
			$sourceType = strtolower($payload["sourcetype"] ?? ''); // 'procedures', 'workinstr', atau 'docform'

			// Langkah 1: Validasi Input Dasar
			if (empty($recordid) || empty($docticketnum) || empty($sourceType)) {
				throw new InvalidArgumentException("Parameter is not complete (recordid, newdocticketnum, or sourcetype is missing).");
			}

			// Tentukan Primary Key dan Nama Kolom Utama Berdasarkan Source Type
			$sourceTable = "";
			$primaryKeyCol = "";
			$numCol = "";
			$nameCol = "";

			switch ($sourceType) {
				case 'procedures':
					$sourceTable = "procedures";
					$primaryKeyCol = "proceduresid";
					$numCol = "proceduresnum";
					$nameCol = "docname";
					break;
				case 'workinstr':
					$sourceTable = "workinstr";
					$primaryKeyCol = "workinstrid";
					$numCol = "workinstrnum";
					$nameCol = "workinstrname";
					break;
				case 'docform':
					$sourceTable = "docform";
					$primaryKeyCol = "docformid"; 
					$numCol = "docformnum";
					$nameCol = "docformname";
					break;
				default:
					throw new Exception("Tipe source tidak valid: $sourceType");
			}

			// Langkah 2: Ambil data dari tabel source menggunakan Set yang aman
			$sourceData = (new Set())->useTransactionManager()
				->MboSetRemote($sourceTable)
				->where("$primaryKeyCol = ?", $recordid)
				->getMboSet()
				->fetch();

			if (!$sourceData) {
				throw new Exception("Data source is not found on table '$sourceTable' with ID '$recordid'.");
			}

			// Langkah 3: Ekstraksi Data untuk Dokumen Ticket
			$enterBy = Xbo::getLoginUser();
			$enterDate = Xbo::setEnterDate();
			
			$proceduresnum = null;
			$workinstrnum = null;
			$docformnum = null;

			// Petakan nomor referensi berdasarkan tipenya
			if ($sourceType === 'procedures') {
				$proceduresnum = $sourceData['proceduresnum'] ?? null;
				$title = $sourceData['docname'] ?? '';
			} elseif ($sourceType === 'workinstr') {
				$proceduresnum = $sourceData['proceduresnum'] ?? null;
				$workinstrnum = $sourceData['workinstrnum'] ?? null;
				$title = $sourceData['workinstrname'] ?? '';
			} elseif ($sourceType === 'docform') {
				$proceduresnum = $sourceData['proceduresnum'] ?? null;
				$workinstrnum = $sourceData['workinstrnum'] ?? null;
				$docformnum = $sourceData['docformnum'] ?? null;
				$title = $sourceData['docformname'] ?? '';
			}

			$ownerTeam = $sourceData['ownerteam'] ?? null;
			$remarks = $sourceData['remarks'] ?? null;

			// Langkah 4: Insert ke tabel target 'docticket' menggunakan Set & add()
			(new Set())->useTransactionManager()
				->MboSetRemote("docticket")
				->setValue("docticketnum", $docticketnum)
				->setValue("proceduresnum", $proceduresnum)
				->setValue("workinstrnum", $workinstrnum)
				->setValue("docformnum", $docformnum)
				->setValue("doctickettitle", $title)
				->setValue("description", $description)
				->setValue("reportedby", $enterBy)
				->setValue("reporteddate", $enterDate)
				->setValue("priority", "normal")
				->setValue("status", "NEW")
				->setValue("statusdate", $enterDate)
				->setValue("remarks", $remarks)
				->setValue("enterdate", $enterDate)
				->setValue("enterby", $enterBy)
				->setValue("ownerteam", $ownerTeam)
				->add();

			// Commit Transaksi jika sukses
			$tm->commit();

			Super::sendJsonResponse("success", "Document Ticket '$docticketnum' has been created successfully.");

		} catch (Exception $e) {
			$tm->rollback();
			Super::sendJsonResponse("error", "Failed to create Doc. Ticket: " . $e->getMessage());
		}
	}	
	public static function getAutoNumber(){
		$table = Super::getParam("getAutoNumber");
		$docticketnum = (new Super())->getAutoNumber("docticket", "update_next_value")->autonumber; 
		Super::sendJsonResponse("success", "$table autonumber", ["docticketnum"=>$docticketnum ]);
	}
	public static function updateLastRevisedNum(){
		$payload = Super::getParam("updateLastRevisedNum");
	}
	
	public static function validateStatusChange(){
		$payload = Super::getParam("validateStatusChange");
		$new_status = strtolower($payload["new_status"]);
		$ticketnum = $payload["ticketnum"];

		if($new_status == "cancel"){
			Super::sendJsonResponse("success", "Ticket changed to $new_status");
		}else{
			$ticketSet = (new Set())->MboSetRemote("ticket")->where("ticketnum=?", $ticketnum)->getMboSet();
			$tick = $ticketSet->getMbo();
			$locnum = $tick->getString("locnum");
			$assetnum = $tick->getString("assetnum");
			$customercode = $tick->getString("customercode");
			$reportedby = $tick->getString("reportedby");
			$reportdate = $tick->getString("reportdate");
		
			
			if(empty($locnum) && empty($assetnum) && empty($customercode)){
				Super::sendJsonResponse("error", "At least one of the following must be filled: Asset, Location, or Customer");
			}


			if(empty($reportedby)){
				Super::sendJsonResponse("error", "Reported By cannot be null");
			}
			if(empty($reportdate)){
				Super::sendJsonResponse("error", "Reported Date cannot be null");
			}

			Super::sendJsonResponse("success", "Validation Passed Success");
		}
	}
} 

Class ValidateTables {
	public static function tbcx(){
		$payload = Super::getParam("tbcx");
		$dataPackage = $payload["dataPackage"];

		$childTable = $dataPackage["datasetChild"];
		$deleteBy = $dataPackage["ownership"]["userid"];
		$parent = $dataPackage["ownership"]["xboset"];
		$parentid = $dataPackage["ownership"]["xbosetid"];
		$selectedRows =  $dataPackage["selectedRows"];
		
	}
}

?>