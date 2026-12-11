<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/t2slist-index.inc.php");

$inthttpcode=0;
$arrlists=f_t2slistindexfetch("",$inthttpcode);
if (is_array($arrlists)) {
	f_headerdisplay(get_movie_string('lib_all_lists'));
	echo "<h1>".get_movie_string('lib_all_lists').": ".count($arrlists)." ".get_movie_string('lib_list_item')."</h1>";
	foreach ($arrlists as $rstemplist) {
		echo f_t2slistindexrowhtml($rstemplist);
	}
	f_footerdisplay();
} else {
	$strmessage=f_t2slistindexfailuremessage($inthttpcode);
	f_headerdisplay($strmessage);
	echo "<h1>".$strmessage."</h1>";
}
?>
