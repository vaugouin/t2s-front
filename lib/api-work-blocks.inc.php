<?php

/**
 * Blocks of the movie and series pages drawn from the answers of the API.
 *
 * The movie and series pages read their record with page_details=1 (see the API, GET
 * /movies/{id} and /series/{id}), which adds the blocks a page shows beside the record:
 * every credit, keywords, country and language names, watch providers, release dates,
 * Wikidata budgets and box office, the critical reception. These functions turn those
 * answers into the HTML the pages have always shown. They open no database connection:
 * test/api-work-blocks-test.php runs them alone.
 */

if (!function_exists('f_apiwatchcountryoptions')) {
	//Purpose: the countries of the watch-provider selector, in the language of the page
	//Params: $struilang the language of the page
	//Returns: an array country code => name, sorted by name; empty when the API did not answer
	function f_apiwatchcountryoptions($struilang) {
		static $arrcache=array();
		if (isset($arrcache[$struilang])) {
			return $arrcache[$struilang];
		}
		$arrcountries=array();
		$arranswer=f_apiget("/countries",array("ui_language"=>$struilang));
		foreach ((is_array($arranswer) && isset($arranswer['countries']) && is_array($arranswer['countries'])) ? $arranswer['countries'] : array() as $arrcountry) {
			$strcode=f_workpropertycountrycode($arrcountry['COUNTRY_CODE'] ?? '');
			if ($strcode!="") {
				$strname=trim((string)($arrcountry['COUNTRY_NAME'] ?? ''));
				$arrcountries[$strcode]=($strname!="" ? $strname : $strcode);
			}
		}
		$arrcache[$struilang]=$arrcountries;
		return $arrcountries;
	}
}

if (!function_exists('f_apiwatchcountryresolve')) {
	//Purpose: the watch country of the visitor: the watch_country parameter when it names a
	//	country of the selector (kept a year in a cookie), else the cookie, else none. A
	//	parameter naming no known country clears the cookie, as the page always did.
	//Params: $arrcountries the selector countries, from f_apiwatchcountryoptions
	//Returns: the two-letter code, "" when the visitor has chosen none
	function f_apiwatchcountryresolve($arrcountries) {
		$strcookiename="watch_country";
		if (isset($_GET[$strcookiename]) || isset($_POST[$strcookiename])) {
			$strcode=f_workpropertycountrycode(f_apirequeststring($strcookiename,10));
			if ($strcode!="" && isset($arrcountries[$strcode])) {
				if (!headers_sent()) {
					setcookie($strcookiename, $strcode, time()+(365*24*60*60), "/");
				}
				$_COOKIE[$strcookiename]=$strcode;
				return $strcode;
			}
			if (!headers_sent()) {
				setcookie($strcookiename, "", time()-3600, "/");
			}
			unset($_COOKIE[$strcookiename]);
			return "";
		}
		if (isset($_COOKIE[$strcookiename])) {
			$strcode=f_workpropertycountrycode($_COOKIE[$strcookiename]);
			if ($strcode!="" && isset($arrcountries[$strcode])) {
				return $strcode;
			}
		}
		return "";
	}
}

if (!function_exists('f_apinamedlinks')) {
	//Purpose: a comma-separated line of links, one per row whose name is not empty
	//Params: $arrrows the rows; $strnamekey the key of the (already localized) name;
	//	$stridkey the key of the id; $strurlprefix the page the id is appended to;
	//	$blnescape true to escape the name
	//Returns: the HTML of the line, "" when no row has a name
	function f_apinamedlinks($arrrows, $strnamekey, $stridkey, $strurlprefix, $blnescape=false) {
		$arrparts=array();
		foreach (is_array($arrrows) ? $arrrows : array() as $arrrow) {
			$strname=trim((string)($arrrow[$strnamekey] ?? ''));
			$strid=trim((string)($arrrow[$stridkey] ?? ''));
			if ($strname=="" || $strid=="") {
				continue;
			}
			$arrparts[]="<a href=\"".$strurlprefix.rawurlencode($strid)."\">".($blnescape ? f_htmlspecialchars($strname) : $strname)."</a>";
		}
		return implode(", ",$arrparts);
	}
}

