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
	$lngmovieid=f_apirequestlong("movieid");
	$strimdbid=substr(trim(f_apirequeststring("imdbid",15)),0,15);
	$inthttpcode=404;
	$intmoviefound=false;

	if ($lngmovieid==0 && $strimdbid!="") {
		//A page addressed by its IMDb id: the API names the movie that carries it
		$arrlookup=f_apiget("/lookup/imdb/".rawurlencode($strimdbid),array(),$inthttpcode,$strapierror);
		if (is_array($arrlookup) && ($arrlookup['ENTITY_TYPE'] ?? '')=="movie") {
			$lngmovieid=(int)($arrlookup['ID'] ?? 0);
		}
		if ($lngmovieid==0) {
			//Movie record NOT found
			$strmessage=get_movie_string(($inthttpcode==404 || is_array($arrlookup)) ? 'lib_movie_not_found_db' : 'lib_api_not_available');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
			exit;
		}
	}
	if ($lngmovieid>0) {
		//The record, its lists and the blocks of the page (every credit, keywords, country and
		//language names, watch providers of the watch country, release dates, budgets and box
		//office, critical reception) come in one call, in the language of the page: titles,
		//overviews, taglines, posters and names are the localized ones, the English ones where
		//no translation exists. The neighbour titles carry what a full card shows.
		$strapipath="/movies/".$lngmovieid;
		$arrapiquery=array("ui_language"=>$struilang,"page_details"=>1,"row_detail"=>"card","rows_per_page"=>1000);
		if ($strwatchcountry!="") {
			$arrapiquery["watch_country"]=$strwatchcountry;
		}
		$rstempmovie=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstempmovie)) {
			$intmoviefound=true;
			$arrmoviesocialids=f_socialidsfromrow($rstempmovie);
			$strmovieidimdb=trim((string)($rstempmovie["ID_IMDB"] ?? ''));
			$strmovieoverview=(string)($rstempmovie['OVERVIEW'] ?? '');
			$strmoviedatrelease=(string)($rstempmovie['DAT_RELEASE'] ?? '');
			$strmoviereleaseyear=substr($strmoviedatrelease,0,4);
			$strmovieposterpath=(string)($rstempmovie['POSTER_PATH'] ?? '');
			$strmovietitle=(string)($rstempmovie['MOVIE_TITLE'] ?? '');
			$strmovietagline=(string)($rstempmovie['TAGLINE'] ?? '');
			$intmovieadult=(int)($rstempmovie['ADULT'] ?? 0);
			$strmovieoriginaltitle=(string)($rstempmovie['ORIGINAL_TITLE'] ?? '');
			$strmovietimcreditscompleted=f_apitimestamp($rstempmovie['TIM_CREDITS_COMPLETED'] ?? '');
			$strmoviereleasedatescompleted=trim(f_apitimestamp($rstempmovie['TIM_RELEASE_DATES_COMPLETED'] ?? ''));
			$strmoviewatchproviderscompleted=trim(f_apitimestamp($rstempmovie['TIM_WATCH_PROVIDERS_COMPLETED'] ?? ''));
			$strmoviebackdroppath=(string)($rstempmovie['BACKDROP_PATH'] ?? '');
			$dblmoviepopularity=(float)($rstempmovie['POPULARITY'] ?? 0);
			$dblmoviebudget=(float)($rstempmovie['BUDGET'] ?? 0);
			$dblmovierevenue=(float)($rstempmovie['REVENUE'] ?? 0);
			$lngmovieruntime=(int)($rstempmovie['RUNTIME'] ?? 0);
			$strmovieidwikidata=trim((string)($rstempmovie["ID_WIKIDATA"] ?? ''));
			$strmovieformatline=(string)($rstempmovie["WIKIPEDIA_FORMAT_LINE"] ?? '');
			$strdatmovieformatline=f_apitimestamp($rstempmovie["DAT_WIKIPEDIA_FORMAT_LINE"] ?? '');
			$intmovieismovie=(int)($rstempmovie['IS_MOVIE'] ?? 0);
			$intmovieisshortfilm=(int)($rstempmovie['IS_SHORT_FILM'] ?? 0);
			// Technical specifications
			$intmovieiscolor=(int)($rstempmovie['IS_COLOR'] ?? 0);
			$intmovieisblackandwhite=(int)($rstempmovie['IS_BLACK_AND_WHITE'] ?? 0);
			$intmovieissilent=isset($rstempmovie['IS_SILENT']) ? (int)$rstempmovie['IS_SILENT'] : -1;
			//These columns hold lists stored between pipes ("|dolby|"): shown as "dolby"
			$strmoviecolortechnology=f_workpropertypipelist($rstempmovie['COLOR_TECHNOLOGY'] ?? '');
			$strmoviefilmtechnology=f_workpropertypipelist($rstempmovie['FILM_TECHNOLOGY'] ?? '');
			$strmoviefilmformat=f_workpropertypipelist($rstempmovie['FILM_FORMAT'] ?? '');
			$strmoviesoundsystem=f_workpropertypipelist($rstempmovie['SOUND_SYSTEM'] ?? '');
			$strmoviesoundtechnology=f_workpropertypipelist($rstempmovie['SOUND_TECHNOLOGY'] ?? '');
			$lngmovieidcriterion=(int)($rstempmovie['ID_CRITERION'] ?? 0);
			$lngmovieidcriterionspine=(int)($rstempmovie['ID_CRITERION_SPINE'] ?? 0);
			$strmoviealiases=trim((string)($rstempmovie['ALIASES'] ?? ''));
			$strcriterioncollectionurl=($lngmovieidcriterion>0 ? "https://www.criterion.com/films/".$lngmovieidcriterion : "");
			if ($strmovieidimdb!="") {
				$strmovieimdburl="https://www.imdb.com/title/".$strmovieidimdb."/";
			}
			$strmovietmdburl="https://www.themoviedb.org/movie/".$lngmovieid;
			if ($strmovieidwikidata!="") {
				$strmoviewikidataurl="https://www.wikidata.org/wiki/".$strmovieidwikidata;
			}
		}

		if ($intmoviefound) {
			//The statements of the Wikidata item give the class of the movie and the Wikidata
			//block: one more call, in the language of the page.
			$arrmoviewikidata=($strmovieidwikidata!="" ? f_apiget("/wikidata/".$strmovieidwikidata,array("ui_language"=>$struilang)) : null);
			$strmoviewikidatainstanceof=f_apiwikidatatypelabel($arrmoviewikidata);
			//Display movie data
			$strmovietitleyear=$strmovietitle." (".$strmoviereleaseyear.")";
			//Social preview: the poster is the visual shown when the page URL is shared (WhatsApp, Facebook, X, Slack...)
			$arrsocialmovie=array("type" => "video.movie");
			$arrsocialmovie['description']=($strmovieoverview!="" ? $strmovieoverview : $strmovietagline);
			if ($strmovieposterpath!="") {
				$arrsocialmovie['image']=f_socialimageurl($strtmdbimagespathbaseurl.$strmovieposterpath);
				//TMDb posters are 2:3, so the w342 rendition is 342x513
				$arrsocialmovie['imagewidth']=342;
				$arrsocialmovie['imageheight']=513;
				$arrsocialmovie['imagealt']=$strmovietitleyear;
			}
			f_headerdisplay($strmovietitleyear,"",$arrsocialmovie);
			echo "<h1>";
			echo $strmovietitleyear;
			//Hook entity.h1: badges and links added by the plugins after the title
			echo f_pluginhtml("entity.h1",array("type"=>"movie","id"=>$lngmovieid,"title"=>$strmovietitle,"originaltitle"=>$strmovieoriginaltitle,"year"=>$strmoviereleaseyear,"imdbid"=>$strmovieidimdb));
			echo "</h1>";
			if ($strmovietagline!="") {
				echo "<a name=\"tagline\"></a><h2>".$strmovietagline."</h2>";
			}
			//Lead picture: every poster of the movie, the localized one first, swiped one at a time (lib/swipe-viewer.inc.php)
			$arrswipepaths=f_swipeviewerpaths($strmovieposterpath,$rstempmovie['posters'] ?? array());
			if (count($arrswipepaths)>0) {
				echo f_swipeviewerhtml($arrswipepaths,$strtmdbimagespathbaseurl,$strtmdbimagesoriginalpathbaseurl,$strmovietitleyear,array("autostart"=>false,"background"=>"white","labels"=>array("previous"=>get_movie_string('lib_image_previous'),"next"=>get_movie_string('lib_image_next'),"start"=>get_movie_string('lib_slideshow_start'),"stop"=>get_movie_string('lib_slideshow_stop'))));
				echo f_swipeviewerjs();
			}
			echo "<p>";
			echo "<a href=\"images.php?movieid=".$lngmovieid."\">";
			echo get_movie_string('lib_movie_all_images');
			echo "</a>";
			echo "</p>";
			//Link to the YouTube video gallery for this movie
			echo "<p>";
			echo "<a href=\"videos.php?movieid=".$lngmovieid."\">";
			echo get_movie_string('lib_movie_all_videos');
			echo "</a>";
			echo "</p>";
			//Backdrops with their AI caption, in the estimated order of the film
			$strcaptionsurl=f_privatepageurl("movie-captions",array("movieid"=>$lngmovieid));
			if ($strcaptionsurl!="") {
				echo "<p>".f_linkhtml($strcaptionsurl,get_movie_string('lib_movie_captioned_screenshots'))."</p>";
			}

			f_moviesectionreset(array("info","overview","cast","crew"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strmovieoriginaltitle!=$strmovietitle) {
				echo "<p><strong>".get_movie_string('lib_movie_original_title').":</strong> ".$strmovieoriginaltitle."</p>";
			}

			// Display if this is a short film or a feature film
			echo "<p><strong>".get_movie_string('lib_movie_film_type').":</strong> ";
			if ($intmovieisshortfilm == 1) {
				echo get_movie_string('lib_movie_is_short_film');
			} else {
				echo get_movie_string('lib_movie_is_feature_film');
			}
			echo "</p>";
			if ($strmoviedatrelease!="") {
				echo "<p><strong>".get_movie_string('lib_movie_release_date').":</strong> ".$strmoviedatrelease."</p>";
			}
			echo "<p><strong>".get_movie_string('lib_movie_type').":</strong> ";
			if ($intmovieismovie == 1) {
				echo get_movie_string('lib_movie_is_movie');
			} else {
				echo get_movie_string('lib_movie_is_documentary');
			}
			echo "</p>";
			if ($lngmovieruntime>0) {
				echo "<p><strong>".get_movie_string('lib_movie_runtime').":</strong> ".$lngmovieruntime."&nbsp;".get_movie_string('lib_movie_minutes')."</p>";
			}

			// Display technical specifications
			// Color information
			if ($intmovieiscolor == 1 || $intmovieisblackandwhite == 1) {
				echo "<p><strong>";
				if ($intmovieiscolor == 1 && $intmovieisblackandwhite == 1) {
					echo get_movie_string('lib_movie_is_color')." & ".get_movie_string('lib_movie_is_black_and_white');
				} elseif ($intmovieiscolor == 1) {
					echo get_movie_string('lib_movie_is_color');
				} else {
					echo get_movie_string('lib_movie_is_black_and_white');
				}
				echo "</strong></p>";
			}
			if ($strmoviecolortechnology != "") {
				echo "<p><strong>".get_movie_string('lib_movie_color_technology').":</strong> ".$strmoviecolortechnology."</p>";
			}
			if ($strmoviefilmtechnology != "") {
				echo "<p><strong>".get_movie_string('lib_movie_film_technology').":</strong> ".$strmoviefilmtechnology."</p>";
			}
			if ($strmoviefilmformat != "") {
				echo "<p><strong>".get_movie_string('lib_movie_film_format').":</strong> ".$strmoviefilmformat."</p>";
			}
			if ($strmoviesoundsystem != "") {
				echo "<p><strong>".get_movie_string('lib_movie_sound_system').":</strong> ".$strmoviesoundsystem."</p>";
			}
			if ($strmoviesoundtechnology != "") {
				echo "<p><strong>".get_movie_string('lib_movie_sound_technology').":</strong> ".$strmoviesoundtechnology."</p>";
			}
			// Silent film status
			if ($intmovieissilent == 1) {
				echo "<p><strong>".get_movie_string('lib_movie_is_silent').":</strong> ".get_movie_string('lib_yes')."</p>";
			} elseif ($intmovieissilent == 0) {
				echo "<p><strong>".get_movie_string('lib_movie_is_silent').":</strong> ".get_movie_string('lib_no')."</p>";
			}

			//Technical terms, named in the language of the page
			$strt2stechnicals=f_apinamedlinks($rstempmovie['technicals'] ?? array(),"DESCRIPTION","ID_TECHNICAL","technical.php?technicalid=");
			if ($strt2stechnicals!="") {
				echo "<p><strong>".get_movie_string('lib_movie_technical').":</strong> ".$strt2stechnicals."</p>";
			}

			//The format line is copied from the infobox of the French Wikipedia article, in
			//French: its label says so, and the date it was read rides beside it
			if (trim($strmovieformatline)!="") {
				echo "<p><strong>".get_movie_string('lib_movie_format_wikipedia').":</strong> ".$strmovieformatline;
				if (trim($strdatmovieformatline)!="") {
					echo " <small>(".$strdatmovieformatline.")</small>";
				}
				echo "</p>";
			}

			echo "<p><strong>".get_movie_string('lib_movie_popularity').":</strong> ".$dblmoviepopularity."</p>";
			if ($strmovieidimdb!="") {
				//The vote count rides inside the value, "8.5 (1543210 votes)", the same way the
				//serie, season and episode pages carry what their figure rests on.
				$strmovieimdbrating=f_imdbratingdisplay((float)($rstempmovie['IMDB_RATING'] ?? 0),(int)($rstempmovie['IMDB_VOTES'] ?? 0));
				if ($strmovieimdbrating!="") {
					echo "<p><strong>".get_movie_string('lib_movie_imdb_rating').":</strong> ".$strmovieimdbrating."</p>";
				}
				echo f_apiomdbhtml($rstempmovie);
			}
			if ($dblmoviebudget>0) {
				echo "<p><strong>".get_movie_string('lib_movie_budget').":</strong> ".f_moneyformat($dblmoviebudget)."</p>";
			}
			if ($dblmovierevenue>0) {
				echo "<p><strong>".get_movie_string('lib_movie_revenue').":</strong> ".f_moneyformat($dblmovierevenue)."</p>";
			}
			echo f_workfinancehtml($rstempmovie['finance'] ?? array());
			$arrmoviegenres=array();
			foreach ((is_array($rstempmovie['genres'] ?? null) ? $rstempmovie['genres'] : array()) as $arrgenre) {
				if (trim((string)($arrgenre['GENRE_NAME'] ?? ''))!="") {
					$arrmoviegenres[]=trim((string)$arrgenre['GENRE_NAME']);
				}
			}
			echo f_workpropertylabelline(get_movie_string('lib_movie_genres'),implode(", ",$arrmoviegenres));

			echo "<p><strong>".get_movie_string('lib_movie_is_adult').":</strong> ".get_movie_string($intmovieadult ? 'lib_yes' : 'lib_no');
			echo "</p>";

			$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));

			$strmovieoriginallanguage=(string)($rstempmovie['ORIGINAL_LANGUAGE'] ?? '');
			$strmovieoriginallanguagename=trim((string)($rstempmovie['ORIGINAL_LANGUAGE_NAME'] ?? ''));
			echo "<p><strong>".get_movie_string('lib_movie_original_language').":</strong> ";
			echo ($strmovieoriginallanguagename!="" ? $strmovieoriginallanguagename : $strmovieoriginallanguage);
			echo "</p>";

			// Display spoken languages
			$arrmovielanguages=array();
			foreach ((is_array($rstempmovie['spoken_language_names'] ?? null) ? $rstempmovie['spoken_language_names'] : array()) as $arrlanguage) {
				$strlanguagename=trim((string)($arrlanguage['LANGUAGE_NAME'] ?? ''));
				$arrmovielanguages[]=($strlanguagename!="" ? $strlanguagename : (string)($arrlanguage['LANG'] ?? ''));
			}
			echo f_workpropertylabelline(get_movie_string('lib_movie_spoken_languages'),implode(", ",$arrmovielanguages));

			$strmoviekeywords=f_apinamedlinks($rstempmovie['keywords'] ?? array(),"KEYWORD_NAME","ID_KEYWORD","keyword.php?keywordid=");
			echo f_workpropertylabelline(get_movie_string('lib_movie_keywords'),$strmoviekeywords);

			//Collections, lists, movements, topics, awards, nominations, reception, places and
			//source works, one line each; $arrt2slocations says which place lines were drawn
			$arrmoviereception=(is_array($rstempmovie['reception'] ?? null) ? $rstempmovie['reception'] : array());
			echo f_apiworktaglines($rstempmovie,"movie",$arrt2slocations,f_receptionhtml(is_array($arrmoviereception['labels'] ?? null) ? $arrmoviereception['labels'] : array(), (string)($arrmoviereception['CINEMASCORE'] ?? '')));

			//Hook entity.info: lines added by the plugins in the information block
			echo f_pluginhtml("entity.info",array("type"=>"movie","id"=>$lngmovieid,"title"=>$strmovietitle,"titleyear"=>$strmovietitleyear));

			$strmoviecompanies=f_apinamedlinks($rstempmovie['companies'] ?? array(),"COMPANY_NAME","ID_COMPANY","company.php?companyid=");
			echo f_workpropertylabelline(get_movie_string('lib_movie_companies'),$strmoviecompanies);

			// Display countries
			$arrmoviecountries=array();
			foreach ((is_array($rstempmovie['production_country_names'] ?? null) ? $rstempmovie['production_country_names'] : array()) as $arrcountry) {
				$strmoviecountrycode=(string)($arrcountry['COUNTRY_CODE'] ?? '');
				$strmoviecountry=trim((string)($arrcountry['COUNTRY_NAME'] ?? ''));
				$arrmoviecountries[]="<a href=\"country.php?country=".$strmoviecountrycode."\">".($strmoviecountry!="" ? $strmoviecountry : $strmoviecountrycode)."</a>";
			}
			echo f_workpropertylabelline(get_movie_string('lib_movie_countries'),implode(", ",$arrmoviecountries));

			echo "<p>";
			echo "<strong>".get_movie_string('lib_person_record_updated').":</strong> ".$strmovietimcreditscompleted;
			echo "</p>";

			echo f_moviesectionopen("watch","▶️",get_movie_string('lib_watch_providers_section'));
			echo f_watchcountryselectorhtml(
				$strwatchcountry,
				$arrwatchcountryoptions,
				array("movieid"=>$lngmovieid),
				"movie-watch-country",
				get_movie_string('lib_watch_country'),
				get_movie_string('lib_watch_country_choose'),
				get_movie_string('lib_watch_country_apply')
			);
			if (!f_workpropertyhaspagedetails($rstempmovie)) {
				echo "<p>".get_movie_string('lib_page_details_unavailable')."</p>";
			} elseif (f_workpropertysnapshotstate($strmoviewatchproviderscompleted, 0)==="unknown") {
				echo "<p>".get_movie_string('lib_watch_providers_unknown')."</p>";
			} elseif ($strwatchcountry=="") {
				echo "<p>".get_movie_string('lib_watch_providers_select_country')."</p>";
			} else {
				$arrmoviewatchproviders=(is_array($rstempmovie['watch_providers'] ?? null) ? $rstempmovie['watch_providers'] : array());
				$strmoviewatchproviderlink="";
				foreach ($arrmoviewatchproviders as $rstempmoviewatchprovider) {
					if ($strmoviewatchproviderlink=="" && trim((string)($rstempmoviewatchprovider['TMDB_LINK'] ?? ''))!="") {
						$strmoviewatchproviderlink=trim((string)$rstempmoviewatchprovider['TMDB_LINK']);
					}
				}
				echo "<p><small>".get_movie_string('lib_watch_providers_collected').": ".
					f_workpropertyescape($strmoviewatchproviderscompleted)."</small></p>";
				if (f_workpropertysnapshotstate($strmoviewatchproviderscompleted, count($arrmoviewatchproviders))==="empty") {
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
						$arrmoviewatchproviders,
						$arrwatchmodelabels,
						$strtmdbimagespathbaseurl,
						get_movie_string('lib_watch_provider'),
						$strwatchcountry
					);
					if ($strmoviewatchproviderlink!="") {
						echo "<p><a href=\"".f_htmlattr($strmoviewatchproviderlink).
							"\" target=\"_blank\" rel=\"noreferrer\">".
							get_movie_string('lib_watch_providers_tmdb_link')."</a></p>";
					}
				}
				echo "<p><small>".get_movie_string('lib_watch_providers_attribution')."</small></p>";
			}

			echo f_moviesectionopen("release","📅",get_movie_string('lib_release_dates_section'));
			if (!f_workpropertyhaspagedetails($rstempmovie)) {
				echo "<p>".get_movie_string('lib_page_details_unavailable')."</p>";
			} elseif (f_workpropertysnapshotstate($strmoviereleasedatescompleted, 0)==="unknown") {
				echo "<p>".get_movie_string('lib_release_dates_unknown')."</p>";
			} else {
				$arrmoviereleasedates=(is_array($rstempmovie['release_dates'] ?? null) ? $rstempmovie['release_dates'] : array());
				echo "<p><small>".get_movie_string('lib_release_dates_collected').": ".
					f_workpropertyescape($strmoviereleasedatescompleted)."</small></p>";
				echo "<p><small>".get_movie_string('lib_release_dates_disclaimer')."</small></p>";
				if (f_workpropertysnapshotstate($strmoviereleasedatescompleted, count($arrmoviereleasedates))==="empty") {
					echo "<p>".get_movie_string('lib_release_dates_empty')."</p>";
				} else {
					$arrreleasecountrylabels=array();
					foreach ($arrmoviereleasedates as $arrmoviereleasedate) {
						$strreleasecountry=f_workpropertycountrycode($arrmoviereleasedate['COUNTRY_CODE'] ?? '');
						if ($strreleasecountry!="" && !isset($arrreleasecountrylabels[$strreleasecountry])) {
							$strreleasecountryname=trim((string)($arrmoviereleasedate['COUNTRY_NAME'] ?? ''));
							$arrreleasecountrylabels[$strreleasecountry]=($strreleasecountryname!="" ? $strreleasecountryname : $strreleasecountry);
						}
					}
					$arrreleasetypelabels=array(
						1=>get_movie_string('lib_release_type_1'),
						2=>get_movie_string('lib_release_type_2'),
						3=>get_movie_string('lib_release_type_3'),
						4=>get_movie_string('lib_release_type_4'),
						5=>get_movie_string('lib_release_type_5'),
						6=>get_movie_string('lib_release_type_6')
					);
					$arrreleaselabels=array(
						"preferred"=>get_movie_string('lib_release_dates_preferred'),
						"unknown_type"=>get_movie_string('lib_release_type_unknown'),
						"no_date"=>get_movie_string('lib_release_no_date'),
						"certification"=>get_movie_string('lib_release_certification'),
						"language"=>get_movie_string('lib_release_language'),
						"note"=>get_movie_string('lib_release_note'),
						"descriptors"=>get_movie_string('lib_release_descriptors')
					);
					echo f_workpropertyreleasedateshtml(
						$arrmoviereleasedates,
						$arrreleasecountrylabels,
						$arrreleasetypelabels,
						$strwatchcountry,
						$arrreleaselabels
					);
				}
			}

			echo f_moviesectionopen("ids","🔗",($struilang!="en"?"Identifiants externes":"External IDs"));
			echo "<p><strong>".get_movie_string('lib_movie_id_tmdb').":</strong> ";
			echo "<a href=\"".$strmovietmdburl."\" target=\"_blank\" rel=\"noreferrer\">".$lngmovieid."</a>";
			echo " <a href=\"".$strmovietmdburl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/tmdb-icon.webp\" width=\"103\" height=\"16\" alt=\"TMDb\" title=\"TMDb\"></a>";
			echo "</p>";

			echo "<p><strong>".get_movie_string('lib_movie_id_imdb').":</strong> ";
			if ($strmovieidimdb!="") {
				echo "<a href=\"".$strmovieimdburl."\" target=\"_blank\" rel=\"noreferrer\">".$strmovieidimdb."</a>";
				echo " <a href=\"".$strmovieimdburl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"images/IMDb-icon.png\" width=\"31\" height=\"16\" alt=\"IMDb\" title=\"IMDb\"></a>";
			}
			echo "</p>";
			echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> ";
			if ($strmovieidwikidata!="") {
				echo "<a href=\"".$strmoviewikidataurl."\" target=\"_blank\" rel=\"noreferrer\">".$strmovieidwikidata."</a>";
				echo " <a href=\"".$strmoviewikidataurl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a>";
			}
			echo "</p>";
			echo f_apiwikipediaidline($rstempmovie['wikipedia_page'] ?? null,$struilang);
			echo f_socialidshtml($arrmoviesocialids ?? array(),f_socialidslabels());
			//Hook entity.ids: identifier lines added by the plugins
			echo f_pluginhtml("entity.ids",array("type"=>"movie","id"=>$lngmovieid,"imdbid"=>$strmovieidimdb,"wikidataid"=>$strmovieidwikidata));
			//Filter page.url: a plugin that provides the page answers its URL; no link without one
			$strcriterionpageurl=f_pluginfilter("page.url","",array("page"=>"criterion"));
			echo "<p><strong>".get_movie_string('lib_movie_id_criterion')." ".($strcriterionpageurl!="" ? "<a href=\"".f_htmlattr($strcriterionpageurl)."\" target=\"_blank\">" : "").get_movie_string('lib_movie_criterion_collection').($strcriterionpageurl!="" ? "</a>" : "").":</strong> ";
			if ($lngmovieidcriterion>0) {
				echo "<a href=\"".$strcriterioncollectionurl."\" target=\"_blank\" rel=\"noreferrer\">".$lngmovieidcriterion."</a>";
				echo " <a href=\"".$strcriterioncollectionurl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/The_Criterion_Collection_Logo.svg.png\" width=\"16\" height=\"16\" alt=\"Criterion Collection\" title=\"Criterion Collection\" style=\"background-color: white;\" ></a>";
			} else {
				echo $lngmovieidcriterion;
			}
			if ($lngmovieidcriterionspine>0) {
				echo " ";
				echo "<a href=\"".$strcriterioncollectionurl."\" target=\"_blank\" rel=\"noreferrer\">";
				echo get_movie_string('lib_movie_spine')." ".$lngmovieidcriterionspine."";
				echo "</a>";
			}
			echo "</p>";

			//Hook entity.afterids: lines added by the plugins under the identifiers
			echo f_pluginhtml("entity.afterids",array("type"=>"movie","id"=>$lngmovieid,"imdbid"=>$strmovieidimdb));

			echo f_moviesectionopen("overview","📝",get_movie_string('lib_movie_overview'),1);
			echo "<p>".str_replace("\r","<br />",str_replace("\n","<br />",$strmovieoverview))."</p>";

			echo f_apiwikidatamediasection($arrmoviewikidata);

			echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_movie_section_wikidata'));
			echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_movie_wikidata_type')),$strmoviewikidatainstanceof);
			if ($strmoviealiases!="") {
				echo "<p><strong>".get_movie_string('lib_movie_wikidata_aliases').":</strong> ".$strmoviealiases."</p>";
			}
			//The "Filmed in" and "Set in" lines above already show P915 and P840
			echo f_apiwikidatablock($arrmoviewikidata,$struilang,", ",f_t2slocationwikidataexcluded($arrt2slocations));

			echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_movie_section_wikipedia'));
			if ($strmovieidwikidata!="") {
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strmovieidwikidata,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			//Hook entity.sections: sections added by the plugins after the core sections
			echo f_pluginhtml("entity.sections",array("type"=>"movie","id"=>$lngmovieid,"title"=>$strmovietitle,"originaltitle"=>$strmovieoriginaltitle,"year"=>$strmoviereleaseyear,"imdbid"=>$strmovieidimdb));

			//Every credit, one row per person, the credits of a person joined on its row
			echo f_moviesectionopen("cast","🎭",get_movie_string('lib_movie_cast'));
			echo f_apicreditstable(f_apirecordcredits($rstempmovie),"cast",(bool)$intprivate,"movie");
			echo f_moviesectionopen("crew","🛠️",get_movie_string('lib_movie_crew'));
			echo f_apicreditstable(f_apirecordcredits($rstempmovie),"crew",(bool)$intprivate,"movie");

			echo f_moviesectionclose();

			//Hook entity.aftercredits: a block of the plugins after the credits (the credits read
			//on screen, for one), folded like the sections below
			echo f_moviesectionwrap("open-credits","✍️",f_pluginhtml("entity.aftercredits",array("type"=>"movie","id"=>$lngmovieid)));

			//Previous / next member in the collection (a movie or a series), folded
			ob_start();
			f_apicollectionprevnext($rstempmovie['collections_context'] ?? array());
			echo f_moviesectionwrap("collection","🧩",ob_get_clean(),($struilang!="en"?"Dans la collection":"In the collection"));
			//Similar and recommended movies, as TMDb ranks them
			ob_start();
			f_apineighbourcards($rstempmovie['similar'] ?? array(),"movie","lib_movie_tmdb_similar");
			echo f_moviesectionwrap("tmdb-similar","🎯",ob_get_clean());
			ob_start();
			f_apineighbourcards($rstempmovie['recommendations'] ?? array(),"movie","lib_movie_tmdb_recommendations");
			echo f_moviesectionwrap("tmdb-reco","👍",ob_get_clean());
			//The movies that share the most topics with this one, computed every day from the topics
			//of both films, sequels of the same saga left out (the collection block shows them)
			ob_start();
			f_apineighbourcards($rstempmovie['like'] ?? array(),"movie","lib_movie_t2s_like");
			echo f_moviesectionwrap("t2s-like","🧬",ob_get_clean());
			//When this film is itself a source work, the works adapted from it, films then series.
			//Kept before the page.beforefooter hook, which runs once every card is rendered.
			ob_start();
			f_apiadaptedsection("movie",$lngmovieid,$rstempmovie['adapted_movies'] ?? array(),$rstempmovie['adapted_series'] ?? array());
			echo f_moviesectionwrap("adapted","📚",ob_get_clean(),($struilang!="en"?"Œuvres adaptées de ce film":"Works adapted from this film"));
			//The songs the film uses, matched to a song item or only named by its Wikipedia page
			echo f_moviesectionwrap("songs","🎵",f_apisongssection($rstempmovie,"songs","work"));
			//Hook page.beforefooter: blocks of the plugins at the end of the page. Must stay after the
			//sections above: a plugin may sum up here what its listeners met on every card of the page.
			echo f_pluginhtml("page.beforefooter",array("page"=>"movie"));
			//Backdrops: every backdrop of the movie, the record's own first, swiped one at a time (lib/swipe-viewer.inc.php)
			$arrswipebackdrops=f_swipeviewerpaths($strmoviebackdroppath,$rstempmovie['backdrops'] ?? array());
			if (count($arrswipebackdrops)>0) {
				echo f_swipeviewerhtml($arrswipebackdrops,$strtmdbbackdropimagespathbaseurl,$strtmdbimagesoriginalpathbaseurl,$strmovietitleyear,array("kind"=>"backdrop","autostart"=>true,"background"=>"white","labels"=>array("previous"=>get_movie_string('lib_image_previous'),"next"=>get_movie_string('lib_image_next'),"start"=>get_movie_string('lib_slideshow_start'),"stop"=>get_movie_string('lib_slideshow_stop'))));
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
			//Movie record NOT found
			$strmessage=get_movie_string('lib_movie_not_found_db');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	}  else {
		//movieid URL parameter not set
		$strmessage=get_movie_string('lib_movie_id_not_set');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}

?>
