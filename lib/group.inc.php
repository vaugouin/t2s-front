<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time', -1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/api-list-pagination.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");
include_once(__DIR__."/api-work-blocks.inc.php");
include_once(__DIR__."/api-list-pagination.inc.php");

if (!function_exists('f_groupworkmembershtml')) {
	function f_groupworkmembershtml($arrmembers) {
		//Purpose: Names of the members of the group credited on a work, each linked to its sheet,
		//         so the sheet shows who is behind MEMBER_COUNT
		//Params:  $arrmembers: the members of the row, as the API lists them (ID_PERSON, PERSON_NAME)
		//Returns: HTML of the linked names, comma separated
		$arrlinks=array();
		foreach ((is_array($arrmembers) ? $arrmembers : array()) as $arrmember) {
			$arrlinks[]="<a href=\"person.php?personid=".(int)($arrmember['ID_PERSON'] ?? 0)."\">".f_htmlspecialchars((string)($arrmember['PERSON_NAME'] ?? ''))."</a>";
		}
		return implode(", ", $arrlinks);
	}
}

if (!function_exists('f_groupworkcaption')) {
	function f_groupworkcaption($lngmembercount, $lngpersoncount, $intgroupcredited, $strmembershtml) {
		//Purpose: The small caption under a work of the group: "5 members out of 6", the marker of a
		//         work on which the group itself is credited, then the names of the credited members.
		//         It travels in the overview argument of f_movielistdisplay / f_serielistdisplay,
		//         which echo it as HTML: every piece is escaped here.
		//Returns: The HTML of the caption
		$strcaption=f_htmlspecialchars(sprintf(get_movie_string($lngmembercount==1 ? 'lib_groupwork_member_of' : 'lib_groupwork_members_of'), $lngmembercount, $lngpersoncount));
		if ($intgroupcredited) {
			$strcaption.=" · <strong title=\"".f_htmlattr(get_movie_string('lib_groupwork_group_credited'))."\">&#9733; ".f_htmlspecialchars(get_movie_string('lib_groupwork_group_credited'))."</strong>";
		}
		if ($strmembershtml!="") {
			$strcaption.="<br /><small>".f_htmlspecialchars(get_movie_string('lib_groupwork_credited_members')).": ".$strmembershtml."</small>";
		}
		return $strcaption;
	}
}

if (!function_exists('f_groupworkpaginationhtml')) {
	function f_groupworkpaginationhtml($lnggroupid, $strworktype, $arrpageinfo, $lngmoviepage, $lngseriepage) {
		//Purpose: Previous / next links of one of the two lists of works (same shape as the source-work
		//         sheet: each link carries the other list's current page)
		//Returns: The HTML of the navigation, or "" when the list has a single page
		$lngtotalpages=max(1, (int)($arrpageinfo["total_pages"] ?? 1));
		if ($lngtotalpages<=1) {
			return "";
		}
		$lngpage=max(1, (int)($arrpageinfo["page"] ?? 1));
		$stranchor=($strworktype==="serie" ? "group-series" : "group-movies");
		$strhtml="<nav class=\"work-property-pagination\">";
		$strhtml.="<p>".f_htmlspecialchars(sprintf(get_movie_string('lib_provider_pagination_summary'),
			(int)$arrpageinfo["first_row"], (int)$arrpageinfo["last_row"], (int)$arrpageinfo["total_rows"], $lngpage, $lngtotalpages))."</p><p>";
		foreach (array(-1, 1) as $lngstep) {
			$lngtarget=$lngpage+$lngstep;
			if ($lngtarget<1 || $lngtarget>$lngtotalpages) {
				continue;
			}
			$strurl="group.php?groupid=".(int)$lnggroupid;
			$strurl.="&movie_page=".($strworktype==="movie" ? $lngtarget : (int)$lngmoviepage);
			$strurl.="&serie_page=".($strworktype==="serie" ? $lngtarget : (int)$lngseriepage);
			$strurl.="#".$stranchor;
			if ($lngstep>0 && $lngpage>1) {
				$strhtml.=" · ";
			}
			$strhtml.="<a rel=\"".($lngstep<0 ? "prev" : "next")."\" href=\"".f_htmlattr($strurl)."\">".f_htmlspecialchars(get_movie_string($lngstep<0 ? 'lib_provider_pagination_previous' : 'lib_provider_pagination_next'))."</a>";
		}
		$strhtml.="</p></nav>";
		return $strhtml;
	}
}

