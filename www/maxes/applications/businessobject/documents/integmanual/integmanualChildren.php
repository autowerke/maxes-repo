<?php 
require_once ("../../eat.php");

class IntegManualItem {

	public static function init(){
		XboSet::validateChildren();	
		IntegManualItem::displayData();
	}
	
	
	public static function displayData(){
		$getOwner = XboSet::getOwner();
		$tableid = Xbo::getTableID();
		if($tableid=="mxtable_integmanualitem_child"){
			Xbo::select("Procedure Num.", "proceduresnum");
			Xbo::select("Description", "description");
			Xbo::select("Remarks", "remarks");
			Xbo::select("Notes", "notes");
			XboSet::getXboSet("integmanualitem", $getOwner);
			XboSet::displayData();
		}
		

		if($tableid == "mxtable_integmanualref_child"){
			Xbo::select("Ref. Num", "docreferencenum");
			Xbo::select("Ref. Title", "docreference.referencetitle");
			Xbo::select("Ref. Number", "docreference.referencenumber");
			Xbo::select("Notes / Clause", "notes");
			XboSet::getXboSet("integmanualref", $getOwner);
			XboSet::displayData(["docreference.docreferencenum = integmanualref.docreferencenum"]);
		}

	}
}

IntegManualItem::init();

?>