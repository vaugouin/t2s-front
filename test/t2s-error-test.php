<?php
/*
 * t2s-error-test.php - test for lib/t2s-error.inc.php
 *
 * Run it from the repository root, no database and no web server needed:
 *
 *     php test/t2s-error-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * WHY THIS FILE EXISTS
 * The search page printed the API's "error" field to visitors as it came. On 2026-12-07 a public
 * demo showed "Error: Complex entity resolution is required before SQL generation" on three
 * questions out of a hundred, and on two others a sentence announcing a result above a timeout
 * error. The API now sends a stable error_code and an answer written for the visitor; these
 * cases pin what the page prints for each code, for an API instance that predates the codes, and
 * for the errors that must keep their "Error: ..." line. They also check that the three fallback
 * sentences exist in English and in French, since a missing key prints as an empty line.
 */

require_once(__DIR__."/../lib/t2s-error.inc.php");

$lngchecks=0;
$lngfailures=0;

function f_check($strlabel,$strexpected,$stractual) {
	global $lngchecks,$lngfailures;
	$lngchecks++;
	if ($strexpected===$stractual) {
		echo "  ok    ".$strlabel."\n";
	} else {
		$lngfailures++;
		echo "  FAIL  ".$strlabel."\n";
		echo "        expected: ".var_export($strexpected,true)."\n";
		echo "        actual  : ".var_export($stractual,true)."\n";
	}
}

$arrlabels=array(
	"clarification"=>"CLARIFY",
	"unanswerable"=>"UNANSWERABLE",
	"timeout"=>"TIMEOUT"
);
$strlegacyerror="Complex entity resolution is required before SQL generation";

// ---------------------------------------------------------------------------
echo "\nKind of outcome\n";
f_check("clarification_needed","clarification",f_t2serrorkind(array("error"=>"Clarification needed: ...","error_code"=>"clarification_needed")));
f_check("unanswerable_question","unanswerable",f_t2serrorkind(array("error"=>"No reliable answer: ...","error_code"=>"unanswerable_question")));
f_check("sql_timeout","timeout",f_t2serrorkind(array("error"=>"The generated SQL query was interrupted after 60 s","error_code"=>"sql_timeout")));
f_check("the internal sentence with no code is the older API","legacy",f_t2serrorkind(array("error"=>$strlegacyerror,"error_code"=>null)));
f_check("the internal sentence, key absent","legacy",f_t2serrorkind(array("error"=>$strlegacyerror)));
f_check("a quota error is not a worded outcome","",f_t2serrorkind(array("error"=>"Error code: 429","error_code"=>"429")));
f_check("a transport error is not a worded outcome","",f_t2serrorkind(array("error"=>"Text2SQL API transport error: timeout","error_code"=>"timeout")));
f_check("an answer with no error","",f_t2serrorkind(array("error"=>"","answer"=>"Here are the films.")));
f_check("not an array","",f_t2serrorkind(null));

// ---------------------------------------------------------------------------
echo "\nSentence printed in place of the answer\n";
f_check("a clarification shows the question the API asks back",
	"Do you remember what happens in the scene with the bird or the snail?",
	f_t2serrorsentence(array("error"=>"Clarification needed: ...","error_code"=>"clarification_needed","answer"=>"Do you remember what happens in the scene with the bird or the snail?"),$arrlabels));
f_check("a clarification with no answer falls back on the fixed sentence","CLARIFY",
	f_t2serrorsentence(array("error"=>"Clarification needed: ...","error_code"=>"clarification_needed","answer"=>""),$arrlabels));
f_check("an unanswerable question shows the reason the API gives",
	"I cannot reliably identify films that pay homage to Vertigo (1958) from the available data.",
	f_t2serrorsentence(array("error"=>"No reliable answer: ...","error_code"=>"unanswerable_question","answer"=>"I cannot reliably identify films that pay homage to Vertigo (1958) from the available data."),$arrlabels));
f_check("an unanswerable question with no answer falls back on the fixed sentence","UNANSWERABLE",
	f_t2serrorsentence(array("error"=>"No reliable answer: ...","error_code"=>"unanswerable_question"),$arrlabels));
f_check("a timeout never keeps the sentence written before the query ran","TIMEOUT",
	f_t2serrorsentence(array("error"=>"The generated SQL query was interrupted after 60 s","error_code"=>"sql_timeout","answer"=>"Here are the actor and director pairs who worked together the most."),$arrlabels));
f_check("the older API never keeps its answer either","UNANSWERABLE",
	f_t2serrorsentence(array("error"=>$strlegacyerror,"answer"=>"Here are films tagged as parodies that are linked to another film as their source."),$arrlabels));
f_check("any other error keeps its own line","",
	f_t2serrorsentence(array("error"=>"Error code: 429","error_code"=>"429","answer"=>"Here are the films."),$arrlabels));
f_check("no error, nothing to say","",f_t2serrorsentence(array("error"=>"","answer"=>"Here are the films."),$arrlabels));
f_check("a missing label gives an empty sentence, so the error line comes back","",
	f_t2serrorsentence(array("error"=>"x","error_code"=>"sql_timeout"),array()));

// ---------------------------------------------------------------------------
echo "\nFallback sentences in both languages\n";
//The language file is read as text: including it needs the whole request context, and what is
//checked here is only that each key is declared twice, once per language array.
$strlanguagesource=(string)file_get_contents(__DIR__."/../lib/language.inc.php");
foreach (array("lib_t2s_error_clarification","lib_t2s_error_unanswerable","lib_t2s_error_timeout") as $strkey) {
	f_check($strkey." is declared in English and in French",2,substr_count($strlanguagesource,"'".$strkey."' =>"));
}
//The search page must ask for these three keys under the names this file expects.
$strpagesource=(string)file_get_contents(__DIR__."/../lib/text2sql-search.inc.php");
foreach (array("clarification","unanswerable","timeout") as $strkind) {
	f_check("the search page passes the ".$strkind." sentence",1,
		substr_count($strpagesource,"\"".$strkind."\" => (string)get_movie_string('lib_t2s_error_".$strkind."')"));
}

// ---------------------------------------------------------------------------
echo "\n".$lngchecks." checks, ".$lngfailures." failure(s).\n";
exit($lngfailures>0 ? 1 : 0);
?>
