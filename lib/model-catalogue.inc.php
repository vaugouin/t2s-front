<?php
/*
 * model-catalogue.inc.php - which model each Text2SQL task runs on, and which keys go with it
 *
 * A visitor may bring any combination of three keys: OpenAI, Google (Gemini) and Anthropic
 * (Claude). The API lists, per task, the models of each provider and each provider's default
 * (GET /models). The front keeps no copy of those lists: it reads them from the API, offers in the
 * settings only the models of the providers whose key is present, and sends, with each question,
 * the key of every provider its chosen models need, and no other.
 *
 * The tasks are the five model fields of the API plus the embeddings (the vectors used to find
 * names in the database). Anthropic has no embeddings model: with an Anthropic key alone, no
 * embeddings model is available, and the page asks for an OpenAI or a Google key instead of
 * sending a question the API would refuse.
 *
 * No side effect, no network: test/model-catalogue-test.php loads this file alone. The call to
 * GET /models and its file cache live in f_text2sqlmodelcatalogue() (global-light.inc.php).
 */

//Five minutes, the same as the cached API version: a deploy that changes a list shows up quickly.
if (!defined('T2S_MODEL_CATALOGUE_CACHE_TTL')) {
	define('T2S_MODEL_CATALOGUE_CACHE_TTL', 300);
}

if (!function_exists('f_mcproviders')) {
	function f_mcproviders() {
		//Purpose: The providers a visitor may bring a key for, in the order the API picks a default
		//			(OpenAI, then Google, then Anthropic), with what the pages need to know about each
		//Returns: provider => array(name, header, cookie, page, keyurl)
		return array(
			"openai" => array("name"=>"OpenAI", "header"=>"X-OpenAI-Key", "cookie"=>"t2sopenaikey", "page"=>"openai-key.php", "keyurl"=>"https://platform.openai.com/api-keys"),
			"google" => array("name"=>"Google (Gemini)", "header"=>"X-Google-Key", "cookie"=>"t2sgooglekey", "page"=>"google-key.php", "keyurl"=>"https://aistudio.google.com/apikey"),
			"anthropic" => array("name"=>"Anthropic (Claude)", "header"=>"X-Anthropic-Key", "cookie"=>"t2santhropickey", "page"=>"anthropic-key.php", "keyurl"=>"https://console.anthropic.com/settings/keys")
		);
	}
}

if (!function_exists('f_mctasks')) {
	function f_mctasks() {
		//Purpose: The tasks a visitor chooses a model for, with the cookie and request parameter of
		//			each (the four oldest names are kept, so a choice saved before stays valid)
		//Returns: task (the key of GET /models) => cookie name
		return array(
			"entity_extraction" => "eemodel",
			"text2sql" => "t2smodel",
			"complex" => "complexmodel",
			"result_entity" => "resultentitymodel",
			"vision" => "visionmodel",
			"embeddings" => "embeddingmodel"
		);
	}
}

if (!function_exists('f_mcproviderof')) {
	function f_mcproviderof($strmodel) {
		//Purpose: The provider of a model name, by prefix: the same rule as the API
		//Returns: "openai", "google", "anthropic", or "" for a name no rule knows
		$strmodel=strtolower(trim((string)$strmodel));
		if ($strmodel=="") {
			return "";
		}
		if (preg_match('/^(gpt-|chatgpt-|o1|o3|o4|text-embedding-)/',$strmodel)===1) {
			return "openai";
		}
		if (preg_match('/^(gemini-|gemma-4-)/',$strmodel)===1) {
			return "google";
		}
		if (strpos($strmodel,"claude-")===0) {
			return "anthropic";
		}
		return "";
	}
}

if (!function_exists('f_mcvalid')) {
	function f_mcvalid($arrcatalogue) {
		//Purpose: Is this the body of GET /models, as far as the pages need it?
		//Returns: true when every task the pages use is there with its models per provider
		if (!is_array($arrcatalogue) || !isset($arrcatalogue["tasks"]) || !is_array($arrcatalogue["tasks"])) {
			return false;
		}
		foreach (array_keys(f_mctasks()) as $strtask) {
			if (!isset($arrcatalogue["tasks"][$strtask]["models"]) || !is_array($arrcatalogue["tasks"][$strtask]["models"])) {
				return false;
			}
		}
		return true;
	}
}

