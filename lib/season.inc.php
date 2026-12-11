<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/api-work-blocks.inc.php");

{
	$lngserieid=f_apirequestlong("serieid");
	$lngseasonnumber=f_apirequestlong("season");
	$inthttpcode=404;
	$rstempseason=null;

	if ($lngserieid>0 && $lngseasonnumber>=0) {
		//The season, its series, its episodes and every credit come in one call, in the
		//language of the page: titles, overviews and posters are the localized ones, the
		//English ones where no translation exists.
		$rstempseason=f_apiget("/seasons/".$lngserieid."/".$lngseasonnumber,array("ui_language"=>$struilang,"page_details"=>1,"rows_per_page"=>1000),$inthttpcode,$strapierror);
	}
	if (!is_array($rstempseason)) {
		$strmessage=get_movie_string(($lngserieid>0 && $lngseasonnumber>=0 && $inthttpcode!=404) ? 'lib_api_not_available' : 'lib_season_not_found_db');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
		exit;
	}

	$lngseasonid=(int)($rstempseason['ID_SEASON'] ?? 0);
	$strseasontitle=(string)($rstempseason['SEASON_TITLE'] ?? '');
	$strseasonoverview=(string)($rstempseason['OVERVIEW'] ?? '');
	$strseasondatair=(string)($rstempseason['DAT_AIR'] ?? '');
	$strseasonposterpath=(string)($rstempseason['POSTER_PATH'] ?? '');
	$lngseasonepisodecount=(int)($rstempseason['EPISODE_COUNT'] ?? 0);
	$strseasonidimdb=trim((string)($rstempseason['ID_IMDB'] ?? ''));
	$strseasonidwikidata=trim((string)($rstempseason['ID_WIKIDATA'] ?? ''));
	$lngseasonidtvdb=(int)($rstempseason['ID_TVDB'] ?? 0);
	$lngseasondisplayorder=(int)($rstempseason['DISPLAY_ORDER'] ?? 0);
	$strseasontimcreditscompleted=f_apitimestamp($rstempseason['TIM_CREDITS_COMPLETED'] ?? '');
	$strserietitle=(string)($rstempseason['series']['SERIE_TITLE'] ?? '');

	$strseasonwikidatainstanceof="";
	$arrseasonwikidata=null;
	if ($strseasonidwikidata!="") {
		$arrseasonwikidata=f_apiget("/wikidata/".$strseasonidwikidata,array("ui_language"=>$struilang));
		$strseasonwikidatainstanceof=f_apiwikidatatypelabel($arrseasonwikidata);
	}

	$strseasondisplaytitle=get_movie_string('lib_season_season')." ".$lngseasonnumber;
	if ($strseasontitle!="" && $strseasontitle!=$strseasondisplaytitle) {
		$strseasondisplaytitle.=" - ".$strseasontitle;
	}
	$strserieshorttitle=$strserietitle;
	if ($strserieshorttitle=="") {
		$strserieshorttitle=get_movie_string('lib_tv_shows_section');
	}
	$strseasontmdburl="https://www.themoviedb.org/tv/".$lngserieid."/season/".$lngseasonnumber;
	if ($strseasonidimdb!="") {
		$strseasonimdburl="https://www.imdb.com/title/".$strseasonidimdb."/";
	}
	if ($strseasonidwikidata!="") {
		$strseasonwikidataurl="https://www.wikidata.org/wiki/".$strseasonidwikidata;
	}
	$strpagetitle=$strserieshorttitle." - ".$strseasondisplaytitle;
	//Social preview: the season poster is the visual shown when the page URL is shared
	$arrsocialseason=array();
	$arrsocialseason['description']=$strseasonoverview;
	if ($strseasonposterpath!="") {
		$arrsocialseason['image']=f_socialimageurl($strtmdbimagespathbaseurl.$strseasonposterpath);
		//TMDb posters are 2:3, so the w342 rendition is 342x513
		$arrsocialseason['imagewidth']=342;
		$arrsocialseason['imageheight']=513;
		$arrsocialseason['imagealt']=$strpagetitle;
	}
	f_headerdisplay($strpagetitle,"",$arrsocialseason);

	echo "<h1>".$strpagetitle;
	//Hook entity.h1: badges and links added by the plugins after the title
	echo f_pluginhtml("entity.h1",array("type"=>"season","id"=>$lngseasonid,"serieid"=>$lngserieid));
	echo "</h1>";
	if ($strseasonposterpath!="") {
		echo "<p>";
		echo "<a href=\"".$strtmdbimagesoriginalpathbaseurl.$strseasonposterpath."\" target=\"_blank\" rel=\"noreferrer\">";
		echo "<img src=\"".$strtmdbimagespathbaseurl.$strseasonposterpath."\" alt=\"".$strpagetitle."\" title=\"".$strpagetitle."\" style=\"background-color: white;\" />";
		echo "</a>";
		echo "</p>";
	}

	$strserieurl="serie.php?serieid=".$lngserieid;
	f_moviesectionreset(array("info","overview","cast","crew"));
	ob_start();
	echo f_moviesectionopen("info","🪪",get_movie_string('lib_serie_section_tmdb'),1);
	echo "<p><strong>".get_movie_string('lib_season_parent_serie').":</strong> <a href=\"".$strserieurl."\">".$strserietitle."</a></p>";
	echo "<p><strong>".get_movie_string('lib_season_season_number').":</strong> ".$lngseasonnumber."</p>";
	if ($strseasontitle!="") {
		echo "<p><strong>".get_movie_string('lib_season_title').":</strong> ".$strseasontitle."</p>";
	}
	if ($strseasondatair!="") {
		echo "<p><strong>".get_movie_string('lib_season_air_date').":</strong> ".$strseasondatair."</p>";
	}
	if ($lngseasonepisodecount>0) {
		echo "<p><strong>".get_movie_string('lib_season_episode_count').":</strong> ".$lngseasonepisodecount."</p>";
	}
	//IMDb rates titles and episodes, never seasons: this rating is the mean of the rated
	//episodes, rolled up by the preprocess, and the number of those episodes says what it rests
	//on. Nothing is printed when no episode of the season carries a rating.
	$strseasonimdbrating=f_imdbratingdisplay((float)($rstempseason['IMDB_RATING'] ?? 0),0,(int)($rstempseason['IMDB_RATED_EPISODES'] ?? 0));
	if ($strseasonimdbrating!="") {
		echo "<p><strong>".get_movie_string('lib_season_imdb_rating').":</strong> ".$strseasonimdbrating."</p>";
	}
	if ($lngseasondisplayorder>0) {
		echo "<p><strong>".get_movie_string('lib_season_display_order').":</strong> ".$lngseasondisplayorder."</p>";
	}
	echo "<p><strong>".get_movie_string('lib_serie_id_tmdb').":</strong> ";
	if ($lngseasonid>0) {
		echo "<a href=\"".$strseasontmdburl."\" target=\"_blank\" rel=\"noreferrer\">".$lngseasonid."</a>";
		echo " <a href=\"".$strseasontmdburl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/tmdb-icon.webp\" width=\"103\" height=\"16\" alt=\"TMDb\" title=\"TMDb\"></a>";
	} else {
		echo $lngseasonid;
	}
	echo "</p>";
	//No label without a value: a special season or episode often has no IMDb id
	if ($strseasonidimdb!="") {
		echo "<p><strong>".get_movie_string('lib_serie_id_imdb').":</strong> ";
		echo "<a href=\"".$strseasonimdburl."\" target=\"_blank\" rel=\"noreferrer\">".$strseasonidimdb."</a>";
		echo " <a href=\"".$strseasonimdburl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"images/IMDb-icon.png\" width=\"31\" height=\"16\" alt=\"IMDb\" title=\"IMDb\"></a>";
		echo "</p>";
	}
	//No label without a value: a special season or episode often has no Wikidata id
	if ($strseasonidwikidata!="") {
		echo "<p><strong>".get_movie_string('lib_serie_id_wikidata').":</strong> ";
		echo "<a href=\"".$strseasonwikidataurl."\" target=\"_blank\" rel=\"noreferrer\">".$strseasonidwikidata."</a>";
		echo " <a href=\"".$strseasonwikidataurl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a>";
		echo "</p>";
	}
	if ($lngseasonidtvdb>0) {
		echo "<p><strong>".get_movie_string('lib_season_id_tvdb').":</strong> ".$lngseasonidtvdb."</p>";
	}

	if ($strseasontimcreditscompleted!="") {
		echo "<p><strong>".get_movie_string('lib_person_record_updated').":</strong> ".$strseasontimcreditscompleted."</p>";
	}
	echo f_moviesectionopen("overview","📝",get_movie_string('lib_season_overview'),1);
	echo "<p>".str_replace("\r","<br />",str_replace("\n","<br />",$strseasonoverview))."</p>";

	if ($strseasonidwikidata!="") {
		$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
		echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_serie_section_wikidata'));
		echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_serie_wikidata_type')),$strseasonwikidatainstanceof);
		echo f_apiwikidatablock($arrseasonwikidata,$struilang,", ");

		echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_serie_section_wikipedia'));
		echo f_apiwikipediablock(f_apiget("/wikipedia/".$strseasonidwikidata,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
	}

	//The episodes by number, each with its rating when IMDb has one: an episode with no IMDb
	//id, or aired too recently to be rated, still appears, with no rating line
	echo f_moviesectionopen("episodes","📺",get_movie_string('lib_season_episodes'),1);
	$arrseasonepisodes=(is_array($rstempseason['episodes'] ?? null) ? $rstempseason['episodes'] : array());
	echo "<table>";
	foreach ($arrseasonepisodes as $rstempepisode) {
		$lngepisodeid=(int)($rstempepisode['ID_EPISODE'] ?? 0);
		$lngepisodenumber=(int)($rstempepisode['EPISODE_NUMBER'] ?? 0);
		$strepisodetitle=(string)($rstempepisode['EPISODE_TITLE'] ?? '');
		$strepisodedatair=(string)($rstempepisode['DAT_AIR'] ?? '');
		$lngepisoderuntime=(int)($rstempepisode['RUNTIME'] ?? 0);
		$strepisodestillpath=(string)($rstempepisode['STILL_PATH'] ?? '');
		$strepisodeoverview=(string)($rstempepisode['OVERVIEW'] ?? '');
		$strepisodeurl="episode.php?serieid=".$lngserieid."&season=".$lngseasonnumber."&episode=".$lngepisodenumber;
		echo "<tr>";
		echo "<td valign=\"top\">";
		if ($strepisodestillpath!="") {
			echo "<a href=\"".$strepisodeurl."\"><img src=\"".$strtmdbimagespathbaseurl.$strepisodestillpath."\" alt=\"".$strepisodetitle."\" title=\"".$strepisodetitle."\" style=\"background-color: white; max-width: 342px;\" /></a>";
		}
		echo "</td>";
		echo "<td valign=\"top\">";
		echo "<a href=\"".$strepisodeurl."\">".get_movie_string('lib_episode_episode')." ".$lngepisodenumber;
		if ($strepisodetitle!="") {
			echo ": ".$strepisodetitle;
		}
		echo "</a>";
		if ($strepisodedatair!="") {
			echo "<br /><strong>".get_movie_string('lib_episode_air_date').":</strong> ".$strepisodedatair;
		}
		if ($lngepisoderuntime>0) {
			echo "<br /><strong>".get_movie_string('lib_episode_runtime').":</strong> ".$lngepisoderuntime." ".get_movie_string('lib_serie_minutes');
		}
		//Hook season.episode.row: what the plugins add under an episode of the table
		echo f_pluginhtml("season.episode.row",array("seasonid"=>$lngseasonid,"episodeid"=>$lngepisodeid));
		$strepisodeimdbrating=f_imdbratingdisplay($rstempepisode['IMDB_RATING'] ?? 0,$rstempepisode['IMDB_VOTES'] ?? 0);
		if ($strepisodeimdbrating!="") {
			echo "<br /><strong>".get_movie_string('lib_episode_imdb_rating').":</strong> ".$strepisodeimdbrating;
		}
		if ($strepisodeoverview!="") {
			echo "<br />".str_replace("\r","<br />",str_replace("\n","<br />",$strepisodeoverview));
		}
		echo "</td>";
		echo "</tr>";
	}
	echo "</table>";

	//Every credit of the season, one row per person, with the episodes each credit covers
	echo f_moviesectionopen("cast","🎭",get_movie_string('lib_season_cast'));
	echo f_apicreditstable(f_apirecordcredits($rstempseason),"cast",(bool)$intprivate,"serie");
	echo f_moviesectionopen("crew","🛠️",get_movie_string('lib_season_crew'));
	echo f_apicreditstable(f_apirecordcredits($rstempseason),"crew",(bool)$intprivate,"serie");

	//Hook entity.sections: sections added by the plugins after the core sections
	echo f_pluginhtml("entity.sections",array("type"=>"season","id"=>$lngseasonid,"serieid"=>$lngserieid));

	echo f_moviesectionclose();
	//The anchor bar is built from the sections seen: it goes before the buffered body
	$strfichebody=ob_get_clean();
	echo f_movieanchorbar();
	echo $strfichebody;
	f_footerdisplay();
}
?>
