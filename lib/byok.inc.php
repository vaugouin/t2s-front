<?php
//Bring your own keys: the demo mode of the front.
//
//A URL prefix flagged byok in T2S_URL_PREFIXES (lib/private-mode.inc.php), for example
//
//	T2S_URL_PREFIXES=/en/:en,/fr/:fr,/demo/:en:byok
//
//serves the public pages, but every question sent to the Text2SQL API is paid with the visitor's
//own keys, never with the keys of .env. The visitor may bring an OpenAI key, a Google (Gemini) key,
//an Anthropic (Claude) key, or any combination, each typed once on its own page (openai-key.php,
//google-key.php, anthropic-key.php, all served by provider-key.inc.php). A key is checked with its
//provider (one free call that lists the models), then kept in an HttpOnly cookie limited to the
//prefix, so no script of the page can read it. global-light.inc.php reads the keys back on every
//request; the settings offer only the models of the providers whose key is present
//(model-catalogue.inc.php), and f_movietext2sqlsearch() sends the key of each provider the chosen
//models need. Without any key, the search page shows the key form instead of calling the API.
//
//A key is never written to a log, a file or the database, and never printed back into a page.
//
//The functions below have no side effect: test/byok-test.php checks them without a web server.

include_once(__DIR__."/model-catalogue.inc.php");

if (!function_exists('f_byokprovider')) {
	function f_byokprovider($strprovider) {
		//Purpose: A provider a visitor may bring a key for, "openai" for anything else
		//Returns: "openai", "google" or "anthropic"
		$arrproviders=f_mcproviders();
		return isset($arrproviders[$strprovider]) ? $strprovider : "openai";
	}
}

if (!function_exists('f_byokcookiename')) {
	function f_byokcookiename($strprovider="openai") {
		//Purpose: Name of the cookie that carries the visitor's key for one provider. The voice
		//			agent's demo mode uses the same names and format, so that with one cookie path
		//			both apps share the keys (T2S_BYOK_COOKIE_PATH).
		//Returns: t2sopenaikey, t2sgooglekey or t2santhropickey
		$arrproviders=f_mcproviders();
		return $arrproviders[f_byokprovider($strprovider)]["cookie"];
	}
}

if (!function_exists('f_byokkeywellformed')) {
	function f_byokkeywellformed($strkey) {
		//Purpose: Can this string be an OpenAI key? Shape only: OpenAI decides whether it is valid.
		//Params:	$strkey: candidate key
		//Returns: true when it is 20 to 512 letters, digits, dashes or underscores (sk-..., sk-proj-...)
		return is_string($strkey) && preg_match('/^[A-Za-z0-9_-]{20,512}$/',$strkey)===1;
	}
}

if (!function_exists('f_byokcookiekey')) {
	function f_byokcookiekey($arrcookies,$strprovider="openai") {
		//Purpose: The visitor's key for one provider, read from the request cookies
		//Params:	$arrcookies: $_COOKIE
		//Returns: the key when the cookie holds a well-formed one, "" otherwise
		$strname=f_byokcookiename($strprovider);
		if (!is_array($arrcookies) || !isset($arrcookies[$strname])) {
			return "";
		}
		$strkey=trim((string)$arrcookies[$strname]);
		return (f_byokkeywellformed($strkey) ? $strkey : "");
	}
}

if (!function_exists('f_byokcookiekeys')) {
	function f_byokcookiekeys($arrcookies) {
		//Purpose: The visitor's keys for every provider
		//Returns: provider => key ("" for none)
		$arrkeys=array();
		foreach (array_keys(f_mcproviders()) as $strprovider) {
			$arrkeys[$strprovider]=f_byokcookiekey($arrcookies,$strprovider);
		}
		return $arrkeys;
	}
}

if (!function_exists('f_byokcookiepath')) {
	function f_byokcookiepath($strphpself) {
		//Purpose: Path of the cookie: the folder of the page, so the key never travels to another prefix
		//Params:	$strphpself: PHP_SELF of the request, such as /demo/openai-key.php
		//Returns: /demo/ style path, "/" when the page sits at the root
		$strdir=str_replace("\\","/",dirname((string)$strphpself));
		$strdir=rtrim($strdir,"/");
		return ($strdir=="" || $strdir==".") ? "/" : $strdir."/";
	}
}

