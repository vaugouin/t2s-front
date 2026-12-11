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
	$lngepisodenumber=f_apirequestlong("episode");
	$inthttpcode=404;
	$rstempepisode=null;

	if ($lngserieid>0 && $lngseasonnumber>=0 && $lngepisodenumber>0) {
		//The episode, its season and series, its places and every credit come in one call, in
		//the language of the page: titles and overviews are the localized ones, the English
		//ones where no translation exists.
		$rstempepisode=f_apiget("/episodes/".$lngserieid."/".$lngseasonnumber."/".$lngepisodenumber,array("ui_language"=>$struilang,"page_details"=>1,"rows_per_page"=>1000),$inthttpcode,$strapierror);
	}
	if (!is_array($rstempepisode)) {
		$strmessage=get_movie_string(($lngserieid>0 && $lngseasonnumber>=0 && $lngepisodenumber>0 && $inthttpcode!=404) ? 'lib_api_not_available' : 'lib_episode_not_found_db');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
		exit;
	}

	$lngepisodeid=(int)($rstempepisode['ID_EPISODE'] ?? 0);
	$strserietitle=(string)($rstempepisode['series']['SERIE_TITLE'] ?? '');
	$strepisodetitle=(string)($rstempepisode['EPISODE_TITLE'] ?? '');
	$strepisodeoverview=(string)($rstempepisode['OVERVIEW'] ?? '');
	$strepisodedatair=(string)($rstempepisode['DAT_AIR'] ?? '');
	$lngepisoderuntime=(int)($rstempepisode['RUNTIME'] ?? 0);
	$strepisodeproductioncode=(string)($rstempepisode['PRODUCTION_CODE'] ?? '');
	$strepisodeepisodetype=(string)($rstempepisode['EPISODE_TYPE'] ?? '');
	$strepisodestillpath=(string)($rstempepisode['STILL_PATH'] ?? '');
	$strepisodeidimdb=trim((string)($rstempepisode['ID_IMDB'] ?? ''));
	$strepisodeidwikidata=trim((string)($rstempepisode['ID_WIKIDATA'] ?? ''));
	$lngepisodeidtvdb=(int)($rstempepisode['ID_TVDB'] ?? 0);
	$strepisodetimcreditscompleted=f_apitimestamp($rstempepisode['TIM_CREDITS_COMPLETED'] ?? '');

	$strepisodewikidatainstanceof="";
	$arrepisodewikidata=null;
	if ($strepisodeidwikidata!="") {
		$arrepisodewikidata=f_apiget("/wikidata/".$strepisodeidwikidata,array("ui_language"=>$struilang));
		$strepisodewikidatainstanceof=f_apiwikidatatypelabel($arrepisodewikidata);
	}

	$strepisodedisplaytitle=get_movie_string('lib_episode_episode')." ".$lngepisodenumber;
	if ($strepisodetitle!="") {
		$strepisodedisplaytitle.=" - ".$strepisodetitle;
	}
	$strepisodetmdburl="https://www.themoviedb.org/tv/".$lngserieid."/season/".$lngseasonnumber."/episode/".$lngepisodenumber;
	if ($strepisodeidimdb!="") {
		$strepisodeimdburl="https://www.imdb.com/title/".$strepisodeidimdb."/";
	}
	if ($strepisodeidwikidata!="") {
		$strepisodewikidataurl="https://www.wikidata.org/wiki/".$strepisodeidwikidata;
	}
	$strpagetitle=$strserietitle." - ".get_movie_string('lib_season_season')." ".$lngseasonnumber." - ".$strepisodedisplaytitle;
	//Social preview: the still is the visual shown when the page URL is shared
	$arrsocialepisode=array();
	$arrsocialepisode['description']=$strepisodeoverview;
	if ($strepisodestillpath!="") {
		$arrsocialepisode['image']=f_socialimageurl($strtmdbimagespathbaseurl.$strepisodestillpath);
		//A still is landscape, unlike the 2:3 posters, so the wide card suits it and crops nothing
		$arrsocialepisode['card']="summary_large_image";
		$arrsocialepisode['imagealt']=$strpagetitle;
	}
	f_headerdisplay($strpagetitle,"",$arrsocialepisode);
	$strserieseasonurl="season.php?serieid=".$lngserieid."&season=".$lngseasonnumber;
	$strserieurl="serie.php?serieid=".$lngserieid;

	echo "<h1>".$strpagetitle;
	//Hook entity.h1: badges and links added by the plugins after the title
	echo f_pluginhtml("entity.h1",array("type"=>"episode","id"=>$lngepisodeid,"serieid"=>$lngserieid));
	echo "</h1>";
	if ($strepisodestillpath!="") {
		echo "<p>";
		echo "<a href=\"".$strtmdbimagesoriginalpathbaseurl.$strepisodestillpath."\" target=\"_blank\" rel=\"noreferrer\">";
		echo "<img src=\"".$strtmdbimagespathbaseurl.$strepisodestillpath."\" alt=\"".$strpagetitle."\" title=\"".$strpagetitle."\" style=\"background-color: white;\" />";
		echo "</a>";
		echo "</p>";
	}

	f_moviesectionreset(array("info","overview","cast","crew"));
	ob_start();
	echo f_moviesectionopen("info","🪪",get_movie_string('lib_serie_section_tmdb'),1);
	echo "<p><strong>".get_movie_string('lib_season_parent_serie').":</strong> <a href=\"".$strserieurl."\">".$strserietitle."</a></p>";
	echo "<p><strong>".get_movie_string('lib_episode_parent_season').":</strong> <a href=\"".$strserieseasonurl."\">".get_movie_string('lib_season_season')." ".$lngseasonnumber."</a></p>";
	echo "<p><strong>".get_movie_string('lib_episode_episode_number').":</strong> ".$lngepisodenumber."</p>";
	if ($strepisodetitle!="") {
		echo "<p><strong>".get_movie_string('lib_episode_title').":</strong> ".$strepisodetitle."</p>";
	}
	if ($strepisodedatair!="") {
		echo "<p><strong>".get_movie_string('lib_episode_air_date').":</strong> ".$strepisodedatair."</p>";
	}
	if ($lngepisoderuntime>0) {
		echo "<p><strong>".get_movie_string('lib_episode_runtime').":</strong> ".$lngepisoderuntime." ".get_movie_string('lib_serie_minutes')."</p>";
	}
	if ($strepisodeproductioncode!="") {
		echo "<p><strong>".get_movie_string('lib_episode_production_code').":</strong> ".$strepisodeproductioncode."</p>";
	}
	if ($strepisodeepisodetype!="") {
		echo "<p><strong>".get_movie_string('lib_episode_type').":</strong> ".$strepisodeepisodetype."</p>";
	}
	//IMDb only, like the movie and serie pages: IMDb rates episodes one by one, a sourced figure.
	//The vote count rides inside the value, "7.8 (15234 votes)".
	$strepisodeimdbrating=f_imdbratingdisplay((float)($rstempepisode['IMDB_RATING'] ?? 0),(int)($rstempepisode['IMDB_VOTES'] ?? 0));
	if ($strepisodeimdbrating!="") {
		echo "<p><strong>".get_movie_string('lib_episode_imdb_rating').":</strong> ".$strepisodeimdbrating."</p>";
	}
	echo "<p><strong>".get_movie_string('lib_serie_id_tmdb').":</strong> ";
	if ($lngepisodeid>0) {
		echo "<a href=\"".$strepisodetmdburl."\" target=\"_blank\" rel=\"noreferrer\">".$lngepisodeid."</a>";
		echo " <a href=\"".$strepisodetmdburl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/tmdb-icon.webp\" width=\"103\" height=\"16\" alt=\"TMDb\" title=\"TMDb\"></a>";
	} else {
		echo $lngepisodeid;
	}
	echo "</p>";
	//No label without a value: a special season or episode often has no IMDb id
	if ($strepisodeidimdb!="") {
		echo "<p><strong>".get_movie_string('lib_serie_id_imdb').":</strong> ";
		echo "<a href=\"".$strepisodeimdburl."\" target=\"_blank\" rel=\"noreferrer\">".$strepisodeidimdb."</a>";
		echo " <a href=\"".$strepisodeimdburl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"images/IMDb-icon.png\" width=\"31\" height=\"16\" alt=\"IMDb\" title=\"IMDb\"></a>";
		echo "</p>";
	}
	//No label without a value: a special season or episode often has no Wikidata id
	if ($strepisodeidwikidata!="") {
		echo "<p><strong>".get_movie_string('lib_serie_id_wikidata').":</strong> ";
		echo "<a href=\"".$strepisodewikidataurl."\" target=\"_blank\" rel=\"noreferrer\">".$strepisodeidwikidata."</a>";
		echo " <a href=\"".$strepisodewikidataurl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a>";
		echo "</p>";
	}
	if ($lngepisodeidtvdb>0) {
		echo "<p><strong>".get_movie_string('lib_episode_id_tvdb').":</strong> ".$lngepisodeidtvdb."</p>";
	}

	// The places of the episode, as on the series page: the role is carried by the link, two
	// separate lines so that a filming set does not pass for a place of the story. The English
	// name only, and nameless places left out, for the same reasons as on the series page.
	$arrt2slocations=array('filming' => "", 'narrative' => "");
	$arrlocationrows=(is_array($rstempepisode['locations'] ?? null) ? $rstempepisode['locations'] : array());
	usort($arrlocationrows,function($arra,$arrb) {
		$intcmp=(int)($arra['DISPLAY_ORDER'] ?? 0)-(int)($arrb['DISPLAY_ORDER'] ?? 0);
		return $intcmp!=0 ? $intcmp : strcmp((string)($arra['LOCATION_NAME_EN'] ?? ''),(string)($arrb['LOCATION_NAME_EN'] ?? ''));
	});
	foreach ($arrlocationrows as $rstemplocation) {
		$strt2slocationrole=trim((string)($rstemplocation["LOCATION_ROLE"] ?? ''));
		$lngt2slocationid=(int)($rstemplocation["ID_LOCATION"] ?? 0);
		$strt2slocationname=trim((string)($rstemplocation["LOCATION_NAME_EN"] ?? ''));
		if (!isset($arrt2slocations[$strt2slocationrole]) || $strt2slocationname=="" || $lngt2slocationid<=0) {
			continue;
		}
		if ($arrt2slocations[$strt2slocationrole]!="") {
			$arrt2slocations[$strt2slocationrole].=", ";
		}
		$arrt2slocations[$strt2slocationrole].="<a href=\"location.php?locationid=".$lngt2slocationid."\">".f_htmlspecialchars($strt2slocationname)."</a>";
	}
	if ($arrt2slocations['filming']!="") {
		echo "<p><strong>".get_movie_string('lib_episode_locations_filming').":</strong> ".$arrt2slocations['filming']."</p>";
	}
	if ($arrt2slocations['narrative']!="") {
		echo "<p><strong>".get_movie_string('lib_episode_locations_narrative').":</strong> ".$arrt2slocations['narrative']."</p>";
	}

	if ($strepisodetimcreditscompleted!="") {
		echo "<p><strong>".get_movie_string('lib_person_record_updated').":</strong> ".$strepisodetimcreditscompleted."</p>";
	}
	echo f_moviesectionopen("overview","📝",get_movie_string('lib_episode_overview'),1);
	echo "<p>".str_replace("\r","<br />",str_replace("\n","<br />",$strepisodeoverview))."</p>";

	if ($strepisodeidwikidata!="") {
		$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
		echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_serie_section_wikidata'));
		echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_serie_wikidata_type')),$strepisodewikidatainstanceof);
		//The "Filmed in" and "Set in" lines above already show P915 and P840
		echo f_apiwikidatablock($arrepisodewikidata,$struilang,", ",f_t2slocationwikidataexcluded($arrt2slocations));

		echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_serie_section_wikipedia'));
		echo f_apiwikipediablock(f_apiget("/wikipedia/".$strepisodeidwikidata,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
	}

	//Every credit of the episode, one row per person
	echo f_moviesectionopen("cast","🎭",get_movie_string('lib_episode_cast'));
	echo f_apicreditstable(f_apirecordcredits($rstempepisode),"cast",(bool)$intprivate,"serie");
	echo f_moviesectionopen("crew","🛠️",get_movie_string('lib_episode_crew'));
	echo f_apicreditstable(f_apirecordcredits($rstempepisode),"crew",(bool)$intprivate,"serie");

	//Hook entity.sections: sections added by the plugins after the core sections
	echo f_pluginhtml("entity.sections",array("type"=>"episode","id"=>$lngepisodeid,"serieid"=>$lngserieid));

	echo f_moviesectionclose();
	//The anchor bar is built from the sections seen: it goes before the buffered body
	$strfichebody=ob_get_clean();
	echo f_movieanchorbar();
	echo $strfichebody;
	f_footerdisplay();
}
?>
