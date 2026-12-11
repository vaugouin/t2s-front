<?php
/*
 * watch-country-fallback-test.php - test for lib/watch-country-fallback.inc.php and the
 * fallback of f_apiwatchcountryoptions() in lib/api-work-blocks.inc.php
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/watch-country-fallback-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * The viewing-country selector showed an empty list when the API did not list the countries
 * (an API older than GET /countries). The selector must never be empty: the bundled list
 * takes over, and the countries of the API still win when it gives some.
 */

$intfailures=0;
function f_check($blnok,$strlabel) {
	global $intfailures;
	echo ($blnok ? "ok   " : "FAIL ").$strlabel."\n";
	if (!$blnok) { $intfailures++; }
}

$arrapianswer=null;
function f_apiget($strpath,$arrquery=array(),&$inthttpcode=0,&$strerror="") {
	global $arrapianswer;
	return $arrapianswer;
}
function f_apirequeststring($strname,$lnglength) { return substr((string)($_GET[$strname] ?? ''),0,$lnglength); }
require __DIR__."/../lib/work-properties-format.inc.php";
require __DIR__."/../lib/api-work-blocks.inc.php";

$arrrows=f_watchcountryfallbackrows();
f_check(count($arrrows)>=240, "the bundled list holds every country (".count($arrrows).")");
$intbad=0;
foreach ($arrrows as $strcode=>$arrnames) {
	if (!preg_match('/^[A-Z]{2}$/',$strcode) || trim($arrnames[0])==="" || strpos($arrnames[0].$arrnames[1],'&#')!==false) { $intbad++; }
}
f_check($intbad===0, "every code is two capitals, every row has an English name, no HTML entity left");

$arren=f_watchcountryfallback("en");
$arrfr=f_watchcountryfallback("fr");
f_check(($arren["US"] ?? "")==="United States", "English name of US");
f_check(($arrfr["US"] ?? "")==="États-Unis", "French name of US");
$arrfrkeys=array_keys($arrfr);
f_check(array_search("EG",$arrfrkeys)<array_search("ES",$arrfrkeys) && array_search("EG",$arrfrkeys)>array_search("DK",$arrfrkeys), "French order folds accents (Égypte between Danemark and Espagne)");

//The API gives no country: the selector gets the bundled list
$arrapianswer=null;
$arrsel=f_apiwatchcountryoptions("en");
f_check(count($arrsel)===count($arrrows) && isset($arrsel["FR"]), "no answer from the API: bundled list");

//The API gives an empty list (table not built): bundled list too
$arrapianswer=array("countries"=>array());
$arrsel=f_apiwatchcountryoptions("fr");
f_check(count($arrsel)===count($arrrows), "empty list from the API: bundled list");

exit($intfailures>0 ? 1 : 0);
