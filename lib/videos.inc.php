<?php
//The page draws the site header and footer like every other page (theme, menu, language
//switch); its own styles follow the header, in the body.
//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/t2s-gallery.inc.php");

// Gallery of the YouTube videos of a movie or a series, sibling of images.php, from the API
// (/videos/movie/{id}, /videos/serie/{id}): each video is a lazy-loaded thumbnail linking to
// the player (lazy-loading is the lesson of images.php: don't fetch every thumbnail at once).
$strcontenttype="";
$lngcontentid=0;
foreach (array("movie","serie") as $strkind) {
	$lngid=f_apirequestlong($strkind."id");
	if ($lngid>0) {
		$strcontenttype=$strkind;
		$lngcontentid=$lngid;
	}
}
$strcontenturl="";
if ($strcontenttype!="") {
	$strcontenturl=$strcontenttype.".php?".$strcontenttype."id=".$lngcontentid;
}
$strlang=f_t2sgallerylang();
//The styles of the gallery go in <head>, through the header
ob_start();
?>
<style>
#videogallery {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
}
.videocard {
    display: block;
    width: 320px;
    max-width: 100%;
    text-decoration: none;
    color: inherit;
}
.videothumb {
    position: relative;
    display: block;
    border-radius: 8px;
    overflow: hidden;
    background: #000;
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    aspect-ratio: 16 / 9;
}
.videothumb img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
}
.videocard:hover .videothumb img {
    transform: scale(1.05);
}
.videothumb .playicon {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 64px;
    height: 64px;
    background: rgba(0,0,0,0.6);
    border-radius: 50%;
}
.videothumb .playicon::after {
    content: "";
    position: absolute;
    top: 50%;
    left: 54%;
    transform: translate(-50%, -50%);
    border-style: solid;
    border-width: 11px 0 11px 19px;
    border-color: transparent transparent transparent #fff;
}
.videocaption {
    display: block;
    margin-top: 6px;
    font-size: 14px;
    line-height: 1.3;
}
.videocaption .vtype {
    opacity: 0.7;
    font-size: 12px;
}
</style>
<?php
$strgalleryhead=ob_get_clean();
f_headerdisplay(get_movie_string('lib_videos_gallery'),"",array(),$strgalleryhead);
?>
<h1><?php echo get_movie_string('lib_videos_gallery'); ?></h1>
<?php if ($strcontenttype!="") { ?>
<h2><?php echo "<a href=\"".$strcontenturl."\">".get_movie_string('lib_gallery_back_'.$strcontenttype)."</a>"; ?></h2>
<?php } ?>

<div id="videogallery">
<?php
	$lngvideocount=0;
	if ($strcontenttype!="" && $lngcontentid>0) {
		$arrquery=array();
		if ($strlang!="") {
			$arrquery["lang"]=$strlang;
		}
		$inthttpcode=0;
		$strerror="";
		$rstempapi=f_apiget("/videos/".$strcontenttype."/".$lngcontentid,$arrquery,$inthttpcode,$strerror);
		if (is_array($rstempapi)) {
			foreach (($rstempapi["videos"] ?? array()) as $rstempvideo) {
				$strvideokey=trim((string)$rstempvideo["VIDEO_KEY"]);
				if ($strvideokey=="") {
					continue;
				}
				$strvideokeyenc=rawurlencode($strvideokey);
				$strplayerurl="yt-player.php?yid=".$strvideokeyenc; // internal embedded player (iframe)
				$strthumburl="https://img.youtube.com/vi/".$strvideokeyenc."/hqdefault.jpg";
				$strvideoname=trim((string)$rstempvideo["VIDEO_NAME"]);
				$strvideotype=trim((string)$rstempvideo["VIDEO_TYPE"]);
				$strelem ="<a class=\"videocard\" href=\"".$strplayerurl."\">";
				$strelem.="<span class=\"videothumb\"><img loading=\"lazy\" decoding=\"async\" src=\"".$strthumburl."\" alt=\"".htmlspecialchars($strvideoname)."\"><span class=\"playicon\"></span></span>";
				$strelem.="<span class=\"videocaption\">".htmlspecialchars($strvideoname);
				if ($strvideotype!="") {
					//The TMDb video type, named in the language of the page when it has a label
					$strvideotypekey='lib_video_type_'.str_replace(' ','_',strtolower($strvideotype));
					$strvideotypelabel=get_movie_string($strvideotypekey);
					if ($strvideotypelabel===$strvideotypekey || $strvideotypelabel==="") {
						$strvideotypelabel=$strvideotype;
					}
					$strelem.="<br /><span class=\"vtype\">".htmlspecialchars($strvideotypelabel)."</span>";
				}
				$strelem.="</span>";
				$strelem.="</a>";
				echo $strelem;
				$lngvideocount++;
			}
		}
	}
	if ($lngvideocount==0) {
		echo "<p>".get_movie_string('lib_videos_none')."</p>";
	}
?>
</div>

<?php
f_footerdisplay();
?>
