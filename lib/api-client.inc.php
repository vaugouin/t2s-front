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
 * f_apiget() opens a connection, and it reads its settings (the two URL slots, the key header) from the globals that lib/global-light.inc.php sets.
 *
 * The base URL is resolved at each call, never kept in a constant: switching the API to another
 * instance is a change of .env, and the next request must follow it.
 */

//Rows asked for per page of an embedded list (movies of a movement, cast of a movie). It is
//the maximum the API accepts, so that a list of several thousand rows costs one or two calls.
//An API that accepts fewer answers with its own page size, which the paging then follows.
define('T2S_API_ROWS_PER_PAGE', 5000);

//Pages read at most for one list: far above what the longest list of the site needs, it
//stops a loop if the API ever answered a total it cannot serve.
define('T2S_API_MAX_PAGES', 200);

//The slot every public and demo page calls: TEXT2SQL_API_BLUE_URL of the .env. The switch of the
//clients rewrites that URL to the instance in service, whatever its colour, so the slot's name
//says nothing about the instance behind it. The other slot (TEXT2SQL_API_GREEN_URL) serves private
//mode only: trying a reserve instance before the clients are switched to it.
//It replaced an editable colour variable on 2026-12-19: that variable stayed "Blue" for months
//while the API in service was green or brown, and misled whoever read it.
define('T2S_API_LIVE_SLOT', 'Blue');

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

function f_apirequeststring($strname,$lngmaxlength=500) {
	//Purpose: A text parameter of the request (a search, a filter, a sort key)
	//Params:	$strname: Name of the parameter, read in the query string, then in the form
	//			$lngmaxlength: Characters kept at most
	//Returns: The text as it was typed, or "" when the parameter is absent or is not a text
	//
	//The value is NOT escaped: nothing here knows where it goes. It is sent to the API as a
	//query parameter (f_apiurl encodes it) and must be escaped where it is written into a page
	//(f_htmlattr or htmlspecialchars). Only what no destination accepts is removed: invalid
	//UTF-8, control characters, outer spaces, and anything beyond the length kept.
	$varvalue=$_GET[$strname] ?? ($_POST[$strname] ?? "");
	if (!is_string($varvalue) || !mb_check_encoding($varvalue,"UTF-8")) {
		return "";
	}
	$strvalue=trim((string)preg_replace('/[\x00-\x1F\x7F]+/u'," ",$varvalue));
	return mb_substr($strvalue,0,max(0,(int)$lngmaxlength),"UTF-8");
}

function f_apirequestchoice($strname,$arrallowed,$strdefault="") {
	//Purpose: A parameter of the request that only takes one of a few known values
	//Params:	$strname: Name of the parameter
	//			$arrallowed: Accepted values
	//			$strdefault: Value returned for anything else
	//Returns: The value when it is one of $arrallowed, else $strdefault
	$strvalue=f_apirequeststring($strname,100);
	return in_array($strvalue,$arrallowed,true) ? $strvalue : $strdefault;
}

