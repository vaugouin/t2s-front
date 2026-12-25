<?php
//Every search of this page is a call to TMDb with the token of the site: private mode only (HTTP
//403 elsewhere), so that a public visitor or a robot cannot spend it. No link of the core leads
//here: a plugin adds the entry to the menu, which it can only do in private mode.
include_once(__DIR__."/private-mode.inc.php");
f_privatemoderequire();
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//TMDb is the source of this page; the API says which of its rows have a page here (no
//database connection is opened for it).
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");

//The search as typed: escaped where it is written into the page, encoded where it goes to TMDb
$strsearch=f_apirequeststring("search");

{
	f_headerdisplay(get_movie_string('lib_movie_search'));
	echo "<h1><a href=\"movie-search.php\">".get_movie_string('lib_movie_search')."</a></h1>";
	echo "<form method=\"GET\" name=\"frmmain\">";
	echo "<strong>".get_movie_string('lib_search_prompt')."</strong>&nbsp;";
	echo "<input type=\"text\" name=\"search\" id=\"search\" value=\"".f_htmlattr($strsearch)."\" class=\"responsive-input\" placeholder=\"" . get_movie_string("lib_t2s_search_placeholder") . "\" maxlength=\"500\">";
	echo "<br />";
	echo "<input type=\"submit\" name=\"val\" value=\"".get_movie_string('lib_search_button')."\" >";
	echo "</form>";
	if ($strsearch!="") {
		//We begin with the result first page
		$lngpage=1;
		//We assume there is some content for this result to enter into the loop
		$intencore=true;
		//We assume there is no error
		$interror=false;
		$lngdisplayorder=0;
		while ($intencore) {
			//Search movie from the TMDb API
			//$strtmdbapisearchmovieurl="3/search/movie?query=".urlencode($strsearch)."&include_adult=true&language=".$strlanguagecountry."&page=".$lngpage;
			$strtmdbapisearchmovieurl="3/search/movie?query=".urlencode($strsearch)."&include_adult=".f_tmdbincludeadult()."&language=".$struilang."&page=".$lngpage;
			if ($intdebug) {
				echo "<br />\$strtmdbapisearchmovieurl=$strtmdbapisearchmovieurl";
			}
			$strapisearchmovie=f_tmdbapirequest($strtmdbapisearchmovieurl);
			$jsonsearchmovie=json_decode($strapisearchmovie,true);
			if ($intdebug) {
				echo "<br />";
				print_r($jsonsearchmovie);
			}
			//Split search movie data from the TMDb API to local variables
			$lngmoviestatuscode=0;
			if (isset($jsonsearchmovie['status_code'])) {
				$lngmoviestatuscode=f_stringtolong($jsonsearchmovie['status_code']);
			}
			$lngtotalresults=f_stringtolong($jsonsearchmovie['total_results']);
			$lngpagecount=f_stringtolong($jsonsearchmovie['total_pages']);
			if ($lngtotalresults>0) {
				if ($lngpage==1) {
					//Result first page 
					echo "<h2>".get_movie_string('lib_search_result')." ".$lngtotalresults." ".get_movie_string('lib_movie_item')."</h2>";
					echo "<table>";
				}
				//Which of these rows have a page: the others are shown without a link
				$arrlistpagefilter=f_apitmdblookup(array("movies"=>array_column($jsonsearchmovie["results"],"id")));
				foreach ($jsonsearchmovie["results"] as $onekey => $onecontent) {
					$lngmovieid=$onecontent['id'];
					$strmovietitle=$onecontent['title'];
					$strmovieposterpath=trim($onecontent['poster_path']);
					$strmovieoverview=$onecontent['overview'];
					$strmoviedatrelease=trim($onecontent['release_date']);
					$strmoviereleaseyear=substr($strmoviedatrelease,0,4);
					$strmovietitleyear=$strmovietitle." (".$strmoviereleaseyear.")";
					$strmoviegenres="";
					//IMDb id, rating and votes from the read-model, for the rows that have a page
					$arrmovieknown=$arrlistpagefilter["movies"][(string)$lngmovieid] ?? array();
					$strmovieidimdb=(string)($arrmovieknown["ID_IMDB"] ?? "");
					$strmovieoriginaltitle=(string)($onecontent['original_title'] ?? "");
					$dblaveragerating=(float)($arrmovieknown["IMDB_RATING"] ?? 0);
					$lngimdbvotes=(int)($arrmovieknown["IMDB_VOTES"] ?? 0);
					$lngdisplayorder++;
					f_movielistdisplay($lngmovieid,$strmovietitle,$strmovieoriginaltitle,"",$strmoviedatrelease,$strmovieidimdb,$dblaveragerating,$strmovieoverview,$strmovieposterpath,$strmoviegenres,3,0,"float",$lngimdbvotes);
				}
				$lngpage++;
				if ($lngpage>$lngpagecount) {
					//End of list
					$intencore=false;
					echo "</table>";
				}
			} else {
				//No result
				echo "<h2>".get_movie_string('lib_search_result')." ".get_movie_string('lib_movie_item_none')."</h2>";
				$intencore=false;
			}
		}
		if ($interror) {
			$strmessage=$jsonsearchmovie['status_message'];
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	} else {
		//search URL parameter not set
		/*
		$strmessage="movieid URL parameter not set";
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
		*/
	}
	//Hook page.beforefooter: blocks of the plugins at the end of the page
	echo f_pluginhtml("page.beforefooter",array("page"=>"movie-search"));
	f_footerdisplay();
}

?>
