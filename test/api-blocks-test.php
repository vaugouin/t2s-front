<?php
/*
 * api-blocks-test.php - test for lib/api-blocks.inc.php
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/api-blocks-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * The Wikidata and Wikipedia blocks close every record page. These cases pin the HTML drawn
 * from the answers of the API: a page that moves from the database to the API must keep its
 * look, so the expected strings below are the ones the pages printed before.
 */

require_once(__DIR__."/../lib/wikipedia-md.inc.php");
require_once(__DIR__."/../lib/api-blocks.inc.php");

$lngchecks=0;
$lngfailures=0;

function f_check($strlabel,$varactual,$varexpected) {
	global $lngchecks,$lngfailures;
	$lngchecks++;
	if ($varactual!==$varexpected) {
		$lngfailures++;
		echo "FAIL ".$strlabel."\n     expected: ".var_export($varexpected,true)."\n     actual:   ".var_export($varactual,true)."\n";
	}
}

function f_checkcontains($strlabel,$strhaystack,$strneedle,$intexpected=1) {
	f_check($strlabel,substr_count($strhaystack,$strneedle),$intexpected);
}

echo "\nDates\n";
f_check("day, English",f_wikidataformattimevalue_v2("+1979-05-25T00:00:00Z",1979,5,25,11,"en"),"May 25, 1979");
f_check("day, French",f_wikidataformattimevalue_v2("+1979-05-25T00:00:00Z",1979,5,25,11,"fr"),"25 mai 1979");
f_check("month",f_wikidataformattimevalue_v2("",1979,5,0,10,"fr"),"mai 1979");
f_check("year",f_wikidataformattimevalue_v2("",1979,0,0,9,"en"),"1979");
f_check("decade",f_wikidataformattimevalue_v2("",1970,0,0,8,"en"),"1970s");
f_check("century",f_wikidataformattimevalue_v2("",1950,0,0,7,"en"),"20th century");
f_check("read from the raw value",f_wikidataformattimevalue_v2("+2001-01-02T00:00:00Z",0,0,0,11,"en"),"January 2, 2001");
f_check("nothing",f_wikidataformattimevalue_v2("",0,0,0,0,"en"),"");

echo "\nAmounts\n";
f_check("padding of the decimal column",f_apiwikidataamount("1895.000"),"1895");
f_check("decimals kept",f_apiwikidataamount("2.350"),"2.35");
f_check("a whole number keeps its zeros",f_apiwikidataamount("100"),"100");
f_check("zero",f_apiwikidataamount("0.000"),"0");
f_check("empty",f_apiwikidataamount(""),"");

echo "\nLink of an item\n";
f_check("person",f_apiwikidataitemurl(array("entity"=>array("type"=>"person","id"=>578))),"person.php?personid=578");
f_check("movie",f_apiwikidataitemurl(array("entity"=>array("type"=>"movie","id"=>348))),"movie.php?movieid=348");
f_check("series",f_apiwikidataitemurl(array("entity"=>array("type"=>"serie","id"=>1399))),"serie.php?serieid=1399");
f_check("no page",f_apiwikidataitemurl(array("entity"=>null)),"");
f_check("unknown kind",f_apiwikidataitemurl(array("entity"=>array("type"=>"company","id"=>3))),"");

