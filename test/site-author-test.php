<?php
/*
 * site-author-test.php - test for lib/site-author.inc.php and the strings of the About page
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/site-author-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 */

require_once(__DIR__."/../lib/site-author.inc.php");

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

echo "\nLinks\n";
f_check("nothing configured",f_siteauthorlinks(""),array());
f_check("nothing configured, no list",f_siteauthorlinkshtml(""),"");
f_check("two links, spaces trimmed, = kept in the address",f_siteauthorlinks(" Blog = https://example.com/a?b=c , Code=http://example.com"),
	array(array("label"=>"Blog","url"=>"https://example.com/a?b=c"),array("label"=>"Code","url"=>"http://example.com")));
f_check("no label, no address, other scheme: skipped",f_siteauthorlinks("=https://example.com,Blog,X=javascript:alert(1)"),array());
f_check("the label and the address are escaped",f_siteauthorlinkshtml("<b>=https://example.com/\"x"),
	"<ul><li><a href=\"https://example.com/&quot;x\" target=\"_blank\" rel=\"noreferrer\">&lt;b&gt;</a></li></ul>");

echo "\nStrings of the About page\n";
$strlanguages=file_get_contents(__DIR__."/../lib/language.inc.php");
$strabout=file_get_contents(__DIR__."/../lib/about.inc.php");
preg_match_all("/get_movie_string\\('(lib_about[a-z_]*[a-z])'\\)/",$strabout,$arrmatches);
$arrkeys=$arrmatches[1];
foreach (array("stack_collect","stack_prepare","stack_translate","stack_show","stack_measure","method_agents","method_measure","method_feedback","method_open") as $strkey) {
	$arrkeys[]="lib_about_".$strkey;
}
foreach (array_unique($arrkeys) as $strkey) {
	f_check($strkey.": in both languages",substr_count($strlanguages,"'".$strkey."' =>"),2);
}

echo "\n".$lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
?>
