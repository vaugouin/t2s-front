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
	f_headerdisplay(get_movie_string('lib_serie_search'));
	echo "<h1><a href=\"serie-search.php\">".get_movie_string('lib_serie_search')."</a></h1>";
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
			//Search serie from the TMDb API
			//$strtmdbapisearchserieurl="3/search/serie?query=".urlencode($strsearch)."&include_adult=true&language=".$strlanguagecountry."&page=".$lngpage;
			$strtmdbapisearchserieurl="3/search/tv?query=".urlencode($strsearch)."&include_adult=".f_tmdbincludeadult()."&language=".$struilang."&page=".$lngpage;
			if ($intdebug) {
				echo "<br />\$strtmdbapisearchserieurl=$strtmdbapisearchserieurl";
			}
			$strapisearchserie=f_tmdbapirequest($strtmdbapisearchserieurl);
			$jsonsearchserie=json_decode($strapisearchserie,true);
			if ($intdebug) {
				echo "<br />";
				print_r($jsonsearchserie);
			}
			//Split search serie data from the TMDb API to local variables
			$lngseriestatuscode=0;
			if (isset($jsonsearchserie['status_code'])) {
				$lngseriestatuscode=f_stringtolong($jsonsearchserie['status_code']);
			}
			$lngtotalresults=f_stringtolong($jsonsearchserie['total_results']);
			$lngpagecount=f_stringtolong($jsonsearchserie['total_pages']);
			if ($lngtotalresults>0) {
				if ($lngpage==1) {
					//Result first page 
					echo "<h2>".get_movie_string('lib_search_result')." ".$lngtotalresults." ".$strlibserieitem."</h2>";
					echo "<table>";
				}
				//Which of these rows have a page: the others are shown without a link
				$arrlistpagefilter=f_apitmdblookup(array("series"=>array_column($jsonsearchserie["results"],"id")));
				foreach ($jsonsearchserie["results"] as $onekey => $onecontent) {
					$lngserieid=$onecontent['id'];
					$strserietitle=$onecontent['name'];
					$strserieposterpath=trim($onecontent['poster_path']);
					$strserieoverview=$onecontent['overview'];
					$strseriedatfirstair=trim($onecontent['first_air_date']);
					$strseriedatlastair=trim($onecontent['last_air_date']);
					$strseriereleaseyear=substr($strseriedatfirstair,0,4);
					$strserietitleyear=$strserietitle." (".$strseriereleaseyear.")";
					$strseriegenres="";
					//IMDb id, rating and votes from the read-model, for the rows that have a page
					$arrserieknown=$arrlistpagefilter["series"][(string)$lngserieid] ?? array();
					$strserieidimdb=(string)($arrserieknown["ID_IMDB"] ?? "");
					$strserieoriginaltitle=(string)($onecontent['original_name'] ?? "");
					$dblaveragerating=(float)($arrserieknown["IMDB_RATING"] ?? 0);
					$lngimdbvotes=(int)($arrserieknown["IMDB_VOTES"] ?? 0);
					$lngdisplayorder++;
					f_serielistdisplay($lngserieid,$strserietitle,$strserieoriginaltitle,"",$strseriedatfirstair,$strseriedatlastair,$strserieidimdb,$dblaveragerating,$strserieoverview,$strserieposterpath,$strseriegenres,3,0,"float",$lngimdbvotes);
				}
				$lngpage++;
				if ($lngpage>$lngpagecount) {
					//End of list
					$intencore=false;
					echo "</table>";
				}
			} else {
				//No result
				echo "<h2>".get_movie_string('lib_search_result')." ".$strlibserieitemnone."</h2>";
				$intencore=false;
			}
		}
		if ($interror) {
			$strmessage=$jsonsearchserie['status_message'];
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	} else {
		//search URL parameter not set
		/*
		$strmessage="serieid URL parameter not set";
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
		*/
	}
	//Hook page.beforefooter: blocks of the plugins at the end of the page
	echo f_pluginhtml("page.beforefooter",array("page"=>"serie-search"));
	f_footerdisplay();
}

?>
