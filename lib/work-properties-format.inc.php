<?php

/**
 * Side-effect-free formatting helpers for work properties.
 *
 * This file deliberately opens no database connection so its behavior can be
 * characterized by test/work-properties-format-test.php.
 */

function f_workpropertyescape($strvalue) {
	return htmlspecialchars((string)$strvalue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

if (!function_exists('f_workpropertypipelist')) {
	//Purpose: a list column stored with pipes ("|dolby|dts|") as readable text ("dolby, dts")
	//Params: $strvalue the stored value
	//Returns: the values joined by a comma and a space, "" when there is none
	function f_workpropertypipelist($strvalue) {
		$arrvalues=array();
		foreach (explode("|",(string)$strvalue) as $strpart) {
			$strpart=trim($strpart);
			if ($strpart!=="" && !in_array($strpart,$arrvalues,true)) {
				$arrvalues[]=$strpart;
			}
		}
		return implode(", ",$arrvalues);
	}
}

if (!function_exists('f_workpropertylabelline')) {
	//Purpose: one "<p><strong>Label:</strong> value</p>" line, nothing when the value is empty,
	//	so a record never shows a label followed by nothing
	//Params: $strlabel the label (already HTML); $strvaluehtml the value (already HTML)
	//Returns: the HTML of the line, "" when the value is empty
	function f_workpropertylabelline($strlabel,$strvaluehtml) {
		if (trim(strip_tags((string)$strvaluehtml))==="") {
			return "";
		}
		return "<p><strong>".$strlabel.":</strong> ".$strvaluehtml."</p>";
	}
}

if (!function_exists('f_workpropertyhaspagedetails')) {
	//Purpose: whether the API sent the page details of a record (page_details=1): an API
	//	that predates them answers the record alone, and the blocks drawn from them must then
	//	say the information is unavailable rather than that there is none
	//Params: $arrrecord the record read from the API
	//Returns: true when the page details are present
	function f_workpropertyhaspagedetails($arrrecord) {
		return is_array($arrrecord) && array_key_exists("watch_country",$arrrecord);
	}
}

function f_workpropertycountrycode($strvalue) {
	$strcountrycode=strtoupper(trim((string)$strvalue));
	if (!preg_match('/^[A-Z]{2}$/', $strcountrycode)) {
		return "";
	}
	return $strcountrycode;
}

function f_workpropertysnapshotstate($strcompletionmarker, $lngrowcount) {
	if (trim((string)$strcompletionmarker)==="") {
		return "unknown";
	}
	return ((int)$lngrowcount>0?"data":"empty");
}

function f_workpropertywatchmodes() {
	return array("flatrate", "free", "ads", "rent", "buy");
}

function f_workpropertywatchprovidergroups($arrrows) {
	$arrgroups=array();
	foreach (f_workpropertywatchmodes() as $strmode) {
		$arrgroups[$strmode]=array();
	}
	foreach ((array)$arrrows as $arrrow) {
		$strmode=strtolower(trim((string)($arrrow["MONETIZATION_TYPE"] ?? "")));
		if (!array_key_exists($strmode, $arrgroups)) {
			continue;
		}
		$arrgroups[$strmode][]=$arrrow;
	}
	return $arrgroups;
}

function f_workpropertywatchprovidershtml($arrrows, $arrmodelabels,
		$strimagebaseurl, $strproviderfallback, $strwatchcountry="") {
	$arrgroups=f_workpropertywatchprovidergroups($arrrows);
	$strwatchcountry=f_workpropertycountrycode($strwatchcountry);
	$strhtml="<div class=\"work-property-provider-groups\">";
	foreach ($arrgroups as $strmode=>$arrproviders) {
		if (count($arrproviders)==0) {
			continue;
		}
		$strmodelabel=$arrmodelabels[$strmode] ?? $strmode;
		$strhtml.="<section class=\"work-property-provider-group\">";
		$strhtml.="<h3>".f_workpropertyescape($strmodelabel)."</h3>";
		$strhtml.="<ul style=\"display:flex;flex-wrap:wrap;gap:10px;list-style:none;padding:0;\">";
		foreach ($arrproviders as $arrprovider) {
			$lngproviderid=(int)($arrprovider["ID_PROVIDER"] ?? 0);
			$strprovidername=trim((string)($arrprovider["PROVIDER_NAME"] ?? ""));
			if ($strprovidername=="") {
				$strprovidername=trim((string)$strproviderfallback)." #".$lngproviderid;
			}
			$strlogopath=trim((string)($arrprovider["LOGO_PATH"] ?? ""));
			$strhtml.="<li style=\"min-width:150px;max-width:240px;\">";
			if ($lngproviderid>0) {
				$strproviderurl="provider.php?providerid=".$lngproviderid;
				if ($strwatchcountry!="") {
					$strproviderurl.="&watch_country=".rawurlencode($strwatchcountry);
				}
				$strhtml.="<a href=\"".f_workpropertyescape($strproviderurl).
					"\" style=\"display:flex;align-items:center;gap:8px;\">";
			} else {
				$strhtml.="<span style=\"display:flex;align-items:center;gap:8px;\">";
			}
			if ($strlogopath!="") {
				$strhtml.="<img loading=\"lazy\" decoding=\"async\" src=\"".
					f_workpropertyescape(rtrim((string)$strimagebaseurl, "/")."/".ltrim($strlogopath, "/")).
					"\" alt=\"".f_workpropertyescape($strprovidername).
					"\" width=\"92\" style=\"max-width:92px;max-height:48px;object-fit:contain;background:#fff;padding:4px;border-radius:4px;\">";
			}
			$strhtml.="<span>".f_workpropertyescape($strprovidername)."</span>";
			$strhtml.=($lngproviderid>0?"</a>":"</span>")."</li>";
		}
		$strhtml.="</ul></section>";
	}
	$strhtml.="</div>";
	return $strhtml;
}

function f_workpropertyprovidermodes($strmodes, $arrmodelabels) {
	$arrlabels=array();
	foreach (explode(",", (string)$strmodes) as $strmode) {
		$strmode=strtolower(trim($strmode));
		if ($strmode!="" && isset($arrmodelabels[$strmode])) {
			$arrlabels[]=$arrmodelabels[$strmode];
		}
	}
	return array_values(array_unique($arrlabels));
}

function f_workpropertyproviderworkshtml($arrrows, $strworktype, $arrmodelabels,
		$strimagebaseurl, $stremptylabel, $strwatchcountry="") {
	if (count((array)$arrrows)===0) {
		return "<p>".f_workpropertyescape($stremptylabel)."</p>";
	}
	$strwatchcountry=f_workpropertycountrycode($strwatchcountry);
	$stridparameter=($strworktype==="serie"?"serieid":"movieid");
	$strpage=($strworktype==="serie"?"serie.php":"movie.php");
	$strhtml="<ul style=\"display:flex;flex-wrap:wrap;gap:16px;list-style:none;padding:0;\">";
	foreach ((array)$arrrows as $arrrow) {
		$lngworkid=(int)($arrrow["ID_WORK"] ?? 0);
		$strtitle=trim((string)($arrrow["WORK_TITLE"] ?? ""));
		if ($strtitle==="") {
			$strtitle="#".$lngworkid;
		}
		$strposterpath=trim((string)($arrrow["POSTER_PATH"] ?? ""));
		$strdate=trim((string)($arrrow["WORK_DATE"] ?? ""));
		if (strlen($strdate)>=4) {
			$strdate=substr($strdate, 0, 4);
		}
		$arrmodes=f_workpropertyprovidermodes($arrrow["MONETIZATION_TYPES"] ?? "", $arrmodelabels);
		$strworkurl=$strpage."?".$stridparameter."=".$lngworkid;
		if ($strwatchcountry!=="") {
			$strworkurl.="&watch_country=".rawurlencode($strwatchcountry);
		}
		$strhtml.="<li style=\"width:154px;\"><a href=\"".
			f_workpropertyescape($strworkurl)."\">";
		if ($strposterpath!="") {
			$strhtml.="<img loading=\"lazy\" decoding=\"async\" src=\"".
				f_workpropertyescape(rtrim((string)$strimagebaseurl, "/")."/".ltrim($strposterpath, "/")).
				"\" alt=\"".f_workpropertyescape($strtitle)."\" width=\"154\" style=\"display:block;\">";
		}
		$strhtml.="<strong>".f_workpropertyescape($strtitle)."</strong></a>";
		if ($strdate!="") {
			$strhtml.=" <span>(".f_workpropertyescape($strdate).")</span>";
		}
		if (count($arrmodes)>0) {
			$strhtml.="<br><small>".f_workpropertyescape(implode(" · ", $arrmodes))."</small>";
		}
		$strhtml.="</li>";
	}
	$strhtml.="</ul>";
	return $strhtml;
}

function f_workpropertypaginationinfo($lngpage, $lngrowsperpage, $lngtotalrows) {
	$lngpage=max(1, (int)$lngpage);
	$lngrowsperpage=(int)$lngrowsperpage;
	if ($lngrowsperpage<=0) {
		$lngrowsperpage=50;
	}
	$lngtotalrows=max(0, (int)$lngtotalrows);
	$lngtotalpages=max(1, (int)ceil($lngtotalrows/$lngrowsperpage));
	$lngpage=min($lngpage, $lngtotalpages);
	$lngoffset=($lngpage-1)*$lngrowsperpage;
	return array(
		"page"=>$lngpage,
		"rows_per_page"=>$lngrowsperpage,
		"total_rows"=>$lngtotalrows,
		"total_pages"=>$lngtotalpages,
		"offset"=>$lngoffset,
		"first_row"=>($lngtotalrows>0?$lngoffset+1:0),
		"last_row"=>($lngtotalrows>0?min($lngoffset+$lngrowsperpage, $lngtotalrows):0)
	);
}

function f_workpropertyproviderpaginationurl($lngproviderid, $strwatchcountry,
		$lngmoviepage, $lngseriepage, $stranchor) {
	$lngproviderid=max(0, (int)$lngproviderid);
	$strwatchcountry=f_workpropertycountrycode($strwatchcountry);
	$lngmoviepage=max(1, (int)$lngmoviepage);
	$lngseriepage=max(1, (int)$lngseriepage);
	$stranchor=preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$stranchor);
	$strurl="provider.php?providerid=".$lngproviderid;
	if ($strwatchcountry!=="") {
		$strurl.="&watch_country=".rawurlencode($strwatchcountry);
	}
	$strurl.="&movie_page=".$lngmoviepage."&serie_page=".$lngseriepage;
	if ($stranchor!=="") {
		$strurl.="#".$stranchor;
	}
	return $strurl;
}

function f_workpropertyproviderpaginationhtml($lngproviderid, $strwatchcountry,
		$strworktype, $arrpageinfo, $lngmoviepage, $lngseriepage, $arrlabels) {
	$lngtotalrows=(int)($arrpageinfo["total_rows"] ?? 0);
	if ($lngtotalrows<=0) {
		return "";
	}
	$lngpage=max(1, (int)($arrpageinfo["page"] ?? 1));
	$lngtotalpages=max(1, (int)($arrpageinfo["total_pages"] ?? 1));
	$lngfirstrow=max(1, (int)($arrpageinfo["first_row"] ?? 1));
	$lnglastrow=max($lngfirstrow, (int)($arrpageinfo["last_row"] ?? $lngfirstrow));
	$strpageparameter=($strworktype==="serie"?"serie":"movie");
	$stranchor="provider-".($strworktype==="serie"?"series":"movies");
	$strarialabel=(string)($arrlabels["aria"] ?? "Pagination");
	$strsummarytemplate=(string)($arrlabels["summary"] ?? "Showing %1\$d-%2\$d of %3\$d, page %4\$d of %5\$d");
	$strhtml="<nav aria-label=\"".f_workpropertyescape($strarialabel)."\" class=\"work-property-pagination\">";
	$strhtml.="<p>".f_workpropertyescape(sprintf(
		$strsummarytemplate, $lngfirstrow, $lnglastrow, $lngtotalrows, $lngpage, $lngtotalpages))."</p>";
	if ($lngtotalpages>1) {
		$strhtml.="<p>";
		if ($lngpage>1) {
			$lngpreviouspage=$lngpage-1;
			$strpreviousurl=f_workpropertyproviderpaginationurl(
				$lngproviderid, $strwatchcountry,
				($strpageparameter==="movie"?$lngpreviouspage:$lngmoviepage),
				($strpageparameter==="serie"?$lngpreviouspage:$lngseriepage),
				$stranchor
			);
			$strhtml.="<a rel=\"prev\" href=\"".f_workpropertyescape($strpreviousurl)."\">".
				f_workpropertyescape($arrlabels["previous"] ?? "Previous")."</a>";
		}
		if ($lngpage>1 && $lngpage<$lngtotalpages) {
			$strhtml.=" · ";
		}
		if ($lngpage<$lngtotalpages) {
			$lngnextpage=$lngpage+1;
			$strnexturl=f_workpropertyproviderpaginationurl(
				$lngproviderid, $strwatchcountry,
				($strpageparameter==="movie"?$lngnextpage:$lngmoviepage),
				($strpageparameter==="serie"?$lngnextpage:$lngseriepage),
				$stranchor
			);
			$strhtml.="<a rel=\"next\" href=\"".f_workpropertyescape($strnexturl)."\">".
				f_workpropertyescape($arrlabels["next"] ?? "Next")."</a>";
		}
		$strhtml.="</p>";
	}
	$strhtml.="</nav>";
	return $strhtml;
}

function f_adaptationspaginationurl($strhostpage, $lnghostid, $lngmoviepage, $lngseriepage, $stranchor) {
	//Purpose: One page link of an "adapted from this work" list on a movie / serie sheet. The two
	//         lists page independently, so each link carries the other list's current page, like the
	//         source-work sheet it replaces for a film or series source work.
	//Returns: The URL (movie.php?movieid=... or serie.php?serieid=...), with adapt_movie_page /
	//         adapt_serie_page and the anchor
	$strhostpage=($strhostpage==="serie"?"serie":"movie");
	$strparam=($strhostpage==="serie"?"serieid":"movieid");
	$lnghostid=max(0, (int)$lnghostid);
	$lngmoviepage=max(1, (int)$lngmoviepage);
	$lngseriepage=max(1, (int)$lngseriepage);
	$stranchor=preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$stranchor);
	$strurl=$strhostpage.".php?".$strparam."=".$lnghostid;
	$strurl.="&adapt_movie_page=".$lngmoviepage."&adapt_serie_page=".$lngseriepage;
	if ($stranchor!=="") {
		$strurl.="#".$stranchor;
	}
	return $strurl;
}

