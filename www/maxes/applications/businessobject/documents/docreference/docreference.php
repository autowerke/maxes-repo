<?php 
require_once ("../../eat.php");

class DocReference extends Xbo {
	public $docreferencenum;
	
	public function __construct(){
		$this->docreferencenum = Xbo::getString("docreferencenum");
	}
	
	public function __destruct()
    {
        return null;
    }
    
	public static function selectData(){
		Xbo::select("Reference Num.", "docreferencenum");
		Xbo::select("Ref. Type", "referencetype");
		Xbo::select("Ref. Title", "referencetitle");
		Xbo::select("Ref. Number", "referencenumber");
		Xbo::select("Publisher", "publisher");
		Xbo::select("Issue Date", "issuedate");
		Xbo::select("Procedure Num.", "proceduresnum");
	}
	
	public static function displayData(){
		if(isset($_GET['mxsdvsearch'])){
			$a = new Super();
			$b = $a->getWhere($_GET['mxsdvsearch'], "docreference");
			$jointable = $b->join;
			$where = $b->where;
			DocReference::selectData();		
			XboSet::getXboSet("docreference", $where);
			renderData(null, $jointable);
		}else{
			DocReference::selectData();
			XboSet::getXboSet("docreference");
			renderData();	
		}	
	}
	
	public static function init(){
		$get = new DocReference();		
		$docreferencenum = $get->docreferencenum;
		
		if(isset($docreferencenum)) {
			XboSet::getXboSet("docreference", "docreferencenum = '$docreferencenum'");
			$result = Xboset::validate();
			
			if ($result->num_rows){
				$exec = DocReference::changes();
			}else{
				$exec = DocReference::add();
			}
		}
		DocReference::displayData();
	}
	
	public static function add(){
		XboSet::getXboSet("docreference");
		XboSet::add();
	}

	public static function changes(){
		$get = new DocReference();		
		$docreferencenum = $get->docreferencenum;		
		XboSet::getXboSet("docreference", "docreferencenum='$docreferencenum'");		
		XboSet::changes();
	}
	
}

DocReference::init();
?>