{
	$lnggroupid=f_apirequestlong("groupid");
	$inthttpcode=404;
	$intfound=false;

	if ($lnggroupid>0) {
		//The record and its three lists come in one call, asked in English with the French columns
		//kept: the name and the persons are the stored ones, the title of a work follows the
		//language of the page. Each list comes one page of 50 rows at a time, the page of the sheet
		//(see lib/api-list-pagination.inc.php).
		$strapipath="/groups/".$lnggroupid;
		$arrapiquery=array("ui_language"=>"en","fr_columns"=>"keep","rows_per_page"=>T2S_API_LIST_ROWS_PER_PAGE);
		$rstemp=f_apiget($strapipath,$arrapiquery,$inthttpcode,$strapierror);
		if (is_array($rstemp)) {
			$intfound=true;
			$strgroupname=isset($rstemp['GROUP_NAME']) ? $rstemp['GROUP_NAME'] : '';
			$strgroupsource=isset($rstemp['GROUP_SOURCE']) ? $rstemp['GROUP_SOURCE'] : '';
			$strgrouptype=isset($rstemp['GROUP_TYPE']) ? $rstemp['GROUP_TYPE'] : '';
			$strgroupwikidataid=isset($rstemp['ID_WIKIDATA']) ? trim($rstemp['ID_WIKIDATA']) : '';
			$strgroupprofilepath=isset($rstemp['PROFILE_PATH']) ? $rstemp['PROFILE_PATH'] : '';
			$strgroupwikipediapath=isset($rstemp['WIKIPEDIA_IMAGE_PATH']) ? $rstemp['WIKIPEDIA_IMAGE_PATH'] : '';
			$strgroupoverview=isset($rstemp['OVERVIEW']) ? $rstemp['OVERVIEW'] : '';
			$lnggrouppersoncount=f_stringtolong($rstemp['PERSON_COUNT'] ?? 0);
			$strgroupdatcreat=trim((string)($rstemp['DAT_CREAT'] ?? ''));
		}

		if ($intfound) {
			f_headerdisplay($strgroupname,"",f_socialwikidataentity($strgroupname,$strgroupoverview,$strgroupwikipediapath,$strgroupprofilepath));
			echo "<h1>".f_htmlspecialchars($strgroupname)."</h1>";

			if ($strgroupwikipediapath!="") {
				echo "<p><img src=\"".f_htmlattr($strgroupwikipediapath)."\" alt=\"".f_htmlattr($strgroupname)."\" title=\"".f_htmlattr($strgroupname)."\" style=\"background-color: white; max-width: 100%; height: auto;\" /></p>";
			}
			if ($strgroupprofilepath!="") {
				echo "<p><img src=\"".f_htmlattr(f_getpersonprofilepicture($strgroupprofilepath))."\" alt=\"".f_htmlattr($strgroupname)."\" title=\"".f_htmlattr($strgroupname)."\" style=\"background-color: white;\" /></p>";
			}

			f_moviesectionreset(array("info","overview","persons","group-movies","group-series","wikidata","wikipedia"));
			ob_start();
			echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
			if ($strgroupwikidataid!="") {
				echo "<p><strong>".get_movie_string('lib_movie_id_wikidata').":</strong> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strgroupwikidataid)."\" target=\"_blank\" rel=\"noreferrer\">".f_htmlspecialchars($strgroupwikidataid)."</a> <a href=\"".f_htmlattr("https://www.wikidata.org/wiki/".$strgroupwikidataid)."\" target=\"_blank\" rel=\"noreferrer\"><img src=\"/images/Wikidata-logo.svg.png\" width=\"28\" height=\"16\" alt=\"Wikidata\" title=\"Wikidata\"></a></p>";
			}

			if ($strgroupsource!="") {
				echo "<p><strong>Source:</strong> ".f_htmlspecialchars($strgroupsource)."</p>";
			}
			if ($strgrouptype!="") {
				echo "<p><strong>Type:</strong> ".f_htmlspecialchars($strgrouptype)."</p>";
			}
			if ($strgroupoverview!="") {
				echo f_moviesectionopen("overview","📝",get_movie_string('lib_collection_overview'),1);
				echo "<p>".nl2br(f_htmlspecialchars($strgroupoverview))."</p>";
			}
			if ($strgroupwikidataid!="") {
				//The class of the record and its statements, then its article: two calls, in the
				//language of the page.
				$arrwikidata=f_apiget("/wikidata/".$strgroupwikidataid,array("ui_language"=>$struilang));
				echo f_moviesectionopen("wikidata","🧬",get_movie_string('lib_wikidata_section'));
				$strpropertyurl=f_privatepageurl("property",array("propertyid"=>"P31"));
				echo f_workpropertylabelline(f_linkhtml($strpropertyurl,get_movie_string('lib_wikidata_type')),f_apiwikidatatypelabel($arrwikidata));
				echo f_apiwikidatablock($arrwikidata,$struilang,", ");

				echo f_moviesectionopen("wikipedia","📖",get_movie_string('lib_wikipedia_section'));
				echo f_apiwikipediablock(f_apiget("/wikipedia/".$strgroupwikidataid,array("ui_language"=>$struilang)),$struilang,f_apiwikipediastrings());
			}

			$lngpersoncount=f_apicollectiontotal($rstemp,"persons");
			$arrlistpersons=f_apilistpage($strapipath,$arrapiquery,"persons",$rstemp,"person_page","group.php",array("groupid"=>$lnggroupid),"persons");
			echo f_moviesectionopen("persons","👥",get_movie_string('lib_persons_section').": ".$arrlistpersons["total"]." ".get_movie_string('lib_person_item'),1);
			echo $arrlistpersons["nav"];
			echo "<table>";
			foreach ($arrlistpersons["rows"] as $rstempperson) {
				f_personlistdisplay($rstempperson['ID_PERSON'] ?? 0,(string)($rstempperson['PERSON_NAME'] ?? ''),(string)($rstempperson['BIOGRAPHY'] ?? ''),(string)($rstempperson['BIRTHDAY'] ?? ''),(string)($rstempperson['DEATHDAY'] ?? ''),(string)($rstempperson['ID_IMDB'] ?? ''),(string)($rstempperson['PROFILE_PATH'] ?? ''),3);
			}
			echo "</table>";
			echo $arrlistpersons["nav"];

			// Les oeuvres du groupe, calculees par le process 74 de tmdb-movie-preprocess
			// (T2S_GROUP_WORK) dans T_WC_T2S_GROUP_MOVIE et T_WC_T2S_GROUP_SERIE.
			// Seules les oeuvres rattachees sont stockees : une liste vide ne dit donc pas a elle seule si
			// le calcul a eu lieu, d'ou la lecture de la telemetrie du process. Les tables peuvent manquer
			// (front tire avant le DDL) : la fiche se contente alors d'une note en mode prive.
			if ($lnggrouppersoncount<=0) {
				$lnggrouppersoncount=$lngpersoncount;
			}
			//State of the computation of the works, as the API reports it: whether each table is
			//deployed, the last start and end of the process, and whether any group has a work.
			$arrgroupworksprocess=(isset($rstemp['works_process']) && is_array($rstemp['works_process'])) ? $rstemp['works_process'] : array();
			$intgroupworkmovieavailable=!empty($arrgroupworksprocess['movies_available']);
			$intgroupworkserieavailable=!empty($arrgroupworksprocess['series_available']);
			if (!$intgroupworkmovieavailable && !$intgroupworkserieavailable) {
				//Hook entity.notice: service messages of the plugins, in a works section of their own
				$strgroupworknotice=f_pluginhtml("entity.notice",array("type"=>"group","id"=>$lnggroupid,"notice"=>"works-unavailable"));
				if ($strgroupworknotice!="") {
					echo f_moviesectionopen("group-movies","🎬",get_movie_string('lib_groupwork_movies')." · ".get_movie_string('lib_groupwork_series'),1);
					echo $strgroupworknotice;
				}
			} else {
				$lnggroupworkrowsperpage=T2S_API_LIST_ROWS_PER_PAGE;
				$lngmoviepage=max(1, f_apirequestlong("movie_page"));
				$lngseriepage=max(1, f_apirequestlong("serie_page"));

				$lngmoviecount=($intgroupworkmovieavailable ? f_apicollectiontotal($rstemp,"movies") : 0);
				$arrmoviepageinfo=f_workpropertypaginationinfo($lngmoviepage, $lnggroupworkrowsperpage, $lngmoviecount);
				$lngmoviepage=$arrmoviepageinfo["page"];

				$lngseriecount=($intgroupworkserieavailable ? f_apicollectiontotal($rstemp,"series") : 0);
				$arrseriepageinfo=f_workpropertypaginationinfo($lngseriepage, $lnggroupworkrowsperpage, $lngseriecount);
				$lngseriepage=$arrseriepageinfo["page"];

				// Etat du calcul : "jamais calcule" (aucune trace du process 74, ou groupe cree apres
				// sa derniere fin), "en cours" (debut sans fin), "calcule, aucune oeuvre".
				$arrgroupworkstate=array("start"=>trim((string)($arrgroupworksprocess['started_at'] ?? '')), "end"=>trim((string)($arrgroupworksprocess['ended_at'] ?? '')), "anyrows"=>!empty($arrgroupworksprocess['any_rows']));
				$strgroupworkend=$arrgroupworkstate["end"];
				//Hook entity.notice: service messages of the plugins, printed at the top of the first works section
				$strgroupworknotice=f_pluginhtml("entity.notice",array("type"=>"group","id"=>$lnggroupid,"notice"=>"works-computed","date"=>$strgroupworkend));
				if ($lngmoviecount==0 && $lngseriecount==0) {
					echo f_moviesectionopen("group-movies","🎬",get_movie_string('lib_groupwork_movies')." · ".get_movie_string('lib_groupwork_series').": 0",1);
					echo $strgroupworknotice;
					if ($strgroupworkend=="" && !$arrgroupworkstate["anyrows"]) {
						$strgroupworkmessage=($arrgroupworkstate["start"]!="" ? 'lib_groupwork_running' : 'lib_groupwork_never_computed');
					} elseif ($strgroupworkend!="" && $arrgroupworkstate["start"]>$strgroupworkend) {
						$strgroupworkmessage='lib_groupwork_running';
					} elseif ($strgroupworkend!="" && $strgroupdatcreat!="" && $strgroupdatcreat>substr($strgroupworkend,0,10)) {
						$strgroupworkmessage='lib_groupwork_never_computed';
					} else {
						$strgroupworkmessage='lib_groupwork_none';
					}
					echo "<p><em>".f_htmlspecialchars(get_movie_string($strgroupworkmessage))."</em></p>";
				} else {
					foreach (array("movie", "serie") as $strworktype) {
						$intismovie=($strworktype==="movie");
						if (!($intismovie ? $intgroupworkmovieavailable : $intgroupworkserieavailable)) {
							continue;
						}
						$lngworkcount=($intismovie ? $lngmoviecount : $lngseriecount);
						$arrpageinfo=($intismovie ? $arrmoviepageinfo : $arrseriepageinfo);
						//The section id is the anchor of the pagination links
						echo f_moviesectionopen(($intismovie ? "group-movies" : "group-series"),($intismovie ? "🎬" : "📺"),get_movie_string($intismovie ? 'lib_groupwork_movies' : 'lib_groupwork_series').": ".$lngworkcount,1);
						echo $strgroupworknotice;
						$strgroupworknotice="";
						if ($lngworkcount==0) {
							continue;
						}
						//The rows of this page of the sheet: page 1 came with the record, another is read alone
						$strworkcollection=($intismovie ? "movies" : "series");
						$lngworkpage=(int)$arrpageinfo["page"];
						if ($lngworkpage>1) {
							$arrapiworks=f_apicollectionpage($strapipath,$arrapiquery,$strworkcollection,$lngworkpage,$lnggroupworkrowsperpage,$lngworkpagetotal);
						} else {
							$arrapiworks=(isset($rstemp[$strworkcollection]) && is_array($rstemp[$strworkcollection])) ? array_slice($rstemp[$strworkcollection],0,$lnggroupworkrowsperpage) : array();
						}
						$arrworkrows=array();
						$arrcreditedmembers=array();
						foreach ($arrapiworks as $arrapiwork) {
							$lngworkid=(int)($arrapiwork[$intismovie ? 'ID_MOVIE' : 'ID_SERIE'] ?? 0);
							$arrworkrows[]=array(
								"ID_WORK"=>$lngworkid,
								"WORK_TITLE"=>$arrapiwork[$intismovie ? 'MOVIE_TITLE' : 'SERIE_TITLE'] ?? '',
								"WORK_TITLE_FR"=>$arrapiwork[$intismovie ? 'MOVIE_TITLE_FR' : 'SERIE_TITLE_FR'] ?? '',
								"DAT_START"=>(string)($arrapiwork[$intismovie ? 'DAT_RELEASE' : 'DAT_FIRST_AIR'] ?? ''),
								"DAT_END"=>($intismovie ? '' : (string)($arrapiwork['DAT_LAST_AIR'] ?? '')),
								"ID_IMDB"=>(string)($arrapiwork['ID_IMDB'] ?? ''),
								"IMDB_RATING"=>$arrapiwork['IMDB_RATING'] ?? '',
								"IMDB_VOTES"=>$arrapiwork['IMDB_VOTES'] ?? 0,
								"POSTER_PATH"=>(string)($arrapiwork['POSTER_PATH'] ?? ''),
								"MEMBER_COUNT"=>$arrapiwork['MEMBER_COUNT'] ?? 0,
								"IS_GROUP_CREDITED"=>$arrapiwork['IS_GROUP_CREDITED'] ?? 0,
							);
							$arrcreditedmembers[$lngworkid]=f_groupworkmembershtml($arrapiwork['members'] ?? array());
						}
						echo "<table>";
						foreach ($arrworkrows as $rstempwork) {
							$lngworkid=(int)$rstempwork['ID_WORK'];
							// Le titre suit la langue de l'interface, comme sur la fiche d'une oeuvre source
							$strworktitle=trim((string)($rstempwork['WORK_TITLE'] ?? ''));
							$strworktitlefr=trim((string)($rstempwork['WORK_TITLE_FR'] ?? ''));
							if ($struilang!="en" && $strworktitlefr!="") {
								$strworktitle=$strworktitlefr;
							}
							$strcaption=f_groupworkcaption((int)($rstempwork['MEMBER_COUNT'] ?? 0), $lnggrouppersoncount, (int)($rstempwork['IS_GROUP_CREDITED'] ?? 0)==1, $arrcreditedmembers[$lngworkid] ?? "");
							if ($intismovie) {
								f_movielistdisplay($lngworkid,$strworktitle,$strworktitle,"",$rstempwork['DAT_START'],$rstempwork['ID_IMDB'],$rstempwork['IMDB_RATING'],$strcaption,$rstempwork['POSTER_PATH'],"",3,0,"float",$rstempwork['IMDB_VOTES']);
							} else {
								f_serielistdisplay($lngworkid,$strworktitle,$strworktitle,"",$rstempwork['DAT_START'],$rstempwork['DAT_END'],$rstempwork['ID_IMDB'],$rstempwork['IMDB_RATING'],$strcaption,$rstempwork['POSTER_PATH'],"",3,0,"float",$rstempwork['IMDB_VOTES']);
							}
						}
						echo "</table>";
						echo f_groupworkpaginationhtml($lnggroupid, $strworktype, $arrpageinfo, $lngmoviepage, $lngseriepage);
					}
				}
			}
			echo f_moviesectionclose();
			//The songs this group performs according to Wikidata, then the movies and series that use them
			echo f_moviesectionwrap("songs","🎵",f_apisongssection($rstemp,"songs","performer"));
			ob_start();
			f_apisongworkcards($rstemp,"song_movies","movie");
			echo f_moviesectionwrap("song-movies","🎬",ob_get_clean());
			ob_start();
			f_apisongworkcards($rstemp,"song_series","serie");
			echo f_moviesectionwrap("song-series","📺",ob_get_clean());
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
			f_headerdisplay("Group Not Found");
			echo "<h1>Group not found.</h1>";
		}
	} else {
		f_headerdisplay("Invalid ID");
		echo "<h1>Invalid group ID.</h1>";
	}
}
?>
