<?php
/**
 * Rebuilds assets/search-en.json from saved pages.
 * php tests/search.php list.tsv   (each line: page address, tab, path of the saved HTML)
 */
require __DIR__ . '/../render.php';
$out = [];
foreach (file($argv[1], FILE_IGNORE_NEW_LINES) as $line) {
	list($url, $file) = explode("\t", $line);
	$path = parse_url($url, PHP_URL_PATH) ?: '/';
	if ($path === '/' || strpos($path, '/ab_tags/') === 0) continue;
	$html = abr_render(file_get_contents($file), ['lang' => 'en', 'path' => $path, 'home' => '', 'assets' => '', 'ver' => '1']);
	if (!preg_match('~<h1>(.*?)</h1>~s', $html, $m)) continue;
	$title = abr_text($m[1]);
	if ($title === '' || preg_match('~[\x{0980}-\x{09ff}]~u', $title)) { fwrite(STDERR, "no English title: $path\n"); continue; }
	// Many sermons share one series title; the date tells them apart.
	if (preg_match('~^/jumuarkhutba/jumuarkhutba-(\d{8})~', $path, $m)) $title .= ' – ' . date('j F Y', strtotime($m[1]));
	$out[] = [$title, ltrim($path, '/')];
}
// Newest first, so the first suggestions are the ones people are likely to want.
usort($out, function ($a, $b) { return strcmp(preg_replace('~^.*?(20\d{6}).*$|^.*$~', '$1', $b[1]), preg_replace('~^.*?(20\d{6}).*$|^.*$~', '$1', $a[1])); });
file_put_contents(__DIR__ . '/../assets/search-en.json', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo count($out), " titles\n";
