<?php
/* WordPress itself in the style of the site: a colour scheme (Users > Profile), the login page and the welcome on the Dashboard. */
defined('ABSPATH') || exit;

// Built on the default scheme of WordPress, so new screens keep working; assets/admin.css changes the colours, letter and corners
add_action('admin_init', function () {
	wp_admin_css_color('liam', 'Liam Camps', admin_url('css/colors/modern/colors.min.css'), ['#3d0717', '#7d1735', '#ffb8cc', '#ff4f22'], ['base' => '#ffe0e8', 'focus' => '#ffb8cc', 'current' => '#3d0717']);
	// Switched on once for everyone who can edit; after that the choice in the profile counts
	$id = get_current_user_id();
	if ($id && current_user_can('edit_posts') && !get_user_meta($id, 'lc_scheme', true)) { update_user_meta($id, 'lc_scheme', 1); update_user_meta($id, 'admin_color', 'liam'); }
});
function lc_font_face() { return '@font-face{font-family:"Familjen Grotesk";font-weight:400 700;font-display:swap;src:url(' . esc_url(get_theme_file_uri('assets/fonts/familjen-grotesk-latin-wght-normal.woff2')) . ') format("woff2")}'; }
add_action('admin_enqueue_scripts', function () {
	if (get_user_option('admin_color') !== 'liam') return;
	wp_enqueue_style('liam-admin', get_theme_file_uri('assets/admin.css'), ['colors'], lc_v('assets/admin.css')); wp_add_inline_style('liam-admin', lc_font_face());
});
// The black bar while you look at your own site
add_action('wp_enqueue_scripts', function () {
	if (is_admin_bar_showing() && get_user_option('admin_color') === 'liam') wp_add_inline_style('admin-bar', '#wpadminbar,#wpadminbar .menupop .ab-sub-wrapper,#wpadminbar .ab-submenu{background:#3d0717}#wpadminbar .ab-top-menu>li:hover>.ab-item,#wpadminbar .ab-top-menu>li>.ab-item:focus,#wpadminbar .ab-submenu .ab-item:hover{background:#7d1735!important;color:#fff!important}');
}, 30);

/* ---------- Login page ---------- */
add_action('login_enqueue_scripts', function () {
	wp_enqueue_style('liam-login', get_theme_file_uri('assets/login.css'), ['login'], lc_v('assets/login.css')); wp_add_inline_style('liam-login', lc_font_face());
});
add_filter('login_headerurl', fn() => home_url('/'));
add_filter('login_headertext', fn() => get_bloginfo('name'));

/* ---------- Welcome on the Dashboard ---------- */
// With another colour scheme you keep the welcome of WordPress
add_action('load-index.php', function () { if (get_user_option('admin_color') === 'liam') { remove_action('welcome_panel', 'wp_welcome_panel'); add_action('welcome_panel', 'lc_hello'); } });
function lc_hello() {
	$home = (int) get_option('page_on_front');
	$go = array_filter([['Write an article', admin_url('post-new.php'), 'pencil-simple'], ['Add a lesson', admin_url('post-new.php?post_type=lesson'), 'chalkboard-teacher'], $home ? ['Change the homepage', get_edit_post_link($home), 'house-line'] : null, ['Look at the site', home_url('/'), 'eye']]);
	echo '<div class="lc-hello"><p class="lc-hello-word" lang="en">Hello</p><ul>';
	foreach ($go as [$t, $u, $i]) echo '<li><a href="' . esc_url($u) . '"><svg viewBox="0 0 256 256" aria-hidden="true">' . file_get_contents(get_theme_file_path("icons/$i.svg")) . '</svg>' . esc_html($t) . '</a></li>';
	echo '</ul></div>';
}
