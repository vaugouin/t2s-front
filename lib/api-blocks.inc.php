<?php
/*
 * api-blocks.inc.php - the Wikidata and Wikipedia blocks of a record page, drawn from the API
 *
 * Every record page ends with the same two blocks: the Wikidata statements of the record, and
 * its Wikipedia article with the people, movies and series the article names. The API serves
 * both as data (GET /wikidata/{qid}, GET /wikipedia/{qid}); this file turns that data into the
 * HTML the pages have always printed, so a page that moves from the database to the API keeps
 * its look.
 *
 * Loadable on its own: no database, no network, no global. The functions take the decoded
 * answer and return HTML; test/api-blocks-test.php pins that HTML. The Markdown of the article
 * is rendered by lib/wikipedia-md.inc.php, which must be loaded too.
 */

function f_wikidataformattimevalue_v2($strraw,$intyear,$intmonth,$intday,$intprecision,$struilang) {
	// Format a Wikidata time value (precision codes: 11=day, 10=month, 9=year,
	// 8=decade, 7=century, 6=millennium). Falls back to the raw value when the
	// structured fields are missing.
	$strraw=trim((string)$strraw);
	$intyear=intval($intyear);
	$intmonth=intval($intmonth);
	$intday=intval($intday);
	$intprecision=intval($intprecision);

	if ($intyear==0 && $strraw!="") {
		if (preg_match('/^([+-]?)0*(\d+)-(\d{1,2})-(\d{1,2})T/',$strraw,$arrmatch)) {
			$intsign=($arrmatch[1]==="-")?-1:1;
			$intyear=$intsign*intval($arrmatch[2]);
			$intmonth=intval($arrmatch[3]);
			$intday=intval($arrmatch[4]);
		}
	}
	if ($intyear==0 && $strraw=="") {
		return "";
	}
	if ($intyear==0) {
		return $strraw;
	}
	$intprec=($intprecision>0)?$intprecision:11;

	$arrmonthsfr=array("janvier","février","mars","avril","mai","juin","juillet","août","septembre","octobre","novembre","décembre");
	$arrmonthsen=array("January","February","March","April","May","June","July","August","September","October","November","December");
	$arrmonths=($struilang=="fr")?$arrmonthsfr:$arrmonthsen;

	if ($intprec>=11 && $intmonth>=1 && $intmonth<=12 && $intday>=1) {
		$strmonth=$arrmonths[$intmonth-1];
		if ($struilang=="fr") {
			return $intday." ".$strmonth." ".$intyear;
		}
		return $strmonth." ".$intday.", ".$intyear;
	}
	if ($intprec>=10 && $intmonth>=1 && $intmonth<=12) {
		return $arrmonths[$intmonth-1]." ".$intyear;
	}
	if ($intprec>=9) {
		return strval($intyear);
	}
	if ($intprec==8) {
		return strval($intyear)."s";
	}
	if ($intprec==7) {
		// century
		if ($intyear>0) {
			return strval(intval(($intyear-1)/100)+1)."th century";
		}
		return strval(intval((abs($intyear)-1)/100)+1)."th century BC";
	}
	if ($intprec==6) {
		// millennium
		if ($intyear>0) {
			return strval(intval(($intyear-1)/1000)+1)."th millennium";
		}
		return strval(intval((abs($intyear)-1)/1000)+1)."th millennium BC";
	}
	return strval($intyear);
}

function f_apiwikidataitemurl($arrpart) {
	//Purpose: Page of the site for a Wikidata item named by a value or a qualifier
	//Params:	$arrpart: A value of type "item", with its "entity" ({type, id}) when the item is
	//			a person, a movie or a series of the site
	//Returns: The relative URL, or "" when the item has no page here
	$arrpages=array("person"=>"person.php?personid=","movie"=>"movie.php?movieid=","serie"=>"serie.php?serieid=");
	if (isset($arrpart["entity"]) && is_array($arrpart["entity"])) {
		$strtype=(string)($arrpart["entity"]["type"] ?? "");
		$lngid=(int)($arrpart["entity"]["id"] ?? 0);
		if (isset($arrpages[$strtype]) && $lngid>0) {
			return $arrpages[$strtype].$lngid;
		}
	}
	return "";
}

