<?php
/* Puts a page together: colours of the sections, styles, scripts and the language choice. */
defined('ABSPATH') || exit;

/* ---------- Colours ---------- */
// Just before the blocks are drawn, every section gets its colour. So a removed or moved section never leaves two the same next to each other
add_filter('the_content', 'lc_prepare', 8);
function lc_prepare($content) {
	if (is_admin() || !is_singular() || !in_the_loop() || get_the_ID() !== get_queried_object_id()) return $content;
	$schema = lc_schema(); $out = []; $loose = [];
	$free = function () use (&$out, &$loose) { if ($loose) { $inner = array_fill(0, count($loose), null); $out[] = ['blockName' => 'lc/free', 'attrs' => [], 'innerBlocks' => $loose, 'innerHTML' => '', 'innerContent' => $inner]; $loose = []; } };
	foreach (parse_blocks($content) as $b) {
		$n = str_starts_with((string) $b['blockName'], 'lc/') ? substr($b['blockName'], 3) : '';
		if (isset($schema[$n]['tone'])) { $free(); $out[] = $b; }
		elseif ($b['blockName'] || trim($b['innerHTML'])) $loose[] = $b; // text outside a section gets one
	}
	$free();
	$names = array_column($out, 'blockName');
	// A page without a title block uses the title of the page itself
	if (!array_intersect($names, ['lc/hero', 'lc/page-header', 'lc/lesson-info', 'lc/article-info']) && !is_front_page())
		array_unshift($out, ['blockName' => 'lc/page-header', 'attrs' => ['title' => get_the_title(), 'icon' => get_post_type() === 'post' ? 'article' : 'lightbulb'], 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => []]);
	$want = array_map(fn($b) => ($t = $schema[substr($b['blockName'], 3)]['tone']) === 'hero' ? 'hero' : [$t, $b['attrs']['color'] ?? ''], $out);
	$tones = lc_colours($want, is_singular(['post', 'lesson']) ? 'pink' : 'field');
	foreach ($out as $i => &$b) { $b['attrs']['autoTone'] = $tones[$i]; if ($i === 0) $b['attrs']['autoFirst'] = true; }
	if (end($tones) === 'hero') $b['attrs']['autoTone'] = 'last'; // nothing between the opening and the footer
	unset($b);
	return (is_front_page() && !array_intersect($names, ['lc/hero', 'lc/page-header']) ? '<h1 class="sr-only">' . esc_html(get_bloginfo('name')) . '</h1>' : '') . serialize_blocks($out);
}

/* ---------- Styles, scripts, language ---------- */
add_filter('body_class', fn($c) => array_merge($c, ['bg-paper', 'font-sans', 'text-lg', 'text-ink', 'antialiased']));
add_filter('language_attributes', fn($x) => (lc_poly() ? $x : 'lang="en"') . ' class="motion-safe:scroll-smooth"');
function lc_v($f) { return filemtime(get_theme_file_path($f)); }
add_action('wp_enqueue_scripts', function () {
	wp_enqueue_style('liam', get_theme_file_uri('assets/site.css'), ['global-styles'], lc_v('assets/site.css'));
	wp_enqueue_script('liam', get_theme_file_uri('assets/site.js'), [], lc_v('assets/site.js'), ['strategy' => 'defer']);
}, 20);
add_action('wp_head', function () {
	$text = is_singular(['post', 'lesson']) ? lc_data(get_queried_object_id())['text'] : '';
	if (is_page()) foreach (parse_blocks(get_queried_object()->post_content) as $b) if (in_array($b['blockName'], ['lc/hero', 'lc/page-header'], true)) { $text = $b['attrs']['text'] ?? ''; break; }
	if ($text) echo '<meta name="description" content="' . esc_attr(wp_strip_all_tags($text)) . "\">\n";
	lc_share($text); lc_facts($text);
	if (!has_site_icon()) echo '<link rel="icon" type="image/svg+xml" href="' . esc_url(get_theme_file_uri('assets/favicon.svg')) . "\">\n";
	// Must run before the page shows: the icon that travels from one page to the next
	echo '<script>' . file_get_contents(get_theme_file_path('assets/head.js')) . "</script>\n" . (lc_soon_shows() ? '' : "<link rel=\"expect\" href=\"#contact\" blocking=\"render\">\n");
	echo "<noscript><style>[data-time] li{clip-path:none!important}</style></noscript>\n";
}, 2);
add_filter('document_title_parts', function ($t) { if (is_404()) $t['title'] = lc_two('Page not found', 'Pagina niet gevonden'); if (($t['tagline'] ?? '') === 'English teacher specialised in didactics') $t['tagline'] = lc_two($t['tagline'], 'docent Engels, gespecialiseerd in didactiek'); return $t; });
add_filter('document_title_separator', fn() => '–');
add_filter('get_the_excerpt', fn($t, $p) => $t !== '' ? $t : lc_data($p)['text'], 9, 2);
add_action('after_setup_theme', function () { remove_theme_support('core-block-patterns'); add_editor_style('assets/editor.css'); });

