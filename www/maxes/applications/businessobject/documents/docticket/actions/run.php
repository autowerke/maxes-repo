<?php 
require_once("actions.php");
header('Access-Control-Allow-Origin: *');
		
Class Action  {
	public static function Run(){
     
	 	if(Super::hasParam("afterwfaction")) ActionSet::afterwfaction();
        if(Super::hasParam("getOwnerTeam")) ActionSet::getOwnerTeam();
		if(isset($_POST["loaddata"])) DataLoader::Load();
		if(isset($_POST["downloadloader"])) DataLoader::DownloadLoader();
 
		
	}	
}
Action::Run();

?>