if (!function_exists('f_apiomdbhtml')) {
	//Purpose: the review aggregator lines of a work: Rotten Tomatoes, Metacritic, the awards
	//	summary and the US box office of OMDb, as the page always showed them
	//Params: $arrrecord the record of the work (RT_SCORE, METACRITIC_SCORE, OMDB_AWARDS,
	//	OMDB_BOX_OFFICE_USD)
	//Returns: the HTML of the lines, "" when the work has none of them
	function f_apiomdbhtml($arrrecord) {
		$strhtml="";
		if (trim((string)($arrrecord['RT_SCORE'] ?? ''))!="") {
			$strhtml.="<p><strong>".get_movie_string('lib_omdb_rotten_tomatoes').":</strong> ".(int)$arrrecord['RT_SCORE']."&nbsp;%</p>";
		}
		$lngmc=(int)($arrrecord['METACRITIC_SCORE'] ?? 0);
		if ($lngmc>0) {
			$strhtml.="<p><strong>".get_movie_string('lib_omdb_metacritic').":</strong> ".$lngmc."/100</p>";
		}
		$strawards=trim((string)($arrrecord['OMDB_AWARDS'] ?? ''));
		if ($strawards!="") {
			$strhtml.="<p><strong>".get_movie_string('lib_omdb_awards').":</strong> ".f_htmlspecialchars($strawards)."</p>";
		}
		$dblboxoffice=(float)($arrrecord['OMDB_BOX_OFFICE_USD'] ?? 0);
		if ($dblboxoffice>0) {
			$strhtml.="<p><strong>".get_movie_string('lib_omdb_box_office_us').":</strong> ".f_moneyformat($dblboxoffice)."</p>";
		}
		return $strhtml;
	}
}

if (!function_exists('f_apicreditstable')) {
	//Purpose: the cast or crew table of a movie or a series page: one row per person, the
	//	consecutive credits of one person joined on the same row, as the page always drew them
	//Params: $arrcredits the credits served by the API (page_details=1), cast then crew;
	//	$strcredittype "cast" or "crew"; $blnprivate true to link the character names
	//Returns: the HTML of the table
	function f_apicreditstable($arrcredits, $strcredittype, $blnprivate) {
		$strhtml="<table><tr>";
		$lngpersonidold=0;
		$lngrowindex=0;
		foreach (is_array($arrcredits) ? $arrcredits : array() as $arrcredit) {
			if (($arrcredit['CREDIT_TYPE'] ?? '')!==$strcredittype) {
				continue;
			}
			$lngpersonid=(int)($arrcredit['ID_PERSON'] ?? 0);
			$strname=(string)($arrcredit['PERSON_NAME'] ?? '');
			$strprofilepath=(string)($arrcredit['PROFILE_PATH'] ?? '');
			if ($strcredittype=="cast") {
				$strcharacter=(string)($arrcredit['CAST_CHARACTER'] ?? '');
				$strcredit=get_movie_string('lib_movie_character').": ".$strcharacter;
				if ($blnprivate) {
					$strcredit="<a href=\"character.php?character=".$strcharacter."\">".$strcredit."</a>";
				}
			} else {
				$strcredit=get_movie_string('lib_movie_department').": ".(string)($arrcredit['CREW_DEPARTMENT'] ?? '').", ".get_movie_string('lib_movie_job').": ".(string)($arrcredit['CREW_JOB'] ?? '');
			}
			if ($lngpersonidold==$lngpersonid) {
				//Same person with another credit
				$strhtml.=", ".$strcredit;
			} else {
				if ($lngrowindex>0) {
					$strhtml.="</td></tr><tr>";
				}
				$lngrowindex++;
				$strhtml.="<td valign=\"top\">";
				if (f_getpersonprofilepicture($strprofilepath,1)!="") {
					$strhtml.="<a href=\"person.php?personid=".$lngpersonid."\">".f_getpersoncreditimagehtml($strprofilepath,$strname)."<br /></a>";
				}
				$strhtml.="</td><td valign=\"top\">";
				$strhtml.="<a href=\"person.php?personid=".$lngpersonid."\">".$strname."</a> - ".$strcredit;
			}
			$lngpersonidold=$lngpersonid;
		}
		return $strhtml."</td></tr></table>";
	}
}

