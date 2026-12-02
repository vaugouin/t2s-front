<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/movie-sections.inc.php");

{
	//The name is kept as typed for the API call and escaped wherever it is shown
	$strcharacter=trim(f_apirequeststring("character"));

	if ($strcharacter!="") {
		//The movies and the series whose cast carries this character name, and the persons who
		//played it, come in one call, each list most popular first, in the language of the page
		//(localized titles, overviews and posters, the English ones where no translation exists).
		//A name no credit carries is answered with three empty lists.
		$strapipath="/characters/by-name";
		$arrapiquery=array("name"=>$strcharacter,"ui_language"=>$struilang,"row_detail"=>"card","rows_per_page"=>1000);
		$inthttpcode=0;
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$lngmoviecount=f_apicollectiontotal($rstemp,"movies");
			$lngseriecount=f_apicollectiontotal($rstemp,"series");
			$lngpersoncount=f_apicollectiontotal($rstemp,"persons");

			//Display character data
			f_headerdisplay(f_htmlspecialchars($strcharacter));
			echo "<h1>".f_htmlspecialchars($strcharacter).": ".$lngmoviecount." ".get_movie_string('lib_movie_item').", ".$lngseriecount." ".get_movie_string('lib_serie_item').", ".$lngpersoncount." ".get_movie_string('lib_person_item')."</h1>";

			f_moviesectionreset(array("movies","series","persons"));
			ob_start();
			echo f_moviesectionopen("movies","🎬",get_movie_string('lib_movies_section'),1);
			echo "<table>";
			foreach ((is_array($rstemp['movies'] ?? null) ? $rstemp['movies'] : array()) as $rstempmovielist) {
				f_movielistdisplay((int)($rstempmovielist['ID_MOVIE'] ?? 0),(string)($rstempmovielist['MOVIE_TITLE'] ?? ''),(string)($rstempmovielist['ORIGINAL_TITLE'] ?? ''),"",(string)($rstempmovielist['DAT_RELEASE'] ?? ''),trim((string)($rstempmovielist['ID_IMDB'] ?? '')),$rstempmovielist['IMDB_RATING'] ?? '',trim((string)($rstempmovielist['OVERVIEW'] ?? '')),(string)($rstempmovielist['POSTER_PATH'] ?? ''),(string)($rstempmovielist['GENRES'] ?? ''),3,0,"float",$rstempmovielist['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";

			echo f_moviesectionopen("series","📺",get_movie_string('lib_series_section'),1);
			echo "<table>";
			foreach ((is_array($rstemp['series'] ?? null) ? $rstemp['series'] : array()) as $rstempserielist) {
				f_serielistdisplay((int)($rstempserielist['ID_SERIE'] ?? 0),(string)($rstempserielist['SERIE_TITLE'] ?? ''),(string)($rstempserielist['ORIGINAL_TITLE'] ?? ''),"",(string)($rstempserielist['DAT_FIRST_AIR'] ?? ''),(string)($rstempserielist['DAT_LAST_AIR'] ?? ''),trim((string)($rstempserielist['ID_IMDB'] ?? '')),$rstempserielist['IMDB_RATING'] ?? '',trim((string)($rstempserielist['OVERVIEW'] ?? '')),(string)($rstempserielist['POSTER_PATH'] ?? ''),(string)($rstempserielist['GENRES'] ?? ''),3,0,"float",$rstempserielist['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";

			//The 100 most popular persons who played the character
			echo f_moviesectionopen("persons","👤",get_movie_string('lib_persons_section'),1);
			echo "<table>";
			foreach (array_slice((is_array($rstemp['persons'] ?? null) ? $rstemp['persons'] : array()),0,100) as $rstemppersonlist) {
				f_personlistdisplay((int)($rstemppersonlist['ID_PERSON'] ?? 0),(string)($rstemppersonlist['PERSON_NAME'] ?? ''),trim((string)($rstemppersonlist['BIOGRAPHY'] ?? '')),(string)($rstemppersonlist['BIRTHDAY'] ?? ''),(string)($rstemppersonlist['DEATHDAY'] ?? ''),trim((string)($rstemppersonlist['ID_IMDB'] ?? '')),(string)($rstemppersonlist['PROFILE_PATH'] ?? ''),3);
			}
			echo "</table>";
			echo f_moviesectionclose();

			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"character"));
			//The anchor bar is built from the sections seen: it goes before the buffered body
			$strfichebody=ob_get_clean();
			echo f_movieanchorbar();
			echo $strfichebody;
			f_footerdisplay();
		} else {
			//The API did not answer
			$strmessage=get_movie_string('lib_api_not_available');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	}  else {
		//character URL parameter not set
		$strmessage=get_movie_string('lib_character_not_set');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}

?>
