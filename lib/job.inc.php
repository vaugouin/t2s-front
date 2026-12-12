<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/t2s-workpage.inc.php");

$strjob=trim(f_apirequeststring("job",200));
if ($strjob!="") {
	//The job as TMDb writes it, in English, and its department
	f_t2sworkpage("/jobs/".rawurlencode($strjob),"job.php",array("job"=>$strjob),array("movies","series","persons"),function($rstemp) use ($strjob) {
		$strname=trim((string)($rstemp['CREW_JOB'] ?? $strjob));
		$strdepartment=trim((string)($rstemp['CREW_DEPARTMENT'] ?? ''));
		return $strname.(($strdepartment!="" && $strdepartment!=$strname) ? " (".$strdepartment.")" : "");
	},"job",'lib_job_not_found');
} else {
	$strmessage=get_movie_string('lib_job_not_set');
	f_headerdisplay($strmessage);
	echo "<h1>".$strmessage."</h1>";
}
?>
