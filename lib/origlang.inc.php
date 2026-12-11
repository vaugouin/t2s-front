<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/t2s-workpage.inc.php");

$stroriginallanguage=strtolower(f_apirequeststring("origlang",10));
if (preg_match('/^[a-z]{2}$/',$stroriginallanguage)) {
	//The name of the language in the language of the page, else its code
	f_t2sworkpage("/languages/".$stroriginallanguage,"origlang.php",array("origlang"=>$stroriginallanguage),array("movies","series"),function($rstemp) use ($stroriginallanguage) {
		$strname=trim((string)($rstemp['LANGUAGE_NAME'] ?? ''));
		return ($strname!="" ? $strname : $stroriginallanguage);
	},"origlang",'lib_lang_not_found');
} else {
	$strmessage=get_movie_string('lib_origlang_not_set');
	f_headerdisplay($strmessage);
	echo "<h1>".$strmessage."</h1>";
}
?>
