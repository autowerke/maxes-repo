<?php 
include ("../../eat.php");

class DocReferenceDetail {
	public static function showDetail(){
		XboSet::getXboSet("docreference");
		XboSet::showDetail();	
	}	
}

DocReferenceDetail::showDetail();
?>