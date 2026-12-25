<?php
/*
 * byok-test.php - test for lib/byok.inc.php, the demo mode where the visitor brings their own
 * keys (OpenAI, Google, Anthropic).
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/byok-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 *
 * Pinned here: the shape of a key, the cookie read back, the cookie path that keeps the key inside
 * its prefix, the return URL that never leaves the folder (no open redirect), and the wiring of
 * global-light (the site's key is never used in the demo mode) and of the search page (without a
 * key, only the API's cache is read).
 */

require_once(__DIR__."/../lib/byok.inc.php");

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

$strgoodkey="sk-proj-".str_repeat("a",40);

echo "\nShape of a key\n";
f_check("project key",f_byokkeywellformed($strgoodkey),true);
f_check("legacy key",f_byokkeywellformed("sk-".str_repeat("B",48)),true);
f_check("too short",f_byokkeywellformed("sk-abc"),false);
f_check("space inside",f_byokkeywellformed("sk-proj-".str_repeat("a",20)." x"),false);
f_check("line break, the header injection case",f_byokkeywellformed($strgoodkey."\r\nX-Evil: 1"),false);
f_check("not a string",f_byokkeywellformed(null),false);

echo "\nThe cookie\n";
f_check("cookie read back",f_byokcookiekey(array(f_byokcookiename()=>$strgoodkey)),$strgoodkey);
f_check("cookie trimmed",f_byokcookiekey(array(f_byokcookiename()=>" ".$strgoodkey." ")),$strgoodkey);
f_check("no cookie",f_byokcookiekey(array()),"");
f_check("malformed cookie counts as none",f_byokcookiekey(array(f_byokcookiename()=>"x y")),"");
f_check("not an array",f_byokcookiekey(null),"");
f_check("cookie path is the folder of the page",f_byokcookiepath("/demo/openai-key.php"),"/demo/");
f_check("cookie path at the root",f_byokcookiepath("/openai-key.php"),"/");
f_check("nested folder",f_byokcookiepath("/a/b/index.php"),"/a/b/");

$arrdemomap=array(
	array("prefix"=>"/en/","lang"=>"en","private"=>0,"byok"=>0),
	array("prefix"=>"/demo/","lang"=>"en","private"=>0,"byok"=>1),
	array("prefix"=>"/demo-fr/","lang"=>"fr","private"=>0,"byok"=>1),
	array("prefix"=>"/staff/","lang"=>"en","private"=>1,"byok"=>1)
);
f_check("the key cookie goes to every demo prefix, and to no other",f_byokcookiepaths($arrdemomap,"/demo/openai-key.php"),array("/demo/","/demo-fr/"));
f_check("no demo prefix in the map: the folder of the page",f_byokcookiepaths(array(),"/demo/openai-key.php"),array("/demo/"));
echo "\nA POST from another site\n";
f_check("same origin",f_byoksamesiterequest(array("HTTP_SEC_FETCH_SITE"=>"same-origin","HTTP_ORIGIN"=>"https://demo.example.org","HTTP_HOST"=>"demo.example.org")),true);
f_check("cross-site fetch metadata",f_byoksamesiterequest(array("HTTP_SEC_FETCH_SITE"=>"cross-site","HTTP_HOST"=>"demo.example.org")),false);
f_check("same-site but another subdomain",f_byoksamesiterequest(array("HTTP_SEC_FETCH_SITE"=>"same-site","HTTP_HOST"=>"demo.example.org")),false);
f_check("origin of another host",f_byoksamesiterequest(array("HTTP_ORIGIN"=>"https://evil.example","HTTP_HOST"=>"demo.example.org")),false);
f_check("origin null",f_byoksamesiterequest(array("HTTP_ORIGIN"=>"null","HTTP_HOST"=>"demo.example.org")),false);
f_check("old browser, neither header",f_byoksamesiterequest(array("HTTP_HOST"=>"demo.example.org")),true);
f_check("a configured path replaces the prefixes",f_byokcookiepaths($arrdemomap,"/demo/openai-key.php","/"),array("/"));
f_check("a configured path gets its trailing slash",f_byokcookiepaths($arrdemomap,"/demo/openai-key.php","/demo"),array("/demo/"));
f_check("a configured path that is not a plain path is ignored",f_byokcookiepaths($arrdemomap,"/demo/openai-key.php","/; Domain=x"),array("/demo/","/demo-fr/"));
f_check("an empty configured path keeps the prefixes",f_byokcookiepaths($arrdemomap,"/demo/openai-key.php",""),array("/demo/","/demo-fr/"));

