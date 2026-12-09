<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time', -1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");

if (!function_exists('f_locationpaginationhtml')) {
	function f_locationpaginationhtml($lnglocationid, $strlistkey, $arrpageinfo, $arrlocationpages, $strscope="contained") {
		//Purpose: Previous / next links of one of the six lists of the location sheet.
		//         The lists page independently, so each link carries the current page of the five others,
		//         and the scope when it is not the default.
		//Returns: The HTML of the navigation, or "" when the list has a single page
		$lngtotalpages=max(1, (int)($arrpageinfo["total_pages"] ?? 1));
		if ($lngtotalpages<=1) {
			return "";
		}
		$lngpage=max(1, (int)($arrpageinfo["page"] ?? 1));
		$strhtml="<nav class=\"work-property-pagination\">";
		$strhtml.="<p>".f_htmlspecialchars(sprintf(get_movie_string('lib_provider_pagination_summary'),
			(int)$arrpageinfo["first_row"], (int)$arrpageinfo["last_row"], (int)$arrpageinfo["total_rows"], $lngpage, $lngtotalpages))."</p><p>";
		foreach (array(-1, 1) as $lngstep) {
			$lngtarget=$lngpage+$lngstep;
			if ($lngtarget<1 || $lngtarget>$lngtotalpages) {
				continue;
			}
			$strurl="location.php?locationid=".(int)$lnglocationid.($strscope=="direct" ? "&scope=direct" : "");
			foreach ($arrlocationpages as $strkey => $lngkeypage) {
				$lngkeypage=($strkey===$strlistkey ? $lngtarget : max(1, (int)$lngkeypage));
				if ($lngkeypage>1) {
					$strurl.="&".$strkey."_page=".$lngkeypage;
				}
			}
			$strurl.="#location-".str_replace("_", "-", $strlistkey);
			if ($lngstep>0 && $lngpage>1) {
				$strhtml.=" · ";
			}
			$strhtml.="<a rel=\"".($lngstep<0?"prev":"next")."\" href=\"".f_htmlattr($strurl)."\">".f_htmlspecialchars(get_movie_string($lngstep<0?'lib_provider_pagination_previous':'lib_provider_pagination_next'))."</a>";
		}
		$strhtml.="</p></nav>";
		return $strhtml;
	}
}

if (!function_exists('f_locationviahtml')) {
	function f_locationviahtml($lnglocationid, $lngviaid, $strvianame) {
		//Purpose: The small "via <place>" of a row linked to a place inside the sheet's place
		//Returns: The HTML, or "" when the work is linked to the sheet's place itself
		if ((int)$lngviaid<=0 || (int)$lngviaid==(int)$lnglocationid || trim((string)$strvianame)=="") {
			return "";
		}
		$strlink="<a href=\"location.php?locationid=".(int)$lngviaid."\">".f_htmlspecialchars($strvianame)."</a>";
		return "<small>".sprintf(f_htmlspecialchars(get_movie_string('lib_location_via')), $strlink)."</small>";
	}
}

if (!function_exists('f_locationtypelabel')) {
	function f_locationtypelabel($strvalue) {
		//Purpose: Translates LOCATION_TYPE ('city', 'country', ...) into the UI language
		//Returns: The label, or the raw value when process 72 grows a type the front does not know yet
		$strvalue=trim((string)$strvalue);
		if ($strvalue=="") {
			return "";
		}
		$strkey="lib_location_type_".preg_replace('/[^a-z0-9_]/', '', strtolower($strvalue));
		$strlabel=get_movie_string($strkey);
		if ($strlabel===$strkey) {
			return str_replace("_", " ", $strvalue);
		}
		return $strlabel;
	}
}

