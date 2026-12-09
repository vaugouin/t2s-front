<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time', -1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");
include_once(__DIR__."/api-list-pagination.inc.php");

if (!function_exists('f_sourceworklabel')) {
	function f_sourceworklabel($strprefix, $strvalue) {
		//Purpose: Translates a closed-list value of SOURCE_WORK_TYPE or SOURCE_WORK_FORM
		//         ('literary', 'manga', ...) into the UI language
		//Returns: The label, or the raw value when the list grows a word the front does not know yet
		$strvalue=trim((string)$strvalue);
		if ($strvalue=="") {
			return "";
		}
		$strkey=$strprefix.preg_replace('/[^a-z0-9_]/', '', strtolower($strvalue));
		$strlabel=get_movie_string($strkey);
		if ($strlabel===$strkey) {
			return str_replace("_", " ", $strvalue);
		}
		return $strlabel;
	}
}

if (!function_exists('f_sourceworkpaginationhtml')) {
	function f_sourceworkpaginationhtml($lngsourceworkid, $strworktype, $arrpageinfo, $lngmoviepage, $lngseriepage) {
		//Purpose: Previous / next links of one of the two lists of the source-work sheet. The two
		//         lists page independently, so each link carries the other list's current page.
		//Returns: The HTML of the navigation, or "" when the list has a single page
		$lngtotalpages=max(1, (int)($arrpageinfo["total_pages"] ?? 1));
		if ($lngtotalpages<=1) {
			return "";
		}
		$lngpage=max(1, (int)($arrpageinfo["page"] ?? 1));
		$stranchor=($strworktype==="serie"?"sourcework-series":"sourcework-movies");
		$strhtml="<nav class=\"work-property-pagination\">";
		$strhtml.="<p>".f_htmlspecialchars(sprintf(get_movie_string('lib_provider_pagination_summary'),
			(int)$arrpageinfo["first_row"], (int)$arrpageinfo["last_row"], (int)$arrpageinfo["total_rows"], $lngpage, $lngtotalpages))."</p><p>";
		foreach (array(-1, 1) as $lngstep) {
			$lngtarget=$lngpage+$lngstep;
			if ($lngtarget<1 || $lngtarget>$lngtotalpages) {
				continue;
			}
			$strurl="sourcework.php?sourceworkid=".(int)$lngsourceworkid;
			$strurl.="&movie_page=".($strworktype==="movie"?$lngtarget:(int)$lngmoviepage);
			$strurl.="&serie_page=".($strworktype==="serie"?$lngtarget:(int)$lngseriepage);
			$strurl.="#".$stranchor;
			if ($lngstep>0 && $lngpage>1) {
				$strhtml.=" · ";
			}
			$strhtml.="<a rel=\"".($lngstep<0?"prev":"next")."\" href=\"".f_htmlattr($strurl)."\">".f_htmlspecialchars(get_movie_string($lngstep<0?'lib_provider_pagination_previous':'lib_provider_pagination_next'))."</a>";
		}
		$strhtml.="</p></nav>";
		return $strhtml;
	}
}

