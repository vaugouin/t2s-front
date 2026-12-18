<?php
/*
 * model-catalogue-test.php - test for lib/model-catalogue.inc.php: which models the settings offer
 * for the keys present, which model each task runs on, and which key headers go with a question.
 *
 * Run it from the repository root, no database, no web server and no network needed:
 *
 *     php test/model-catalogue-test.php
 *
 * Exit code 0 when every case passes, 1 otherwise.
 */

require_once(__DIR__."/../lib/model-catalogue.inc.php");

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

//The shape of GET /models, with fewer models than the real one.
$arrllm=array("openai"=>array("gpt-6-sol","gpt-6-luna"),"google"=>array("gemini-3.8-flash","gemini-4-neon"),"anthropic"=>array("claude-opus-5-5","claude-sonnet-5-5","claude-haiku-5-5"));
$arrdefaults=array("openai"=>"gpt-6-sol","google"=>"gemini-3.8-flash","anthropic"=>"claude-sonnet-5-5");
$arrcatalogue=array("tasks"=>array(
	"entity_extraction"=>array("field"=>"llm_model_entity_extraction","models"=>$arrllm,"defaults"=>$arrdefaults),
	"text2sql"=>array("field"=>"llm_model_text2sql","models"=>$arrllm,"defaults"=>$arrdefaults),
	"complex"=>array("field"=>"llm_model_complex","models"=>$arrllm,"defaults"=>array("openai"=>"gpt-6-sol","google"=>"gemini-4-neon","anthropic"=>"claude-opus-5-5")),
	"result_entity"=>array("field"=>"llm_model_result_entity","models"=>$arrllm,"defaults"=>array("openai"=>"gpt-6-luna","google"=>"gemini-3.8-flash","anthropic"=>"claude-haiku-5-5")),
	"vision"=>array("field"=>"llm_model_vision","models"=>$arrllm,"defaults"=>$arrdefaults),
	"embeddings"=>array("field"=>"embedding_model","models"=>array("openai"=>array("text-embedding-3-large"),"google"=>array("gemini-embedding-2")),"defaults"=>array("openai"=>"text-embedding-3-large","google"=>"gemini-embedding-2"))
));
$KO="sk-proj-".str_repeat("o",40);
$KG="AIza".str_repeat("g",35);
$KA="sk-ant-".str_repeat("a",40);

echo "\nProvider of a model\n";
foreach (array("gpt-6-sol"=>"openai","o3"=>"openai","text-embedding-3-large"=>"openai","gemini-embedding-2"=>"google","gemma-4-google"=>"google","claude-opus-5-5"=>"anthropic","gemma-4"=>"","mystery"=>"",""=>"") as $strmodel=>$strprovider) {
	f_check("provider of ".$strmodel,f_mcproviderof($strmodel),$strprovider);
}

echo "\nThe catalogue\n";
f_check("a well-formed catalogue",f_mcvalid($arrcatalogue),true);
f_check("a 404 body is not a catalogue",f_mcvalid(array("detail"=>"Not Found")),false);
f_check("a catalogue without the embeddings is not one",f_mcvalid(array("tasks"=>array_diff_key($arrcatalogue["tasks"],array("embeddings"=>1)))),false);
f_check("keys present",f_mckeyproviders(array("anthropic"=>$KA,"openai"=>"","google"=>$KG)),array("google","anthropic"));

echo "\nWhat the settings offer\n";
f_check("OpenAI key only: OpenAI models only",array_keys(f_mctaskmodels($arrcatalogue,"text2sql",array("openai"))),array("openai"));
f_check("Google + Anthropic: both groups, in provider order",array_keys(f_mctaskmodels($arrcatalogue,"text2sql",array("anthropic","google"))),array("google","anthropic"));
f_check("Anthropic only: no embeddings model",f_mctaskmodels($arrcatalogue,"embeddings",array("anthropic")),array());
$arrbad=$arrcatalogue;
$arrbad["tasks"]["text2sql"]["models"]["openai"][]="claude-opus-5-5";
f_check("a model listed under the wrong provider is left out",f_mctaskmodels($arrbad,"text2sql",array("openai")),array("openai"=>array("gpt-6-sol","gpt-6-luna")));

