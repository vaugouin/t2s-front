<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/watch-country.inc.php");
include_once(__DIR__."/api-work-blocks.inc.php");

$intapicolorset=f_requestisfieldset("apicolor");

$lngcookieexpires=time()+(365*24*60*60);
//The countries come from the API, like on the movie, series and provider pages, and the
//cookie is resolved the same way: the selector no longer depends on a database connection,
//which a front served by the API alone does not have (the list was empty there).
$arrwatchcountryoptions=f_apiwatchcountryoptions($struilang);
$strwatchcountry=f_apiwatchcountryresolve($arrwatchcountryoptions);

$strapicolor=trim(f_apirequeststring("apicolor",200));

if (!$intapicolorset) {
	if (isset($_COOKIE['apicolor'])) {
		$strapicolor=trim($_COOKIE['apicolor']);
	}
}
switch ($strapicolor) {
case "Blue":
	break;
case "Green":
	break;
default:
	$strapicolor=$strtext2sqlapicolor;
	break;
}
//The model of every task, read and saved exactly as the search reads it (f_text2sqlmodelstate(),
//global-light.inc.php): the lists come from GET /models of the API, filtered by the keys present.
$arrt2smodelstate=f_text2sqlmodelstate($strapicolor);
$strdefaulttag=" <em style=\"opacity:0.7;\">(".get_movie_string('lib_settings_default').")</em>";
if ($intapicolorset) {
	//An instance picked by name (private mode) reached this page rewritten to the Green slot by
	//global-light.inc.php; the cookie keeps the name, or the next page would call the Green slot.
	$strapicolorcookie=($strtext2sqlapiinstancechosen!="" ? "instance-".$strtext2sqlapiinstancechosen : $strapicolor);
	setcookie("apicolor",$strapicolorcookie,$lngcookieexpires,"/");
	$_COOKIE['apicolor']=$strapicolorcookie;
}
//Speed per task: one radio group per task, normal, fast or ultrafast. Kept in the two cookies the
//search reads (fasttasks, ultrafasttasks), a task sitting in one of them at most. The hidden
//`speedset` field says the form was submitted.
if (f_requestisfieldset("speedset")) {
	$arrfastticked=array();
	$arrultrafastticked=array();
	foreach ($arrfasttasks as $strtask=>$strfield) {
		$strspeed=trim(f_apirequeststring("speed_".$strtask,200));
		if ($strspeed=="ultrafast" && isset($arrultrafasttasks[$strtask])) {
			$arrultrafastticked[]=$strtask;
		} elseif ($strspeed=="fast") {
			$arrfastticked[]=$strtask;
		}
	}
	setcookie("fasttasks",implode(",",$arrfastticked),$lngcookieexpires,"/");
	$_COOKIE['fasttasks']=implode(",",$arrfastticked);
	setcookie("ultrafasttasks",implode(",",$arrultrafastticked),$lngcookieexpires,"/");
	$_COOKIE['ultrafasttasks']=implode(",",$arrultrafastticked);
}
$arrfasttasksset=f_text2sqlfasttasks();
$arrultrafasttasksset=f_text2sqlultrafasttasks();

$strreturnurl=trim(f_apirequeststring("return",200));
if ($strreturnurl=="") {
	$strreturnurl="index.php";
}

 // Sanitize return URL to avoid open redirects / javascript: links
 $strreturnurlcandidate=$strreturnurl;
 $strreturnurlcandidate=str_replace(array("\r","\n"),"",$strreturnurlcandidate);
 if (strpos($strreturnurlcandidate,"://")!==false || strpos($strreturnurlcandidate,"\\")!==false) {
 	$strreturnurlcandidate="";
 }
 if (preg_match('/^\s*(?:javascript|data):/i',$strreturnurlcandidate)) {
 	$strreturnurlcandidate="";
 }
 if ($strreturnurlcandidate!="") {
 	if ($strreturnurlcandidate[0]=='/') {
 		$strreturnurlcandidate=ltrim($strreturnurlcandidate,'/');
 	}
 	if (strpos($strreturnurlcandidate,'..')!==false) {
 		$strreturnurlcandidate="";
 	}
 }
 if ($strreturnurlcandidate=="") {
 	$strreturnurl="index.php";
 } else {
 	$strreturnurl=$strreturnurlcandidate;
 }

