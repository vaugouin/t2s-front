<?php
ini_set('memory_limit', -1);
ini_set('max_execution_time',-1);

//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");

$stryoutubeid=f_apirequeststring("yid",20);
$strvideoname="";
$strvideotype="";
$strcontenttype="";
$lngcontentid=0;
$strcontenturl="";

if ($stryoutubeid!="" && preg_match('/^[A-Za-z0-9_-]{11}$/',$stryoutubeid)) {
	//The movie or series the video belongs to, for the title and the back link (like images.php)
	$inthttpcode=0;
	$strerror="";
	$rstemp=f_apiget("/videos/youtube/".$stryoutubeid,array(),$inthttpcode,$strerror);
	if (is_array($rstemp)) {
		$strvideoname=trim((string)($rstemp['VIDEO_NAME'] ?? ''));
		$strvideotype=trim((string)($rstemp['VIDEO_TYPE'] ?? ''));
		$strcontenttype=(string)($rstemp['CONTENT_TYPE'] ?? '');
		$lngcontentid=(int)($rstemp['ID'] ?? 0);
	}
	if (($strcontenttype=="movie" || $strcontenttype=="serie") && $lngcontentid>0) {
		$strcontenturl=$strcontenttype.".php?".$strcontenttype."id=".$lngcontentid;
	}
}

$strpagetitle=($strvideoname!=""?$strvideoname:"YouTube player");
//Social preview: the video thumbnail is the visual shown when the page URL is shared.
//Level 2 (hqdefault, 480x360) rather than maxresdefault, which 404s on many older videos and
//would leave the share with no image at all.
$arrsocialvideo=array();
if ($strvideotype!="") {
	$arrsocialvideo['description']=$strvideotype;
}
if ($stryoutubeid!="" && preg_match('/^[A-Za-z0-9_-]{11}$/',$stryoutubeid)) {
	$arrsocialvideo['image']=f_socialimageurl(f_getvideothumbnail($stryoutubeid,"youtube",2));
	$arrsocialvideo['imagewidth']=480;
	$arrsocialvideo['imageheight']=360;
	$arrsocialvideo['imagealt']=$strpagetitle;
}
f_headerdisplay($strpagetitle,"",$arrsocialvideo);
echo "<h1><a href=\"yt-player.php\">YouTube player</a></h1>";
// Back link to the parent movie/serie, mirroring images.php
if ($strcontenturl!="") {
	echo "<h2><a href=\"".$strcontenturl."\">".get_movie_string('lib_gallery_back_'.$strcontenttype)."</a></h2>";
}

if ($stryoutubeid=="") {
	echo "<p>Missing parameter: yid</p>";
} else {
	if (!preg_match('/^[A-Za-z0-9_-]{11}$/',$stryoutubeid)) {
		echo "<p>Invalid YouTube id</p>";
	} else {
		if ($strvideoname!="") {
			echo "<h1>".htmlspecialchars($strvideoname,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."</h1>";
			if ($strvideotype!="") {
				echo "<div>".htmlspecialchars($strvideotype,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8')."</div>";
			}
		}
		$strembedurl="https://www.youtube.com/embed/".$stryoutubeid;
		echo "<div style=\"max-width: 1000px;\">";
		echo "<div style=\"position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden;\">";
		echo "<iframe src=\"".$strembedurl."\" title=\"YouTube video player\" style=\"position:absolute;top:0;left:0;width:100%;height:100%;border:0;\" allow=\"accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share\" allowfullscreen></iframe>";
		echo "</div>";
		echo "</div>";
	}
}

f_footerdisplay();

?>
