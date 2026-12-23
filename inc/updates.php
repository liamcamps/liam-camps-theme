<?php
/* New versions come from GitHub. WordPress asks for them itself, because style.css has an "Update URI" on github.com.
   Every release has a small update.json (which version) and liam-camps.zip (the theme), made by .github/workflows/release.yml. */
defined('ABSPATH') || exit;

const LC_REPO = 'https://github.com/liamcamps/liam-camps-theme';
add_filter('update_themes_github.com', function ($update, $theme, $folder) {
	if (untrailingslashit($theme['UpdateURI'] ?? '') !== LC_REPO) return $update;
	$r = wp_remote_get(LC_REPO . '/releases/latest/download/update.json', ['timeout' => 8]);
	if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) return $update;
	$new = json_decode(wp_remote_retrieve_body($r), true); $v = $new['version'] ?? '';
	if (!is_string($v) || !preg_match('/^\d+(\.\d+)+$/', $v)) return $update;
	return ['theme' => $folder, 'version' => $v, 'url' => LC_REPO . "/releases/tag/v$v", 'package' => LC_REPO . "/releases/download/v$v/liam-camps.zip",
		'requires' => (string) ($new['requires'] ?? ''), 'requires_php' => (string) ($new['requires_php'] ?? '')];
}, 10, 3);
