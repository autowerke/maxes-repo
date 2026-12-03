<?php 
include ("../eat.php");

class DocreferenceLookup extends Xbo {

	public function __destruct()
    {
        return null;
    }
	public static function displayData(){
		
		Xbo::select("Reference Num.", "docreferencenum");
		Xbo::select("Ref. Type", "referencetype");
		Xbo::select("Ref. Title", "referencetitle");
		Xbo::select("Ref. Number", "referencenumber");
		Xbo::select("Publisher", "publisher");
		Xbo::select("Issue Date", "issuedate");
		XboSet::getXboSet("docreference"); 	
		XboSet::displayData();
	}
	public static function init(){
		DocreferenceLookup::displayData();
	}
	
}
DocreferenceLookup::init();
?>