if (!function_exists('f_mckeyproviders')) {
	function f_mckeyproviders($arrkeys) {
		//Purpose: The providers whose key is present
		//Params:	$arrkeys: provider => key ("" for none)
		//Returns: list of providers, in the order of f_mcproviders()
		$arrproviders=array();
		foreach (array_keys(f_mcproviders()) as $strprovider) {
			if (isset($arrkeys[$strprovider]) && (string)$arrkeys[$strprovider]!=="") {
				$arrproviders[]=$strprovider;
			}
		}
		return $arrproviders;
	}
}

if (!function_exists('f_mctaskmodels')) {
	function f_mctaskmodels($arrcatalogue,$strtask,$arrproviders) {
		//Purpose: The models a visitor may pick for one task, grouped by provider
		//Params:	$arrproviders: the providers whose key is present (f_mckeyproviders())
		//Returns: provider => list of models, only for providers with a key and at least one model;
		//			a model listed under a provider it does not belong to is left out
		$arrgroups=array();
		if (!f_mcvalid($arrcatalogue) || !isset($arrcatalogue["tasks"][$strtask])) {
			return $arrgroups;
		}
		$arrmodels=$arrcatalogue["tasks"][$strtask]["models"];
		foreach (array_keys(f_mcproviders()) as $strprovider) {
			if (!in_array($strprovider,(array)$arrproviders,true) || !isset($arrmodels[$strprovider]) || !is_array($arrmodels[$strprovider])) {
				continue;
			}
			$arrkept=array();
			foreach ($arrmodels[$strprovider] as $strmodel) {
				if (is_string($strmodel) && f_mcproviderof($strmodel)===$strprovider) {
					$arrkept[]=$strmodel;
				}
			}
			if (count($arrkept)>0) {
				$arrgroups[$strprovider]=$arrkept;
			}
		}
		return $arrgroups;
	}
}

if (!function_exists('f_mcproviderdefault')) {
	function f_mcproviderdefault($arrcatalogue,$strtask,$strprovider) {
		//Purpose: The default of one provider for one task, as the API names it
		//Returns: the model, or "" when the API names none or names one it does not list
		if (!f_mcvalid($arrcatalogue) || !isset($arrcatalogue["tasks"][$strtask]["defaults"][$strprovider])) {
			return "";
		}
		$strdefault=(string)$arrcatalogue["tasks"][$strtask]["defaults"][$strprovider];
		$arrmodels=isset($arrcatalogue["tasks"][$strtask]["models"][$strprovider]) ? (array)$arrcatalogue["tasks"][$strtask]["models"][$strprovider] : array();
		return in_array($strdefault,$arrmodels,true) ? $strdefault : "";
	}
}

if (!function_exists('f_mcdefault')) {
	function f_mcdefault($arrcatalogue,$strtask,$arrproviders) {
		//Purpose: The model a task runs on when the visitor chose nothing: the default of the first
		//			provider with a key, in the order OpenAI, Google, Anthropic (the API's own rule)
		//Returns: the model, or "" when no provider with a key offers this task (the embeddings
		//			with an Anthropic key alone)
		$arrgroups=f_mctaskmodels($arrcatalogue,$strtask,$arrproviders);
		foreach ($arrgroups as $strprovider=>$arrmodels) {
			$strdefault=f_mcproviderdefault($arrcatalogue,$strtask,$strprovider);
			return ($strdefault!="" ? $strdefault : $arrmodels[0]);
		}
		return "";
	}
}

if (!function_exists('f_mcresolve')) {
	function f_mcresolve($arrcatalogue,$arrchosen,$arrproviders) {
		//Purpose: The model of every task, from the visitor's choices and the keys present
		//Params:	$arrchosen: task => model the visitor chose ("" or absent for none)
		//			$arrproviders: the providers whose key is present
		//Returns: array("models" => task => model ("" when none is available),
		//			"fallbacks" => list of array(task, chosen, provider, used): a choice that needs a key
		//			no longer present, replaced by the default of an available provider. A choice
		//			that is simply unknown (a model the API dropped) is replaced in silence.)
		$arrresult=array("models"=>array(),"fallbacks"=>array());
		foreach (array_keys(f_mctasks()) as $strtask) {
			$strchosen=isset($arrchosen[$strtask]) ? trim((string)$arrchosen[$strtask]) : "";
			$arrgroups=f_mctaskmodels($arrcatalogue,$strtask,$arrproviders);
			$strused="";
			foreach ($arrgroups as $arrmodels) {
				if ($strchosen!="" && in_array($strchosen,$arrmodels,true)) {
					$strused=$strchosen;
				}
			}
			if ($strused=="") {
				$strused=f_mcdefault($arrcatalogue,$strtask,$arrproviders);
				$strprovider=f_mcproviderof($strchosen);
				if ($strchosen!="" && $strprovider!="" && !in_array($strprovider,(array)$arrproviders,true)) {
					$arrresult["fallbacks"][]=array("task"=>$strtask,"chosen"=>$strchosen,"provider"=>$strprovider,"used"=>$strused);
				}
			}
			$arrresult["models"][$strtask]=$strused;
		}
		return $arrresult;
	}
}

