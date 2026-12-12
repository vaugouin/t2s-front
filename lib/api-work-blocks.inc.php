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

include_once(__DIR__."/watch-country-fallback.inc.php");

if (!function_exists('f_apiwatchcountryoptions')) {
	//Purpose: the countries of the watch-provider selector, in the language of the page
	//Params: $struilang the language of the page
	//Returns: an array country code => name, sorted by name; the bundled list when the API gave none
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
		if (count($arrcountries)==0) {
			//An API older than /countries, or one whose country table is not built yet,
			//answers no country: the bundled list keeps the selector usable.
			$arrcountries=f_watchcountryfallback($struilang);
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

if (!function_exists('f_apirecordcredits')) {
	//Purpose: the credits of a movie, series, season or episode record, for f_apicreditstable()
	//Params: $arrrecord the record served by the API (page_details=1)
	//Returns: its `credits` list (cast then crew). An API older than that list serves the same
	//	rows, each with its CREDIT_TYPE, as two lists, `cast` and `crew`: they are joined in that
	//	order. Without this the Cast and Crew sections came out empty on a server whose API is
	//	held at an older version because its database lacks the newer credit tables (2026-12-06:
	//	The Big Lebowski, 35 cast and 30 crew rows served, none drawn).
	function f_apirecordcredits($arrrecord) {
		if (!is_array($arrrecord)) {
			return array();
		}
		if (isset($arrrecord['credits']) && is_array($arrrecord['credits'])) {
			return $arrrecord['credits'];
		}
		$arrcredits=array();
		foreach (array('cast','crew') as $strtype) {
			if (isset($arrrecord[$strtype]) && is_array($arrrecord[$strtype])) {
				foreach ($arrrecord[$strtype] as $arrcredit) {
					if (is_array($arrcredit)) {
						if (($arrcredit['CREDIT_TYPE'] ?? '')==='') {
							$arrcredit['CREDIT_TYPE']=$strtype;
						}
						$arrcredits[]=$arrcredit;
					}
				}
			}
		}
		return $arrcredits;
	}
}

if (!function_exists('f_apicreditstable')) {
	//Purpose: the cast or crew table of a movie or a series page: one row per person, the
	//	consecutive credits of one person joined on the same row, as the page always drew them
	//Params: $arrcredits the credits served by the API (page_details=1), cast then crew;
	//	$strcredittype "cast" or "crew"; $blnprivate true to link the character names;
	//	$strkind "movie" or "serie", whose labels the page uses
	//Returns: the HTML of the table
	function f_apicreditstable($arrcredits, $strcredittype, $blnprivate, $strkind="movie") {
		$strkind=($strkind=="serie" ? "serie" : "movie");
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
				$strcredit=get_movie_string('lib_'.$strkind.'_character').": ".$strcharacter;
				if ($blnprivate) {
					$strcredit="<a href=\"character.php?character=".$strcharacter."\">".$strcredit."</a>";
				}
			} else {
				$strcredit=get_movie_string('lib_'.$strkind.'_department').": ".(string)($arrcredit['CREW_DEPARTMENT'] ?? '').", ".get_movie_string('lib_'.$strkind.'_job').": ".(string)($arrcredit['CREW_JOB'] ?? '');
			}
			//A season credit says how many episodes it covers
			if ((int)($arrcredit['TOTAL_EPISODE_COUNT'] ?? 0)>0) {
				$strcredit.=" (".get_movie_string('lib_season_total_episode_count').": ".(int)$arrcredit['TOTAL_EPISODE_COUNT'].")";
			}
			if ($lngpersonidold==$lngpersonid) {
				//Same person with another credit
				$strhtml.=", ".$strcredit;
			} else {
				if ($lngrowindex>0) {
					$strhtml.="</td></tr><tr>";
				}
				$lngrowindex++;
				//A person outside the catalogue (IN_READ_MODEL 0) has no page: name and picture
				//without a link. An API without the flag only serves catalogue persons.
				$blnlinked=((int)($arrcredit['IN_READ_MODEL'] ?? 1)!==0);
				$strhtml.="<td valign=\"top\">";
				if (f_getpersonprofilepicture($strprofilepath,1)!="") {
					$strimage=f_getpersoncreditimagehtml($strprofilepath,$strname)."<br />";
					$strhtml.=($blnlinked ? "<a href=\"person.php?personid=".$lngpersonid."\">".$strimage."</a>" : $strimage);
				}
				$strhtml.="</td><td valign=\"top\">";
				$strhtml.=($blnlinked ? "<a href=\"person.php?personid=".$lngpersonid."\">".$strname."</a>" : $strname)." - ".$strcredit;
			}
			$lngpersonidold=$lngpersonid;
		}
		return $strhtml."</td></tr></table>";
	}
}

