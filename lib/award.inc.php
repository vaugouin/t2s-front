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
include_once(__DIR__."/award-format.inc.php");

if (!function_exists('f_awardpageyears')) {
	//Purpose: the years an award was won by a movie or a series, as win rows
	//Params: $arryears the years of the wins, as the API lists them on the row of the winner
	//Returns: one array("AWARD_YEAR" => year) per win, the shape the caption of the wins reads
	function f_awardpageyears($arryears) {
		$arrrows=array();
		foreach ((is_array($arryears) ? $arryears : array()) as $varyear) {
			$arrrows[]=array("AWARD_YEAR"=>$varyear);
		}
		return $arrrows;
	}
}

{
	$lngawardid=f_apirequestlong("awardid");
	$inthttpcode=404;
	$intfound=false;

	if ($lngawardid>0) {
		//The record and the first page of 50 rows of each of its lists (see lib/api-list-pagination.inc.php) come in one call. It is asked in English
		//whatever the language of the page: the name, the titles and the posters are then the
		//stored ones, which this page has always shown in both languages.
		$strapipath="/awards/".$lngawardid;
		$arrapiquery=array("ui_language"=>"en","fr_columns"=>"keep","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intfound=true;
			$strawardname=isset($rstemp['AWARD_NAME']) ? $rstemp['AWARD_NAME'] : '';
			$strawardsource=isset($rstemp['AWARD_SOURCE']) ? $rstemp['AWARD_SOURCE'] : '';
			$strawardtype=isset($rstemp['AWARD_TYPE']) ? $rstemp['AWARD_TYPE'] : '';
			$strawardwikidataid=isset($rstemp['ID_WIKIDATA']) ? trim($rstemp['ID_WIKIDATA']) : '';
			$strawardposterpath=isset($rstemp['POSTER_PATH']) ? $rstemp['POSTER_PATH'] : '';
			$strawardwikipediapath=isset($rstemp['WIKIPEDIA_IMAGE_PATH']) ? $rstemp['WIKIPEDIA_IMAGE_PATH'] : '';
			$strawardoverview=isset($rstemp['OVERVIEW']) ? $rstemp['OVERVIEW'] : '';
		}

		if ($intfound) {
			f_headerdisplay($strawardname,"",f_socialwikidataentity($strawardname,$strawardoverview,$strawardwikipediapath,$strawardposterpath));
			echo "<h1>".f_htmlspecialchars($strawardname)."</h1>";

			if ($strawardwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strawardwikipediapath)."\" alt=\"".f_htmlattr($strawardname)."\" title=\"".f_htmlattr($strawardname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			}
			if ($strawardposterpath!="") {
				echo "<p><img src=\"".f_htmlattr(f_getmovieposterpicture($strawardposterpath))."\" alt=\"".f_htmlattr($strawardname)."\" title=\"".f_htmlattr($strawardname)."\" style=\"background-color: white;\" /></p>";
			}

			f_moviesectionreset(array("info","overview","movies","series","persons","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strawardwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strawardwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strawardwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strawardwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}

			if ($strawardsource!="") {
				echo "<p><strong>Source:</strong> ".f_htmlspecialchars($strawardsource)."</p>";
			}
			if ($strawardtype!="") {
				echo "<p><strong>Type:</strong> ".f_htmlspecialchars($strawardtype)."</p>";
			}
			if ($strawardoverview!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
				echo "<p>".nl2br(f_htmlspecialchars($strawardoverview))."</p>";
			}
			if ($strawardwikidataid!="") {
				//The class of the record and its statements, then its article: two calls, in the
				//language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strawardwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
				echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_wikidata_type')),f_apiwikidatatypelabel($arrwikidata));
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strawardwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			$arrlistmovies=f_apilistpage($strapipath,$arrapiquery,"movies",$rstemp,"movie_page","award.php",array("awardid"=>$lngawardid),"movies");
			echo f_moviesectionopen("movies","🎬",get_movie_string('lib_movies_section').": ".$arrlistmovies["total"],1);
			echo $arrlistmovies["nav"];
			echo "<table>";
			foreach ($arrlistmovies["rows"] as $rstempmovie) {
				$strmovietitle=(string)($rstempmovie['MOVIE_TITLE'] ?? '');
				f_movielistdisplay($rstempmovie['ID_MOVIE'] ?? 0,$strmovietitle,$strmovietitle,"",(string)($rstempmovie['DAT_RELEASE'] ?? ''),(string)($rstempmovie['ID_IMDB'] ?? ''),$rstempmovie['IMDB_RATING'] ?? '',f_awardwinscaption(f_awardpageyears($rstempmovie['AWARD_YEARS'] ?? array()), $struilang, get_movie_string('lib_award_won'), get_movie_string('lib_award_for')),(string)($rstempmovie['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempmovie['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistmovies["nav"];

			$arrlistseries=f_apilistpage($strapipath,$arrapiquery,"series",$rstemp,"serie_page","award.php",array("awardid"=>$lngawardid),"series");
			echo f_moviesectionopen("series","📺",get_movie_string('lib_tv_shows_section').": ".$arrlistseries["total"],1);
			echo $arrlistseries["nav"];
			echo "<table>";
			foreach ($arrlistseries["rows"] as $rstempserierow) {
				$strserietitle=(string)($rstempserierow['SERIE_TITLE'] ?? '');
				f_serielistdisplay($rstempserierow['ID_SERIE'] ?? 0,$strserietitle,$strserietitle,"",(string)($rstempserierow['DAT_FIRST_AIR'] ?? ''),(string)($rstempserierow['DAT_LAST_AIR'] ?? ''),(string)($rstempserierow['ID_IMDB'] ?? ''),$rstempserierow['IMDB_RATING'] ?? '',f_awardwinscaption(f_awardpageyears($rstempserierow['AWARD_YEARS'] ?? array()), $struilang, get_movie_string('lib_award_won'), get_movie_string('lib_award_for')),(string)($rstempserierow['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempserierow['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistseries["nav"];

			$arrlistpersons=f_apilistpage($strapipath,$arrapiquery,"persons",$rstemp,"person_page","award.php",array("awardid"=>$lngawardid),"persons");
			echo f_moviesectionopen("persons","👥",get_movie_string('lib_persons_section').": ".$arrlistpersons["total"]." ".get_movie_string('lib_person_item'),1);
			echo $arrlistpersons["nav"];
			echo "<table>";
			foreach ($arrlistpersons["rows"] as $rstempperson) {
				f_personlistdisplay($rstempperson['ID_PERSON'] ?? 0,(string)($rstempperson['PERSON_NAME'] ?? ''),(string)($rstempperson['BIOGRAPHY'] ?? ''),(string)($rstempperson['BIRTHDAY'] ?? ''),(string)($rstempperson['DEATHDAY'] ?? ''),(string)($rstempperson['ID_IMDB'] ?? ''),(string)($rstempperson['PROFILE_PATH'] ?? ''),3,f_awardwinscaption(($rstempperson['wins'] ?? array()), $struilang, get_movie_string('lib_award_won'), get_movie_string('lib_award_for')));
			}
			echo "</table>";
			echo $arrlistpersons["nav"];
			echo f_moviesectionclose();

			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"award"));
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
			f_headerdisplay("Award Not Found");
			echo "<h1>Award not found.</h1>";
		}
	} else {
		f_headerdisplay("Invalid ID");
		echo "<h1>Invalid award ID.</h1>";
	}
}
?>