{
	$lnglocationid=f_apirequestlong("locationid");
	$inthttpcode=404;
	$intfound=false;

	if ($lnglocationid>0) {
		// T_WC_T2S_LOCATION garde en DELETED = 1 les lieux sortis du perimetre, pour que leur
		// ID_LOCATION ne soit jamais reattribue : un lieu retire ne doit donc pas s'afficher.
		//The record comes in one call, asked in English with the French columns kept (the picture
		//of the article follows the language of the page). Its lists are not read here: each of
		//the six is asked on its own below, by role, at the page of the sheet. The API answers 404
		//for a place that left the perimeter, whose identifier is kept so that it is never given again.
		$strapipath="/locations/".$lnglocationid;
		$arrapiquery=array("ui_language"=>"en","fr_columns"=>"keep","rows_per_page"=>1);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intfound=true;
			$strlocationname=isset($rstemp['LOCATION_NAME']) ? $rstemp['LOCATION_NAME'] : '';
			$strlocationsource=isset($rstemp['LOCATION_SOURCE']) ? $rstemp['LOCATION_SOURCE'] : '';
			$strlocationtype=isset($rstemp['LOCATION_TYPE']) ? $rstemp['LOCATION_TYPE'] : '';
			$strlocationwikidataid=isset($rstemp['ID_WIKIDATA']) ? trim($rstemp['ID_WIKIDATA']) : '';
			$strlocationposterpath=isset($rstemp['POSTER_PATH']) ? $rstemp['POSTER_PATH'] : '';
			// L'image principale de l'article Wikipedia dans la langue de l'interface, puis
			// l'anglaise, puis l'image Wikidata, comme la fiche oeuvre source.
			$strlocationwikipediapath="";
			if ($struilang!="en") {
				$strlocationwikipediapath=trim((string)($rstemp['WIKIPEDIA_MAIN_IMAGE_URL_FR'] ?? ''));
			}
			if ($strlocationwikipediapath=="") {
				$strlocationwikipediapath=trim((string)($rstemp['WIKIPEDIA_MAIN_IMAGE_URL'] ?? ''));
			}
			if ($strlocationwikipediapath=="") {
				$strlocationwikipediapath=trim((string)($rstemp['WIKIPEDIA_IMAGE_PATH'] ?? ''));
			}
			$strlocationoverview=isset($rstemp['OVERVIEW']) ? $rstemp['OVERVIEW'] : '';
		}

		if ($intfound) {
			f_headerdisplay($strlocationname,"",f_socialwikidataentity($strlocationname,$strlocationoverview,$strlocationwikipediapath,$strlocationposterpath));
			echo "<h1>".f_htmlspecialchars($strlocationname)."</h1>";

			if ($strlocationwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strlocationwikipediapath)."\" alt=\"".f_htmlattr($strlocationname)."\" title=\"".f_htmlattr($strlocationname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			}
			if ($strlocationposterpath!="") {
				echo "<p><img src=\"".f_htmlattr(f_getmovieposterpicture($strlocationposterpath))."\" alt=\"".f_htmlattr($strlocationname)."\" title=\"".f_htmlattr($strlocationname)."\" style=\"background-color: white;\" /></p>";
			}

			f_moviesectionreset(array("info","overview","location-filming-movie","location-filming-serie","location-filming-episode","location-narrative-movie","location-narrative-serie","location-narrative-episode","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strlocationwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strlocationwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strlocationwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strlocationwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}

			if ($strlocationsource!="") {
				echo "<p><strong>Source:</strong> ".f_htmlspecialchars($strlocationsource)."</p>";
			}
			if ($strlocationtype!="") {
				echo "<p><strong>".get_movie_string('lib_sourcework_type').":</strong> ".f_htmlspecialchars(f_locationtypelabel($strlocationtype))."</p>";
			}
			if ($strlocationoverview!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
				echo "<p>".nl2br(f_htmlspecialchars($strlocationoverview))."</p>";
			}
			if ($strlocationwikidataid!="") {
				//The class of the record and its statements, then its article: two calls, in the
				//language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strlocationwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
				echo "<p><strong>".f_linkhtml($strpropertyurl,get_movie_string('lib_wikidata_type')).":</strong> ".f_apiwikidatatypelabel($arrwikidata)."</p>";
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strlocationwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			// Un lieu porte deux rattachements distincts, LOCATION_ROLE valant 'filming' (on y a
			// tourne) ou 'narrative' (l action s y deroule). Les melanger ferait passer un decor
			// de tournage pour un lieu de recit : une section par role, films puis series.
			$arrlocationroles=array(
				'filming' => array('movies' => 'lib_location_movies_filming', 'series' => 'lib_location_series_filming', 'episodes' => 'lib_location_episodes_filming'),
				'narrative' => array('movies' => 'lib_location_movies_narrative', 'series' => 'lib_location_series_narrative', 'episodes' => 'lib_location_episodes_narrative'),
			);

			// Six listes paginees a 50 chacune de son cote : Paris compte des milliers
			// de films. Les six numeros de page voyagent ensemble dans chaque lien. Les oeuvres
			// supprimees (DELETED) sont ecartees des listes ET des comptes, comme dans
			// /locations/{id} de l'API.
			$lnglocationrowsperpage=50;
			// Portee : par defaut, les listes comptent aussi les lieux contenus
			// (la France liste les films tournes a Paris), par T_WC_T2S_LOCATION_ANCESTOR ;
			// scope=direct garde le lieu seul. Le lien de bascule ne s'affiche que si le lieu en
			// contient d'autres : sur la Lune, les deux portees sont identiques.
			$strlocationscope=f_apirequestchoice("scope",array("direct"),"contained");
			$intlocationhaschildren=!empty($rstemp['HAS_CONTAINED_PLACES']);
			//The scope link applies to every list: it is printed at the top of the first list section
			$strlocationscopehtml="";
			if ($intlocationhaschildren) {
				if ($strlocationscope=="direct") {
					$strscopeurl="location.php?locationid=".(int)$lnglocationid;
					$strscopelabel=sprintf(get_movie_string('lib_location_scope_contained'), $strlocationname);
				} else {
					$strscopeurl="location.php?locationid=".(int)$lnglocationid."&scope=direct";
					$strscopelabel=sprintf(get_movie_string('lib_location_scope_direct'), $strlocationname);
				}
				$strlocationscopehtml="<p><a href=\"".f_htmlattr($strscopeurl)."\">".f_htmlspecialchars($strscopelabel)."</a></p>";
			}
			$arrlocationpages=array();
			foreach (array_keys($arrlocationroles) as $strlocationrolekey) {
				foreach (array('movie','serie','episode') as $strlocationkind) {
					$strlocationlistkey=$strlocationrolekey."_".$strlocationkind;
					$arrlocationpages[$strlocationlistkey]=max(1, f_apirequestlong($strlocationlistkey."_page"));
				}
			}

			foreach ($arrlocationroles as $strlocationrole => $arrlocationrolelabels) {
				//One call per list: its role, the scope, the order of this sheet (most recent
				//first; episodes by series), and its own page. The call also gives the total.
				$arrlistquery=array("ui_language"=>"en","role"=>$strlocationrole,"scope"=>$strlocationscope,"sort"=>"date");
				$strlistkey=$strlocationrole."_movie";
				$arrmovierows=f_apicollectionpage($strapipath,$arrlistquery,"movies",$arrlocationpages[$strlistkey],$lnglocationrowsperpage,$lngmoviecount);
				$arrmoviepageinfo=f_workpropertypaginationinfo($arrlocationpages[$strlistkey], $lnglocationrowsperpage, $lngmoviecount);
				$arrlocationpages[$strlistkey]=$arrmoviepageinfo["page"];
				//The section ids are the anchors of the pagination links
				echo f_moviesectionopen("location-".$strlocationrole."-movie",($strlocationrole=="filming" ? "🎥" : "🎬"),get_movie_string($arrlocationrolelabels['movies']).": ".$lngmoviecount,1);
				echo $strlocationscopehtml;
				$strlocationscopehtml="";
				echo "<table>";
				foreach ($arrmovierows as $rstempmovie) {
					$strmovietitle=(string)($rstempmovie['MOVIE_TITLE'] ?? '');
					f_movielistdisplay($rstempmovie['ID_MOVIE'] ?? 0,$strmovietitle,$strmovietitle,"",(string)($rstempmovie['DAT_RELEASE'] ?? ''),(string)($rstempmovie['ID_IMDB'] ?? ''),$rstempmovie['IMDB_RATING'] ?? '',f_locationviahtml($lnglocationid, $rstempmovie['VIA_ID_LOCATION'] ?? 0, $rstempmovie['VIA_LOCATION_NAME'] ?? ''),(string)($rstempmovie['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempmovie['IMDB_VOTES'] ?? 0);
				}
				echo "</table>";
				echo f_locationpaginationhtml($lnglocationid, $strlistkey, $arrmoviepageinfo, $arrlocationpages, $strlocationscope);

				$strlistkey=$strlocationrole."_serie";
				$arrserierows=f_apicollectionpage($strapipath,$arrlistquery,"series",$arrlocationpages[$strlistkey],$lnglocationrowsperpage,$lngseriecount);
				$arrseriepageinfo=f_workpropertypaginationinfo($arrlocationpages[$strlistkey], $lnglocationrowsperpage, $lngseriecount);
				$arrlocationpages[$strlistkey]=$arrseriepageinfo["page"];
				echo f_moviesectionopen("location-".$strlocationrole."-serie",($strlocationrole=="filming" ? "📹" : "📺"),get_movie_string($arrlocationrolelabels['series']).": ".$lngseriecount,1);
				echo "<table>";
				foreach ($arrserierows as $rstempserierow) {
					$strserietitle=(string)($rstempserierow['SERIE_TITLE'] ?? '');
					f_serielistdisplay($rstempserierow['ID_SERIE'] ?? 0,$strserietitle,$strserietitle,"",(string)($rstempserierow['DAT_FIRST_AIR'] ?? ''),(string)($rstempserierow['DAT_LAST_AIR'] ?? ''),(string)($rstempserierow['ID_IMDB'] ?? ''),$rstempserierow['IMDB_RATING'] ?? '',f_locationviahtml($lnglocationid, $rstempserierow['VIA_ID_LOCATION'] ?? 0, $rstempserierow['VIA_LOCATION_NAME'] ?? ''),(string)($rstempserierow['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempserierow['IMDB_VOTES'] ?? 0);
				}
				echo "</table>";
				echo f_locationpaginationhtml($lnglocationid, $strlistkey, $arrseriepageinfo, $arrlocationpages, $strlocationscope);

				// Les episodes, T_WC_T2S_EPISODE_LOCATION remplie depuis le 2026-10-18
				//. 440 lieux ne sont cites que par des episodes : sans ce
				// bloc, leur fiche restait vide. Section affichee seulement quand elle a des lignes,
				// parce que 761 lieux sur 12 978 en ont : un titre a zero sur tous les autres ne dirait
				// rien. Chaque ligne porte la serie, la saison et le numero, avec le lien vers l'episode.
				$strlistkey=$strlocationrole."_episode";
				$arrepisoderows=f_apicollectionpage($strapipath,$arrlistquery,"episodes",$arrlocationpages[$strlistkey],$lnglocationrowsperpage,$lngepisodecount);
				if ($lngepisodecount>0) {
					$arrepisodepageinfo=f_workpropertypaginationinfo($arrlocationpages[$strlistkey], $lnglocationrowsperpage, $lngepisodecount);
					$arrlocationpages[$strlistkey]=$arrepisodepageinfo["page"];
					echo f_moviesectionopen("location-".$strlocationrole."-episode",($strlocationrole=="filming" ? "🎞️" : "📼"),get_movie_string($arrlocationrolelabels['episodes']).": ".$lngepisodecount,1);
					{
						echo "<ul>";
						foreach ($arrepisoderows as $rstempepisode) {
							$lngepserieid=(int)($rstempepisode['ID_SERIE'] ?? 0);
							$lngepseasonnumber=(int)($rstempepisode['SEASON_NUMBER'] ?? 0);
							$lngepepisodenumber=(int)($rstempepisode['EPISODE_NUMBER'] ?? 0);
							$strepserietitle=trim((string)($rstempepisode['SERIE_TITLE'] ?? ''));
							$strepepisodetitle=trim((string)($rstempepisode['EPISODE_TITLE'] ?? ''));
							$lngepairyear=(int)($rstempepisode['AIR_YEAR'] ?? 0);
							$strepisodecode=sprintf("S%02dE%02d",$lngepseasonnumber,$lngepepisodenumber);
							echo "<li>";
							if ($strepserietitle!="") {
								echo "<a href=\"serie.php?serieid=".$lngepserieid."\">".f_htmlspecialchars($strepserietitle)."</a> ";
							}
							echo "<a href=\"episode.php?serieid=".$lngepserieid."&season=".$lngepseasonnumber."&episode=".$lngepepisodenumber."\">".$strepisodecode.($strepepisodetitle!="" ? " ".f_htmlspecialchars($strepepisodetitle) : "")."</a>";
							if ($lngepairyear>0) {
								echo " (".$lngepairyear.")";
							}
							$strepvia=f_locationviahtml($lnglocationid, $rstempepisode['VIA_ID_LOCATION'] ?? 0, $rstempepisode['VIA_LOCATION_NAME'] ?? '');
							if ($strepvia!="") {
								echo " ".$strepvia;
							}
							echo "</li>";
						}
						echo "</ul>";
					}
					echo f_locationpaginationhtml($lnglocationid, $strlistkey, $arrepisodepageinfo, $arrlocationpages, $strlocationscope);
				}
			}
			echo f_moviesectionclose();

			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"location"));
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
			f_headerdisplay("Location Not Found");
			echo "<h1>Location not found.</h1>";
		}
	} else {
		f_headerdisplay("Invalid ID");
		echo "<h1>Invalid location ID.</h1>";
	}
}
?>
