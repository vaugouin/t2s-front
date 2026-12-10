<?php
/*
 * t2s-error.inc.php - what the search page says when the API returns an error meant for a visitor
 *
 * Side-effect-free helpers, no database and no output: test/t2s-error-test.php runs them alone.
 *
 * The search API answers some questions with no row and a non-empty "error": it could not tell
 * which film, series or person is meant, the database holds nothing that answers the question as
 * asked, or the query was interrupted because it was too heavy. The page used to print that
 * field as it came, after "Error: ". On 2026-12-07, three questions out of a hundred asked on a
 * public demo showed "Error: Complex entity resolution is required before SQL generation", a
 * sentence written for whoever maintains the pipeline, and two others showed a sentence
 * announcing a result above a timeout error and a red "No".
 *
 * The API now gives these outcomes a stable "error_code" and an "answer" written for the person
 * who asked. This file turns the code into the sentence the page prints in place of the answer;
 * the raw "error" moves into the trace block, where the copy button still finds it. Any other
 * error keeps its "Error: ..." line: a failure nobody has worded yet must stay visible.
 */

if (!function_exists('f_t2serrorkind')) {
	function f_t2serrorkind($arrresponse) {
		//Purpose: Name the visitor-facing outcome an API answer carries, when it carries one
		//Params:	$arrresponse: Decoded body of /search/text2sql, as f_movietext2sqlsearch() returns it
		//Returns: "clarification", "unanswerable", "timeout", "legacy" or ""
		//
		//"legacy" is an API instance that predates the codes: it still sends the internal sentence
		//with no error_code. Two instances serve this front and they are not updated at the same
		//time, so the old shape has to be recognised for as long as one of them can send it.
		if (!is_array($arrresponse)) {
			return "";
		}
		$strcode=isset($arrresponse['error_code'])?trim((string)$arrresponse['error_code']):"";
		$strerror=isset($arrresponse['error'])?trim((string)$arrresponse['error']):"";
		if ($strcode==="clarification_needed") {
			return "clarification";
		}
		if ($strcode==="unanswerable_question") {
			return "unanswerable";
		}
		if ($strcode==="sql_timeout") {
			return "timeout";
		}
		if ($strcode==="" && stripos($strerror,"Complex entity resolution is required")===0) {
			return "legacy";
		}
		return "";
	}
}

if (!function_exists('f_t2serrorsentence')) {
	function f_t2serrorsentence($arrresponse,$arrlabels) {
		//Purpose: Give the sentence a visitor reads for an API answer that ends on a worded error
		//Params:	$arrresponse: Decoded body of /search/text2sql
		//			$arrlabels: Localized fallback sentences, keys clarification, unanswerable, timeout
		//Returns: The sentence to print in place of the answer, or "" when the error is not one of
		//			these (the page then prints its "Error: ..." line as before)
		$strkind=f_t2serrorkind($arrresponse);
		if ($strkind==="") {
			return "";
		}
		$stranswer=isset($arrresponse['answer'])?trim((string)$arrresponse['answer']):"";
		$strlabelkey=$strkind;
		if ($strkind==="clarification" || $strkind==="unanswerable") {
			//With a code, the API wrote "answer" for the visitor: the question the model asks
			//back, or the reason the database cannot answer. It is more specific than any fixed
			//sentence, so it wins.
			if ($stranswer!=="") {
				return $stranswer;
			}
		} elseif ($strkind==="legacy") {
			//Without a code, "answer" cannot be trusted: on a refused query the older API left
			//the sentence written before the refusal ("Here are films tagged as parodies..."),
			//with no row under it. The fixed sentence is the only honest one.
			$strlabelkey="unanswerable";
		}
		//A timeout always takes the fixed sentence, for the same reason: an older API kept the
		//sentence that announced the result of a query that never finished.
		return isset($arrlabels[$strlabelkey])?trim((string)$arrlabels[$strlabelkey]):"";
	}
}
?>