function f_apiwikidataamount($stramount) {
	//Purpose: A quantity as Wikidata stored it, without the padding of the decimal column
	//Returns: "1895.000" becomes "1895", "2.350" becomes "2.35"; "100" stays "100": only the
	//			zeros of a decimal part are padding
	$stramount=trim((string)$stramount);
	if ($stramount=="") {
		return "";
	}
	$strvalue=(strpos($stramount,".")!==false) ? rtrim(rtrim($stramount,"0"),".") : $stramount;
	return ($strvalue==="") ? "0" : $strvalue;
}

function f_apiwikidataqualifiers($arrqualifiers,$struilang) {
	//Purpose: The qualifiers of one statement, as "point in time: 2020; for work: Foo"
	//Params:	$arrqualifiers: The "qualifiers" list of a value
	//Returns: HTML, "" when no qualifier has a value to show
	$strresult="";
	foreach ($arrqualifiers as $arrqualifier) {
		$strquallabel=trim((string)($arrqualifier["property_label"] ?? ""));
		if ($strquallabel=="") {
			$strquallabel=trim((string)($arrqualifier["property"] ?? ""));
		}
		$strqualvaluetxt="";
		switch ((string)($arrqualifier["type"] ?? "")) {
		case "item":
			$stritemid=trim((string)($arrqualifier["id"] ?? ""));
			if ($stritemid!="") {
				$strqualitemlabel=trim((string)($arrqualifier["label"] ?? ""));
				if ($strqualitemlabel=="") {
					$strqualitemlabel=$stritemid;
				}
				$strqualitemurl=f_apiwikidataitemurl($arrqualifier);
				if ($strqualitemurl=="") {
					$strqualitemurl=f_privatepageurl("wikidata-query",array("search"=>$stritemid));
				}
				$strqualvaluetxt=f_linkhtml($strqualitemurl,$strqualitemlabel);
			}
			break;
		case "string":
		case "external_id":
			$strqualvaluetxt=trim((string)($arrqualifier["text"] ?? ""));
			break;
		case "media":
			$strqualvaluetxt=trim((string)($arrqualifier["file_name"] ?? ""));
			break;
		case "time":
			$strqualvaluetxt=f_wikidataformattimevalue_v2($arrqualifier["raw"] ?? "",$arrqualifier["year"] ?? 0,$arrqualifier["month"] ?? 0,$arrqualifier["day"] ?? 0,$arrqualifier["precision"] ?? 0,$struilang);
			break;
		case "quantity":
			//A qualifier never shows its unit.
			$strqualvaluetxt=trim((string)($arrqualifier["display"] ?? ""));
			if ($strqualvaluetxt=="") {
				$strqualvaluetxt=f_apiwikidataamount($arrqualifier["amount"] ?? "");
			}
			break;
		}
		if ($strqualvaluetxt!="") {
			if ($strresult!="") { $strresult.="; "; }
			$strresult.=$strquallabel.": ".$strqualvaluetxt;
		}
	}
	return $strresult;
}

