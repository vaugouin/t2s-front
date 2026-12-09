<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time', -1);

//This page reads all its data from the API: no database connection is opened for it.
//A provider is known through the watch providers of the read-model titles: its name and
//logo, the countries where it offers them, and its titles in the viewing country.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/movie-sections.inc.php");
include_once(__DIR__."/work-properties-format.inc.php");
include_once(__DIR__."/watch-country.inc.php");
include_once(__DIR__."/api-work-blocks.inc.php");

$lngproviderid=f_apirequestlong("providerid");
if ($lngproviderid<=0) {
	$strmessage=get_movie_string('lib_providerid_not_set');
	f_headerdisplay($strmessage);
	echo "<h1>".f_workpropertyescape($strmessage)."</h1>";
	exit;
}
$arrwatchcountryoptions=f_apiwatchcountryoptions($struilang);
$strwatchcountry=f_apiwatchcountryresolve($arrwatchcountryoptions);
$lngproviderrowsperpage=50;
$lngmoviepage=max(1, f_apirequestlong("movie_page"));
$lngseriepage=max(1, f_apirequestlong("serie_page"));
$arrapiquery=array("ui_language"=>$struilang, "movie_page"=>$lngmoviepage,
	"serie_page"=>$lngseriepage, "rows_per_page"=>$lngproviderrowsperpage);
if ($strwatchcountry!=="") {
	$arrapiquery["watch_country"]=$strwatchcountry;
}
$inthttpcode=0;
$strapierror="";
$arrapiprovider=f_apiget("/providers/".$lngproviderid, $arrapiquery, $inthttpcode, $strapierror);
if (!is_array($arrapiprovider) || !is_array($arrapiprovider["provider"] ?? null)) {
	$strmessage=get_movie_string($inthttpcode==404 ? 'lib_provider_not_found' : 'lib_api_not_available');
	f_headerdisplay($strmessage);
	echo "<h1>".f_workpropertyescape($strmessage)."</h1>";
	exit;
}

$arrprovider=$arrapiprovider["provider"];
$strprovidername=trim((string)($arrprovider['PROVIDER_NAME'] ?? ""));
if ($strprovidername==="") {
	$strprovidername=get_movie_string('lib_watch_provider')." #".$lngproviderid;
}
$strproviderlogopath=trim((string)($arrprovider['LOGO_PATH'] ?? ""));
$strproviderupdated=trim(f_apitimestamp($arrprovider['TIM_PROVIDER_UPDATED'] ?? ""));
$strprovidersyntheticimagepath=trim((string)($arrprovider['SYNTHETIC_IMAGE_PATH'] ?? ""));
if ($strprovidersyntheticimagepath!=="") {
	$strprovidersyntheticimagepath="/".ltrim($strprovidersyntheticimagepath, "/");
}
$arrproviderregions=(array)($arrapiprovider["regions"] ?? array());

//Each list keeps the page the API settled on, brought back within the last page
$arrproviderlists=array();
foreach (array("movie"=>"movies", "serie"=>"series") as $strworktype=>$strkey) {
	$arrlist=(array)($arrapiprovider[$strkey] ?? array());
	$lngtotal=(int)($arrlist["total_rows"] ?? 0);
	$lngpage=(int)($arrlist["page"] ?? 1);
	$arrproviderlists[$strworktype]=array(
		"rows"=>(array)($arrlist["rows"] ?? array()),
		"pageinfo"=>f_workpropertypaginationinfo($lngpage, $lngproviderrowsperpage, $lngtotal)
	);
}
$lngmoviepage=$arrproviderlists["movie"]["pageinfo"]["page"];
$lngseriepage=$arrproviderlists["serie"]["pageinfo"]["page"];

$arrsocialprovider=array();
if ($strprovidersyntheticimagepath!=="") {
	$arrsocialprovider['image']=f_socialimageurl($strprovidersyntheticimagepath);
} elseif ($strproviderlogopath!=="") {
	$arrsocialprovider['image']=f_socialimageurl($strtmdbimagespathbaseurl.$strproviderlogopath);
}
if (isset($arrsocialprovider['image'])) {
	$arrsocialprovider['imagealt']=$strprovidername;
}
f_headerdisplay($strprovidername, "", $arrsocialprovider);
echo "<h1>".f_workpropertyescape(get_movie_string('lib_provider_name')).": ".
	f_workpropertyescape($strprovidername)."</h1>";

if ($strprovidersyntheticimagepath!=="") {
	echo "<p><a href=\"".f_htmlattr($strprovidersyntheticimagepath).
		"\" target=\"_blank\" rel=\"noreferrer\"><img src=\"".
		f_htmlattr($strprovidersyntheticimagepath)."\" alt=\"".
		f_htmlattr($strprovidername)."\" width=\"300\"></a></p>";
} elseif ($strproviderlogopath!=="") {
	$strprovideroriginalurl=$strtmdbimagesoriginalpathbaseurl.$strproviderlogopath;
	$strproviderdisplayurl=$strtmdbimagespathbaseurl.$strproviderlogopath;
	echo "<p><a href=\"".f_htmlattr($strprovideroriginalurl).
		"\" target=\"_blank\" rel=\"noreferrer\"><img src=\"".
		f_htmlattr($strproviderdisplayurl)."\" alt=\"".
		f_htmlattr($strprovidername)."\" style=\"background-color:white;\"></a></p>";
}