function f_apitimestamp($vartimestamp) {
	//Purpose: A date and time of the API, written as the pages have always shown it
	//Params:	$vartimestamp: "2026-05-20T10:34:20" (the API's form), or anything else
	//Returns: "2026-05-20 10:34:20"; any other value comes back as a string, unchanged
	$strtimestamp=(string)($vartimestamp ?? "");
	if (preg_match('/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2}:\d{2})/',$strtimestamp,$arrmatch)) {
		return $arrmatch[1]." ".$arrmatch[2];
	}
	return $strtimestamp;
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
	//Returns: The URL of the live slot (T2S_API_LIVE_SLOT). In private mode, when an
	//			instance was chosen by name on the settings page, the Green slot, which
	//			lib/global-light.inc.php has pointed at that instance: a reserve instance can
	//			then be tried on the record pages before the clients are switched to it.
	global $strtext2sqlapibluedomainurl;
	global $strtext2sqlapigreendomainurl;
	global $strtext2sqlapiinstancechosen;

	if (isset($strtext2sqlapiinstancechosen) && $strtext2sqlapiinstancechosen!="") {
		return (string)$strtext2sqlapigreendomainurl;
	}
	return (string)(T2S_API_LIVE_SLOT=="Green" ? $strtext2sqlapigreendomainurl : $strtext2sqlapibluedomainurl);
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
	//The page size is the one the API answered with: it may be smaller than the one asked for.
	$lngrowsperpage=isset($arrrecord["pagination"][$strcollection]["rows_per_page"]) ? (int)$arrrecord["pagination"][$strcollection]["rows_per_page"] : T2S_API_ROWS_PER_PAGE;
	$lngpages=f_apipagesneeded($lngtotal,count($arrrows),$lngrowsperpage);
	for ($lngpage=2; $lngpage<=$lngpages+1; $lngpage++) {
		$arrpagequery=$arrquery;
		$arrpagequery["collection"]=$strcollection;
		$arrpagequery["page"]=$lngpage;
		$arrpagequery["rows_per_page"]=$lngrowsperpage;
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

function f_apicollectionpage($strpath,$arrquery,$strcollection,&$lngpage,$lngrowsperpage,&$lngtotal) {
	//Purpose: One page of one embedded list of a record, for a sheet that pages its lists itself
	//Params:	$strpath, $arrquery: The record and the parameters that shape the list (role, sort)
	//			$strcollection: Name of the list
	//			$lngpage: Page asked for; set by reference to the page actually read, which is the
	//			last one when the page asked for is beyond it (a link kept from an older, longer list)
	//			$lngrowsperpage: Rows per page of the sheet
	//			$lngtotal: set by reference to the number of rows of the whole list
	//Returns: The rows of the page (array), empty when the list is empty or the API did not answer
	$lngpage=max(1,(int)$lngpage);
	$lngrowsperpage=max(1,(int)$lngrowsperpage);
	$lngtotal=0;
	$arrquery["collection"]=$strcollection;
	$arrquery["rows_per_page"]=$lngrowsperpage;
	for ($inttry=0; $inttry<2; $inttry++) {
		$arrquery["page"]=$lngpage;
		$arrpage=f_apiget($strpath,$arrquery);
		$arrrows=(is_array($arrpage) && isset($arrpage[$strcollection]) && is_array($arrpage[$strcollection])) ? $arrpage[$strcollection] : array();
		$lngtotal=f_apicollectiontotal(is_array($arrpage) ? $arrpage : array(),$strcollection);
		if ($arrrows || $lngpage==1) {
			return $arrrows;
		}
		//Beyond the last page the API answers no row and no total: the total is read on the
		//first page, then the last page is read in place of the one asked for.
		$arrquery["page"]=1;
		$arrquery["rows_per_page"]=1;
		$arrfirst=f_apiget($strpath,$arrquery);
		$lngtotal=f_apicollectiontotal(is_array($arrfirst) ? $arrfirst : array(),$strcollection);
		$arrquery["rows_per_page"]=$lngrowsperpage;
		if ($lngtotal<=0) {
			$lngpage=1;
			return array();
		}
		$lngpage=(int)ceil($lngtotal/$lngrowsperpage);
	}
	return array();
}

function f_apitmdblookup($arrids) {
	//Purpose: Which TMDb ids of an answer of TMDb itself (a search, the trending lists) have a
	//			page in the read-model, with the IMDb fields of their card
	//Params:	$arrids: ids per kind, array("movies"=>array(603,...), "series"=>..., "persons"=>...,
	//			"collections"=>..., "lists"=>...); kinds may be left out
	//Returns: The answer of /lookup/tmdb, every kind present: an array keyed by the TMDb id of
	//			the ids that have a record (movies and series map to ID_IMDB, IMDB_RATING,
	//			IMDB_VOTES, persons to ID_IMDB, collections and lists to the id of the collection
	//			page). When the API does not answer, the kinds stay empty: the page then links
	//			nothing, rather than rows whose page might not exist.
	$arrresult=array("movies"=>array(),"series"=>array(),"persons"=>array(),"collections"=>array(),"lists"=>array());
	foreach ($arrresult as $strkind=>$arrunused) {
		$arrkindids=array();
		foreach ((isset($arrids[$strkind]) && is_array($arrids[$strkind])) ? $arrids[$strkind] : array() as $varid) {
			if ((int)$varid>0) {
				$arrkindids[(int)$varid]=true;
			}
		}
		//The API takes at most 100 ids of a kind per call
		foreach (array_chunk(array_keys($arrkindids),100) as $arrchunk) {
			$arranswer=f_apiget("/lookup/tmdb",array($strkind=>implode(",",$arrchunk)));
			if (is_array($arranswer) && isset($arranswer[$strkind]) && is_array($arranswer[$strkind])) {
				$arrresult[$strkind]=$arrresult[$strkind]+$arranswer[$strkind];
			}
		}
	}
	return $arrresult;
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
