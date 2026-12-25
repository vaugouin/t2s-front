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

if (!function_exists('f_byokcacheonly')) {
	function f_byokcacheonly($intbyok,$arrmodelstate) {
		//Purpose: Tell whether this visitor can only read answers the API already holds in its cache:
		//			demo mode, and no key at all, or none that can pay for the embeddings (an
		//			Anthropic key alone). The pages then list only the samples of the cache.
		//Params:	$intbyok: 1 under a demo prefix
		//			$arrmodelstate: f_text2sqlmodelstate(), read for "providers" and "embeddingsblocked"
		//Returns: true or false; always false outside the demo mode
		if (empty($intbyok)) {
			return false;
		}
		return (count((array)($arrmodelstate["providers"] ?? array()))==0 || !empty($arrmodelstate["embeddingsblocked"]));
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

if (!function_exists('f_byoklogosvg')) {
	function f_byoklogosvg($strprovider,$lngsize=20) {
		//Purpose: The mark of a provider, inline, drawn in the text colour so it follows the theme
		//Params:	$strprovider: openai, google or anthropic
		//Returns: an <svg> element. The paths are the Simple Icons marks (version 16.41.0, CC0-1.0),
		//			copied as published, used only to name the provider a key belongs to.
		$arrpaths=array(
			"openai" => "M22.2819 9.8211a5.9847 5.9847 0 0 0-.5157-4.9108 6.0462 6.0462 0 0 0-6.5098-2.9A6.0651 6.0651 0 0 0 4.9807 4.1818a5.9847 5.9847 0 0 0-3.9977 2.9 6.0462 6.0462 0 0 0 .7427 7.0966 5.98 5.98 0 0 0 .511 4.9107 6.051 6.051 0 0 0 6.5146 2.9001A5.9847 5.9847 0 0 0 13.2599 24a6.0557 6.0557 0 0 0 5.7718-4.2058 5.9894 5.9894 0 0 0 3.9977-2.9001 6.0557 6.0557 0 0 0-.7475-7.0729zm-9.022 12.6081a4.4755 4.4755 0 0 1-2.8764-1.0408l.1419-.0804 4.7783-2.7582a.7948.7948 0 0 0 .3927-.6813v-6.7369l2.02 1.1686a.071.071 0 0 1 .038.052v5.5826a4.504 4.504 0 0 1-4.4945 4.4944zm-9.6607-4.1254a4.4708 4.4708 0 0 1-.5346-3.0137l.142.0852 4.783 2.7582a.7712.7712 0 0 0 .7806 0l5.8428-3.3685v2.3324a.0804.0804 0 0 1-.0332.0615L9.74 19.9502a4.4992 4.4992 0 0 1-6.1408-1.6464zM2.3408 7.8956a4.485 4.485 0 0 1 2.3655-1.9728V11.6a.7664.7664 0 0 0 .3879.6765l5.8144 3.3543-2.0201 1.1685a.0757.0757 0 0 1-.071 0l-4.8303-2.7865A4.504 4.504 0 0 1 2.3408 7.872zm16.5963 3.8558L13.1038 8.364 15.1192 7.2a.0757.0757 0 0 1 .071 0l4.8303 2.7913a4.4944 4.4944 0 0 1-.6765 8.1042v-5.6772a.79.79 0 0 0-.407-.667zm2.0107-3.0231l-.142-.0852-4.7735-2.7818a.7759.7759 0 0 0-.7854 0L9.409 9.2297V6.8974a.0662.0662 0 0 1 .0284-.0615l4.8303-2.7866a4.4992 4.4992 0 0 1 6.6802 4.66zM8.3065 12.863l-2.02-1.1638a.0804.0804 0 0 1-.038-.0567V6.0742a4.4992 4.4992 0 0 1 7.3757-3.4537l-.142.0805L8.704 5.459a.7948.7948 0 0 0-.3927.6813zm1.0976-2.3654l2.602-1.4998 2.6069 1.4998v2.9994l-2.5974 1.4997-2.6067-1.4997Z",
			"google" => "M11.04 19.32Q12 21.51 12 24q0-2.49.93-4.68.96-2.19 2.58-3.81t3.81-2.55Q21.51 12 24 12q-2.49 0-4.68-.93a12.3 12.3 0 0 1-3.81-2.58 12.3 12.3 0 0 1-2.58-3.81Q12 2.49 12 0q0 2.49-.96 4.68-.93 2.19-2.55 3.81a12.3 12.3 0 0 1-3.81 2.58Q2.49 12 0 12q2.49 0 4.68.96 2.19.93 3.81 2.55t2.55 3.81",
			"anthropic" => "M17.3041 3.541h-3.6718l6.696 16.918H24Zm-10.6082 0L0 20.459h3.7442l1.3693-3.5527h7.0052l1.3693 3.5528h3.7442L10.5363 3.5409Zm-.3712 10.2232 2.2914-5.9456 2.2914 5.9456Z"
		);
		$strprovider=f_byokprovider($strprovider);
		$lngsize=(int)$lngsize;
		return "<svg class=\"t2s-byok-logo\" width=\"".$lngsize."\" height=\"".$lngsize."\" viewBox=\"0 0 24 24\" fill=\"currentColor\" aria-hidden=\"true\" focusable=\"false\"><path d=\"".$arrpaths[$strprovider]."\"/></svg>";
	}
}

if (!function_exists('f_byokformhtml')) {
	function f_byokformhtml($strreturn,$strstatus="",$varstored=array(),$strprovider="openai") {
		//Purpose: The one key form of the demo mode: a tab per provider (OpenAI, Google, Anthropic),
		//			each with its own field, check and "Forget my key". Shown by the three key pages,
		//			each opening on its own tab, and by the search page when a question arrives
		//			without any key. An OpenAI or a Google key is needed (the embeddings run on one of
		//			the two); an Anthropic key is optional, for the Claude models.
		//Params:	$strreturn: page to come back to (f_byokreturnurl() is applied again)
		//			$strstatus: message to show above the tabs, already translated, "" for none
		//			$varstored: provider => true for each key already stored (an int is read as
		//			"stored" for $strprovider alone, the older call)
		//			$strprovider: the tab open first
		//Returns: HTML. Needs get_movie_string() and f_htmlattr(), so global-light.inc.php and
		//			language.inc.php are loaded first. Without JavaScript every panel stays visible.
		$strprovider=f_byokprovider($strprovider);
		$arrproviders=f_mcproviders();
		$arrstored=is_array($varstored) ? $varstored : array($strprovider=>!empty($varstored));
		$strreturn=f_byokreturnurl($strreturn);
		$arrplaceholders=array("openai"=>"sk-...","google"=>"AIza...","anthropic"=>"sk-ant-...");
		$strhtml="<div class=\"t2s-byok\" id=\"t2sbyok\">";
		$strhtml.="<style>";
		$strhtml.=".t2s-byok-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:10px 0 0 0;}";
		$strhtml.=".t2s-byok-tab{display:inline-flex;align-items:center;gap:8px;padding:8px 14px;border:1px solid #555;border-bottom:none;border-radius:8px 8px 0 0;background:transparent;color:inherit;font:inherit;cursor:pointer;opacity:0.7;}";
		$strhtml.=".t2s-byok-tab[aria-selected=true]{opacity:1;background:rgba(255,255,255,0.08);border-color:#888;}";
		$strhtml.=".t2s-byok-panel{border:1px solid #888;border-radius:0 8px 8px 8px;padding:4px 14px;}";
		$strhtml.=".t2s-byok.t2s-byok-js .t2s-byok-panel[hidden]{display:none;}";
		$strhtml.=".t2s-byok-check{color:#6c6;}";
		$strhtml.="</style>";
		$strhtml.="<h2>".htmlspecialchars(get_movie_string('lib_byok_keys_title'),ENT_QUOTES,'UTF-8')."</h2>";
		$strhtml.="<p>".htmlspecialchars(get_movie_string('lib_byok_intro'),ENT_QUOTES,'UTF-8')."</p>";
		$strhtml.="<p><strong>".htmlspecialchars(get_movie_string('lib_byok_rule'),ENT_QUOTES,'UTF-8')."</strong></p>";
		if ($strstatus!="") {
			$strhtml.="<p class=\"t2s-byok-status\" role=\"status\"><strong>".htmlspecialchars($strstatus,ENT_QUOTES,'UTF-8')."</strong></p>";
		}
		$strhtml.="<div class=\"t2s-byok-tabs\" role=\"tablist\">";
		foreach ($arrproviders as $strtab=>$arrprovider) {
			$intselected=($strtab===$strprovider);
			$strhtml.="<button type=\"button\" class=\"t2s-byok-tab\" role=\"tab\" id=\"t2sbyoktab-".$strtab."\" aria-controls=\"t2sbyokpanel-".$strtab."\" aria-selected=\"".($intselected ? "true" : "false")."\" data-provider=\"".$strtab."\">";
			$strhtml.=f_byoklogosvg($strtab)." ".htmlspecialchars($arrprovider["name"],ENT_QUOTES,'UTF-8');
			if (!empty($arrstored[$strtab])) {
				$strhtml.=" <span class=\"t2s-byok-check\" title=\"".f_htmlattr(get_movie_string('lib_byok_stored_mark'))."\">&#10003;</span>";
			}
			$strhtml.="</button>";
		}
		$strhtml.="</div>";
		foreach ($arrproviders as $strtab=>$arrprovider) {
			$strpage=$arrprovider["page"];
			$strhtml.="<div class=\"t2s-byok-panel\" role=\"tabpanel\" id=\"t2sbyokpanel-".$strtab."\" aria-labelledby=\"t2sbyoktab-".$strtab."\"".($strtab===$strprovider ? "" : " hidden").">";
			if (!empty($arrstored[$strtab])) {
				$strhtml.="<p>".htmlspecialchars(get_movie_string('lib_byok_stored'),ENT_QUOTES,'UTF-8')."</p>";
			}
			$strhtml.="<form method=\"POST\" action=\"".f_htmlattr($strpage)."\" autocomplete=\"off\">";
			$strhtml.="<input type=\"hidden\" name=\"action\" value=\"save\">";
			$strhtml.="<input type=\"hidden\" name=\"return\" value=\"".f_htmlattr($strreturn)."\">";
			$strhtml.="<p><label for=\"t2sbyokkey-".$strtab."\">".htmlspecialchars(f_byokstring('lib_byok_label',$strtab),ENT_QUOTES,'UTF-8')."</label><br>";
			$strhtml.="<input type=\"password\" id=\"t2sbyokkey-".$strtab."\" name=\"".$strtab."key\" size=\"40\" maxlength=\"512\" placeholder=\"".$arrplaceholders[$strtab]."\" autocomplete=\"off\" autocapitalize=\"off\" spellcheck=\"false\" required></p>";
			$strhtml.="<p><label><input type=\"checkbox\" name=\"remember\" value=\"1\"> ".htmlspecialchars(get_movie_string('lib_byok_remember'),ENT_QUOTES,'UTF-8')."</label></p>";
			$strhtml.="<p><input type=\"submit\" value=\"".f_htmlattr(get_movie_string('lib_byok_save'))."\"></p>";
			$strhtml.="</form>";
			if (!empty($arrstored[$strtab])) {
				$strhtml.="<form method=\"POST\" action=\"".f_htmlattr($strpage)."\">";
				$strhtml.="<input type=\"hidden\" name=\"action\" value=\"forget\">";
				$strhtml.="<input type=\"hidden\" name=\"return\" value=\"".f_htmlattr($strreturn)."\">";
				$strhtml.="<p><input type=\"submit\" value=\"".f_htmlattr(get_movie_string('lib_byok_forget'))."\"></p>";
				$strhtml.="</form>";
			}
			$strhtml.="<p><small>".htmlspecialchars(f_byokstring('lib_byok_privacy',$strtab),ENT_QUOTES,'UTF-8')."</small></p>";
			$strhtml.="<p><a href=\"".f_htmlattr($arrprovider["keyurl"])."\" target=\"_blank\" rel=\"noopener noreferrer\">".htmlspecialchars(get_movie_string('lib_byok_get_key'),ENT_QUOTES,'UTF-8')."</a></p>";
			$strhtml.="</div>";
		}
		//The tabs: a literal script, no value of the request in it. The class t2s-byok-js hides the
		//panels not selected only once the script runs.
		$strhtml.="<script>(function(){var r=document.getElementById('t2sbyok');if(!r){return;}r.classList.add('t2s-byok-js');";
		$strhtml.="var t=r.querySelectorAll('.t2s-byok-tab');function s(p){for(var i=0;i<t.length;i++){var o=t[i].getAttribute('data-provider')===p;t[i].setAttribute('aria-selected',o?'true':'false');var q=document.getElementById('t2sbyokpanel-'+t[i].getAttribute('data-provider'));if(q){q.hidden=!o;}}}";
		$strhtml.="for(var i=0;i<t.length;i++){t[i].addEventListener('click',function(){s(this.getAttribute('data-provider'));});}})();</script>";
		$strhtml.="</div>";
		return $strhtml;
	}
}
?>
