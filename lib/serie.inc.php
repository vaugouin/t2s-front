<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/award-format.inc.php");
include_once(__DIR__."/swipe-viewer.inc.php");
include_once(__DIR__."/social-ids.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");
include_once(__DIR__."/watch-country.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/api-work-blocks.inc.php");

{
	$arrwatchcountryoptions=f_apiwatchcountryoptions($struilang);
	$strwatchcountry=f_apiwatchcountryresolve($arrwatchcountryoptions);
	$lngserieid=f_apirequestlong("serieid");
	$strimdbid=substr(trim(f_apirequeststring("imdbid",15)),0,15);
	$inthttpcode=404;
	$intseriefound=false;

	if ($lngserieid==0 && $strimdbid!="") {
		//A page addressed by its IMDb id: the API names the series that carries it
		$arrlookup=f_apiget("/lookup/imdb/".rawurlencode($strimdbid),array(),$inthttpcode,$strapierror);
		if (is_array($arrlookup) && ($arrlookup['ENTITY_TYPE'] ?? '')=="serie") {
			$lngserieid=(int)($arrlookup['ID'] ?? 0);
		}
		if ($lngserieid==0) {
			//Serie record NOT found
			$strmessage=get_movie_string(($inthttpcode==404 || is_array($arrlookup)) ? 'lib_serie_not_found_db' : 'lib_api_not_available');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
			exit;
		}
	}
	if ($lngserieid>0) {
		//The record, its lists and the blocks of the page (every credit, keywords, country and
		//language names, watch providers of the watch country, budgets and box office) come in
		//one call, in the language of the page: titles, overviews, taglines, posters, season
		//titles and names are the localized ones, the English ones where no translation exists.
		$strapipath="/series/".$lngserieid;
		$arrapiquery=array("ui_language"=>$struilang,"page_details"=>1,"row_detail"=>"card","rows_per_page"=>1000);
		if ($strwatchcountry!="") {
			$arrapiquery["watch_country"]=$strwatchcountry;
		}
		$rstempserie=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstempserie)) {
			$intseriefound=true;
			$arrseriesocialids=f_socialidsfromrow($rstempserie);
			$strserieidimdb=trim((string)($rstempserie["ID_IMDB"] ?? ''));
			$strserieoverview=(string)($rstempserie['OVERVIEW'] ?? '');
			$strseriedatfirstair=(string)($rstempserie['DAT_FIRST_AIR'] ?? '');
			$strseriefirstairyear=substr($strseriedatfirstair,0,4);
			$strseriedatlastair=(string)($rstempserie['DAT_LAST_AIR'] ?? '');
			$strserielastairyear=substr($strseriedatlastair,0,4);
			$strserieposterpath=(string)($rstempserie['POSTER_PATH'] ?? '');
			$strserietitle=(string)($rstempserie['SERIE_TITLE'] ?? '');
			$strserietagline=(string)($rstempserie['TAGLINE'] ?? '');
			$intserieadult=(int)($rstempserie['ADULT'] ?? 0);
			$strserieoriginaltitle=(string)($rstempserie['ORIGINAL_TITLE'] ?? '');
			$strserietimcreditscompleted=f_apitimestamp($rstempserie['TIM_CREDITS_COMPLETED'] ?? '');
			$strseriewatchproviderscompleted=trim(f_apitimestamp($rstempserie['TIM_WATCH_PROVIDERS_COMPLETED'] ?? ''));
			$strseriebackdroppath=(string)($rstempserie['BACKDROP_PATH'] ?? '');
			$dblseriepopularity=(float)($rstempserie['POPULARITY'] ?? 0);
			$strserieidwikidata=trim((string)($rstempserie["ID_WIKIDATA"] ?? ''));
			$lngnumberofepisodes=(int)($rstempserie['NUMBER_OF_EPISODES'] ?? 0);
			$lngnumberofseasons=(int)($rstempserie['NUMBER_OF_SEASONS'] ?? 0);
			$strserietype=(string)($rstempserie['SERIE_TYPE'] ?? '');
			$strseriealiases=trim((string)($rstempserie['ALIASES'] ?? ''));
			if ($strserieidimdb!="") {
				$strserieimdburl="https://www.imdb.com/title/".$strserieidimdb."/";
			}
			$strserietmdburl="https://www.themoviedb.org/tv/".$lngserieid;
			if ($strserieidwikidata!="") {
				$strseriewikidataurl="https://www.wikidata.org/wiki/".$strserieidwikidata;
			}
		}

		if ($intseriefound) {
			//The statements of the Wikidata item give the class of the series and the Wikidata
			//block: one more call, in the language of the page.
			$arrseriewikidata=($strserieidwikidata!="" ? f_apiget("/wikidata/".$strserieidwikidata,array("ui_language"=>$struilang)) : null);
			$strseriewikidatainstanceof=f_apiwikidatatypelabel($arrseriewikidata);
			//Display serie data
			$strserietitleyear=$strserietitle." (".$strseriefirstairyear."-".$strserielastairyear.")";
			//Social preview: the poster is the visual shown when the page URL is shared
			$arrsocialserie=array();
			$arrsocialserie['description']=$strserieoverview;
			if ($strserieposterpath!="") {
				$arrsocialserie['image']=f_socialimageurl($strtmdbimagespathbaseurl.$strserieposterpath);
				//TMDb posters are 2:3, so the w342 rendition is 342x513
				$arrsocialserie['imagewidth']=342;
				$arrsocialserie['imageheight']=513;
				$arrsocialserie['imagealt']=$strserietitleyear;
			}
			f_headerdisplay($strserietitleyear,"",$arrsocialserie);
			echo "<h1>";
			echo $strserietitleyear;
			//Hook entity.h1: badges and links added by the plugins after the title
			echo f_pluginhtml("entity.h1",array("type"=>"serie","id"=>$lngserieid,"title"=>$strserietitle,"originaltitle"=>$strserieoriginaltitle,"year"=>$strseriefirstairyear,"imdbid"=>$strserieidimdb));
			echo "</h1>";
			if ($strserietagline!="") {
				echo "<a name=\"tagline\"></a><h2>".$strserietagline."</h2>";
			}
			//Lead picture: every poster of the series, the localized one first, swiped one at a time (lib/swipe-viewer.inc.php)
			$arrswipepaths=f_swipeviewerpaths($strserieposterpath,$rstempserie['posters'] ?? array());
			if (count($arrswipepaths)>0) {
				echo f_swipeviewerhtml($arrswipepaths,$strtmdbimagespathbaseurl,$strtmdbimagesoriginalpathbaseurl,$strserietitleyear,array("autostart"=>false,"background"=>"white","labels"=>array("previous"=>get_movie_string('lib_image_previous'),"next"=>get_movie_string('lib_image_next'),"start"=>get_movie_string('lib_slideshow_start'),"stop"=>get_movie_string('lib_slideshow_stop'))));
				echo f_swipeviewerjs();
			}
			echo "<p>";
			echo "<a href=\"images.php?serieid=".$lngserieid."\">";
			echo get_movie_string('lib_serie_all_images');
			echo "</a>";
			echo "</p>";
			//Link to the YouTube video gallery for this serie
			echo "<p>";
			echo "<a href=\"videos.php?serieid=".$lngserieid."\">";
			echo get_movie_string('lib_serie_all_videos');
			echo "</a>";
			echo "</p>";

			f_moviesectionreset(array("info","overview","cast","crew"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_serie_section_tmdb'),1);
			if ($strserieoriginaltitle!=$strserietitle) {
				echo "<p><strong>".get_movie_string('lib_serie_original_title').":</strong> ".$strserieoriginaltitle."</p>";
			}
			if ($strseriedatfirstair!="") {
				echo "<p><strong>".get_movie_string('lib_serie_first_air_date').":</strong> ".$strseriedatfirstair."</p>";
			}
			if ($strseriedatlastair!="") {
				echo "<p><strong>".get_movie_string('lib_serie_last_air_date').":</strong> ".$strseriedatlastair."</p>";
			}
			if ($lngnumberofseasons>0) {
				echo "<p><strong>".get_movie_string('lib_serie_number_of_seasons').":</strong> ".$lngnumberofseasons."</p>";
			}
			if ($lngnumberofepisodes>0) {
				echo "<p><strong>".get_movie_string('lib_serie_number_of_episodes').":</strong> ".$lngnumberofepisodes."</p>";
			}
			//The seasons by number, each with its translated title where one exists. A season's
			//IMDb rating is the mean of its rated episodes, rolled up by the preprocess: IMDb rates
			//no season. The rating stays outside the link: it belongs to the season, not to the act
			//of opening it.
			$arrserieseasons=(is_array($rstempserie['seasons'] ?? null) ? $rstempserie['seasons'] : array());
			usort($arrserieseasons,function($arra,$arrb) {
				$intcmp=(int)($arra['SEASON_NUMBER'] ?? 0)-(int)($arrb['SEASON_NUMBER'] ?? 0);
				return $intcmp!=0 ? $intcmp : (int)($arra['ID_SEASON'] ?? 0)-(int)($arrb['ID_SEASON'] ?? 0);
			});
			$strserieseasons="";
			foreach ($arrserieseasons as $rstempseason) {
				$lngseasonnumber=(int)($rstempseason['SEASON_NUMBER'] ?? 0);
				$strseasontitle=(string)($rstempseason['SEASON_TITLE'] ?? '');
				$strseasondatair=(string)($rstempseason['DAT_AIR'] ?? '');
				$lngseasonepisodecount=(int)($rstempseason['EPISODE_COUNT'] ?? 0);
				$strseasonlabel=get_movie_string('lib_season_season')." ".$lngseasonnumber;
				if ($strseasontitle!="") {
					$strseasonlabel.=" - ".$strseasontitle;
				}
				if ($strseasondatair!="" || $lngseasonepisodecount>0) {
					$strseasonlabel.=" (";
					if ($strseasondatair!="") {
						$strseasonlabel.=$strseasondatair;
					}
					if ($lngseasonepisodecount>0) {
						if ($strseasondatair!="") {
							$strseasonlabel.=", ";
						}
						$strseasonlabel.=$lngseasonepisodecount." ".strtolower(get_movie_string('lib_season_total_episode_count'));
					}
					$strseasonlabel.=')';
				}
				if ($strserieseasons!="") {
					$strserieseasons.="<br />";
				}
				$strserieseasons.="<a href=\"season.php?serieid=".$lngserieid."&season=".$lngseasonnumber."\">".$strseasonlabel."</a>";
				$strseasonimdbrating=f_imdbratingdisplay($rstempseason['IMDB_RATING'] ?? 0,0,$rstempseason['IMDB_RATED_EPISODES'] ?? 0);
				if ($strseasonimdbrating!="") {
					$strserieseasons.=" <strong>".get_movie_string('lib_serie_imdb_rating').":</strong> ".$strseasonimdbrating;
				}
			}
			if ($strserieseasons!="") {
				echo "<p><strong>".get_movie_string('lib_serie_seasons').":</strong><br />".$strserieseasons."</p>";
			}
			echo "<p><strong>".get_movie_string('lib_serie_type').":</strong> ";
			echo $strserietype;
			echo "</p>";

			echo "<p><strong>".get_movie_string('lib_serie_popularity').":</strong> ".$dblseriepopularity."</p>";
			if ($strserieidimdb!="") {
				//The vote count rides inside the value, "8.5 (1543210 votes)", the same way the
				//episode and season pages carry what their figure rests on.
				$strserieimdbrating=f_imdbratingdisplay((float)($rstempserie['IMDB_RATING'] ?? 0),(int)($rstempserie['IMDB_VOTES'] ?? 0));
				if ($strserieimdbrating!="") {
					echo "<p><strong>".get_movie_string('lib_serie_imdb_rating').":</strong> ".$strserieimdbrating."</p>";
				}
				echo f_apiomdbhtml($rstempserie);
				echo f_workfinancehtml($rstempserie['finance'] ?? array());
			}
			$arrseriegenres=array();
			foreach ((is_array($rstempserie['genres'] ?? null) ? $rstempserie['genres'] : array()) as $arrgenre) {
				if (trim((string)($arrgenre['GENRE_NAME'] ?? ''))!="") {
					$arrseriegenres[]=trim((string)$arrgenre['GENRE_NAME']);
				}
			}
			echo f_workpropertylabelline(get_movie_string('lib_serie_genres'),implode(", ",$arrseriegenres));

			echo "<p><strong>".get_movie_string('lib_serie_is_adult').":</strong> ".get_movie_string($intserieadult ? 'lib_yes' : 'lib_no');
			echo "</p>";

			$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));

			$strserieoriginallanguage=(string)($rstempserie['ORIGINAL_LANGUAGE'] ?? '');
			$strserieoriginallanguagename=trim((string)($rstempserie['ORIGINAL_LANGUAGE_NAME'] ?? ''));
			echo "<p><strong>".get_movie_string('lib_serie_original_language').":</strong> ";
			echo ($strserieoriginallanguagename!="" ? $strserieoriginallanguagename : $strserieoriginallanguage);
			echo "</p>";

			// Display spoken languages
			$arrserielanguages=array();
			foreach ((is_array($rstempserie['spoken_language_names'] ?? null) ? $rstempserie['spoken_language_names'] : array()) as $arrlanguage) {
				$strlanguagename=trim((string)($arrlanguage['LANGUAGE_NAME'] ?? ''));
				$arrserielanguages[]=($strlanguagename!="" ? $strlanguagename : (string)($arrlanguage['LANG'] ?? ''));
			}
			echo f_workpropertylabelline(get_movie_string('lib_serie_spoken_languages'),implode(", ",$arrserielanguages));

			$strseriekeywords=f_apinamedlinks($rstempserie['keywords'] ?? array(),"KEYWORD_NAME","ID_KEYWORD","keyword.php?keywordid=");
			echo f_workpropertylabelline(get_movie_string('lib_serie_keywords'),$strseriekeywords);

			//Collections, lists, movements, topics, awards, nominations, places and source works,
			//one line each; $arrt2slocations says which place lines were drawn
			echo f_apiworktaglines($rstempserie,"serie",$arrt2slocations);

			$strseriecompanies=f_apinamedlinks($rstempserie['companies'] ?? array(),"COMPANY_NAME","ID_COMPANY","company.php?companyid=");
			echo f_workpropertylabelline(get_movie_string('lib_serie_companies'),$strseriecompanies);

			// Display countries
			$arrseriecountries=array();
			foreach ((is_array($rstempserie['production_country_names'] ?? null) ? $rstempserie['production_country_names'] : array()) as $arrcountry) {
				$strseriecountrycode=(string)($arrcountry['COUNTRY_CODE'] ?? '');
				$strseriecountry=trim((string)($arrcountry['COUNTRY_NAME'] ?? ''));
				$arrseriecountries[]="<a href=\"country.php?country=".$strseriecountrycode."\">".($strseriecountry!="" ? $strseriecountry : $strseriecountrycode)."</a>";
			}
			echo f_workpropertylabelline(get_movie_string('lib_serie_countries'),implode(", ",$arrseriecountries));

			echo "<p>";
			echo "<strong>".get_movie_string('lib_person_record_updated').":</strong> ".$strserietimcreditscompleted;
			echo "</p>";
			echo f_moviesectionopen("watch","▶️",get_movie_string('lib_watch_providers_section'));
			echo f_watchcountryselectorhtml(
				$strwatchcountry,
				$arrwatchcountryoptions,
				array("serieid"=>$lngserieid),
				"serie-watch-country",
				get_movie_string('lib_watch_country'),
				get_movie_string('lib_watch_country_choose'),
				get_movie_string('lib_watch_country_apply')
			);
			if (!f_workpropertyhaspagedetails($rstempserie)) {
				echo "<p>".get_movie_string('lib_page_details_unavailable')."</p>";
			} elseif (f_workpropertysnapshotstate($strseriewatchproviderscompleted, 0)==="unknown") {
				echo "<p>".get_movie_string('lib_watch_providers_unknown')."</p>";
			} elseif ($strwatchcountry=="") {
				echo "<p>".get_movie_string('lib_watch_providers_select_country')."</p>";
			} else {
				$arrseriewatchproviders=(is_array($rstempserie['watch_providers'] ?? null) ? $rstempserie['watch_providers'] : array());
				$strseriewatchproviderlink="";
				foreach ($arrseriewatchproviders as $rstempseriewatchprovider) {
					if ($strseriewatchproviderlink=="" && trim((string)($rstempseriewatchprovider['TMDB_LINK'] ?? ''))!="") {
						$strseriewatchproviderlink=trim((string)$rstempseriewatchprovider['TMDB_LINK']);
					}
				}
				echo "<p><small>".get_movie_string('lib_watch_providers_collected').": ".
					f_workpropertyescape($strseriewatchproviderscompleted)."</small></p>";
				if (f_workpropertysnapshotstate($strseriewatchproviderscompleted, count($arrseriewatchproviders))==="empty") {
					echo "<p>".get_movie_string('lib_watch_providers_empty')."</p>";
				} else {
					$arrwatchmodelabels=array(
						"flatrate"=>get_movie_string('lib_watch_mode_flatrate'),
						"free"=>get_movie_string('lib_watch_mode_free'),
						"ads"=>get_movie_string('lib_watch_mode_ads'),
						"rent"=>get_movie_string('lib_watch_mode_rent'),
						"buy"=>get_movie_string('lib_watch_mode_buy')
					);
					echo f_workpropertywatchprovidershtml(
						$arrseriewatchproviders,
						$arrwatchmodelabels,
						$strtmdbimagespathbaseurl,
						get_movie_string('lib_watch_provider'),
						$strwatchcountry
					);
					if ($strseriewatchproviderlink!="") {
						echo "<p><a href=\"".f_htmlattr($strseriewatchproviderlink).
							"\" target=\"_blank\" rel=\"noreferrer\">".
							get_movie_string('lib_watch_providers_tmdb_link')."</a></p>";
					}
				}
				echo "<p><small>".get_movie_string('lib_watch_providers_attribution')."</small></p>";
			}

			echo f_moviesectionopen("ids","🔗",($struilang!="en"?"Identifiants externes":"External IDs"));
			echo "<p><strong>".get_movie_string('lib_serie_id_tmdb').":</strong> ";
			echo "<a href=\"".$strserietmdburl."\" target=\"_blank\" rel=\"noreferrer\">".$lngserieid."</a>";
			echo " <a href=\"".$strserietmdburl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/tmdb-icon.webp\" width=\"103\" height=\"16\" alt=\"TMDb\" title=\"TMDb\"></a>";
			echo "</p>";

			echo "<p><strong>".get_movie_string('lib_serie_id_imdb').":</strong> ";
			if ($strserieidimdb!="") {
				echo "<a href=\"".$strserieimdburl."\" target=\"_blank\" rel=\"noreferrer\">".$strserieidimdb."</a>";
				echo " <a href=\"".$strserieimdburl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"images/IMDb-icon.png\" width=\"31\" height=\"16\" alt=\"IMDb\" title=\"IMDb\"></a>";
			}
			echo "</p>";
			echo "<p><strong>".get_movie_string('lib_serie_id_wikidata').":</strong> ";
			if ($strserieidwikidata!="") {
				echo "<a href=\"".$strseriewikidataurl."\" target=\"_blank\" rel=\"noreferrer\">".$strserieidwikidata."</a>";
				echo " <a href=\"".$strseriewikidataurl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a>";
			}
			echo "</p>";
			echo f_apiwikipediaidline($rstempserie['wikipedia_page'] ?? null,$struilang);
			echo f_socialidshtml($arrseriesocialids ?? array(),f_socialidslabels());
			//Hook entity.ids: identifier lines added by the plugins
			echo f_pluginhtml("entity.ids",array("type"=>"serie","id"=>$lngserieid,"imdbid"=>$strserieidimdb,"wikidataid"=>$strserieidwikidata));
			//Hook entity.afterids: lines added by the plugins under the identifiers
			echo f_pluginhtml("entity.afterids",array("type"=>"serie","id"=>$lngserieid,"imdbid"=>$strserieidimdb));

			echo f_moviesectionopen("overview","📝",get_movie_string('lib_serie_overview'),1);
			echo "<p>".str_replace("\r","<br />",str_replace("\n","<br />",$strserieoverview))."</p>";

			echo f_apiwikidatamediasection($arrseriewikidata);

			echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_serie_section_wikidata'));
			echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_serie_wikidata_type')),$strseriewikidatainstanceof);
			if ($strseriealiases!="") {
				echo "<p><strong>".get_movie_string('lib_serie_wikidata_aliases').":</strong> ".$strseriealiases."</p>";
			}
			//The "Filmed in" and "Set in" lines above already show P915 and P840
			echo f_apiwikidatablock($arrseriewikidata,$struilang,", ",f_t2slocationwikidataexcluded($arrt2slocations));

			echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_serie_section_wikipedia'));
			if ($strserieidwikidata!="") {
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strserieidwikidata,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			//Hook entity.sections: sections added by the plugins after the core sections
			echo f_pluginhtml("entity.sections",array("type"=>"serie","id"=>$lngserieid,"title"=>$strserietitle,"originaltitle"=>$strserieoriginaltitle,"year"=>$strseriefirstairyear,"imdbid"=>$strserieidimdb));

			//Every credit, one row per person, the credits of a person joined on its row
			echo f_moviesectionopen("cast","🎭",get_movie_string('lib_serie_cast'));
			echo f_apicreditstable(f_apirecordcredits($rstempserie),"cast",(bool)$intprivate,"serie");
			echo f_moviesectionopen("crew","🛠️",get_movie_string('lib_serie_crew'));
			echo f_apicreditstable(f_apirecordcredits($rstempserie),"crew",(bool)$intprivate,"serie");
			echo f_moviesectionclose();

			//Previous / next member in the collection (a movie or a series), folded
			ob_start();
			f_apicollectionprevnext($rstempserie['collections_context'] ?? array());
			echo f_moviesectionwrap("collection","🧩",ob_get_clean(),($struilang!="en"?"Dans la collection":"In the collection"));
			//Similar and recommended series, as TMDb ranks them
			ob_start();
			f_apineighbourcards($rstempserie['similar'] ?? array(),"serie","lib_serie_tmdb_similar");
			echo f_moviesectionwrap("tmdb-similar","🎯",ob_get_clean());
			ob_start();
			f_apineighbourcards($rstempserie['recommendations'] ?? array(),"serie","lib_serie_tmdb_recommendations");
			echo f_moviesectionwrap("tmdb-reco","👍",ob_get_clean());
			//When this series is itself a source work, the works adapted from it, films then
			//series. Kept before the page.beforefooter hook, which runs once every card is rendered.
			ob_start();
			f_apiadaptedsection("serie",$lngserieid,$rstempserie['adapted_movies'] ?? array(),$rstempserie['adapted_series'] ?? array());
			echo f_moviesectionwrap("adapted","📚",ob_get_clean(),($struilang!="en"?"Œuvres adaptées de cette série":"Works adapted from this series"));
			//The songs the series uses, matched to a song item or only named by its Wikipedia page
			echo f_moviesectionwrap("songs","🎵",f_apisongssection($rstempserie,"songs","work"));
			//Hook page.beforefooter: blocks of the plugins at the end of the page. Must stay after the
			//sections above: a plugin may sum up here what its listeners met on every card of the page.
			echo f_pluginhtml("page.beforefooter",array("page"=>"serie"));
			//Backdrops: every backdrop of the series, the record's own first, swiped one at a time (lib/swipe-viewer.inc.php)
			$arrswipebackdrops=f_swipeviewerpaths($strseriebackdroppath,$rstempserie['backdrops'] ?? array());
			if (count($arrswipebackdrops)>0) {
				echo f_swipeviewerhtml($arrswipebackdrops,$strtmdbbackdropimagespathbaseurl,$strtmdbimagesoriginalpathbaseurl,$strserietitleyear,array("kind"=>"backdrop","autostart"=>true,"background"=>"white","labels"=>array("previous"=>get_movie_string('lib_image_previous'),"next"=>get_movie_string('lib_image_next'),"start"=>get_movie_string('lib_slideshow_start'),"stop"=>get_movie_string('lib_slideshow_stop'))));
				echo f_swipeviewerjs();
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
			//Serie record NOT found
			$strmessage=get_movie_string('lib_serie_not_found_db');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	}  else {
		//serieid URL parameter not set
		$strmessage=get_movie_string('lib_serie_id_not_set');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}

?>
