<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time', -1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");

//Rows of the list of movies shown on one page of the sheet. A technical format such as a colour
//process or a sound system is attached to tens of thousands of films: reading them all made the
//API run one query of 5000 rows after another for a single page view, so the sheet now asks for
//one page of 50 at a time and links to the others.
if (!defined('T2S_TECHNICAL_ROWS_PER_PAGE')) {
	define('T2S_TECHNICAL_ROWS_PER_PAGE', 50);
}

if (!function_exists('f_technicalpaginationhtml')) {
	function f_technicalpaginationhtml($lngtechnicalid, $arrpageinfo) {
		//Purpose: Previous / next links of the list of movies of the technical sheet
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
			$strurl="technical.php?technicalid=".(int)$lngtechnicalid."&movie_page=".$lngtarget."#movies";
			if ($lngstep>0 && $lngpage>1) {
				$strhtml.=" · ";
			}
			$strhtml.="<a rel=\"".($lngstep<0?"prev":"next")."\" href=\"".f_htmlattr($strurl)."\">".f_htmlspecialchars(get_movie_string($lngstep<0?'lib_provider_pagination_previous':'lib_provider_pagination_next'))."</a>";
		}
		$strhtml.="</p></nav>";
		return $strhtml;
	}
}

{
	$lngtechnicalid=f_apirequestlong("technicalid");
	$intfound=false;
	$inthttpcode=404;

	if ($lngtechnicalid>0) {
		//The record and the first page of its list of movies come in one call. It is asked in
		//English with the French columns kept: the page shows the stored description in both
		//languages, and the titles and posters as stored, whatever the language of the page.
		//Its lists come at the page size of the sheet, never whole (see T2S_TECHNICAL_ROWS_PER_PAGE).
		$strapipath="/technicals/".$lngtechnicalid;
		$arrapiquery=array("ui_language"=>"en","fr_columns"=>"keep","rows_per_page"=>T2S_TECHNICAL_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intfound=true;
			$strtechnicallabel=trim((string)($rstemp['WIKIDATA_LABEL'] ?? ''));
			$strtechnicaldescription=trim((string)($rstemp['DESCRIPTION'] ?? ''));
			$strtechnicaldescriptionfr=trim((string)($rstemp['DESCRIPTION_FR'] ?? ''));
			$strtechnicalname=$strtechnicallabel;
			if ($strtechnicalname=="") {
				$strtechnicalname=$strtechnicaldescription;
			}
			if ($struilang!="en" && $strtechnicaldescriptionfr!="") {
				$strtechnicalname=$strtechnicaldescriptionfr;
			}
			$strtechnicaltype=(string)($rstemp['TECHNICAL_TYPE'] ?? '');
			$lngtechnicalrecordid=(int)($rstemp['ID_RECORD'] ?? 0);
			$strtechnicalwikidataid=trim((string)($rstemp['ID_WIKIDATA'] ?? ''));
			$strtechnicalwikipediapath=(string)($rstemp['WIKIPEDIA_IMAGE_PATH'] ?? '');
			$strtechnicaloverview=(string)($rstemp['OVERVIEW'] ?? '');
			$dblconfidence=$rstemp['CONFIDENCE'] ?? null;
			$strtimwikipediasearch=f_apitimestamp($rstemp['TIM_WIKIPEDIA_SEARCH'] ?? '');
			$lngmoviecountfield=(int)($rstemp['MOVIE_COUNT'] ?? 0);
			$lngseriecountfield=(int)($rstemp['SERIE_COUNT'] ?? 0);
			$dblimdbrating=$rstemp['IMDB_RATING'] ?? null;
			$dblimdbratingweighted=$rstemp['IMDB_RATING_WEIGHTED'] ?? null;
			$dblpopularity=$rstemp['POPULARITY'] ?? null;
			$lngdisplayorder=(int)($rstemp['DISPLAY_ORDER'] ?? 0);
			$strdatcreat=f_apitimestamp($rstemp['DAT_CREAT'] ?? '');
			$strtimupdated=f_apitimestamp($rstemp['TIM_UPDATED'] ?? '');
		}

		if ($intfound) {
			f_headerdisplay($strtechnicalname,"",f_socialwikidataentity($strtechnicalname,$strtechnicaloverview,$strtechnicalwikipediapath));
			echo "<h1>".f_htmlspecialchars($strtechnicalname)."</h1>";

			if ($strtechnicalwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strtechnicalwikipediapath)."\" alt=\"".f_htmlattr($strtechnicalname)."\" title=\"".f_htmlattr($strtechnicalname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			}

			f_moviesectionreset(array("info","overview","movies","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strtechnicallabel!="") {
				echo "<p><strong>Wikidata label:</strong> ".f_htmlspecialchars($strtechnicallabel)."</p>";
			}
			if ($strtechnicalwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strtechnicalwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strtechnicalwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strtechnicalwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}
			if ($dblconfidence!==null && $dblconfidence!=="") {
				echo "<p><strong>Confidence:</strong> ".f_htmlspecialchars((string)$dblconfidence)."</p>";
			}
			if ($strtimwikipediasearch!="") {
				echo "<p><strong>Wikipedia search:</strong> ".f_htmlspecialchars($strtimwikipediasearch)."</p>";
			}
			if ($strtechnicaldescription!="") {
				echo "<p><strong>Description:</strong> ".f_htmlspecialchars($strtechnicaldescription)."</p>";
			}
			if ($strtechnicaldescriptionfr!="") {
				echo "<p><strong>Description (FR):</strong> ".f_htmlspecialchars($strtechnicaldescriptionfr)."</p>";
			}
			if ($strtechnicaltype!="") {
				echo "<p><strong>Type:</strong> ".f_htmlspecialchars($strtechnicaltype)."</p>";
			}
			if ($lngmoviecountfield>0) {
				echo "<p><strong>Movie count:</strong> ".f_htmlspecialchars((string)$lngmoviecountfield)."</p>";
			}
			if ($lngseriecountfield>0) {
				echo "<p><strong>Serie count:</strong> ".f_htmlspecialchars((string)$lngseriecountfield)."</p>";
			}
			if ($dblimdbrating!==null && $dblimdbrating!=="") {
				echo "<p><strong>IMDb rating:</strong> ".f_htmlspecialchars((string)$dblimdbrating)."</p>";
			}
			if ($dblimdbratingweighted!==null && $dblimdbratingweighted!=="") {
				echo "<p><strong>IMDb rating (weighted):</strong> ".f_htmlspecialchars((string)$dblimdbratingweighted)."</p>";
			}
			if ($dblpopularity!==null && $dblpopularity!=="") {
				echo "<p><strong>Popularity:</strong> ".f_htmlspecialchars((string)$dblpopularity)."</p>";
			}
			if ($lngdisplayorder>0) {
				echo "<p><strong>Display order:</strong> ".f_htmlspecialchars((string)$lngdisplayorder)."</p>";
			}
			if ($strdatcreat!="") {
				echo "<p><strong>Created:</strong> ".f_htmlspecialchars($strdatcreat)."</p>";
			}
			if ($strtimupdated!="") {
				echo "<p><strong>Updated:</strong> ".f_htmlspecialchars($strtimupdated)."</p>";
			}
			if ($lngtechnicalrecordid>0) {
				echo "<p><strong>Source record:</strong> ".f_htmlspecialchars((string)$lngtechnicalrecordid)."</p>";
			}

			if ($strtechnicaloverview!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
				echo "<p>".nl2br(f_htmlspecialchars($strtechnicaloverview))."</p>";
			}

			if ($strtechnicalwikidataid!="") {
				//The class of the record and its statements, then its article: two calls, in the
				//language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strtechnicalwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				$strpropertyurl="property.php?propertyid=P31";
				echo "<p><strong><a href=\"".$strpropertyurl."\">".get_movie_string('lib_wikidata_type')."</a>:</strong> ".f_apiwikidatatypelabel($arrwikidata)."</p>";
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strtechnicalwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			//One page of the list: the first came with the record, another one is read alone. The
			//count in the heading is the API's total for the whole list.
			$lngmovietotal=f_apicollectiontotal($rstemp,"movies");
			$arrmoviepageinfo=f_workpropertypaginationinfo(max(1, f_apirequestlong("movie_page")), T2S_TECHNICAL_ROWS_PER_PAGE, $lngmovietotal);
			$lngmoviepage=(int)$arrmoviepageinfo["page"];
			if ($lngmoviepage>1) {
				$arrmovierows=f_apicollectionpage($strapipath,$arrapiquery,"movies",$lngmoviepage,T2S_TECHNICAL_ROWS_PER_PAGE,$lngmoviepagetotal);
			} else {
				$arrmovierows=(isset($rstemp["movies"]) && is_array($rstemp["movies"])) ? $rstemp["movies"] : array();
			}
			echo f_moviesectionopen("movies","🎬",get_movie_string('lib_movies_section').": ".$lngmovietotal,1);
			$strmoviepagination=f_technicalpaginationhtml($lngtechnicalid, $arrmoviepageinfo);
			echo $strmoviepagination;
			echo "<table>";
			foreach ($arrmovierows as $rstempmovie) {
				$strmovietitle=(string)($rstempmovie['MOVIE_TITLE'] ?? '');
				f_movielistdisplay($rstempmovie['ID_MOVIE'] ?? 0,$strmovietitle,$strmovietitle,"",(string)($rstempmovie['DAT_RELEASE'] ?? ''),(string)($rstempmovie['ID_IMDB'] ?? ''),$rstempmovie['IMDB_RATING'] ?? '',"",(string)($rstempmovie['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempmovie['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $strmoviepagination;
			echo f_moviesectionclose();

			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"technical"));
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
			f_headerdisplay("Technical Not Found");
			echo "<h1>Technical not found.</h1>";
		}
	} else {
		f_headerdisplay("Invalid ID");
		echo "<h1>Invalid technical ID.</h1>";
	}
}
?>
