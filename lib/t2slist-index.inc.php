<?php
//The curated lists of the read-model, shared by the list index (lists.php) and the list search
//(list-search.php). Both read GET /lists of the API and link each list to t2slist.php.

function f_t2slistindexfetch($strsearch,&$inthttpcode=0) {
	//Purpose: The curated lists, all of them or those matching a search
	//Params:	$strsearch: Text to look for in the names and the overview, "" for every list
	//			$inthttpcode: set by reference, 0 when the API did not answer
	//Returns: The rows of the answer, or null when the API did not answer
	global $struilang;
	$arrquery=array("ui_language"=>$struilang);
	if ($strsearch!="") {
		$arrquery["search"]=$strsearch;
	}
	$strerror="";
	$arranswer=f_apiget("/lists",$arrquery,$inthttpcode,$strerror);
	if (!is_array($arranswer) || !isset($arranswer["lists"]) || !is_array($arranswer["lists"])) {
		return null;
	}
	return $arranswer["lists"];
}

function f_t2slistindexfailuremessage($inthttpcode) {
	//Purpose: What to say when the lists could not be read: an API that answered but has no
	//			list index (one older than GET /lists answers 404) lacks the feature, an API that
	//			did not answer is unavailable
	//Params:	$inthttpcode: the HTTP code of the call, 0 when the API did not answer
	//Returns: The message, in the language of the page
	if ($inthttpcode>=400 && $inthttpcode<500 && $inthttpcode!=401 && $inthttpcode!=403 && $inthttpcode!=429) {
		return get_movie_string('lib_page_details_unavailable');
	}
	return get_movie_string('lib_api_not_available');
}

function f_t2slistindexrowhtml($rstemplist) {
	//Purpose: One list of the index: its name linked to its page, the number of movies and
	//			series it holds, then its overview
	//Params:	$rstemplist: A row of GET /lists
	//Returns: HTML
	$lnglistid=f_stringtolong($rstemplist["ID_T2S_LIST"] ?? 0);
	$strlistname=trim((string)($rstemplist["LIST_NAME"] ?? ""));
	$strlistoverview=trim((string)($rstemplist["OVERVIEW"] ?? ""));
	$arrcounts=array();
	$lngmovies=f_stringtolong($rstemplist["MOVIE_COUNT"] ?? 0);
	$lngseries=f_stringtolong($rstemplist["SERIE_COUNT"] ?? 0);
	if ($lngmovies>0) {
		$arrcounts[]=get_movie_string('lib_movies_section').": ".$lngmovies;
	}
	if ($lngseries>0) {
		$arrcounts[]=get_movie_string('lib_tv_shows_section').": ".$lngseries;
	}
	$strhtml="<h2><a href=\"".f_htmlattr("t2slist.php?listid=".$lnglistid)."\">".f_htmlspecialchars($strlistname)."</a>";
	if (count($arrcounts)>0) {
		$strhtml.=" <small>(".f_htmlspecialchars(implode(", ",$arrcounts)).")</small>";
	}
	$strhtml.="</h2>";
	if ($strlistoverview!="") {
		$strhtml.="<p>".f_htmlspecialchars($strlistoverview)."</p>";
	}
	return $strhtml;
}
?>