if (!function_exists('f_apiworkcardrow')) {
	//Purpose: draw one movie or series card from a row of the API, with what a full card shows
	//Params: $arrrow the row; $strtype "movie" or "serie"
	//Returns: nothing; the card is echoed, hooks included, by f_movielistdisplay / f_serielistdisplay
	function f_apiworkcardrow($arrrow, $strtype) {
		if ($strtype=="movie") {
			f_movielistdisplay((int)($arrrow['ID_MOVIE'] ?? 0),(string)($arrrow['MOVIE_TITLE'] ?? ''),(string)($arrrow['ORIGINAL_TITLE'] ?? ($arrrow['MOVIE_TITLE'] ?? '')),"",(string)($arrrow['DAT_RELEASE'] ?? ''),trim((string)($arrrow['ID_IMDB'] ?? '')),$arrrow['IMDB_RATING'] ?? '',trim((string)($arrrow['OVERVIEW'] ?? '')),(string)($arrrow['POSTER_PATH'] ?? ''),(string)($arrrow['GENRES'] ?? ''),3,0,"float",$arrrow['IMDB_VOTES'] ?? 0);
		} else {
			f_serielistdisplay((int)($arrrow['ID_SERIE'] ?? 0),(string)($arrrow['SERIE_TITLE'] ?? ''),(string)($arrrow['ORIGINAL_TITLE'] ?? ($arrrow['SERIE_TITLE'] ?? '')),"",(string)($arrrow['DAT_FIRST_AIR'] ?? ''),(string)($arrrow['DAT_LAST_AIR'] ?? ''),trim((string)($arrrow['ID_IMDB'] ?? '')),$arrrow['IMDB_RATING'] ?? '',trim((string)($arrrow['OVERVIEW'] ?? '')),(string)($arrrow['POSTER_PATH'] ?? ''),(string)($arrrow['GENRES'] ?? ''),3,0,"float",$arrrow['IMDB_VOTES'] ?? 0);
		}
	}
}

if (!function_exists('f_apineighbourcards')) {
	//Purpose: the similar or recommended titles of a work: a heading with their number, then
	//	their cards in the order TMDb ranks them; nothing at all when there is none
	//Params: $arrrows the rows (similar or recommendations, with row_detail=card);
	//	$strtype "movie" or "serie"; $strheadingkey the label key of the heading
	//Returns: nothing; echoes the heading and the cards
	function f_apineighbourcards($arrrows, $strtype, $strheadingkey) {
		$arrrows=is_array($arrrows) ? $arrrows : array();
		if (count($arrrows)<=0) {
			return;
		}
		echo "<a name=\"".$strheadingkey."\"></a><h2>".get_movie_string($strheadingkey).": ".count($arrrows)."</h2>";
		echo "<table>";
		foreach ($arrrows as $arrrow) {
			f_apiworkcardrow($arrrow, $strtype);
		}
		echo "</table>";
	}
}

if (!function_exists('f_apicollectionprevnext')) {
	//Purpose: the previous and next members of the collection of a work, each under a heading
	//	that names the collection. The API serves first the collection whose next member comes
	//	out soonest, the one the page always chose.
	//Params: $arrcontexts the collections_context of the record
	//Returns: nothing; echoes the headings and the cards, nothing when the work is in no collection
	function f_apicollectionprevnext($arrcontexts) {
		global $struilang;
		if (!is_array($arrcontexts) || !isset($arrcontexts[0]) || !is_array($arrcontexts[0])) {
			return;
		}
		$arrcontext=$arrcontexts[0];
		$strcollectionlink="";
		$strcollectionname=trim((string)($arrcontext['collection_name'] ?? ''));
		if ($strcollectionname!="") {
			$strcollectionlink=(($struilang=="fr")?" : ":": ")."<a href=\"t2scollection.php?collectionid=".(int)($arrcontext['ID_T2S_COLLECTION'] ?? 0)."\">".f_htmlspecialchars($strcollectionname)."</a>";
		}
		foreach (array("collection_previous"=>"lib_movie_collection_previous","collection_next"=>"lib_movie_collection_next") as $strkey=>$strheadingkey) {
			$arrrow=$arrcontext[$strkey] ?? null;
			if (!is_array($arrrow)) {
				continue;
			}
			echo "<a name=\"".$strheadingkey."\"></a><h2>".get_movie_string($strheadingkey).$strcollectionlink."</h2>";
			echo "<table>";
			if (($arrrow['ENTITY_TYPE'] ?? '')=="serie") {
				//A series member carries its first air date as DAT_RELEASE
				$arrrow['DAT_FIRST_AIR']=$arrrow['DAT_RELEASE'] ?? '';
				$arrrow['ORIGINAL_TITLE']=$arrrow['SERIE_TITLE'] ?? '';
				$arrrow['OVERVIEW']='';
				$arrrow['GENRES']='';
				f_apiworkcardrow($arrrow, "serie");
			} else {
				$arrrow['ORIGINAL_TITLE']=$arrrow['MOVIE_TITLE'] ?? '';
				$arrrow['OVERVIEW']='';
				$arrrow['GENRES']='';
				f_apiworkcardrow($arrrow, "movie");
			}
			echo "</table>";
		}
	}
}

