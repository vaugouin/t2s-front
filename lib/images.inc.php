<?php
//The page draws the site header and footer like every other page (theme, menu, language
//switch); its own styles follow the header, in the body.
//PhotoSwipe 5 (MIT), see lib/image-gallery.inc.php
//This page reads all its data from the API: no database connection is opened for it.
$intapionly=true;
include_once(__DIR__."/image-gallery.inc.php");
include(__DIR__."/global-light.inc.php");
include(__DIR__."/language.inc.php");
include_once(__DIR__."/t2s-gallery.inc.php");

//The record whose images are shown: the first identifier present in the request
$strcontenttype="";
$lngcontentid=0;
foreach (array("network","movie","serie","person","collection","company") as $strkind) {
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
$strimagetype=f_t2sgalleryimagetype(array("poster","backdrop","logo","profile"));
$strlang=f_t2sgallerylang();
//The styles of the gallery go in <head>, through the header
ob_start();
?>
<style>
#imagegallery {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
#imagegallery a img {
    max-width: 300px;
    width: 100%;
    height: auto;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.3);
    transition: transform 0.3s;
}
#imagegallery a img:hover {
    transform: scale(1.05);
}
</style>
<?php
$strgalleryhead=f_gallerycsshtml().ob_get_clean();
f_headerdisplay(get_movie_string('lib_images_gallery'),"",array(),$strgalleryhead);
?>
<h1><?php echo get_movie_string('lib_images_gallery'); ?></h1>
<h2><?php echo "<a href=\"".$strcontenturl."\">".get_movie_string('lib_gallery_back_'.$strcontenttype)."</a>"; ?></h2>
<h2><?php echo f_gallerytypelabel($strimagetype) ?></h2>

<div id="imagegallery">
<?php
	$strname="";
	$images=($strcontenttype!="") ? f_t2sgalleryimages("/images/".$strcontenttype."/".$lngcontentid,$strimagetype,$strlang,$strname) : array();
    foreach ($images as $image) {
    	//The link carries data-pswp-width / data-pswp-height, computed from the WIDTH and HEIGHT columns
    	echo f_galleryitemhtml($image['large'],$image['thumb'],$image['title'],$image['width'],$image['height'],$image['type']);
    }
    ?>
</div>

<?php
//PhotoSwipe 5 lightbox, loaded as an ES module (lib/image-gallery.inc.php)
echo f_galleryscripthtml("imagegallery");
?>

<?php
f_footerdisplay();
?>
