<?php
//Lists of a record sheet (the movies of a technical format, the persons of a cause of death, the
//series of a topic...) read one page of 50 rows at a time, with previous / next links.
//
//Why: these sheets used to read every row of every list, in API pages of 5000 rows, on every view.
//A colour process counts some 27,000 films (measured 2026-12-07), so one view of its sheet made the
//API run query after query over the whole list. Asking for one page of 50 costs one call of about
//a second, whatever the length of the list.
//
//How a sheet uses it: the record is asked with rows_per_page = T2S_API_LIST_ROWS_PER_PAGE, so it
//already carries page 1 of each list; f_apilistpage() returns those rows, or reads the page the
//visitor asked for alone. Each list has its own page parameter (movie_page, serie_page,
//person_page); a link keeps the pages of the other lists of the sheet, so paging one list does not
//send the others back to page 1.
//
//Nothing here prints: the functions return arrays and strings, so test/api-list-pagination-test.php
//can check them alone (it stubs the few page functions the HTML uses).

if (!defined('T2S_API_LIST_ROWS_PER_PAGE')) {
	define('T2S_API_LIST_ROWS_PER_PAGE', 50);
}

if (!function_exists('f_apilistpageinfo')) {
	function f_apilistpageinfo($lngpage, $lngrowsperpage, $lngtotalrows) {
		//Purpose: Where one page sits in a list
		//Params:	$lngpage: page asked for; out of range, it is brought back to the first or the last
		//			$lngrowsperpage: rows per page (50 when not positive)
		//			$lngtotalrows: rows of the whole list
		//Returns: array page, rows_per_page, total_rows, total_pages, offset, first_row, last_row
		$lngrowsperpage=(int)$lngrowsperpage;
		if ($lngrowsperpage<=0) {
			$lngrowsperpage=T2S_API_LIST_ROWS_PER_PAGE;
		}
		$lngtotalrows=max(0, (int)$lngtotalrows);
		$lngtotalpages=max(1, (int)ceil($lngtotalrows/$lngrowsperpage));
		$lngpage=min(max(1, (int)$lngpage), $lngtotalpages);
		$lngoffset=($lngpage-1)*$lngrowsperpage;
		return array(
			"page"=>$lngpage,
			"rows_per_page"=>$lngrowsperpage,
			"total_rows"=>$lngtotalrows,
			"total_pages"=>$lngtotalpages,
			"offset"=>$lngoffset,
			"first_row"=>($lngtotalrows>0 ? $lngoffset+1 : 0),
			"last_row"=>($lngtotalrows>0 ? min($lngoffset+$lngrowsperpage, $lngtotalrows) : 0)
		);
	}
}

if (!function_exists('f_apilistpageurl')) {
	function f_apilistpageurl($strscript, $arrids, $arrrequest, $strparam, $lngtarget, $stranchor) {
		//Purpose: URL of one page of one list of a sheet
		//Params:	$strscript: the sheet, such as "award.php"
		//			$arrids: its identifying parameters, such as array("awardid"=>12)
		//			$arrrequest: the parameters of the current request ($_GET); only the page
		//			parameters of the other lists (<word>_page, above 1) are carried over
		//			$strparam: the page parameter of this list; $lngtarget: the page it links to
		//			$stranchor: id of the section of the list, so the browser lands on it
		//Returns: the relative URL
		$arrquery=array();
		foreach ((is_array($arrids) ? $arrids : array()) as $strkey=>$varvalue) {
			$arrquery[(string)$strkey]=$varvalue;
		}
		foreach ((is_array($arrrequest) ? $arrrequest : array()) as $strkey=>$varvalue) {
			if (is_string($strkey) && preg_match('/^[a-z]+_page$/', $strkey) && $strkey!==$strparam && is_scalar($varvalue) && (int)$varvalue>1) {
				$arrquery[$strkey]=(int)$varvalue;
			}
		}
		if ((int)$lngtarget>1) {
			$arrquery[$strparam]=(int)$lngtarget;
		} else {
			unset($arrquery[$strparam]);
		}
		$stranchor=preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$stranchor);
		return $strscript.($arrquery ? "?".http_build_query($arrquery, "", "&") : "").($stranchor!=="" ? "#".$stranchor : "");
	}
}

