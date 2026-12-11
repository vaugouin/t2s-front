<?php
//The pages of a keyword, an original language and a crew job: a heading, then the movies,
//the series and, for a job, the persons, each list one page at a time. The record and the
//first page of each list come in one call to the API; another page comes from a targeted call
//(see lib/api-list-pagination.inc.php).
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/api-list-pagination.inc.php");

function f_t2sworkpagefetch($strapipath,&$arrapiquery,&$inthttpcode) {
	//Purpose: The record and the first page of its lists, each row with what a full card shows
	//Params:	$strapipath: Path of the record, such as "/keywords/818"
	//			$arrapiquery: set by reference, the query of the call, for the other pages
	//			$inthttpcode: set by reference, 404 for an unknown record, 0 when the API did not answer
	//Returns: The record, or null
	global $struilang;
	$arrapiquery=array("ui_language"=>$struilang,"row_detail"=>"card","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
	$strerror="";
	$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strerror);
	return is_array($rstemp) ? $rstemp : null;
}

function f_t2sworkpagelists($strapipath,$arrapiquery,$rstemp,$strscript,$arrids,$arrlists) {
	//Purpose: The sections of the lists of a record, each with its count and navigation
	//Params:	$strapipath, $arrapiquery, $rstemp: the call and its answer
	//			$strscript, $arrids: this page and the parameters that identify the record
	//			$arrlists: the lists to draw, among "movies", "series", "persons"
	//Echoes the sections
	$arrsections=array(
		"movies"=>array("🎬","lib_movies_section","movie_page"),
		"series"=>array("📺","lib_series_section","serie_page"),
		"persons"=>array("👤","lib_persons_section","person_page"),
	);
	foreach ($arrlists as $strlist) {
		list($stricon,$strtitlekey,$strparam)=$arrsections[$strlist];
		$arrpage=f_apilistpage($strapipath,$arrapiquery,$strlist,$rstemp,$strparam,$strscript,$arrids,$strlist);
		echo f_moviesectionopen($strlist,$stricon,get_movie_string($strtitlekey).": ".$arrpage["total"],1);
		echo $arrpage["nav"];
		echo "<table>";
		foreach ($arrpage["rows"] as $rstemprow) {
			if ($strlist=="movies") {
				f_movielistdisplay((int)($rstemprow['ID_MOVIE'] ?? 0),(string)($rstemprow['MOVIE_TITLE'] ?? ''),(string)($rstemprow['ORIGINAL_TITLE'] ?? ''),"",(string)($rstemprow['DAT_RELEASE'] ?? ''),trim((string)($rstemprow['ID_IMDB'] ?? '')),$rstemprow['IMDB_RATING'] ?? '',trim((string)($rstemprow['OVERVIEW'] ?? '')),(string)($rstemprow['POSTER_PATH'] ?? ''),(string)($rstemprow['GENRES'] ?? ''),3,0,"float",$rstemprow['IMDB_VOTES'] ?? 0);
			} elseif ($strlist=="series") {
				f_serielistdisplay((int)($rstemprow['ID_SERIE'] ?? 0),(string)($rstemprow['SERIE_TITLE'] ?? ''),(string)($rstemprow['ORIGINAL_TITLE'] ?? ''),"",(string)($rstemprow['DAT_FIRST_AIR'] ?? ''),(string)($rstemprow['DAT_LAST_AIR'] ?? ''),trim((string)($rstemprow['ID_IMDB'] ?? '')),$rstemprow['IMDB_RATING'] ?? '',trim((string)($rstemprow['OVERVIEW'] ?? '')),(string)($rstemprow['POSTER_PATH'] ?? ''),(string)($rstemprow['GENRES'] ?? ''),3,0,"float",$rstemprow['IMDB_VOTES'] ?? 0);
			} else {
				//A person outside the catalogue (IN_READ_MODEL 0) has no page: no link
				$strcaption=isset($rstemprow['CREDITS']) ? get_movie_string('lib_job_credits').": ".(int)$rstemprow['CREDITS'] : "";
				f_personlistdisplay((int)($rstemprow['ID_PERSON'] ?? 0),f_htmlspecialchars((string)($rstemprow['PERSON_NAME'] ?? '')),"","","","",(string)($rstemprow['PROFILE_PATH'] ?? ''),3,$strcaption,((int)($rstemprow['IN_READ_MODEL'] ?? 1)!==0));
			}
		}
		echo "</table>";
		echo $arrpage["nav"];
	}
	echo f_moviesectionclose();
}

function f_t2sworkpage($strapipath,$strscript,$arrids,$arrlists,$fntitle,$strpluginpage,$strnotfoundkey) {
	//Purpose: A whole page of a keyword, a language or a job
	//Params:	$strapipath: Path of the record in the API
	//			$strscript, $arrids: this page and the parameters that identify the record
	//			$arrlists: the lists to draw
	//			$fntitle: function(record) -> the heading, plain text (escaped here)
	//			$strpluginpage: name of the page for the plugin hooks
	//			$strnotfoundkey: string shown for an unknown record
	$arrapiquery=array();
	$inthttpcode=0;
	$rstemp=f_t2sworkpagefetch($strapipath,$arrapiquery,$inthttpcode);
	if (is_array($rstemp)) {
		$strtitle=(string)$fntitle($rstemp);
		f_headerdisplay(f_htmlspecialchars($strtitle));
		echo "<h1>".f_htmlspecialchars($strtitle)."</h1>";
		f_moviesectionreset($arrlists);
		ob_start();
		//Hook entity.status: lines of the plugins under the heading
		echo f_pluginhtml("entity.status",array("type"=>$strpluginpage,"id"=>reset($arrids)));
		f_t2sworkpagelists($strapipath,$arrapiquery,$rstemp,$strscript,$arrids,$arrlists);
		//Hook page.beforefooter: blocks of the plugins at the end of the page
		echo f_pluginhtml("page.beforefooter",array("page"=>$strpluginpage));
		//The anchor bar is built from the sections seen: it goes before the buffered body
		$strfichebody=ob_get_clean();
		echo f_movieanchorbar();
		echo $strfichebody;
		f_footerdisplay();
	} else {
		$strmessage=get_movie_string($inthttpcode==404 ? $strnotfoundkey : 'lib_api_not_available');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}
?>
