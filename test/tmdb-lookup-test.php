<?php
/*
 * tmdb-lookup-test.php - test for the pages whose source is TMDb (searches, trending lists)
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/tmdb-lookup-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * TMDb returns titles and persons the read-model may not hold; the API (/lookup/tmdb) says which
 * ones it holds. These cases pin f_apitmdblookup (ids grouped by kind, 100 per call, every kind
 * present, nothing when the API does not answer) and the link filter of the list functions
 * (f_listpageurl, f_linkopen, f_linkclose). The functions are read from the library files by name
 * and run alone, with f_apiget stubbed.
 */

function f_testfunction($strfile,$strname) {
	//Source of one top-level function of a library file, from its signature to its closing brace
	$strsrc=file_get_contents(__DIR__."/../lib/".$strfile);
	$lngstart=strpos($strsrc,"function ".$strname."(");
	$lngend=strpos($strsrc,"\n}\n",$lngstart);
	return substr($strsrc,$lngstart,$lngend-$lngstart+2);
}

$arrapicalls=array();
$blnapidown=false;
function f_apiget($strpath,$arrquery=array(),&$inthttpcode=0,&$strerror="") {
	global $arrapicalls,$blnapidown;
	$arrapicalls[]=array($strpath,$arrquery);
	if ($blnapidown) {
		return null;
	}
	$arranswer=array("movies"=>array(),"series"=>array(),"persons"=>array(),"collections"=>array(),"lists"=>array());
	foreach ($arrquery as $strkind=>$strids) {
		foreach (explode(",",$strids) as $strid) {
			//The read-model holds the even ids only
			if ((int)$strid%2==0) {
				$arranswer[$strkind][$strid]=($strkind=="collections" ? 1000+(int)$strid : array("ID_IMDB"=>"tt".$strid));
			}
		}
	}
	//As json_decode gives it: numeric object keys become integer keys
	return json_decode(json_encode($arranswer),true);
}

eval(f_testfunction("api-client.inc.php","f_apitmdblookup"));
eval('$arrlistpagefilter=null;');
eval(f_testfunction("global-light.inc.php","f_listpageurl"));
eval(f_testfunction("global-light.inc.php","f_linkopen"));
eval(f_testfunction("global-light.inc.php","f_linkclose"));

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

//f_apitmdblookup
$arrresult=f_apitmdblookup(array("movies"=>array(603,604,604,0,"x"),"collections"=>array(10)));
f_check("one call per asked kind",count($arrapicalls),2);
f_check("ids deduplicated, invalid ones dropped",$arrapicalls[0],array("/lookup/tmdb",array("movies"=>"603,604")));
f_check("every kind present",array_keys($arrresult),array("movies","series","persons","collections","lists"));
f_check("known movie with its fields",$arrresult["movies"]["604"] ?? null,array("ID_IMDB"=>"tt604"));
f_check("unknown movie absent",isset($arrresult["movies"]["603"]),false);
f_check("collection mapped to its page id",$arrresult["collections"]["10"] ?? null,1010);

$arrapicalls=array();
$arrresult=f_apitmdblookup(array("persons"=>range(1,250)));
f_check("100 ids per call",count($arrapicalls),3);
f_check("results of every call merged",count($arrresult["persons"]),125);

$arrapicalls=array();
$arrresult=f_apitmdblookup(array());
f_check("nothing asked, no call",count($arrapicalls),0);

$blnapidown=true;
$arrresult=f_apitmdblookup(array("movies"=>array(2)));
f_check("API down: nothing known",$arrresult["movies"],array());
$blnapidown=false;

//f_listpageurl, f_linkopen, f_linkclose
f_check("no filter: every row linked",f_listpageurl("movies",603,"movie.php?movieid=603"),"movie.php?movieid=603");
$arrlistpagefilter=f_apitmdblookup(array("movies"=>array(603,604)));
f_check("filter: known row linked",f_listpageurl("movies",604,"movie.php?movieid=604"),"movie.php?movieid=604");
f_check("filter: unknown row not linked",f_listpageurl("movies",603,"movie.php?movieid=603"),"");
f_check("filter: other kind not linked",f_listpageurl("series",604,"serie.php?serieid=604"),"");
f_check("anchor around a URL",f_linkopen("movie.php?movieid=604")."X".f_linkclose("movie.php?movieid=604"),"<a href=\"movie.php?movieid=604\">X</a>");
f_check("no anchor without a URL",f_linkopen("")."X".f_linkclose(""),"X");

echo $lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
?>