function f_adaptationspaginationhtml($strhostpage, $lnghostid, $strworktype, $arrpageinfo, $lngmoviepage, $lngseriepage) {
	//Purpose: Previous / next links of one of the two "adapted from this work" lists, mirroring
	//         f_sourceworkpaginationhtml but pointing back to the movie / serie sheet.
	//Returns: The HTML of the navigation, or "" when the list has a single page
	$lngtotalpages=max(1, (int)($arrpageinfo["total_pages"] ?? 1));
	if ($lngtotalpages<=1) {
		return "";
	}
	$lngpage=max(1, (int)($arrpageinfo["page"] ?? 1));
	$stranchor=($strworktype==="serie"?"adapted-series":"adapted-movies");
	$strhtml="<nav class=\"work-property-pagination\">";
	$strhtml.="<p>".f_htmlspecialchars(sprintf(get_movie_string('lib_provider_pagination_summary'),
		(int)$arrpageinfo["first_row"], (int)$arrpageinfo["last_row"], (int)$arrpageinfo["total_rows"], $lngpage, $lngtotalpages))."</p><p>";
	foreach (array(-1, 1) as $lngstep) {
		$lngtarget=$lngpage+$lngstep;
		if ($lngtarget<1 || $lngtarget>$lngtotalpages) {
			continue;
		}
		$strurl=f_adaptationspaginationurl($strhostpage, $lnghostid,
			($strworktype==="movie"?$lngtarget:(int)$lngmoviepage),
			($strworktype==="serie"?$lngtarget:(int)$lngseriepage),
			$stranchor);
		if ($lngstep>0 && $lngpage>1) {
			$strhtml.=" · ";
		}
		$strhtml.="<a rel=\"".($lngstep<0?"prev":"next")."\" href=\"".f_htmlattr($strurl)."\">".f_htmlspecialchars(get_movie_string($lngstep<0?'lib_provider_pagination_previous':'lib_provider_pagination_next'))."</a>";
	}
	$strhtml.="</p></nav>";
	return $strhtml;
}