if (!function_exists('f_apiworktaglines')) {
	//Purpose: the lines of the information block of a movie or a series that link to the pages
	//	of the catalogue: collections, lists, movements, topics, awards (with the years of the
	//	wins), nominations, then the reception lines given, the places where it was shot and set,
	//	and the works it is based on. A line with no name is not drawn.
	//Params: $arrrecord the record (with page_details=1, in the language of the page);
	//	$strkind "movie" or "serie", whose labels the lines use; &$arrt2slocations receives the
	//	two place lines ("filming", "narrative"), so that the Wikidata block leaves them out;
	//	$strreceptionhtml the reception lines, drawn after the nominations ("" for a series)
	//Returns: the HTML of the lines
	function f_apiworktaglines($arrrecord, $strkind, &$arrt2slocations, $strreceptionhtml="") {
		global $struilang;
		$strkind=($strkind=="serie" ? "serie" : "movie");
		$strhtml="";
		$arrlines=array(
			array("collections","COLLECTION_NAME","ID_T2S_COLLECTION","t2scollection.php?collectionid=","lib_movie_collections"),
			array("lists","LIST_NAME","ID_T2S_LIST","t2slist.php?listid=","lib_".$strkind."_lists"),
			array("movements","MOVEMENT_NAME","ID_MOVEMENT","movement.php?movementid=","lib_".$strkind."_movements"),
			array("topics","TOPIC_NAME","ID_TOPIC","t2stopic.php?topicid=","lib_".$strkind."_topics"),
		);
		foreach ($arrlines as $arrline) {
			$strlinks=f_apinamedlinks($arrrecord[$arrline[0]] ?? array(),$arrline[1],$arrline[2],$arrline[3]);
			if ($strlinks!="") {
				$strhtml.="<p><strong>".get_movie_string($arrline[4]).":</strong> ".$strlinks."</p>";
			}
		}
		//One award per entry, followed by the years of its wins
		$arrawards=array();
		foreach ((is_array($arrrecord['awards'] ?? null) ? $arrrecord['awards'] : array()) as $arraward) {
			$strawardname=trim((string)($arraward['AWARD_NAME'] ?? ''));
			if ($strawardname=="") {
				continue;
			}
			$straward="<a href=\"award.php?awardid=".(int)($arraward['ID_AWARD'] ?? 0)."\">".$strawardname."</a>";
			$arrwins=array();
			foreach ((is_array($arraward['AWARD_YEARS'] ?? null) ? $arraward['AWARD_YEARS'] : array()) as $lngyear) {
				$arrwins[]=array("AWARD_YEAR"=>$lngyear);
			}
			$strwins=f_awardwinshtml($arrwins,$struilang,get_movie_string('lib_award_for'));
			if ($strwins!="") {
				$straward.=" (".$strwins.")";
			}
			$arrawards[]=$straward;
		}
		if (count($arrawards)>0) {
			$strhtml.="<p><strong>".get_movie_string('lib_'.$strkind.'_awards').":</strong> ".implode(", ",$arrawards)."</p>";
		}
		$strnominations=f_apinamedlinks($arrrecord['nominations'] ?? array(),"NOMINATION_NAME","ID_NOMINATION","nomination.php?nominationid=");
		if ($strnominations!="") {
			$strhtml.="<p><strong>".get_movie_string('lib_'.$strkind.'_nominations').":</strong> ".$strnominations."</p>";
		}
		$strhtml.=$strreceptionhtml;
		// The reverse link to the places. LOCATION_ROLE is carried by the link, not by the place:
		// Paris stays the same Paris whether the work was shot there or set there, so the two
		// lists stay apart. The English name only: the French names of places are not shown
		// until the preprocess has corrected those that are station codes. A place with no
		// English name cannot be named, so it gets no link.
		$arrt2slocations=array('filming' => "", 'narrative' => "");
		$arrrows=(is_array($arrrecord['locations'] ?? null) ? $arrrecord['locations'] : array());
		usort($arrrows,function($arra,$arrb) {
			$intcmp=(int)($arra['DISPLAY_ORDER'] ?? 0)-(int)($arrb['DISPLAY_ORDER'] ?? 0);
			return $intcmp!=0 ? $intcmp : strcmp((string)($arra['LOCATION_NAME_EN'] ?? ''),(string)($arrb['LOCATION_NAME_EN'] ?? ''));
		});
		foreach ($arrrows as $arrlocation) {
			$strrole=trim((string)($arrlocation["LOCATION_ROLE"] ?? ''));
			$lnglocationid=(int)($arrlocation["ID_LOCATION"] ?? 0);
			$strname=trim((string)($arrlocation["LOCATION_NAME_EN"] ?? ''));
			if (!isset($arrt2slocations[$strrole]) || $strname=="" || $lnglocationid<=0) {
				continue;
			}
			$arrt2slocations[$strrole].=($arrt2slocations[$strrole]!="" ? ", " : "")."<a href=\"location.php?locationid=".$lnglocationid."\">".f_htmlspecialchars($strname)."</a>";
		}
		if ($arrt2slocations['filming']!="") {
			$strhtml.="<p><strong>".get_movie_string('lib_'.$strkind.'_locations_filming').":</strong> ".$arrt2slocations['filming']."</p>";
		}
		if ($arrt2slocations['narrative']!="") {
			$strhtml.="<p><strong>".get_movie_string('lib_'.$strkind.'_locations_narrative').":</strong> ".$arrt2slocations['narrative']."</p>";
		}
		// "Based on": a source work that IS a movie or a series of the catalogue links to its own
		// page, any other to the page of the source work.
		$arrsourceworks=array();
		foreach ((is_array($arrrecord['based_on'] ?? null) ? $arrrecord['based_on'] : array()) as $arrsourcework) {
			$lngsourceworkid=(int)($arrsourcework["ID_SOURCE_WORK"] ?? 0);
			$strname=trim((string)($arrsourcework["SOURCE_WORK_NAME"] ?? ''));
			if ($strname=="" || $lngsourceworkid<=0) {
				continue;
			}
			if ((int)($arrsourcework["ID_MOVIE"] ?? 0)>0) {
				$strhref="movie.php?movieid=".(int)$arrsourcework["ID_MOVIE"];
			} elseif ((int)($arrsourcework["ID_SERIE"] ?? 0)>0) {
				$strhref="serie.php?serieid=".(int)$arrsourcework["ID_SERIE"];
			} else {
				$strhref="sourcework.php?sourceworkid=".$lngsourceworkid;
			}
			$arrsourceworks[]="<a href=\"".$strhref."\">".f_htmlspecialchars($strname)."</a>";
		}
		if (count($arrsourceworks)>0) {
			$strhtml.="<p><strong>".get_movie_string('lib_'.$strkind.'_based_on').":</strong> ".implode(", ",$arrsourceworks)."</p>";
		}
		return $strhtml;
	}
}