function f_apiwikidatavalue($arrvalue,$strpropertyid,$struilang) {
	//Purpose: One value of a statement, without its qualifiers
	//Params:	$arrvalue: A typed value of the API (item, string, external_id, media, time,
	//			quantity)
	//			$strpropertyid: Property of the statement, for the link of an item with no page
	//Returns: array("label"=>plain text of the value, "html"=>what is printed); both "" when
	//			the value has nothing to show
	$strvaluelabel="";
	$strvaluehtml="";
	switch ((string)($arrvalue["type"] ?? "")) {
	case "item":
		$stritemid=trim((string)($arrvalue["id"] ?? ""));
		if ($stritemid!="") {
			$strtempitemurl=f_apiwikidataitemurl($arrvalue);
			if ($strtempitemurl=="") {
				$strtempitemurl=f_privatepageurl("wikidata-query",array("search"=>$strpropertyid." ".$stritemid));
			}
			$strvaluelabel=trim((string)($arrvalue["label"] ?? ""));
			if ($strvaluelabel=="") {
				$strvaluelabel=$stritemid;
			}
			$strvaluehtml=f_linkhtml($strtempitemurl,$strvaluelabel);
		}
		break;
	case "string":
		$strvaluelabel=trim((string)($arrvalue["text"] ?? ""));
		$strvaluehtml=$strvaluelabel;
		break;
	case "external_id":
		$strvaluelabel=trim((string)($arrvalue["text"] ?? ""));
		$strtempfmt=trim((string)($arrvalue["formatter_url"] ?? ""));
		if ($strvaluelabel!="" && $strtempfmt!="" && strpos($strtempfmt,"\$1")!==false) {
			$strvaluehtml="<a href=\"".str_replace("\$1",rawurlencode($strvaluelabel),$strtempfmt)."\" target=\"_blank\">".$strvaluelabel."</a>";
		} else {
			$strvaluehtml=$strvaluelabel;
		}
		break;
	case "media":
		$strvaluelabel=trim((string)($arrvalue["file_name"] ?? ""));
		if ($strvaluelabel!="") {
			$strtemppage=trim((string)($arrvalue["page_url"] ?? ""));
			if ($strtemppage=="") {
				$strtemppage="https://commons.wikimedia.org/wiki/File:".rawurlencode(str_replace(" ","_",$strvaluelabel));
			}
			$strvaluehtml="<a href=\"".$strtemppage."\" target=\"_blank\">".$strvaluelabel."</a>";
		}
		break;
	case "time":
		$strvaluelabel=f_wikidataformattimevalue_v2($arrvalue["raw"] ?? "",$arrvalue["year"] ?? 0,$arrvalue["month"] ?? 0,$arrvalue["day"] ?? 0,$arrvalue["precision"] ?? 0,$struilang);
		$strvaluehtml=$strvaluelabel;
		break;
	case "quantity":
		$strvaluelabel=trim((string)($arrvalue["display"] ?? ""));
		if ($strvaluelabel=="") {
			$strvaluelabel=f_apiwikidataamount($arrvalue["amount"] ?? "");
			//A unit of "1" means "no unit".
			$strtempunit=trim((string)($arrvalue["unit_id"] ?? ""));
			$strtempunitlabel=trim((string)($arrvalue["unit_label"] ?? ""));
			if ($strvaluelabel!="" && $strtempunit!="" && $strtempunit!="1" && $strtempunitlabel!="") {
				$strvaluelabel.=" ".$strtempunitlabel;
			}
		}
		$strvaluehtml=$strvaluelabel;
		break;
	}
	return array("label"=>$strvaluelabel,"html"=>$strvaluehtml);
}

