<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/movie-sections.inc.php");

{
	$lnggenreid=f_apirequestlong("genreid");
	$inthttpcode=404;
	$intgenrefound=false;

	if ($lnggenreid>0) {
		//The record and its two lists come in one call, in the language of the page: the titles,
		//the overviews and the posters are then the localized ones, with the English ones where
		//no translation exists. Each list holds the 1000 most popular titles of the genre, with
		//what a full card shows (original title, overview, genres); the headings count them all.
		$strapipath="/genres/".$lnggenreid;
		$arrapiquery=array("ui_language"=>$struilang,"sort"=>"popularity","row_detail"=>"card","rows_per_page"=>1000);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intgenrefound=true;
			$strgenrename=(string)($rstemp['GENRE_NAME'] ?? '');
			//The English name is shown beside the name of the page on a page in another language
			$strgenreenname=($struilang!="en" ? (string)($rstemp['GENRE_NAME_EN'] ?? '') : "");
		}

		if ($intgenrefound) {
			$lngmoviecount=f_apicollectiontotal($rstemp,"movies");
			$lngseriecount=f_apicollectiontotal($rstemp,"series");
			//Display genre data
			//Generated 2:3 card of the genre; the API gives its path under the shared image root
			$strgenresyntheticimagepath=trim((string)($rstemp['SYNTHETIC_IMAGE_PATH'] ?? ''));
			if ($strgenresyntheticimagepath!="") {
				$strgenresyntheticimagepath="/".$strgenresyntheticimagepath;
			}
			//Social preview: same image as the page shows
			$arrsocialgenre=array();
			if ($strgenresyntheticimagepath!="") {
				$arrsocialgenre['image']=f_socialimageurl($strgenresyntheticimagepath);
				$arrsocialgenre['imagealt']=$strgenrename;
			}
			f_headerdisplay($strgenrename,"",$arrsocialgenre);
			echo "<h1>".get_movie_string('lib_genre_name')." : ".$strgenrename." (".$strgenreenname.")".": ".$lngmoviecount." ".get_movie_string('lib_movie_item').", ".$lngseriecount." ".get_movie_string('lib_serie_item')."</h1>";
			if ($strgenresyntheticimagepath!="") {
				echo "<p>";
				echo "<a href=\"".f_htmlattr($strgenresyntheticimagepath)."\" target=\"_blank\" rel=\"noreferrer\">";
				echo "<img src=\"".f_htmlattr($strgenresyntheticimagepath)."\" alt=\"".f_htmlattr($strgenrename)."\" title=\"".f_htmlattr($strgenrename)."\" width=\"300\" />";
				echo "</a>";
				echo "</p>";
			}

			f_moviesectionreset(array("movies","series"));
			ob_start();
			echo f_moviesectionopen("movies","🎬",$lngmoviecount." ".get_movie_string('lib_movie_item'),1);
			echo "<table>";
			foreach ((is_array($rstemp['movies'] ?? null) ? $rstemp['movies'] : array()) as $rstempmovielist) {
				f_movielistdisplay((int)($rstempmovielist['ID_MOVIE'] ?? 0),(string)($rstempmovielist['MOVIE_TITLE'] ?? ''),(string)($rstempmovielist['ORIGINAL_TITLE'] ?? ''),"",(string)($rstempmovielist['DAT_RELEASE'] ?? ''),trim((string)($rstempmovielist['ID_IMDB'] ?? '')),$rstempmovielist['IMDB_RATING'] ?? '',trim((string)($rstempmovielist['OVERVIEW'] ?? '')),(string)($rstempmovielist['POSTER_PATH'] ?? ''),(string)($rstempmovielist['GENRES'] ?? ''),3,0,"float",$rstempmovielist['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			//Display the TV series that belong to this genre
			echo f_moviesectionopen("series","📺",$lngseriecount." ".get_movie_string('lib_serie_item'),1);
			echo "<table>";
			foreach ((is_array($rstemp['series'] ?? null) ? $rstemp['series'] : array()) as $rstempserielist) {
				f_serielistdisplay((int)($rstempserielist['ID_SERIE'] ?? 0),(string)($rstempserielist['SERIE_TITLE'] ?? ''),(string)($rstempserielist['ORIGINAL_TITLE'] ?? ''),"",(string)($rstempserielist['DAT_FIRST_AIR'] ?? ''),(string)($rstempserielist['DAT_LAST_AIR'] ?? ''),trim((string)($rstempserielist['ID_IMDB'] ?? '')),$rstempserielist['IMDB_RATING'] ?? '',trim((string)($rstempserielist['OVERVIEW'] ?? '')),(string)($rstempserielist['POSTER_PATH'] ?? ''),(string)($rstempserielist['GENRES'] ?? ''),3,0,"float",$rstempserielist['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo f_moviesectionclose();
			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"genre"));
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
			//Genre record NOT found
			$strmessage=get_movie_string('lib_genre_not_found');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	}  else {
		//genreid URL parameter not set
		$strmessage=get_movie_string('lib_genreid_not_set');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}

?>
