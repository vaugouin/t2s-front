<?php
/*
 * api-client.inc.php - reading the data of a page from the Text2SQL API
 *
 * A page that shows a record reads it from the API (GET /movements/{id}, GET /wikidata/{qid},
 * GET /wikipedia/{qid}, ...) instead of querying the database. The API key stays on the server:
 * the browser never sees it, and never calls the API for these pages.
 *
 * Loadable on its own: nothing runs when this file is included, so test/api-client-test.php
 * covers the URL building, the reading of an answer and the paging without a network. Only
 * f_apiget() opens a connection, and it reads its settings (the two URL slots, the default
 * slot, the key header) from the globals that lib/global-light.inc.php sets.
 *
 * The base URL is resolved at each call, never kept in a constant: switching the API to another
 * instance is a change of .env, and the next request must follow it.
 */

//Rows asked for per page of an embedded list (movies of a movement, cast of a movie). It is
//the maximum the API accepts: a larger value is clamped there, a smaller one costs more calls.
define('T2S_API_ROWS_PER_PAGE', 200);

//Pages read at most for one list: 200 pages of 200 rows is far above the longest list of the
//site, and stops a loop if the API ever answered a total it cannot serve.
define('T2S_API_MAX_PAGES', 200);

function f_apirequestlong($strname) {
	//Purpose: A positive integer parameter of the request (the identifier of a record)
	//Params:	$strname: Name of the parameter, read in the query string, then in the form
	//Returns: The integer, or 0 when the parameter is absent or is not a whole number
	//
	//The general reader of request parameters cleans a value for a database it has to be
	//connected to. A page with no connection reads its identifier here: digits only, so
	//nothing is left to clean.
	$varvalue=$_GET[$strname] ?? ($_POST[$strname] ?? "");
	if (!is_string($varvalue) || !preg_match('/^[0-9]{1,18}$/',trim($varvalue))) {
		return 0;
	}
	return (int)trim($varvalue);
}

function f_apiurl($strbaseurl,$strpath,$arrquery=array()) {
	//Purpose: Builds the URL of an API call
	//Params:	$strbaseurl: Base URL of the API, with or without a trailing slash
	//			$strpath: Path, such as "/movements/12" (each segment is encoded here)
	//			$arrquery: Query parameters; an entry whose value is null is left out
	//Returns: The URL, or "" when the base URL is empty
	$strbaseurl=rtrim(trim((string)$strbaseurl),"/");
	if ($strbaseurl=="") {
		return "";
	}
	$arrsegments=array();
	foreach (explode("/",trim((string)$strpath,"/")) as $strsegment) {
		$arrsegments[]=rawurlencode($strsegment);
	}
	$strurl=$strbaseurl."/".implode("/",$arrsegments);
	$arrkept=array();
	foreach ($arrquery as $strname=>$varvalue) {
		if ($varvalue!==null) {
			$arrkept[$strname]=$varvalue;
		}
	}
	if ($arrkept) {
		$strurl.="?".http_build_query($arrkept);
	}
	return $strurl;
}

function f_apidecode($varresponse,$inthttpcode,&$strerror="") {
	//Purpose: Reads the answer of an API call
	//Params:	$varresponse: Raw body, or false when the transport failed
	//			$inthttpcode: HTTP status of the answer
	//			$strerror: set by reference, "" on success
	//Returns: The decoded object (array), or null on any failure. A 404 is a failure like the
	//			others here: the page tells it apart by $inthttpcode, to say "not found".
	$strerror="";
	if ($varresponse===false || $varresponse===null) {
		$strerror="Transport error";
		return null;
	}
	if ($inthttpcode<200 || $inthttpcode>=300) {
		$strerror="HTTP ".$inthttpcode;
		return null;
	}
	$arrresponse=json_decode((string)$varresponse,true);
	if (json_last_error()!==JSON_ERROR_NONE || !is_array($arrresponse)) {
		$strerror="Invalid JSON response";
		return null;
	}
	return $arrresponse;
}

function f_apipagesneeded($lngtotal,$lngreturned,$lngrowsperpage=T2S_API_ROWS_PER_PAGE) {
	//Purpose: Number of pages still to read after the first one, for a list of $lngtotal rows
	//Params:	$lngtotal: Total the API announced for the list
	//			$lngreturned: Rows of the first page
	//			$lngrowsperpage: Page size the first page was asked with
	//Returns: 0 when the first page holds everything, else the number of following pages,
	//			capped so that a wrong total cannot loop
	$lngtotal=(int)$lngtotal;
	$lngreturned=(int)$lngreturned;
	$lngrowsperpage=(int)$lngrowsperpage;
	if ($lngrowsperpage<=0 || $lngreturned<$lngrowsperpage || $lngtotal<=$lngreturned) {
		return 0;
	}
	$lngpages=(int)ceil($lngtotal/$lngrowsperpage)-1;
	return min($lngpages,T2S_API_MAX_PAGES-1);
}