function f_apiwikidatablock($arrdata,$struilang,$strsep=", ",$strexcludedproperties="") {
	//Purpose: The statements of a record, one line per property, identifiers last
	//Params:	$arrdata: Decoded answer of GET /wikidata/{qid}, or null when the call failed
	//			$struilang: "en" or "fr", for the dates
	//			$strsep: Separator written after each value
	//			$strexcludedproperties: Comma-separated property ids left out, because the page
	//			already shows them elsewhere (P915 and P840 under "Filmed in" and "Set in")
	//Returns: HTML, "" when the record has no statement
	//
	//Within a property, a value whose text was already written is skipped: Wikidata often
	//states one value several times with different qualifiers. The first property that holds
	//an identifier opens the "Identifiers" part; the API serves them after all the others.
	$strresult="";
	if (!is_array($arrdata) || !isset($arrdata["properties"]) || !is_array($arrdata["properties"])) {
		return $strresult;
	}
	$blnidentifiersection=false;
	$arrexcluded=array_filter(array_map('trim',explode(",",(string)$strexcludedproperties)));
	foreach ($arrdata["properties"] as $arrproperty) {
		$strpropertyid=trim((string)($arrproperty["id"] ?? ""));
		if (in_array($strpropertyid,$arrexcluded,true)) {
			continue;
		}
		$strpropertylabel=trim((string)($arrproperty["label"] ?? ""));
		if ($strpropertylabel=="") {
			$strpropertylabel=$strpropertyid;
		}
		$strpropertyresult="";
		$strvaluelabelsadded="|";
		$strfirsttype="";
		foreach ((isset($arrproperty["values"]) && is_array($arrproperty["values"])) ? $arrproperty["values"] : array() as $arrvalue) {
			$arrshown=f_apiwikidatavalue($arrvalue,$strpropertyid,$struilang);
			$strvaluehtml=$arrshown["html"];
			$strvaluelabel=$arrshown["label"];
			if ($strvaluehtml=="") {
				continue;
			}
			if ($strfirsttype=="") {
				$strfirsttype=(string)($arrvalue["type"] ?? "");
			}
			if (isset($arrvalue["qualifiers"]) && is_array($arrvalue["qualifiers"]) && $arrvalue["qualifiers"]) {
				$strqualstr=f_apiwikidataqualifiers($arrvalue["qualifiers"],$struilang);
				if ($strqualstr!="") {
					$strvaluehtml.=" <em>(".$strqualstr.")</em>";
				}
			}
			if ($strvaluelabel=="" || strpos($strvaluelabelsadded,"|".$strvaluelabel."|")===false) {
				$strpropertyresult.=$strvaluehtml.$strsep;
				if ($strvaluelabel!="") {
					$strvaluelabelsadded.=$strvaluelabel."|";
				}
			}
		}
		if ($strfirsttype=="") {
			//No value to show: the property gets no line.
			continue;
		}
		if (!$blnidentifiersection && $strfirsttype=="external_id") {
			$blnidentifiersection=true;
			$strresult.="<hr style=\"margin:6px 0;border:none;border-top:1px solid #ccc;\">";
			$strresult.="<p style=\"margin:2px 0;\"><strong>Identifiers</strong></p>";
		}
		$strresult.="<p style=\"margin:2px 0;\"><strong>".f_linkhtml(f_privatepageurl("wikidata-query",array("search"=>$strpropertyid)),$strpropertylabel).":</strong> ";
		$strresult.=$strpropertyresult."</p>";
	}
	$strupdatedmin=trim((string)($arrdata["updated_min"] ?? ""));
	$strupdatedmax=trim((string)($arrdata["updated_max"] ?? ""));
	if ($strupdatedmin!="") {
		$strresult.="<p style=\"margin:2px 0;\"><strong>Updated:</strong> ".$strupdatedmin;
		if ($strupdatedmax!="" && $strupdatedmax!=$strupdatedmin) {
			$strresult.=" - ".$strupdatedmax;
		}
		$strresult.="</p>";
	}
	return $strresult;
}

function f_apiwikidatamediasection($arrdata,$strheadinglabel="Media") {
	//Purpose: The media block of an entity (videos, audio, images, documents) from the answer
	//         of the API's Wikidata call, drawn by the same renderer as the pages on the database
	//Params:	$arrdata: the answer of /wikidata/{qid}, whose media_resources lists the resources
	//			$strheadinglabel: heading of the block
	//Returns: HTML of the block, "" when the item has no media resource or the API did not answer
	$arrresources=array();
	foreach ((is_array($arrdata) && isset($arrdata['media_resources']) && is_array($arrdata['media_resources'])) ? $arrdata['media_resources'] : array() as $arrmedia) {
		$arrresources[]=array(
			"platform"=>trim((string)($arrmedia['platform'] ?? '')),
			"kind"=>trim((string)($arrmedia['kind'] ?? '')),
			"identifier"=>trim((string)($arrmedia['identifier'] ?? '')),
			"title"=>trim((string)($arrmedia['title'] ?? '')),
			"ext"=>strtolower(trim((string)($arrmedia['extension'] ?? ''))),
			"id_property"=>trim((string)($arrmedia['property'] ?? '')),
			"property_label"=>trim((string)($arrmedia['property_label'] ?? '')),
			"urls"=>(isset($arrmedia['urls']) && is_array($arrmedia['urls'])) ? $arrmedia['urls'] : array(),
		);
	}
	return f_wikidatamediarender($arrresources,$strheadinglabel);
}

function f_apiwikidatatypelabel($arrdata) {
	//Purpose: Label of the main class of a record ("film", "movement in cinema")
	//Params:	$arrdata: Decoded answer of GET /wikidata/{qid}, or null
	//Returns: The label, "" when the record has no class or the class has no label
	if (is_array($arrdata) && isset($arrdata["instance_of"]) && is_array($arrdata["instance_of"])) {
		return trim((string)($arrdata["instance_of"]["label"] ?? ""));
	}
	return "";
}

