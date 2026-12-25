<?php
//Links of the person who builds the site, shown on the About page. They are configuration
//(SITE_AUTHOR_LINKS in .env), never written in the code.
//
//No side effect: test/site-author-test.php loads this file on its own.

if (!function_exists('f_siteauthorlinks')) {
	function f_siteauthorlinks($strconfig) {
		//Purpose: Read the list of links of the configuration
		//Params:	$strconfig: value of SITE_AUTHOR_LINKS, entries Label=https://address separated by commas
		//Returns: list of array("label"=>...,"url"=>...), in the order written. An entry without a
		//			label, or whose address is not http(s), is skipped. The address may hold "=".
		$arrlinks=array();
		foreach (explode(",",(string)$strconfig) as $strentry) {
			$arrparts=explode("=",$strentry,2);
			$strlabel=trim($arrparts[0]);
			$strurl=(isset($arrparts[1]) ? trim($arrparts[1]) : "");
			if ($strlabel=="" || !preg_match('/^https?:\/\/[^\s]+$/i',$strurl)) {
				continue;
			}
			$arrlinks[]=array("label"=>$strlabel,"url"=>$strurl);
		}
		return $arrlinks;
	}
}

if (!function_exists('f_siteauthorlinkshtml')) {
	function f_siteauthorlinkshtml($strconfig) {
		//Purpose: The same links as an HTML list
		//Params:	$strconfig: see f_siteauthorlinks()
		//Returns: a <ul>, "" when there is no usable link
		$strhtml="";
		foreach (f_siteauthorlinks($strconfig) as $arrlink) {
			$strhtml.="<li><a href=\"".htmlspecialchars($arrlink["url"],ENT_QUOTES,'UTF-8')."\" target=\"_blank\" rel=\"noreferrer\">".htmlspecialchars($arrlink["label"],ENT_QUOTES,'UTF-8')."</a></li>";
		}
		return ($strhtml!="") ? "<ul>".$strhtml."</ul>" : "";
	}
}
?>
