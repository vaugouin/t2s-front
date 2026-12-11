<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/api-list-pagination.inc.php");

{
	$lngcollectionid=f_apirequestlong("collectionid");
	$inthttpcode=404;
	$intcollectionfound=false;

	if ($lngcollectionid>0) {
		//The identifier of this page is the one of the source of the collection, not the one the
		//API numbers its collections with: record_source says so. The record and its movies come
		//in one call, in the language of the page (localized titles, overviews and posters, the
		//English ones where no translation exists), each movie with what a full card shows.
		//The record comes with the first page of 50 rows of each list, and the movies are shown one
		//page at a time (see lib/api-list-pagination.inc.php).
		$strapipath="/collections/".$lngcollectionid;
		$arrapiquery=array("record_source"=>"collection","ui_language"=>$struilang,"row_detail"=>"card","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intcollectionfound=true;
			$strcollectionoverview=(string)($rstemp['OVERVIEW'] ?? '');
			$strcollectionposterpath=(string)($rstemp['POSTER_PATH'] ?? '');
			$strcollectionname=(string)($rstemp['COLLECTION_NAME'] ?? '');
			$strcollectionbackdroppath=(string)($rstemp['BACKDROP_PATH'] ?? '');
			//Date of the last refresh of the record from its source
			$strcollectiontimcreditscompleted=f_apitimestamp($rstemp['data_freshness']['tmdb_updated_at'] ?? '');
		}

		if ($intcollectionfound) {
			$arrlistmovies=f_apilistpage($strapipath,$arrapiquery,"movies",$rstemp,"movie_page","collection.php",array("collectionid"=>$lngcollectionid),"movies");
			$arrcollectionmovies=$arrlistmovies["rows"];
			$lngmoviecount=$arrlistmovies["total"];
			//Display collection data
			//Social preview: the poster is the visual shown when the page URL is shared
			$arrsocialcollection=array();
			$arrsocialcollection['description']=$strcollectionoverview;
			if ($strcollectionposterpath!="") {
				$arrsocialcollection['image']=f_socialimageurl($strtmdbimagespathbaseurl.$strcollectionposterpath);
				//Posters are 2:3, so the w342 rendition is 342x513
				$arrsocialcollection['imagewidth']=342;
				$arrsocialcollection['imageheight']=513;
				$arrsocialcollection['imagealt']=$strcollectionname;
			}
			f_headerdisplay($strcollectionname,"",$arrsocialcollection);
			echo "<h1>".$strcollectionname.": ".$lngmoviecount." ".get_movie_string('lib_movie_item')."</h1>";
			if ($strcollectionposterpath!="") {
				echo "<p>";
				echo "<a href=\"".$strtmdbimagesoriginalpathbaseurl.$strcollectionposterpath."\" target=\"_blank\" rel=\"noreferrer\">";
				echo "<img src=\"".$strtmdbimagespathbaseurl.$strcollectionposterpath."\" alt=\"".$strcollectionname."\" title=\"".$strcollectionname."\" style=\"background-color: white;\" />";
				echo "</a>";
				echo "</p>";
			}
			f_moviesectionreset(array("info","overview","movies"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			echo "<p>";
			echo "<a href=\"images.php?collectionid=".$lngcollectionid."\">";
			echo get_movie_string('lib_all_images_collection');
			echo "</a>";
			echo "</p>";
			//Hook entity.actions: action links of the plugins on the record status line. The
			//line is left out when it has neither a date nor an action (a public page)
			$strcollectionactions=f_pluginhtml("entity.actions",array("type"=>"collection","id"=>$lngcollectionid,"slot"=>"record"));
			if (trim($strcollectiontimcreditscompleted)!="" || trim($strcollectionactions)!="") {
				echo "<p>";
				if (trim($strcollectiontimcreditscompleted)!="") {
					echo "<strong>".get_movie_string('lib_person_record_updated').":</strong> ".$strcollectiontimcreditscompleted;
				}
				echo $strcollectionactions;
				echo "</p>";
			}
			//Hook entity.status: lines of the plugins under the record status
			echo f_pluginhtml("entity.status",array("type"=>"collection","id"=>$lngcollectionid));
			echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
			echo "<p>".$strcollectionoverview."</p>";
			echo f_moviesectionopen("movies","🎬",get_movie_string('lib_movies_section'),1);

			//Most recent first within the page, as this page has always listed a collection
			echo $arrlistmovies["nav"];
			usort($arrcollectionmovies,function($arrmoviea,$arrmovieb) {
				return strcmp((string)($arrmovieb['DAT_RELEASE'] ?? ''),(string)($arrmoviea['DAT_RELEASE'] ?? ''));
			});
			echo "<table>";
			foreach ($arrcollectionmovies as $rstempcollectionmovie) {
				f_movielistdisplay((int)($rstempcollectionmovie['ID_MOVIE'] ?? 0),(string)($rstempcollectionmovie['MOVIE_TITLE'] ?? ''),(string)($rstempcollectionmovie['ORIGINAL_TITLE'] ?? ''),"",(string)($rstempcollectionmovie['DAT_RELEASE'] ?? ''),trim((string)($rstempcollectionmovie['ID_IMDB'] ?? '')),$rstempcollectionmovie['IMDB_RATING'] ?? '',trim((string)($rstempcollectionmovie['OVERVIEW'] ?? '')),(string)($rstempcollectionmovie['POSTER_PATH'] ?? ''),(string)($rstempcollectionmovie['GENRES'] ?? ''),3,0,"float",$rstempcollectionmovie['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistmovies["nav"];
			echo f_moviesectionclose();
			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"collection"));
			if ($strcollectionbackdroppath!="") {
				echo "<p><a href=\"".$strtmdbimagesoriginalpathbaseurl.$strcollectionbackdroppath."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"".$strtmdbimagespathbaseurl.$strcollectionbackdroppath."\" alt=\"".$strcollectionname."\" title=\"".$strcollectionname."\" style=\"background-color: white;\" /></a></p>";
			}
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
			//Collection record NOT found
			$strmessage=get_movie_string('lib_collection_not_found');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	}  else {
		//collectionid URL parameter not set
		$strmessage=get_movie_string('lib_collectionid_not_set');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}

?>