echo "\nWikidata block\n";
$arrwikidata=array(
	"id_wikidata"=>"Q103569",
	"instance_of"=>array("id"=>"Q11424","label"=>"film"),
	"properties"=>array(
		array("id"=>"P57","label"=>"director","values"=>array(
			array("type"=>"item","id"=>"Q56005","label"=>"Ridley Scott","entity"=>array("type"=>"person","id"=>578),"qualifiers"=>array()),
		)),
		array("id"=>"P136","label"=>"genre","values"=>array(
			array("type"=>"item","id"=>"Q471839","label"=>"science fiction film","entity"=>null,"qualifiers"=>array()),
			array("type"=>"item","id"=>"Q471839","label"=>"science fiction film","entity"=>null,"qualifiers"=>array()),
			array("type"=>"item","id"=>"Q999","label"=>"","entity"=>null,"qualifiers"=>array()),
		)),
		array("id"=>"P5021","label"=>"assessment","values"=>array(
			array("type"=>"item","id"=>"Q4165246","label"=>"Bechdel test","entity"=>null,"qualifiers"=>array(
				array("type"=>"item","id"=>"Q105773168","label"=>"passes","entity"=>null,"property"=>"P9259","property_label"=>"assessment outcome"),
				array("type"=>"string","text"=>"0/3","property"=>"P444","property_label"=>""),
				array("type"=>"time","raw"=>"","year"=>2020,"month"=>0,"day"=>0,"precision"=>9,"property"=>"P585","property_label"=>"point in time"),
				array("type"=>"item","id"=>"Q348","label"=>"Alien","entity"=>array("type"=>"movie","id"=>348),"property"=>"P1686","property_label"=>"for work"),
			)),
		)),
		array("id"=>"P2047","label"=>"duration","values"=>array(
			array("type"=>"quantity","display"=>"","amount"=>"117.000","unit_id"=>"Q7727","unit_label"=>"minute","qualifiers"=>array()),
			array("type"=>"quantity","display"=>"116 min","amount"=>"116.000","unit_id"=>"Q7727","unit_label"=>"minute","qualifiers"=>array()),
			array("type"=>"quantity","display"=>"","amount"=>"3","unit_id"=>"1","unit_label"=>"","qualifiers"=>array()),
		)),
		array("id"=>"P577","label"=>"publication date","values"=>array(
			array("type"=>"time","raw"=>"+1979-05-25T00:00:00Z","year"=>1979,"month"=>5,"day"=>25,"precision"=>11,"qualifiers"=>array()),
		)),
		array("id"=>"P18","label"=>"image","values"=>array(
			array("type"=>"media","file_name"=>"Alien logo.svg","page_url"=>"","qualifiers"=>array()),
		)),
		array("id"=>"P1476","label"=>"","values"=>array(
			array("type"=>"string","text"=>"Alien","qualifiers"=>array()),
		)),
		array("id"=>"P0","label"=>"empty","values"=>array(
			array("type"=>"string","text"=>"","qualifiers"=>array()),
		)),
		array("id"=>"P345","label"=>"IMDb ID","values"=>array(
			array("type"=>"external_id","text"=>"tt0078748","formatter_url"=>"https://www.imdb.com/title/\$1/","qualifiers"=>array()),
		)),
		array("id"=>"P1","label"=>"plain id","values"=>array(
			array("type"=>"external_id","text"=>"a b","formatter_url"=>"","qualifiers"=>array()),
		)),
	),
	"updated_min"=>"2026-11-30 01:11:10",
	"updated_max"=>"2026-11-30 01:11:10",
);
$strhtml=f_apiwikidatablock($arrwikidata,"en",", ");
f_check("class label",f_apiwikidatatypelabel($arrwikidata),"film");
f_check("no class",f_apiwikidatatypelabel(array("instance_of"=>null)),"");
f_checkcontains("item with a page of the site",$strhtml,"<p style=\"margin:2px 0;\"><strong><a href=\"wikidata-query.php?search=P57\">director</a>:</strong> <a href=\"person.php?personid=578\">Ridley Scott</a>, </p>");
f_checkcontains("a value already written is skipped, an item without label shows its identifier",$strhtml,"<a href=\"wikidata-query.php?search=P136 Q471839\">science fiction film</a>, <a href=\"wikidata-query.php?search=P136 Q999\">Q999</a>, </p>");
f_checkcontains("qualifiers",$strhtml,"<a href=\"wikidata-query.php?search=P5021 Q4165246\">Bechdel test</a> <em>(assessment outcome: <a href=\"wikidata-query.php?search=Q105773168\">passes</a>; P444: 0/3; point in time: 2020; for work: <a href=\"movie.php?movieid=348\">Alien</a>)</em>, </p>");
f_checkcontains("quantities: unit, display value, no unit",$strhtml,"duration</a>:</strong> 117 minute, 116 min, 3, </p>");
f_checkcontains("date",$strhtml,"publication date</a>:</strong> May 25, 1979, </p>");
f_checkcontains("media linked to its file page",$strhtml,"<a href=\"https://commons.wikimedia.org/wiki/File:Alien_logo.svg\" target=\"_blank\">Alien logo.svg</a>, </p>");
f_checkcontains("property without label shows its identifier",$strhtml,"<a href=\"wikidata-query.php?search=P1476\">P1476</a>:</strong> Alien, </p>");
f_checkcontains("a property with nothing to show gets no line",$strhtml,"search=P0\"",0);
f_checkcontains("identifiers open once, before the first of them",$strhtml,"<hr style=\"margin:6px 0;border:none;border-top:1px solid #ccc;\"><p style=\"margin:2px 0;\"><strong>Identifiers</strong></p><p style=\"margin:2px 0;\"><strong><a href=\"wikidata-query.php?search=P345\">IMDb ID</a>:</strong> <a href=\"https://www.imdb.com/title/tt0078748/\" target=\"_blank\">tt0078748</a>, </p>");
f_checkcontains("identifier without formatter is plain",$strhtml,"plain id</a>:</strong> a b, </p>");
f_checkcontains("one update date when both are equal",$strhtml,"<p style=\"margin:2px 0;\"><strong>Updated:</strong> 2026-11-30 01:11:10</p>");
f_check("ends with the update line",substr($strhtml,-strlen("01:11:10</p>")),"01:11:10</p>");
$arrwikidata["updated_max"]="2026-12-01 02:00:00";
f_checkcontains("two update dates",f_apiwikidatablock($arrwikidata,"en"),"<strong>Updated:</strong> 2026-11-30 01:11:10 - 2026-12-01 02:00:00</p>");
f_checkcontains("French date",f_apiwikidatablock($arrwikidata,"fr"),"25 mai 1979, </p>");
f_check("no answer, no block",f_apiwikidatablock(null,"en"),"");
f_check("no statement, no block",f_apiwikidatablock(array("properties"=>array(),"updated_min"=>"","updated_max"=>""),"en"),"");

