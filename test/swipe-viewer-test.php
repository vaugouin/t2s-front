<?php
/*
 * swipe-viewer-test.php - test for lib/swipe-viewer.inc.php
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/swipe-viewer-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * The lead picture of the movie, series and person pages shows every poster or portrait of the
 * record. These cases pin the order of the pictures (the record's own first, no duplicate), the
 * markup without script (the single linked picture of before, controls hidden), the escaping of
 * the data attribute, and the script itself, which node --check must parse. The node step is
 * skipped, loudly, when node is not on the PATH. A skip is not a pass.
 */

require_once(__DIR__."/../lib/swipe-viewer.inc.php");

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

function f_nodecheck($strlabel,$strcode) {
	global $lngchecks,$lngfailures;
	$arrversion=array();
	$lngstatus=1;
	exec("node --version 2>&1",$arrversion,$lngstatus);
	if ($lngstatus!==0) {
		echo "SKIP node --check, ".$strlabel." (node is not on the PATH; a skip is not a pass)\n";
		return;
	}
	$strtempfile=tempnam(sys_get_temp_dir(),"swipe").".js";
	file_put_contents($strtempfile,$strcode);
	$arroutput=array();
	$lngstatus=1;
	exec("node --check ".escapeshellarg($strtempfile)." 2>&1",$arroutput,$lngstatus);
	@unlink($strtempfile);
	$lngchecks++;
	if ($lngstatus!==0) {
		$lngfailures++;
		echo "FAIL node --check rejected ".$strlabel."\n     ".implode("\n     ",$arroutput)."\n";
	}
}

echo "\nOrder of the pictures\n";
$arrposters=array(
	array("IMAGE_PATH"=>"/b.jpg","LANG"=>"en"),
	array("IMAGE_PATH"=>"/a.jpg","LANG"=>"fr"),
	array("IMAGE_PATH"=>"","LANG"=>"de"),
	array("LANG"=>"it"),
	"not a row",
	array("IMAGE_PATH"=>"/c.jpg"),
	array("IMAGE_PATH"=>"/b.jpg")
);
f_check("own picture first, list after, no duplicate, no empty",f_swipeviewerpaths("/a.jpg",$arrposters),array("/a.jpg","/b.jpg","/c.jpg"));
f_check("no own picture: the list alone",f_swipeviewerpaths("",$arrposters),array("/b.jpg","/a.jpg","/c.jpg"));
f_check("no list: the own picture alone",f_swipeviewerpaths("/a.jpg",null),array("/a.jpg"));
f_check("nothing at all",f_swipeviewerpaths("",array()),array());
f_check("paths are trimmed",f_swipeviewerpaths(" /a.jpg ",array(array("IMAGE_PATH"=>"/a.jpg"))),array("/a.jpg"));

echo "\nMarkup\n";
f_check("no picture, no markup",f_swipeviewerhtml(array(),"https://i/w342","https://i/original","X"),"");
$strone=f_swipeviewerhtml(array("/a.jpg"),"https://i/w342","https://i/original","Alien (1979)");
f_check("one picture: the linked picture",strpos($strone,"<a href=\"https://i/original/a.jpg\" target=\"_blank\" rel=\"noreferrer\"><img src=\"https://i/w342/a.jpg\" alt=\"Alien (1979)\"")!==false,true);
f_check("one picture: no control",strpos($strone,"<button"),false);
$strmany=f_swipeviewerhtml(array("/a.jpg","/b.jpg","/c.jpg"),"https://i/w342","https://i/original","Alien (1979)",array("background"=>"white","labels"=>array("previous"=>"Image précédente")));
f_check("several pictures: the first one shown",strpos($strmany,"src=\"https://i/w342/a.jpg\"")!==false,true);
f_check("several pictures: four controls, all hidden",substr_count($strmany," hidden>"),4);
f_check("counter",strpos($strmany,">1 / 3</span>")!==false,true);
f_check("label given",strpos($strmany,"aria-label=\"Image précédente\"")!==false,true);
f_check("default label kept",strpos($strmany,"aria-label=\"Next image\"")!==false,true);
f_check("background",strpos($strmany,"style=\"background-color: white;\"")!==false,true);
preg_match('/data-t2sswipe="([^"]*)"/',$strmany,$arrmatch);
$arrdata=json_decode(html_entity_decode($arrmatch[1] ?? "",ENT_QUOTES),true);
f_check("data attribute decodes",is_array($arrdata),true);
f_check("data: paths",$arrdata["paths"] ?? null,array("/a.jpg","/b.jpg","/c.jpg"));
f_check("data: no auto start by default",$arrdata["auto"] ?? null,false);
$strauto=f_swipeviewerhtml(array("/a.jpg","/b.jpg"),"u","o","P",array("autostart"=>true));
preg_match('/data-t2sswipe="([^"]*)"/',$strauto,$arrmatch);
$arrdata=json_decode(html_entity_decode($arrmatch[1] ?? "",ENT_QUOTES),true);
f_check("data: auto start asked",$arrdata["auto"] ?? null,true);
$strhostile=f_swipeviewerhtml(array("/a\"b.jpg","/<x>.jpg"),"u","o","A \"quoted\" <b>title</b>",array("labels"=>array("start"=>"</script><b>")));
f_check("no raw tag from the title",strpos($strhostile,"<b>"),false);
f_check("no raw quote breaking the data attribute",preg_match('/data-t2sswipe="[^"]*"/',$strhostile),1);
f_check("no closing script tag",stripos($strhostile,"</script"),false);

echo "\nBackdrop\n";
$strbackdrop=f_swipeviewerhtml(array("/a.jpg","/b.jpg"),"u","o","P",array("kind"=>"backdrop"));
f_check("backdrop class",strpos($strbackdrop,"class=\"t2sSwipeViewer t2sSwipeBackdrop\"")!==false,true);
f_check("poster has no backdrop class",strpos($strmany,"t2sSwipeBackdrop"),false);

echo "\nScript\n";
$strjs=f_swipeviewerjs();
f_check("a second copy leaves a viewer already set up alone",strpos($strjs,"data-t2sswipeinit")!==false,true);
f_check("one script block",substr_count($strjs,"<script>")===1 && substr_count($strjs,"</script>")===1,true);
f_nodecheck("the viewer script",preg_replace('#^\s*<script>|</script>\s*$#','',$strjs));

echo "\n".$lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
