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
f_check("person outside the catalogue: name and picture without a link",f_apicreditstable(array(
	array("ID_PERSON"=>5,"PERSON_NAME"=>"Extra","PROFILE_PATH"=>"/k.jpg","CREDIT_TYPE"=>"cast","CAST_CHARACTER"=>"Agent","IN_READ_MODEL"=>0),
),"cast",false),
	"<table><tr><td valign=\"top\"><img src=\"https://img/k.jpg\" alt=\"Extra\"><br /></td><td valign=\"top\">Extra - Character: Agent</td></tr></table>");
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

echo "\nInformation lines\n";
$arrrecord=array(
	"collections"=>array(array("ID_T2S_COLLECTION"=>12,"COLLECTION_NAME"=>"The Matrix")),
	"topics"=>array(array("ID_TOPIC"=>3,"TOPIC_NAME"=>"cyberpunk")),
	"awards"=>array(array("ID_AWARD"=>7,"AWARD_NAME"=>"Saturn Award","AWARD_YEARS"=>array(2000))),
	"locations"=>array(
		array("ID_LOCATION"=>5,"LOCATION_NAME"=>"Sydney (fr)","LOCATION_NAME_EN"=>"Sydney","LOCATION_ROLE"=>"filming","DISPLAY_ORDER"=>2),
		array("ID_LOCATION"=>4,"LOCATION_NAME"=>"Australie","LOCATION_NAME_EN"=>"Australia","LOCATION_ROLE"=>"filming","DISPLAY_ORDER"=>1),
		array("ID_LOCATION"=>6,"LOCATION_NAME"=>"x","LOCATION_NAME_EN"=>"","LOCATION_ROLE"=>"narrative","DISPLAY_ORDER"=>1)),
	"based_on"=>array(array("ID_SOURCE_WORK"=>9,"SOURCE_WORK_NAME"=>"Yojimbo","ID_MOVIE"=>11878,"ID_SERIE"=>null)),
);
$movie_strings+=array('lib_movie_collections'=>'Collections','lib_movie_topics'=>'Topics','lib_movie_awards'=>'Awards','lib_award_for'=>'for %s',
	'lib_movie_locations_filming'=>'Filmed in','lib_movie_based_on'=>'Based on');
function f_awardwinshtml($arrwins,$strlang,$strfor) { return implode(", ",array_map(function($a){ return (string)$a["AWARD_YEAR"]; },$arrwins)); }
f_check("collections, topics, awards with years, reception, English place names in link order, source work as its movie",
	f_apiworktaglines($arrrecord,"movie",$arrplaces,"[reception]"),
	"<p><strong>Collections:</strong> <a href=\"t2scollection.php?collectionid=12\">The Matrix</a></p>"
	."<p><strong>Topics:</strong> <a href=\"t2stopic.php?topicid=3\">cyberpunk</a></p>"
	."<p><strong>Awards:</strong> <a href=\"award.php?awardid=7\">Saturn Award</a> (2000)</p>"
	."[reception]"
	."<p><strong>Filmed in:</strong> <a href=\"location.php?locationid=4\">Australia</a>, <a href=\"location.php?locationid=5\">Sydney</a></p>"
	."<p><strong>Based on:</strong> <a href=\"movie.php?movieid=11878\">Yojimbo</a></p>");
f_check("place lines handed back for the Wikidata block",$arrplaces["narrative"]==="" && $arrplaces["filming"]!=="",true);

echo "\nFilmography\n";
function f_getmovieposterpicture($strpath,$intlevel=3) { return "https://img".$strpath; }
function f_imdbratingdisplay($dblrating,$lngvotes=0) { return $dblrating>0 ? $dblrating." (".$lngvotes." votes)" : ""; }
$arrhookcalls=array();
function f_pluginhtml($strhook,$arrcontext=array()) { global $arrhookcalls; $arrhookcalls[]=$strhook.":".$arrcontext["id"]; return $strhook=="list.row.suffix" ? "[s".$arrcontext["id"]."]" : ""; }
$strhtml=f_apifilmographytable(array(
	array("ENTITY_TYPE"=>"movie","ID_ITEM"=>603,"TITLE"=>"Matrix","ORIGINAL_TITLE"=>"The Matrix","POSTER_PATH"=>"/m.jpg","DAT_RELEASE"=>"1999-03-31","ID_IMDB"=>"tt0133093","IMDB_RATING"=>8.7,"IMDB_VOTES"=>10,"CAST_CHARACTER"=>"Neo"),
	array("ENTITY_TYPE"=>"movie","ID_ITEM"=>603,"TITLE"=>"Matrix","ORIGINAL_TITLE"=>"The Matrix","POSTER_PATH"=>"/m.jpg","DAT_RELEASE"=>"1999-03-31","ID_IMDB"=>"tt0133093","IMDB_RATING"=>8.7,"IMDB_VOTES"=>10,"CAST_CHARACTER"=>"Thomas"),
	array("ENTITY_TYPE"=>"serie","ID_ITEM"=>8,"TITLE"=>"S","ORIGINAL_TITLE"=>"S","POSTER_PATH"=>"","DAT_RELEASE"=>"1990-01-01","DAT_LAST_AIR"=>"1991-01-01","ID_IMDB"=>"","CAST_CHARACTER"=>"Self"),
),"cast");
f_check("one row per work, credits joined, AKA, rating, suffix under each row",$strhtml,
	"<table><tr><td valign=\"top\"><a href=\"movie.php?movieid=603\"><img src=\"https://img/m.jpg\" alt=\"Matrix (1999)\" title=\"Matrix (1999)\" width=\"130\" height=\"195\" loading=\"lazy\" style=\"background-color: white;\" ></a></td><td valign=\"top\">"
	."<strong><a href=\"movie.php?movieid=603\">Matrix (1999)</a></strong> AKA <strong><a href=\"movie.php?movieid=603\">The Matrix (1999)</a></strong>"
	." <a href=\"https://www.imdb.com/title/tt0133093/\" target=\"_blank\" rel=\"noreferrer\"><img src=\"images/IMDb-icon.png\" width=\"31\" height=\"16\" alt=\"IMDb\" title=\"IMDb\"></a> <span alt=\"IMDb rating\" title=\"IMDb rating\">8.7 (10 votes)</span> : Neo, Thomas"
	."[s603]</td></tr><tr><td valign=\"top\"><a href=\"serie.php?serieid=8\"><img src=\"https://img\" alt=\"S (1990-1991)\" title=\"S (1990-1991)\" width=\"130\" height=\"195\" loading=\"lazy\" style=\"background-color: white;\" ></a></td><td valign=\"top\">"
	."<strong><a href=\"serie.php?serieid=8\">S (1990-1991)</a></strong> : Self<br />[s8]</tr></table>");
