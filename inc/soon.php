<?php
/* Coming soon page. While it is on, visitors see only templates/coming-soon.html; people who can edit the site see the real one. */
defined('ABSPATH') || exit;

function lc_soon_on() { return (bool) get_option('lc_soon'); }
function lc_soon_shows() {
	if (current_user_can('edit_posts')) return isset($_GET['coming-soon']); // to look at it yourself
	return lc_soon_on();
}
add_action('template_redirect', function () {
	if (!lc_soon_shows()) return;
	// Every other address, feeds and sitemaps included, leads to the homepage in the same language
	if (!is_front_page() || is_feed()) { nocache_headers(); wp_safe_redirect(lc_home(), 302); exit; }
	nocache_headers();
	remove_action('wp_head', 'feed_links', 2); remove_action('wp_head', 'feed_links_extra', 3);
	add_filter('wp_robots', fn($r) => ['noindex' => true, 'follow' => true]);
	add_filter('document_title_parts', fn($t) => ['title' => get_bloginfo('name'), 'tagline' => lc_two('coming soon', 'binnenkort online')]);
	add_filter('template_include', function ($t) {
		$tpl = get_block_template(get_stylesheet() . '//coming-soon'); if (!$tpl) return $t;
		global $_wp_current_template_content, $_wp_current_template_id;
		$_wp_current_template_content = $tpl->content; $_wp_current_template_id = $tpl->id;
		return ABSPATH . WPINC . '/template-canvas.php';
	}, 99);
}, 0);
// The texts can't be read through the back door either
add_filter('rest_authentication_errors', fn($e) => !is_wp_error($e) && lc_soon_on() && !is_user_logged_in() ? new WP_Error('lc_soon', 'Coming soon', ['status' => 401]) : $e, 200);

/* ---------- On and off ---------- */
add_action('admin_post_lc_soon', function () {
	check_admin_referer('lc_soon'); if (!current_user_can('manage_options')) wp_die('You need to be an administrator for this.');
	update_option('lc_soon', lc_soon_on() ? 0 : 1); wp_safe_redirect(admin_url()); exit;
});
add_action('wp_dashboard_setup', function () {
	if (current_user_can('manage_options')) wp_add_dashboard_widget('lc_soon', 'Coming soon page', function () {
		$edit = admin_url('site-editor.php?postType=wp_template&postId=' . rawurlencode(get_stylesheet() . '//coming-soon') . '&canvas=edit');
		echo '<p>' . (lc_soon_on() ? '<strong>On.</strong> Visitors see the coming soon page. You see the real site while you are logged in.' : '<strong>Off.</strong> Everyone sees the real site.') . '</p>'
			. lc_form('lc_soon', lc_soon_on() ? 'Turn off and open the site' : 'Turn on', 'button-primary') . '<p><a href="' . esc_url(add_query_arg('coming-soon', 1, home_url('/'))) . '">Look at the page</a> &nbsp; <a href="' . esc_url($edit) . '">Change the text</a></p>';
	}, null, null, 'normal', 'high');
});
// A reminder in the black bar, so you don't forget that it is on
add_action('admin_bar_menu', function ($bar) { if (lc_soon_on() && current_user_can('manage_options')) $bar->add_node(['id' => 'lc-soon', 'title' => 'Coming soon is on', 'href' => admin_url()]); }, 90);
