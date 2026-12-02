<?php
/*
 * api-work-blocks-test.php - test for lib/api-work-blocks.inc.php
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/api-work-blocks-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * The movie page reads its record with page_details=1 and draws its blocks from it. These cases
 * pin the HTML of those blocks: the expected strings are the ones the page printed when it read
 * the database, so a regression of the look shows here.
 */

$struilang="en";
$movie_strings=array(
	'lib_movie_character'=>'Character','lib_movie_department'=>'Department','lib_movie_job'=>'Job',
	'lib_omdb_rotten_tomatoes'=>'Rotten Tomatoes','lib_omdb_metacritic'=>'Metacritic','lib_omdb_awards'=>'Awards (OMDb)',
	'lib_omdb_box_office_us'=>'US box office','lib_wikipedia_section'=>'Wikipedia',
	'lib_movie_collection_previous'=>'Previous in the collection','lib_movie_collection_next'=>'Next in the collection',
	'lib_movie_tmdb_similar'=>'Similar movies','lib_sourcework_movies'=>'Films adapted','lib_sourcework_series'=>'Series adapted',
);
function get_movie_string($strkey) { global $movie_strings; return $movie_strings[$strkey] ?? $strkey; }
function f_htmlspecialchars($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }
function f_moneyformat($dbl) { return "$".number_format($dbl); }
function f_getpersonprofilepicture($strpath,$intlevel=1) { return $strpath!="" ? "https://img".$strpath : ""; }
function f_getpersoncreditimagehtml($strpath,$strname) { return "<img src=\"https://img".$strpath."\" alt=\"".$strname."\">"; }
$arrcards=array();
function f_movielistdisplay($lngid,$strtitle,$strorig,$stryear,$strdate,$strimdb,$dblrating,$stroverview,$strposter,$strgenres="",$intlevel=1,$dblsim=0,$strtype="float",$lngvotes=0) {
	global $arrcards; $arrcards[]="movie:".$lngid.":".$strtitle.":".$strdate.":".$strimdb.":".$dblrating.":".$lngvotes;
}
function f_serielistdisplay($lngid,$strtitle,$strorig,$stryear,$strfirst,$strlast,$strimdb,$dblrating,$stroverview,$strposter,$strgenres="",$intlevel=1,$dblsim=0,$strtype="float",$lngvotes=0) {
	global $arrcards; $arrcards[]="serie:".$lngid.":".$strtitle.":".$strfirst;
}
function f_apirequestlong($strname) { return (int)($_GET[$strname] ?? 0); }
function f_workpropertypaginationinfo($lngpage,$lngrows,$lngtotal) {
	$lngpages=max(1,(int)ceil($lngtotal/$lngrows)); $lngpage=min(max(1,$lngpage),$lngpages);
	return array("page"=>$lngpage,"rows_per_page"=>$lngrows,"offset"=>($lngpage-1)*$lngrows,"pages"=>$lngpages);
}
function f_adaptationspaginationhtml($strhost,$lngid,$strtype,$arrinfo,$lngmp,$lngsp) { return "[pages ".$strtype." ".$arrinfo["pages"]."]"; }

require_once(__DIR__."/../lib/api-work-blocks.inc.php");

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

echo "\nNamed links\n";
f_check("comma-separated, empty names left out",f_apinamedlinks(array(array("ID_KEYWORD"=>4,"KEYWORD_NAME"=>"heist"),array("ID_KEYWORD"=>5,"KEYWORD_NAME"=>""),array("ID_KEYWORD"=>6,"KEYWORD_NAME"=>"cult")),"KEYWORD_NAME","ID_KEYWORD","keyword.php?keywordid="),
	"<a href=\"keyword.php?keywordid=4\">heist</a>, <a href=\"keyword.php?keywordid=6\">cult</a>");
f_check("nothing",f_apinamedlinks(null,"A","B","x.php?id="),"");

echo "\nOMDb lines\n";
f_check("all four",f_apiomdbhtml(array("RT_SCORE"=>83,"METACRITIC_SCORE"=>73,"OMDB_AWARDS"=>"Won 4 Oscars","OMDB_BOX_OFFICE_USD"=>177559005)),
	"<p><strong>Rotten Tomatoes:</strong> 83&nbsp;%</p><p><strong>Metacritic:</strong> 73/100</p><p><strong>Awards (OMDb):</strong> Won 4 Oscars</p><p><strong>US box office:</strong> $177,559,005</p>");
f_check("a zero Rotten Tomatoes score is a score",f_apiomdbhtml(array("RT_SCORE"=>0)),"<p><strong>Rotten Tomatoes:</strong> 0&nbsp;%</p>");
f_check("none",f_apiomdbhtml(array("RT_SCORE"=>null,"METACRITIC_SCORE"=>null)),"");

