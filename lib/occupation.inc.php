<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time', -1);

//Sheet of a Wikidata occupation (P106) and the persons who hold it, most popular first.
//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/api-list-pagination.inc.php");

{
	$lngoccupationid=f_apirequestlong("occupationid");
	$inthttpcode=404;
	$rstemp=null;

	if ($lngoccupationid>0) {
		//The record and the first page of 50 persons come in one call, in the language of the
		//page ("actor" has some 179,000 holders: see lib/api-list-pagination.inc.php).
		$strapipath="/occupations/".$lngoccupationid;
		$arrapiquery=array("ui_language"=>$struilang,"rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
	}

	if (is_array($rstemp)) {
		$stroccupationwikidataid=trim((string)($rstemp['ID_WIKIDATA'] ?? ''));
		$stroccupationname=trim((string)($rstemp['OCCUPATION_NAME'] ?? ''));
		if ($stroccupationname=="") {
			$stroccupationname=($stroccupationwikidataid!="" ? $stroccupationwikidataid : "#".$lngoccupationid);
		}
		$stroccupationoverview=trim((string)($rstemp['OVERVIEW'] ?? ''));
		$stroccupationimage=trim((string)($rstemp['WIKIPEDIA_MAIN_IMAGE_URL'] ?? ''));

		f_headerdisplay($stroccupationname,"",f_socialwikidataentity($stroccupationname,$stroccupationoverview,$stroccupationimage));
		echo "<h1>".f_htmlspecialchars($stroccupationname)."</h1>";

		if ($stroccupationimage!="") {
			echo "<p><img src=\"".f_htmlattr($stroccupationimage)."\" alt=\"".f_htmlattr($stroccupationname)."\" title=\"".f_htmlattr($stroccupationname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
		}

		f_moviesectionreset(array("info","overview","persons","wikidata","wikipedia"));
		ob_start();
		echo f_moviesectionopen("info","🪪",($struilang!="en" ? "Informations" : "Information"),1);
		if ($stroccupationwikidataid!="") {
			$stroccupationwikidataurl="https://www.wikidata.org/wiki/".$stroccupationwikidataid;
			echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr($stroccupationwikidataurl)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($stroccupationwikidataid)."</a> <a href=\"".f_htmlattr($stroccupationwikidataurl)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
		}
		if ($stroccupationoverview!="") {
			echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
			echo "<p>".nl2br(f_htmlspecialchars($stroccupationoverview))."</p>";
		}
		if ($stroccupationwikidataid!="") {
			//The class of the record and its statements, then its article: two calls
			$arrwikidata=f_apiget("/wikidata/".$stroccupationwikidataid,array("ui_language"=>$struilang));
			echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
			$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
			echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_wikidata_type')),f_apiwikidatatypelabel($arrwikidata));
			echo f_apiwikidatablock($arrwikidata,$struilang,", ");

			echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
			echo f_apiwikipediablock(f_apiget("/wikipedia/".$stroccupationwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
		}

		$arrlistpersons=f_apilistpage($strapipath,$arrapiquery,"persons",$rstemp,"person_page","occupation.php",array("occupationid"=>$lngoccupationid),"persons");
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
		echo f_pluginhtml("page.beforefooter",array("page"=>"occupation"));
		//The anchor bar is built from the sections seen: it goes before the buffered body
		$strfichebody=ob_get_clean();
		echo f_movieanchorbar();
		echo $strfichebody;
		f_footerdisplay();
	} else {
		//Without a record, an answer other than 404 means the API failed: say so, not "not found"
		$strmessage=get_movie_string($inthttpcode==404 ? 'lib_occupation_not_found' : 'lib_api_not_available');
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
	}
}
?>