function f_workpropertyproviderregionshtml($arrrows, $arrcountrylabels,
		$arrcontentlabels, $strprioritylabel) {
	$arrgroups=array();
	foreach ((array)$arrrows as $arrrow) {
		$strcontenttype=trim((string)($arrrow["CONTENT_TYPE"] ?? ""));
		if (!isset($arrgroups[$strcontenttype])) {
			$arrgroups[$strcontenttype]=array();
		}
		$arrgroups[$strcontenttype][]=$arrrow;
	}
	$strhtml="";
	foreach ($arrgroups as $strcontenttype=>$arrregions) {
		$strcontentlabel=$arrcontentlabels[$strcontenttype] ?? $strcontenttype;
		$strhtml.="<details><summary><strong>".f_workpropertyescape($strcontentlabel).
			" (".count($arrregions).")</strong></summary><ul>";
		foreach ($arrregions as $arrregion) {
			$strcountrycode=f_workpropertycountrycode($arrregion["COUNTRY_CODE"] ?? "");
			$strcountrylabel=$arrcountrylabels[$strcountrycode] ?? $strcountrycode;
			$strhtml.="<li>".f_workpropertyescape($strcountrylabel)." (".
				f_workpropertyescape($strcountrycode).")";
			//WORKS: the number of read-model titles the provider offers in that country
			if (isset($arrregion["WORKS"])) {
				$strhtml.=" · ".(int)$arrregion["WORKS"];
			}
			if (isset($arrregion["PROVIDER_DISPLAY_PRIORITY"]) && $arrregion["PROVIDER_DISPLAY_PRIORITY"]!=="") {
				$strhtml.=" · ".f_workpropertyescape($strprioritylabel).": ".
					(int)$arrregion["PROVIDER_DISPLAY_PRIORITY"];
			}
			$strhtml.="</li>";
		}
		$strhtml.="</ul></details>";
	}
	return $strhtml;
}

