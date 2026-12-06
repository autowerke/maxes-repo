<?php
require_once ("../../../eat.php");

Class ActionSet {
	public static function afterwfaction()
	{
		$tm = TransactionManager::getInstance();
		$tm->beginTransaction();

		try {
			$payload = Super::getParam("afterwfaction");
			$id = $payload["id"] ?? null;
			$appname = $payload["appname"] ?? null;

			if (empty($id) || empty($appname)) {
				throw new InvalidArgumentException("Missing required parameters: id or appname.");
			}

			// Sanitasi nama tabel untuk keamanan arsitektural
			$safeAppname = preg_replace('/[^a-zA-Z0-9_]/', '', $appname);
			$idColumnName = $safeAppname . "id";

			// 1. Ambil docstatus saat ini 
			$docstatus = (new Set())->useTransactionManager()
				->MboSetRemote($safeAppname)
				->where("$idColumnName = ?", $id)
				->getMboValue("docstatus");

			if ($docstatus === null) {
				throw new Exception("Record with ID '$id' not found in table '$safeAppname'.");
			}

			$statusdate = date("Y-m-d H:i:s");

			// 2. Ambil aturan mapping status dari mxswfattribute
			$mxswfattributeSet = (new Set())->useTransactionManager()
				->MboSetRemote("mxswfattribute")
				->where("appname = ?", $appname)
				->MboRemote("action, value")
				->getMboSet();

			$targetStatus = null;
			
			// Cari nilai status baru yang cocok dengan action ($docstatus)
			while ($mxswfattr = $mxswfattributeSet->fetch()) {
				$action = $mxswfattr["action"];
				$value = $mxswfattr["value"];

				if ($action == $docstatus) {
					$targetStatus = $value;
					break; // Ketemu, langsung keluar loop
				}
			}

			// 3. Lakukan UPDATE HANYA JIKA ada status target yang cocok
			if ($targetStatus !== null) {
				(new Set())->useTransactionManager()
					->MboSetRemote($safeAppname)
					->where("$idColumnName = ?", $id) 
					->setValue("status", $targetStatus)
					->setValue("statusdate", $statusdate)
					->change();
			}

			$tm->commit();
			Super::sendJsonResponse("success", "WF Status Synced");

		} catch (Exception $e) {
			$tm->rollback();
			Super::sendJsonResponse("error", "Failed to sync WF status: " . $e->getMessage());
		}
	}
    public static function getOwnerTeam(){
        $payload = Super::getParam("getOwnerTeam");
        $table = $payload["table"];
        $tablenum = $table."num";
        $key = $payload["value"];

        $ownerteam = (new Set())->useTransactionManager()->MboSetRemote($table)->where("$tablenum = ?", $key)->getMboValue("ownerteam");

        Super::sendJsonResponse("success", "OwnerTeam Found", ["ownerteam"=>$ownerteam]);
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