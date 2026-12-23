<?php
/* The editor: live previews, the fill-in boxes and the icon picker. */
defined('ABSPATH') || exit;

add_action('enqueue_block_editor_assets', function () {
	wp_enqueue_script('liam-editor', get_theme_file_uri('assets/editor.js'), ['wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-api-fetch', 'wp-editor', 'wp-dom-ready'], lc_v('assets/editor.js'), true);
	$links = [];
	foreach (get_posts((lc_poly() ? ['lang' => ''] : []) + ['post_type' => ['page', 'lesson', 'post'], 'numberposts' => 200, 'post_status' => 'publish', 'orderby' => 'type title', 'order' => 'ASC']) as $p) $links[] = [wp_make_link_relative(get_permalink($p)), $p->post_title];
	$base = untrailingslashit((string) wp_parse_url(home_url(), PHP_URL_PATH));
	foreach ($links as &$l) if ($base && str_starts_with($l[0], $base)) $l[0] = substr($l[0], strlen($base));
	$blocks = [];
	foreach (lc_schema() as $n => $b) $blocks[$n] = ['title' => $b[0], 'about' => $b[1], 'icon' => file_get_contents(get_theme_file_path("icons/$b[2].svg")), 'tone' => $b['tone'] ?? '', 'inner' => !empty($b['inner']), 'fields' => $b['fields'], 'only' => $b['only'] ?? ''];
	wp_add_inline_script('liam-editor', 'var LC=' . wp_json_encode(['blocks' => $blocks, 'tones' => lc_tones(), 'links' => $links, 'icons' => add_query_arg('v', lc_v('assets/icons.json'), get_theme_file_uri('assets/icons.json')), 'css' => add_query_arg('v', lc_v('assets/site.css'), get_theme_file_uri('assets/site.css'))], JSON_HEX_TAG) . ';', 'before');
});
add_action('enqueue_block_assets', function () { if (is_admin()) wp_enqueue_style('liam-editor', get_theme_file_uri('assets/editor.css'), [], lc_v('assets/editor.css')); });

// The preview in the editor is drawn by the same code as the site
add_action('rest_api_init', function () {
	register_rest_route('lc/v1', '/preview', ['methods' => 'POST', 'permission_callback' => fn() => current_user_can('edit_posts'), 'callback' => function ($r) {
		$n = (string) $r['name']; $s = lc_schema(); if (!isset($s[$n])) return new WP_Error('lc', 'Unknown block', ['status' => 404]);
		$a = is_array($r['attrs']) ? $r['attrs'] : [];
		foreach (lc_attributes($s[$n]) as $k => $x) { $a[$k] ??= $x['default']; if (rest_validate_value_from_schema($a[$k], ['type' => $x['type']]) !== true) $a[$k] = $x['default']; }
		if (($id = (int) $r['post']) && current_user_can('edit_post', $id)) { global $post; $post = get_post($id); setup_postdata($post); lc_lang(lc_post_lang($id)); }
		return ['html' => lc_render($n, $a, '')];
	}]);
});

// A lesson or article gets its title from the first box of its template
add_filter('wp_insert_post_data', function ($d) {
	if (!in_array($d['post_type'], ['post', 'lesson'], true) || !str_contains($d['post_content'], 'wp:lc/')) return $d;
	foreach (parse_blocks(wp_unslash($d['post_content'])) as $b) if (in_array($b['blockName'], ['lc/lesson-info', 'lc/article-info'], true)) {
		$t = trim($b['attrs']['title'] ?? '');
		if ($t !== '') { $d['post_title'] = wp_slash(wp_strip_all_tags($t)); if ($d['post_name'] === '' && !in_array($d['post_status'], ['draft', 'pending', 'auto-draft'], true)) $d['post_name'] = wp_unique_post_slug(sanitize_title($t), 0, $d['post_status'], $d['post_type'], $d['post_parent']); }
	}
	return $d;
});
// "Posts" are called articles here
add_filter('post_type_labels_post', function ($l) { foreach (['name' => 'Articles', 'menu_name' => 'Articles', 'singular_name' => 'Article', 'all_items' => 'All articles', 'add_new' => 'Add article', 'add_new_item' => 'Add article', 'new_item' => 'New article', 'edit_item' => 'Edit article'] as $k => $v) $l->$k = $v; return $l; });

/* ---------- A translation starts as a copy ---------- */
// Press + under Languages: the other version opens with the same sections, icons and minutes. You only replace the words
add_filter('default_content', function ($content, $post) {
	if ($content !== '' || empty($_GET['from_post']) || empty($_GET['new_lang'])) return $content;
	$from = get_post((int) $_GET['from_post']);
	return $from && $from->post_type === $post->post_type && current_user_can('edit_post', $from->ID) ? $from->post_content : $content;
}, 10, 2);
add_filter('pll_get_post_types', fn($t) => $t + ['lesson' => 'lesson']);