echo "\nHidden sections\n";
f_check("References",f_apiwikipediasectionhidden("References"),true);
f_check("accent and case",f_apiwikipediasectionhidden("références"),true);
f_check("Notes et références",f_apiwikipediasectionhidden(" Notes et références "),true);
f_check("See also",f_apiwikipediasectionhidden("See also"),true);
f_check("a sub-section keeps its place",f_apiwikipediasectionhidden("Annexes - Liens externes"),false);
f_check("Plot",f_apiwikipediasectionhidden("Plot"),false);

echo "\nLink map\n";
f_check("pages of the site, dropped links",f_apiwikipedialinkmap(array("Ridley Scott"=>array("type"=>"person","id"=>578),"25 mai"=>null,"Blade Runner"=>array("type"=>"movie","id"=>78))),
	array("Ridley Scott"=>"person.php?personid=578","25 mai"=>"","Blade Runner"=>"movie.php?movieid=78"));
f_check("no map",f_apiwikipedialinkmap(null),array());

echo "\nWikipedia block\n";
$arrstrings=array("references"=>"Notes and references","date_updated"=>"Date Updated","source"=>"Source:","source_article"=>"Wikipedia article","licence"=>"CC BY-SA 4.0.",
	"mentions"=>"Mentioned in the Wikipedia article","mentioned_in"=>"Mentioned in the Wikipedia articles of","person"=>"People","movie"=>"Movies","serie"=>"Series","more"=>"and %d more");
