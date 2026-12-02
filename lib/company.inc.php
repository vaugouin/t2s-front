<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/movie-sections.inc.php");

{
	$lngcompanyid=f_apirequestlong("companyid");
	$inthttpcode=404;
	$intcompanyfound=false;

	if ($lngcompanyid>0) {
		//The record and its two lists come in one call, in the language of the page: the titles,
		//the overviews and the posters are then the localized ones, with the English ones where
		//no translation exists. Each list holds the 1000 most popular titles of the company, with
		//what a full card shows (original title, overview, genres); the heading counts them all.
		$strapipath="/companies/".$lngcompanyid;
		$arrapiquery=array("ui_language"=>$struilang,"sort"=>"popularity","row_detail"=>"card","rows_per_page"=>1000);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		$strcompanyidwikidata="";
		if (is_array($rstemp)) {
			$intcompanyfound=true;
			$strcompanyname=trim((string)($rstemp['COMPANY_NAME'] ?? ''));
			$strcompanydesc=trim((string)($rstemp['DESCRIPTION'] ?? ''));
			$strcompanylogopath=trim((string)($rstemp['LOGO_PATH'] ?? ''));
			$strcompanyheadquarters=trim((string)($rstemp['HEADQUARTERS'] ?? ''));
			$strcompanyorigcountry=trim((string)($rstemp['ORIGIN_COUNTRY'] ?? ''));
			$strcompanyidwikidata=trim((string)($rstemp['ID_WIKIDATA'] ?? ''));
			$lngcompanyparentid=(int)($rstemp['ID_PARENT'] ?? 0);
			$strcompanyparentname=trim((string)($rstemp['PARENT_NAME'] ?? ''));
			$strcompanyparenturl="company.php?companyid=".$lngcompanyparentid;
			//Date the record was completed from its source; the date of its last refresh on a
			//database that does not hold the completion date yet
			$strcompanytimcreditscompleted=f_apitimestamp($rstemp['TIM_CREDITS_COMPLETED'] ?? ($rstemp['data_freshness']['tmdb_updated_at'] ?? ''));
		}

		if ($intcompanyfound) {
			$lngmoviecount=f_apicollectiontotal($rstemp,"movies");
			$lngseriecount=f_apicollectiontotal($rstemp,"series");
			//Display company data
			//Generated 2:3 card of the company; the API gives its path under the shared image root
			$strcompanysyntheticimagepath=trim((string)($rstemp['SYNTHETIC_IMAGE_PATH'] ?? ''));
			if ($strcompanysyntheticimagepath!="") {
				$strcompanysyntheticimagepath="/".$strcompanysyntheticimagepath;
			}
			//Social preview: same image as the page shows, synthetic card first then the TMDb logo
			$arrsocialcompany=array();
			$arrsocialcompany['description']=$strcompanydesc;
			if ($strcompanysyntheticimagepath!="") {
				$arrsocialcompany['image']=f_socialimageurl($strcompanysyntheticimagepath);
			} elseif ($strcompanylogopath!="") {
				$arrsocialcompany['image']=f_socialimageurl($strtmdbimagespathbaseurl.$strcompanylogopath);
			}
			if (isset($arrsocialcompany['image'])) {
				$arrsocialcompany['imagealt']=$strcompanyname;
			}
			f_headerdisplay($strcompanyname,"",$arrsocialcompany);
			echo "<h1>".get_movie_string('lib_company_name')." : ".$strcompanyname." ".": ".$lngmoviecount." ".get_movie_string('lib_movie_item').", ".$lngseriecount." ".get_movie_string('lib_serie_item')."</h1>";
			if ($strcompanysyntheticimagepath!="") {
				//Padded 2:3 logo card
				echo "<p>";
				echo "<a href=\"".f_htmlattr($strcompanysyntheticimagepath)."\" target=\"_blank\" rel=\"noreferrer\">";
				echo "<img src=\"".f_htmlattr($strcompanysyntheticimagepath)."\" alt=\"".f_htmlattr($strcompanyname)."\" title=\"".f_htmlattr($strcompanyname)."\" width=\"300\" />";
				echo "</a>";
				echo "</p>";
			} elseif ($strcompanylogopath!="") {
				echo "<p>";
				echo "<a href=\"".$strtmdbimagesoriginalpathbaseurl.$strcompanylogopath."\" target=\"_blank\" rel=\"noreferrer\">";
				echo "<img src=\"".$strtmdbimagespathbaseurl.$strcompanylogopath."\" alt=\"".$strcompanyname."\" title=\"".$strcompanyname."\" style=\"background-color: white;\" />";
				echo "</a>";
				echo "</p>";
			}
			f_moviesectionreset(array("info","movies","series","children","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			echo "<p>";
			echo "<a href=\"images.php?companyid=".$lngcompanyid."\">";
			echo get_movie_string('lib_all_images_company');
			echo "</a>";
			echo "</p>";
			if ($strcompanydesc!="") {
				echo "<p><strong>".get_movie_string('lib_description_section')."</strong>: ".$strcompanydesc."</p>";
			}
			if ($strcompanyheadquarters!="") {
				echo "<p><strong>".get_movie_string('lib_headquarters')."</strong>: ".$strcompanyheadquarters."</p>";
			}
			if ($strcompanyorigcountry!="") {
				echo "<p><strong>".get_movie_string('lib_original_country')."</strong>: ".$strcompanyorigcountry."</p>";
			}
			echo "<p><strong>".get_movie_string('lib_person_record_updated').":</strong> ".$strcompanytimcreditscompleted;
			//Hook entity.actions: action links of the plugins on the record status line
			echo f_pluginhtml("entity.actions",array("type"=>"company","id"=>$lngcompanyid,"slot"=>"record"));
			echo "</p>";
			//Hook entity.status: lines of the plugins under the record status
			echo f_pluginhtml("entity.status",array("type"=>"company","id"=>$lngcompanyid));
			if ($lngcompanyparentid>0 && $strcompanyparentname!="") {
				echo "<p><strong>".get_movie_string('lib_parent_company')."</strong>: <a href=\"".$strcompanyparenturl."\">".$strcompanyparentname."</a></p>";
			}
			if ($strcompanyidwikidata!="") {
				$strcompanywikidataurl="https://www.wikidata.org/wiki/".$strcompanyidwikidata;
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> ";
				echo "<a href=\"".$strcompanywikidataurl."\" target=\"_blank\" rel=\"noreferrer\">".$strcompanyidwikidata."</a>";
				echo " <a href=\"".$strcompanywikidataurl."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a>";
				echo "</p>";
				//The media resources and the statements of the item come in one call, its article in
				//another, both in the language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strcompanyidwikidata,array("ui_language"=>$struilang));
				echo f_apiwikidatamediasection($arrwikidata);
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_movie_section_wikidata'));
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");
				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strcompanyidwikidata,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			$intchildfound=false;
			foreach ((is_array($rstemp['children'] ?? null) ? $rstemp['children'] : array()) as $rstempcompanychild) {
				if (!$intchildfound) {
					$intchildfound=true;
					echo f_moviesectionopen("children","🏢",get_movie_string('lib_child_companies'));
				}
				$strcompanychilddesc=trim((string)($rstempcompanychild['DESCRIPTION'] ?? ''));
				$strcompanychildheadquarters=trim((string)($rstempcompanychild['HEADQUARTERS'] ?? ''));
				echo "<p><a href=\"company.php?companyid=".(int)($rstempcompanychild['ID_COMPANY'] ?? 0)."\">".trim((string)($rstempcompanychild['COMPANY_NAME'] ?? ''))."</a></p>";
				if ($strcompanychilddesc!="") {
					echo "<p>".$strcompanychilddesc."</p>";
				}
				if ($strcompanychildheadquarters!="") {
					echo "<p>".$strcompanychildheadquarters."</p>";
				}
			}

			echo f_moviesectionopen("movies","🎬",get_movie_string('lib_movies_section'),1);
			echo "<table>";
			foreach ((is_array($rstemp['movies'] ?? null) ? $rstemp['movies'] : array()) as $rstempmovielist) {
				f_movielistdisplay((int)($rstempmovielist['ID_MOVIE'] ?? 0),(string)($rstempmovielist['MOVIE_TITLE'] ?? ''),(string)($rstempmovielist['ORIGINAL_TITLE'] ?? ''),"",(string)($rstempmovielist['DAT_RELEASE'] ?? ''),trim((string)($rstempmovielist['ID_IMDB'] ?? '')),$rstempmovielist['IMDB_RATING'] ?? '',trim((string)($rstempmovielist['OVERVIEW'] ?? '')),(string)($rstempmovielist['POSTER_PATH'] ?? ''),(string)($rstempmovielist['GENRES'] ?? ''),3,0,"float",$rstempmovielist['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo f_moviesectionopen("series","📺",get_movie_string('lib_series_section'),1);
			echo "<table>";
			foreach ((is_array($rstemp['series'] ?? null) ? $rstemp['series'] : array()) as $rstempserielist) {
				f_serielistdisplay((int)($rstempserielist['ID_SERIE'] ?? 0),(string)($rstempserielist['SERIE_TITLE'] ?? ''),(string)($rstempserielist['ORIGINAL_TITLE'] ?? ''),"",(string)($rstempserielist['DAT_FIRST_AIR'] ?? ''),(string)($rstempserielist['DAT_LAST_AIR'] ?? ''),trim((string)($rstempserielist['ID_IMDB'] ?? '')),$rstempserielist['IMDB_RATING'] ?? '',trim((string)($rstempserielist['OVERVIEW'] ?? '')),(string)($rstempserielist['POSTER_PATH'] ?? ''),(string)($rstempserielist['GENRES'] ?? ''),3,0,"float",$rstempserielist['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo f_moviesectionclose();
			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"company"));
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
			//Company record NOT found
			$strmessage=get_movie_string('lib_company_not_found');
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	}  else {
		//companyid URL parameter not set
		$strmessage=get_movie_string('lib_companyid_not_set');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}

?>
