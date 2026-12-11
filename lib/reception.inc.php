<?php
/*
 * Page of one critical reception label (for instance "Cult film" or "Box office bomb"):
 * what the label means, then the movies whose English Wikipedia article states it in words.
 * Each movie shows the detail of the label (scope of a record, countries of a ban) and the
 * sentence of the article that states it. A label linked to a Wikidata concept (cult film,
 * box-office bomb, film censorship...) also shows that concept's image, Wikidata properties and
 * Wikipedia article, as the page of a technical term does; the critics verdicts have none.
 */
ini_set('memory_limit', -1);
ini_set('max_execution_time', -1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/reception-format.inc.php");

// The movie list stops here, like the genre pages: the best rated come first.
$lngreceptionmaxmovies=1000;

{
	$lngreceptionid=f_apirequestlong("receptionid");
	$inthttpcode=404;
	$intfound=false;

	if ($lngreceptionid>0) {
		//The label, the other labels and the best rated movies come in one call, asked in English
		//with the French columns kept: the names follow the language of the page, the titles
		//and the posters of the movies are the stored ones.
		$strapipath="/receptions/".$lngreceptionid;
		$arrapiquery=array("ui_language"=>"en","fr_columns"=>"keep","rows_per_page"=>$lngreceptionmaxmovies);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intfound=true;
			$strreceptionname=trim((string)($rstemp['LABEL_NAME'] ?? ''));
			$strreceptionnamefr=trim((string)($rstemp['LABEL_NAME_FR'] ?? ''));
			if ($struilang!="en" && $strreceptionnamefr!="") {
				$strreceptionname=$strreceptionnamefr;
			}
			$strreceptiongroup=trim((string)($rstemp['LABEL_GROUP'] ?? ''));
			$strreceptiondescription=trim((string)($rstemp['DESCRIPTION'] ?? ''));
			$strreceptionwikidataid=trim((string)($rstemp['ID_WIKIDATA'] ?? ''));
			$strreceptionwikipediapath=trim((string)($rstemp['WIKIPEDIA_IMAGE_PATH'] ?? ''));
		}

		if ($intfound) {
			f_headerdisplay($strreceptionname,"",f_socialwikidataentity($strreceptionname,$strreceptiondescription,$strreceptionwikipediapath));
			echo "<h1>".f_htmlspecialchars($strreceptionname)."</h1>";

			// The lead image of the article in the language of the page first, then the image
			// stored with the label.
			$strpageimage=trim((string)($rstemp[$struilang=="fr" ? 'WIKIPEDIA_MAIN_IMAGE_URL_FR' : 'WIKIPEDIA_MAIN_IMAGE_URL'] ?? ''));
			if ($strpageimage!="") {
				$strreceptionwikipediapath=$strpageimage;
			}
			if ($strreceptionwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strreceptionwikipediapath)."\" alt=\"".f_htmlattr($strreceptionname)."\" title=\"".f_htmlattr($strreceptionname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			}

			f_moviesectionreset(array("info","movies","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_reception_label'),1);
			if ($strreceptiondescription!="") {
				// The descriptions are written in English only.
				echo "<p>".f_htmlspecialchars($strreceptiondescription)."</p>";
			}
			if ($strreceptiongroup!="") {
				echo "<p><strong>".get_movie_string('lib_reception_group').":</strong> ".f_htmlspecialchars(get_movie_string('lib_reception_group_'.$strreceptiongroup))."</p>";
			}
			if ($strreceptionwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strreceptionwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strreceptionwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strreceptionwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}
			echo "<p><small>".f_htmlspecialchars(ucfirst(get_movie_string('lib_movie_reception_source'))).".</small></p>";
			// The other labels, as links, so the visitor can move from one to the next.
			$arrothers=array();
			foreach ((is_array($rstemp['other_labels'] ?? null) ? $rstemp['other_labels'] : array()) as $rstempother) {
				$strothername=trim((string)($rstempother['LABEL_NAME'] ?? ''));
				if ($struilang!="en" && trim((string)($rstempother['LABEL_NAME_FR'] ?? ''))!="") {
					$strothername=trim((string)$rstempother['LABEL_NAME_FR']);
				}
				$arrothers[]="<a href=\"reception.php?receptionid=".(int)($rstempother['ID_RECEPTION_LABEL'] ?? 0)."\">".f_htmlspecialchars($strothername)."</a> (".(int)($rstempother['MOVIE_COUNT'] ?? 0).")";
			}
			if (count($arrothers)>0) {
				echo "<p><strong>".get_movie_string('lib_reception_other_labels').":</strong> ".implode(", ",$arrothers)."</p>";
			}

			$lngmoviecount=f_apicollectiontotal($rstemp,"movies");
			$strmoviesheading=get_movie_string('lib_movies_section').": ".$lngmoviecount;
			if ($lngmoviecount>$lngreceptionmaxmovies) {
				$strmoviesheading.=" (".sprintf(get_movie_string('lib_reception_top_shown'),$lngreceptionmaxmovies).")";
			}
			echo f_moviesectionopen("movies","🎬",$strmoviesheading,1);
			echo "<table>";
			{
				foreach ((is_array($rstemp['movies'] ?? null) ? $rstemp['movies'] : array()) as $rstempmovie) {
					// f_movielistdisplay prints this text as HTML: everything in it is escaped here.
					$strcaption="";
					$strdetail=f_receptiondetail("",$rstempmovie['DETAIL'] ?? '');
					if ($strdetail!="") {
						$strcaption.="<strong>".f_receptionescape($strdetail)."</strong><br />";
					}
					$strevidence=trim((string)($rstempmovie['EVIDENCE'] ?? ''));
					if ($strevidence!="") {
						$strcaption.="<em>“".f_receptionescape($strevidence)."”</em>";
					}
					f_movielistdisplay((int)($rstempmovie['ID_MOVIE'] ?? 0),(string)($rstempmovie['MOVIE_TITLE'] ?? ''),(string)($rstempmovie['MOVIE_TITLE'] ?? ''),"",(string)($rstempmovie['DAT_RELEASE'] ?? ''),(string)($rstempmovie['ID_IMDB'] ?? ''),$rstempmovie['IMDB_RATING'] ?? '',$strcaption,(string)($rstempmovie['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempmovie['IMDB_VOTES'] ?? 0);
				}
			}
			echo "</table>";

			if ($strreceptionwikidataid!="") {
				// The class of the item and its statements, then its article: two calls, in the
				// language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strreceptionwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				echo f_workpropertylabelline(f_linkhtml(f_privatepageurl("property",array("propertyid"=>"P31")),get_movie_string('lib_wikidata_type')),f_apiwikidatatypelabel($arrwikidata));
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strreceptionwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}
			echo f_moviesectionclose();

			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"reception"));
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
			f_headerdisplay(get_movie_string('lib_reception_not_found'));
			echo "<h1>".get_movie_string('lib_reception_not_found')."</h1>";
		}
	} else {
		f_headerdisplay("Invalid ID");
		echo "<h1>Invalid reception label ID.</h1>";
	}
}
?>