function f_workpropertyreleasedescriptors($strjson) {
	if (!is_string($strjson) || trim($strjson)=="") {
		return array();
	}
	$arrdecoded=json_decode($strjson, true);
	if (!is_array($arrdecoded)) {
		return array();
	}
	$arrdescriptors=array();
	foreach ($arrdecoded as $strdescriptor) {
		if (is_scalar($strdescriptor) && trim((string)$strdescriptor)!="") {
			$arrdescriptors[]=trim((string)$strdescriptor);
		}
	}
	return array_values(array_unique($arrdescriptors));
}

function f_workpropertyreleasedisplaydate($arrrow) {
	$strdate=trim((string)($arrrow["TIM_RELEASE"] ?? ""));
	if ($strdate=="") {
		$strdate=trim((string)($arrrow["RELEASE_DATE_RAW"] ?? ""));
	}
	if (strlen($strdate)>=10 && preg_match('/^\d{4}-\d{2}-\d{2}/', $strdate)) {
		return substr($strdate, 0, 10);
	}
	return $strdate;
}

function f_workpropertyreleasecountrygroups($arrrows, $strpreferredcountry="") {
	$arrgroups=array();
	foreach ((array)$arrrows as $arrrow) {
		$strcountrycode=f_workpropertycountrycode($arrrow["COUNTRY_CODE"] ?? "");
		if ($strcountrycode=="") {
			continue;
		}
		if (!isset($arrgroups[$strcountrycode])) {
			$arrgroups[$strcountrycode]=array();
		}
		$arrgroups[$strcountrycode][]=$arrrow;
	}
	ksort($arrgroups, SORT_STRING);
	$strpreferredcountry=f_workpropertycountrycode($strpreferredcountry);
	if ($strpreferredcountry!="" && isset($arrgroups[$strpreferredcountry])) {
		$arrpreferred=$arrgroups[$strpreferredcountry];
		unset($arrgroups[$strpreferredcountry]);
		$arrgroups=array($strpreferredcountry=>$arrpreferred)+$arrgroups;
	}
	return $arrgroups;
}