function f_apibaseurl() {
	//Purpose: Base URL of the API instance the current request reads its records from
	//Returns: The URL of the default slot ($strtext2sqlapicolor). In private mode, when an
	//			instance was chosen by name on the settings page, the Green slot, which
	//			lib/global-light.inc.php has pointed at that instance: a reserve instance can
	//			then be tried on the record pages before the clients are switched to it.
	global $strtext2sqlapicolor;
	global $strtext2sqlapibluedomainurl;
	global $strtext2sqlapigreendomainurl;
	global $strtext2sqlapiinstancechosen;

	if (isset($strtext2sqlapiinstancechosen) && $strtext2sqlapiinstancechosen!="") {
		return (string)$strtext2sqlapigreendomainurl;
	}
	return (string)((isset($strtext2sqlapicolor) && $strtext2sqlapicolor=="Green") ? $strtext2sqlapigreendomainurl : $strtext2sqlapibluedomainurl);
}

function f_apiget($strpath,$arrquery=array(),&$inthttpcode=0,&$strerror="") {
	//Purpose: GET on the Text2SQL API, for the data of a page
	//Params:	$strpath: Path, such as "/movements/12"
	//			$arrquery: Query parameters
	//			$inthttpcode, $strerror: set by reference, for the page to tell "not found"
	//			(404) from "the API does not answer"
	//Returns: Decoded answer (array), or null on any failure
	global $strtext2sqlapikeyname;
	global $strtext2sqlapikeyvalue;

	$inthttpcode=0;
	$strurl=f_apiurl(f_apibaseurl(),$strpath,$arrquery);
	if ($strurl=="" || !function_exists("curl_init")) {
		$strerror="API not configured";
		return null;
	}
	$curl=curl_init();
	curl_setopt_array($curl, array(
		CURLOPT_URL => $strurl,
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_ENCODING => '',
		//A record answers in well under a second; the longest lists and articles take a few.
		//Thirty seconds never hangs a page behind an API that stopped answering.
		CURLOPT_CONNECTTIMEOUT => 5,
		CURLOPT_TIMEOUT => 30,
		CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
		CURLOPT_HTTPGET => true,
		CURLOPT_HTTPHEADER => array($strtext2sqlapikeyname.": ".$strtext2sqlapikeyvalue),
	));
	$varresponse=curl_exec($curl);
	$inthttpcode=(int)curl_getinfo($curl,CURLINFO_HTTP_CODE);
	return f_apidecode($varresponse,$inthttpcode,$strerror);
}

function f_apicollectionall($strpath,$arrquery,$strcollection,$arrrecord,&$strerror="") {
	//Purpose: Every row of one embedded list of a record, beyond the page the record came with
	//Params:	$strpath, $arrquery: The call that returned $arrrecord (asked with
	//			rows_per_page = T2S_API_ROWS_PER_PAGE)
	//			$strcollection: Name of the list ("movies", "series", ...)
	//			$arrrecord: The decoded record, with its first page and its "pagination" block
	//			$strerror: set by reference when a following page could not be read
	//Returns: The rows (array). The pages already read are kept when a later one fails: a
	//			long list cut short is better than no list.
	$strerror="";
	$arrrows=(isset($arrrecord[$strcollection]) && is_array($arrrecord[$strcollection])) ? $arrrecord[$strcollection] : array();
	$lngtotal=isset($arrrecord["pagination"][$strcollection]["total"]) ? (int)$arrrecord["pagination"][$strcollection]["total"] : count($arrrows);
	$lngpages=f_apipagesneeded($lngtotal,count($arrrows));
	for ($lngpage=2; $lngpage<=$lngpages+1; $lngpage++) {
		$arrpagequery=$arrquery;
		$arrpagequery["collection"]=$strcollection;
		$arrpagequery["page"]=$lngpage;
		$arrpagequery["rows_per_page"]=T2S_API_ROWS_PER_PAGE;
		$arrpage=f_apiget($strpath,$arrpagequery,$inthttpcode,$strpageerror);
		if (!is_array($arrpage) || !isset($arrpage[$strcollection]) || !is_array($arrpage[$strcollection])) {
			$strerror=$strpageerror!="" ? $strpageerror : "Unexpected answer";
			break;
		}
		if (!$arrpage[$strcollection]) {
			break;
		}
		foreach ($arrpage[$strcollection] as $arrrow) {
			$arrrows[]=$arrrow;
		}
	}
	return $arrrows;
}

function f_apicollectiontotal($arrrecord,$strcollection) {
	//Purpose: Number of rows of an embedded list, as the API counts it
	//Returns: pagination.<list>.total, or the number of rows received when the block is absent
	if (isset($arrrecord["pagination"][$strcollection]["total"])) {
		return (int)$arrrecord["pagination"][$strcollection]["total"];
	}
	return (isset($arrrecord[$strcollection]) && is_array($arrrecord[$strcollection])) ? count($arrrecord[$strcollection]) : 0;
}
?>
