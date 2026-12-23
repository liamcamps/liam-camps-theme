<?php
/* One click after installing: adds the pages, lessons and articles, and sets the homepage. Safe to run twice. */
defined('ABSPATH') || exit;

function lc_make_block($b) {
	if (isset($b['p'])) { $h = '<p>' . str_replace('{home}', untrailingslashit(home_url()), $b['p']) . '</p>'; return ['blockName' => 'core/paragraph', 'attrs' => [], 'innerBlocks' => [], 'innerHTML' => $h, 'innerContent' => [$h]]; }
	if (isset($b['h'])) { $h = '<h2 class="wp-block-heading">' . $b['h'] . '</h2>'; return ['blockName' => 'core/heading', 'attrs' => [], 'innerBlocks' => [], 'innerHTML' => $h, 'innerContent' => [$h]]; }
	$inner = array_map('lc_make_block', $b['inner'] ?? []); $c = []; foreach ($inner as $i => $x) { if ($i) $c[] = "\n\n"; $c[] = null; }
	return ['blockName' => 'lc/' . $b['name'], 'attrs' => $b['attrs'], 'innerBlocks' => $inner, 'innerHTML' => '', 'innerContent' => $c];
}
// Tells Polylang about the two languages: English at /, Dutch at /nl/
function lc_languages() {
	if (!function_exists('PLL') || !isset(PLL()->model)) return false;
	require_once ABSPATH . 'wp-admin/includes/translation-install.php';
	foreach ([['en_GB', 'en', 'English', 0], ['nl_NL', 'nl', 'Nederlands', 1]] as [$locale, $slug, $name, $order]) {
		if (PLL()->model->get_language($slug)) continue;
		wp_download_language_pack($locale);
		$x = PLL()->model->languages->add(['locale' => $locale, 'slug' => $slug, 'name' => $name, 'term_group' => $order]);
		if (is_wp_error($x)) return false;
	}
	// The language comes from the address; a first visit to the homepage follows the language of the device
	foreach (['force_lang' => 1, 'hide_default' => true, 'rewrite' => true, 'browser' => true, 'redirect_lang' => true] as $k => $v) PLL()->model->options->set($k, $v);
	PLL()->model->languages->update_default('en'); PLL()->model->clean_languages_cache();
	PLL()->model->set_language_in_mass(PLL()->model->get_language('en')); // pages that were there already count as English
	return true;
}
function lc_setup() {
	// Short addresses, unless you already have articles of your own
	if (!get_option('permalink_structure') || (get_option('permalink_structure') === '/%year%/%monthnum%/%day%/%postname%/' && wp_count_posts()->publish < 2)) update_option('permalink_structure', '/%postname%/');
	// The example post and page that every new WordPress has
	foreach ([['hello-world', 'post'], ['sample-page', 'page']] as [$slug, $type]) { $p = get_page_by_path($slug, OBJECT, $type); if ($p && $p->ID < 4 && $p->post_date === $p->post_modified) wp_trash_post($p->ID); }
	$two = lc_languages(); $made = 0; $home = 0;
	foreach (json_decode(file_get_contents(get_theme_file_path('inc/content.json')), true) as $type => $items) foreach ($items as $x) {
		$ids = [];
		foreach ($two ? ['en', 'nl'] : ['en'] as $l) {
			$v = $x[$l]; $there = get_page_by_path($v['slug'], OBJECT, $type);
			if (!$there) {
				$new = ['post_type' => $type, 'post_status' => 'publish', 'post_name' => $v['slug'], 'post_title' => $v['title'], 'comment_status' => 'closed', 'post_content' => implode("\n\n", array_map(fn($b) => serialize_block(lc_make_block($b)), $v['blocks']))];
				if (isset($x['date'])) $new['post_date'] = $x['date'] . ' 09:00:00';
				$id = wp_insert_post(wp_slash($new)); $made++;
			} else $id = $there->ID;
			if ($two) pll_set_post_language($id, $l);
			$ids[$l] = $id;
		}
		if ($two) pll_save_post_translations($ids);
		if ($x['en']['slug'] === 'home') $home = $ids['en'];
	}
	update_option('show_on_front', 'page'); update_option('page_on_front', $home); update_option('page_for_posts', 0);
	if (get_option('blogdescription') === '') update_option('blogdescription', 'English teacher specialised in didactics');
	if ($two) { PLL()->model->clean_languages_cache(); update_option('pll_dismissed_notices', array_unique(array_merge((array) get_option('pll_dismissed_notices', []), ['wizard']))); }
	update_option('lc_ready', $two ? 'both' : 'en'); delete_option('rewrite_rules');
	return $made;
}
add_action('admin_post_lc_setup', function () {
	check_admin_referer('lc_setup'); if (!current_user_can('manage_options')) wp_die('You need to be an administrator for this.');
	wp_safe_redirect(add_query_arg('lc_made', lc_setup(), admin_url()));
	exit;
});
add_action('admin_post_lc_hide', function () { check_admin_referer('lc_hide'); if (current_user_can('manage_options')) update_option('lc_own', 1); wp_safe_redirect(admin_url()); exit; });
add_action('after_switch_theme', 'flush_rewrite_rules');
function lc_form($action, $label, $class) { return '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:.8em 0"><input type="hidden" name="action" value="' . $action . '">' . wp_nonce_field($action, '_wpnonce', true, false) . "<button class=\"button $class\">$label</button></form>"; }
add_action('admin_notices', function () {
	if (!current_user_can('manage_options')) return;
	if (isset($_GET['lc_made'])) echo '<div class="notice notice-success"><p>Your site is ready. ' . (int) $_GET['lc_made'] . ' pages, lessons and articles were added. <a href="' . esc_url(home_url('/')) . '">Look at the site</a></p></div>';
	elseif (function_exists('PLL')) { if (get_option('lc_ready') !== 'both') echo '<div class="notice notice-info"><p><strong>Last step.</strong> Add the homepage, vision, lessons, CV and blog in English and Dutch. You can skip the setup screens of Polylang; this button does that too. The example post and page of WordPress go to the trash. Your own pages stay as they are.</p>' . lc_form('lc_setup', 'Add my pages, lessons and articles', 'button-primary') . '</div>'; }
	elseif (!get_option('lc_ready')) echo '<div class="notice notice-info"><p><strong>First install Polylang.</strong> This free plugin keeps the English and Dutch pages together. After you activate it, a button to add your pages appears here.</p><p><a class="button button-primary" href="' . esc_url(admin_url('plugin-install.php?s=polylang&tab=search&type=term')) . '">Install Polylang</a></p></div>';
});
// Dashboard: which texts are still made up
add_action('wp_dashboard_setup', function () {
	if (!get_option('lc_ready') || get_option('lc_own') || !current_user_can('manage_options')) return;
	wp_add_dashboard_widget('lc_own', 'Still to make your own', function () {
		$e = fn($slug, $type = 'page') => ($p = get_page_by_path($slug, OBJECT, $type)) ? get_edit_post_link($p) : admin_url('edit.php?post_type=' . $type);
		$foot = admin_url('site-editor.php?postType=wp_template_part&postId=' . rawurlencode(get_stylesheet() . '//footer') . '&canvas=edit');
		echo '<p>These texts look real, but they are made up. Change them before you share the site, in English and in Dutch (the pen under Languages opens the other version).</p><ul style="list-style:disc;padding-left:1.2em">';
		foreach ([['CV', $e('cv'), 'schools, years, diplomas, courses and city'], ['Vision', $e('vision'), 'the first and third belief'], ['Blog', $e('blog'), 'both talks'], ['Footer', $foot, 'email address and LinkedIn'], ['Lessons', admin_url('edit.php?post_type=lesson'), 'everything after the thirty minutes of reading'], ['Articles', admin_url('edit.php'), 'the dates, and the articles about grammar, listening and the lab']] as [$n, $u, $t]) echo '<li><a href="' . esc_url($u) . "\">$n</a>: $t</li>";
		echo '</ul><p>Theme version ' . esc_html(wp_get_theme()->get('Version')) . '</p>' . lc_form('lc_hide', 'Everything is mine now, hide this', '');
	}, null, null, 'normal', 'high');
});
