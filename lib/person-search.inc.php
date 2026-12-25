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
	f_headerdisplay(get_movie_string('lib_person_search'));
	echo "<h1><a href=\"person-search.php\">".get_movie_string('lib_person_search')."</a></h1>";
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
			//Search person from the TMDb API
			//$strtmdbapisearchpersonurl="3/search/person?query=".urlencode($strsearch)."&include_adult=true&language=".$strlanguagecountry."&page=".$lngpage;
			$strtmdbapisearchpersonurl="3/search/person?query=".urlencode($strsearch)."&include_adult=".f_tmdbincludeadult()."&language=".$struilang."&page=".$lngpage;
			if ($intdebug) {
				echo "<br />\$strtmdbapisearchpersonurl=$strtmdbapisearchpersonurl";
			}
			$strapisearchperson=f_tmdbapirequest($strtmdbapisearchpersonurl);
			$jsonsearchperson=json_decode($strapisearchperson,true);
			if ($intdebug) {
				echo "<br />";
				print_r($jsonsearchperson);
			}
			//Split search person data from the TMDb API to local variables
			$lngpersonstatuscode=0;
			if (isset($jsonsearchperson['status_code'])) {
				$lngpersonstatuscode=f_stringtolong($jsonsearchperson['status_code']);
			}
			$lngtotalresults=f_stringtolong($jsonsearchperson['total_results']);
			$lngpagecount=f_stringtolong($jsonsearchperson['total_pages']);
			if ($lngtotalresults>0) {
				if ($lngpage==1) {
					//Result first page 
					echo "<h2>".get_movie_string('lib_search_result')." ".$lngtotalresults." ".get_movie_string('lib_person_item')."</h2>";
					echo "<table>";
				}
				//Which of these persons, and of the movies they are known for, have a page: the others
				//are shown without a link
				$arrknownformovieids=array();
				foreach ($jsonsearchperson["results"] as $onecontent) {
					foreach ((isset($onecontent['known_for']) && is_array($onecontent['known_for'])) ? $onecontent['known_for'] : array() as $onesubcontent) {
						if (($onesubcontent['media_type'] ?? "movie")=="movie") {
							$arrknownformovieids[]=$onesubcontent['id'];
						}
					}
				}
				$arrlistpagefilter=f_apitmdblookup(array("persons"=>array_column($jsonsearchperson["results"],"id"),"movies"=>$arrknownformovieids));
				foreach ($jsonsearchperson["results"] as $onekey => $onecontent) {
					$lngpersonid=$onecontent['id'];
					$strpersonname=$onecontent['name'];
					$strpersonprofilepath=trim($onecontent['profile_path']);
					$strpersonknownfordepartment=$onecontent['known_for_department'];
					$lngdisplayorder++;
					
					$strpersonurl=f_listpageurl("persons",$lngpersonid,"person.php?personid=".$lngpersonid);
					
					$strpersonknowformovies="";
					foreach ($onecontent['known_for'] as $onesubkey => $onesubcontent) {
						$lngmovieid=$onesubcontent['id'];
						$strmovietitle=(string)($onesubcontent['title'] ?? ($onesubcontent['name'] ?? ""));
						$strmoviedatrelease=trim((string)($onesubcontent['release_date'] ?? ($onesubcontent['first_air_date'] ?? "")));
						$strmoviereleaseyear=substr($strmoviedatrelease,0,4);
						$strmovietitleyear=$strmovietitle." (".$strmoviereleaseyear.")";
						$strmovieurl=(($onesubcontent['media_type'] ?? "movie")=="movie" ? f_listpageurl("movies",$lngmovieid,"movie.php?movieid=".$lngmovieid) : "");
						if ($strmovietitle!="") {
							if ($strpersonknowformovies!="") {
								$strpersonknowformovies.=", ";
							}
							$strpersonknowformovies.=f_linkhtml($strmovieurl,$strmovietitleyear);
						}
					}
					
					//echo "<br />".$strpersonprofilepath;
					//echo "<br />".$strpersonname;
					//echo "<br /><strong><a href=\"".$strpersonurl."\">$strpersonname</a></strong>";
					
					if ($strpersonprofilepath=="") {
						$strpersonprofilepath="";
					}
					
					echo "<tr>";
					echo "<td valign=\"top\">".f_linkopen($strpersonurl)."<img src=\"".f_getpersonprofilepicture($strpersonprofilepath,1)."\" alt=\"".$strpersonname."\" title=\"".$strpersonname."\" width=\"64\" height=\"64\" style=\"background-color: white;\" />".f_linkclose($strpersonurl)."</td>";
					echo "<td valign=\"top\"><strong>".f_linkhtml($strpersonurl,$strpersonname)."</strong>";
					//Hook index.row.badge: marks added by the plugins beside the name
					echo f_pluginhtml("index.row.badge",array("type"=>"person","id"=>$lngpersonid,"index"=>"search"));
					echo "<br />$strpersonknownfordepartment - $strpersonknowformovies</td>";
					echo "</tr>";
				}
				$lngpage++;
				if ($lngpage>$lngpagecount) {
					//End of list
					$intencore=false;
					echo "</table>";
				}
			} else {
				//No result
				echo "<h2>".get_movie_string('lib_search_result')." ".get_movie_string('lib_person_item_none')."</h2>";
				$intencore=false;
			}
		}
		if ($interror) {
			$strmessage=$jsonsearchperson['status_message'];
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	} else {
		//search URL parameter not set
		/*
		$strmessage="personid URL parameter not set";
		f_headerdisplay($strmessage);
		echo "<h1>".$strmessage."</h1>";
		*/
	}
	
	echo "<h1>".get_movie_string('lib_search_examples')."</h1>";
	echo f_searchlink("Justine Triet");
	echo f_searchlink("Pierre Niney");
	echo f_searchlink("Orson Welles");
	
	//Hook page.beforefooter: blocks of the plugins at the end of the page
	echo f_pluginhtml("page.beforefooter",array("page"=>"person-search"));
	
	f_footerdisplay();
}

?>
