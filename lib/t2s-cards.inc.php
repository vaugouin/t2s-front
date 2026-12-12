<?php
//Display fields of the records a search result names by id. The generated SQL often returns
//an id without the name, the year or the picture of the record; the cards read them from the
//API (/lookup/cards), in one call for the whole page: the ids of every row are collected
//first (f_t2scardsprefetch), and the first field asked for fetches them all.

$arrt2scardkinds=array(
	"ID_MOVIE"=>"movie", "ID_SERIE"=>"serie", "ID_PERSON"=>"person", "ID_TOPIC"=>"topic",
	"ID_COMPANY"=>"company", "ID_NETWORK"=>"network", "ID_GENRE"=>"genre", "ID_T2S_LIST"=>"list",
	"ID_T2S_COLLECTION"=>"collection", "ID_MOVEMENT"=>"movement", "ID_GROUP"=>"group",
	"ID_DEATH"=>"death", "ID_AWARD"=>"award", "ID_NOMINATION"=>"nomination",
	"ID_TECHNICAL"=>"technical", "ID_RECEPTION_LABEL"=>"reception_label",
	"ID_LOCATION"=>"location", "ID_SOURCE_WORK"=>"source_work", "ID_WIKIDATA"=>"wikidata",
);
$arrt2scardpending=array();
$arrt2scards=array();

function f_t2scardid($strkind,$id) {
	//Purpose: The id as the API takes it, "" when it is not one
	$id=trim((string)$id);
	if ($strkind=="wikidata") {
		return preg_match('/^[QP][0-9]{1,12}$/',$id) ? $id : "";
	}
	return preg_match('/^[0-9]{1,12}$/',$id) ? $id : "";
}

function f_t2scardwant($strkind,$id) {
	//Purpose: Note one record whose fields a card may ask for
	global $arrt2scardpending, $arrt2scards;
	$id=f_t2scardid($strkind,$id);
	if ($id!="" && !isset($arrt2scards[$strkind][$id])) {
		$arrt2scardpending[$strkind][$id]=true;
	}
}

function f_t2scardsprefetch($arrresults) {
	//Purpose: Note the ids of every row of a result page, before the cards are drawn
	//Params:	$arrresults: The result items of /search, each with its "data" row
	global $arrt2scardkinds;
	foreach ((array)$arrresults as $arritem) {
		if (!isset($arritem['data']) || !is_array($arritem['data'])) {
			continue;
		}
		$arrrow=$arritem['data'];
		foreach ($arrrow as $strkey => $value) {
			if (isset($arrt2scardkinds[$strkey])) {
				f_t2scardwant($arrt2scardkinds[$strkey],$value);
			}
		}
		if (isset($arrrow["ID_CONTENT"]) && isset($arrrow["CONTENT_TYPE"]) && in_array($arrrow["CONTENT_TYPE"],array("movie","serie"),true)) {
			f_t2scardwant($arrrow["CONTENT_TYPE"],$arrrow["ID_CONTENT"]);
		}
	}
}

function f_t2scardfield($strkind,$id,$strfield) {
	//Purpose: One display field of one record, in the page language
	//Params:	$strkind: movie, serie, person, topic, company, network, genre, list, collection,
	//			movement, group, death, award, nomination, technical, reception_label, location,
	//			source_work or wikidata
	//			$id: Its id; $strfield: The column, such as MOVIE_TITLE or POSTER_PATH
	//Returns: The value, "" when the record or the field is unknown or the API did not answer
	global $arrt2scardpending, $arrt2scards, $struilang;
	$id=f_t2scardid($strkind,$id);
	if ($id=="") {
		return "";
	}
	if (!isset($arrt2scards[$strkind][$id])) {
		f_t2scardwant($strkind,$id);
		$arrquery=array("ui_language"=>$struilang);
		foreach ($arrt2scardpending as $strpendingkind => $arrids) {
			$arrquery[$strpendingkind]=implode(",",array_slice(array_keys($arrids),0,200));
		}
		$arranswer=f_apiget("/lookup/cards",$arrquery);
		foreach ($arrt2scardpending as $strpendingkind => $arrids) {
			foreach ($arrids as $strpendingid => $inttrue) {
				//An id the API does not know is remembered too, so it is asked for once only
				$arrt2scards[$strpendingkind][(string)$strpendingid]=(is_array($arranswer) && isset($arranswer[$strpendingkind][(string)$strpendingid])) ? $arranswer[$strpendingkind][(string)$strpendingid] : array();
			}
		}
		$arrt2scardpending=array();
	}
	$value=$arrt2scards[$strkind][$id][$strfield] ?? "";
	return $value===null ? "" : (string)$value;
}
?>
