<?php
/*
 * api-list-pagination-test.php - test for lib/api-list-pagination.inc.php
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/api-list-pagination-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * The record sheets show their lists 50 rows at a time. These cases pin where a page sits in a
 * list (a page out of range comes back to the first or the last), the links (the pages of the
 * other lists of the sheet are kept, nothing else of the request is), and the navigation, absent
 * when a list holds on one page. The few page functions the HTML uses are stubbed here.
 */

function f_htmlspecialchars($str) { return htmlspecialchars((string)$str, ENT_QUOTES); }
function f_htmlattr($str) { return htmlspecialchars((string)$str, ENT_QUOTES); }
function get_movie_string($strkey) {
	$arr=array(
		"lib_provider_pagination_summary"=>"Showing %1\$d-%2\$d of %3\$d · page %4\$d of %5\$d",
		"lib_provider_pagination_previous"=>"Previous",
		"lib_provider_pagination_next"=>"Next",
	);
	return $arr[$strkey] ?? $strkey;
}

require_once(__DIR__."/../lib/api-list-pagination.inc.php");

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

echo "\nPage info\n";
$arrinfo=f_apilistpageinfo(2,50,26912);
f_check("page 2: offset",$arrinfo["offset"],50);
f_check("page 2: rows 51-100",array($arrinfo["first_row"],$arrinfo["last_row"]),array(51,100));
f_check("total pages",$arrinfo["total_pages"],539);
$arrinfo=f_apilistpageinfo(99999,50,26912);
f_check("beyond the end: the last page",$arrinfo["page"],539);
f_check("last page: rows 26901-26912",array($arrinfo["first_row"],$arrinfo["last_row"]),array(26901,26912));
f_check("page 0: the first",f_apilistpageinfo(0,50,10)["page"],1);
f_check("empty list: one page, no row",array_intersect_key(f_apilistpageinfo(3,50,0),array("page"=>1,"total_pages"=>1,"first_row"=>1)),array("page"=>1,"total_pages"=>1,"first_row"=>0));
f_check("page size not positive: 50",f_apilistpageinfo(1,0,120)["rows_per_page"],50);

echo "\nLinks\n";
$arrrequest=array("awardid"=>"12","serie_page"=>"3","person_page"=>"1","movie_page"=>"2","lang"=>"fr","x_page"=>"<b>");
f_check("other lists' pages kept, own one set, the rest dropped",
	f_apilistpageurl("award.php",array("awardid"=>12),$arrrequest,"movie_page",3,"movies"),
	"award.php?awardid=12&serie_page=3&movie_page=3#movies");
f_check("page 1: no parameter",
	f_apilistpageurl("award.php",array("awardid"=>12),array("movie_page"=>"2"),"movie_page",1,"movies"),
	"award.php?awardid=12#movies");
f_check("anchor cleaned",
	f_apilistpageurl("death.php",array("deathid"=>4),array(),"person_page",2,"per\"sons"),
	"death.php?deathid=4&person_page=2#persons");

echo "\nNavigation\n";
f_check("one page: no navigation",f_apilistpaginationhtml("award.php",array("awardid"=>12),"movie_page",f_apilistpageinfo(1,50,50),"movies",array()),"");
$strnav=f_apilistpaginationhtml("award.php",array("awardid"=>12),"movie_page",f_apilistpageinfo(1,50,120),"movies",array());
f_check("first page: summary",strpos($strnav,"Showing 1-50 of 120 · page 1 of 3")!==false,true);
f_check("first page: no previous",strpos($strnav,"rel=\"prev\""),false);
f_check("first page: next to page 2",strpos($strnav,"href=\"award.php?awardid=12&amp;movie_page=2#movies\"")!==false,true);
$strnav=f_apilistpaginationhtml("award.php",array("awardid"=>12),"movie_page",f_apilistpageinfo(2,50,120),"movies",array());
f_check("middle page: previous to page 1",strpos($strnav,"rel=\"prev\" href=\"award.php?awardid=12#movies\"")!==false,true);
f_check("middle page: separator",strpos($strnav,"</a> · <a")!==false,true);
$strnav=f_apilistpaginationhtml("award.php",array("awardid"=>12),"movie_page",f_apilistpageinfo(3,50,120),"movies",array());
f_check("last page: no next",strpos($strnav,"rel=\"next\""),false);

echo "\n".$lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