f_check("hooks called once per work",$arrhookcalls,array("list.row.prefix:603","list.row.suffix:603","list.row.prefix:8","list.row.suffix:8"));

echo "\nCredits of a record\n";
$arrcastrow=array("ID_PERSON"=>1,"PERSON_NAME"=>"A","CREDIT_TYPE"=>"cast","CAST_CHARACTER"=>"X");
$arrcrewrow=array("ID_PERSON"=>2,"PERSON_NAME"=>"B","CREW_JOB"=>"Director");
f_check("credits list served: used as is",f_apirecordcredits(array("credits"=>array($arrcastrow),"cast"=>array($arrcastrow,$arrcastrow))),array($arrcastrow));
f_check("older API: cast then crew, type filled when missing",f_apirecordcredits(array("crew"=>array($arrcrewrow),"cast"=>array($arrcastrow))),array($arrcastrow,$arrcrewrow+array("CREDIT_TYPE"=>"crew")));
f_check("no credits at all",f_apirecordcredits(array("ID_MOVIE"=>1)),array());
f_check("not a record",f_apirecordcredits(null),array());

echo "\nSongs\n";
function f_apicollectiontotal($arrrecord,$strcollection) { return (int)($arrrecord['pagination'][$strcollection]['total'] ?? 0); }
$arrsongrecord=array("songs"=>array(
	array("ID_SONG"=>9133,"SONG_ID_WIKIDATA"=>"Q187745","SONG_TITLE"=>"Bohemian Rhapsody","PERFORMER"=>"Queen","USAGE_CODE"=>"featured","SONG_YEAR"=>1975),
	array("ID_SONG"=>null,"SONG_ID_WIKIDATA"=>null,"SONG_TITLE"=>"Feed <My> Frankenstein","PERFORMER"=>"Alice Cooper","USAGE_CODE"=>null,"SONG_YEAR"=>null),
),"pagination"=>array("songs"=>array("total"=>3)));
f_check("work songs: matched title linked to Wikidata, page title escaped, usage labelled, total shown",f_apisongssection($arrsongrecord,"songs","work"),
	"<h2>lib_songs_section: 3</h2><p><small>lib_songs_shown</small></p><p><small>lib_songs_work_note</small></p>"
	."<table class=\"t2s-songs\"><tr><th>lib_song_title</th><th>lib_song_performer</th><th>lib_song_usage</th><th>lib_song_year</th></tr>"
	."<tr><td><a href=\"https://www.wikidata.org/wiki/Q187745\" target=\"_blank\" rel=\"noreferrer\" title=\"Wikidata Q187745\">Bohemian Rhapsody</a></td><td>Queen</td><td>lib_song_usage_featured</td><td>1975</td></tr>"
	."<tr><td>Feed &lt;My&gt; Frankenstein</td><td>Alice Cooper</td><td></td><td></td></tr></table>");
f_check("no song, no section",f_apisongssection(array("songs"=>array()),"songs","work"),"");
$arrcards=array();
ob_start();
f_apisongworkcards(array("song_movies"=>array(array("ID_MOVIE"=>747,"MOVIE_TITLE"=>"Shaun of the Dead","DAT_RELEASE"=>"2004-04-09","SONG_TITLES"=>"Don't Stop Me Now"))),"song_movies","movie");
f_check("performer song movies: heading and one card",ob_get_clean(),"<h2>lib_song_movies_section: 1</h2><table></table>");
f_check("performer song movies: the card",$arrcards,array("movie:747:Shaun of the Dead:2004-04-09:::0"));

echo "\n".$lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
?>
