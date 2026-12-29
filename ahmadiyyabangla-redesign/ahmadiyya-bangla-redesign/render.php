<?php
/**
 * Turns a finished page of the current theme into the new design.
 *
 * Pure string in, string out: no WordPress calls, so every live page can be tested offline.
 * If a page does not look like the theme we know, the original HTML is returned untouched.
 */

const ABR_WELCOME = 'আহ্‌মদীয়া মুসলিম জামা’তের বাংলা ওয়েবসাইটের ভুবনে স্বাগতম';
const ABR_HOSTS = '(?:https?:)?//(?:www\.)?ahmadiyyabangla\.org';

/** @param array $o lang, path (without /en), home (no trailing slash), assets (URL), ver, analytics */
function abr_render($html, array $o) {
	try {
		$out = abr_build($html, $o);
	} catch (\Throwable $e) {
		error_log('ahmadiyya-bangla-redesign: ' . $e->getMessage());
		$out = null;
	}
	return $out ? $out : $html;
}

function abr_build($html, array $o) {
	$start = strpos($html, '<div class="main-content">');
	$end   = strpos($html, '</div><!-- /.main-content -->');
	if ($start === false || $end === false) return null;
	if (!preg_match('~<head[^>]*>(.*?)</head>~s', $html, $head)) return null;
	if (!preg_match('~<ul id="menu-main-menu"[^>]*>(.*?)</ul>\s*<form~s', $html, $menu)) return null;
	if (!preg_match('~<div class="top-footer">(.*?)</footer>~s', $html, $foot)) return null;
	preg_match('~<body class="([^"]*)"~', $html, $body);
	$start += strlen('<div class="main-content">');
	$main = substr($html, $start, $end - $start);
	$tail = preg_match('~</div><!-- /.container -->(.*?)</body>~s', $html, $m) ? $m[1] : '';

	$en   = $o['lang'] === 'en';
	$body = isset($body[1]) ? $body[1] : '';
	$home = strpos(" $body ", ' home ') !== false;
	$app  = strpos($main, '<div id="root">') !== false;

	$main = preg_replace('~<!--(?!\[if).*?-->~s', '', $main);
	// The share card and back-to-top link are rebuilt in the new shell.
	$main = preg_replace('~<div class="card">\s*<div class="card-body">\s*<div class="sharethis-inline-share-buttons"></div>\s*</div>\s*</div>~', '', $main);
	$main = preg_replace('~<a href="#" class="scrollToTop[^>]*>.*?</a>~s', '', $main);
	$main = abr_links($main, $o);

	$crumb = '';
	if (preg_match('~<ul class="breadcrumb">(.*?)</ul>~s', $main, $m)) {
		$crumb = $m[1];
		$main  = str_replace($m[0], '', $main);
	}
	$title = '';
	if (!$home && !$app) list($title, $main) = abr_title($main, $crumb);

	$ogImage = abr_image($main, $o);
	if (!$home && !$app) list($o['line'], $main) = abr_strips($main);
	if ($home) {
		$fresh = empty($o['newest']) ? [] : $o['newest'];
		foreach ($fresh as &$f) foreach ($f as &$i) $i['href'] = substr(abr_links('<a href="' . abr_e($i['href']) . '">', $o), 9, -2);
		unset($f, $i);
		$new  = abr_home($main, $fresh);
		$main = $new ? $new : '<div class="wrap">' . $main . '</div>';
	}
	if (!$app) $main = abr_media($main);
	if (!$home && !$app) $main = abr_page($title, $crumb, abr_repair($main, $title), $body, $o);

	$menu = abr_links($menu[1], $o);
	$foot = abr_links($foot[1], $o);
	$page = abr_shell(compact('main', 'menu', 'foot', 'home', 'app', 'title', 'crumb', 'body'), $o);
	$page = abr_icons($page);

	$left = 0;
	if ($en) {
		$page = abr_translate($page, $o['path']);
		$left = abr_bangla_left($page);
	}
	if ($left > 350) $page = str_replace('<div class="body', '<div lang="bn" class="body', $page); // screen readers and browser translation need to know
	$page = abr_ref($page);
	$page = str_replace('<!--abr:notice-->', $left > 350 ? abr_notice($o) : '', $page);
	if (!$app && strpos($page, 'btn-main') === false) $page = preg_replace('~<a class="btn(?=[^>]*href="[^"]*(?:/download/\?file=[^"]|alislam\.cloud))~', '$0 btn-main', $page, 1); // one main action on a page

	// The first video still is usually the largest thing on screen: fetch it first, the rest when they come near.
	$n = 0;
	$page = preg_replace_callback('~<img src="https://img\.youtube\.com/vi/([\w-]+)/hqdefault\.jpg"(?=[^>]*height="360")~', function ($m) use (&$n) {
		if ($n++) return str_replace('<img', '<img loading="lazy"', $m[0]);
		return str_replace('<img', '<img fetchpriority="high"', abr_sharp($m[0]));
	}, $page);

	$h   = abr_head($head[1], $page, $title, $ogImage, $app, $o + ['front' => $home, 'post' => strpos($body, 'single') !== false, 'tail' => $tail]);
	$bs  = $app || strpos($page, 'data-bs-toggle') !== false || strpos($page, 'data-bs-ride') !== false;
	$tail = preg_replace('~<script id="customjs-js"[^>]*></script>~', '', $tail);
	$gtm = !empty($o['analytics']) && preg_match('~<noscript><iframe src="https://www\.googletagmanager.*?</noscript>~s', $html, $m) ? $m[0] : '';

	return '<!DOCTYPE html><html lang="' . ($en ? 'en' : 'bn') . '"><head>' . $h . '</head>'
		. '<body class="' . $body . ' abr' . ($en ? ' en' : '') . '">' . $gtm . $page
		. ($bs ? '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0/dist/js/bootstrap.bundle.min.js" defer></script>' : '')
		. '<script src="' . $o['assets'] . '/app.js?v=' . $o['ver'] . '" defer></script>' . $tail . '</body></html>';
}

/* ---------- small helpers ---------- */

