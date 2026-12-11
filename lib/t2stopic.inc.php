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
	$lngtopicid=f_apirequestlong("topicid");
	$inthttpcode=404;
	$intfound=false;

	if ($lngtopicid>0) {
		//The record and the first page of 50 rows of each of its lists (see lib/api-list-pagination.inc.php) come in one call. It is asked in English
		//with the French columns kept: the name of the topic follows the language of the page,
		//the titles and the posters of the lists are the stored ones in both languages.
		$strapipath="/topics/".$lngtopicid;
		$arrapiquery=array("ui_language"=>"en","fr_columns"=>"keep","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intfound=true;
			$strtopicname=isset($rstemp['TOPIC_NAME']) ? $rstemp['TOPIC_NAME'] : '';
			if ($struilang!="en" && isset($rstemp['TOPIC_NAME_FR']) && trim((string)$rstemp['TOPIC_NAME_FR'])!="") {
				$strtopicname=$rstemp['TOPIC_NAME_FR'];
			}
			$strtopicsource=isset($rstemp['TOPIC_SOURCE']) ? $rstemp['TOPIC_SOURCE'] : '';
			$strtopictype=isset($rstemp['TOPIC_TYPE']) ? $rstemp['TOPIC_TYPE'] : '';
			$lngtopicrecordid=isset($rstemp['ID_RECORD']) ? f_stringtolong($rstemp['ID_RECORD']) : 0;
			$strtopicwikidataid=isset($rstemp['ID_WIKIDATA']) ? trim($rstemp['ID_WIKIDATA']) : '';
			$strtopicposterpath=isset($rstemp['POSTER_PATH']) ? $rstemp['POSTER_PATH'] : '';
			$strtopicwikipediapath=isset($rstemp['WIKIPEDIA_IMAGE_PATH']) ? $rstemp['WIKIPEDIA_IMAGE_PATH'] : '';
			$strtopicoverview=isset($rstemp['OVERVIEW']) ? $rstemp['OVERVIEW'] : '';
		}

		if ($intfound) {
			f_headerdisplay($strtopicname,"",f_socialwikidataentity($strtopicname,$strtopicoverview,$strtopicwikipediapath,$strtopicposterpath));
			echo "<h1>".f_htmlspecialchars($strtopicname)."</h1>";

			if ($strtopicwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strtopicwikipediapath)."\" alt=\"".f_htmlattr($strtopicname)."\" title=\"".f_htmlattr($strtopicname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			}
			if ($strtopicposterpath!="") {
				echo "<p><img src=\"".f_htmlattr(f_getmovieposterpicture($strtopicposterpath))."\" alt=\"".f_htmlattr($strtopicname)."\" title=\"".f_htmlattr($strtopicname)."\" style=\"background-color: white;\" /></p>";
			}

			f_moviesectionreset(array("info","overview","movies","series","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strtopicwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strtopicwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strtopicwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strtopicwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}

			if ($strtopicsource!="") {
				echo "<p><strong>Source:</strong> ".f_htmlspecialchars($strtopicsource)."</p>";
			}
			if ($strtopictype!="") {
				echo "<p><strong>Type:</strong> ".f_htmlspecialchars($strtopictype)."</p>";
			}
			if ($lngtopicrecordid>0) {
				$strsourceurl="";
				switch (strtolower(trim((string)$strtopicsource))) {
				case "collection":
					$strsourceurl="collection.php?collectionid=".$lngtopicrecordid;
					break;
				case "keyword":
					$strsourceurl="keyword.php?keywordid=".$lngtopicrecordid;
					break;
				case "list":
					$strsourceurl="list.php?listid=".$lngtopicrecordid;
					break;
				}
				if ($strsourceurl!="") {
					echo "<p><strong>Source record:</strong> <a href=\"".f_htmlattr($strsourceurl)."\">".f_htmlspecialchars($lngtopicrecordid)."</a></p>";
				} else {
					echo "<p><strong>Source record:</strong> ".f_htmlspecialchars($lngtopicrecordid)."</p>";
				}
			}
			if ($strtopicoverview!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
				echo "<p>".nl2br(f_htmlspecialchars($strtopicoverview))."</p>";
			}
			if ($strtopicwikidataid!="") {
				//The class of the record and its statements, then its article: two calls, in the
				//language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strtopicwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
				echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_wikidata_type')),f_apiwikidatatypelabel($arrwikidata));
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strtopicwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			$arrlistmovies=f_apilistpage($strapipath,$arrapiquery,"movies",$rstemp,"movie_page","t2stopic.php",array("topicid"=>$lngtopicid),"movies");
			echo f_moviesectionopen("movies","🎬",get_movie_string('lib_movies_section').": ".$arrlistmovies["total"],1);
			echo $arrlistmovies["nav"];
			echo "<table>";
			foreach ($arrlistmovies["rows"] as $rstempmovie) {
				$strmovietitle=(string)($rstempmovie['MOVIE_TITLE'] ?? '');
				f_movielistdisplay($rstempmovie['ID_MOVIE'] ?? 0,$strmovietitle,$strmovietitle,"",(string)($rstempmovie['DAT_RELEASE'] ?? ''),(string)($rstempmovie['ID_IMDB'] ?? ''),$rstempmovie['IMDB_RATING'] ?? '',"",(string)($rstempmovie['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempmovie['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistmovies["nav"];

			$arrlistseries=f_apilistpage($strapipath,$arrapiquery,"series",$rstemp,"serie_page","t2stopic.php",array("topicid"=>$lngtopicid),"series");
			echo f_moviesectionopen("series","📺",get_movie_string('lib_tv_shows_section').": ".$arrlistseries["total"],1);
			echo $arrlistseries["nav"];
			echo "<table>";
			foreach ($arrlistseries["rows"] as $rstempserierow) {
				$strserietitle=(string)($rstempserierow['SERIE_TITLE'] ?? '');
				f_serielistdisplay($rstempserierow['ID_SERIE'] ?? 0,$strserietitle,$strserietitle,"",(string)($rstempserierow['DAT_FIRST_AIR'] ?? ''),(string)($rstempserierow['DAT_LAST_AIR'] ?? ''),(string)($rstempserierow['ID_IMDB'] ?? ''),$rstempserierow['IMDB_RATING'] ?? '',"",(string)($rstempserierow['POSTER_PATH'] ?? ''),"",3,0,"float",$rstempserierow['IMDB_VOTES'] ?? 0);
			}
			echo "</table>";
			echo $arrlistseries["nav"];
			echo f_moviesectionclose();

			//Hook page.beforefooter: blocks of the plugins at the end of the page
			echo f_pluginhtml("page.beforefooter",array("page"=>"t2stopic"));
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
			f_headerdisplay("Topic Not Found");
			echo "<h1>Topic not found.</h1>";
		}
	} else {
		f_headerdisplay("Invalid ID");
		echo "<h1>Invalid topic ID.</h1>";
	}
}
?>
