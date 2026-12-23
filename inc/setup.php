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
// Adds the items that aren't there yet, in both languages, and links the two. Returns how many were added
function lc_add($type, $items, $two, &$ids = []) {
	$made = 0;
	foreach ($items as $x) {
		$pair = [];
		foreach ($two ? ['en', 'nl'] : ['en'] as $l) {
			$v = $x[$l]; $there = get_page_by_path($v['slug'], OBJECT, $type);
			if (!$there) {
				$new = ['post_type' => $type, 'post_status' => 'publish', 'post_name' => $v['slug'], 'post_title' => $v['title'], 'comment_status' => 'closed', 'post_content' => implode("\n\n", array_map(fn($b) => serialize_block(lc_make_block($b)), $v['blocks']))];
				if (isset($x['date'])) $new['post_date'] = $x['date'] . ' 09:00:00';
				$id = wp_insert_post(wp_slash($new)); $made++;
			} else $id = $there->ID;
			if ($two) pll_set_post_language($id, $l);
			$pair[$l] = $id;
		}
		if ($two) pll_save_post_translations($pair);
		$ids[$x['en']['slug']] = $pair['en'];
	}
	return $made;
}
function lc_content() { return json_decode(file_get_contents(get_theme_file_path('inc/content.json')), true); }
function lc_add_privacy() {
	$items = array_values(array_filter(lc_content()['page'], fn($x) => $x['en']['slug'] === 'privacy')); $ids = [];
	lc_add('page', $items, lc_poly(), $ids); update_option('wp_page_for_privacy_policy', $ids['privacy']);
}
function lc_setup() {
	// Short addresses, unless you already have articles of your own
	if (!get_option('permalink_structure') || (get_option('permalink_structure') === '/%year%/%monthnum%/%day%/%postname%/' && wp_count_posts()->publish < 2)) update_option('permalink_structure', '/%postname%/');
	// The example post and page that every new WordPress has
	foreach ([['hello-world', 'post'], ['sample-page', 'page']] as [$slug, $type]) { $p = get_page_by_path($slug, OBJECT, $type); if ($p && $p->ID < 4 && $p->post_date === $p->post_modified) wp_trash_post($p->ID); }
	$two = lc_languages(); $made = 0; $ids = [];
	foreach (lc_content() as $type => $items) $made += lc_add($type, $items, $two, $ids);
	$home = $ids['home']; update_option('wp_page_for_privacy_policy', $ids['privacy']);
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
add_action('admin_post_lc_privacy', function () { check_admin_referer('lc_privacy'); if (!current_user_can('manage_options')) wp_die('You need to be an administrator for this.'); lc_add_privacy(); wp_safe_redirect(add_query_arg('lc_privacy', 1, admin_url())); exit; });
add_action('admin_post_lc_hide', function () { check_admin_referer('lc_hide'); if (current_user_can('manage_options')) update_option('lc_own', 1); wp_safe_redirect(admin_url()); exit; });
add_action('after_switch_theme', 'flush_rewrite_rules');
function lc_form($action, $label, $class) { return '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin:.8em 0"><input type="hidden" name="action" value="' . $action . '">' . wp_nonce_field($action, '_wpnonce', true, false) . "<button class=\"button $class\">$label</button></form>"; }
add_action('admin_notices', function () {
	if (!current_user_can('manage_options')) return;
	if (isset($_GET['lc_made'])) echo '<div class="notice notice-success"><p>Your site is ready. ' . (int) $_GET['lc_made'] . ' pages, lessons and articles were added. <a href="' . esc_url(home_url('/')) . '">Look at the site</a></p></div>';
	elseif (isset($_GET['lc_privacy'])) echo '<div class="notice notice-success"><p>The privacy page is on the site, in English and Dutch, with a link in the footer. <a href="' . esc_url(lc_privacy_url()) . '">Read it through</a></p></div>';
	elseif (get_option('lc_ready') && !lc_privacy_url()) echo '<div class="notice notice-info"><p><strong>New: a short privacy page.</strong> It says what this website does and does not keep. It gets a link in the footer.</p>' . lc_form('lc_privacy', 'Add the privacy page', 'button-primary') . '</div>';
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

/* ---------- Better sentences for texts that came with the theme ---------- */
// Your pages live in WordPress, so an update can't change them by itself. This replaces only sentences that are still exactly as they came
const LC_NEW_TEXTS = [
	'See all lessons, minute by minute' => 'See how I build a lesson',
	'Bekijk alle lessen van minuut tot minuut' => 'Bekijk hoe ik een les opbouw',
	'Lessons, minute by minute' => 'What my lessons look like',
	'Lessen, van minuut tot minuut' => 'Zo zien mijn lessen eruit',
	'English lessons built around the work my students are training for. Open one for the full plan.' => 'A few examples, built around the work my students are training for. Each bar shows how I divide the time.',
	'Engelse lessen rond het werk waarvoor mijn studenten leren. Open er een voor het hele plan.' => 'Een paar voorbeelden, rond het werk waarvoor mijn studenten leren. Elke balk laat zien hoe ik de tijd verdeel.',
	'See the full lesson plan' => 'See how that lesson is built',
	'Bekijk het hele lesplan' => 'Bekijk hoe die les is opgebouwd',
];
function lc_old_texts() {
	return array_filter(get_posts((lc_poly() ? ['lang' => ''] : []) + ['post_type' => ['page', 'post'], 'post_status' => ['publish', 'draft', 'private', 'pending', 'future'], 'numberposts' => -1]), fn($p) => strtr($p->post_content, LC_NEW_TEXTS) !== $p->post_content);
}
add_action('admin_post_lc_texts', function () {
	check_admin_referer('lc_texts'); if (!current_user_can('manage_options')) wp_die('You need to be an administrator for this.');
	$n = 0; foreach (lc_old_texts() as $p) if (wp_update_post(wp_slash(['ID' => $p->ID, 'post_content' => strtr($p->post_content, LC_NEW_TEXTS)]))) $n++;
	update_option('lc_texts', 1); wp_safe_redirect(add_query_arg('lc_texts', $n, admin_url())); exit;
});
add_action('admin_post_lc_texts_keep', function () { check_admin_referer('lc_texts_keep'); if (current_user_can('manage_options')) update_option('lc_texts', 1); wp_safe_redirect(admin_url()); exit; });
add_action('admin_notices', function () {
	if (!current_user_can('manage_options') || get_current_screen()->id !== 'dashboard') return;
	if (isset($_GET['lc_texts'])) { echo '<div class="notice notice-success"><p>Done. The new sentences are on ' . (int) $_GET['lc_texts'] . ' pages and articles.</p></div>'; return; }
	if (get_option('lc_texts') || !get_option('lc_ready')) return;
	if (!lc_old_texts()) { update_option('lc_texts', 1); return; }
	echo '<div class="notice notice-info"><p><strong>New sentences about your lessons.</strong> They present your lessons as examples of how you work, not as full plans. Only sentences you haven’t changed yourself are replaced, in English and Dutch.</p><div style="display:flex;gap:12px">' . lc_form('lc_texts', 'Use the new sentences', 'button-primary') . lc_form('lc_texts_keep', 'Keep the old ones', '') . '</div></div>';
});
