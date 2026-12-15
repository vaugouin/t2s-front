<?php
//The visitor's key for one provider, in the demo mode only (lib/byok.inc.php). Included by
//lib/openai-key.inc.php, lib/google-key.inc.php and lib/anthropic-key.inc.php, which set
//$strbyokprovider first; each is the page of a shell under html/app/.
//
//	GET               the key form; ?return=index.php?search=... is where to come back to
//	POST action=save  checks the key with its provider, stores it in an HttpOnly cookie limited to the
//	                  demo prefixes, or to T2S_BYOK_COOKIE_PATH when set (a session cookie, or 30
//	                  days with "remember"), then sends the visitor back with a 303
//	POST action=forget  removes the cookie, on every path it may have been written to
//	Both POSTs are refused (403) when another site sends them (f_byoksamesiterequest()).
//
//Under any other prefix the page does not exist (404): the site's own key is never replaced there.

$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/byok.inc.php");
$strbyokprovider=f_byokprovider(isset($strbyokprovider) ? $strbyokprovider : "openai");

if (!$intbyok) {
	http_response_code(404);
	header("Content-Type: text/plain; charset=utf-8");
	echo "404 Not Found";
	exit;
}

$arrbyokcookiepaths=f_byokcookiepaths(f_prefixmap(),$strphpself,env('T2S_BYOK_COOKIE_PATH',''));
//Forget clears the per-prefix paths too: a cookie written there before T2S_BYOK_COOKIE_PATH was
//set would otherwise be sent first to those pages and keep a forgotten key alive.
$arrbyokforgetpaths=array_values(array_unique(array_merge($arrbyokcookiepaths,f_byokcookiepaths(f_prefixmap(),$strphpself,""))));
$strbyokhost=strtolower((string)(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ""));
//Secure everywhere except on a local checkout served in plain HTTP. Behind the reverse proxy the
//site is HTTPS even though PHP itself only sees HTTP, so the flag cannot be read from the request.
$intbyoksecure=!preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/',$strbyokhost);
$strbyokmethod=strtoupper((string)(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : "GET"));
$strbyokreturn=f_byokreturnurl(isset($_POST['return']) ? $_POST['return'] : (isset($_GET['return']) ? $_GET['return'] : "index.php"));
$strbyokstatus="";

function f_byoksetcookie($strvalue,$lngexpires,$arrpaths,$strprovider) {
	//One cookie per demo prefix (f_byokcookiepaths()): the key follows the language switch between
	//demo prefixes and never reaches a regular one. One cookie at T2S_BYOK_COOKIE_PATH when set.
	global $intbyoksecure;
	foreach ($arrpaths as $strpath) {
		setcookie(f_byokcookiename($strprovider),$strvalue,array(
			"expires" => $lngexpires,
			"path" => $strpath,
			"secure" => (bool)$intbyoksecure,
			"httponly" => true,
			"samesite" => "Lax"
		));
	}
}

header("Cache-Control: no-store");

if ($strbyokmethod=="POST" && !f_byoksamesiterequest($_SERVER)) {
	http_response_code(403);
	header("Content-Type: text/plain; charset=utf-8");
	echo "403 Forbidden";
	exit;
}

if ($strbyokmethod=="POST") {
	$strbyokaction=(isset($_POST['action']) ? (string)$_POST['action'] : "");
	if ($strbyokaction=="forget") {
		f_byoksetcookie("",time()-3600,$arrbyokforgetpaths,$strbyokprovider);
		$arrt2skeys[$strbyokprovider]="";
		$strbyokstatus=get_movie_string('lib_byok_forgotten');
	} elseif ($strbyokaction=="save") {
		$strbyokfield=$strbyokprovider."key";
		$strbyokkey=trim((string)(isset($_POST[$strbyokfield]) ? $_POST[$strbyokfield] : ""));
		if (!f_byokkeywellformed($strbyokkey)) {
			$strbyokstatus=f_byokstring('lib_byok_malformed',$strbyokprovider);
		} else {
			$strbyokcheck=f_byokcheckkey($strbyokkey,20,$strbyokprovider);
			if ($strbyokcheck=="ok") {
				$intbyokremember=(isset($_POST['remember']) && (string)$_POST['remember']=="1");
				f_byoksetcookie($strbyokkey,$intbyokremember ? time()+30*24*3600 : 0,$arrbyokcookiepaths,$strbyokprovider);
				http_response_code(303);
				header("Location: ".$strbyokreturn);
				exit;
			}
			$strbyokstatus=f_byokstring($strbyokcheck=="refused" ? 'lib_byok_refused' : 'lib_byok_unreachable',$strbyokprovider);
		}
		unset($strbyokkey);
	}
}

$intbyokstored=($arrt2skeys[$strbyokprovider]!="" ? 1 : 0);
$arrbyokstored=array();
foreach ($arrt2skeys as $strbyokstoredprovider=>$strbyokstoredkey) {
	$arrbyokstored[$strbyokstoredprovider]=($strbyokstoredkey!="");
}
f_headerdisplay(htmlspecialchars(get_movie_string('lib_byok_keys_title'),ENT_QUOTES,'UTF-8'));
echo f_byokformhtml($strbyokreturn,$strbyokstatus,$arrbyokstored,$strbyokprovider);
if ($intbyokstored && $strbyokstatus=="") {
	echo "<p>".htmlspecialchars(get_movie_string('lib_byok_stored'),ENT_QUOTES,'UTF-8')." <a href=\"".f_htmlattr($strbyokreturn)."\">".htmlspecialchars(get_movie_string('lib_byok_back'),ENT_QUOTES,'UTF-8')."</a></p>";
}
f_footerdisplay();
?>