if (!function_exists('f_mcembeddingsblocked')) {
	function f_mcembeddingsblocked($arrcatalogue,$arrproviders) {
		//Purpose: Is there a key, but none that can pay for the embeddings? (an Anthropic key alone)
		//Returns: true when at least one key is present and no embeddings model is available
		return count((array)$arrproviders)>0 && f_mcvalid($arrcatalogue) && f_mcdefault($arrcatalogue,"embeddings",$arrproviders)=="";
	}
}

if (!function_exists('f_mckeyheaders')) {
	function f_mckeyheaders($arrmodels,$arrkeys) {
		//Purpose: The key headers of one API call: the key of each provider the models need, and no other
		//Params:	$arrmodels: the models the call sends ("" entries are ignored)
		//			$arrkeys: provider => key
		//Returns: list of "X-...-Key: value" lines, in the order of f_mcproviders(). A provider whose
		//			key is missing is left out: the API then answers 401 and names it.
		$arrneeded=array();
		foreach ((array)$arrmodels as $strmodel) {
			$strprovider=f_mcproviderof($strmodel);
			if ($strprovider!="") {
				$arrneeded[$strprovider]=true;
			}
		}
		$arrheaders=array();
		foreach (f_mcproviders() as $strprovider=>$arrprovider) {
			if (isset($arrneeded[$strprovider]) && isset($arrkeys[$strprovider]) && (string)$arrkeys[$strprovider]!=="") {
				$arrheaders[]=$arrprovider["header"].": ".$arrkeys[$strprovider];
			}
		}
		return $arrheaders;
	}
}

if (!function_exists('f_mcmissingproviders')) {
	function f_mcmissingproviders($arrresponse) {
		//Purpose: The providers a 401 of the API says are missing
		//Params:	$arrresponse: decoded body of /search/text2sql; FastAPI puts the details under "detail"
		//Returns: array("missing" => list of providers, "embeddings" => true when the API says the
		//			embeddings need an OpenAI or a Google key); empty lists when this is no key error
		$arrout=array("missing"=>array(),"embeddings"=>false);
		if (!is_array($arrresponse)) {
			return $arrout;
		}
		$arrdetail=(isset($arrresponse["detail"]) && is_array($arrresponse["detail"])) ? $arrresponse["detail"] : $arrresponse;
		$strcode=isset($arrdetail["error_code"]) ? (string)$arrdetail["error_code"] : "";
		if ($strcode!=="openai_key_required" && $strcode!=="provider_key_required") {
			return $arrout;
		}
		$arrmissing=($strcode==="openai_key_required") ? array("openai") : (isset($arrdetail["missing_providers"]) ? (array)$arrdetail["missing_providers"] : array());
		foreach (array_keys(f_mcproviders()) as $strprovider) {
			if (in_array($strprovider,$arrmissing,true)) {
				$arrout["missing"][]=$strprovider;
			}
		}
		$arrout["embeddings"]=!empty($arrdetail["embeddings_need_one_of"]);
		return $arrout;
	}
}

if (!function_exists('f_mcexpiredproviders')) {
	function f_mcexpiredproviders($arrresponse) {
		//Purpose: The providers whose key a 401 of the API says has expired. The API stops the
		//			request at the first call the provider refuses for that reason, so nothing ran
		//			and the visitor only has to replace the key.
		//Params:	$arrresponse: decoded body of /search/text2sql; FastAPI puts the details under "detail"
		//Returns: list of providers, in the order of f_mcproviders(); empty when this is no expired key
		$arrout=array();
		if (!is_array($arrresponse)) {
			return $arrout;
		}
		$arrdetail=(isset($arrresponse["detail"]) && is_array($arrresponse["detail"])) ? $arrresponse["detail"] : $arrresponse;
		$strcode=isset($arrdetail["error_code"]) ? (string)$arrdetail["error_code"] : "";
		if ($strcode!=="openai_key_expired" && $strcode!=="provider_key_expired") {
			return $arrout;
		}
		$arrexpired=isset($arrdetail["expired_providers"]) ? (array)$arrdetail["expired_providers"] : array();
		if ($strcode==="openai_key_expired" && count($arrexpired)==0) {
			$arrexpired=array("openai");
		}
		foreach (array_keys(f_mcproviders()) as $strprovider) {
			if (in_array($strprovider,$arrexpired,true)) {
				$arrout[]=$strprovider;
			}
		}
		return $arrout;
	}
}

