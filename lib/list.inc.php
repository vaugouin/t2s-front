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
	$lnglistid=f_apirequestlong("listid");
	$inthttpcode=404;
	$intlistfound=false;

	if ($lnglistid>0) {
		//The identifier of this page is the one of the source of the list, not the one the API
		//numbers its lists with: record_source says so. Only the lists kept for the catalogue
		//are served; any other answers "not found". The record and its two lists come in one
		//call, in the language of the page (localized titles, overviews and posters, the English
		//ones where no translation exists), each row with what a full card shows.
		//The record comes with the first page of 50 rows of each list, and the movies and the series
		//are shown one page at a time (see lib/api-list-pagination.inc.php).
		$strapipath="/lists/".$lnglistid;
		$arrapiquery=array("record_source"=>"list","ui_language"=>$struilang,"row_detail"=>"card","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		$strlistwikidataitemid="";
		if (is_array($rstemp)) {
			$intlistfound=true;
			$strlistdescription=(string)($rstemp['OVERVIEW'] ?? '');
			$strlistposterpath=(string)($rstemp['POSTER_PATH'] ?? '');
			$strlistname=(string)($rstemp['LIST_NAME'] ?? '');
			$strlistwikidataitemid=trim((string)($rstemp['ID_WIKIDATA'] ?? ''));
			//Date of the last refresh of the record from its source
			$strlisttimcreditscompleted=f_apitimestamp($rstemp['data_freshness']['tmdb_updated_at'] ?? '');
		}

		if ($intlistfound) {
			$arrlistmoviepage=f_apilistpage($strapipath,$arrapiquery,"movies",$rstemp,"movie_page","list.php",array("listid"=>$lnglistid),"movies");
			$arrlistseriepage=f_apilistpage($strapipath,$arrapiquery,"series",$rstemp,"serie_page","list.php",array("listid"=>$lnglistid),"series");
			$arrlistmovies=$arrlistmoviepage["rows"];
			$arrlistseries=$arrlistseriepage["rows"];
			$lngmoviecount=$arrlistmoviepage["total"];
			$lngseriecount=$arrlistseriepage["total"];
			$lngitemcount=$lngmoviecount+$lngseriecount;
			//Links of the movies of the page of the list on IMDb, one per line, in the order of the list
			$strmovieimdblinksall="";
			foreach ($arrlistmovies as $rstempmovielist) {
				$strmovieidimdblink=trim((string)($rstempmovielist['ID_IMDB'] ?? ''));
				if ($strmovieidimdblink!="") {
					$strmovieimdblinksall.="https://www.imdb.com/title/".$strmovieidimdblink."/\r\n";
				}
			}
			//Display list data
			//Social preview: the poster is the visual shown when the page URL is shared
			$arrsociallist=array();
			$arrsociallist['description']=$strlistdescription;
			if ($strlistposterpath!="") {
				$arrsociallist['image']=f_socialimageurl($strtmdbimagespathbaseurl.$strlistposterpath);
				//Posters are 2:3, so the w342 rendition is 342x513
				$arrsociallist['imagewidth']=342;
				$arrsociallist['imageheight']=513;
				$arrsociallist['imagealt']=$strlistname;
			}
			f_headerdisplay($strlistname,"",$arrsociallist);
			echo "<h1>".$strlistname.": ".$lngitemcount." ".get_movie_string('lib_movie_item')."</h1>";
			if ($strlistposterpath!="") {
				echo "<p>";
				echo "<a href=\"".$strtmdbimagesoriginalpathbaseurl.$strlistposterpath."\" target=\"_blank\" rel=\"noreferrer\">";
				echo "<img src=\"".$strtmdbimagespathbaseurl.$strlistposterpath."\" alt=\"".$strlistname."\" title=\"".$strlistname."\" style=\"background-color: white;\" />";
				echo "</a>";
				echo "</p>";
			}

			f_moviesectionreset(array("info","overview","movies","series","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			echo "<p>".get_movie_string('lib_person_record_updated').": ".$strlisttimcreditscompleted;
			//Hook entity.actions: action links of the plugins on the record status line
			echo f_pluginhtml("entity.actions",array("type"=>"list","id"=>$lnglistid,"slot"=>"refresh"));
			//Hook entity.actions: action links of the plugins on the record status line
			echo f_pluginhtml("entity.actions",array("type"=>"list","id"=>$lnglistid,"slot"=>"record"));
			echo "</p>";
			//Hook entity.status: lines of the plugins under the record status
			echo f_pluginhtml("entity.status",array("type"=>"list","id"=>$lnglistid));
			echo "<textarea id=\"movieimdblinks\" name=\"movieimdblinks\" cols=\"80\" rows=\"10\" class=\"responsive-input\" maxlength=\"10000000\" wrap=\"\">";
			echo $strmovieimdblinksall;
			echo "</textarea>";
			if ($strlistdescription!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_description_section'),1);
				echo "<p>".str_replace("\r","<br />",str_replace("\n","<br />",$strlistdescription))."</p>";
			}

			echo f_moviesectionopen("movies","🎬",get_movie_string('lib_movies_section').": ".$lngmoviecount,1);
			echo $arrlistmoviepage["nav"];
			echo "<table>";
			foreach ($arrlistmovies as $rstempmovielist) {
				f_movielistdisplay((int)($rstempmovielist['ID_MOVIE'] ?? 0),(string)($rstempmovielist['MOVIE_TITLE'] ?? ''),(string)($rstempmovielist['ORIGINAL_TITLE'] ?? ''),"",(string)($rstempmovielist['DAT_RELEASE'] ?? ''),trim((string)($rstempmovielist['ID_IMDB'] ?? '')),$rstempmovielist['IMDB_RATING'] ?? '',trim((string)($rstempmovielist['OVERVIEW'] ?? '')),(string)($rstempmovielist['POSTER_PATH'] ?? ''),(string)($rstempmovielist['GENRES'] ?? ''),3,0,"float",$rstempmovielist['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistmoviepage["nav"];
			echo f_moviesectionopen("series","📺",get_movie_string('lib_tv_shows_section').": ".$lngseriecount,1);
			echo $arrlistseriepage["nav"];
			echo "<table>";
			foreach ($arrlistseries as $rstempserielist) {
				f_serielistdisplay((int)($rstempserielist['ID_SERIE'] ?? 0),(string)($rstempserielist['SERIE_TITLE'] ?? ''),(string)($rstempserielist['ORIGINAL_TITLE'] ?? ''),"",(string)($rstempserielist['DAT_FIRST_AIR'] ?? ''),(string)($rstempserielist['DAT_LAST_AIR'] ?? ''),trim((string)($rstempserielist['ID_IMDB'] ?? '')),$rstempserielist['IMDB_RATING'] ?? '',trim((string)($rstempserielist['OVERVIEW'] ?? '')),(string)($rstempserielist['POSTER_PATH'] ?? ''),(string)($rstempserielist['GENRES'] ?? ''),3,0,"float",$rstempserielist['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistseriepage["nav"];
			if ($strlistwikidataitemid!="") {
				//The statements of the item of the list, then its article: two calls, in the
				//language of the page.
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				echo f_apiwikidatablock(f_apiget("/wikidata/".$strlistwikidataitemid,array("ui_language"=>$struilang)),$struilang,", ");
				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strlistwikidataitemid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}
			echo f_moviesectionclose();
			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"list"));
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
			//List record NOT found
			//Filter page.url: a plugin that can load the list from its source answers the URL of
			//its page (private mode only); without one the visitor gets the message
			$strredirectscript=f_pluginfilter("page.url","",array("page"=>"list-load","params"=>array("listid"=>$lnglistid)));
			if ($strredirectscript!="") {
				header("Location: ".$strredirectscript);
			} else {
				$strmessage=get_movie_string('lib_list_not_found_db');
				f_headerdisplay($strmessage);
				echo "<h1>".$strmessage."</h1>";
				f_footerdisplay();
			}
		}
	}  else {
		//listid URL parameter not set
		$strmessage=get_movie_string('lib_listid_not_set');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}

?>