echo "\nThree providers\n";
f_check("cookie names, shared with the voice agent",array(f_byokcookiename(),f_byokcookiename("google"),f_byokcookiename("anthropic")),array("t2sopenaikey","t2sgooglekey","t2santhropickey"));
f_check("an unknown provider is OpenAI",f_byokcookiename("evil"),"t2sopenaikey");
$strgooglekey="AIza".str_repeat("g",35);
$stranthropickey="sk-ant-api03-".str_repeat("c",40);
f_check("a Google key has the shape",f_byokkeywellformed($strgooglekey),true);
f_check("an Anthropic key has the shape",f_byokkeywellformed($stranthropickey),true);
f_check("each provider reads its own cookie",f_byokcookiekeys(array("t2sopenaikey"=>$strgoodkey,"t2santhropickey"=>$stranthropickey)),array("openai"=>$strgoodkey,"google"=>"","anthropic"=>$stranthropickey));
$arrcheck=f_byokcheckrequest($strgooglekey,"google");
f_check("Google is checked on its models list, key in x-goog-api-key, 400 means refused",array($arrcheck["url"],$arrcheck["headers"][0],in_array(400,$arrcheck["refused"],true)),array("https://generativelanguage.googleapis.com/v1beta/models","x-goog-api-key: ".$strgooglekey,true));
$arrcheck=f_byokcheckrequest($stranthropickey,"anthropic");
f_check("Anthropic is checked on its models list, with the version header",array($arrcheck["url"],$arrcheck["headers"]),array("https://api.anthropic.com/v1/models",array("x-api-key: ".$stranthropickey,"anthropic-version: 2023-06-01")));
$arrcheck=f_byokcheckrequest($strgoodkey,"openai");
f_check("OpenAI as before",array($arrcheck["url"],$arrcheck["headers"]),array("https://api.openai.com/v1/models",array("Authorization: Bearer ".$strgoodkey)));

echo "\nThe one form, a tab per provider\n";
function get_movie_string($strkey) { return $strkey==='lib_byok_label' ? '%s API key' : $strkey; }
function f_htmlattr($str) { return htmlspecialchars((string)$str,ENT_QUOTES,'UTF-8'); }
$strform=f_byokformhtml("index.php?search=x","",array("google"=>true),"anthropic");
f_check("three tabs, three panels, three forms posting to their own page",array(substr_count($strform,'role="tab"'),substr_count($strform,'role="tabpanel"'),substr_count($strform,'action="openai-key.php"'),substr_count($strform,'action="google-key.php"'),substr_count($strform,'action="anthropic-key.php"')),array(3,3,1,2,1));
f_check("the tab asked for is open, the others hidden",array(strpos($strform,'aria-selected="true" data-provider="anthropic"')!==false,strpos($strform,'id="t2sbyokpanel-anthropic" aria-labelledby="t2sbyoktab-anthropic">')!==false,substr_count($strform,'" hidden>')),array(true,true,2));
f_check("a provider mark per tab",substr_count($strform,'<svg class="t2s-byok-logo"'),3);
f_check("forget only where a key is stored",substr_count($strform,'value="forget"'),1);
f_check("no key is ever printed",strpos($strform,"AIza")!==false && strpos($strform,'placeholder="AIza..."')===false,false);
f_check("the older int call still works",substr_count(f_byokformhtml("index.php","",1,"openai"),'value="forget"'),1);

echo "\nThe return URL stays in the folder\n";
f_check("search page kept",f_byokreturnurl("index.php?search=Who+directed+Alien%3F"),"index.php?search=Who+directed+Alien%3F");
f_check("another page kept",f_byokreturnurl("movie.php?id=348"),"movie.php?id=348");
f_check("absolute URL refused",f_byokreturnurl("https://example.org/"),"index.php");
f_check("protocol-relative refused",f_byokreturnurl("//example.org/index.php"),"index.php");
f_check("path refused",f_byokreturnurl("/other/index.php"),"index.php");
f_check("parent folder refused",f_byokreturnurl("../index.php"),"index.php");
f_check("line break refused",f_byokreturnurl("index.php?x=1\r\nLocation: https://example.org/"),"index.php");
f_check("not a php page refused",f_byokreturnurl("javascript:alert(1)"),"index.php");
f_check("empty gives the home page",f_byokreturnurl(""),"index.php");
f_check("request page from REQUEST_URI",f_byokrequestpage("/demo/index.php?search=x"),"index.php?search=x");
f_check("request page of a folder",f_byokrequestpage("/demo/"),"index.php");
f_check("request page of a folder with a query",f_byokrequestpage("/demo/?search=x"),"index.php?search=x");