if (!function_exists('f_byokcookiepaths')) {
	function f_byokcookiepaths($arrmap,$strphpself,$strconfiguredpath="") {
		//Purpose: Every path the key cookie is written to: one per demo prefix, so a visitor who
		//			switches language (/demo/ to /demo-fr/) keeps their key, while the key still never
		//			travels to a regular prefix, where the site's own key is used
		//Params:	$arrmap: prefix map (f_prefixmap())
		//			$strphpself: PHP_SELF of the request, the fallback when the map lists no demo prefix
		//			$strconfiguredpath: T2S_BYOK_COOKIE_PATH, one path for the whole host. Set it to /
		//			when the host serves only demo pages next to the voice agent's demo: the voice
		//			agent keeps the visitor's key in a cookie of the same name and format, so with
		//			one path both apps share one key, typed once and forgotten once. Ignored unless
		//			it is a plain absolute path.
		//Returns: list of /demo/ style paths, never empty
		$strconfiguredpath=trim((string)$strconfiguredpath);
		if (preg_match('#^/[A-Za-z0-9/_.-]*$#',$strconfiguredpath)===1) {
			return array(rtrim($strconfiguredpath,"/")."/");
		}
		$arrpaths=array();
		if (is_array($arrmap)) {
			foreach ($arrmap as $arrentry) {
				if (!empty($arrentry["byok"]) && empty($arrentry["private"]) && isset($arrentry["prefix"]) && $arrentry["prefix"]!="") {
					$arrpaths[]=$arrentry["prefix"];
				}
			}
		}
		if (count($arrpaths)==0) {
			$arrpaths[]=f_byokcookiepath($strphpself);
		}
		return array_values(array_unique($arrpaths));
	}
}

if (!function_exists('f_byoksamesiterequest')) {
	function f_byoksamesiterequest($arrserver) {
		//Purpose: Was this POST sent by a page of this very site? A form on another site can post
		//			here too, and the browser would accept the cookie of the answer: without this
		//			check, another site could plant its own key in the visitor's browser (and, with
		//			T2S_BYOK_COOKIE_PATH=/, in the voice agent's as well), then read the visitor's
		//			questions in its OpenAI usage. Same rule as the voice agent's key endpoints.
		//Params:	$arrserver: $_SERVER
		//Returns: false when Sec-Fetch-Site names another site, or when Origin names another host;
		//			true otherwise (an old browser that sends neither header)
		$strsite=strtolower(trim((string)(isset($arrserver['HTTP_SEC_FETCH_SITE']) ? $arrserver['HTTP_SEC_FETCH_SITE'] : "")));
		if ($strsite!="" && $strsite!="same-origin" && $strsite!="none") {
			return false;
		}
		$strorigin=trim((string)(isset($arrserver['HTTP_ORIGIN']) ? $arrserver['HTTP_ORIGIN'] : ""));
		if ($strorigin=="") {
			return true;
		}
		$strhost=strtolower(trim((string)(isset($arrserver['HTTP_HOST']) ? $arrserver['HTTP_HOST'] : "")));
		$intpos=strpos($strorigin,"://");
		$strorigihost=strtolower($intpos===false ? $strorigin : substr($strorigin,$intpos+3));
		return $strhost!="" && $strorigihost==$strhost;
	}
}

if (!function_exists('f_byokreturnurl')) {
	function f_byokreturnurl($strurl) {
		//Purpose: Where to send the visitor once the key is saved, without ever leaving the prefix
		//Params:	$strurl: the return parameter, as received
		//Returns: a page of the same folder with its query string (index.php?search=...), or
		//			index.php when the value is anything else: an absolute URL, a path, a scheme,
		//			a line break. This is what keeps the page from being an open redirect.
		$strurl=(string)$strurl;
		if (preg_match('/^[A-Za-z0-9._-]+\.php(\?[^\s\\\\]*)?$/',$strurl)!==1) {
			return "index.php";
		}
		return $strurl;
	}
}

