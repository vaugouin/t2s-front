<?php
echo "<h1>".get_movie_string('lib_t2s_samples_title')."</h1>";
//Vision samples: the pictures of the image evaluations, published read-only by the web server
//under T2S_VISION_SAMPLES_URL (the evaluator's fixtures folder). One click deposits the picture
//again and opens the search on it (f_visionsamplesjs(), lib/vision-image.inc.php). A picture the
//server does not publish (folder not mounted, file gone) hides its button instead of showing a
//broken image.
$strvisionsamplesbaseurl=rtrim((string)env('T2S_VISION_SAMPLES_URL','/vision-samples'),"/");
echo "<div id=\"visionSampleStatus\" role=\"status\" style=\"display:none; margin:6px 0;\"></div>";
echo "<script>".f_visionsamplesjs(
	isset($strvisionendpointurl) ? $strvisionendpointurl : "upload-vision.php",
	"index.php",
	array(
		"sending"=>(string)get_movie_string('lib_t2s_image_sending'),
		"errorupload"=>(string)get_movie_string('lib_t2s_image_error_upload')
	)
)."</script>";

//The samples come from the API (/samples): without the plugin filter samples.showall, only
//those the running API version answers (a passing run with its default models, or for a
//picture a run that identified it), under the categories that hold one; with it, the whole
//tree, every sample whatever its evaluation state.
$intsamplesshowall=f_pluginfilter("samples.showall",0);
$arrsamplesquery=array(
    "ui_language"=>$struilang,
    "passing"=>($intsamplesshowall ? "false" : "true"),
    "prune"=>($intsamplesshowall ? "false" : "true"),
    "simulate"=>"false",
);
//A demo visitor without a key: only the samples the API answers from its cache, so that every link
//works. An API that predates the parameter ignores it and lists them all; a sample that is not in
//the cache then shows the key form.
if (!empty($intt2scacheonly)) {
    $arrsamplesquery["cached"]="true";
    echo "<p class=\"t2s-byok-status\">".htmlspecialchars(get_movie_string('lib_byok_free_samples'),ENT_QUOTES,'UTF-8')." <a href=\"openai-key.php\">".htmlspecialchars(get_movie_string('lib_byok_free_samples_link'),ENT_QUOTES,'UTF-8')."</a></p>";
}
$arrsamplesanswer=f_apiget("/samples",$arrsamplesquery);
//Start display as h2
f_displaysamplescategories(is_array($arrsamplesanswer) ? ($arrsamplesanswer["categories"] ?? array()) : array(), 2);

function f_displaysamplescategories($arrcategories, $intlevel) {
    //Purpose: Display a level of the samples tree: each category heading, its sub-categories,
    //then its samples
    //Params:	$arrcategories: The category nodes of /samples, each with categories and samples
    //			$intlevel: Heading level of this level
    //Returns: Number of samples displayed
    $lngdisplayed=0;
    foreach ((array)$arrcategories as $arrcategory) {
        if (!is_array($arrcategory)) {
            continue;
        }
        //Category descriptions are stored HTML-encoded and printed as they are
        echo "<h".$intlevel.">".(string)($arrcategory["DESCRIPTION"] ?? "")."</h".$intlevel.">";
        $lngdisplayed+=f_displaysamplescategories($arrcategory["categories"] ?? array(), $intlevel+1);
        $lngdisplayed+=f_displaysamples($arrcategory["samples"] ?? array());
    }
    return $lngdisplayed;
}

function f_displaysamples($arrsamples) {
    //Purpose: Display the samples of one category: the questions as links to the search, the
    //pictures of image samples as one row of thumbnails
    //Returns: Number of samples displayed
    global $strvisionsamplesbaseurl;
    $lngdisplayed=0;
    $inthasitems=false;
    $intimagesopen=false;
    foreach ((array)$arrsamples as $arrsample) {
        if (!is_array($arrsample)) {
            continue;
        }
        //Image sample: a thumbnail button instead of a question link
        if (($arrsample['INPUT_KIND'] ?? "")=="image") {
            $strsamplefile=f_visionsamplefile((string)($arrsample['INPUT_IMAGE_PATH'] ?? ""));
            if ($strsamplefile=="") {
                continue;
            }
            if (!$intimagesopen) {
                echo "<div style=\"display:flex; flex-wrap:wrap; gap:8px; margin:4px 0 8px 0;\">";
                $intimagesopen=true;
            }
            $strsamplesrc=$strvisionsamplesbaseurl."/".rawurlencode($strsamplefile);
            $strsampletitle=get_movie_string('lib_t2s_vision_sample_title');
            echo "<button type=\"button\" class=\"t2s-vision-sample\" data-src=\"".f_htmlattr($strsamplesrc)."\" title=\"".f_htmlattr($strsampletitle)."\" aria-label=\"".f_htmlattr($strsampletitle)."\" style=\"padding:0; border:1px solid #444; border-radius:6px; background:none; cursor:pointer; line-height:0;\">";
            echo "<img src=\"".f_htmlattr($strsamplesrc)."\" alt=\"\" loading=\"lazy\" onerror=\"this.parentNode.style.display='none';\" style=\"height:96px; width:auto; max-width:160px; object-fit:cover; border-radius:5px;\">";
            echo "</button>";
            $lngdisplayed++;
            continue;
        }
        if (!$inthasitems) {
            echo "<ul style=\"margin-top:0; margin-bottom:0; padding-left:18px;\">";
            $inthasitems=true;
        }
        //The API decodes the stored HTML entities of the question, in the page language
        $strevalquestion=(string)($arrsample['QUESTION'] ?? "");
        $strlink="index.php?search=".urlencode($strevalquestion);
        $strevalquestionhtml=str_replace(array("\r","\n"),array(" ","<br />"),htmlspecialchars($strevalquestion,ENT_QUOTES,'UTF-8'));
        $strevalquestionattr=htmlspecialchars(str_replace(array("\r","\n")," ",$strevalquestion),ENT_QUOTES,'UTF-8');
        echo "<li><a href=\"".htmlspecialchars($strlink,ENT_QUOTES,'UTF-8')."\" title=\"".$strevalquestionattr."\">".$strevalquestionhtml."</a></li>";
        $lngdisplayed++;
    }
    if ($inthasitems) {
        echo "</ul>";
    }
    if ($intimagesopen) {
        echo "</div>";
    }
    return $lngdisplayed;
}
?>