if (!function_exists('f_apiadaptedsection')) {
	//Purpose: the works adapted from a movie or a series that is itself a source work, films
	//	then series, most recent first, each list paged on its own (adapt_movie_page,
	//	adapt_serie_page), 50 cards a page
	//Params: $strhostpage "movie" or "serie"; $lnghostid its id; $arrmovies and $arrseries the
	//	whole adapted_movies and adapted_series lists of the record
	//Returns: nothing; echoes the two sections, nothing when the work has no adaptation
	function f_apiadaptedsection($strhostpage, $lnghostid, $arrmovies, $arrseries) {
		$arrlists=array(
			"movie"=>array(is_array($arrmovies) ? $arrmovies : array(), "DAT_RELEASE", "ID_MOVIE", "lib_sourcework_movies", "adapted-movies"),
			"serie"=>array(is_array($arrseries) ? $arrseries : array(), "DAT_FIRST_AIR", "ID_SERIE", "lib_sourcework_series", "adapted-series"),
		);
		if (count($arrlists["movie"][0])<=0 && count($arrlists["serie"][0])<=0) {
			return;
		}
		$lngmoviepage=max(1, f_apirequestlong("adapt_movie_page"));
		$lngseriepage=max(1, f_apirequestlong("adapt_serie_page"));
		$arrpageinfos=array(
			"movie"=>f_workpropertypaginationinfo($lngmoviepage, 50, count($arrlists["movie"][0])),
			"serie"=>f_workpropertypaginationinfo($lngseriepage, 50, count($arrlists["serie"][0])),
		);
		$lngmoviepage=$arrpageinfos["movie"]["page"];
		$lngseriepage=$arrpageinfos["serie"]["page"];
		foreach ($arrlists as $strtype=>$arrlist) {
			list($arrrows, $strdatekey, $stridkey, $strheadingkey, $stranchor)=$arrlist;
			if (count($arrrows)<=0) {
				continue;
			}
			usort($arrrows, function($arra, $arrb) use ($strdatekey, $stridkey) {
				$intcmp=strcmp((string)($arrb[$strdatekey] ?? ''), (string)($arra[$strdatekey] ?? ''));
				return $intcmp!=0 ? $intcmp : ((int)($arra[$stridkey] ?? 0) - (int)($arrb[$stridkey] ?? 0));
			});
			$arrpageinfo=$arrpageinfos[$strtype];
			echo "<h2 id=\"".$stranchor."\">".get_movie_string($strheadingkey).": ".count($arrrows)."</h2>";
			echo "<table>";
			foreach (array_slice($arrrows, (int)$arrpageinfo["offset"], (int)$arrpageinfo["rows_per_page"]) as $arrrow) {
				$arrrow['ORIGINAL_TITLE']=$arrrow[$strtype=="movie" ? 'MOVIE_TITLE' : 'SERIE_TITLE'] ?? '';
				$arrrow['OVERVIEW']='';
				$arrrow['GENRES']='';
				f_apiworkcardrow($arrrow, $strtype);
			}
			echo "</table>";
			echo f_adaptationspaginationhtml($strhostpage, $lnghostid, $strtype, $arrpageinfo, $lngmoviepage, $lngseriepage);
		}
	}
}

if (!function_exists('f_apiwikipediaidline')) {
	//Purpose: the line that links the Wikipedia article of a record, in the language of the page
	//Params: $arrpage the wikipedia_page of the record (lang, title, url); $struilang the language
	//Returns: the HTML of the line, "" when the record has no article in that language
	function f_apiwikipediaidline($arrpage, $struilang) {
		if (!is_array($arrpage) || (string)($arrpage['lang'] ?? '')!==$struilang) {
			return "";
		}
		$strtitle=trim((string)($arrpage['title'] ?? ''));
		$strurl=trim((string)($arrpage['url'] ?? ''));
		if ($strurl=="" && $strtitle!="") {
			$strurl="https://".$struilang.".wikipedia.org/wiki/".rawurlencode(str_replace(" ","_",$strtitle));
		}
		if ($strurl=="") {
			return "";
		}
		$strlabel=($strtitle!="" ? $strtitle : $strurl);
		return "<p><strong>".get_movie_string('lib_wikipedia_section')." (".$struilang."):</strong> <a href=\"".htmlspecialchars($strurl, ENT_QUOTES, 'UTF-8')."\" target=\"_blank\" rel=\"noreferrer\">".htmlspecialchars($strlabel, ENT_QUOTES, 'UTF-8')."</a></p>";
	}
}

?>
