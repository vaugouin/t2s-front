<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time', -1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/api-list-pagination.inc.php");

{
	$lngdeathid=f_apirequestlong("deathid");
	$inthttpcode=404;
	$intfound=false;

	if ($lngdeathid>0) {
		//The record and the first page of 50 rows of each of its lists (see lib/api-list-pagination.inc.php) come in one call. It is asked in English
		//whatever the language of the page: the name, the titles and the posters are then the
		//stored ones, which this page has always shown in both languages.
		$strapipath="/deaths/".$lngdeathid;
		$arrapiquery=array("ui_language"=>"en","fr_columns"=>"keep","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intfound=true;
			$strdeathname=isset($rstemp['DEATH_NAME']) ? $rstemp['DEATH_NAME'] : '';
			$strdeathsource=isset($rstemp['DEATH_SOURCE']) ? $rstemp['DEATH_SOURCE'] : '';
			$strdeathtype=isset($rstemp['DEATH_TYPE']) ? $rstemp['DEATH_TYPE'] : '';
			$strdeathwikidataid=isset($rstemp['ID_WIKIDATA']) ? trim($rstemp['ID_WIKIDATA']) : '';
			$strdeathprofilepath=isset($rstemp['PROFILE_PATH']) ? $rstemp['PROFILE_PATH'] : '';
			$strdeathwikipediapath=isset($rstemp['WIKIPEDIA_IMAGE_PATH']) ? $rstemp['WIKIPEDIA_IMAGE_PATH'] : '';
			$strdeathoverview=isset($rstemp['OVERVIEW']) ? $rstemp['OVERVIEW'] : '';
		}

		if ($intfound) {
			f_headerdisplay($strdeathname,"",f_socialwikidataentity($strdeathname,$strdeathoverview,$strdeathwikipediapath,$strdeathprofilepath));
			echo "<h1>".f_htmlspecialchars($strdeathname)."</h1>";

			if ($strdeathwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strdeathwikipediapath)."\" alt=\"".f_htmlattr($strdeathname)."\" title=\"".f_htmlattr($strdeathname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			}
			if ($strdeathprofilepath!="") {
				echo "<p><img src=\"".f_htmlattr(f_getpersonprofilepicture($strdeathprofilepath))."\" alt=\"".f_htmlattr($strdeathname)."\" title=\"".f_htmlattr($strdeathname)."\" style=\"background-color: white;\" /></p>";
			}

			f_moviesectionreset(array("info","overview","persons","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strdeathwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strdeathwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strdeathwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strdeathwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}

			if ($strdeathsource!="") {
				echo "<p><strong>Source:</strong> ".f_htmlspecialchars($strdeathsource)."</p>";
			}
			if ($strdeathtype!="") {
				echo "<p><strong>Type:</strong> ".f_htmlspecialchars($strdeathtype)."</p>";
			}
			if ($strdeathoverview!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
				echo "<p>".nl2br(f_htmlspecialchars($strdeathoverview))."</p>";
			}
			if ($strdeathwikidataid!="") {
				//The class of the record and its statements, then its article: two calls, in the
				//language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strdeathwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
				echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_wikidata_type')),f_apiwikidatatypelabel($arrwikidata));
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strdeathwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			$arrlistpersons=f_apilistpage($strapipath,$arrapiquery,"persons",$rstemp,"person_page","death.php",array("deathid"=>$lngdeathid),"persons");
			echo f_moviesectionopen("persons","👥",get_movie_string('lib_persons_section').": ".$arrlistpersons["total"]." ".get_movie_string('lib_person_item'),1);
			echo $arrlistpersons["nav"];
			echo "<table>";
			foreach ($arrlistpersons["rows"] as $rstempperson) {
				f_personlistdisplay($rstempperson['ID_PERSON'] ?? 0,(string)($rstempperson['PERSON_NAME'] ?? ''),(string)($rstempperson['BIOGRAPHY'] ?? ''),(string)($rstempperson['BIRTHDAY'] ?? ''),(string)($rstempperson['DEATHDAY'] ?? ''),(string)($rstempperson['ID_IMDB'] ?? ''),(string)($rstempperson['PROFILE_PATH'] ?? ''),3);
			}
			echo "</table>";
			echo $arrlistpersons["nav"];
			echo f_moviesectionclose();

			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"death"));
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
			f_headerdisplay("Death Not Found");
			echo "<h1>Death not found.</h1>";
		}
	} else {
		f_headerdisplay("Invalid ID");
		echo "<h1>Invalid death ID.</h1>";
	}
}
?>
