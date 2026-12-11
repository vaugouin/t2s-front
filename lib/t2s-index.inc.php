<?php
//The index and search pages of the genres, companies, networks, crew jobs and keywords. They read
//GET /index/{kind} of the API, one page at a time, and link each record to its page.
include_once(__DIR__."/api-list-pagination.inc.php");

if (!defined('T2S_INDEX_ROWS_PER_PAGE')) {
	define('T2S_INDEX_ROWS_PER_PAGE', 100);
}

function f_t2sindexfetch($strkind,$strsearch,$lngpage) {
	//Purpose: One page of the records of a kind, all of them or those matching a search
	//Params:	$strkind: genre, company, network or keyword
	//			$strsearch: Text to look for in the names, "" for every record
	//			$lngpage: Page asked for; the API brings it back within the last one
	//Returns: The answer of the API, or null when it did not answer
	global $struilang;
	$arrquery=array("ui_language"=>$struilang,"page"=>max(1,(int)$lngpage),"rows_per_page"=>T2S_INDEX_ROWS_PER_PAGE);
	if ($strsearch!="") {
		$arrquery["search"]=$strsearch;
	}
	$inthttpcode=0;
	$strerror="";
	$arranswer=f_apiget("/index/".$strkind,$arrquery,$inthttpcode,$strerror);
	if (!is_array($arranswer) || !isset($arranswer["rows"]) || !is_array($arranswer["rows"])) {
		return null;
	}
	return $arranswer;
}

function f_t2sindexrowhtml($strkind,$rstemp) {
	//Purpose: One record of an index: its name linked to its page, then what tells it apart
	//Params:	$strkind: genre, company, network, job or keyword
	//			$rstemp: A row of GET /index/{kind}
	//Returns: HTML
	global $struilang;
	$arrpages=array("genre"=>"genre.php?genreid=","company"=>"company.php?companyid=","network"=>"network.php?networkid=","keyword"=>"keyword.php?keywordid=","job"=>"job.php?job=");
	$lngid=f_stringtolong($rstemp["ID"] ?? 0);
	$strname=trim((string)($rstemp["NAME"] ?? ""));
	//A crew job has no number: the job itself is its key
	$strkey=($strkind=="job" ? rawurlencode($strname) : (string)$lngid);
	$strhtml="<h2><a href=\"".f_htmlattr($arrpages[$strkind].$strkey)."\">".f_htmlspecialchars($strname);
	if ($strkind=="keyword") {
		$strnameen=trim((string)($rstemp["NAME_EN"] ?? ""));
		if ($struilang!="en" && $strnameen!="" && $strnameen!=$strname) {
			$strhtml.=" (".f_htmlspecialchars($strnameen).")";
		}
	}
	//Hook index.row.badge: marks added by the plugins beside the name
	if ($strkind!="keyword" && $strkind!="job") {
		$strhtml.=f_pluginhtml("index.row.badge",array("type"=>$strkind,"id"=>$lngid));
	}
	$strhtml.="</a>";
	$arrdetails=array();
	if ($strkind=="genre") {
		if (!empty($rstemp["APPLIES_TO_MOVIE"])) {
			$arrdetails[]=get_movie_string('lib_movies_section');
		}
		if (!empty($rstemp["APPLIES_TO_SERIE"])) {
			$arrdetails[]=get_movie_string('lib_tv_shows_section');
		}
	} elseif ($strkind=="company" || $strkind=="network" || $strkind=="job") {
		$lngmovies=f_stringtolong($rstemp["MOVIE_COUNT"] ?? 0);
		$lngseries=f_stringtolong($rstemp["SERIE_COUNT"] ?? 0);
		if ($lngmovies>0) {
			$arrdetails[]=get_movie_string('lib_movies_section').": ".$lngmovies;
		}
		if ($lngseries>0) {
			$arrdetails[]=get_movie_string('lib_tv_shows_section').": ".$lngseries;
		}
	}
	if (count($arrdetails)>0) {
		$strhtml.=" <small>(".f_htmlspecialchars(implode(", ",$arrdetails)).")</small>";
	}
	$strhtml.="</h2>";
	if ($strkind=="company" || $strkind=="network") {
		$arrplace=array();
		foreach (array(trim((string)($rstemp["HEADQUARTERS"] ?? "")), trim((string)($rstemp["COUNTRY_NAME"] ?? ($rstemp["ORIGIN_COUNTRY"] ?? "")))) as $strpart) {
			if ($strpart!="") {
				$arrplace[]=$strpart;
			}
		}
		if (count($arrplace)>0) {
			$strhtml.="<p>".f_htmlspecialchars(implode(", ",$arrplace))."</p>";
		}
	}
	return $strhtml;
}

