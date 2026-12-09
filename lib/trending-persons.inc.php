<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//TMDb is the source of this page; the API says which of its rows have a page here (no
//database connection is opened for it).
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");

{
	f_headerdisplay(get_movie_string('lib_trending_persons'));
	echo "<h1>".get_movie_string('lib_trending_persons')."</h1>";
	if (1) {
		//We begin with the result first page
		$lngpage=1;
		//We assume there is some content for this result to enter into the loop
		$intencore=true;
		//We assume there is no error
		$interror=false;
		$lngdisplayorder=0;
		//Track person IDs already displayed so the TMDb API returning the same person on several pages does not produce duplicates
		$arrseenpersonids=array();
		while ($intencore) {
			//Search persons from the TMDb API
			$strtmdbapisearchpersonurl="3/trending/person/day?language=".$struilang."&page=".$lngpage;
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
					echo "<table>";
				}
				//Which of these persons have a page: the others are shown without a link
				$arrlistpagefilter=f_apitmdblookup(array("persons"=>array_column($jsonsearchperson["results"],"id")));
				foreach ($jsonsearchperson["results"] as $onekey => $onecontent) {
					$lngpersonid=$onecontent['id'];
					//Skip a person already displayed on an earlier page (TMDb trending can repeat entries across pages)
					if (isset($arrseenpersonids[$lngpersonid])) {
						continue;
					}
					$arrseenpersonids[$lngpersonid]=true;
					$strpersonname=$onecontent['name'];
					$strpersonprofilepath=trim($onecontent['profile_path']);
					//IMDb id, biography and dates from the read-model, for the persons that have a page
					$arrpersonknown=$arrlistpagefilter["persons"][(string)$lngpersonid] ?? array();
					$strpersonidimdb=(string)($arrpersonknown["ID_IMDB"] ?? "");
					$strpersonbiography=(string)($arrpersonknown["BIOGRAPHY"] ?? "");
					$strpersonbirthday=(string)($arrpersonknown["BIRTHDAY"] ?? "");
					$strpersondeathday=(string)($arrpersonknown["DEATHDAY"] ?? "");

					$lngdisplayorder++;
					f_personlistdisplay($lngpersonid,$strpersonname,$strpersonbiography,$strpersonbirthday,$strpersondeathday,$strpersonidimdb,$strpersonprofilepath,3);
				}
				$lngpage++;
				if ($lngpage>10) {
					//End of list
					$intencore=false;
					echo "</table>";
				}
			} else {
				//No result
				$intencore=false;
			}
		}
		if ($interror) {
			$strmessage=$jsonsearchperson['status_message'];
			f_headerdisplay($strmessage);
			echo "<h1>".$strmessage."</h1>";
		}
	}
	//Hook page.beforefooter: blocks of the plugins at the end of the page
	echo f_pluginhtml("page.beforefooter",array("page"=>"trending-persons"));
	f_footerdisplay();
}

?>
