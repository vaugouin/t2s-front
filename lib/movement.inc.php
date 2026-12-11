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

$lngmovementid=f_apirequestlong("movementid");
if ($lngmovementid>0) {
	$intfound=false;
	//The record and the first page of 50 rows of each of its lists (see lib/api-list-pagination.inc.php) come in one call. It is asked in English
	//whatever the language of the page: the name of the movement, the titles and the posters are
	//then the stored ones, which this page has always shown in both languages.
	$strapipath="/movements/".$lngmovementid;
	$arrapiquery=array("ui_language"=>"en","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
	$arrmovement=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
	if (is_array($arrmovement)) {
		$intfound=true;
		$strmovementname=(string)($arrmovement['MOVEMENT_NAME'] ?? '');
		$strmovementsource=(string)($arrmovement['MOVEMENT_SOURCE'] ?? '');
		$strmovementtype=(string)($arrmovement['MOVEMENT_TYPE'] ?? '');
		$strmovementwikidataid=trim((string)($arrmovement['ID_WIKIDATA'] ?? ''));
		$strmovementposterpath=(string)($arrmovement['POSTER_PATH'] ?? '');
		$strmovementwikipediapath=(string)($arrmovement['WIKIPEDIA_IMAGE_PATH'] ?? '');
		$strmovementoverview=(string)($arrmovement['OVERVIEW'] ?? '');
	}

	if ($inthttpcode!=404 && !$intfound) {
		//The API did not answer, or not with a record: say so, not "not found".
		$strmessage=get_movie_string('lib_api_not_available');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	} else {
		if ($intfound) {
			f_headerdisplay($strmovementname,"",f_socialwikidataentity($strmovementname,$strmovementoverview,$strmovementwikipediapath,$strmovementposterpath));
			echo "<h1>".f_htmlspecialchars($strmovementname)."</h1>";

			if ($strmovementwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strmovementwikipediapath)."\" alt=\"".f_htmlattr($strmovementname)."\" title=\"".f_htmlattr($strmovementname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			}
			if ($strmovementposterpath!="") {
				echo "<p><img src=\"".f_htmlattr(f_getmovieposterpicture($strmovementposterpath))."\" alt=\"".f_htmlattr($strmovementname)."\" title=\"".f_htmlattr($strmovementname)."\" style=\"background-color: white;\" /></p>";
			}

			f_moviesectionreset(array("info","overview","movies","series","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strmovementwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strmovementwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strmovementwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strmovementwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}

			if ($strmovementsource!="") {
				echo "<p><strong>Source:</strong> ".f_htmlspecialchars($strmovementsource)."</p>";
			}
			if ($strmovementtype!="") {
				echo "<p><strong>Type:</strong> ".f_htmlspecialchars($strmovementtype)."</p>";
			}
			if ($strmovementoverview!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
				echo "<p>".nl2br(f_htmlspecialchars($strmovementoverview))."</p>";
			}
			if ($strmovementwikidataid!="") {
				//The class of the record and its statements, then its article: two calls, in the
				//language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strmovementwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
				echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_wikidata_type')),f_apiwikidatatypelabel($arrwikidata));
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strmovementwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			//Movies, then series: one page of each, the one the visitor asked for. The count in the
			//heading is the API's total for the whole list.
			$arrlistmovies=f_apilistpage($strapipath,$arrapiquery,"movies",$arrmovement,"movie_page","movement.php",array("movementid"=>$lngmovementid),"movies");
			echo f_moviesectionopen("movies","🎬",get_movie_string('lib_movies_section').": ".$arrlistmovies["total"],1);
			echo $arrlistmovies["nav"];
			echo "<table>";
			foreach ($arrlistmovies["rows"] as $rstempmovie) {
				$strmovietitle=(string)($rstempmovie['MOVIE_TITLE'] ?? '');
				f_movielistdisplay($rstempmovie['ID_MOVIE'] ?? 0,$strmovietitle,$strmovietitle,"",(string)($rstempmovie['DAT_RELEASE'] ?? ''),(string)($rstempmovie['ID_IMDB'] ?? ''),$rstempmovie['IMDB_RATING'] ?? '',"",(string)($rstempmovie['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempmovie['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistmovies["nav"];

			$arrlistseries=f_apilistpage($strapipath,$arrapiquery,"series",$arrmovement,"serie_page","movement.php",array("movementid"=>$lngmovementid),"series");
			echo f_moviesectionopen("series","📺",get_movie_string('lib_tv_shows_section').": ".$arrlistseries["total"],1);
			echo $arrlistseries["nav"];
			echo "<table>";
			foreach ($arrlistseries["rows"] as $rstempserierow) {
				$strserietitle=(string)($rstempserierow['SERIE_TITLE'] ?? '');
				f_serielistdisplay($rstempserierow['ID_SERIE'] ?? 0,$strserietitle,$strserietitle,"",(string)($rstempserierow['DAT_FIRST_AIR'] ?? ''),(string)($rstempserierow['DAT_LAST_AIR'] ?? ''),(string)($rstempserierow['ID_IMDB'] ?? ''),$rstempserierow['IMDB_RATING'] ?? '',"",(string)($rstempserierow['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempserierow['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistseries["nav"];
			echo f_moviesectionclose();

			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"movement"));
			//The anchor bar is built from the sections seen: it goes before the buffered body
			$strfichebody=ob_get_clean();
			echo f_movieanchorbar();
			echo $strfichebody;
			f_footerdisplay();
		} else {
			f_headerdisplay("Movement Not Found");
			echo "<h1>Movement not found.</h1>";
		}
	}
} else {
	f_headerdisplay("Invalid ID");
	echo "<h1>Invalid movement ID.</h1>";
}
?>
