<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");
include_once(__DIR__."/award-format.inc.php");
include_once(__DIR__."/swipe-viewer.inc.php");
include_once(__DIR__."/social-ids.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/api-work-blocks.inc.php");

{
	$lngpersonid=f_apirequestlong("personid");
	$strimdbid=substr(trim(f_apirequeststring("imdbid",15)),0,15);
	$inthttpcode=404;
	$intpersonfound=false;

	if ($lngpersonid==0 && $strimdbid!="") {
		//A page addressed by its IMDb id: the API names the person who carries it
		$arrlookup=f_apiget("/lookup/imdb/".rawurlencode($strimdbid),array(),$inthttpcode,$strapierror);
		if (is_array($arrlookup) && ($arrlookup['ENTITY_TYPE'] ?? '')=="person") {
			$lngpersonid=(int)($arrlookup['ID'] ?? 0);
		}
		if ($lngpersonid==0) {
			//Person record NOT found
			$strmessage=get_movie_string(($inthttpcode==404 || is_array($arrlookup)) ? 'lib_person_not_found' : 'lib_api_not_available');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
			exit;
		}
	}
	if ($lngpersonid>0) {
		//The record, its groups, causes of death, awards (each win with the work it was won
		//for), nominations and Wikidata occupations, its other names and its whole filmography come in one call, in
		//the language of the page: names and titles are the localized ones, the English ones
		//where no translation exists.
		$strapipath="/persons/".$lngpersonid;
		$arrapiquery=array("ui_language"=>$struilang,"page_details"=>1,"rows_per_page"=>200);
		$rstempperson=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstempperson)) {
			$intpersonfound=true;
			$arrpersonsocialids=f_socialidsfromrow($rstempperson);
			$strpersonidimdb=trim((string)($rstempperson["ID_IMDB"] ?? ''));
			$strpersonbiography=(string)($rstempperson['BIOGRAPHY'] ?? '');
			$strpersonbirthday=substr((string)($rstempperson['BIRTHDAY'] ?? ''),0,10);
			$strpersondeathday=substr((string)($rstempperson['DEATHDAY'] ?? ''),0,10);
			$intpersongender=(int)($rstempperson['GENDER'] ?? 0);
			$strpersonprofilepath=(string)($rstempperson['PROFILE_PATH'] ?? '');
			$strpersonhomepage=(string)($rstempperson['HOMEPAGE_URL'] ?? '');
			$strpersonname=(string)($rstempperson['PERSON_NAME'] ?? '');
			$strpersonplaceofbirth=(string)($rstempperson['PLACE_OF_BIRTH'] ?? '');
			$strpersoncountryofbirth=(string)($rstempperson['COUNTRY_OF_BIRTH'] ?? '');
			$dblpersonpopularity=(float)($rstempperson['POPULARITY'] ?? 0);
			$strpersonknownfordepartment=(string)($rstempperson['KNOWN_FOR_DEPARTMENT'] ?? '');
			$intpersonadult=(int)($rstempperson['ADULT'] ?? 0);
			$strpersontimcreditscompleted=f_apitimestamp($rstempperson['TIM_CREDITS_COMPLETED'] ?? '');
			$strpersonidwikidata=trim((string)($rstempperson["ID_WIKIDATA"] ?? ''));
			$strpersonaliases=trim((string)($rstempperson['ALIASES'] ?? ''));
			if ($strpersonidimdb!="") {
				$strpersonimdburl="https://www.imdb.com/name/".$strpersonidimdb."/";
			}
			if ($strpersonidwikidata!="") {
				$strpersonwikidataurl="https://www.wikidata.org/wiki/".$strpersonidwikidata;
			}
			$strpersontmdburl="https://www.themoviedb.org/person/".$lngpersonid;
			//Age at death, or today; none without a valid birth date
			$lngpersonage=null;
			$birth=($strpersonbirthday!=="" ? DateTimeImmutable::createFromFormat('Y-m-d|', $strpersonbirthday) : false);
			$end=($strpersondeathday!=="" ? DateTimeImmutable::createFromFormat('Y-m-d|', $strpersondeathday) : new DateTimeImmutable('today'));
			if ($birth!==false && $end!==false && $end>=$birth) {
				$lngpersonage=$end->diff($birth)->y;
			}
			//Other names, each with the family of its language
			$arrpersonalsoknownas=array();
			foreach ((is_array($rstempperson['also_known_as'] ?? null) ? $rstempperson['also_known_as'] : array()) as $rstpersonalias) {
				$strpersonaliasname=trim((string)($rstpersonalias['PERSON_NAME'] ?? ''));
				$strpersonaliaslanguagefamily=trim((string)($rstpersonalias['LANGUAGE_FAMILY'] ?? ''));
				if ($strpersonaliasname!="") {
					$arrpersonalsoknownas[]=$strpersonaliasname.($strpersonaliaslanguagefamily!="" ? " (".$strpersonaliaslanguagefamily.")" : "");
				}
			}
			$strpersonalsoknownas=implode(", ",$arrpersonalsoknownas);
		}

		if ($intpersonfound) {
			//The statements of the Wikidata item give the class of the person and the Wikidata
			//block: one more call, in the language of the page.
			$arrpersonwikidata=($strpersonidwikidata!="" ? f_apiget("/wikidata/".$strpersonidwikidata,array("ui_language"=>$struilang)) : null);
			$strpersonwikidatainstanceof=f_apiwikidatatypelabel($arrpersonwikidata);
			//Display person data
			//Social preview: the profile picture is the visual shown when the page URL is shared
			$arrsocialperson=array();
			$arrsocialperson['description']=$strpersonbiography;
			if ($strpersonprofilepath!="") {
				$arrsocialperson['image']=f_socialimageurl($strtmdbimagespathbaseurl.$strpersonprofilepath);
				//TMDb profile pictures are 2:3, so the w342 rendition is 342x513
				$arrsocialperson['imagewidth']=342;
				$arrsocialperson['imageheight']=513;
				$arrsocialperson['imagealt']=$strpersonname;
			}
			f_headerdisplay($strpersonname,"",$arrsocialperson);
			echo "<h1>".$strpersonname."</h1>";
			if ($strpersonknownfordepartment!="") {
				echo "<h2>".$strpersonknownfordepartment."</h2>";
			}
			//Lead picture: every portrait of the person, the record's own first, swiped one at a time (lib/swipe-viewer.inc.php)
			$arrswipepaths=f_swipeviewerpaths($strpersonprofilepath,$rstempperson['portraits'] ?? array());
			if (count($arrswipepaths)>0) {
				echo f_swipeviewerhtml($arrswipepaths,$strtmdbimagespathbaseurl,$strtmdbimagesoriginalpathbaseurl,$strpersonname,array("autostart"=>true,"background"=>"","labels"=>array("previous"=>get_movie_string('lib_image_previous'),"next"=>get_movie_string('lib_image_next'),"start"=>get_movie_string('lib_slideshow_start'),"stop"=>get_movie_string('lib_slideshow_stop'))));
				echo f_swipeviewerjs();
			}
			echo "<p>";
			echo "<a href=\"images.php?personid=".$lngpersonid."\">";
			echo get_movie_string('lib_person_all_images');
			echo "</a>";
			echo "</p>";

			f_moviesectionreset(array("info","biography","cast","crew","ids","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",($struilang!="en"?"Informations":"Information"),1);

			if ($strpersonbirthday!="") {
				echo "<p><strong>".get_movie_string('lib_person_birth').":</strong> ".$strpersonbirthday."</p>";
			}
			if ($strpersondeathday!="") {
				echo "<p><strong>".get_movie_string('lib_person_death').":</strong> ".$strpersondeathday."</p>";
			}
			if ($lngpersonage !== null) {
				echo "<p><strong>".get_movie_string('lib_person_age').":</strong> ".$lngpersonage." ".get_movie_string('lib_person_age_years')."</p>";
			}
			if ($intpersongender > 0) {
				echo "<p><strong>".get_movie_string('lib_person_gender').":</strong> ";
				if ($intpersongender == 1) {
					echo get_movie_string('lib_person_gender_woman');
				} else if ($intpersongender == 2) {
					echo get_movie_string('lib_person_gender_man');
				}
				echo "</p>";
			}
			if ($strpersonplaceofbirth != "") {
				echo "<p><strong>".get_movie_string('lib_person_place_of_birth').":</strong> ".$strpersonplaceofbirth."</p>";
			}
			if ($strpersoncountryofbirth != "") {
				echo "<p><strong>".get_movie_string('lib_person_country_of_birth').":</strong> ".$strpersoncountryofbirth."</p>";
			}
			//Occupations from Wikidata (P106), the most significant first. No occupation page
			//exists on the site, so each name links to its Wikidata item.
			$strt2soccupations=f_apinamedlinks($rstempperson['occupations'] ?? array(),"OCCUPATION_NAME","ID_WIKIDATA","https://www.wikidata.org/wiki/",true);
			if ($strt2soccupations!="") {
				echo "<p><strong>".get_movie_string('lib_person_occupations').":</strong> ".$strt2soccupations."</p>";
			}
			if ($strpersonalsoknownas != "") {
				echo "<p><strong>".get_movie_string('lib_person_also_known_as').":</strong> ".$strpersonalsoknownas."</p>";
			}
			if ($strpersonhomepage != "") {
				echo "<p><strong>".get_movie_string('lib_person_homepage').":</strong> <a href=\"".$strpersonhomepage."\" target=\"_blank\" rel=\"noreferrer\">".$strpersonhomepage."</a></p>";
			}
			echo "<p><strong>".get_movie_string('lib_person_popularity').":</strong> ".$dblpersonpopularity."</p>";
			echo "<p><strong>".get_movie_string('lib_person_is_adult').":</strong> ".get_movie_string($intpersonadult ? 'lib_yes' : 'lib_no');
			echo "</p>";

			$strt2sgroups=f_apinamedlinks($rstempperson['groups'] ?? array(),"GROUP_NAME","ID_GROUP","group.php?groupid=");
			if ($strt2sgroups!="") {
				echo "<p><strong>".get_movie_string('lib_person_groups').":</strong> ".$strt2sgroups."</p>";
			}
			$strt2sdeaths=f_apinamedlinks($rstempperson['deaths'] ?? array(),"DEATH_NAME","ID_DEATH","death.php?deathid=");
			if ($strt2sdeaths!="") {
				echo "<p><strong>".get_movie_string('lib_person_deaths').":</strong> ".$strt2sdeaths."</p>";
			}
			//One award per entry, followed by the years of its wins and the work each was won for
			$arrt2sawards=array();
			foreach ((is_array($rstempperson['awards'] ?? null) ? $rstempperson['awards'] : array()) as $arrt2saward) {
				$strt2sawardname=trim((string)($arrt2saward['AWARD_NAME'] ?? ''));
				if ($strt2sawardname=="") {
					continue;
				}
				$strt2saward="<a href=\"award.php?awardid=".(int)($arrt2saward['ID_AWARD'] ?? 0)."\">".$strt2sawardname."</a>";
				$strt2sawardwins=f_awardwinshtml(is_array($arrt2saward['wins'] ?? null) ? $arrt2saward['wins'] : array(),$struilang,get_movie_string('lib_award_for'));
				if ($strt2sawardwins!="") {
					$strt2saward.=" (".$strt2sawardwins.")";
				}
				$arrt2sawards[]=$strt2saward;
			}
			if (count($arrt2sawards)>0) {
				echo "<p><strong>".get_movie_string('lib_person_awards').":</strong> ".implode(", ",$arrt2sawards)."</p>";
			}
			$strt2snominations=f_apinamedlinks($rstempperson['nominations'] ?? array(),"NOMINATION_NAME","ID_NOMINATION","nomination.php?nominationid=");
			if ($strt2snominations!="") {
				echo "<p><strong>".get_movie_string('lib_person_nominations').":</strong> ".$strt2snominations."</p>";
			}
			// No places section on a person page, by choice: P915 (filming location) and P840
			// (narrative location) are properties of a work, never of a person. The place of birth
			// above is another fact, carried by the TMDb record and linked to no place page.

			//Hook entity.admin: maintenance lines of the plugins
			echo f_pluginhtml("entity.admin",array("type"=>"person","id"=>$lngpersonid));
			echo "<p><strong>".get_movie_string('lib_person_record_updated').":</strong> ".$strpersontimcreditscompleted;
			//Hook entity.actions: action links of the plugins on the record status line
			echo f_pluginhtml("entity.actions",array("type"=>"person","id"=>$lngpersonid,"slot"=>"record"));
			echo "</p>";
			//Hook entity.status: lines of the plugins under the record status
			echo f_pluginhtml("entity.status",array("type"=>"person","id"=>$lngpersonid));
			echo f_moviesectionopen("ids","🔗",($struilang!="en"?"Identifiants externes":"External IDs"));
			echo "<p><strong>".get_movie_string('lib_person_id_tmdb').":</strong> ";
			echo "<a href=\"".$strpersontmdburl."\" target=\"_blank\" rel=\"noreferrer\">".$lngpersonid."</a>";
			echo " <a href=\"".$strpersontmdburl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/tmdb-icon.webp\" width=\"103\" height=\"16\" alt=\"TMDb\" title=\"TMDb\"></a>";
			echo "</p>";
			echo "<p><strong>".get_movie_string('lib_person_id_imdb').":</strong> ";
			if ($strpersonidimdb!="") {
				echo "<a href=\"".$strpersonimdburl."\" target=\"_blank\" rel=\"noreferrer\">".$strpersonidimdb."</a>";
				echo " <a href=\"".$strpersonimdburl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"images/IMDb-icon.png\" width=\"31\" height=\"16\" alt=\"IMDb\" title=\"IMDb\"></a>";
			}
			echo "</p>";
			echo "<p><strong>".get_movie_string('lib_person_id_wikidata').":</strong> ";
			if ($strpersonidwikidata!="") {
				echo "<a href=\"".$strpersonwikidataurl."\" target=\"_blank\" rel=\"noreferrer\">".$strpersonidwikidata."</a>";
				echo " <a href=\"".$strpersonwikidataurl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a>";
			}
			echo "</p>";
			echo f_apiwikipediaidline($rstempperson['wikipedia_page'] ?? null,$struilang);
			echo f_socialidshtml($arrpersonsocialids ?? array(),f_socialidslabels());
			if ($strpersonbiography!="") {
				echo f_moviesectionopen("biography","📝",get_movie_string('lib_person_biography'),1);
				echo "<p>".str_replace("\r","<br />",str_replace("\n","<br />",$strpersonbiography))."</p>";
			}

			echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_person_wikidata'));
			echo f_apiwikidatamediasection($arrpersonwikidata);
			$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
			echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_person_type')),$strpersonwikidatainstanceof);
			if ($strpersonaliases!="") {
				echo "<p><strong>".get_movie_string('lib_person_aliases').":</strong> ".$strpersonaliases."</p>";
			}
			echo f_apiwikidatablock($arrpersonwikidata,$struilang,", ");

			echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_person_wikipedia'));
			if ($strpersonidwikidata!="") {
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strpersonidwikidata,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			//The filmography, cast then crew, one row per work, most recent first; the credits
			//of the person on one work are joined on its row
			echo f_moviesectionopen("cast","🎭",get_movie_string('lib_person_cast'));
			echo f_apifilmographytable($rstempperson['filmography_cast'] ?? array(),"cast");
			echo f_moviesectionopen("crew","🛠️",get_movie_string('lib_person_crew'));
			echo f_apifilmographytable($rstempperson['filmography_crew'] ?? array(),"crew");
			echo f_moviesectionclose();
			//The songs this person performs according to Wikidata, then the movies and series that use them
			echo f_moviesectionwrap("songs","🎵",f_apisongssection($rstempperson,"songs","performer"));
			ob_start();
			f_apisongworkcards($rstempperson,"song_movies","movie");
			echo f_moviesectionwrap("song-movies","🎬",ob_get_clean());
			ob_start();
			f_apisongworkcards($rstempperson,"song_series","serie");
			echo f_moviesectionwrap("song-series","📺",ob_get_clean());
			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"person"));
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
			//Person record NOT found
			$strmessage=get_movie_string('lib_person_not_found');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	}  else {
		//personid URL parameter not set
		$strmessage=get_movie_string('lib_person_id_not_set');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}

?>