echo "\nDefaults\n";
f_check("OpenAI first",f_mcdefault($arrcatalogue,"complex",array("openai","google","anthropic")),"gpt-6-sol");
f_check("Google before Anthropic",f_mcdefault($arrcatalogue,"complex",array("google","anthropic")),"gemini-4-neon");
f_check("Anthropic alone: Opus for the escalation",f_mcdefault($arrcatalogue,"complex",array("anthropic")),"claude-opus-5-5");
f_check("Anthropic alone: no embeddings",f_mcdefault($arrcatalogue,"embeddings",array("anthropic")),"");
f_check("no key: nothing",f_mcdefault($arrcatalogue,"text2sql",array()),"");
f_check("Anthropic alone blocks the embeddings",f_mcembeddingsblocked($arrcatalogue,array("anthropic")),true);
f_check("Google + Anthropic does not",f_mcembeddingsblocked($arrcatalogue,array("google","anthropic")),false);
f_check("no key at all is not this case (the key form is)",f_mcembeddingsblocked($arrcatalogue,array()),false);

echo "\nResolving the choices\n";
$arrr=f_mcresolve($arrcatalogue,array("text2sql"=>"claude-opus-5-5","embeddings"=>"gemini-embedding-2"),array("google","anthropic"));
f_check("Claude LLM + Gemini embeddings kept",array($arrr["models"]["text2sql"],$arrr["models"]["embeddings"]),array("claude-opus-5-5","gemini-embedding-2"));
f_check("unchosen tasks take the default of the first provider with a key",$arrr["models"]["entity_extraction"],"gemini-3.8-flash");
f_check("no fallback when every choice is possible",$arrr["fallbacks"],array());
$arrr=f_mcresolve($arrcatalogue,array("text2sql"=>"claude-opus-5-5"),array("openai"));
f_check("a key removed: the default of an available provider",$arrr["models"]["text2sql"],"gpt-6-sol");
f_check("and it is said",$arrr["fallbacks"],array(array("task"=>"text2sql","chosen"=>"claude-opus-5-5","provider"=>"anthropic","used"=>"gpt-6-sol")));
$arrr=f_mcresolve($arrcatalogue,array("text2sql"=>"gpt-4o"),array("openai"));
f_check("a model the API dropped is replaced in silence",array($arrr["models"]["text2sql"],$arrr["fallbacks"]),array("gpt-6-sol",array()));
$arrr=f_mcresolve($arrcatalogue,array("text2sql"=>"<script>"),array("openai"));
f_check("an invented value never passes",$arrr["models"]["text2sql"],"gpt-6-sol");

echo "\nKey headers\n";
$arrkeys=array("openai"=>$KO,"google"=>$KG,"anthropic"=>$KA);
f_check("Claude LLMs + Gemini embeddings send exactly the Anthropic and Google keys",f_mckeyheaders(array("claude-sonnet-5-5","claude-opus-5-5","claude-haiku-5-5","gemini-embedding-2",""),$arrkeys),array("X-Google-Key: ".$KG,"X-Anthropic-Key: ".$KA));
f_check("OpenAI only sends the OpenAI key only",f_mckeyheaders(array("gpt-6-sol","text-embedding-3-large"),$arrkeys),array("X-OpenAI-Key: ".$KO));
f_check("a missing key is left out, the API names it",f_mckeyheaders(array("claude-opus-5-5"),array("openai"=>$KO)),array());