function f_apiwikipediasectionhidden($strtitle) {
	//Purpose: Whether a section of an article is left out of the page
	//Returns: true for the reference, "see also" and external link sections, whose content
	//			(footnote lists, link lists) is shown elsewhere or leads off the site
	//
	//Compared without case, accents or outer spaces: Wikipedia writes "Références" and
	//"References", "Voir aussi" and "voir aussi".
	static $arrhidden=array("references"=>1,"voir aussi"=>1,"liens externes"=>1,"notes et references"=>1,"see also"=>1,"external links"=>1,"notes and references"=>1);
	$strkey=trim((string)$strtitle);
	$strkey=strtr($strkey,array("É"=>"e","È"=>"e","Ê"=>"e","é"=>"e","è"=>"e","ê"=>"e","ë"=>"e","à"=>"a","â"=>"a","î"=>"i","ï"=>"i","ô"=>"o","ù"=>"u","û"=>"u","ç"=>"c"));
	return isset($arrhidden[strtolower($strkey)]);
}

function f_apiwikipedialinkmap($arrlinks) {
	//Purpose: The link map lib/wikipedia-md.inc.php expects, from the "links" of the API
	//Params:	$arrlinks: Article title => {type, id} for a page of the site, null for a link
	//			to drop (a date, an article that does not exist)
	//Returns: Article title => relative URL, or "" for a link to drop. A title absent from
	//			the map links to its Wikipedia article.
	$arrpages=array("person"=>"person.php?personid=","movie"=>"movie.php?movieid=","serie"=>"serie.php?serieid=");
	$arrlinkmap=array();
	if (!is_array($arrlinks)) {
		return $arrlinkmap;
	}
	foreach ($arrlinks as $strtitle=>$vartarget) {
		if (is_array($vartarget) && isset($arrpages[(string)($vartarget["type"] ?? "")]) && (int)($vartarget["id"] ?? 0)>0) {
			$arrlinkmap[(string)$strtitle]=$arrpages[(string)$vartarget["type"]].(int)$vartarget["id"];
		} else {
			$arrlinkmap[(string)$strtitle]="";
		}
	}
	return $arrlinkmap;
}

function f_apiwikipediaattribution($arrpage,$struilang,$arrstrings) {
	//Purpose: The CC BY-SA credit under the text of an article: the article, the licence, and
	//			the fact that the text was adapted
	//Params:	$arrpage: "page" of the API ({lang, title, url}), or null when the article is
	//			gone from Wikipedia: the credit then names no article and links nowhere
	//Returns: HTML
	$strtitle=is_array($arrpage) ? trim((string)($arrpage["title"] ?? "")) : "";
	$strurl=is_array($arrpage) ? trim((string)($arrpage["url"] ?? "")) : "";
	if ($strurl=="" && $strtitle!="") {
		$strurl="https://".$struilang.".wikipedia.org/wiki/".rawurlencode(str_replace(" ","_",$strtitle));
	}
	$strarticle=(string)($arrstrings["source_article"] ?? "");
	if ($strtitle!="") {
		if ($struilang=="fr") {
			$strarticle.=" &laquo;&nbsp;".htmlspecialchars($strtitle, ENT_QUOTES, 'UTF-8')."&nbsp;&raquo;";
		} else {
			$strarticle.=" &ldquo;".htmlspecialchars($strtitle, ENT_QUOTES, 'UTF-8')."&rdquo;";
		}
	}
	if ($strurl!="") {
		$strarticle="<a href=\"".htmlspecialchars($strurl, ENT_QUOTES, 'UTF-8')."\" target=\"_blank\" rel=\"noreferrer\">".$strarticle."</a>";
	}
	return "<p><small>".($arrstrings["source"] ?? "")." ".$strarticle.", ".($arrstrings["licence"] ?? "")."</small></p>";
}