function abr_e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8', false); }
function abr_text($html) { return abr_norm(preg_replace('~<(script|style|noscript)\b.*?</\1>|<[^>]+>~s', ' ', $html)); }
function abr_norm($s) {
	$s = str_replace("\u{a0}", ' ', html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
	return trim(preg_replace('~\s+~u', ' ', $s));
}
function abr_icon($name, $class = '') { return '<i class="ic-' . $name . ($class ? ' ' . $class : '') . '"></i>'; }

/** Interface words that did not exist on the old site. */
function abr_t($k) {
	static $t = [
		'menu' => 'মেন্যু', 'search' => 'অনুসন্ধান করুন', 'close' => 'বন্ধ করুন', 'theme' => 'ডার্ক মোড',
		'lang' => 'ভাষা', 'saved' => 'সংরক্ষিত', 'save' => 'সংরক্ষণ করুন', 'share' => 'শেয়ার করুন',
		'copy' => 'লিংক কপি করুন', 'copied' => 'কপি হয়েছে', 'top' => 'উপরে যান', 'all' => 'সব দেখুন',
		'prev' => 'আগের', 'next' => 'পরের', 'play' => 'ভিডিও চালান', 'skip' => 'মূল অংশে যান',
		'empty' => 'এখনও কিছু সংরক্ষণ করা হয়নি। যেকোনো পাতায় “সংরক্ষণ করুন” চাপলে তা এখানে থাকবে।',
		'none' => 'এখনও পাওয়া যায়নি', 'link' => 'এই পাতার লিংক', 'map' => 'মানচিত্র', 'form' => 'যোগাযোগ ফর্ম', 'read' => 'পড়তে লাগবে', 'min' => 'মিনিট', 'mainnav' => 'প্রধান মেন্যু', 'bookmarks' => 'সংরক্ষিত পাতা', 'connect' => 'সামাজিক যোগাযোগ মাধ্যমে যুক্ত হোন',
	];
	return $t[$k];
}

/** Absolute, single-host links; English pages stay inside /en/. */
function abr_links($s, array $o) {
	$home = $o['home'];
	$s = preg_replace('~(href|src|action)=(["\'])' . ABR_HOSTS . '(?=[/"\'?#])~', '$1=$2' . $home, $s);
	return preg_replace_callback('~(<a\b[^>]*?\bhref=)(["\'])([^"\']*)\2~s', function ($m) use ($o, $home) {
		$u = trim($m[3]);
		if ($u === '') $u = $home . '/';
		if ($u[0] === '#' || preg_match('~^(?!https?:)[a-z]+:~i', $u)) return $m[0];
		if (preg_match('~^(\.{1,2}/)+~', $u)) $u = $home . '/' . preg_replace('~^(\.{1,2}/)+~', '', $u);
		elseif ($u[0] === '/' && substr($u, 0, 2) !== '//') $u = $home . $u;
		elseif (!preg_match('~^(https?:)?//~', $u)) $u = $home . '/' . $u;
		if (strpos($u, $home . '/') !== 0 && $u !== $home) return $m[1] . $m[2] . $u . $m[2];
		$p = substr($u, strlen($home));
		if ($p === '') $p = '/';
		// These two only ever worked through WordPress guessing a redirect; one guessed wrong.
		if (rtrim($p, '/') === '/press-release') $p = '/press/';
		if (rtrim($p, '/') === '/jalsa-salana-qadian-india-2026') $p = '/jalsa/jalsa-salana-qadian-india-2026/';
		$p = str_replace('//search', '/search', $p);
		if ($o['lang'] === 'en' && !preg_match('~^/(en/|wp-|graphql)~', $p)) $p = '/en' . $p;
		return $m[1] . $m[2] . $home . $p . $m[2];
	}, $s);
}

/** Pull the page title out of the content so every page gets one real h1. */
function abr_title($main, $crumb) {
	if (preg_match('~<h1(?![^>]*\bid=)[^>]*>(.*?)</h1>~s', $main, $m)
		|| preg_match('~<h2\b[^>]*>(.*?)</h2>~s', $main, $m) && preg_match('~card-header[^>]*>\s*(?:<div class="clearfix mb-2">.*?</div>\s*)?' . preg_quote($m[0], '~') . '|<div class="(?:card-body bg-dark[^"]*|clearfix)">\s*' . preg_quote($m[0], '~') . '~s', $main)) {
		$pos  = strpos($main, $m[0]);
		// A heading further down belongs to its own section, not to the page.
		if (strpos($m[0], '<h2') === 0 && abr_crumb($crumb) && abr_text(preg_replace('~<div class="clearfix.*?</div>~s', '', substr($main, 0, $pos))) !== '') return [abr_crumb($crumb), $main];
		$main = substr($main, 0, $pos) . substr($main, $pos + strlen($m[0]));
		$main = preg_replace('~<div class="card-header[^"]*">\s*</div>~', '', $main);
		$main = preg_replace('~<div class="card">\s*<div class="card-body[^"]*">\s*</div>\s*</div>~', '', $main);
		return [trim($m[1]), $main];
	}
	return [abr_crumb($crumb), $main];
}
function abr_crumb($crumb) { return preg_match('~breadcrumb-item active">(.*?)</li>~s', $crumb, $m) ? strip_tags($m[1]) : ''; }

/**
 * Words that were painted into banner pictures, by file name, so they can be real text.
 * Home slider: line above, title, line below, picture, focus (how far across to look, and how much of the painted frame to trim).
 * A new slider banner needs a line here; until then its whole picture is shown beside its description.
 */
function abr_banners() {
	$up = 'https://www.ahmadiyyabangla.org/wp-content/uploads/'; $th = 'https://www.ahmadiyyabangla.org/wp-content/themes/ahmadiyyabangla/images/';
	return [
		'Qadian-Jalsa-Banner-background-2026.png' => ['', 'কাদিয়ান সালানা জলসা ২০২৬', '২৫, ২৬, ২৭শে ডিসেম্বর', '', '97%;--z:1.14'],
		'Friday-Sermon-Slider-Temp.png' => ['', '', '', '', '16%;--z:1.13'],
		'quran-app.png' => ['কুরআন মজীদ (বাংলা অনুবাদ ও সংক্ষিপ্ত ব্যাখ্যা)', 'নতুন সংযোজিত ফিচার', 'ভূমিকা | সূরা | পারা | বিষয় নির্দেশিকা', $th . 'alquran2.jpg'],
		'Web_Slider_Masih_730X240.jpeg' => ['হযরত মির্যা গোলাম আহমদ (আ.)', 'প্রতিশ্রুত মসীহ্ ও ইমাম মাহদী', "আহমদীয়া মুসলিম জামা’তের পবিত্র প্রতিষ্ঠাতা\nশেষ যুগের প্রতিশ্রুত মহাপুরুষ যিনি মানবজাতিকে ঐক্যবদ্ধ করবেন", $th . 'messiah.jpg'],
		'slider-barahine-ahmadiyya-v3.png' => ['হযরত মসীহ্ মওউদ (আ:) রচিত ঐতিহাসিক পুস্তক', 'বারাহীনে আহমদীয়া', '১ম, ২য় ও ৩য় এবং ৪র্থ খণ্ড বাংলায় অনূদিত হয়েছে', $up . 'Barahin_e_Ahmadiyya_Part_1_2.jpg'],
	];
}

/** The old strips repeat the page title as a picture. They go; whatever else they said stays as text. Returns the line for under the title, and the page. */
function abr_strips($main) {
	static $t = [
		'banner-alquran.jpg' => ['আল্ কুরআন', 'মহান আল্লাহ্‌র পবিত্র বাণী'], 'banner-friday-sermons.jpg' => ['', 'নতুন এবং পুরাতন'], 'banner-khilafat.jpg' => ['', 'নবুয়তের প্রতিনিধি'],
		'banner-masih.jpg' => ['', 'হযরত মির্যা গোলাম আহমদ কাদিয়ানী (আঃ) (১৮৩৫–১৯০৮)'], 'banner-ramadan.gif' => ['', 'বরকত ও কল্যানমন্ডিত মাস'], 'banner-jesus.png' => ['', ''], 'banner-eid.png' => ['ঈদের খুতবা', ''],
		// this strip held a verse, set here letter for letter as it was drawn
		'banner-holyprophet.jpg' => ['', '', '<div class="card"><div class="card-body bg-dark text-white text-start"><p class="arabic" lang="ar">وَمَآ اَرْسَلْنٰكَ اِلَّا رَحْمَةً لِّلْعٰلَمِيْنَ</p><p>আর আমরা তোমাকে গোটা বিশ্বের জন্য কেবল রহমতস্বরূপই প্রেরণ করেছি</p><p class="text-end">(সূরা আম্বিয়া: ১০৮)</p></div></div>'],
	];
	$line = '';
	$main = preg_replace_callback('~(?:<p[^>]*>\s*)?<img[^>]*src="[^"]*/(banner-[a-z-]+\.(?:jpg|png|gif))"[^>]*>(?:\s*</p>)?~', function ($m) use ($t, &$line, $main) {
		if (!isset($t[$m[1]])) return $m[0];
		$b = $t[$m[1]];
		if (abr_text(substr($main, 0, strpos($main, $m[0]))) === '') { $line = $b[1]; return isset($b[2]) ? $b[2] : ''; }
		return ($b[0] ? '<h2 class="part">' . $b[0] . '</h2>' : '') . ($b[1] ? '<p>' . $b[1] . '</p>' : ''); // further down it opens a new part of the page
	}, $main);
	return [$line, $main];
}

/** A large video still needs the sharp picture; phones get the middle size. Where YouTube has none it answers with one 120 pixels wide, and the ordinary one is taken instead. */
function abr_sharp($img) {
	return preg_replace('~"(https://img\.youtube\.com/vi/[\w-]+/)(?:hqdefault|0)\.jpg"~', '"$1maxresdefault.jpg" srcset="$1sddefault.jpg 640w, $1maxresdefault.jpg 1280w" sizes="(max-width: 900px) 213px, 780px" onload="this.naturalWidth<200&&(this.srcset=\'\',this.src=this.src.replace(\'maxres\',\'hq\'))"', $img, 1);
}

/** A reference that runs on at the end of a translation gets a line of its own. */
function abr_ref($s) {
	return preg_replace('~(<p class="arabic[^>]*>[^<]*</p>\s*<p[^>]*>[^<]{20,}?)\s*(?:<i>\s*)?(\([^()<]{2,60}[:ঃ]\s*[০-৯0-9][০-৯0-9\s,–-]*\))(?:\s*</i>)?\s*</p>~u', '$1<span class="ref">$2</span></p>', $s);
}

/** Repairs in the old markup that only show up with a keyboard or a screen reader. The words stay as they are. */
function abr_repair($s, $title) {
	$name = abr_e(abr_text($title));
	$s = preg_replace('~(<a\b[^>]*>)\s*\1~', '$1', $s); // a link opened twice leaves an empty one behind
	$s = preg_replace('~<li( id="custom_html-\d+" class="[^"]*")>((?:(?!</?li\b).)*)</li>~s', '<div$1>$2</div>', $s);
	$s = preg_replace('~<th([^>]*)>\s*</th>~', '<td$1></td>', $s);
	$s = preg_replace_callback('~<button type="button" data-bs-target="[^"]*" data-bs-slide-to="(\d+)"(?![^>]*aria-label)~', function ($m) { return $m[0] . ' aria-label="' . ($m[1] + 1) . '"'; }, $s);
	$s = preg_replace('~<input(?=[^>]*id="myCurrentUrl")(?![^>]*aria-label)~', '<input aria-label="' . abr_t('link') . '"', $s);
	$s = preg_replace_callback('~<iframe\b(?![^>]*\btitle=)[^>]*~', function ($m) use ($name) {
		return $m[0] . ' title="' . (strpos($m[0], '/maps/') ? abr_t('map') : (strpos($m[0], '/forms/') ? abr_t('form') : $name)) . '"';
	}, $s);
	// Banner art spells out the page title. Pictures without any description elsewhere are decoration beside their caption.
	$n = 0;
	$s = preg_replace_callback('~<img\b[^>]*>~', function ($m) use ($name, &$n) {
		$i = $m[0]; $n++;
		if (!preg_match('~\balt=~', $i)) $i = str_replace('<img', '<img alt="' . (strpos($i, 'banner') ? $name : '') . '"', $i);
		if ($n > 3 && strpos($i, 'loading=') === false) $i = str_replace('<img', '<img loading="lazy"', $i);
		return $i;
	}, $s);
	// A thumbnail that repeats the words next to it would be read out twice.
	$s = preg_replace_callback('~(<img\b[^>]*\balt=")([^"]{8,})("[^>]*>)(?=(.{0,900}))~s', function ($m) {
		$near = preg_replace('~[\xC0-\xFF]?[\x80-\xBF]*$~', '', $m[4]); // the window counts bytes, so drop a letter cut in half
		return strpos(abr_text($near), abr_norm($m[2])) !== false ? $m[1] . $m[3] : $m[0];
	}, $s);
	// A paragraph inside a link inside a paragraph makes browsers split the link in two.
	$s = preg_replace('~(<a\b[^>]*>\s*)<p>(\s*<img\b[^>]*>\s*)</p>~', '$1$2', $s);
	// A picture that links to the same place as the title beside it is one stop, not two.
	$s = preg_replace_callback('~<a\b([^>]*\bhref="([^"]+)"[^>]*)>(\s*<img\b[^>]*>\s*)</a>(?=(.{0,1800}))~s', function ($m) {
		return strpos($m[4], 'href="' . $m[2] . '"') === false ? $m[0] : '<a' . $m[1] . ' tabindex="-1" aria-hidden="true">' . $m[3] . '</a>';
	}, $s);
	// Headings step down one level at a time; the class keeps the size they had.
	$prev = 1; $stack = [];
	return preg_replace_callback('~<(/?)h([2-6])\b([^>]*)>~', function ($m) use (&$prev, &$stack) {
		if ($m[1]) { $l = array_pop($stack); return '</h' . ($l ?: $m[2]) . '>'; }
		$l = min((int) $m[2], $prev + 1); $prev = $l; $stack[] = $l;
		if ($l === (int) $m[2]) return $m[0];
		$c = strpos($m[3], 'class="') !== false ? str_replace('class="', 'class="h' . $m[2] . ' ', $m[3]) : ' class="h' . $m[2] . '"' . $m[3];
		return "<h$l$c>";
	}, $s);
}

/* ---------- media ---------- */

function abr_media($s) {
	// YouTube loads only when asked for: the still image keeps the exact size of the player.
	$s = preg_replace_callback('~<iframe\b([^>]*)\bsrc="https://www\.youtube(?:-nocookie)?\.com/embed/([\w-]{11})([^"]*)"([^>]*)>\s*</iframe>~', function ($m) {
		if (strpos($m[1] . $m[4], 'id="sslive"') !== false) return $m[0];
		$t = preg_match('~title="([^"]*)"~', $m[1] . $m[4], $x) ? $x[1] : '';
		return '<button type="button" class="yt" data-yt="' . $m[2] . '" data-q="' . abr_e($m[3]) . '" data-title="' . $t . '" aria-label="' . abr_t('play') . '">'
			. '<img src="https://img.youtube.com/vi/' . $m[2] . '/hqdefault.jpg" alt="" width="480" height="360">'
			. '<span class="yt-go">' . abr_icon('play') . '</span></button>';
	}, $s);
	// Documents and forms: a skeleton stands in until the frame has really loaded.
	$s = preg_replace_callback('~<iframe\b([^>]*)>(.*?)</iframe>~s', function ($m) {
		if (strpos($m[1], 'loading=') === false) $m[1] .= ' loading="lazy"';
		$pdf = strpos($m[1], 'viewerCanvas') !== false;
		$h   = !$pdf && preg_match('~height="(\d+)"~', $m[1], $x) ? ' style="--h:' . $x[1] . 'px"' : '';
		return '<div class="frame' . ($pdf ? ' frame-doc' : '') . '"' . $h . '><span class="sk" aria-hidden="true"><b></b><b></b><b></b><b></b><b></b></span><iframe' . $m[1] . '>' . $m[2] . '</iframe></div>';
	}, $s);
	$s = preg_replace('~<div class="modal fade"(?![^>]*tabindex)~', '$0 tabindex="-1"', $s); // without this Escape does not close it
	$s = str_replace('class="ratio ratio-16x9 w-100"', 'class="ratio ratio-16x9"', $s);
	// Buttons that point at no file become one small line of words.
	$s = preg_replace_callback('~(?:<a class="btn[^"]*disabled"[^>]*>(?:(?!</a>).)*</a>\s*)+~s', function ($m) {
		preg_match_all('~<a[^>]*>(.*?)</a>~s', $m[0], $a);
		return '<p class="none-yet"><span>' . implode('</span>, <span>', array_map('abr_text', $a[1])) . '</span>: <span>' . abr_t('none') . '</span></p>';
	}, $s);
	return preg_replace('~<table\b.*?</table>~s', '<div class="table-wrap">$0</div>', $s);
}

function abr_image($main, array $o) {
	if (preg_match('~youtube(?:-nocookie)?\.com/(?:embed|vi)/([\w-]{11})~', $main, $m)) return 'https://img.youtube.com/vi/' . $m[1] . '/hqdefault.jpg';
	if (strpos($o['path'], '/books/') === 0 && preg_match('~srcset="[^"]*?(\S+) 450w~', $main, $m)) return $m[1];
	if (preg_match('~<img[^>]+src="(https?://[^"]+\.jpe?g)"~', $main, $m)) return $m[1];
	return $o['assets'] . '/share.jpg';
}

function abr_icons($s) {
	static $set = null;
	if ($set === null) $set = json_decode(file_get_contents(__DIR__ . '/assets/icons.json'), true);
	$s = preg_replace('~<i class="(?:fa[bsr]? fa-angle-double-right|far fa-edit)"></i>\s*~', '', $s);
	return preg_replace_callback('~<i class="(?:fa[bsr]? fa-|ic-)([a-z-]+)([^"]*)"(?: aria-hidden="true")?></i>~', function ($m) use ($set) {
		if (!isset($set[$m[1]])) return '';
		list($kind, $d) = $set[$m[1]];
		return '<svg class="ic ' . $kind . $m[2] . '" viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>';
	}, $s);
}

/* ---------- inner pages ---------- */

function abr_page($title, $crumb, $main, $body, array $o) {
	$single = strpos($body, 'single') !== false;
	if ($title) $main = preg_replace('~<(/?)h1\b~', '<$1h2', $main); // one h1 per page
	$crumb  = $crumb ? '<nav class="crumb" aria-label="breadcrumb"><ol>' . $crumb . '</ol></nav>' : '';
	$h1     = $title ? '<h1>' . $title . '</h1>' : '';
	$date   = '';
	// Press releases print their date beside the letterhead; it belongs under the title.
	if (preg_match('~<div class="clearfix mb-2">.*?<span class="float-end mt-3">(.*?)<br\s*/?>(.*?)</span>\s*</div>~s', $main, $m)) {
		$logo = preg_match('~<img\b[^>]*\bsrc="([^"]+)"~', $m[0], $x) ? '<img class="press-logo" src="' . $x[1] . '" alt="Ahmadiyya Muslim Community, Press &amp; Media Office" width="150" height="151">' : '';
		$date = $logo . '<p class="when">' . trim($m[1]) . ', ' . trim($m[2]) . '</p>';
		$main = str_replace($m[0], '', $main);
		$main = preg_replace('~<div class="card-header[^"]*">\s*</div>~', '', $main);
	}
	$type = preg_match('~(?:single-|page-template-template_|tax-|post-type-archive-)([a-z_]+)~', $body, $m) ? $m[1] : 'plain';
	$row  = ['writers' => 'covers', 'allbooks' => 'covers', 'programs' => 'tiles', 'allprograms' => 'tiles', 'allwriters' => 'tiles', 'jalsa_archives' => 'tiles'];
	if (isset($row[$type])) $main = preg_replace('~<div class="row">~', '<div class="row ' . $row[$type] . '">', $main, 1);
	$main = str_replace("<div class='row'>", '<div class="row tiles">', $main);
	$main = preg_replace('~<div class="row">(?=\s*<div class="col-6 col-sm-6 col-md-3 col-lg-2">)~', '<div class="row years">', $main);
	$main = preg_replace('~sizes="[^"]*96px[^"]*"~', 'sizes="(max-width: 575px) 45vw, 190px"', $main);
	// Sermons and press releases separate paragraphs with a line break; give them room.
	if ($single && in_array($type, ['jumuarkhutba', 'press', 'videos'], true)) $main = preg_replace('~<br\s*/?>\s*\n(?=\s*\S)~', '<br><span class="gap"></span>', $main);
	if (preg_match('~<div class="row (?:covers|tiles)">~', $main) && substr_count($main, 'class="card-body') >= 12) $main = preg_replace('~<div class="row (?:covers|tiles)">~', '<div class="kit"></div>$0', $main, 1);
	// About 180 Bangla words a minute; only worth saying for a real read.
	$words = $single ? count(explode(' ', abr_text($main))) : 0;
	if ($words > 700) $date .= '<p class="when read">' . abr_t('read') . ' ' . strtr((string) max(1, round($words / 180)), ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']) . ' ' . abr_t('min') . '</p>';
	if (strpos($body, 'error404') !== false) $main .= '<p><a class="btn btn-main" href="' . $o['home'] . ($o['lang'] === 'en' ? '/en' : '') . '/">প্রচ্ছদ</a></p>';
	$list = in_array($type, ['jumuarkhutba_archives', 'press_archives'], true) ? ' list' : '';
	return '<div class="wrap sheet t-' . $type . ($single ? ' is-single' : '') . ($words > 700 ? ' is-long' : '') . '">'
		. '<header class="page-head" data-url="' . $o['home'] . ($o['lang'] === 'en' ? '/en' : '') . $o['path'] . '">' . $crumb . $h1 . (empty($o['line']) ? '' : '<p class="sub">' . $o['line'] . '</p>') . $date . ($title && strpos($body, 'error404') === false ? abr_actions($single) : '') . '</header>'
		. '<!--abr:notice--><div class="body' . $list . '">' . $main . '</div></div>';
}

function abr_actions($single) {
	return '<div class="actions">' . ($single ? '<button type="button" class="btn-x" data-save aria-pressed="false"><span class="swap">' . abr_icon('bookmark') . abr_icon('check') . '</span><span class="lb">' . abr_t('save') . '</span></button>' : '')
		. '<button type="button" class="btn-x" data-copy><span class="swap">' . abr_icon('copy') . abr_icon('check') . '</span><span class="lb" data-done="' . abr_t('copied') . '">' . abr_t('copy') . '</span></button>'
		. '<button type="button" class="btn-x" data-menu="share-menu" aria-expanded="false" aria-controls="share-menu">' . abr_icon('share') . '<span class="lb">' . abr_t('share') . '</span></button></div>';
}

/* ---------- home ---------- */

/** Reads the old home page into named parts. Returns null when any part is missing, so nothing can be lost silently. */
/** 2026-10-03 the way the old homepage writes it: ৩-অক্টোবর, ২০২৬ */
function abr_day($d) {
	$m = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];
	list($y, $n, $j) = explode('-', $d);
	return strtr((int) $j . '-' . $m[$n - 1] . ', ' . $y, ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']);
}

function abr_home($main, array $newest = []) {
	$doc = new DOMDocument();
	$was = libxml_use_internal_errors(true);
	$doc->loadHTML('<?xml encoding="utf-8"?><div id="abr">' . $main . '</div>', LIBXML_NOWARNING | LIBXML_NOERROR);
	libxml_clear_errors();
	libxml_use_internal_errors($was);
	$x   = new DOMXPath($doc);
	$has = function ($c) { return "contains(concat(' ',normalize-space(@class),' '),' $c ')"; };
	$q   = function ($p, $n = null) use ($x) { return iterator_to_array($n ? $x->query($p, $n) : $x->query($p)); };
	$one = function ($p, $n = null) use ($q) { $r = $q($p, $n); return $r ? $r[0] : null; };
	$raw = function ($n) use ($doc) { $s = ''; foreach ($n->childNodes as $c) $s .= $doc->saveHTML($c); return $s; };
	$txt = function ($n) { return abr_norm($n->textContent); };

	$slides = $q("//*[@id='ahmadiyyaslider']//*[{$has('carousel-item')}]");
	$feeds  = [];
	foreach ($q("//*[{$has('card')}][*[{$has('card-header')}]/*[{$has('clearfix')}]]") as $card) {
		$more  = $one(".//*[{$has('card-header')}]//a", $card);
		$items = [];
		foreach ($q(".//*[{$has('card-body')}]//a[normalize-space(.)!='']", $card) as $a) {
			$row = $one("ancestor::*[{$has('row')}][1]", $a);
			$img = $row ? $one('.//img', $row) : null;
			$when = $row ? $one(".//*[{$has('badge')}]", $row) : null;
			$items[] = [
				'href' => $a->getAttribute('href'),
				'name' => $a->getAttribute('title') !== '' ? abr_norm($a->getAttribute('title')) : $txt($a),
				'img'  => $img ? $img->getAttribute('src') : '', 'set' => $img ? $img->getAttribute('srcset') : '',
				'date' => $when ? $txt($when) : '',
			];
		}
		if (!$more || !$items) return null;
		$feeds[basename(rtrim($more->getAttribute('href'), '/'))] = ['name' => $txt($one(".//*[{$has('float-start')}]", $card)), 'more' => $more->getAttribute('href'), 'items' => $items];
	}
	foreach (['jumuarkhutba', 'addresses-by-khalifatul-masih', 'press', 'library', 'article', 'this-week-with-huzoor'] as $k) if (empty($feeds[$k])) return null;
	$widgets = $q("//li[{$has('widget')}]");
	$news    = $one("//a[{$has('btn')} and contains(@href,'whats-new')]");
	$essays  = $q("//*[{$has('card')}][*[{$has('card-header')}]/h2]");
	$topics  = $q("//*[{$has('card')} and {$has('h-100')}][*[{$has('card-header')}]/h3]");
	if (!$slides || count($widgets) !== 3 || !$news || count($essays) !== 2 || !$topics) return null;
	if (count($feeds) !== 6) return null;

	$full = function ($i) { return preg_match('~(\S+) 450w~', $i['set'], $m) ? $m[1] : $i['img']; };
	$head = function ($f, $more = '') { return '<div class="sec-head"><h2>' . abr_e($f['name']) . '</h2>' . $more . '<a class="more" href="' . $f['more'] . '">' . abr_t('all') . '</a></div>'; };
	$pic  = function ($i, $c = 'shot') { return '<a class="' . $c . '" href="' . $i['href'] . '" tabindex="-1" aria-hidden="true"><img src="' . abr_e($i['img']) . '" alt="" loading="lazy"></a>'; };
	$when = function ($i) { return $i['date'] ? '<p class="when">' . abr_e($i['date']) . '</p>' : ''; };

	$fresh = function ($k, $n) use ($feeds, $newest) {
		$l = $feeds[$k]['items']; $seen = array_column($l, 'href');
		foreach (isset($newest[$k]) ? $newest[$k] : [] as $i) if (!in_array($i['href'], $seen, true)) $l[] = $i + ['set' => '', 'date' => $i['day'] ? abr_day($i['day']) : ''];
		return array_slice($l, 0, $n);
	};
	$story = function ($i) use ($pic, $when) { return '<article>' . $pic($i) . '<div>' . $when($i) . '<h3><a href="' . $i['href'] . '">' . abr_e($i['name']) . '</a></h3></div></article>'; };

	/* sermon of the week */
	$k = $feeds['jumuarkhutba']; $s = $k['items'][0];
	$yt = preg_match('~/vi/([\w-]{11})/~', $s['img'], $m) ? $m[1] : '';
	$dir = '';
	foreach ($q('.//a', $widgets[1]) as $a) $dir .= '<li><a href="' . $a->getAttribute('href') . '">' . abr_e($txt($a)) . '</a></li>';
	$h = '<section class="hero"><div class="wrap"><h1>' . ABR_WELCOME . '</h1><h2><a href="' . $s['href'] . '">' . abr_e($s['name']) . '</a></h2><div class="hero-v">'
		. ($yt ? '<div class="ratio ratio-16x9"><iframe src="https://www.youtube.com/embed/' . $yt . '" title="' . abr_e($s['name']) . '"></iframe></div>' : $pic($s)) . '</div>'
		. '<div class="hero-m"><p><a href="' . $k['more'] . '">' . abr_e($k['name']) . '</a></p><time>' . abr_e($s['date']) . '</time><a class="btn btn-main" href="' . $s['href'] . '">বিস্তারিত</a></div></div></section>'
		. '<section class="library"><div class="wrap"><h2>' . abr_e($txt($one('.//h3', $widgets[1]))) . '</h2><ul>' . $dir . '</ul></div></section>';

	/* announcements: real words beside a photo */
	$known = abr_banners();
	$h .= '<section class="wrap news"><ul>';
	foreach ($slides as $sl) {
		$img = $one('.//img', $sl); $a = $one('.//a', $sl);
		if (!$img || !$a) return null;
		$src = $img->getAttribute('src'); $b = isset($known[basename($src)]) ? $known[basename($src)] : null;
		$cap = $one(".//*[{$has('jk-slider')}]", $sl);
		if ($cap) { $b[0] = $txt($one('.//p', $cap)); $b[1] = $txt($one('.//h2', $cap)); }
		$alt = $img->getAttribute('alt');
		$h .= '<li' . ($b ? '' : ' class="whole"') . '><a href="' . $a->getAttribute('href') . '"><span class="pic' . (empty($b[4]) ? '' : ' cut" style="--x:' . $b[4]) . '"><img src="' . abr_e(empty($b[3]) ? $src : $b[3]) . '" alt="' . abr_e($alt) . '" loading="lazy"></span><span class="say">'
			. (empty($b[0]) ? '' : '<span>' . abr_e($b[0]) . '</span>') . '<strong>' . abr_e(empty($b[1]) ? $alt : $b[1]) . '</strong>' . (empty($b[2]) ? '' : '<span>' . $b[2] . '</span>') . '<span class="more">' . abr_e($txt($a)) . '</span></span></a></li>';
	}
	$h .= '</ul></section>';

	/* the Khalifa: portrait, this week, addresses */
	$pa = $one('.//img', $widgets[0]); $pl = $one('.//p//a', $widgets[0]);
	$h .= '<section class="wrap duo"><a class="portrait" href="' . $pl->getAttribute('href') . '"><img src="' . abr_e($pa->getAttribute('src')) . '" alt="' . abr_e($pa->getAttribute('alt')) . '" loading="lazy" width="1024" height="524"><span>' . abr_e($txt($pl)) . '</span></a><div class="stack">'
		. $head($feeds['this-week-with-huzoor']) . $story($feeds['this-week-with-huzoor']['items'][0]) . '</div></section>';
	$l = $fresh('addresses-by-khalifatul-masih', 5);
	$h .= '<section class="wrap talks">' . $head($feeds['addresses-by-khalifatul-masih']) . '<div>' . abr_sharp($story(array_shift($l))) . ($l ? '<ul>' : '');
	foreach ($l as $i) $h .= '<li><a href="' . $i['href'] . '">' . ($i['date'] ? '<time>' . abr_e($i['date']) . '</time>' : '') . '<span>' . abr_e($i['name']) . '</span></a></li>';
	$h .= ($l ? '</ul>' : '') . '</div></section>';

	/* press: a dated list */
	$h .= '<section class="wrap press">' . $head($feeds['press']) . '<ul>';
	foreach ($fresh('press', 6) as $i) $h .= '<li><a href="' . $i['href'] . '"><time>' . abr_e($i['date']) . '</time><span>' . abr_e($i['name']) . '</span><img src="' . abr_e($i['img']) . '" alt="" loading="lazy"></a></li>';
	$h .= '</ul></section>';

	/* books on a still shelf, and articles */
	$h .= '<section class="shelf"><div class="wrap">' . $head($feeds['library'], '<div class="go"><button type="button" class="round" data-go="-1" aria-label="' . abr_t('prev') . '">' . abr_icon('chevron-left') . '</button><button type="button" class="round" data-go="1" aria-label="' . abr_t('next') . '">' . abr_icon('chevron-left') . '</button></div>') . '<ul class="books" tabindex="0" aria-label="' . abr_e($feeds['library']['name']) . '">';
	foreach ($fresh('library', 10) as $i) $h .= '<li><a href="' . $i['href'] . '"><img src="' . abr_e($full($i)) . '" alt="" loading="lazy" width="450" height="700"><span>' . abr_e($i['name']) . '</span></a></li>';
	$h .= '</ul>' . $head($feeds['article']) . '<ul class="lines">';
	foreach ($feeds['article']['items'] as $i) $h .= '<li><a href="' . $i['href'] . '">' . abr_e($i['name']) . '</a></li>';
	$h .= '</ul><a class="btn" href="' . $news->getAttribute('href') . '">' . abr_e($txt($news)) . '</a></div></section>';

	/* belief: two photos, then one list. The whole row is the link; the text is cut to two lines on screen only. */
	$pics = ''; $rows = '';
	foreach (array_merge($essays, $topics) as $c) {
		$img = $one('.//p//img|.//img', $c); $a = $one(".//*[{$has('card-footer')}]//a", $c); $t = $one('.//h2|.//h3', $c);
		if ($img) $pics .= '<a href="' . $a->getAttribute('href') . '" tabindex="-1"><img src="' . abr_e($img->getAttribute('src')) . '" alt="' . abr_e($img->getAttribute('alt')) . '" loading="lazy"></a>';
		$rows .= '<li><h2><a href="' . $a->getAttribute('href') . '">' . abr_e($txt($t)) . '</a></h2><div>';
		foreach ($q(".//*[{$has('card-body')}]//p[not(img)]", $c) as $p) $rows .= '<p>' . $raw($p) . ' </p>';
		$rows .= '</div></li>';
	}
	$h .= '<section class="wrap belief"><div class="pics">' . $pics . '</div><ul>' . $rows . '</ul></section>';

	/* other sites */
	$h .= '<section class="wrap sites"><h2>' . abr_e($txt($one('.//h3', $widgets[2]))) . '</h2><div>';
	foreach ($q('.//a', $widgets[2]) as $a) {
		$img = $one('.//img', $a);
		$h .= '<a href="' . $a->getAttribute('href') . '" target="_blank" rel="noopener"><img src="' . abr_e($img->getAttribute('src')) . '" alt="' . abr_e($a->getAttribute('title')) . '" loading="lazy"></a>';
	}
	return $h . '</div></section>';
}

/* ---------- shell ---------- */

function abr_shell(array $p, array $o) {
	$home = $o['home']; $en = $o['lang'] === 'en';
	$root = $home . ($en ? '/en' : '') . '/';
	$url  = function ($l) use ($home, $o) { return $home . ($l === 'en' ? '/en' : '') . $o['path']; };
	$q     = empty($o['query']) ? '' : '?' . abr_e($o['query']);

	$nav = '';
	preg_match_all('~<li\s+id="menu-item-\d+" class="([^"]*)">\s*<a href="([^"]*)"[^>]*>(.*?)</a>(\s*<ul.*?</ul>)?~s', $p['menu'], $m, PREG_SET_ORDER);
	foreach ($m as $i) {
		$cur   = strpos($i[1], 'current') !== false ? ' aria-current="page"' : '';
		$label = strpos($i[3], 'fa-home') !== false ? $i[3] . '<span class="nav-home">প্রচ্ছদ</span>' : $i[3];
		if (!empty($i[4])) {
			preg_match_all('~<a href="([^"]*)"[^>]*>(.*?)</a>~s', $i[4], $s, PREG_SET_ORDER);
			$sub = '';
			foreach ($s as $l) $sub .= '<a href="' . $l[1] . '">' . $l[2] . '</a>';
			$nav .= '<li><button type="button" data-menu="lib-menu" aria-expanded="false" aria-controls="lib-menu">' . $label . abr_icon('chevron-down') . '</button><div class="pop" id="lib-menu">' . $sub . '</div></li>';
		} else $nav .= '<li><a href="' . $i[2] . '"' . $cur . '>' . $label . '</a></li>';
	}

	$foot = preg_replace('~<li id="custom_html-\d+"[^>]*>~', '<div>', $p['foot']);
	$cols = ''; $social = ''; $copy = '';
	if (preg_match_all('~<h2>(.*?)</h2>.*?(<ul>.*?</ul>)~s', $foot, $m, PREG_SET_ORDER)) foreach ($m as $c) $cols .= '<div><h2>' . $c[1] . '</h2>' . $c[2] . '</div>';
	if (preg_match_all('~<a class="btn btn-outline-dark btn-sm" href="([^"]*)"[^>]*>(<i.*?</i>)</a>~s', $foot, $m, PREG_SET_ORDER)) foreach ($m as $a)
	{
		$n = strpos($a[2], 'facebook') ? 'Facebook' : (strpos($a[2], 'twitter') ? 'X' : (strpos($a[2], 'instagram') ? 'Instagram' : 'YouTube'));
		$social .= '<a href="' . $a[1] . '" target="_blank" rel="noopener" aria-label="' . $n . '" title="' . $n . '">' . $a[2] . '</a>';
	}
	if (preg_match('~Copyright.*?(?=</p>)~s', $foot, $m)) $copy = $m[0];

	$here  = rawurlencode($url($o['lang']));
	$t     = rawurlencode(abr_text($p['title']));
	$share = '';
	foreach ([
		['facebook-f', 'Facebook', "https://www.facebook.com/sharer/sharer.php?u=$here"], ['twitter', 'X', "https://twitter.com/intent/tweet?url=$here&amp;text=$t"],
		['messenger', 'Messenger', "fb-messenger://share?link=$here"], ['whatsapp', 'WhatsApp', "https://api.whatsapp.com/send?text=$t%20$here"],
		['telegram', 'Telegram', "https://t.me/share/url?url=$here&amp;text=$t"], ['linkedin', 'LinkedIn', "https://www.linkedin.com/sharing/share-offsite/?url=$here"],
		['gmail', 'Gmail', "https://mail.google.com/mail/?view=cm&amp;su=$t&amp;body=$here"], ['envelope', 'Email', "mailto:?subject=$t&amp;body=$here"],
	] as $s) $share .= '<a href="' . $s[2] . '"' . (strpos($s[2], 'http') === 0 ? ' target="_blank" rel="noopener"' : '') . '>' . abr_icon($s[0]) . $s[1] . '</a>';

	$motto  = '<p class="motto">ভালবাসা সবার তরে, ঘৃণা নয় কারো ‘পরে</p>';
	$switch = '<button type="button" class="switch" role="switch" aria-checked="false" aria-label="' . abr_t('theme') . '"><span class="knob"><span class="swap">' . abr_icon('sun') . abr_icon('moon') . '</span></span></button>';
	return '<a class="skip" href="#main">' . abr_t('skip') . '</a>'
	. '<header class="shell"><div class="bar"><div class="wrap">' . $motto
	. '<p class="arabic bism" lang="ar">بِسۡمِ اللّٰہِ الرَّحۡمٰنِ الرَّحِیۡمِ</p>'
	. '<div class="prefs"><div class="seg" data-pill role="group" aria-label="' . abr_t('lang') . '"><a href="' . $url('bn') . $q . '" lang="bn" hreflang="bn" data-keep' . ($en ? '' : ' aria-current="true"') . '>বাংলা</a><a href="' . $url('en') . $q . '" lang="en" hreflang="en"' . ($en ? ' aria-current="true"' : '') . '>English</a></div>'
	. $switch . '</div></div></div>'
	. '<div class="top"><div class="wrap"><a class="brand" href="' . $root . '"><img src="' . $o['assets'] . '/emblem.svg" alt="" width="48" height="48"><span><strong>আহ্‌মদীয়া বাংলা</strong><small>' . ABR_WELCOME . '</small></span></a>'
	. '<nav id="nav" aria-label="' . abr_t('mainnav') . '"><ul data-pill>' . $nav . '</ul><div class="nav-more">' . $motto . $switch . '</div></nav>'
	. '<div class="tools"><form class="find" action="' . $root . 'search/" method="get" role="search"><input type="search" name="q" placeholder="' . abr_t('search') . '" aria-label="' . abr_t('search') . '" autocomplete="off"><button type="submit" class="round" aria-label="' . abr_t('search') . '">' . abr_icon('search') . '</button><div class="pop hits" aria-live="polite"></div></form>'
	. '<button type="button" class="round" data-menu="saved" aria-expanded="false" aria-controls="saved" aria-label="' . abr_t('bookmarks') . '">' . abr_icon('bookmark') . '<b class="count" hidden></b></button>'
	. '<button type="button" class="round burger" aria-expanded="false" aria-controls="nav" aria-label="' . abr_t('menu') . '"><span></span><span></span><span></span></button></div></div></div></header>'
	. '<div class="pop saved" id="saved" role="region" aria-label="' . abr_t('bookmarks') . '" data-empty="' . abr_t('empty') . '"><h2>' . abr_t('saved') . '</h2><ol></ol></div><div class="pop share" id="share-menu" role="region" aria-label="' . abr_t('share') . '">' . $share . '</div>'
	. '<main id="main" tabindex="-1">' . $p['main']
	. '</main>'
	. '<footer class="foot"><div class="wrap"><div class="foot-cols">' . $cols . '</div><div class="foot-row">'
	. ($p['home'] || $p['title'] && strpos($p['body'], 'error404') === false ? '<div><h2>' . abr_t('share') . '</h2>' . preg_replace('~<a (href="[^"]*"[^>]*)>(<i.*?</i>)(.*?)</a>~', '<a $1 aria-label="$3" title="$3">$2</a>', $share) . '</div>' : '')
	. '<div><h2>' . abr_t('connect') . '</h2>' . $social . '</div></div><div class="foot-end"><p class="copy">' . $copy . '</p><a class="to-top round" href="#" aria-label="' . abr_t('top') . '">' . abr_icon('arrow-up') . '</a></div></div></footer>'
	. '<div class="toast" role="status"></div>';
}

function abr_head($h, $page, $title, $image, $app, array $o) {
	$en = $o['lang'] === 'en';
	if (empty($o['analytics'])) $h = preg_replace('~<!-- Google Tag Manager -->.*?<!-- End Google Tag Manager -->~s', '', $h);
	$h = preg_replace('~<script[^>]*sharethis[^>]*></script>|<script src="[^"]*bootstrap[^"]*"></script>|<link rel="canonical"[^>]*>|<meta charset[^>]*>|<meta name="viewport"[^>]*>~', '', $h);
	// The Quran reader is its own app and was built on top of these; everything else drops them.
	if (!$app) $h = preg_replace('~<link[^>]*(?:bootstrap\.min\.css|font-awesome|id=\'style-css\')[^>]*>~', '', $h);
	else $h = preg_replace('~<link href="([^"]*bootstrap\.min\.css)" rel="stylesheet">~', '<style>@layer first,base;@import url("$1") layer(base);</style>', preg_replace('~<link[^>]*id=\'style-css\'[^>]*>~', '', $h));

	// WordPress adds these to every page; no page here uses emoji pictures, and few use block styles.
	$h = preg_replace('~<style id="wp-(?:emoji|img-auto)[^>]*>.*?</style>|<script[^>]*>(?:(?!</script>).)*wp-emoji(?:(?!</script>).)*</script>~s', '', $h);
	if (!preg_match('~class="[^"]*wp-block-~', $page)) $h = preg_replace('~<style id="wp-block-library[^>]*>.*?</style>~s', '', $h);

	// jQuery and the Quran app's loader hold up the first paint; keep them only where something could be using them.
	$old = '~<script[^>]*id="(?:jquery-core|jquery-migrate|reactpress)-js"[^>]*></script>|<link[^>]*id=\'reactpress-css\'[^>]*>~';
	$all = preg_replace($old, '', $h . $page . $o['tail']);
	if (!$app && !preg_match('~jQuery|\$\(|<script[^>]*src=["\'][^"\']*/wp-(?:content/plugins|includes)/~', $all)) $h = preg_replace($old, '', $h);

	$url  = $o['home'] . ($en ? '/en' : '') . $o['path'];
	$name =$en ? 'Ahmadiyya Bangla' : 'আহ্‌মদীয়া বাংলা';
	$t    = $title ? abr_text(preg_match('~<h1>(.*?)</h1>~s', $page, $m) ? $m[1] : $title) . ' | ' . $name : ($en ? 'Ahmadiyya Bangla | Ahmadiyya Muslim Jama‘at' : '');
	if ($t !== '') $h = preg_replace_callback('~<title>.*?</title>~s', function () use ($t) { return '<title>' . abr_e($t) . '</title>'; }, $h);
	else $t = preg_match('~<title>(.*?)</title>~s', $h, $m) ? abr_norm($m[1]) : $name;
	$desc = '';
	if (preg_match_all('~<p(?=[\s>])(?! class="(?:arabic|when|motto|copy))[^>]*>(.*?)</p>~s', substr($page, strpos($page, '<main')), $m)) foreach ($m[1] as $p) if (mb_strlen($p = abr_text($p)) > 60) { $desc = mb_substr($p, 0, 180); break; }
	if (!empty($o['front'])) $desc = $en ? 'Welcome to the Bangla website of the Ahmadiyya Muslim Jama‘at' : ABR_WELCOME;
	if (!$desc) $desc = $t;
	$h = preg_replace_callback('~<meta name="description"[^>]*>~', function () use ($desc) { return '<meta name="description" content="' . abr_e($desc) . '">'; }, $h);

	$parent = $o['home'] . '/wp-content/themes/ahmadiyyabangla';
	return '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="color-scheme" content="light dark">'
		. '<script>(function(d){var t=null;try{t=localStorage.getItem("abr-theme")}catch(e){}d.dataset.theme=t||(matchMedia("(prefers-color-scheme:dark)").matches?"dark":"light");d.classList.add("js")})(document.documentElement)</script>'
		. $h
		. '<link rel="canonical" href="' . $url . '"><link rel="alternate" hreflang="bn" href="' . $o['home'] . $o['path'] . '"><link rel="alternate" hreflang="en" href="' . $o['home'] . '/en' . $o['path'] . '">'
		. '<meta property="og:type" content="website"><meta property="og:site_name" content="' . $name . '"><meta property="og:title" content="' . abr_e($t) . '"><meta property="og:url" content="' . $url . '"><meta property="og:image" content="' . abr_e($image) . '">'
		. ($desc ? '<meta property="og:description" content="' . abr_e($desc) . '">' : '') . '<meta name="twitter:card" content="summary_large_image">'
		. '<link rel="stylesheet" href="' . $o['assets'] . '/app.css?v=' . $o['ver'] . '">' . (strpos($page, '//img.youtube.com/') ? '<link rel="preconnect" href="https://img.youtube.com">' : '')
		. '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . $o['assets'] . '/fonts/sans-' . ($en ? 'lat' : 'bn') . '.woff2"><link rel="preload" as="font" type="font/woff2" crossorigin href="' . $o['assets'] . '/fonts/serif-' . ($en ? 'lat' : 'bn') . '.woff2">'
		// Both licensed faces are read from the site's own theme folder, never copied into this plugin.
		. '<style>@font-face{font-family:ManzoorNaskh;src:url("' . $parent . '/fonts/ManzoorNaskh_QuranFont.ttf");font-display:swap}@font-face{font-family:JameelNoori;src:url("' . $parent . '/fonts/Jameel_Noori_Nastaleeq_Kasheeda.ttf");font-display:swap}</style>'
		. abr_data($t, $url, $image, $page, $o);
}

/** What the page is, for search engines. Only facts already printed on the page. */
function abr_data($name, $url, $image, $page, array $o) {
	$en  = $o['lang'] === 'en';
	$org = ['@type' => 'Organization', 'name' => 'Ahmadiyya Muslim Community', 'url' => 'https://www.alislam.org/'];
	$h1  = preg_match('~<h1>(.*?)</h1>~s', $page, $m) ? abr_text($m[1]) : $name;
	$g   = [];
	if (!empty($o['front'])) $g[] = ['@type' => 'WebSite', 'name' => $en ? 'Ahmadiyya Bangla' : 'আহ্‌মদীয়া বাংলা', 'url' => $url, 'inLanguage' => $o['lang'], 'publisher' => $org,
		'potentialAction' => ['@type' => 'SearchAction', 'target' => $url . 'search/?q={q}', 'query-input' => 'required name=q']];
	elseif (!empty($o['post'])) $g[] = ['@type' => 'WebPage', 'name' => $h1, 'url' => $url, 'inLanguage' => $o['lang'], 'primaryImageOfPage' => $image, 'publisher' => $org];
	if (preg_match('~<nav class="crumb".*?</nav>~s', $page, $m) && preg_match_all('~<a href="([^"]+)"[^>]*>(.*?)</a>~s', $m[0], $a, PREG_SET_ORDER)) {
		$l = [];
		foreach ($a as $i => $x) $l[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => abr_text($x[2]), 'item' => $x[1]];
		$l[] = ['@type' => 'ListItem', 'position' => count($l) + 1, 'name' => $h1];
		$g[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $l];
	}
	return $g ? '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => $g], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>' : '';
}

/* ---------- English ---------- */

function abr_dict() {
	static $d = null;
	if ($d === null) $d = json_decode(file_get_contents(__DIR__ . '/lang/en.json'), true) ?: [];
	return $d;
}
function abr_sermons() {
	static $d = null;
	if ($d === null) $d = json_decode(file_get_contents(__DIR__ . '/lang/sermons.json'), true) ?: [];
	return $d;
}
function abr_digits($s) { return strtr($s, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']); }

/** One spelling per word: the site mixes joiners and two encodings of the dotted letters. */
function abr_key($s) { return str_replace(["\u{200c}", "\u{200d}", "\u{09df}", "\u{09dc}", "\u{09dd}"], ['', '', "\u{09af}\u{09bc}", "\u{09a1}\u{09bc}", "\u{09a2}\u{09bc}"], $s); }

/** One piece of text to English, or null when there is no translation. */
function abr_word($s) {
	static $months = ['জানুয়ারি' => 'January', 'জানুয়ারী' => 'January', 'ফেব্রুয়ারি' => 'February', 'ফেব্রুয়ারী' => 'February', 'মার্চ' => 'March', 'এপ্রিল' => 'April', 'মে' => 'May', 'জুন' => 'June', 'জুলাই' => 'July', 'আগস্ট' => 'August', 'আগষ্ট' => 'August', 'অগাস্ট' => 'August', 'সেপ্টেম্বর' => 'September', 'অক্টোবর' => 'October', 'নভেম্বর' => 'November', 'ডিসেম্বর' => 'December'];
	$d = abr_dict();
	$s = abr_key($s);
	if (isset($d[$s])) return $d[$s];
	if (!preg_match('~[\x{0980}-\x{09ff}]~u', $s)) return null;
	if (!preg_match('~[^\x{09e6}-\x{09ef}\s\d.,:;/()+-]~u', $s)) return abr_digits($s);
	$month = function ($m) use ($months) {
		$m = rtrim($m, ',');
		foreach ($months as $bn => $en) if (abr_key($bn) === $m) return $en;
		return null;
	};
	// "১৮ই ডিসেম্বর, ২০২৬ইং", "২৬, ২৭ ও ২৮শে জুলাই"
	if (preg_match('~^([০-৯][০-৯,\sও]*?)(?:ই|শে|লা|রা|ঠা)?[\s-]+(\S+?)(?:,?\s+([০-৯]{4})(?:\s*ইং)?)?$~u', $s, $m) && ($en = $month($m[2])))
		return preg_replace('~\b0(?=\d\b)~', '', str_replace('ও', 'and', abr_digits($m[1]))) . " $en" . (isset($m[3]) ? ' ' . abr_digits($m[3]) : '');
	if (preg_match('~^(ভোর|সকাল|দুপুর|বিকাল|বিকেল|সন্ধ্যা|রাত)\s*([০-৯]{1,2})(?:[:.]|টা\s*)([০-৯]{2})(?:মি:?)?$~u', $s, $m)) {
		$h = (int) abr_digits($m[2]);
		$am = in_array($m[1], ['ভোর', 'সকাল']) && $h < 12 || $m[1] === 'দুপুর' && $h === 11 || $m[1] === 'রাত' && ($h === 12 || $h < 5);
		return ($h > 12 ? $h - 12 : $h) . ':' . abr_digits($m[3]) . ($am ? ' am' : ' pm');
	}
	if (preg_match(abr_key('~^পড়তে লাগবে ([০-৯]+) মিনিট$~u'), $s, $m)) return abr_digits($m[1]) . ' minute read';
	if (preg_match('~^([০-৯]+)তম$~u', $s, $m)) {
		$n = (int) abr_digits($m[1]);
		return $n . ($n % 100 > 10 && $n % 100 < 14 ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th'));
	}
	// "শুক্রবার, ২৯শে আগস্ট ২০২৫"
	if (preg_match('~^(\S+বার),\s+(.+)$~u', $s, $m) && isset($d[$m[1]]) && ($x = abr_word($m[2])) !== null) return $d[$m[1]] . ', ' . $x;
	if (preg_match('~^\((.+)\)$~u', $s, $m)) return ($x = abr_word($m[1])) === null ? null : "($x)";
	if (preg_match('~^(.*[\x{0980}-\x{09ff}]\S*)(\s+[A-Za-z][^\x{0980}-\x{09ff}]*)$~u', $s, $m) && ($x = abr_word($m[1])) !== null) return $x . $m[2];
	// "News 2015", "Page: 12": known words with a number on the end.
	if (preg_match('~^(.*?)([\s,:-]*)([০-৯]{1,4}(?:\s?[-–]\s?[০-৯]{1,4})?)$~u', $s, $m) && isset($d[$m[1]])) return $d[$m[1]] . $m[2] . abr_digits($m[3]);
	if (preg_match('~^(.{12,}?)\s*(?:\.\.\.|…)$~u', $s, $m)) foreach ($d as $bn => $en) if (strpos($bn, $m[1]) === 0) return mb_strlen($en) > 90 ? preg_replace('~\s+\S*$~u', '', mb_substr($en, 0, 88)) . '…' : $en;
	// "Part – Part", "Site » Tag", "Friday Sermon 18 December": every part must be known.
	foreach (['~(\s+[–—»|-]\s+)~u', '~(:\s+)~u', '~(\s+)(?=[০-৯]{1,2}(?:ই|শে|লা|রা|ঠা)?[\s-]+\S+?,?\s+[০-৯]{4})~u'] as $sep) {
		$p = preg_split($sep, $s, -1, PREG_SPLIT_DELIM_CAPTURE);
		if (count($p) < 2) continue;
		foreach ($p as $k => $x) if ($k % 2 === 0) { if (preg_match('~[\x{0980}-\x{09ff}]~u', $x) && ($x = abr_word(abr_norm($x))) === null) continue 2; $p[$k] = $x; }
		return implode('', $p);
	}
	return null;
}

/** Sermon cards all open with the same sentence: who spoke, when and where. */
function abr_excerpt($s) {
	$s = abr_key($s);
	if (!preg_match(abr_key('~^(?:নিখিল\s?বিশ্ব\s)?আহ্?মদীয়া মুসলিম জামা[’‘\']?তের (?:বর্তমান|বিশ্ব)~u'), $s)) return null;
	$d = preg_match('~গত ([০-৯]{1,2}\S{0,3}[\s-]+[^\s,]+,?\s+[০-৯]{4})~u', $s, $m) ? abr_word($m[1]) : null;
	return 'Friday sermon delivered by Hazrat Mirza Masroor Ahmad, Khalifatul Masih V (aba), World Head of the Ahmadiyya Muslim Jama‘at' . ($d ? ", on $d." : '.');
}

function abr_translate($page, $path) {
	$sermons = abr_sermons();
	$list = !preg_match('~^/jumuarkhutba/.~', $path);
	$tr = function ($raw) use ($list) {
		$n = abr_norm($raw);
		if ($n === '') return $raw;
		$t = abr_word($n);
		if ($t === null && $list) $t = abr_excerpt($n);
		if ($t === null) return $raw;
		preg_match('~^\s*~u', $raw, $a); preg_match('~\s*$~u', $raw, $b);
		return $a[0] . abr_e($t) . $b[0];
	};
	$date = function ($s) { return preg_match('~jumuarkhutba-(\d{4})(\d\d)(\d\d)~', $s, $m) ? "$m[1]-$m[2]-$m[3]" : ''; };
	// A sermon newer than the title list is still named by its date.
	$dated = function ($k, $t) { return $k && preg_match('~[\x{0980}-\x{09ff}]~u', $t) && mb_strlen(trim($t)) > 14 ? 'Friday Sermon, ' . date('j F Y', strtotime($k)) : $t; };
	$new  = ''; $page_date = strpos($path, '/jumuarkhutba/') === 0 ? $date($path) : '';
	$own  = strpos($path, '/jumuarkhutba/') === 0 && isset($sermons[$date($path)]) ? $sermons[$date($path)] : '';
	$parts = preg_split('~(<(script|style|noscript)\b.*?</\2>|<!--.*?-->|<[^>]+>)~s', $page, -1, PREG_SPLIT_DELIM_CAPTURE);
	$out = ''; $link = ''; $h1 = false; $keep = $inA = false; $at = 0; $n = count($parts); $whole = false;
	for ($i = 0; $i < $n; $i++) {
		$p = $parts[$i];
		if ($p === '') continue;
		if ($p[0] !== '<') {
			if (trim($p) === '') { $out .= $p; continue; }
			// Sermons carry the official English title published by alislam.org.
			if ($link && $i === $at) { $out .= abr_e($link); continue; }
			if ($link && preg_match('~[\x{0980}-\x{09ff}]~u', $t = $tr($p))) { if (mb_strlen(trim($p)) > 14) continue; }
			if ($whole && !$inA) { $out .= $p; continue; }
			$out .= $keep ? $p : ($h1 && $own ? abr_e($own) : $dated($h1 ? $page_date : $new, $tr($p)));
			continue;
		}
		if (preg_match('~^<(script|style|noscript)\b~', $p)) { $out .= $p; $i++; continue; } // skip captured tag name
		// Never half-translate a paragraph: one unknown sentence keeps all of it in Bangla.
		if (preg_match('~^<p[ >]~', $p)) for ($whole = $a = false, $j = $i + 1; $j < $n && $parts[$j] !== '</p>' && !$whole; $j++) {
			if (strpos($parts[$j], '<a ') === 0) $a = true; elseif ($parts[$j] === '</a>') $a = false; // links are translated on their own
			$whole = !$a && $parts[$j] !== '' && $parts[$j][0] !== '<' && mb_strlen(trim($parts[$j])) > 25 && preg_match('~[\x{0980}-\x{09ff}]~u', $tr($parts[$j]));
		}
		if ($p === '</p>') $whole = false;
		if (strpos($p, '<a ') === 0) $inA = true;
		if ($p === '</a>') $inA = false;
		if (strpos($p, '<a ') === 0 && ($k = $date($p))) {
			if (!isset($sermons[$k])) $new = $k;
			else for ($link = $sermons[$k], $at = 0, $j = $i + 1; $j < $n && $parts[$j] !== '</a>'; $j++) // the longest line in the link is the title
				if ($parts[$j] !== '' && $parts[$j][0] !== '<' && mb_strlen(trim($parts[$j])) > max(14, $at ? mb_strlen(trim($parts[$at])) : 0)) $at = $j;
		}
		if ($p === '</a>') $link = $new = '';
		$keep = strpos($p, 'data-keep') !== false; // the switch back to Bangla stays in Bangla
		if (strpos($p, '<h1') === 0) $h1 = true;
		if ($p === '</h1>') $h1 = false;
		if (strpos($p, 'data-keep') === false) $p = preg_replace_callback('~\b(title|alt|placeholder|aria-label|data-title|data-done|data-empty)="([^"]+)"~', function ($m) use ($tr, $own, $link) {
			if (!preg_match('~[\x{0980}-\x{09ff}]~u', $m[2])) return $m[0];
			$t = $tr($m[2]);
			if ($t === $m[2] && $link) $t = abr_e($link);
			elseif ($t === $m[2] && $own && $m[1] !== 'alt') $t = abr_e($own);
			return $m[1] . '="' . $t . '"';
		}, $p);
		$out .= $p;
	}
	return $out;
}

function abr_bangla_left($page) {
	$s = substr($page, (int) strpos($page, 'class="body'));
	$s = substr($s, 0, strpos($s, '</main>') ?: null);
	return preg_match_all('~[\x{0980}-\x{09ff}]~u', abr_text($s));
}

function abr_notice(array $o) {
	$auto = 'https://www-ahmadiyyabangla-org.translate.goog' . $o['path'] . '?_x_tr_sl=bn&amp;_x_tr_tl=en&amp;_x_tr_hl=en';
	$s = '<aside class="notice"><p>The full text of this page is published in Bangla.</p><div>';
	if (preg_match('~^/jumuarkhutba/jumuarkhutba-(\d{4})(\d\d)(\d\d)~', $o['path'], $m) && isset(abr_sermons()["$m[1]-$m[2]-$m[3]"]))
		return $s . '<a class="btn btn-main" target="_blank" rel="noopener" href="https://www.alislam.org/friday-sermon/' . "$m[1]-$m[2]-$m[3]" . '.html">Read the official English version</a></div></aside>';
	return $s . '<a class="btn" target="_blank" rel="noopener" href="' . $auto . '">Read with Google Translate</a></div></aside>';
}
