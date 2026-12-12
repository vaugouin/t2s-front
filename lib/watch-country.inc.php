<?php

include_once(__DIR__."/work-properties-format.inc.php");

function f_watchcountryselectorhtml($strselectedcountry, $arrcountries, $arrhiddenfields,
		$strselectid, $strlabel, $strchooselabel, $strapplylabel) {
	$strselectedcountry=f_workpropertycountrycode($strselectedcountry);
	$strhtml="<form method=\"get\" class=\"work-property-country-form\">";
	foreach ((array)$arrhiddenfields as $strname=>$strvalue) {
		$strhtml.="<input type=\"hidden\" name=\"".f_workpropertyescape($strname).
			"\" value=\"".f_workpropertyescape($strvalue)."\">";
	}
	$strhtml.="<label for=\"".f_workpropertyescape($strselectid)."\"><strong>".
		f_workpropertyescape($strlabel).":</strong></label> ";
	$strhtml.="<select id=\"".f_workpropertyescape($strselectid)."\" name=\"watch_country\">";
	$strhtml.="<option value=\"\"".($strselectedcountry===""?" selected":"").">".
		f_workpropertyescape($strchooselabel)."</option>";
	foreach ((array)$arrcountries as $strcountrycode=>$strcountryname) {
		$strcountrycode=f_workpropertycountrycode($strcountrycode);
		if ($strcountrycode=="") {
			continue;
		}
		$strhtml.="<option value=\"".f_workpropertyescape($strcountrycode)."\"".
			($strcountrycode===$strselectedcountry?" selected":"").">".
			f_workpropertyescape($strcountryname)." (".f_workpropertyescape($strcountrycode).")</option>";
	}
	$strhtml.="</select> <button type=\"submit\">".f_workpropertyescape($strapplylabel)."</button></form>";
	return $strhtml;
}

?>