f_moviesectionreset(array("info","works","regions"));
ob_start();
echo f_moviesectionopen("info","🪪",get_movie_string('lib_movie_section_tmdb'),1);
echo "<p><strong>".f_workpropertyescape(get_movie_string('lib_provider_id')).
	":</strong> ".$lngproviderid."</p>";
if ($strproviderupdated!=="") {
	echo "<p><strong>".f_workpropertyescape(get_movie_string('lib_provider_record_updated')).
		":</strong> ".f_workpropertyescape($strproviderupdated)."</p>";
}

echo f_moviesectionopen("regions","🌍",f_workpropertyescape(get_movie_string('lib_provider_regions')));
if (count($arrproviderregions)===0) {
	echo "<p>".f_workpropertyescape(get_movie_string('lib_provider_regions_empty'))."</p>";
} else {
	$arrregioncountrylabels=array();
	foreach ($arrproviderregions as $arrregion) {
		$strregioncountry=f_workpropertycountrycode($arrregion['COUNTRY_CODE'] ?? "");
		if ($strregioncountry!=="" && !isset($arrregioncountrylabels[$strregioncountry])) {
			$strregionname=trim((string)($arrregion['COUNTRY_NAME'] ?? ""));
			$arrregioncountrylabels[$strregioncountry]=($strregionname!=="" ? $strregionname :
				($arrwatchcountryoptions[$strregioncountry] ?? $strregioncountry));
		}
	}
	echo f_workpropertyproviderregionshtml(
		$arrproviderregions,
		$arrregioncountrylabels,
		array(
			"movie"=>get_movie_string('lib_provider_catalog_movie'),
			"serie"=>get_movie_string('lib_provider_catalog_serie')
		),
		get_movie_string('lib_provider_priority')
	);
}

echo f_moviesectionopen("works","🎬",f_workpropertyescape(get_movie_string('lib_provider_available_works')),1);
echo f_watchcountryselectorhtml(
	$strwatchcountry,
	$arrwatchcountryoptions,
	array("providerid"=>$lngproviderid),
	"provider-watch-country",
	get_movie_string('lib_watch_country'),
	get_movie_string('lib_watch_country_choose'),
	get_movie_string('lib_watch_country_apply')
);
if ($strwatchcountry==="") {
	echo "<p>".f_workpropertyescape(get_movie_string('lib_provider_choose_country'))."</p>";
} else {
	$arrwatchmodelabels=array(
		"flatrate"=>get_movie_string('lib_watch_mode_flatrate'),
		"free"=>get_movie_string('lib_watch_mode_free'),
		"ads"=>get_movie_string('lib_watch_mode_ads'),
		"rent"=>get_movie_string('lib_watch_mode_rent'),
		"buy"=>get_movie_string('lib_watch_mode_buy')
	);
	$arrpaginationlabels=array(
		"summary"=>get_movie_string('lib_provider_pagination_summary'),
		"previous"=>get_movie_string('lib_provider_pagination_previous'),
		"next"=>get_movie_string('lib_provider_pagination_next')
	);
	foreach (array(
		"movie"=>array("provider-movies", 'lib_provider_catalog_movie', 'lib_provider_no_movies'),
		"serie"=>array("provider-series", 'lib_provider_catalog_serie', 'lib_provider_no_series')
	) as $strworktype=>$arrlabels) {
		$arrpageinfo=$arrproviderlists[$strworktype]["pageinfo"];
		echo "<h3 id=\"".$arrlabels[0]."\">".
			f_workpropertyescape(get_movie_string($arrlabels[1])).
			" (".$arrpageinfo["total_rows"].")</h3>";
		echo f_workpropertyproviderworkshtml(
			$arrproviderlists[$strworktype]["rows"], $strworktype, $arrwatchmodelabels,
			$strtmdbimagespathbaseurl, get_movie_string($arrlabels[2]),
			$strwatchcountry);
		echo f_workpropertyproviderpaginationhtml(
			$lngproviderid, $strwatchcountry, $strworktype, $arrpageinfo,
			$lngmoviepage, $lngseriepage,
			array_merge($arrpaginationlabels, array(
				"aria"=>get_movie_string($arrlabels[1]))));
	}
}
echo "<p><small>".f_workpropertyescape(get_movie_string('lib_watch_providers_attribution')).
	"</small></p>";
echo f_moviesectionclose();
//The anchor bar is built from the sections seen: it goes before the buffered body
$strfichebody=ob_get_clean();
echo f_movieanchorbar();
echo $strfichebody;
f_footerdisplay();

?>