if (!function_exists('f_apilistpaginationhtml')) {
	function f_apilistpaginationhtml($strscript, $arrids, $strparam, $arrpageinfo, $stranchor, $arrrequest=null) {
		//Purpose: The "rows x-y of n, page p of q" line and the previous / next links of one list
		//Returns: the HTML, "" when the list holds on one page
		$lngtotalpages=max(1, (int)($arrpageinfo["total_pages"] ?? 1));
		if ($lngtotalpages<=1) {
			return "";
		}
		if ($arrrequest===null) {
			$arrrequest=$_GET;
		}
		$lngpage=max(1, (int)($arrpageinfo["page"] ?? 1));
		$strhtml="<nav class=\"work-property-pagination\">";
		$strhtml.="<p>".f_htmlspecialchars(sprintf(get_movie_string('lib_provider_pagination_summary'),
			(int)($arrpageinfo["first_row"] ?? 0), (int)($arrpageinfo["last_row"] ?? 0), (int)($arrpageinfo["total_rows"] ?? 0), $lngpage, $lngtotalpages))."</p><p>";
		foreach (array(-1, 1) as $lngstep) {
			$lngtarget=$lngpage+$lngstep;
			if ($lngtarget<1 || $lngtarget>$lngtotalpages) {
				continue;
			}
			if ($lngstep>0 && $lngpage>1) {
				$strhtml.=" · ";
			}
			$strurl=f_apilistpageurl($strscript, $arrids, $arrrequest, $strparam, $lngtarget, $stranchor);
			$strhtml.="<a rel=\"".($lngstep<0 ? "prev" : "next")."\" href=\"".f_htmlattr($strurl)."\">".f_htmlspecialchars(get_movie_string($lngstep<0 ? 'lib_provider_pagination_previous' : 'lib_provider_pagination_next'))."</a>";
		}
		$strhtml.="</p></nav>";
		return $strhtml;
	}
}

if (!function_exists('f_apilistpage')) {
	function f_apilistpage($strapipath, $arrapiquery, $strcollection, $arrrecord, $strparam, $strscript, $arrids, $stranchor) {
		//Purpose: The rows of the page of one list the visitor asked for, and its navigation
		//Params:	$strapipath, $arrapiquery: the call that returned $arrrecord, asked with
		//			rows_per_page = T2S_API_LIST_ROWS_PER_PAGE (it then holds page 1 of the list)
		//			$strcollection: the list ("movies", "series", "persons")
		//			$arrrecord: the decoded record
		//			$strparam: page parameter of the list in the URL of the sheet
		//			$strscript, $arrids, $stranchor: see f_apilistpageurl()
		//Returns: array rows, info (f_apilistpageinfo), total (rows of the whole list), nav (HTML)
		$lngrowsperpage=T2S_API_LIST_ROWS_PER_PAGE;
		$lngtotal=f_apicollectiontotal(is_array($arrrecord) ? $arrrecord : array(), $strcollection);
		$arrinfo=f_apilistpageinfo(f_apirequestlong($strparam), $lngrowsperpage, $lngtotal);
		$lngpage=(int)$arrinfo["page"];
		if ($lngpage>1) {
			$arrrows=f_apicollectionpage($strapipath, $arrapiquery, $strcollection, $lngpage, $lngrowsperpage, $lngpagetotal);
		} else {
			$arrrows=(isset($arrrecord[$strcollection]) && is_array($arrrecord[$strcollection])) ? array_slice($arrrecord[$strcollection], 0, $lngrowsperpage) : array();
		}
		return array(
			"rows"=>$arrrows,
			"info"=>$arrinfo,
			"total"=>$lngtotal,
			"nav"=>f_apilistpaginationhtml($strscript, $arrids, $strparam, $arrinfo, $stranchor)
		);
	}
}
?>
