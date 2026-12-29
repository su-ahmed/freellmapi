=== Ahmadiyya Bangla Redesign ===
Requires at least: 5.6
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later

New design, English version, dark mode and quick search for ahmadiyyabangla.org.

== How it works ==
The plugin takes each finished page of the current theme and rebuilds it in the new design. Posts, pages, menus, widgets and settings are read as they are. Your content is never changed; the only thing stored is a ten-minute copy of the newest titles for the homepage. If a page does not look the way the plugin expects, the old page is shown unchanged.

Keep the "ahmadiyyabangla" theme active. The plugin depends on it and also loads the two licensed Arabic and Urdu fonts from it.

== Install ==
1. Make a full backup. If you have a staging copy, do all of this there first.
2. Plugins > Add New > Upload Plugin, choose the zip, Install, Activate.
3. If the host or a plugin caches pages, clear that cache.
4. Open the home page, /en/, one sermon, one book, the search and the Quran reader.

== Go back ==
Deactivate the plugin and clear any page cache. The old site is back exactly as it was.

== English text ==
lang/en.json holds the English for each Bangla phrase ("Bangla": "English"). Add a line for every new title, then run "php tests/check.php" to confirm the file still loads.
lang/sermons.json holds the English sermon titles from alislam.org by date. A sermon that is not in the list yet is shown as "Friday Sermon, <date>".
Pages whose full text has no English yet say so and link to the official English sermon or to Google Translate.
assets/search-en.json is the list the English search looks through. Rebuild it with tests/search.php.

== New banner on the home page ==
Words painted into a banner cannot be read on a phone, so render.php keeps them as text in the list abr_banners(), by file name. Add a line there for each new banner. Until then the whole picture is shown with its description beneath.

== Credits ==
Noto Sans Bengali and Noto Serif Bengali by the Noto Project, Inter by Rasmus Andersson, all SIL Open Font License. Icons from Lucide (ISC) and Simple Icons (CC0).