if (!function_exists('f_mcmodelicon')) {
	function f_mcmodelicon($strmodel) {
		//Purpose: The icon of a model in the settings, read from the words of its name, so that a
		//			model the API adds later gets one too. OpenAI's GPT-6 line is named after sky
		//			bodies, Google's Gemini 4 after elements, Anthropic's Claude after literary forms.
		//Returns: one emoji, "" for a name no rule knows
		$strmodel=strtolower((string)$strmodel);
		$arrrules=array(
			"decisions"=>"🎯", "sol"=>"🌞", "terra"=>"🌍", "astra"=>"🌟", "luna"=>"🌕",
			"carbon"=>"💎", "neon"=>"💡", "hydrogen"=>"💧", "flash-lite"=>"🪶", "flash"=>"⚡", "-pro"=>"🎓",
			"fable"=>"📖", "opus"=>"🎼", "sonnet"=>"📜", "haiku"=>"🍃",
			"embedding"=>"🧭"
		);
		foreach ($arrrules as $strword=>$stricon) {
			if (strpos($strmodel,$strword)!==false) {
				return $stricon;
			}
		}
		return "";
	}
}

if (!function_exists('f_mcestimate')) {
	function f_mcestimate($arrcatalogue,$strtask,$strmodel) {
		//Purpose: The expected cost of one task on one model, as GET /models estimates it
		//Returns: dollars per question (per photo for the picture recognition), or null when the
		//			API gives none (an older API, or a model without a price)
		if (!f_mcvalid($arrcatalogue) || !isset($arrcatalogue["tasks"][$strtask]["estimated_usd"][$strmodel])) {
			return null;
		}
		$varvalue=$arrcatalogue["tasks"][$strtask]["estimated_usd"][$strmodel];
		return is_numeric($varvalue) ? (float)$varvalue : null;
	}
}

if (!function_exists('f_mcformatusd')) {
	function f_mcformatusd($dblusd,$strlang="en") {
		//Purpose: A cost in dollars as the settings print it: two significant digits, "< 0.0001"
		//			below a hundredth of a cent
		//Returns: "$0.015" in English, "0,015 $" in French
		$dblusd=(float)$dblusd;
		if ($dblusd<0.0001) {
			return ($strlang=="fr" ? "< 0,0001 $" : "< $0.0001");
		}
		$lngdecimals=max(2,(int)ceil(-log10($dblusd))+1);
		$strvalue=number_format($dblusd,$lngdecimals,($strlang=="fr" ? "," : "."),"");
		return ($strlang=="fr" ? $strvalue." $" : "$".$strvalue);
	}
}

if (!function_exists('f_mccachefile')) {
	function f_mccachefile($strcolor,$strbaseurl,$strdir="") {
		//Purpose: Path of the cached GET /models of one API slot
		//Params:	$strbaseurl: part of the key, so a changed API URL never reads the old answer
		//Returns: absolute path in the system temp directory, or in $strdir
		if ($strdir=="") {
			$strdir=sys_get_temp_dir();
		}
		return rtrim($strdir,"/\\").DIRECTORY_SEPARATOR."t2s-front-api-models-".md5($strcolor."|".$strbaseurl).".json";
	}
}

if (!function_exists('f_mccacheread')) {
	function f_mccacheread($strfile,$lngnow,$lngttl=T2S_MODEL_CATALOGUE_CACHE_TTL) {
		//Purpose: The cached catalogue if it is still fresh and well formed
		//Params:	$lngnow: current timestamp, passed in so the test controls the clock
		//Returns: the catalogue, or array() when absent, stale or invalid
		if (!is_file($strfile)) {
			return array();
		}
		$lngmtime=@filemtime($strfile);
		if ($lngmtime===false || $lngnow-$lngmtime>=$lngttl) {
			return array();
		}
		$arrcatalogue=json_decode((string)@file_get_contents($strfile),true);
		return f_mcvalid($arrcatalogue) ? $arrcatalogue : array();
	}
}

if (!function_exists('f_mccachewrite')) {
	function f_mccachewrite($strfile,$arrcatalogue) {
		//Purpose: Stores a catalogue; a write that fails only costs the next request a call
		//Returns: true when written
		if (!f_mcvalid($arrcatalogue)) {
			return false;
		}
		return @file_put_contents($strfile,json_encode($arrcatalogue),LOCK_EX)!==false;
	}
}
?>