if (!function_exists('f_apifilmographytable')) {
	//Purpose: the cast or crew filmography of a person page: one row per movie or series, most
	//	recent first, its poster, its title and original title, its IMDb link and rating, then
	//	the credits of the person on it, joined on the row; the plugins add their badges before
	//	the title and their lines under the row, as the page always let them
	//Params: $arrrows the filmography_cast or filmography_crew rows of the API (page_details=1),
	//	one per credit, in display order; $strcredittype "cast" or "crew"
	//Returns: the HTML of the table
	function f_apifilmographytable($arrrows, $strcredittype) {
		$strhtml="<table><tr>";
		$lngcontentidold=0;
		$strcontenttypeold="";
		$strrowsuffix="";
		$lngrowindex=0;
		$arrrows=is_array($arrrows) ? $arrrows : array();
		foreach ($arrrows as $arrrow) {
			$lngcontentid=(int)($arrrow['ID_ITEM'] ?? 0);
			$strcontenttype=(($arrrow['ENTITY_TYPE'] ?? '')=="serie" ? "serie" : "movie");
			$strtitle=(string)($arrrow['TITLE'] ?? '');
			$stroriginaltitle=(string)($arrrow['ORIGINAL_TITLE'] ?? '');
			$strreleaseyear=substr((string)($arrrow['DAT_RELEASE'] ?? ''),0,4);
			$strlastairyear=substr((string)($arrrow['DAT_LAST_AIR'] ?? ''),0,4);
			$strurl=($strcontenttype=="serie" ? "serie.php?serieid=" : "movie.php?movieid=").$lngcontentid;
			$stryears=($strcontenttype=="serie" ? " (".$strreleaseyear."-".$strlastairyear.")" : " (".$strreleaseyear.")");
			$strtitleyear=$strtitle.$stryears;
			$strimdbid=trim((string)($arrrow['ID_IMDB'] ?? ''));
			$strcredit=(string)($strcredittype=="cast" ? ($arrrow['CAST_CHARACTER'] ?? '') : ($arrrow['CREW_JOB'] ?? ''));
			$blnnewrow=($lngcontentidold!=$lngcontentid || $strcontenttypeold!=$strcontenttype);
			$arrhookcontext=array("type"=>$strcontenttype,"id"=>$lngcontentid,"title"=>$strtitle,"originaltitle"=>$stroriginaltitle,"year"=>$strreleaseyear,"imdbid"=>$strimdbid,"context"=>"filmography");
			if ($blnnewrow) {
				//What the plugins print under the row just finished
				$strhtml.=$strrowsuffix;
				if ($lngrowindex>0) {
					$strhtml.="</td></tr><tr>";
				}
				$lngrowindex++;
				$strhtml.="<td valign=\"top\"><a href=\"".$strurl."\">";
				$strhtml.="<img src=\"".f_getmovieposterpicture((string)($arrrow['POSTER_PATH'] ?? ''),2)."\" alt=\"".$strtitleyear."\" title=\"".$strtitleyear."\" width=\"130\" height=\"195\" loading=\"lazy\" style=\"background-color: white;\" >";
				$strhtml.="</a></td><td valign=\"top\">";
			}
			if ($lngcontentidold==$lngcontentid) {
				//The same work, another credit
				$strhtml.=", ".$strcredit;
			} else {
				//Hook list.row.prefix: badges and links of the plugins before the title
				$strhtml.=f_pluginhtml("list.row.prefix",$arrhookcontext);
				$strhtml.="<strong><a href=\"".$strurl."\">".$strtitleyear."</a></strong>";
				if ($stroriginaltitle!=$strtitle) {
					$strhtml.=" AKA <strong><a href=\"".$strurl."\">".$stroriginaltitle.$stryears."</a></strong>";
				}
				if ($strimdbid!="") {
					$strhtml.=" <a href=\"https://www.imdb.com/title/".$strimdbid."/\" target=\"_blank\" rel=\"noreferrer\"><img src=\"images/IMDb-icon.png\" width=\"31\" height=\"16\" alt=\"IMDb\" title=\"IMDb\"></a>";
					//The vote count rides inside the value; an unrated title gets no span
					$strimdbrating=f_imdbratingdisplay($arrrow['IMDB_RATING'] ?? 0,$arrrow['IMDB_VOTES'] ?? 0);
					if ($strimdbrating!="") {
						$strhtml.=" <span alt=\"IMDb rating\" title=\"IMDb rating\">".$strimdbrating."</span>";
					}
				}
				$strhtml.=" : ".$strcredit;
			}
			if ($blnnewrow) {
				//Hook list.row.suffix: what the plugins print under the row, kept until the row ends
				$strrowsuffix=f_pluginhtml("list.row.suffix",$arrhookcontext);
			}
			$lngcontentidold=$lngcontentid;
			$strcontenttypeold=$strcontenttype;
		}
		$strhtml.="<br />".$strrowsuffix;
		return $strhtml."</tr></table>";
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

if (!function_exists('f_apisongtitlehtml')) {
	//Purpose: the title of a song, linked to its Wikidata item when the song is matched to one
	//Params: $arrsong a row of a songs list of the API (SONG_TITLE, SONG_ID_WIKIDATA)
	//Returns: the HTML of the title
	function f_apisongtitlehtml($arrsong) {
		$strtitle=htmlspecialchars((string)($arrsong['SONG_TITLE'] ?? ''), ENT_QUOTES, 'UTF-8');
		$strqid=trim((string)($arrsong['SONG_ID_WIKIDATA'] ?? ''));
		if (!preg_match('/^Q[0-9]+$/', $strqid)) {
			return $strtitle;
		}
		return "<a href=\"https://www.wikidata.org/wiki/".$strqid."\" target=\"_blank\" rel=\"noreferrer\" title=\"Wikidata ".$strqid."\">".$strtitle."</a>";
	}
}

if (!function_exists('f_apisongssection')) {
	//Purpose: the songs of a record as a table. For a movie or a series ($strmode "work"): title,
	//	performer, how the work uses the song, year. For a person or a group ("performer"):
	//	title, year, and the number of movies and series that use it. The record carries the
	//	first page of the list; the heading gives the total when there are more.
	//Params: $arrrecord the API record; $strcollection the list ("songs"); $strmode "work" or "performer"
	//Returns: the HTML of the heading, the note and the table, "" when the record has no song
	function f_apisongssection($arrrecord, $strcollection, $strmode) {
		$arrsongs=(is_array($arrrecord[$strcollection] ?? null) ? $arrrecord[$strcollection] : array());
		if (count($arrsongs)<=0) {
			return "";
		}
		$lngtotal=max(count($arrsongs), (int)f_apicollectiontotal($arrrecord, $strcollection));
		$strhtml="<h2>".get_movie_string('lib_songs_section').": ".$lngtotal."</h2>";
		if ($lngtotal>count($arrsongs)) {
			$strhtml.="<p><small>".htmlspecialchars(sprintf(get_movie_string('lib_songs_shown'), count($arrsongs), $lngtotal), ENT_QUOTES, 'UTF-8')."</small></p>";
		}
		$strhtml.="<p><small>".htmlspecialchars(get_movie_string($strmode=="work" ? 'lib_songs_work_note' : 'lib_songs_performer_note'), ENT_QUOTES, 'UTF-8')."</small></p>";
		$strhtml.="<table class=\"t2s-songs\"><tr><th>".get_movie_string('lib_song_title')."</th>";
		if ($strmode=="work") {
			$strhtml.="<th>".get_movie_string('lib_song_performer')."</th><th>".get_movie_string('lib_song_usage')."</th><th>".get_movie_string('lib_song_year')."</th></tr>";
		} else {
			$strhtml.="<th>".get_movie_string('lib_song_year')."</th><th>".get_movie_string('lib_song_movie_count')."</th><th>".get_movie_string('lib_song_serie_count')."</th></tr>";
		}
		foreach ($arrsongs as $arrsong) {
			$strhtml.="<tr><td>".f_apisongtitlehtml($arrsong)."</td>";
			if ($strmode=="work") {
				$strusage=trim((string)($arrsong['USAGE_CODE'] ?? ''));
				$strusagelabel=($strusage!="" && preg_match('/^[a-z_]+$/', $strusage) ? get_movie_string('lib_song_usage_'.$strusage) : "");
				$strhtml.="<td>".htmlspecialchars((string)($arrsong['PERFORMER'] ?? ''), ENT_QUOTES, 'UTF-8')."</td>";
				$strhtml.="<td>".htmlspecialchars((string)$strusagelabel, ENT_QUOTES, 'UTF-8')."</td>";
				$strhtml.="<td>".htmlspecialchars((string)($arrsong['SONG_YEAR'] ?? ''), ENT_QUOTES, 'UTF-8')."</td></tr>";
			} else {
				$strhtml.="<td>".htmlspecialchars((string)($arrsong['SONG_YEAR'] ?? ''), ENT_QUOTES, 'UTF-8')."</td>";
				$strhtml.="<td>".(int)($arrsong['MOVIE_COUNT'] ?? 0)."</td><td>".(int)($arrsong['SERIE_COUNT'] ?? 0)."</td></tr>";
			}
		}
		return $strhtml."</table>";
	}
}

if (!function_exists('f_apisongworkcards')) {
	//Purpose: the cards of the movies or series that use the songs of a performer, best rated
	//	first, each with the titles of the songs it uses in place of the overview
	//Params: $arrrecord the API record; $strcollection "song_movies" or "song_series"; $strtype "movie" or "serie"
	//Returns: nothing; echoes the heading and the cards, nothing when the list is empty
	function f_apisongworkcards($arrrecord, $strcollection, $strtype) {
		$arrrows=(is_array($arrrecord[$strcollection] ?? null) ? $arrrecord[$strcollection] : array());
		if (count($arrrows)<=0) {
			return;
		}
		$lngtotal=max(count($arrrows), (int)f_apicollectiontotal($arrrecord, $strcollection));
		echo "<h2>".get_movie_string($strtype=="movie" ? 'lib_song_movies_section' : 'lib_song_series_section').": ".$lngtotal."</h2>";
		if ($lngtotal>count($arrrows)) {
			echo "<p><small>".htmlspecialchars(sprintf(get_movie_string('lib_songs_shown'), count($arrrows), $lngtotal), ENT_QUOTES, 'UTF-8')."</small></p>";
		}
		echo "<table>";
		foreach ($arrrows as $arrrow) {
			$arrrow['ORIGINAL_TITLE']=$arrrow[$strtype=="movie" ? 'MOVIE_TITLE' : 'SERIE_TITLE'] ?? '';
			//The card prints the overview as HTML: the titles are escaped here
			$arrrow['OVERVIEW']=htmlspecialchars(get_movie_string('lib_song_titles').": ".(string)($arrrow['SONG_TITLES'] ?? ''), ENT_QUOTES, 'UTF-8');
			$arrrow['GENRES']='';
			f_apiworkcardrow($arrrow, $strtype);
		}
		echo "</table>";
	}
}

?>