function f_t2sindexhtml($strkind,$arranswer,$strscript,$arrids) {
	//Purpose: The records of one page, between two page navigations
	//Params:	$strkind: genre, company, network or keyword
	//			$arranswer: The answer of GET /index/{kind}
	//			$strscript, $arrids: This page and the parameters it keeps (the search), for
	//			the links to the other pages
	//Returns: HTML
	$arrpageinfo=f_apilistpageinfo((int)($arranswer["page"] ?? 1),(int)($arranswer["rows_per_page"] ?? T2S_INDEX_ROWS_PER_PAGE),(int)($arranswer["total_rows"] ?? 0));
	$strnav=f_apilistpaginationhtml($strscript,$arrids,"index_page",$arrpageinfo,"");
	$strhtml=$strnav;
	foreach ($arranswer["rows"] as $rstemp) {
		$strhtml.=f_t2sindexrowhtml($strkind,$rstemp);
	}
	return $strhtml.$strnav;
}

function f_t2sindexpage($strkind,$strtitlekey,$stritemkey) {
	//Purpose: A whole index page: every record of a kind, one page at a time
	//Params:	$strkind: genre, company or network
	//			$strtitlekey, $stritemkey: Strings of the title and of the unit of the count
	$arranswer=f_t2sindexfetch($strkind,"",f_apirequestlong("index_page"));
	if (is_array($arranswer)) {
		f_headerdisplay(get_movie_string($strtitlekey));
		echo "<h1>".get_movie_string($strtitlekey).": ".(int)($arranswer["total_rows"] ?? 0)." ".get_movie_string($stritemkey)."</h1>";
		echo f_t2sindexhtml($strkind,$arranswer,basename($_SERVER['SCRIPT_NAME'] ?? ($strkind."s.php")),array());
		f_footerdisplay();
	} else {
		$strmessage=get_movie_string('lib_api_not_available');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}

function f_t2sindexsearchpage($strkind,$strscript,$strtitlekey,$arrexamples) {
	//Purpose: A whole search page: the form, the matching records one page at a time, then
	//			examples of searches
	//Params:	$strkind: company, job or keyword
	//			$strscript: This page, such as "company-search.php"
	//			$strtitlekey: String of the title
	//			$arrexamples: Searches offered as links
	$strsearch=f_apirequeststring("search");
	f_headerdisplay(get_movie_string($strtitlekey));
	echo "<h1><a href=\"".f_htmlattr($strscript)."\">".get_movie_string($strtitlekey)."</a></h1>";
	echo "<form method=\"GET\" name=\"frmmain\">";
	echo "<strong>".get_movie_string('lib_search_prompt')."</strong>&nbsp;";
	echo "<input type=\"text\" name=\"search\" id=\"search\" value=\"".f_htmlattr($strsearch)."\" class=\"responsive-input\" placeholder=\"".f_htmlattr(get_movie_string("lib_t2s_search_placeholder"))."\" maxlength=\"500\">";
	echo "<br />";
	echo "<input type=\"submit\" name=\"val\" value=\"".f_htmlattr(get_movie_string('lib_search_button'))."\" >";
	echo "</form>";
	if ($strsearch!="") {
		$arranswer=f_t2sindexfetch($strkind,$strsearch,f_apirequestlong("index_page"));
		if (is_array($arranswer)) {
			echo f_t2sindexhtml($strkind,$arranswer,$strscript,array("search"=>$strsearch));
		} else {
			echo "<p>".get_movie_string('lib_api_not_available')."</p>";
		}
	}
	echo "<h1>".get_movie_string('lib_search_examples')."</h1>";
	foreach ($arrexamples as $strexample) {
		echo f_searchlink($strexample);
	}
	f_footerdisplay();
}
?>