if (!function_exists('f_byokrequestpage')) {
	function f_byokrequestpage($strrequesturi) {
		//Purpose: The current page and query string, as a return value for the key form
		//Params:	$strrequesturi: REQUEST_URI of the request, such as /demo/index.php?search=x
		//Returns: index.php?search=x style value, already passed through f_byokreturnurl()
		$strrequesturi=(string)$strrequesturi;
		$lngquery=strpos($strrequesturi,"?");
		$strpath=($lngquery===false ? $strrequesturi : substr($strrequesturi,0,$lngquery));
		$strquery=($lngquery===false ? "" : substr($strrequesturi,$lngquery));
		$strpage=basename($strpath);
		if ($strpage=="" || substr($strpath,-1)=="/") {
			$strpage="index.php";
		}
		return f_byokreturnurl($strpage.$strquery);
	}
}

if (!function_exists('f_byokcheckrequest')) {
	function f_byokcheckrequest($strkey,$strprovider="openai") {
		//Purpose: The free call that tells whether a provider accepts a key: each lists its models
		//Returns: array("url" => ..., "headers" => list, "refused" => HTTP codes that mean "bad key").
		//			Google answers 400 (API_KEY_INVALID) for an unknown key, not 401.
		$strprovider=f_byokprovider($strprovider);
		if ($strprovider=="google") {
			return array("url"=>"https://generativelanguage.googleapis.com/v1beta/models","headers"=>array("x-goog-api-key: ".$strkey),"refused"=>array(400,401,403));
		}
		if ($strprovider=="anthropic") {
			return array("url"=>"https://api.anthropic.com/v1/models","headers"=>array("x-api-key: ".$strkey,"anthropic-version: 2023-06-01"),"refused"=>array(401,403));
		}
		return array("url"=>"https://api.openai.com/v1/models","headers"=>array("Authorization: Bearer ".$strkey),"refused"=>array(401,403));
	}
}

if (!function_exists('f_byokcheckkey')) {
	function f_byokcheckkey($strkey,$lngtimeoutseconds=20,$strprovider="openai") {
		//Purpose: Ask the provider whether the key is accepted, with the one free call that lists the models
		//Params:	$strkey: the key typed by the visitor, already well formed
		//Returns: "ok", "refused" (the provider said the key is bad) or "unreachable" (anything else)
		if (!function_exists('curl_init')) {
			return "unreachable";
		}
		$arrcheck=f_byokcheckrequest($strkey,$strprovider);
		$objcurl=curl_init();
		curl_setopt_array($objcurl,array(
			CURLOPT_URL => $arrcheck["url"],
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT => $lngtimeoutseconds,
			CURLOPT_HTTPHEADER => $arrcheck["headers"]
		));
		curl_exec($objcurl);
		$lnghttpcode=(int)curl_getinfo($objcurl,CURLINFO_HTTP_CODE);
		curl_close($objcurl);
		if ($lnghttpcode>=200 && $lnghttpcode<300) {
			return "ok";
		}
		if (in_array($lnghttpcode,$arrcheck["refused"],true)) {
			return "refused";
		}
		return "unreachable";
	}
}

if (!function_exists('f_byokstring')) {
	function f_byokstring($strkey,$strprovider="openai") {
		//Purpose: A text of the key pages, with the provider's name put in its %s
		//Returns: plain text, not escaped. Needs language.inc.php.
		$arrproviders=f_mcproviders();
		return sprintf((string)get_movie_string($strkey),$arrproviders[f_byokprovider($strprovider)]["name"]);
	}
}

if (!function_exists('f_byokkeylinkshtml')) {
	function f_byokkeylinkshtml($strreturn,$arrproviders,$strlabel="") {
		//Purpose: Links to the key pages of some providers, coming back to $strreturn
		//Params:	$arrproviders: list of providers, such as array("google","anthropic")
		//			$strlabel: text before the links, already translated, "" for none
		//Returns: HTML, "" when the list is empty
		$arrall=f_mcproviders();
		$arrlinks=array();
		foreach ($arrall as $strprovider=>$arrprovider) {
			if (in_array($strprovider,(array)$arrproviders,true)) {
				$arrlinks[]="<a href=\"".f_htmlattr($arrprovider["page"]."?return=".rawurlencode(f_byokreturnurl($strreturn)))."\">".htmlspecialchars(f_byokstring('lib_byok_menu',$strprovider),ENT_QUOTES,'UTF-8')."</a>";
			}
		}
		if (count($arrlinks)==0) {
			return "";
		}
		return "<p class=\"t2s-byok-links\">".($strlabel!="" ? htmlspecialchars($strlabel,ENT_QUOTES,'UTF-8')." " : "").implode(" · ",$arrlinks)."</p>";
	}
}

