<?php
/** php tests/check.php : fails loudly when a change breaks the page rebuild or the translation rules. */
require __DIR__ . '/../render.php';
function check($ok, $what) { if (!$ok) { fwrite(STDERR, "FAILED: $what\n"); exit(1); } }

foreach ([
	'১৮ই ডিসেম্বর, ২০২৬ইং' => '18 December 2026', '২৬, ২৭ ও ২৮শে জুলাই' => '26, 27 and 28 July', '৩৬৫তম' => '365th',
	'সকাল ১২:১০' => '12:10 pm', 'রাত ১২:৩০' => '12:30 am', 'দুপুর ১৩:০০' => '1:00 pm', '(সূরা কাহ্‌ফ: ৩০)' => '(Surah Al-Kahf: 30)',
	'অজানা একটি বাক্য যা অভিধানে নেই' => null,
] as $bn => $en) check(abr_word($bn) === $en, "$bn gave " . var_export(abr_word($bn), true));

check(abr_render('<html><body>other theme</body></html>', ['lang' => 'bn']) === '<html><body>other theme</body></html>', 'unknown page left alone');

// A made-up page in the shape of the current theme.
$old = file_get_contents(__DIR__ . '/fixtures/page.html');
$o   = ['path' => '/islam/', 'query' => 'a=1&b="', 'home' => 'https://example.org', 'assets' => '/a', 'ver' => '1'];
$bn  = abr_render($old, $o + ['lang' => 'bn']);
$en  = abr_render($old, $o + ['lang' => 'en']);
foreach ([$bn, $en] as $p) {
	check(preg_match_all('~<h1\b~', $p) === 1, 'one h1');
	check(strpos($p, 'class="yt" data-yt="abcdefghijk"') !== false, 'video kept');
	check(strpos($p, 'b=&quot;') !== false && strpos($p, 'b=""') === false, 'query escaped');
}
check(strpos($bn, 'এই বাক্যটি থাকবে') !== false && strpos($bn, 'href="https://example.org/khilafat/"') !== false, 'Bangla text and links');
check(strpos($en, '<h1>Islam</h1>') !== false && strpos($en, 'href="https://example.org/en/khilafat/"') !== false, 'English title and links');
// A sermon that is newer than the title list.
check(strpos($en, 'Friday Sermon, 5 January 2035') !== false, 'dated sermon');
echo "ok\n";