{
	$lngsourceworkid=f_apirequestlong("sourceworkid");
	$inthttpcode=404;
	$intfound=false;

	if ($lngsourceworkid>0) {
		// T_WC_T2S_SOURCE_WORK garde en DELETED = 1 les oeuvres sorties du perimetre, pour que leur
		// ID_SOURCE_WORK ne soit jamais reattribue (meme regle que les lieux) : une oeuvre retiree
		// ne doit donc pas s'afficher.
		//The record and its two lists come in one call, asked in English with the French columns
		//kept (the sheet shows the name in both languages), the adaptations most recent first. Each
		//list comes one page of 50 rows at a time (see lib/api-list-pagination.inc.php). The API answers 404 for a
		//work that left the perimeter, whose identifier is kept so that it is never given again.
		$strapipath="/sourceworks/".$lngsourceworkid;
		$arrapiquery=array("ui_language"=>"en","fr_columns"=>"keep","sort"=>"recent","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intfound=true;
			$strsourceworknameen=trim((string)($rstemp['SOURCE_WORK_NAME'] ?? ''));
			$strsourceworknamefr=trim((string)($rstemp['SOURCE_WORK_NAME_FR'] ?? ''));
			// Le nom suit la langue de l'interface. SOURCE_WORK_NAME_FR retombe deja sur l'anglais
			// cote preprocess quand Wikidata n'a pas de libelle francais ; le repli ici couvre
			// le cas inverse.
			if ($struilang!="en" && $strsourceworknamefr!="") {
				$strsourceworkname=$strsourceworknamefr;
			} else {
				$strsourceworkname=($strsourceworknameen!="" ? $strsourceworknameen : $strsourceworknamefr);
			}
			$strsourceworktype=trim((string)($rstemp['SOURCE_WORK_TYPE'] ?? ''));
			$strsourceworkform=trim((string)($rstemp['SOURCE_WORK_FORM'] ?? ''));
			$lngsourceworkyear=f_stringtolong($rstemp['SOURCE_WORK_YEAR'] ?? 0);
			$lngsourceworkmovieid=f_stringtolong($rstemp['ID_MOVIE'] ?? 0);
			$lngsourceworkserieid=f_stringtolong($rstemp['ID_SERIE'] ?? 0);
			$strsourceworksource=trim((string)($rstemp['SOURCE_WORK_SOURCE'] ?? ''));
			$strsourceworkwikidataid=trim((string)($rstemp['ID_WIKIDATA'] ?? ''));
			$strsourceworkposterpath=trim((string)($rstemp['POSTER_PATH'] ?? ''));
			$strsourceworkoverview=(string)($rstemp['OVERVIEW'] ?? '');
			// L'image d'une oeuvre source vient de Wikipedia (process 71) : l'image principale
			// de l'article dans la langue de l'interface, puis l'anglaise, puis l'image Wikidata.
			$strsourceworkwikipediapath="";
			if ($struilang!="en") {
				$strsourceworkwikipediapath=trim((string)($rstemp['WIKIPEDIA_MAIN_IMAGE_URL_FR'] ?? ''));
			}
			if ($strsourceworkwikipediapath=="") {
				$strsourceworkwikipediapath=trim((string)($rstemp['WIKIPEDIA_MAIN_IMAGE_URL'] ?? ''));
			}
			if ($strsourceworkwikipediapath=="") {
				$strsourceworkwikipediapath=trim((string)($rstemp['WIKIPEDIA_IMAGE_PATH'] ?? ''));
			}
		}
		if ($intfound && $strsourceworkname=="") {
			$strsourceworkname=($strsourceworkwikidataid!="" ? $strsourceworkwikidataid : "#".$lngsourceworkid);
		}

		// Une oeuvre source qui EST un film ou une serie T2S a desormais sa fiche riche comme seule
		// URL vivante : on redirige en 301 (avant tout affichage), ce qui couvre aussi les liens de
		// movie.php, serie.php, text2sql-search.php et location.php sans les modifier. Les adaptations
		// s'affichent desormais sur la fiche film / serie (f_worksadaptedfromsection).
		if ($intfound && $lngsourceworkmovieid>0) {
			header("Location: movie.php?movieid=".$lngsourceworkmovieid, true, 301);
			exit;
		}
		if ($intfound && $lngsourceworkserieid>0) {
			header("Location: serie.php?serieid=".$lngsourceworkserieid, true, 301);
			exit;
		}

		if ($intfound) {
			// Quand l'oeuvre source est elle-meme un film ou une serie T2S (Scarface 1932 pour
			// Scarface 1983), elle a sa propre fiche : on y renvoie, et son affiche sert d'image
			// si Wikipedia n'en fournit pas.
			$strsourceworkmovielink="";
			$strsourceworkserielink="";

			$strsourceworktitle=$strsourceworkname.($lngsourceworkyear>0 ? " (".$lngsourceworkyear.")" : "");
			f_headerdisplay($strsourceworktitle,"",f_socialwikidataentity($strsourceworkname,$strsourceworkoverview,$strsourceworkwikipediapath,$strsourceworkposterpath));
			echo "<h1>".f_htmlspecialchars($strsourceworktitle)."</h1>";

			// Le nom dans l'autre langue, quand il differe : "Au coeur des tenebres" sous
			// "Heart of Darkness", et inversement.
			$strsourceworkothername=($strsourceworkname===$strsourceworknameen ? $strsourceworknamefr : $strsourceworknameen);
			if ($strsourceworkothername!="" && $strsourceworkothername!==$strsourceworkname) {
				echo "<p><strong>".get_movie_string($strsourceworkname===$strsourceworknameen ? 'lib_sourcework_name_fr' : 'lib_sourcework_name_en').":</strong> ".f_htmlspecialchars($strsourceworkothername)."</p>";
			}

			if ($strsourceworkwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strsourceworkwikipediapath)."\" alt=\"".f_htmlattr($strsourceworkname)."\" title=\"".f_htmlattr($strsourceworkname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			} elseif ($strsourceworkposterpath!="") {
				echo "<p><img src=\"".f_htmlattr(f_getmovieposterpicture($strsourceworkposterpath))."\" alt=\"".f_htmlattr($strsourceworkname)."\" title=\"".f_htmlattr($strsourceworkname)."\" style=\"background-color: white;\" /></p>";
			}

			f_moviesectionreset(array("info","overview","sourcework-movies","sourcework-series","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strsourceworktype!="") {
				echo "<p><strong>".get_movie_string('lib_sourcework_type').":</strong> ".f_htmlspecialchars(f_sourceworklabel('lib_sourcework_type_', $strsourceworktype))."</p>";
			}
			if ($strsourceworkform!="") {
				echo "<p><strong>".get_movie_string('lib_sourcework_form').":</strong> ".f_htmlspecialchars(f_sourceworklabel('lib_sourcework_form_', $strsourceworkform))."</p>";
			}
			if ($lngsourceworkyear>0) {
				echo "<p><strong>".get_movie_string('lib_sourcework_year').":</strong> ".$lngsourceworkyear."</p>";
			}
			if ($strsourceworkmovielink!="") {
				echo "<p><strong>".get_movie_string('lib_sourcework_as_movie').":</strong> ".$strsourceworkmovielink."</p>";
			}
			if ($strsourceworkserielink!="") {
				echo "<p><strong>".get_movie_string('lib_sourcework_as_serie').":</strong> ".$strsourceworkserielink."</p>";
			}
			if ($strsourceworkwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strsourceworkwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strsourceworkwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strsourceworkwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}
			if ($strsourceworksource!="") {
				echo "<p><strong>Source:</strong> ".f_htmlspecialchars($strsourceworksource)."</p>";
			}
			if (trim($strsourceworkoverview)!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
				echo "<p>".nl2br(f_htmlspecialchars($strsourceworkoverview))."</p>";
			}

			// Les adaptations, films puis series, chacune paginee de son cote (Dracula compte
			// plusieurs centaines de films) : movie_page et serie_page voyagent ensemble.
			$lngsourceworkrowsperpage=T2S_API_LIST_ROWS_PER_PAGE;
			$lngmoviepage=max(1, f_apirequestlong("movie_page"));
			$lngseriepage=max(1, f_apirequestlong("serie_page"));

			$lngmoviecount=f_apicollectiontotal($rstemp,"movies");
			$arrmoviepageinfo=f_workpropertypaginationinfo($lngmoviepage, $lngsourceworkrowsperpage, $lngmoviecount);
			$lngmoviepage=$arrmoviepageinfo["page"];

			$lngseriecount=f_apicollectiontotal($rstemp,"series");
			$arrseriepageinfo=f_workpropertypaginationinfo($lngseriepage, $lngsourceworkrowsperpage, $lngseriecount);
			$lngseriepage=$arrseriepageinfo["page"];

			echo f_moviesectionopen("sourcework-movies","🎬",get_movie_string('lib_sourcework_movies').": ".$lngmoviecount,1);
			echo "<table>";
			//The rows of this page of the sheet: page 1 came with the record, another is read alone
			$lngworkpage=(int)$arrmoviepageinfo["page"];
			$arrworkrows=($lngworkpage>1 ? f_apicollectionpage($strapipath,$arrapiquery,"movies",$lngworkpage,$lngsourceworkrowsperpage,$lngworkpagetotal) : array_slice((array)($rstemp["movies"] ?? array()),0,$lngsourceworkrowsperpage));
			foreach ($arrworkrows as $rstempmovie) {
				$strmovietitle=(string)($rstempmovie['MOVIE_TITLE'] ?? '');
				f_movielistdisplay($rstempmovie['ID_MOVIE'] ?? 0,$strmovietitle,$strmovietitle,"",(string)($rstempmovie['DAT_RELEASE'] ?? ''),(string)($rstempmovie['ID_IMDB'] ?? ''),$rstempmovie['IMDB_RATING'] ?? '',"",(string)($rstempmovie['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempmovie['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo f_sourceworkpaginationhtml($lngsourceworkid, "movie", $arrmoviepageinfo, $lngmoviepage, $lngseriepage);

			echo f_moviesectionopen("sourcework-series","📺",get_movie_string('lib_sourcework_series').": ".$lngseriecount,1);
			echo "<table>";
			//The rows of this page of the sheet: page 1 came with the record, another is read alone
			$lngworkpage=(int)$arrseriepageinfo["page"];
			$arrworkrows=($lngworkpage>1 ? f_apicollectionpage($strapipath,$arrapiquery,"series",$lngworkpage,$lngsourceworkrowsperpage,$lngworkpagetotal) : array_slice((array)($rstemp["series"] ?? array()),0,$lngsourceworkrowsperpage));
			foreach ($arrworkrows as $rstempserierow) {
				$strserietitle=(string)($rstempserierow['SERIE_TITLE'] ?? '');
				f_serielistdisplay($rstempserierow['ID_SERIE'] ?? 0,$strserietitle,$strserietitle,"",(string)($rstempserierow['DAT_FIRST_AIR'] ?? ''),(string)($rstempserierow['DAT_LAST_AIR'] ?? ''),(string)($rstempserierow['ID_IMDB'] ?? ''),$rstempserierow['IMDB_RATING'] ?? '',"",(string)($rstempserierow['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempserierow['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo f_sourceworkpaginationhtml($lngsourceworkid, "serie", $arrseriepageinfo, $lngmoviepage, $lngseriepage);

			if ($strsourceworkwikidataid!="") {
				//The class of the record and its statements, then its article: two calls, in the
				//language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strsourceworkwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
				echo "<p><strong>".f_linkhtml($strpropertyurl,get_movie_string('lib_wikidata_type')).":</strong> ".f_apiwikidatatypelabel($arrwikidata)."</p>";
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strsourceworkwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}
			echo f_moviesectionclose();

			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"sourcework"));
			//The anchor bar is built from the sections seen: it goes before the buffered body
			$strfichebody=ob_get_clean();
			echo f_movieanchorbar();
			echo $strfichebody;
			f_footerdisplay();
		} elseif ($inthttpcode!=404) {
			//The API did not answer, or not with a record: say so, not "not found".
			$strmessage=get_movie_string('lib_api_not_available');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		} else {
			f_headerdisplay("Source Work Not Found");
			echo "<h1>Source work not found.</h1>";
		}
	} else {
		f_headerdisplay("Invalid ID");
		echo "<h1>Invalid source work ID.</h1>";
	}
}
?>
