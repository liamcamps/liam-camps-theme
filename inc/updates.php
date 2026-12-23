<?php
/* New versions come straight from GitHub. WordPress asks for them itself, because style.css has an "Update URI" on github.com.
   A higher Version in style.css on the main branch is a new version. */
defined('ABSPATH') || exit;

const LC_REPO = 'liamcamps/liam-camps-theme';
add_filter('update_themes_github.com', function ($update, $theme, $folder) {
	if (untrailingslashit($theme['UpdateURI'] ?? '') !== 'https://github.com/' . LC_REPO) return $update;
	$r = wp_remote_get('https://raw.githubusercontent.com/' . LC_REPO . '/main/style.css', ['timeout' => 8]);
	if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) return $update;
	$css = wp_remote_retrieve_body($r);
	$field = fn($k) => preg_match('/^' . $k . ':\s*([\d.]+)\s*$/m', $css, $m) ? $m[1] : '';
	if ($field('Version') === '') return $update;
	return ['theme' => $folder, 'version' => $field('Version'), 'url' => 'https://github.com/' . LC_REPO . '/commits/main', 'package' => 'https://github.com/' . LC_REPO . '/archive/refs/heads/main.zip',
		'requires' => $field('Requires at least'), 'requires_php' => $field('Requires PHP')];
}, 10, 3);

// GitHub calls the folder in its zip "liam-camps-theme-main". WordPress needs the name the theme already has
add_filter('upgrader_source_selection', function ($source, $remote) {
	global $wp_filesystem;
	if (is_wp_error($source) || !$wp_filesystem || !str_contains((string) $wp_filesystem->get_contents(trailingslashit($source) . 'style.css'), 'Update URI: https://github.com/' . LC_REPO)) return $source;
	$to = trailingslashit($remote) . get_template() . '/';
	if (trailingslashit($source) === $to) return $source;
	return $wp_filesystem->move(untrailingslashit($source), untrailingslashit($to), true) ? $to : new WP_Error('lc_folder', 'The new version could not be put in place.');
}, 10, 2);
