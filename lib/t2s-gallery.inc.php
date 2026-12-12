<?php
//The image galleries of a record (movie, series, season, episode, person, company, network,
//collection): the images come from the API, one call per page, and are drawn by PhotoSwipe
//(lib/image-gallery.inc.php).

function f_t2sgalleryimagetype($arrallowed) {
	//Purpose: The image type asked for, "all" by default or when the value is unknown
	//Params:	$arrallowed: The types this gallery offers
	//Returns: The type
	return f_apirequestchoice("imagetype",array_merge(array("all"),$arrallowed),"all");
}

function f_t2sgallerylang() {
	//Purpose: The language filter of a gallery, two lowercase letters or ""
	$strlang=strtolower(substr(f_apirequeststring("lang",10),0,2));
	return preg_match('/^[a-z]{2}$/',$strlang) ? $strlang : "";
}

function f_t2sgalleryimages($strapipath,$strimagetype,$strlang,&$strname) {
	//Purpose: The images of one record, ready for f_galleryitemhtml
	//Params:	$strapipath: Path of the gallery in the API, such as "/images/movie/603"
	//			$strimagetype, $strlang: The filters (see f_t2sgalleryimagetype, f_t2sgallerylang)
	//			$strname: set by reference, the name of the record ("" when unknown)
	//Returns: The images, each with large, thumb, title, type, width, height; none when the
	//record is not in the catalogue or the API did not answer
	global $struilang;
	$strname="";
	$arrquery=array("ui_language"=>$struilang,"image_type"=>$strimagetype);
	if ($strlang!="") {
		$arrquery["lang"]=$strlang;
	}
	$inthttpcode=0;
	$strerror="";
	$rstemp=f_apiget($strapipath,$arrquery,$inthttpcode,$strerror);
	$images=array();
	if (!is_array($rstemp)) {
		return $images;
	}
	$strname=trim((string)($rstemp["NAME"] ?? ""));
	foreach (($rstemp["images"] ?? array()) as $rstempimage) {
		$strimagepath=(string)($rstempimage["IMAGE_PATH"] ?? "");
		if ($strimagepath=="") {
			continue;
		}
		$images[]=array(
			'large'=>"https://image.tmdb.org/t/p/w780".$strimagepath,
			'thumb'=>"https://media.themoviedb.org/t/p/w130_and_h195_bestv2".$strimagepath,
			'title'=>f_gallerytypelabel($rstempimage['TYPE_IMAGE'] ?? ""),
			'type'=>(string)($rstempimage['TYPE_IMAGE'] ?? ""),
			'width'=>(int)($rstempimage['WIDTH'] ?? 0),
			'height'=>(int)($rstempimage['HEIGHT'] ?? 0),
		);
	}
	return $images;
}
?>
