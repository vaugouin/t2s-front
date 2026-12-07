<?php
//Swipe viewer of the pictures of a movie, series or person page: every poster (movies and
//series), every portrait (persons) or every backdrop (movies and series) of the record, one at a
//time, changed by a swipe, the arrows, the arrow keys or a slideshow. It follows the swipe viewer of the record page of the
//voice-agent front (same controls, same 40 px swipe threshold, same 2.6 s slideshow, posters
//waiting for the button, portraits and backdrops starting on their own unless the visitor asked
//for reduced motion), so that both fronts show a record's pictures the same way.
//
//Without JavaScript the viewer is the single linked picture the pages showed before: the
//controls are printed with `hidden` and the script reveals them only when there are at least
//two pictures.
//
//Nothing here opens a connection, runs a query or prints: the functions return strings, so
//test/swipe-viewer-test.php can check them alone.

if (!function_exists('f_swipeviewerpaths')) {
	function f_swipeviewerpaths($strmainpath,$arrimages) {
		//Purpose: The TMDb paths the viewer shows, in order
		//Params:	$strmainpath: POSTER_PATH, PROFILE_PATH or BACKDROP_PATH of the record
		//			$arrimages: the `posters`, `portraits` or `backdrops` list of the API record, rows that
		//			carry IMAGE_PATH, ordered by DISPLAY_ORDER; anything else is ignored
		//Returns: array of distinct non-empty paths. The record's own picture comes first, so
		//			the page opens on the picture it showed before and the one its social preview
		//			announces; the list follows, without that picture a second time.
		$arrpaths=array();
		$arrcandidates=array($strmainpath);
		if (is_array($arrimages)) {
			foreach ($arrimages as $arrimage) {
				if (is_array($arrimage)) {
					$arrcandidates[]=$arrimage['IMAGE_PATH'] ?? '';
				}
			}
		}
		foreach ($arrcandidates as $varpath) {
			$strpath=trim((string)$varpath);
			if ($strpath!="" && !in_array($strpath,$arrpaths,true)) {
				$arrpaths[]=$strpath;
			}
		}
		return $arrpaths;
	}
}

