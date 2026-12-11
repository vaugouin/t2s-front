<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/t2slist-index.inc.php");

$strsearch=f_apirequeststring("search");

f_headerdisplay(get_movie_string('lib_list_search'));
echo "<h1><a href=\"list-search.php\">".get_movie_string('lib_list_search')."</a></h1>";
echo "<form method=\"GET\" name=\"frmmain\">";
echo "<strong>".get_movie_string('lib_search_prompt')."</strong>&nbsp;";
echo "<input type=\"text\" name=\"search\" id=\"search\" value=\"".f_htmlattr($strsearch)."\" class=\"responsive-input\" placeholder=\"".f_htmlattr(get_movie_string("lib_t2s_search_placeholder"))."\" maxlength=\"500\">";
echo "<br />";
echo "<input type=\"submit\" name=\"val\" value=\"".f_htmlattr(get_movie_string('lib_search_button'))."\" >";
echo "</form>";
if ($strsearch!="") {
	$inthttpcode=0;
	$arrlists=f_t2slistindexfetch($strsearch,$inthttpcode);
	if (is_array($arrlists)) {
		foreach ($arrlists as $rstemplist) {
			echo f_t2slistindexrowhtml($rstemplist);
		}
	} else {
		echo "<p>".f_t2slistindexfailuremessage($inthttpcode)."</p>";
	}
}

echo "<h1>".get_movie_string('lib_search_examples')."</h1>";
echo f_searchlink("BBC");
echo f_searchlink("IMDb");
echo f_searchlink("Sight");
echo f_searchlink("Library of Congress");

f_footerdisplay();
?>