function f_workpropertyreleasedateshtml($arrrows, $arrcountrylabels, $arrtypelabels,
		$strpreferredcountry, $arrlabels) {
	$arrgroups=f_workpropertyreleasecountrygroups($arrrows, $strpreferredcountry);
	$strhtml="<div class=\"work-property-release-countries\">";
	$intcountryindex=0;
	foreach ($arrgroups as $strcountrycode=>$arrevents) {
		$strcountrylabel=$arrcountrylabels[$strcountrycode] ?? $strcountrycode;
		$intopen=($intcountryindex==0);
		$strhtml.="<details class=\"work-property-release-country\"".($intopen?" open":"").">";
		$strhtml.="<summary><strong>".f_workpropertyescape($strcountrylabel).
			" (".f_workpropertyescape($strcountrycode).")</strong>";
		if ($strcountrycode===f_workpropertycountrycode($strpreferredcountry)) {
			$strhtml.=" · ".f_workpropertyescape($arrlabels["preferred"] ?? "");
		}
		$strhtml.="</summary>";

		$arrbytype=array();
		foreach ($arrevents as $arrevent) {
			$lngtype=(int)($arrevent["RELEASE_TYPE"] ?? 0);
			if (!isset($arrbytype[$lngtype])) {
				$arrbytype[$lngtype]=array();
			}
			$arrbytype[$lngtype][]=$arrevent;
		}
		ksort($arrbytype, SORT_NUMERIC);
		foreach ($arrbytype as $lngtype=>$arrtypeevents) {
			$strtypelabel=$arrtypelabels[$lngtype] ?? ($arrlabels["unknown_type"] ?? "Type")." ".$lngtype;
			$strhtml.="<h3>".f_workpropertyescape($strtypelabel)."</h3><ul>";
			foreach ($arrtypeevents as $arrevent) {
				$strdisplaydate=f_workpropertyreleasedisplaydate($arrevent);
				$strrawdate=trim((string)($arrevent["RELEASE_DATE_RAW"] ?? ""));
				$strhtml.="<li>";
				if ($strdisplaydate!="") {
					$strhtml.="<time".($strrawdate!=""?" datetime=\"".f_workpropertyescape($strrawdate)."\"":"").">".
						f_workpropertyescape($strdisplaydate)."</time>";
				} else {
					$strhtml.=f_workpropertyescape($arrlabels["no_date"] ?? "Date unavailable");
				}
				$arrmetadata=array();
				$strcertification=trim((string)($arrevent["CERTIFICATION"] ?? ""));
				if ($strcertification!="") {
					$arrmetadata[]=($arrlabels["certification"] ?? "Certification").": ".$strcertification;
				}
				$strlanguage=trim((string)($arrevent["LANG"] ?? ""));
				if ($strlanguage!="") {
					$arrmetadata[]=($arrlabels["language"] ?? "Language").": ".$strlanguage;
				}
				$arrdescriptors=f_workpropertyreleasedescriptors($arrevent["DESCRIPTORS_JSON"] ?? "");
				if (count($arrdescriptors)>0) {
					$arrmetadata[]=($arrlabels["descriptors"] ?? "Descriptors").": ".implode(", ", $arrdescriptors);
				}
				if (count($arrmetadata)>0) {
					$strhtml.=" · ".f_workpropertyescape(implode(" · ", $arrmetadata));
				}
				$strnote=trim((string)($arrevent["NOTE"] ?? ""));
				if ($strnote!="") {
					$strhtml.="<br><span><strong>".f_workpropertyescape($arrlabels["note"] ?? "Note").
						":</strong> ".nl2br(f_workpropertyescape($strnote))."</span>";
				}
				$strhtml.="</li>";
			}
			$strhtml.="</ul>";
		}
		$strhtml.="</details>";
		$intcountryindex++;
	}
	$strhtml.="</div>";
	return $strhtml;
}

?>
