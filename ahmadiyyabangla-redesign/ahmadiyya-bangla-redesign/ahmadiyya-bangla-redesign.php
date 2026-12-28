<?php
/**
 * Plugin Name: Ahmadiyya Bangla Redesign
 * Description: New design, English version (/en/), dark mode and faster search for ahmadiyyabangla.org. Works on top of the current theme and changes nothing in the database: deactivate it and the old site is back.
 * Version: 1.1.0
 * Requires at least: 5.6
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */

if (!defined('ABSPATH')) exit;

const ABR_VER = '1.1.0';

/** The part of the address after the site's own folder, or null outside it. */
function abr_request_path() {
	$base = rtrim((string) parse_url(get_option('home'), PHP_URL_PATH), '/');
	$uri  = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
	return $base === '' || strpos($uri, $base . '/') === 0 ? [$base, substr($uri, strlen($base))] : null;
}

// /en/anything is the same WordPress page as /anything, so take the prefix off before WordPress looks.
$abr_en = false;
if (!is_admin() && ($abr_r = abr_request_path()) && preg_match('~^/en(?=/|\?|$)(?!/wp-)~', $abr_r[1])) {
	$abr_en = true;
	$_SERVER['REQUEST_URI'] = $abr_r[0] . '/' . ltrim(substr($abr_r[1], 3), '/');
}
define('ABR_EN', $abr_en);
unset($abr_en, $abr_r);

if (ABR_EN) {
	// WordPress redirects to the Bangla address (missing slash, moved page): keep the visitor in English.
	add_filter('wp_redirect', function ($to) {
		$home = untrailingslashit(home_url());
		if ($to !== '' && $to[0] === '/' && substr($to, 0, 2) !== '//') $to = preg_replace('~^(https?://[^/]+).*~', '$1', $home) . $to;
		if ($to === $home) return $home . '/en/';
		return strpos($to, $home . '/') === 0 && !preg_match('~^/(en/|wp-)~', substr($to, strlen($home))) ? $home . '/en' . substr($to, strlen($home)) : $to;
	});
}

add_action('template_redirect', function () {
	if (is_feed() || is_embed() || is_robots() || is_trackback() || is_customize_preview() || get_query_var('sitemap')) return;
	require_once __DIR__ . '/render.php';
	$r = abr_request_path();
	$u = $r ? explode('?', $r[1], 2) : ['/'];
	$o = [
		'lang' => ABR_EN ? 'en' : 'bn', 'path' => esc_url_raw($u[0]) ?: '/', 'query' => isset($u[1]) ? $u[1] : '',
		'home' => untrailingslashit(home_url()), 'assets' => plugins_url('assets', __FILE__), 'ver' => ABR_VER, 'analytics' => true,
	];
	$page = '';
	ob_start(function ($part, $phase) use (&$page, $o) {
		$page .= $part;
		return $phase & PHP_OUTPUT_HANDLER_FINAL ? abr_render($page, $o) : '';
	});
}, 0);
