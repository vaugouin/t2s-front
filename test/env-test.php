<?php
/*
 * env-test.php - test for the yes / no settings of lib/env.inc.php
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/env-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * T2S_TMDB_INCLUDE_ADULT decides whether the TMDb searches return adult titles and persons. Its
 * absence must mean "false", and a value that is not clearly yes must never turn it on.
 */

require_once(__DIR__."/../lib/env.inc.php");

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

function f_setenv($strvalue) {
	if ($strvalue===null) {
		unset($_ENV["T2S_TMDB_INCLUDE_ADULT"]);
		putenv("T2S_TMDB_INCLUDE_ADULT");
	} else {
		$_ENV["T2S_TMDB_INCLUDE_ADULT"]=$strvalue;
	}
}

echo "\nT2S_TMDB_INCLUDE_ADULT\n";
f_setenv(null);
f_check("absent: false",f_tmdbincludeadult(),"false");
foreach (array("true","TRUE"," 1 ","yes","On") as $strvalue) {
	f_setenv($strvalue);
	f_check("'".$strvalue."': true",f_tmdbincludeadult(),"true");
}
foreach (array("false","0","no","off","","maybe","ture") as $strvalue) {
	f_setenv($strvalue);
	f_check("'".$strvalue."': false",f_tmdbincludeadult(),"false");
}

echo "\nf_envbool default\n";
f_setenv("");
f_check("empty takes the default true",f_envbool("T2S_TMDB_INCLUDE_ADULT",true),true);
f_setenv("off");
f_check("an explicit no wins over the default",f_envbool("T2S_TMDB_INCLUDE_ADULT",true),false);
f_setenv(null);

echo "\n".$lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
