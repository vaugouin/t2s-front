<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/movie-sections.inc.php");

{
	$lngnetworkid=f_apirequestlong("networkid");
	$inthttpcode=404;
	$intnetworkfound=false;

	if ($lngnetworkid>0) {
		//The record and its list come in one call, in the language of the page: the titles, the
		//overviews and the posters are then the localized ones, with the English ones where no
		//translation exists. The list holds the 1000 most popular series of the network, with
		//what a full card shows (original title, overview, genres); the headings count them all.
		$strapipath="/networks/".$lngnetworkid;
		$arrapiquery=array("ui_language"=>$struilang,"sort"=>"popularity","row_detail"=>"card","rows_per_page"=>1000);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intnetworkfound=true;
			$strnetworkname=trim((string)($rstemp['NETWORK_NAME'] ?? ''));
			$strnetworklogopath=trim((string)($rstemp['LOGO_PATH'] ?? ''));
			$strnetworkorigcountry=trim((string)($rstemp['ORIGIN_COUNTRY'] ?? ''));
			//Date of the last refresh of the record from its source
			$strnetworktimcreditscompleted=f_apitimestamp($rstemp['data_freshness']['tmdb_updated_at'] ?? '');
		}

		if ($intnetworkfound) {
			$lngseriecount=f_apicollectiontotal($rstemp,"series");
			//Display network data
			//Generated 2:3 card of the network; the API gives its path under the shared image root
			$strnetworksyntheticimagepath=trim((string)($rstemp['SYNTHETIC_IMAGE_PATH'] ?? ''));
			if ($strnetworksyntheticimagepath!="") {
				$strnetworksyntheticimagepath="/".$strnetworksyntheticimagepath;
			}
			//Social preview: same image as the page shows, generated card first then the logo
			$arrsocialnetwork=array();
			if ($strnetworksyntheticimagepath!="") {
				$arrsocialnetwork['image']=f_socialimageurl($strnetworksyntheticimagepath);
			} elseif ($strnetworklogopath!="") {
				$arrsocialnetwork['image']=f_socialimageurl($strtmdbimagespathbaseurl.$strnetworklogopath);
			}
			if (isset($arrsocialnetwork['image'])) {
				$arrsocialnetwork['imagealt']=$strnetworkname;
			}
			f_headerdisplay($strnetworkname,"",$arrsocialnetwork);
			echo "<h1>".$strnetworkname." ".": ".$lngseriecount." ".get_movie_string('lib_serie_item')."</h1>";
			if ($strnetworksyntheticimagepath!="") {
				//Padded 2:3 logo card
				echo "<p>";
				echo "<a href=\"".f_htmlattr($strnetworksyntheticimagepath)."\" target=\"_blank\" rel=\"noreferrer\">";
				echo "<img src=\"".f_htmlattr($strnetworksyntheticimagepath)."\" alt=\"".f_htmlattr($strnetworkname)."\" title=\"".f_htmlattr($strnetworkname)."\" width=\"300\" />";
				echo "</a>";
				echo "</p>";
			} elseif ($strnetworklogopath!="") {
				echo "<p>";
				echo "<a href=\"".$strtmdbimagesoriginalpathbaseurl.$strnetworklogopath."\" target=\"_blank\" rel=\"noreferrer\">";
				echo "<img src=\"".$strtmdbimagespathbaseurl.$strnetworklogopath."\" alt=\"".$strnetworkname."\" title=\"".$strnetworkname."\" style=\"background-color: white;\" />";
				echo "</a>";
				echo "</p>";
			}
			f_moviesectionreset(array("info","series"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			echo "<p>";
			echo "<a href=\"images.php?networkid=".$lngnetworkid."\">";
			echo get_movie_string('lib_all_images_network');
			echo "</a>";
			echo "</p>";
			if ($strnetworkorigcountry!="") {
				echo "<p><strong>".get_movie_string('lib_original_country')."</strong>: ".$strnetworkorigcountry."</p>";
			}

			echo "<p><strong>".get_movie_string('lib_person_record_updated').":</strong> ".$strnetworktimcreditscompleted;
			//Hook entity.actions: action links of the plugins on the record status line
			echo f_pluginhtml("entity.actions",array("type"=>"network","id"=>$lngnetworkid,"slot"=>"record"));
			echo "</p>";
			//Hook entity.status: lines of the plugins under the record status
			echo f_pluginhtml("entity.status",array("type"=>"network","id"=>$lngnetworkid));
			echo f_moviesectionopen("series","📺",get_movie_string('lib_series_section').": ".$lngseriecount,1);
			echo "<table>";
			foreach ((is_array($rstemp['series'] ?? null) ? $rstemp['series'] : array()) as $rstempserielist) {
				f_serielistdisplay((int)($rstempserielist['ID_SERIE'] ?? 0),(string)($rstempserielist['SERIE_TITLE'] ?? ''),(string)($rstempserielist['ORIGINAL_TITLE'] ?? ''),"",(string)($rstempserielist['DAT_FIRST_AIR'] ?? ''),(string)($rstempserielist['DAT_LAST_AIR'] ?? ''),trim((string)($rstempserielist['ID_IMDB'] ?? '')),$rstempserielist['IMDB_RATING'] ?? '',trim((string)($rstempserielist['OVERVIEW'] ?? '')),(string)($rstempserielist['POSTER_PATH'] ?? ''),(string)($rstempserielist['GENRES'] ?? ''),3,0,"float",$rstempserielist['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo f_moviesectionclose();
			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"network"));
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
			//Network record NOT found
			$strmessage=get_movie_string('lib_network_not_found');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	}  else {
		//networkid URL parameter not set
		$strmessage=get_movie_string('lib_networkid_not_set');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}

?>
