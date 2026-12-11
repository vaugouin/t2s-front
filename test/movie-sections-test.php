<?php
/*
 * movie-sections-test.php - test for lib/movie-sections.inc.php
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/movie-sections-test.php      # needs node on the PATH for one check
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * A link of the section bar, or an address ending in #<section>, must land on an open
 * section: the bar carries a script that opens the <details> it points to.
 */

function f_htmlattr($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }
function f_htmlspecialchars($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }
require __DIR__."/../lib/movie-sections.inc.php";

$intfailures=0;
function f_check($blnok,$strlabel) {
	global $intfailures;
	echo ($blnok ? "ok   " : "FAIL ").$strlabel."\n";
	if (!$blnok) { $intfailures++; }
}

f_moviesectionreset();
$strbody=f_moviesectionopen("info","i","Information",1).f_moviesectionopen("watch","w","Where to watch").f_moviesectionclose();
$strbar=f_movieanchorbar();
f_check(strpos($strbar,'href="#watch"')!==false, "the bar links each section");
f_check(strpos($strbar,'<script>')!==false && strpos($strbar,'objsection.open=true')!==false, "the bar carries the script that opens the section");

$strjs=substr(f_movieanchorbarscript(),strlen('<script>'),-strlen('</script>'));
$strfile=tempnam(sys_get_temp_dir(),'anchor').'.js';
file_put_contents($strfile,$strjs);
exec("node --check ".escapeshellarg($strfile)." 2>&1",$arrout,$intcode);
@unlink($strfile);
f_check($intcode===0, "the script parses (node --check)");

exit($intfailures>0 ? 1 : 0);
