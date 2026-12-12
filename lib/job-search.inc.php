<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/t2s-index.inc.php");

f_t2sindexsearchpage("job","job-search.php","lib_job_search",array("Director","Composer","Cinematography","Editor","Stunt"));
?>