function f_apiwikipediastrings() {
	//Purpose: The wording of the Wikipedia block in the language of the page
	//Returns: The array f_apiwikipediablock() expects. Kept apart so that the block itself
	//			needs no language file and can be tested with fixed words.
	return array(
		"references"=>get_movie_string('lib_wikipedia_references'),
		"date_updated"=>get_movie_string('lib_wikipedia_date_updated'),
		"source"=>get_movie_string('lib_wikipedia_source'),
		"source_article"=>get_movie_string('lib_wikipedia_source_article'),
		"licence"=>get_movie_string('lib_wikipedia_licence'),
		"mentions"=>get_movie_string('lib_wikipedia_mentions'),
		"mentioned_in"=>get_movie_string('lib_wikipedia_mentioned_in'),
		"person"=>get_movie_string('lib_wikipedia_mentions_persons'),
		"movie"=>get_movie_string('lib_wikipedia_mentions_movies'),
		"serie"=>get_movie_string('lib_wikipedia_mentions_series'),
		"more"=>get_movie_string('lib_wikipedia_mentions_more'),
	);
}

function f_apiwikipediablock($arrdata,$struilang,$arrstrings) {
	//Purpose: The article of a record, section by section, then its credit, then the people,
	//			movies and series the article names and those whose article names the record
	//Params:	$arrdata: Decoded answer of GET /wikipedia/{qid}, or null when the call failed
	//			$struilang: "en" or "fr"
	//			$arrstrings: Wording (f_apiwikipediastrings())
	//Returns: HTML, "" when the record has no article and no mention
	//
	//A section the crawler has converted is Markdown, rendered with its tables, lists, links
	//and footnotes; one it has not is plain text. A page can mix both.
	$strresult="";
	if (!is_array($arrdata)) {
		return $strresult;
	}
	$arrlinkmap=f_apiwikipedialinkmap($arrdata["links"] ?? array());
	$strtimupdated="";
	foreach ((isset($arrdata["sections"]) && is_array($arrdata["sections"])) ? $arrdata["sections"] : array() as $arrsection) {
		$strtitle=trim((string)($arrsection["title"] ?? ""));
		if (f_apiwikipediasectionhidden($strtitle)) {
			continue;
		}
		//The block is dated from the sections it shows.
		$strsectionupdated=(string)($arrsection["updated_at"] ?? "");
		if ($strsectionupdated>$strtimupdated) {
			$strtimupdated=$strsectionupdated;
		}
		$strcontent=trim((string)($arrsection["content"] ?? ""));
		if ((string)($arrsection["format"] ?? "")=="md" && $strcontent!="") {
			$strresult.="<h3>".htmlspecialchars($strtitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')."</h3>";
			$strresult.="<div class=\"wp-section\">".f_wpmd_render($strcontent,$struilang,$arrlinkmap);
			$arrrefs=array();
			foreach ((isset($arrsection["references"]) && is_array($arrsection["references"])) ? $arrsection["references"] : array() as $arrref) {
				$arrrefs[]=array("LABEL"=>$arrref["label"] ?? "","URL"=>$arrref["url"] ?? "","TITLE"=>$arrref["title"] ?? "","REFERENCE_TEXT"=>$arrref["text"] ?? "");
			}
			if ($arrrefs) {
				$strresult.=f_wpmd_references($arrrefs,(string)($arrstrings["references"] ?? ""));
			}
			$strresult.="</div>";
		} else {
			$strresult.="<h3>".$strtitle."</h3>";
			$strresult.="<p>".str_replace("\n","<br />",$strcontent)."</p>";
		}
	}
	if ($strtimupdated!="") {
		$strresult.="<p><strong>".($arrstrings["date_updated"] ?? "").":</strong> ".$strtimupdated."</p>";
		$strresult.=f_apiwikipediaattribution($arrdata["page"] ?? null,$struilang,$arrstrings);
	}
	$arrlabels=array("person"=>$arrstrings["person"] ?? "person","movie"=>$arrstrings["movie"] ?? "movie","serie"=>$arrstrings["serie"] ?? "serie","more"=>$arrstrings["more"] ?? "and %d more");
	$arrforward=(isset($arrdata["mentions"]["forward"]) && is_array($arrdata["mentions"]["forward"])) ? $arrdata["mentions"]["forward"] : array();
	$arrbackward=(isset($arrdata["mentions"]["backward"]) && is_array($arrdata["mentions"]["backward"])) ? $arrdata["mentions"]["backward"] : array();
	$strresult.=f_wpmd_mentions($arrforward,(string)($arrstrings["mentions"] ?? ""),$arrlabels);
	$strresult.=f_wpmd_mentions($arrbackward,(string)($arrstrings["mentioned_in"] ?? ""),$arrlabels);
	return $strresult;
}
?>
