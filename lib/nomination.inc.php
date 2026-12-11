<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time', -1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/api-list-pagination.inc.php");

{
	$lngnominationid=f_apirequestlong("nominationid");
	$inthttpcode=404;
	$intfound=false;

	if ($lngnominationid>0) {
		//The record and the first page of 50 rows of each of its lists (see lib/api-list-pagination.inc.php) come in one call. It is asked in English
		//whatever the language of the page: the name, the titles and the posters are then the
		//stored ones, which this page has always shown in both languages.
		$strapipath="/nominations/".$lngnominationid;
		$arrapiquery=array("ui_language"=>"en","fr_columns"=>"keep","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intfound=true;
			$strnominationname=isset($rstemp['NOMINATION_NAME']) ? $rstemp['NOMINATION_NAME'] : '';
			$strnominationsource=isset($rstemp['NOMINATION_SOURCE']) ? $rstemp['NOMINATION_SOURCE'] : '';
			$strnominationtype=isset($rstemp['NOMINATION_TYPE']) ? $rstemp['NOMINATION_TYPE'] : '';
			$strnominationwikidataid=isset($rstemp['ID_WIKIDATA']) ? trim($rstemp['ID_WIKIDATA']) : '';
			$strnominationposterpath=isset($rstemp['POSTER_PATH']) ? $rstemp['POSTER_PATH'] : '';
			$strnominationwikipediapath=isset($rstemp['WIKIPEDIA_IMAGE_PATH']) ? $rstemp['WIKIPEDIA_IMAGE_PATH'] : '';
			$strnominationoverview=isset($rstemp['OVERVIEW']) ? $rstemp['OVERVIEW'] : '';
		}

		if ($intfound) {
			f_headerdisplay($strnominationname,"",f_socialwikidataentity($strnominationname,$strnominationoverview,$strnominationwikipediapath,$strnominationposterpath));
			echo "<h1>".f_htmlspecialchars($strnominationname)."</h1>";

			if ($strnominationwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strnominationwikipediapath)."\" alt=\"".f_htmlattr($strnominationname)."\" title=\"".f_htmlattr($strnominationname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			}
			if ($strnominationposterpath!="") {
				echo "<p><img src=\"".f_htmlattr(f_getmovieposterpicture($strnominationposterpath))."\" alt=\"".f_htmlattr($strnominationname)."\" title=\"".f_htmlattr($strnominationname)."\" style=\"background-color: white;\" /></p>";
			}

			f_moviesectionreset(array("info","overview","movies","series","persons","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strnominationwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strnominationwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strnominationwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strnominationwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}

			if ($strnominationsource!="") {
				echo "<p><strong>Source:</strong> ".f_htmlspecialchars($strnominationsource)."</p>";
			}
			if ($strnominationtype!="") {
				echo "<p><strong>Type:</strong> ".f_htmlspecialchars($strnominationtype)."</p>";
			}
			if ($strnominationoverview!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
				echo "<p>".nl2br(f_htmlspecialchars($strnominationoverview))."</p>";
			}
			if ($strnominationwikidataid!="") {
				//The class of the record and its statements, then its article: two calls, in the
				//language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strnominationwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
				echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_wikidata_type')),f_apiwikidatatypelabel($arrwikidata));
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strnominationwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			$arrlistmovies=f_apilistpage($strapipath,$arrapiquery,"movies",$rstemp,"movie_page","nomination.php",array("nominationid"=>$lngnominationid),"movies");
			echo f_moviesectionopen("movies","🎬",get_movie_string('lib_movies_section').": ".$arrlistmovies["total"],1);
			echo $arrlistmovies["nav"];
			echo "<table>";
			foreach ($arrlistmovies["rows"] as $rstempmovie) {
				$strmovietitle=(string)($rstempmovie['MOVIE_TITLE'] ?? '');
				f_movielistdisplay($rstempmovie['ID_MOVIE'] ?? 0,$strmovietitle,$strmovietitle,"",(string)($rstempmovie['DAT_RELEASE'] ?? ''),(string)($rstempmovie['ID_IMDB'] ?? ''),$rstempmovie['IMDB_RATING'] ?? '',"",(string)($rstempmovie['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempmovie['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistmovies["nav"];

			$arrlistseries=f_apilistpage($strapipath,$arrapiquery,"series",$rstemp,"serie_page","nomination.php",array("nominationid"=>$lngnominationid),"series");
			echo f_moviesectionopen("series","📺",get_movie_string('lib_tv_shows_section').": ".$arrlistseries["total"],1);
			echo $arrlistseries["nav"];
			echo "<table>";
			foreach ($arrlistseries["rows"] as $rstempserierow) {
				$strserietitle=(string)($rstempserierow['SERIE_TITLE'] ?? '');
				f_serielistdisplay($rstempserierow['ID_SERIE'] ?? 0,$strserietitle,$strserietitle,"",(string)($rstempserierow['DAT_FIRST_AIR'] ?? ''),(string)($rstempserierow['DAT_LAST_AIR'] ?? ''),(string)($rstempserierow['ID_IMDB'] ?? ''),$rstempserierow['IMDB_RATING'] ?? '',"",(string)($rstempserierow['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempserierow['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistseries["nav"];

			$arrlistpersons=f_apilistpage($strapipath,$arrapiquery,"persons",$rstemp,"person_page","nomination.php",array("nominationid"=>$lngnominationid),"persons");
			echo f_moviesectionopen("persons","👥",get_movie_string('lib_persons_section').": ".$arrlistpersons["total"]." ".get_movie_string('lib_person_item'),1);
			echo $arrlistpersons["nav"];
			echo "<table>";
			foreach ($arrlistpersons["rows"] as $rstempperson) {
				f_personlistdisplay($rstempperson['ID_PERSON'] ?? 0,(string)($rstempperson['PERSON_NAME'] ?? ''),(string)($rstempperson['BIOGRAPHY'] ?? ''),(string)($rstempperson['BIRTHDAY'] ?? ''),(string)($rstempperson['DEATHDAY'] ?? ''),(string)($rstempperson['ID_IMDB'] ?? ''),(string)($rstempperson['PROFILE_PATH'] ?? ''),3);
			}
			echo "</table>";
			echo $arrlistpersons["nav"];
			echo f_moviesectionclose();

			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"nomination"));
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
			f_headerdisplay("Nomination Not Found");
			echo "<h1>Nomination not found.</h1>";
		}
	} else {
		f_headerdisplay("Invalid ID");
		echo "<h1>Invalid nomination ID.</h1>";
	}
}
?>
