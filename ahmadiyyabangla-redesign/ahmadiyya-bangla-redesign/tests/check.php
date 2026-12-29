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
// Faults of the old pages that abr_repair() mends.
$fix = abr_repair('<h2>ক</h2><h5>খ</h5><img src="/a-banner.jpg"><a href="/x/"><img src="/x.jpg" alt="একটি বইয়ের নাম"></a><a href="/x/">একটি বইয়ের নাম</a><iframe src="https://www.google.com/maps/embed"></iframe>', 'পাতার নাম');
check(strpos($fix, '<h3 class="h5">খ</h3>') !== false, 'headings step down by one');
check(strpos($fix, 'alt="পাতার নাম"') !== false && strpos($fix, 'title="') !== false, 'banner and frame named');
check(strpos($fix, 'tabindex="-1" aria-hidden="true"><img src="/x.jpg" alt=""') !== false, 'picture beside its title is not a second stop');
// The page head: description from the first real sentence, facts for search engines, reading time for long texts.
$line = 'এটি একটি যথেষ্ট দীর্ঘ বাক্য যা এই পাতার বিষয়বস্তু সম্পর্কে পাঠককে একটি পরিষ্কার ধারণা দেয়।';
$long = abr_render(str_replace('class="page"', 'class="single single-post"', str_replace('<p>এই', "<p>$line</p><p>" . str_repeat('শব্দ ', 1800) . '</p><p>এই', $old)), $o + ['lang' => 'bn', 'post' => 1]);
check(strpos($long, '<meta name="description" content="' . abr_text($line)) !== false, 'description is the first sentence');
check(preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $long, $m) && isset(json_decode($m[1], true)['@graph'][0]['@type']), 'facts for search engines are valid');
check(strpos($long, 'পড়তে লাগবে ১০ মিনিট') !== false || strpos($long, 'পড়তে লাগবে ১১ মিনিট') !== false, 'reading time');
// Dates of the newest items are written like the old homepage, and every month is known in English.
check(abr_day('2026-10-03') === '৩-অক্টোবর, ২০২৬', 'date as the old homepage writes it');
for ($m = 1; $m < 13; $m++) check(abr_word(abr_day(sprintf('2026-%02d-09', $m))) === date('j F Y', mktime(0, 0, 0, $m, 9, 2026)), "month $m in English");
// Old title strips go, their extra words stay; a strip further down opens a new part of the page.
list($line, $rest) = abr_strips('<p class="mb-3"><img src="/images/banner-khilafat.jpg"></p><p>ক</p><img src="/images/banner-alquran.jpg"><img src="/images/banner-new.jpg">');
check($line === 'নবুয়তের প্রতিনিধি' && strpos($rest, 'banner-khilafat') === false, 'title strip becomes a line of text');
check(strpos($rest, '<h2 class="part">আল্ কুরআন</h2>') !== false && strpos($rest, 'banner-new.jpg') !== false, 'later strip becomes a heading, unknown strip stays');
check(strpos(abr_strips('<img src="/images/banner-holyprophet.jpg">')[1], '<p class="arabic" lang="ar">') !== false, 'the verse of the strip stays');
// Missing downloads share one line; a reference at the end of a translation gets its own.
$off = '<a class="btn btn-sm disabled" href="#">';
$one = abr_media($off . 'অডিও</a> ' . $off . 'সারমর্ম</a><a class="btn" href="/x">খ</a>');
check(substr_count($one, 'none-yet') === 1 && strpos($one, '<span>অডিও</span>, <span>সারমর্ম</span>: <span>এখনও পাওয়া যায়নি</span>') !== false && strpos($one, 'href="/x"') !== false, 'missing downloads in one line');
check(strpos(abr_ref('<p class="arabic">ا</p><p>একটি আয়াতের অনুবাদ এখানে। (আল্ জুমুআ: ১০)</p>'), '<span class="ref">(আল্ জুমুআ: ১০)</span></p>') !== false, 'reference on its own line');
// Words of the home page banners all have an English line.
foreach (abr_banners() as $n => $b) foreach (array_filter(array_slice($b, 0, 3)) as $w) check(abr_word(str_replace("\n", " ", $w)) !== null, "$n: $w in English");
echo "ok\n";