echo "\nA 401 of the API\n";
f_check("OpenAI missing",f_mcmissingproviders(array("detail"=>array("error_code"=>"openai_key_required","missing_providers"=>array("openai")),"error_code"=>"401")),array("missing"=>array("openai"),"embeddings"=>false));
f_check("Anthropic only, embeddings",f_mcmissingproviders(array("detail"=>array("error_code"=>"provider_key_required","missing_providers"=>array("openai"),"embeddings_need_one_of"=>array("google","openai")))),array("missing"=>array("openai"),"embeddings"=>true));
f_check("two providers, in order",f_mcmissingproviders(array("detail"=>array("error_code"=>"provider_key_required","missing_providers"=>array("google","anthropic")))),array("missing"=>array("google","anthropic"),"embeddings"=>false));
f_check("another error is no key error",f_mcmissingproviders(array("error_code"=>"429")),array("missing"=>array(),"embeddings"=>false));

echo "\nAn expired key\n";
f_check("OpenAI expired",f_mcexpiredproviders(array("detail"=>array("error_code"=>"openai_key_expired","expired_providers"=>array("openai")))),array("openai"));
f_check("OpenAI expired, no list",f_mcexpiredproviders(array("detail"=>array("error_code"=>"openai_key_expired"))),array("openai"));
f_check("Google expired",f_mcexpiredproviders(array("detail"=>array("error_code"=>"provider_key_expired","expired_providers"=>array("google")))),array("google"));
f_check("a missing key is no expired key",f_mcexpiredproviders(array("detail"=>array("error_code"=>"openai_key_required"))),array());

echo "\nIcons and estimates\n";
$arricons=array();
foreach (array("gpt-6-sol","gpt-6.2-astra","gpt-6-luna-decisions","gemini-4-carbon","gemini-3.8-flash","gemini-3.5-flash-lite","gemini-3.1-pro-preview","claude-fable-5-2","claude-opus-5-5","claude-sonnet-5-5","claude-haiku-5-5","gemini-embedding-2","text-embedding-3-large") as $strmodel) {
	$arricons[$strmodel]=f_mcmodelicon($strmodel);
}
f_check("every listed model gets an icon",array_search("",$arricons,true),false);
f_check("Flash-Lite is not taken for Flash, Decisions not for Luna",array($arricons["gemini-3.5-flash-lite"]!==$arricons["gemini-3.8-flash"],$arricons["gpt-6-luna-decisions"]),array(true,"🎯"));
f_check("an unknown name gets none",f_mcmodelicon("mystery-1"),"");
$arrpriced=$arrcatalogue;
$arrpriced["tasks"]["text2sql"]["estimated_usd"]=array("gpt-6-sol"=>0.01534,"gpt-6-luna-decisions"=>null);
f_check("an estimate is read from the catalogue",f_mcestimate($arrpriced,"text2sql","gpt-6-sol"),0.01534);
f_check("no price, no estimate",f_mcestimate($arrpriced,"text2sql","gpt-6-luna-decisions"),null);
f_check("an older API gives no estimate",f_mcestimate($arrcatalogue,"text2sql","gpt-6-sol"),null);
f_check("dollars in English",f_mcformatusd(0.01534,"en"),"$0.015");
f_check("dollars in French",f_mcformatusd(0.00025,"fr"),"0,00025 $");
f_check("below a hundredth of a cent",f_mcformatusd(0.00001,"en"),"< $0.0001");

echo "\nCache\n";
$strdir=sys_get_temp_dir().DIRECTORY_SEPARATOR."t2s-mc-test-".getmypid();
@mkdir($strdir);
$strfile=f_mccachefile("Green","http://api.example:8187",$strdir);
f_check("the URL is part of the key",$strfile!==f_mccachefile("Green","http://api.example:8188",$strdir),true);
f_check("written",f_mccachewrite($strfile,$arrcatalogue),true);
f_check("read back while fresh",f_mccacheread($strfile,time()),$arrcatalogue);
f_check("stale after five minutes",f_mccacheread($strfile,time()+T2S_MODEL_CATALOGUE_CACHE_TTL),array());
f_check("an invalid catalogue is not written",f_mccachewrite($strfile,array("detail"=>"x")),false);
@unlink($strfile);
@rmdir($strdir);

echo "\n".$lngchecks." checks, ".$lngfailures." failure(s)\n";
exit($lngfailures>0 ? 1 : 0);
?>
