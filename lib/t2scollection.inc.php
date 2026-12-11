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
	$lngcollectionid=f_apirequestlong("collectionid");
	$inthttpcode=404;
	$intfound=false;

	if ($lngcollectionid>0) {
		//The record and the first page of 50 rows of each of its lists (see lib/api-list-pagination.inc.php) come in one call. It is asked in English
		//whatever the language of the page: the name, the titles and the posters are then the
		//stored ones, which this page has always shown in both languages.
		$strapipath="/collections/".$lngcollectionid;
		$arrapiquery=array("ui_language"=>"en","fr_columns"=>"keep","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intfound=true;
			$strcollectionname=isset($rstemp['COLLECTION_NAME']) ? $rstemp['COLLECTION_NAME'] : '';
			$strcollectionsource=isset($rstemp['COLLECTION_SOURCE']) ? $rstemp['COLLECTION_SOURCE'] : '';
			$lngcollectionidrecord=isset($rstemp['ID_RECORD']) ? f_stringtolong($rstemp['ID_RECORD']) : 0;
			$strcollectiontype=isset($rstemp['COLLECTION_TYPE']) ? $rstemp['COLLECTION_TYPE'] : '';
			$strcollectionwikidataid=isset($rstemp['ID_WIKIDATA']) ? trim($rstemp['ID_WIKIDATA']) : '';
			$strcollectionposterpath=isset($rstemp['POSTER_PATH']) ? $rstemp['POSTER_PATH'] : '';
			$strcollectionwikipediapath=isset($rstemp['WIKIPEDIA_IMAGE_PATH']) ? $rstemp['WIKIPEDIA_IMAGE_PATH'] : '';
			$strcollectionoverview=isset($rstemp['OVERVIEW']) ? $rstemp['OVERVIEW'] : '';
		}

		if ($intfound) {
			f_headerdisplay($strcollectionname,"",f_socialwikidataentity($strcollectionname,$strcollectionoverview,$strcollectionwikipediapath,$strcollectionposterpath));
			echo "<h1>".f_htmlspecialchars($strcollectionname)."</h1>";

			if ($strcollectionwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strcollectionwikipediapath)."\" alt=\"".f_htmlattr($strcollectionname)."\" title=\"".f_htmlattr($strcollectionname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			}
			if ($strcollectionposterpath!="") {
				echo "<p><img src=\"".f_htmlattr(f_getmovieposterpicture($strcollectionposterpath,4))."\" alt=\"".f_htmlattr($strcollectionname)."\" title=\"".f_htmlattr($strcollectionname)."\" style=\"background-color: white;\" /></p>";
			}

			f_moviesectionreset(array("info","overview","movies","series","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strcollectionwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strcollectionwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strcollectionwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strcollectionwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}

			if ($strcollectionsource!="") {
				echo "<p><strong>Source:</strong> ".f_htmlspecialchars($strcollectionsource)."</p>";
				if ($lngcollectionidrecord>0) {
					echo "<p><strong>ID_RECORD:</strong> ".f_htmlspecialchars($lngcollectionidrecord)."</p>";
				}
			}
			if ($strcollectiontype!="") {
				echo "<p><strong>Type:</strong> ".f_htmlspecialchars($strcollectiontype)."</p>";
			}
			if ($strcollectionoverview!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
				echo "<p>".nl2br(f_htmlspecialchars($strcollectionoverview))."</p>";
			}
			if ($strcollectionwikidataid!="") {
				//The class of the record and its statements, then its article: two calls, in the
				//language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strcollectionwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
				echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_wikidata_type')),f_apiwikidatatypelabel($arrwikidata));
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strcollectionwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			$arrlistmovies=f_apilistpage($strapipath,$arrapiquery,"movies",$rstemp,"movie_page","t2scollection.php",array("collectionid"=>$lngcollectionid),"movies");
			echo f_moviesectionopen("movies","🎬",get_movie_string('lib_movies_section').": ".$arrlistmovies["total"],1);
			echo $arrlistmovies["nav"];
			echo "<table>";
			foreach ($arrlistmovies["rows"] as $rstempmovie) {
				$strmovietitle=(string)($rstempmovie['MOVIE_TITLE'] ?? '');
				f_movielistdisplay($rstempmovie['ID_MOVIE'] ?? 0,$strmovietitle,$strmovietitle,"",(string)($rstempmovie['DAT_RELEASE'] ?? ''),(string)($rstempmovie['ID_IMDB'] ?? ''),$rstempmovie['IMDB_RATING'] ?? '',"",(string)($rstempmovie['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempmovie['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistmovies["nav"];

			$arrlistseries=f_apilistpage($strapipath,$arrapiquery,"series",$rstemp,"serie_page","t2scollection.php",array("collectionid"=>$lngcollectionid),"series");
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
			echo f_pluginhtml("page.beforefooter",array("page"=>"t2scollection"));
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
			f_headerdisplay("Collection Not Found");
			echo "<h1>Collection not found.</h1>";
		}
	} else {
		f_headerdisplay("Invalid ID");
		echo "<h1>Invalid collection ID.</h1>";
	}
}
?>
