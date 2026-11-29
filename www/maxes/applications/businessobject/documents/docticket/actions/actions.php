<?php
require_once ("../../../eat.php");

Class ActionSet {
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