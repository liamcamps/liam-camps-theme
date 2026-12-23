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
	lc_share($text);
	if (!has_site_icon()) echo '<link rel="icon" type="image/svg+xml" href="' . esc_url(get_theme_file_uri('assets/favicon.svg')) . "\">\n";
	// Must run before the page shows: the icon that travels from one page to the next
	echo '<script>' . file_get_contents(get_theme_file_path('assets/head.js')) . "</script>\n" . (lc_soon_shows() ? '' : "<link rel=\"expect\" href=\"#contact\" blocking=\"render\">\n");
	echo "<noscript><style>[data-time] li{clip-path:none!important}</style></noscript>\n";
}, 2);
add_filter('document_title_parts', function ($t) { if (($t['tagline'] ?? '') === 'English teacher specialised in didactics') $t['tagline'] = lc_two($t['tagline'], 'docent Engels, gespecialiseerd in didactiek'); return $t; });
add_filter('document_title_separator', fn() => '–');
add_filter('get_the_excerpt', fn($t, $p) => $t !== '' ? $t : lc_data($p)['text'], 9, 2);
add_action('after_setup_theme', function () { remove_theme_support('core-block-patterns'); add_editor_style('assets/editor.css'); });

/* ---------- Preview when someone shares a link (WhatsApp, LinkedIn, Teams) ---------- */
function lc_share($text) {
	if (is_404() || is_search() || defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('SEOPRESS_VERSION') || defined('AIOSEO_VERSION')) return; // an SEO plugin does this itself
	$soon = lc_soon_shows(); $img = $soon ? 'assets/share-soon.png' : 'assets/share.png';
	$tags = ['og:type' => is_singular('post') && !$soon ? 'article' : 'website', 'og:site_name' => get_bloginfo('name'), 'og:title' => is_front_page() ? wp_get_document_title() : single_post_title('', false),
		'og:description' => wp_strip_all_tags((string) $text), 'og:url' => is_singular() ? get_permalink() : lc_home(), 'og:locale' => lc_two('en_GB', 'nl_NL'),
		'og:image' => get_theme_file_uri($img) . '?v=' . lc_v($img), 'og:image:width' => 1200, 'og:image:height' => 630, 'og:image:alt' => lc_two('Drawing of Liam Camps reading a book', 'Tekening van Liam Camps die een boek leest')];
	foreach ($tags as $k => $v) if ((string) $v !== '') echo '<meta property="' . $k . '" content="' . esc_attr($v) . "\">\n";
	echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
}