$arrwikipedia=array(
	"sections"=>array(
		array("title"=>"Intro","display_order"=>0,"format"=>"md","content"=>"**Alien** is a film by [Ridley Scott](Ridley_Scott).","updated_at"=>"2026-11-01 10:00:00",
			"references"=>array(array("label"=>"1","url"=>"https://example.org/a","title"=>"A","text"=>"A, 1979"))),
		array("title"=>"Plot & <end>","display_order"=>1,"format"=>"text","content"=>"The crew wakes.\nThey land.","updated_at"=>"2026-11-05 12:00:00","references"=>array()),
		array("title"=>"References","display_order"=>2,"format"=>"text","content"=>"1. x","updated_at"=>"2026-11-09 09:00:00","references"=>array()),
	),
	"updated_at"=>"2026-11-09 09:00:00",
	"links"=>array("Ridley_Scott"=>array("type"=>"person","id"=>578)),
	"page"=>array("lang"=>"en","title"=>"Alien (film)","url"=>""),
	"mentions"=>array(
		"forward"=>array(array("KIND"=>"person","ID"=>578,"LABEL"=>"Ridley Scott","YEAR1"=>1937,"YEAR2"=>null,"TOTAL"=>3)),
		"backward"=>array(array("KIND"=>"movie","ID"=>78,"LABEL"=>"Blade Runner","YEAR1"=>1982,"YEAR2"=>null,"TOTAL"=>1)),
	),
);
$strhtml=f_apiwikipediablock($arrwikipedia,"en",$arrstrings);
f_checkcontains("Markdown section, link kept on the site",$strhtml,"<h3>Intro</h3><div class=\"wp-section\">");
f_checkcontains("link of the site",$strhtml,"href=\"person.php?personid=578\"");
f_checkcontains("footnotes of the section",$strhtml,"<details class=\"wp-refs\"><summary>Notes and references (1)</summary>");
f_checkcontains("plain-text section, line breaks",$strhtml,"<h3>Plot & <end></h3><p>The crew wakes.<br />They land.</p>");
f_checkcontains("reference section left out",$strhtml,"1. x",0);
f_checkcontains("dated from the sections shown",$strhtml,"<p><strong>Date Updated:</strong> 2026-11-05 12:00:00</p>");
f_checkcontains("credit, URL built from the title",$strhtml,"<p><small>Source: <a href=\"https://en.wikipedia.org/wiki/Alien_%28film%29\" target=\"_blank\" rel=\"noreferrer\">Wikipedia article &ldquo;Alien (film)&rdquo;</a>, CC BY-SA 4.0.</small></p>");
f_checkcontains("mentions, with the count of the kind",$strhtml,"<div class=\"wp-mentions\"><h3>Mentioned in the Wikipedia article</h3><p class=\"wp-mentions-group\"><strong>People (3)</strong> <a href=\"person.php?personid=578\">Ridley Scott</a> <span class=\"wp-mentions-year\">(1937)</span> <span class=\"wp-mentions-more\">and 2 more</span></p></div>");
f_checkcontains("mentioned in",$strhtml,"<h3>Mentioned in the Wikipedia articles of</h3><p class=\"wp-mentions-group\"><strong>Movies (1)</strong> <a href=\"movie.php?movieid=78\">Blade Runner</a>");
$arrwikipedia["page"]=null;
f_checkcontains("article gone: credit without a link",f_apiwikipediablock($arrwikipedia,"en",$arrstrings),"<p><small>Source: Wikipedia article, CC BY-SA 4.0.</small></p>");
$arrwikipedia["page"]=array("lang"=>"fr","title"=>"Alien","url"=>"https://fr.wikipedia.org/wiki/Alien");
f_checkcontains("French quotes",f_apiwikipediablock($arrwikipedia,"fr",$arrstrings),"<a href=\"https://fr.wikipedia.org/wiki/Alien\" target=\"_blank\" rel=\"noreferrer\">Wikipedia article &laquo;&nbsp;Alien&nbsp;&raquo;</a>");
f_check("no article, no mention: nothing",f_apiwikipediablock(array("sections"=>array(),"links"=>array(),"page"=>null,"mentions"=>array("forward"=>array(),"backward"=>array())),"en",$arrstrings),"");
f_check("no answer: nothing",f_apiwikipediablock(null,"en",$arrstrings),"");

//Media block: the resources of the API are handed to the renderer in the shape it reads.
//The renderer lives with the pages; a stand-in records what it receives.
$arrmediareceived=null;
function f_wikidatamediarender($arrresources,$strheadinglabel="Media") {
	global $arrmediareceived;
	$arrmediareceived=array($arrresources,$strheadinglabel);
	return count($arrresources)." resource(s)";
}
$arrmediaanswer=array("media_resources"=>array(
	array("id"=>7,"platform"=>"youtube","kind"=>"video","identifier"=>"abc","title"=>"","extension"=>"","property"=>"P1651","property_label"=>"YouTube video ID","urls"=>array("embed"=>"https://e/abc")),
	array("id"=>9,"platform"=>"commons","kind"=>"image","identifier"=>"Logo.svg","title"=>" Logo ","extension"=>"SVG"),
));
f_check("media: one entry per resource",f_apiwikidatamediasection($arrmediaanswer,"Medias"),"2 resource(s)");
f_check("media: heading passed on",$arrmediareceived[1],"Medias");
f_check("media: shape of a resource",$arrmediareceived[0][0],array("platform"=>"youtube","kind"=>"video","identifier"=>"abc","title"=>"","ext"=>"","id_property"=>"P1651","property_label"=>"YouTube video ID","urls"=>array("embed"=>"https://e/abc")));
f_check("media: missing fields are empty, extension in lower case",$arrmediareceived[0][1],array("platform"=>"commons","kind"=>"image","identifier"=>"Logo.svg","title"=>"Logo","ext"=>"svg","id_property"=>"","property_label"=>"","urls"=>array()));
f_check("media: no answer, no resource",f_apiwikidatamediasection(null),"0 resource(s)");

echo "\n".$lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
?>
