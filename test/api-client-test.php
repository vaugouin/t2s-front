<?php
/*
 * api-client-test.php - test for lib/api-client.inc.php
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/api-client-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * A record page reads its data through this file. These cases pin the URL sent to the API,
 * what is accepted as an answer, the instance a request reads from, the reading of a record
 * identifier, and how many pages a long list costs. The call itself (f_apiget) needs the API
 * and is not run here.
 */

require_once(__DIR__."/../lib/api-client.inc.php");

$lngchecks=0;
$lngfailures=0;

function f_check($strlabel,$varactual,$varexpected) {
	global $lngchecks,$lngfailures;
	$lngchecks++;
	if ($varactual!==$varexpected) {
		$lngfailures++;
		echo "FAIL ".$strlabel."\n     expected: ".var_export($varexpected,true)."\n     actual:   ".var_export($varactual,true)."\n";
	}
}

echo "\nURL of a call\n";
f_check("path and query",f_apiurl("http://api.example:8186","/movements/12",array("ui_language"=>"en","rows_per_page"=>200)),"http://api.example:8186/movements/12?ui_language=en&rows_per_page=200");
f_check("trailing slash of the base",f_apiurl("http://api.example:8186/","movements/12"),"http://api.example:8186/movements/12");
f_check("null parameter left out",f_apiurl("http://api.example","/wikidata/Q42",array("ui_language"=>"fr","exclude"=>null)),"http://api.example/wikidata/Q42?ui_language=fr");
f_check("segment encoded",f_apiurl("http://api.example","/wikidata/Q42 x?y"),"http://api.example/wikidata/Q42%20x%3Fy");
f_check("no base, no URL",f_apiurl("","/movements/12"),"");

echo "\nReading an answer\n";
$strerror="x";
f_check("record",f_apidecode('{"ID_MOVEMENT":2,"movies":[]}',200,$strerror),array("ID_MOVEMENT"=>2,"movies"=>array()));
f_check("no error on success",$strerror,"");
f_check("transport failure",f_apidecode(false,0,$strerror),null);
f_check("transport failure named",$strerror,"Transport error");
f_check("404 is no record",f_apidecode('{"detail":"Movement 9 not found"}',404,$strerror),null);
f_check("404 named",$strerror,"HTTP 404");
f_check("500",f_apidecode('Internal Server Error',500,$strerror),null);
f_check("not JSON",f_apidecode('<html>',200,$strerror),null);
f_check("not JSON named",$strerror,"Invalid JSON response");
f_check("a bare number is not a record",f_apidecode('12',200,$strerror),null);

echo "\nInstance read by the request\n";
$strtext2sqlapibluedomainurl="http://blue";
$strtext2sqlapigreendomainurl="http://green";
$strtext2sqlapicolor="Blue";
$strtext2sqlapiinstancechosen="";
f_check("default slot Blue",f_apibaseurl(),"http://blue");
$strtext2sqlapicolor="Green";
f_check("default slot Green",f_apibaseurl(),"http://green");
$strtext2sqlapicolor="Blue";
$strtext2sqlapiinstancechosen="brown";
f_check("an instance chosen by name is on the Green slot",f_apibaseurl(),"http://green");
$strtext2sqlapiinstancechosen="";

echo "\nIdentifier of a record\n";
$_GET=array("movementid"=>"12","bad"=>"12 OR 1=1","neg"=>"-3","arr"=>array("1"),"pad"=>" 7 ","zero"=>"0");
$_POST=array("posted"=>"44","movementid"=>"99");
f_check("query string",f_apirequestlong("movementid"),12);
f_check("form when not in the query string",f_apirequestlong("posted"),44);
f_check("absent",f_apirequestlong("nothing"),0);
f_check("not a whole number",f_apirequestlong("bad"),0);
f_check("negative",f_apirequestlong("neg"),0);
f_check("array",f_apirequestlong("arr"),0);
f_check("outer spaces",f_apirequestlong("pad"),7);
f_check("zero",f_apirequestlong("zero"),0);

echo "\nText parameter\n";
$_GET=array("search"=>"  Jean-Luc Godard  ","tag"=>"<b>a & \"b\"</b>","ctl"=>"a\x00b\nc","arr"=>array("x"),"bad"=>"a\xC3","long"=>str_repeat("\xC3\xA9",600),"order"=>"title");
$_POST=array("posted"=>"from the form");
f_check("outer spaces removed",f_apirequeststring("search"),"Jean-Luc Godard");
f_check("not escaped: the page escapes where it writes",f_apirequeststring("tag"),"<b>a & \"b\"</b>");
f_check("control characters become a space",f_apirequeststring("ctl"),"a b c");
f_check("array",f_apirequeststring("arr"),"");
f_check("invalid UTF-8",f_apirequeststring("bad"),"");
f_check("cut at the length kept, in characters",mb_strlen(f_apirequeststring("long"),"UTF-8"),500);
f_check("form when not in the query string",f_apirequeststring("posted"),"from the form");
f_check("absent",f_apirequeststring("nothing"),"");
f_check("known choice",f_apirequestchoice("order",array("title","date"),"date"),"title");
f_check("unknown choice falls back",f_apirequestchoice("search",array("title","date"),"date"),"date");

echo "\nDate and time\n";
f_check("API form",f_apitimestamp("2026-05-20T10:34:20"),"2026-05-20 10:34:20");
f_check("fraction of a second dropped",f_apitimestamp("2026-05-20T10:34:20.123456"),"2026-05-20 10:34:20");
f_check("date alone unchanged",f_apitimestamp("2025-08-08"),"2025-08-08");
f_check("null",f_apitimestamp(null),"");

echo "\nPages of a long list\n";
f_check("short list, one page",f_apipagesneeded(57,57,200),0);
f_check("empty list",f_apipagesneeded(0,0,200),0);
f_check("exactly one full page",f_apipagesneeded(200,200,200),0);
f_check("one row more",f_apipagesneeded(201,200,200),1);
f_check("1223 rows: six more pages",f_apipagesneeded(1223,200,200),6);
f_check("a first page not full ends the list",f_apipagesneeded(1223,150,200),0);
f_check("a wrong total cannot loop",f_apipagesneeded(100000000,200,200),T2S_API_MAX_PAGES-1);

echo "\nTotal of a list\n";
f_check("from the pagination block",f_apicollectiontotal(array("movies"=>array(1,2),"pagination"=>array("movies"=>array("total"=>1223))),"movies"),1223);
f_check("from the rows without the block",f_apicollectiontotal(array("movies"=>array(1,2)),"movies"),2);
f_check("absent list",f_apicollectiontotal(array(),"movies"),0);

echo "\nRows of a list that fits its first page\n";
$arrrecord=array("series"=>array(array("ID_SERIE"=>1)),"pagination"=>array("series"=>array("total"=>1)));
f_check("no further call",f_apicollectionall("/movements/2",array(),"series",$arrrecord),array(array("ID_SERIE"=>1)));
f_check("absent list",f_apicollectionall("/movements/2",array(),"movies",array()),array());

echo "\n".$lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
?>