echo "\nWiring\n";
$strgloballight=file_get_contents(__DIR__."/../lib/global-light.inc.php");
$lngposstate=strpos($strgloballight,'$intbyok=$arrprefixstate["byok"];');
f_check("global-light reads the mode from the prefix map",$lngposstate!==false,true);
f_check("global-light replaces the site's keys with the visitor's in the demo mode",strpos($strgloballight,"if (\$intbyok) {\n\t\$arrt2skeys=f_byokcookiekeys(\$_COOKIE);\n")!==false,true);
f_check("public mode sends no Google nor Anthropic key of the site",strpos($strgloballight,"} else {\n\t\$arrt2skeys=array(\"openai\"=>(string)\$stropenaiapikey,\"google\"=>\"\",\"anthropic\"=>\"\");")!==false,true);
f_check("the search call sends only the keys its models need",strpos($strgloballight,"\$arrkeyheaders=f_mckeyheaders(\$arrsentmodels,\$arrt2skeys);")!==false,true);
$strsearch=file_get_contents(__DIR__."/../lib/text2sql-search.inc.php");
$lngposcached=strpos($strsearch,'f_movietext2sqlsearch(htmlspecialchars_decode($strsearch,ENT_QUOTES),$strquestionhashed,$lngpage)');
$lngposgate=strpos($strsearch,'if ($intt2skeyneeded && count($arrt2smodelstate["providers"])==0)');
$lngposcall=strpos($strsearch,'$arrtext2sql=f_movietext2sqlsearch(');
f_check("demo mode ignores the colour parameter and cookie",strpos($strgloballight,"unset(\$_GET['apicolor'],\$_POST['apicolor'],\$_REQUEST['apicolor'],\$_COOKIE['apicolor']);")!==false,true);
f_check("no model list is kept in the front",strpos($strgloballight,"\$arrallowedmodels=array(")===false,true);
f_check("without a key, the cache is asked first, with no model and no key, then the key form",$lngposcached!==false && $lngposgate!==false && $lngposcall!==false && $lngposcached<$lngposgate && $lngposgate<$lngposcall,true);
f_check("a picture without a key never reaches the API",strpos($strsearch,'if ($intt2scacheonly && $strimageref!="") {')!==false && strpos($strsearch,'if ($intt2scacheonly && $strimageref!="") {')<$lngposcached,true);
f_check("no key: cache only",f_byokcacheonly(1,array("providers"=>array(),"embeddingsblocked"=>false)),true);
f_check("an Anthropic key alone: cache only",f_byokcacheonly(1,array("providers"=>array("anthropic"),"embeddingsblocked"=>true)),true);
f_check("an OpenAI key: every question",f_byokcacheonly(1,array("providers"=>array("openai"),"embeddingsblocked"=>false)),false);
f_check("outside the demo mode: every question",f_byokcacheonly(0,array("providers"=>array(),"embeddingsblocked"=>false)),false);
f_check("the samples of the home page are filtered without a key",strpos((string)file_get_contents(__DIR__."/../lib/text2sql-samples.inc.php"),'$arrsamplesquery["cached"]="true";')!==false,true);
f_check("the samples page is filtered without a key",strpos((string)file_get_contents(__DIR__."/../lib/samples.inc.php"),'$strerror, $intsamplescached);')!==false,true);
$strupload=file_get_contents(__DIR__."/../lib/upload-vision.inc.php");
f_check("the upload shim refuses a demo visitor without a key",strpos($strupload,'!empty($intbyok) && count(f_mckeyproviders($arrt2skeys))==0')!==false,true);
f_check("the embeddings gate comes before the API call",strpos($strsearch,'$arrt2smodelstate["embeddingsblocked"]')!==false && strpos($strsearch,'$arrt2smodelstate["embeddingsblocked"]')<$lngposcall,true);
foreach (array("openai","google","anthropic") as $strprovider) {
	f_check($strprovider." key page wired",strpos((string)@file_get_contents(__DIR__."/../lib/".$strprovider."-key.inc.php"),"\$strbyokprovider=\"".$strprovider."\";")!==false && is_file(__DIR__."/../html/app/".$strprovider."-key.php"),true);
}
$strpage=file_get_contents(__DIR__."/../lib/provider-key.inc.php");
f_check("the key page does not exist outside the demo mode",strpos($strpage,"if (!\$intbyok) {\n\thttp_response_code(404);")!==false,true);
f_check("forget also clears the per-prefix paths",strpos($strpage,'f_byoksetcookie("",time()-3600,$arrbyokforgetpaths,$strbyokprovider);')!==false,true);
f_check("a POST from another site is refused before any action",strpos($strpage,'!f_byoksamesiterequest($_SERVER)')!==false && strpos($strpage,'!f_byoksamesiterequest($_SERVER)')<strpos($strpage,'$strbyokaction='),true);
f_check("the key cookie is written for each demo prefix, or at the configured path",strpos($strpage,"f_byokcookiepaths(f_prefixmap(),\$strphpself,env('T2S_BYOK_COOKIE_PATH',''))")!==false,true);
f_check("the key cookie is HttpOnly",strpos($strpage,'"httponly" => true')!==false,true);

echo "\n".$lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
?>
