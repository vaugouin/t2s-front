<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/t2s-workpage.inc.php");

$lngkeywordid=f_apirequestlong("keywordid");
if ($lngkeywordid>0) {
	//The keyword in the language of the page, then its English name when it differs
	f_t2sworkpage("/keywords/".$lngkeywordid,"keyword.php",array("keywordid"=>$lngkeywordid),array("movies","series"),function($rstemp) {
		$strname=trim((string)($rstemp['KEYWORD_NAME'] ?? ''));
		$strnameen=trim((string)($rstemp['KEYWORD_NAME_EN'] ?? ''));
		return get_movie_string('lib_keyword_name')." : ".$strname.(($strnameen!="" && $strnameen!=$strname) ? " (".$strnameen.")" : "");
	},"keyword",'lib_keyword_not_found');
} else {
	$strmessage=get_movie_string('lib_keywordid_not_set');
	f_headerdisplay($strmessage);
	echo "<h1>".$strmessage."</h1>";
}
?>