if (!function_exists('f_swipeviewerhtml')) {
	function f_swipeviewerhtml($arrpaths,$strimagebaseurl,$stroriginalbaseurl,$stralt,$arroptions=array()) {
		//Purpose: Markup of the viewer
		//Params:	$arrpaths: from f_swipeviewerpaths()
		//			$strimagebaseurl: TMDb rendition shown in the page (w342; w780 for backdrops)
		//			$stroriginalbaseurl: TMDb rendition opened by a click (original)
		//			$stralt: alt and title of the picture, plain text
		//			$arroptions: "kind" ("poster", the default, for posters and portraits, a
		//			2:3 frame; "backdrop", a 16:9 frame), "autostart" (bool, slideshow running
		//			on arrival), "background"
		//			(CSS colour behind a picture with transparency, "" for none), "labels"
		//			(array previous, next, start, stop: accessible names of the buttons)
		//Returns: HTML, "" when there is no picture
		if (!is_array($arrpaths) || count($arrpaths)==0) {
			return "";
		}
		$arrpaths=array_values($arrpaths);
		$lngcount=count($arrpaths);
		$arrlabels=array_merge(array("previous"=>"Previous image","next"=>"Next image","start"=>"Start slideshow","stop"=>"Stop slideshow"),(array)($arroptions["labels"] ?? array()));
		$strbackground=trim((string)($arroptions["background"] ?? ""));
		$arrdata=array(
			"paths"=>$arrpaths,
			"base"=>(string)$strimagebaseurl,
			"original"=>(string)$stroriginalbaseurl,
			"auto"=>!empty($arroptions["autostart"]),
			"start"=>(string)$arrlabels["start"],
			"stop"=>(string)$arrlabels["stop"]
		);
		$strdata=json_encode($arrdata,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
		$strhtml="";
		$strkindclass=(($arroptions["kind"] ?? "")==="backdrop" ? " t2sSwipeBackdrop" : "");
		$strhtml.="<div class=\"t2sSwipeViewer".$strkindclass."\" data-t2sswipe=\"".htmlspecialchars((string)$strdata,ENT_QUOTES)."\">";
		$strhtml.="<a href=\"".htmlspecialchars($stroriginalbaseurl.$arrpaths[0],ENT_QUOTES)."\" target=\"_blank\" rel=\"noreferrer\">";
		$strhtml.="<img src=\"".htmlspecialchars($strimagebaseurl.$arrpaths[0],ENT_QUOTES)."\" alt=\"".htmlspecialchars((string)$stralt,ENT_QUOTES)."\" title=\"".htmlspecialchars((string)$stralt,ENT_QUOTES)."\" draggable=\"false\"".($strbackground!="" ? " style=\"background-color: ".htmlspecialchars($strbackground,ENT_QUOTES).";\"" : "")." />";
		$strhtml.="</a>";
		if ($lngcount>1) {
			$strhtml.="<button type=\"button\" class=\"t2sSwipeNav t2sSwipePrev\" aria-label=\"".htmlspecialchars((string)$arrlabels["previous"],ENT_QUOTES)."\" hidden>&lsaquo;</button>";
			$strhtml.="<button type=\"button\" class=\"t2sSwipeNav t2sSwipeNext\" aria-label=\"".htmlspecialchars((string)$arrlabels["next"],ENT_QUOTES)."\" hidden>&rsaquo;</button>";
			$strhtml.="<button type=\"button\" class=\"t2sSwipePlay\" aria-label=\"".htmlspecialchars((string)$arrlabels["start"],ENT_QUOTES)."\" aria-pressed=\"false\" hidden>&#9654;</button>";
			$strhtml.="<span class=\"t2sSwipeCounter\" hidden>1 / ".$lngcount."</span>";
		}
		$strhtml.="</div>";
		return $strhtml;
	}
}

if (!function_exists('f_swipeviewerjs')) {
	function f_swipeviewerjs() {
		//Purpose: Script of the viewers printed before it
		//Returns: a <script> block. A page may print it after each viewer: a viewer already set
		//			up by an earlier copy is left alone. It is a literal: everything that varies per page travels in
		//			the data-t2sswipe attribute, so no PHP value is ever interpolated here.
		return <<<'JS'
<script>
(function () {
	var SLIDESHOW_MS = 2600;
	var SWIPE_PX = 40;
	function reducedMotion() {
		return window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
	}
	function init(viewer) {
		if (viewer.getAttribute("data-t2sswipeinit")) {
			return;
		}
		viewer.setAttribute("data-t2sswipeinit", "1");
		var data;
		try {
			data = JSON.parse(viewer.getAttribute("data-t2sswipe") || "{}");
		} catch (error) {
			return;
		}
		var paths = Array.isArray(data.paths) ? data.paths : [];
		var link = viewer.querySelector("a");
		var img = viewer.querySelector("img");
		var previous = viewer.querySelector(".t2sSwipePrev");
		var next = viewer.querySelector(".t2sSwipeNext");
		var play = viewer.querySelector(".t2sSwipePlay");
		var counter = viewer.querySelector(".t2sSwipeCounter");
		if (paths.length < 2 || !link || !img || !previous || !next || !play || !counter) {
			return;
		}
		var index = 0;
		var timer = null;
		var startX = null;
		var startY = 0;
		var swiped = false;
		var update = function () {
			img.src = data.base + paths[index];
			link.href = data.original + paths[index];
			counter.textContent = (index + 1) + " / " + paths.length;
			// The next picture is fetched ahead, so a swipe never waits on the network.
			(new Image()).src = data.base + paths[(index + 1) % paths.length];
		};
		var show = function (direction) {
			index = (index + direction + paths.length) % paths.length;
			update();
		};
		var setRunning = function (running) {
			if (timer) {
				window.clearInterval(timer);
				timer = null;
			}
			if (running) {
				timer = window.setInterval(function () {
					if (!viewer.isConnected) {
						setRunning(false);
						return;
					}
					show(1);
				}, SLIDESHOW_MS);
			}
			play.textContent = timer ? "■" : "▶";
			play.setAttribute("aria-label", timer ? data.stop : data.start);
			play.setAttribute("aria-pressed", timer ? "true" : "false");
		};
		// A move made by hand wins over the slideshow: it stops it instead of being overwritten
		// by the next automatic step.
		var showByHand = function (direction) {
			setRunning(false);
			show(direction);
		};
		previous.addEventListener("click", function (event) {
			event.preventDefault();
			showByHand(-1);
		});
		next.addEventListener("click", function (event) {
			event.preventDefault();
			showByHand(1);
		});
		play.addEventListener("click", function (event) {
			event.preventDefault();
			setRunning(!timer);
		});
		viewer.addEventListener("pointerdown", function (event) {
			if (event.target.closest("button")) {
				startX = null;
				return;
			}
			startX = event.clientX;
			startY = event.clientY;
			swiped = false;
		});
		viewer.addEventListener("pointerup", function (event) {
			if (startX === null) {
				return;
			}
			var deltaX = event.clientX - startX;
			var deltaY = event.clientY - startY;
			startX = null;
			if (Math.abs(deltaX) >= SWIPE_PX && Math.abs(deltaX) > Math.abs(deltaY)) {
				swiped = true;
				showByHand(deltaX < 0 ? 1 : -1);
			}
		});
		viewer.addEventListener("pointercancel", function () {
			startX = null;
		});
		// A drag that changed the picture is not a click on the link it ended over.
		link.addEventListener("click", function (event) {
			if (swiped) {
				event.preventDefault();
				swiped = false;
			}
		});
		img.addEventListener("dragstart", function (event) {
			event.preventDefault();
		});
		viewer.addEventListener("keydown", function (event) {
			if (event.key === "ArrowLeft") {
				event.preventDefault();
				showByHand(-1);
			} else if (event.key === "ArrowRight") {
				event.preventDefault();
				showByHand(1);
			}
		});
		previous.hidden = false;
		next.hidden = false;
		play.hidden = false;
		counter.hidden = false;
		viewer.classList.add("t2sSwipeReady");
		update();
		setRunning(Boolean(data.auto) && !reducedMotion());
	}
	var viewers = document.querySelectorAll(".t2sSwipeViewer");
	for (var i = 0; i < viewers.length; i++) {
		init(viewers[i]);
	}
})();
</script>
JS;
	}
}