{
	f_headerdisplay(get_movie_string('lib_text2sql_settings'));
	echo "<h1><a href=\"text2sql-settings.php\">".get_movie_string('lib_text2sql_settings')."</a></h1>";


	echo "<form method=\"GET\" style=\"margin-top:8px;\">";
	echo "<input type=\"hidden\" name=\"return\" value=\"".htmlspecialchars($strreturnurl,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."\">";

	echo "<div style=\"margin-top:8px;\"><strong>".get_movie_string('lib_watch_country')."</strong></div>";
	echo "<select name=\"watch_country\">";
	echo "<option value=\"\"".($strwatchcountry===""?" selected":"").">".
		htmlspecialchars(get_movie_string('lib_watch_country_choose'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."</option>";
	foreach ($arrwatchcountryoptions as $strcountrycode=>$strcountryname) {
		echo "<option value=\"".htmlspecialchars($strcountrycode,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."\"".
			($strwatchcountry===$strcountrycode?" selected":"").">".
			htmlspecialchars($strcountryname,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')." (".
			htmlspecialchars($strcountrycode,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').")</option>";
	}
	echo "</select>";

	//Private mode: every API instance, by name, with its state and the one the front end uses
	//(the instance behind the default slot, $strtext2sqlapicolor). Picking that one stores the slot
	//itself, so the choice follows the next switch of the clients instead of staying on a name.
	if ($intprivate && empty($intbyok) && count($arrtext2sqlapiinstances)>0) {
		$strliveinstance=f_text2sqlapiinstance($strtext2sqlapicolor);
		$strcurrentinstance=($strtext2sqlapiinstancechosen!="" ? $strtext2sqlapiinstancechosen : f_text2sqlapiinstance($strapicolor));
		echo "<div style=\"margin-top:8px;\"><strong>API instance</strong></div>";
		foreach ($arrtext2sqlapiinstances as $strname=>$strurl) {
			$stranswering=f_text2sqlapiinstanceaturl($strurl);
			$intlive=($strliveinstance!="" && $strname===$strliveinstance);
			$strvalue=($intlive ? $strtext2sqlapicolor : "instance-".$strname);
			$intchecked=($strcurrentinstance!="" && $strname===$strcurrentinstance);
			$strport=(string)parse_url($strurl,PHP_URL_PORT);
			$strstate="";
			if ($stranswering=="") {
				$strstate=" <em style=\"opacity:0.7;\">(not answering)</em>";
			} elseif ($stranswering!==$strname) {
				$strstate=" <em style=\"opacity:0.7;\">(answers as ".htmlspecialchars($stranswering,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').")</em>";
			}
			echo "<label style=\"display:block; margin:4px 0;\">";
			echo "<input type=\"radio\" name=\"apicolor\" value=\"".htmlspecialchars($strvalue,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."\"".($intchecked?" checked":"")."> ";
			echo f_apiinstancechip($strname)." ".htmlspecialchars(ucfirst($strname),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').($strport!="" ? " (:".htmlspecialchars($strport,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').")" : "");
			echo $strstate;
			if ($intlive) {
				echo " <strong>used by the front end</strong>".$strdefaulttag;
			}
			echo "</label>";
		}
	}

	//Public and demo modes: no colour choice (global-light.inc.php ignores it). Private mode lists
	//the instances above, or the two slots when no instance list is configured.
	$arrcolors=($intprivate && empty($intbyok) && count($arrtext2sqlapiinstances)==0 ? array("Blue","Green") : array());
	if (count($arrcolors)>0) {
		echo "<div style=\"margin-top:8px;\"><strong>API color</strong></div>";
	} elseif (!$intprivate || !empty($intbyok)) {
		//Read-only: the instance and version that answer on the default slot, the only one these
		//pages call. Nothing to choose, but a visitor reporting a result can say which API gave it.
		$strservedinstance=f_text2sqlapiinstance($strtext2sqlapicolor);
		$strservedversion=f_text2sqlapiversion($strtext2sqlapicolor);
		echo "<div style=\"margin-top:8px;\"><strong>API</strong></div>";
		echo "<div style=\"margin:4px 0;\">";
		if ($strservedinstance!="") {
			echo f_apiinstancechip($strservedinstance)." ".htmlspecialchars(ucfirst($strservedinstance),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
		}
		if ($strservedversion!="") {
			echo ($strservedinstance!="" ? " · " : "")."version ".htmlspecialchars($strservedversion,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
		}
		if ($strservedinstance=="" && $strservedversion=="") {
			echo "<em style=\"opacity:0.7;\">".get_movie_string('lib_settings_not_answering')."</em>";
		}
		echo "</div>";
	}
	foreach ($arrcolors as $strcolor) {
		$intchecked=($strapicolor===$strcolor);
		echo "<label style=\"display:block; margin:4px 0;\">";
		echo "<input type=\"radio\" name=\"apicolor\" value=\"".htmlspecialchars($strcolor,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."\"".($intchecked?" checked":"")."> ";
		//The slot's name, and the instance that answers on it with its own dot
		$strinstance=f_text2sqlapiinstance($strcolor);
		echo f_apiinstancechip($strinstance)." ".htmlspecialchars($strcolor,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').($strinstance!="" ? " (".htmlspecialchars($strinstance,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').")" : "").($strcolor===$strtext2sqlapicolor?$strdefaulttag:"");
		echo "</label>";
	}

	//The keys of the demo mode: which are stored, and where to add, change or forget each one.
	//The models below are those of the providers with a key.
	if (!empty($intbyok)) {
		echo "<div style=\"margin-top:10px;\"><strong>".get_movie_string('lib_settings_keys')."</strong></div>";
		foreach (f_mcproviders() as $strprovider=>$arrprovider) {
			$intstored=in_array($strprovider,$arrt2smodelstate["providers"],true);
			echo "<div style=\"margin:4px 0;\">".htmlspecialchars($arrprovider["name"],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').": ";
			echo "<em>".get_movie_string($intstored ? 'lib_settings_key_stored' : 'lib_settings_key_none')."</em> ";
			echo "<a href=\"".f_htmlattr($arrprovider["page"]."?return=".rawurlencode("text2sql-settings.php"))."\">".get_movie_string($intstored ? 'lib_settings_key_change' : 'lib_settings_key_add')."</a>";
			echo "</div>";
		}
	}

	$arrmodeltasks=array(
		"entity_extraction"=>'lib_settings_eemodel',
		"text2sql"=>'lib_settings_t2smodel',
		"complex"=>'lib_settings_complexmodel',
		"result_entity"=>'lib_settings_resultentitymodel',
		"vision"=>'lib_settings_visionmodel',
		"embeddings"=>'lib_settings_embeddingmodel'
	);
	$arrmodeltaskcookies=f_mctasks();
	$arrproviderinfo=f_mcproviders();
	if (!f_mcvalid($arrt2smodelstate["catalogue"])) {
		echo "<p style=\"margin-top:10px;\"><em>".get_movie_string('lib_settings_models_unavailable')."</em></p>";
	} elseif (count($arrt2smodelstate["providers"])==0) {
		echo "<p style=\"margin-top:10px;\"><em>".get_movie_string('lib_settings_models_need_key')."</em></p>";
	} else {
		echo f_text2sqlfallbackhtml($arrt2smodelstate["fallbacks"]);
		//The cost of one question with the models in use, then what the figures are
		$dbltotal=0.0;
		$inttotalknown=true;
		foreach ($arrt2smodelstate["models"] as $strtotaltask=>$strtotalmodel) {
			if ($strtotaltask=="vision" || $strtotalmodel=="") {
				continue;
			}
			$dbltaskestimate=f_mcestimate($arrt2smodelstate["catalogue"],$strtotaltask,$strtotalmodel);
			if ($dbltaskestimate===null) {
				$inttotalknown=false;
				continue;
			}
			$dbltotal+=$dbltaskestimate;
		}
		if ($dbltotal>0) {
			echo "<p style=\"margin-top:10px;\"><strong>".htmlspecialchars(sprintf(get_movie_string('lib_settings_estimate_total'),f_mcformatusd($dbltotal,$struilang)),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."</strong>".($inttotalknown ? "" : " (".htmlspecialchars(get_movie_string('lib_settings_estimate_partial'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').")")."<br><small style=\"opacity:0.8;\">".htmlspecialchars(get_movie_string('lib_settings_estimate_note'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."</small></p>";
		}
		foreach ($arrmodeltasks as $strtask=>$strlabelkey) {
			echo "<div style=\"margin-top:10px;\"><strong>".get_movie_string($strlabelkey)."</strong></div>";
			$arrgroups=f_mctaskmodels($arrt2smodelstate["catalogue"],$strtask,$arrt2smodelstate["providers"]);
			if (count($arrgroups)==0) {
				//The embeddings with an Anthropic key alone: nothing to pick, and no search possible
				//until an OpenAI or a Google key is added.
				echo "<p class=\"t2s-byok-status\" role=\"status\"><strong>".htmlspecialchars(get_movie_string('lib_byok_embeddings_needed'),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."</strong></p>";
				echo (!empty($intbyok) ? f_byokkeylinkshtml("text2sql-settings.php",array("openai","google")) : "");
				continue;
			}
			$strcookie=$arrmodeltaskcookies[$strtask];
			foreach ($arrgroups as $strprovider=>$arrmodels) {
				$strproviderdefault=f_mcproviderdefault($arrt2smodelstate["catalogue"],$strtask,$strprovider);
				if (count($arrgroups)>1) {
					echo "<div style=\"margin:6px 0 2px 0; opacity:0.8;\">".htmlspecialchars($arrproviderinfo[$strprovider]["name"],ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."</div>";
				}
				foreach ($arrmodels as $strmodel) {
					$intchecked=($arrt2smodelstate["models"][$strtask]===$strmodel);
					echo "<label style=\"display:block; margin:4px 0;\">";
					echo "<input type=\"radio\" name=\"".$strcookie."\" value=\"".htmlspecialchars($strmodel,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."\"".($intchecked?" checked":"")."> ";
					$strmodelicon=f_mcmodelicon($strmodel);
					echo ($strmodelicon!=""?$strmodelicon." ":"").htmlspecialchars($strmodel,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').($strproviderdefault===$strmodel?$strdefaulttag:"");
					$dblestimate=f_mcestimate($arrt2smodelstate["catalogue"],$strtask,$strmodel);
					if ($dblestimate!==null) {
						echo " <span style=\"opacity:0.7;\">≈ ".htmlspecialchars(f_mcformatusd($dblestimate,$struilang),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')." ".get_movie_string($strtask=="vision" ? 'lib_settings_per_photo' : 'lib_settings_per_question')."</span>";
					}
					echo "</label>";
				}
			}
		}
	}

	//Speed per task: three states, so radio buttons. Ultrafast wins over Fast in the API, and it
	//exists only for GPT-6.2 Astra and GPT-6.2 Sol among the listed models (Fast on the other models).
	$arrfastlabels=array(
		"entity_extraction"=>get_movie_string('lib_settings_task_entity_extraction'),
		"text2sql"=>get_movie_string('lib_settings_task_text2sql'),
		"complex"=>get_movie_string('lib_settings_task_complex'),
		"result_entity"=>get_movie_string('lib_settings_task_result_entity'),
		"vision"=>get_movie_string('lib_settings_task_vision')
	);
	$arrspeedlabels=array(
		"normal"=>get_movie_string('lib_settings_speed_normal'),
		"fast"=>get_movie_string('lib_settings_speed_fast'),
		"ultrafast"=>get_movie_string('lib_settings_speed_ultrafast')
	);
	echo "<div style=\"margin-top:10px;\"><strong>".get_movie_string('lib_settings_speed')."</strong></div>";
	echo "<input type=\"hidden\" name=\"speedset\" value=\"1\">";
	foreach ($arrfastlabels as $strtask=>$strlabel) {
		$strcurrent="normal";
		if (in_array($strtask,$arrultrafasttasksset,true)) {
			$strcurrent="ultrafast";
		} elseif (in_array($strtask,$arrfasttasksset,true)) {
			$strcurrent="fast";
		}
		echo "<fieldset style=\"margin:6px 0; border:1px solid #444; border-radius:6px; padding:4px 10px;\">";
		echo "<legend>".htmlspecialchars($strlabel,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."</legend>";
		foreach ($arrspeedlabels as $strspeed=>$strspeedlabel) {
			echo "<label style=\"display:block; margin:2px 0;\">";
			echo "<input type=\"radio\" name=\"speed_".htmlspecialchars($strtask,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."\" value=\"".$strspeed."\"".($strcurrent===$strspeed?" checked":"")."> ";
			echo htmlspecialchars($strspeedlabel,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').($strspeed==="normal"?$strdefaulttag:"");
			echo "</label>";
		}
		echo "</fieldset>";
	}

	echo "<div style=\"margin-top:10px;\">";
	echo "<input type=\"submit\" value=\"".f_htmlattr(get_movie_string('lib_settings_apply'))."\">";
	echo "</div>";
	echo "</form>";

	echo "<p><a href=\"".htmlspecialchars($strreturnurl,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."\">".get_movie_string('lib_settings_back')."</a></p>";

	f_footerdisplay();
}

?>