echo "\nCredits\n";
$arrcredits=array(
	array("ID_PERSON"=>1,"PERSON_NAME"=>"Keanu Reeves","PROFILE_PATH"=>"/k.jpg","CREDIT_TYPE"=>"cast","CAST_CHARACTER"=>"Neo"),
	array("ID_PERSON"=>1,"PERSON_NAME"=>"Keanu Reeves","PROFILE_PATH"=>"/k.jpg","CREDIT_TYPE"=>"cast","CAST_CHARACTER"=>"Thomas Anderson"),
	array("ID_PERSON"=>2,"PERSON_NAME"=>"Gloria Foster","PROFILE_PATH"=>"","CREDIT_TYPE"=>"cast","CAST_CHARACTER"=>"Oracle"),
	array("ID_PERSON"=>9,"PERSON_NAME"=>"Lana Wachowski","PROFILE_PATH"=>"","CREDIT_TYPE"=>"crew","CREW_DEPARTMENT"=>"Directing","CREW_JOB"=>"Director"),
	array("ID_PERSON"=>9,"PERSON_NAME"=>"Lana Wachowski","PROFILE_PATH"=>"","CREDIT_TYPE"=>"crew","CREW_DEPARTMENT"=>"Writing","CREW_JOB"=>"Writer"),
);
f_check("cast: consecutive credits of one person joined, no picture cell content without a profile",f_apicreditstable($arrcredits,"cast",false),
	"<table><tr><td valign=\"top\"><a href=\"person.php?personid=1\"><img src=\"https://img/k.jpg\" alt=\"Keanu Reeves\"><br /></a></td><td valign=\"top\"><a href=\"person.php?personid=1\">Keanu Reeves</a> - Character: Neo, Character: Thomas Anderson</td></tr><tr><td valign=\"top\"></td><td valign=\"top\"><a href=\"person.php?personid=2\">Gloria Foster</a> - Character: Oracle</td></tr></table>");
f_check("crew",f_apicreditstable($arrcredits,"crew",false),
	"<table><tr><td valign=\"top\"></td><td valign=\"top\"><a href=\"person.php?personid=9\">Lana Wachowski</a> - Department: Directing, Job: Director, Department: Writing, Job: Writer</td></tr></table>");
f_check("private mode links the character",substr_count(f_apicreditstable($arrcredits,"cast",true),"<a href=\"character.php?character=Neo\">Character: Neo</a>"),1);
f_check("no credit: an empty row, as before",f_apicreditstable(array(),"cast",false),"<table><tr></td></tr></table>");

echo "\nWikipedia line\n";
f_check("article in the language of the page",f_apiwikipediaidline(array("lang"=>"fr","title"=>"Matrix (film)","url"=>"https://fr.wikipedia.org/wiki/Matrix_(film)"),"fr"),
	"<p><strong>Wikipedia (fr):</strong> <a href=\"https://fr.wikipedia.org/wiki/Matrix_(film)\" target=\"_blank\" rel=\"noreferrer\">Matrix (film)</a></p>");
f_check("article served in another language: no line",f_apiwikipediaidline(array("lang"=>"en","title"=>"The Matrix","url"=>"u"),"fr"),"");
f_check("no article",f_apiwikipediaidline(null,"en"),"");

echo "\nCards\n";
ob_start();
f_apicollectionprevnext(array(array("ID_T2S_COLLECTION"=>12,"collection_name"=>"The Matrix","collection_previous"=>null,
	"collection_next"=>array("ENTITY_TYPE"=>"movie","ID_MOVIE"=>604,"MOVIE_TITLE"=>"The Matrix Reloaded","DAT_RELEASE"=>"2003-05-15","ID_IMDB"=>"tt0234215","IMDB_RATING"=>7.2,"IMDB_VOTES"=>650000))));
$strhtml=ob_get_clean();
f_check("next member, its heading names the collection",$strhtml,"<a name=\"lib_movie_collection_next\"></a><h2>Next in the collection: <a href=\"t2scollection.php?collectionid=12\">The Matrix</a></h2><table></table>");
f_check("next member card",array_pop($arrcards),"movie:604:The Matrix Reloaded:2003-05-15:tt0234215:7.2:650000");
ob_start();
f_apineighbourcards(array(),"movie","lib_movie_tmdb_similar");
f_check("no neighbour: nothing at all",ob_get_clean(),"");
ob_start();
$arrcards=array();
f_apineighbourcards(array(array("ID_MOVIE"=>1),array("ID_MOVIE"=>2)),"movie","lib_movie_tmdb_similar");
f_check("neighbours: heading with their number",ob_get_clean(),"<a name=\"lib_movie_tmdb_similar\"></a><h2>Similar movies: 2</h2><table></table>");
f_check("neighbours: in the order served",count($arrcards)==2 && strpos($arrcards[0],"movie:1:")===0,true);

echo "\nAdapted works\n";
$arrcards=array();
$_GET=array("adapt_movie_page"=>2);
$arrmovies=array();
for ($i=1;$i<=60;$i++) {
	$arrmovies[]=array("ID_MOVIE"=>$i,"MOVIE_TITLE"=>"M".$i,"DAT_RELEASE"=>sprintf("%04d-01-01",1940+$i));
}
ob_start();
f_apiadaptedsection("movie",603,$arrmovies,array());
$strhtml=ob_get_clean();
f_check("heading counts every adaptation, pager drawn",$strhtml,"<h2 id=\"adapted-movies\">Films adapted: 60</h2><table></table>[pages movie 2]");
f_check("page 2 holds the ten oldest, most recent first",count($arrcards)==10 && strpos($arrcards[0],"movie:10:")===0 && strpos($arrcards[9],"movie:1:")===0,true);
ob_start();
f_apiadaptedsection("movie",603,array(),array());
f_check("no adaptation: nothing",ob_get_clean(),"");

echo "\n".$lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
?>