/* ---------- What Google may know: who you are, and what each lesson and article is ---------- */
function lc_seo_plugin() { return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('SEOPRESS_VERSION') || defined('AIOSEO_VERSION'); }
function lc_facts($text) {
	if (is_404() || is_search() || lc_seo_plugin()) return;
	$home = home_url('/'); $lang = lc_two('en', 'nl'); $me = ['@id' => $home . '#me'];
	$linkedin = ''; $t = get_block_template(get_stylesheet() . '//footer', 'wp_template_part');
	if ($t) foreach (parse_blocks($t->content) as $b) if ($b['blockName'] === 'lc/footer') $linkedin = $b['attrs']['linkedin'] ?? '';
	$person = ['@type' => 'Person', '@id' => $home . '#me', 'name' => 'Liam Camps', 'url' => $home, 'jobTitle' => lc_two('English teacher', 'Docent Engels'), 'knowsLanguage' => ['en', 'nl'],
		'knowsAbout' => lc_two(['English language teaching', 'Didactics', 'Vocational education (mbo)'], ['Engels als vreemde taal', 'Didactiek', 'Middelbaar beroepsonderwijs'])];
	if (trim((string) wp_parse_url($linkedin, PHP_URL_PATH), '/') !== '') $person['sameAs'] = [$linkedin]; // only a real profile
	$all = [$person, ['@type' => 'WebSite', '@id' => $home . '#site', 'url' => $home, 'name' => get_bloginfo('name'), 'inLanguage' => ['en', 'nl'], 'author' => $me]];
	if (!lc_soon_shows() && is_singular(['post', 'lesson'])) {
		$p = get_queried_object(); $d = lc_data($p);
		$x = ['url' => $d['url'], 'description' => wp_strip_all_tags((string) $text), 'inLanguage' => $lang, 'author' => $me, 'datePublished' => get_post_time('c', false, $p), 'dateModified' => get_post_modified_time('c', false, $p)];
		if ($p->post_type === 'post') $all[] = ['@type' => 'BlogPosting', 'headline' => wp_strip_all_tags($d['title']), 'image' => get_theme_file_uri('assets/share.png')] + $x;
		else $all[] = ['@type' => 'LearningResource', 'name' => wp_strip_all_tags($d['title']), 'learningResourceType' => lc_two('Lesson', 'Les'), 'timeRequired' => 'PT' . array_sum(array_map(fn($s) => (int) ($s['min'] ?? 0), $d['steps'])) . 'M', 'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => 'student', 'audienceType' => $d['group'] ?? '']] + $x;
	}
	echo '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@graph' => $all], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . "</script>\n";
}

/* ---------- Preview when someone shares a link (WhatsApp, LinkedIn, Teams) ---------- */
function lc_share($text) {
	if (is_404() || is_search() || lc_seo_plugin()) return; // an SEO plugin does this itself
	$soon = lc_soon_shows(); $img = $soon ? 'assets/share-soon.png' : 'assets/share.png';
	$tags = ['og:type' => is_singular('post') && !$soon ? 'article' : 'website', 'og:site_name' => get_bloginfo('name'), 'og:title' => is_front_page() ? wp_get_document_title() : single_post_title('', false),
		'og:description' => wp_strip_all_tags((string) $text), 'og:url' => is_singular() ? get_permalink() : lc_home(), 'og:locale' => lc_two('en_GB', 'nl_NL'),
		'og:image' => get_theme_file_uri($img) . '?v=' . lc_v($img), 'og:image:width' => 1200, 'og:image:height' => 630, 'og:image:alt' => lc_two('Drawing of Liam Camps reading a book', 'Tekening van Liam Camps die een boek leest')];
	foreach ($tags as $k => $v) if ((string) $v !== '') echo '<meta property="' . $k . '" content="' . esc_attr($v) . "\">\n";
	echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
}

/* ---------- Faster first view ---------- */
// The font starts loading at once, so the first text never shows in another font
add_action('wp_head', function () { echo '<link rel="preload" as="font" type="font/woff2" crossorigin href="' . esc_url(get_theme_file_uri('assets/fonts/familjen-grotesk-latin-wght-normal.woff2')) . "\">\n"; }, 1);
// Phones and computers draw emojis themselves, so the extra script and styles of WordPress aren't needed
add_action('init', function () {
	foreach (['wp_head', 'embed_head', 'wp_print_footer_scripts'] as $h) if (($n = has_action($h, 'print_emoji_detection_script')) !== false) remove_action($h, 'print_emoji_detection_script', $n);
	remove_action('wp_enqueue_scripts', 'wp_enqueue_emoji_styles'); remove_action('wp_print_styles', 'print_emoji_styles');
	add_filter('emoji_svg_url', '__return_false');
});