if (!function_exists('f_byokformhtml')) {
	function f_byokformhtml($strreturn,$strstatus="",$intstored=0,$strprovider="openai") {
		//Purpose: The key form of one provider, shown by its key page and, for OpenAI, by the search
		//			page when a question arrives without any key
		//Params:	$strreturn: page to come back to (f_byokreturnurl() is applied again)
		//			$strstatus: message to show above the field, already translated, "" for none
		//			$intstored: 1 when a key is already stored, to offer "Forget my key"
		//			$strprovider: openai, google or anthropic
		//Returns: HTML. Needs get_movie_string() and f_htmlattr(), so global-light.inc.php and
		//			language.inc.php are loaded first.
		$strprovider=f_byokprovider($strprovider);
		$arrproviders=f_mcproviders();
		$strpage=$arrproviders[$strprovider]["page"];
		$strreturn=f_byokreturnurl($strreturn);
		$strhtml="<div class=\"t2s-byok\">";
		$strhtml.="<h2>".htmlspecialchars(f_byokstring('lib_byok_title',$strprovider),ENT_QUOTES,'UTF-8')."</h2>";
		$strhtml.="<p>".htmlspecialchars(get_movie_string('lib_byok_intro'),ENT_QUOTES,'UTF-8')."</p>";
		if ($strstatus!="") {
			$strhtml.="<p class=\"t2s-byok-status\" role=\"status\"><strong>".htmlspecialchars($strstatus,ENT_QUOTES,'UTF-8')."</strong></p>";
		}
		$strhtml.="<form method=\"POST\" action=\"".f_htmlattr($strpage)."\" autocomplete=\"off\">";
		$strhtml.="<input type=\"hidden\" name=\"action\" value=\"save\">";
		$strhtml.="<input type=\"hidden\" name=\"return\" value=\"".f_htmlattr($strreturn)."\">";
		$arrplaceholders=array("openai"=>"sk-...","google"=>"AIza...","anthropic"=>"sk-ant-...");
		$strhtml.="<p><label for=\"t2sbyokkey\">".htmlspecialchars(f_byokstring('lib_byok_label',$strprovider),ENT_QUOTES,'UTF-8')."</label><br>";
		$strhtml.="<input type=\"password\" id=\"t2sbyokkey\" name=\"".$strprovider."key\" size=\"40\" maxlength=\"512\" placeholder=\"".$arrplaceholders[$strprovider]."\" autocomplete=\"off\" autocapitalize=\"off\" spellcheck=\"false\" required></p>";
		$strhtml.="<p><label><input type=\"checkbox\" name=\"remember\" value=\"1\"> ".htmlspecialchars(get_movie_string('lib_byok_remember'),ENT_QUOTES,'UTF-8')."</label></p>";
		$strhtml.="<p><input type=\"submit\" value=\"".f_htmlattr(get_movie_string('lib_byok_save'))."\"></p>";
		$strhtml.="</form>";
		if ($intstored) {
			$strhtml.="<form method=\"POST\" action=\"".f_htmlattr($strpage)."\">";
			$strhtml.="<input type=\"hidden\" name=\"action\" value=\"forget\">";
			$strhtml.="<input type=\"hidden\" name=\"return\" value=\"".f_htmlattr($strreturn)."\">";
			$strhtml.="<p><input type=\"submit\" value=\"".f_htmlattr(get_movie_string('lib_byok_forget'))."\"></p>";
			$strhtml.="</form>";
		}
		$strhtml.="<p><small>".htmlspecialchars(f_byokstring('lib_byok_privacy',$strprovider),ENT_QUOTES,'UTF-8')."</small></p>";
		$strhtml.="<p><a href=\"".f_htmlattr($arrproviders[$strprovider]["keyurl"])."\" target=\"_blank\" rel=\"noopener noreferrer\">".htmlspecialchars(get_movie_string('lib_byok_get_key'),ENT_QUOTES,'UTF-8')."</a></p>";
		$strhtml.=f_byokkeylinkshtml($strreturn,array_values(array_diff(array_keys($arrproviders),array($strprovider))),get_movie_string('lib_byok_other_keys'));
		$strhtml.="</div>";
		return $strhtml;
	}
}
?>
