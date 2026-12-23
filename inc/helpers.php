<?php
defined('ABSPATH') || exit;

/* ---------- Two languages, with the Polylang plugin ---------- */
const LC_KSES = ['a' => ['href' => [], 'target' => [], 'rel' => [], 'lang' => []], 'strong' => [], 'em' => [], 'br' => [], 'span' => ['lang' => []]];
function lc_poly() { return function_exists('pll_current_language') && function_exists('pll_languages_list') && count(pll_languages_list()) > 1; }
// The language of this page: en or nl. The editor sets it to the language of the lesson, article or page you have open
function lc_lang($set = null) {
	static $now = ''; if ($set) $now = $set;
	return $now ?: ((lc_poly() ? pll_current_language() : '') ?: 'en');
}
function lc_post_lang($id) { return (lc_poly() ? pll_get_post_language($id) : '') ?: 'en'; }
// The few fixed words of the theme itself
function lc_two($en, $nl) { return lc_lang() === 'nl' ? $nl : $en; }
function lc_t($a, $k) { return wp_kses((string) (lc_lang() === 'nl' && ($a[$k . 'Nl'] ?? '') !== '' ? $a[$k . 'Nl'] : $a[$k] ?? ''), LC_KSES); }
function lc_has($a, $k) { return trim($a[$k] ?? '') !== ''; }

/* ---------- Links ---------- */
// A link to a page of this site goes to that page in the language you are reading
function lc_url($u) {
	static $r = []; $u = trim((string) $u); if ($u === '') return '';
	$key = lc_lang() . $u; if (isset($r[$key])) return $r[$key];
	if ($u === '/') $u = lc_home();
	elseif ($u[0] !== '#' && !lc_outside($u)) {
		$path = trim((string) wp_parse_url($u, PHP_URL_PATH), '/'); $base = trim((string) wp_parse_url(home_url(), PHP_URL_PATH), '/');
		if ($base && str_starts_with($path, "$base/")) $path = substr($path, strlen($base) + 1);
		$path = preg_replace('#^nl/#', '', $path); $page = $path ? get_page_by_path($path) : null;
		if (!$page && $path) $page = get_page_by_path(basename($path), OBJECT, str_starts_with($path, 'lessons/') ? 'lesson' : 'post');
		$tail = strpbrk($u, '?#') ?: '';
		if ($page) $u = get_permalink((lc_poly() ? pll_get_post($page->ID, lc_lang()) : 0) ?: $page) . $tail;
		elseif ($u[0] === '/') $u = home_url($u);
	}
	return $r[$key] = esc_url($u);
}
function lc_home() { return lc_poly() ? pll_home_url(lc_lang()) : home_url('/'); }
function lc_outside($u) { $h = wp_parse_url($u, PHP_URL_HOST); return $h && $h !== wp_parse_url(home_url(), PHP_URL_HOST); }
function lc_target($u) { return lc_outside($u) ? ' target="_blank" rel="noopener"' : ''; }
// The page that holds the list of lessons or articles
function lc_list_url($type) {
	static $r = []; $k = $type . lc_lang(); if (isset($r[$k])) return $r[$k];
	$block = $type === 'lesson' ? 'lc/lesson-list' : 'lc/article-list';
	foreach (get_pages(lc_poly() ? ['lang' => ''] : []) as $p) if (has_block($block, $p) && (!lc_poly() || lc_post_lang($p->ID) === lc_lang())) return $r[$k] = get_permalink($p);
	return $r[$k] = lc_home();
}
function lc_privacy_url() {
	$id = (int) get_option('wp_page_for_privacy_policy'); if (!$id) return '';
	$id = (lc_poly() ? pll_get_post($id, lc_lang()) : 0) ?: $id;
	return get_post_status($id) === 'publish' ? get_permalink($id) : '';
}
// This page in the other language. Not translated yet? Then the list it belongs to, or the homepage
function lc_other($lang) {
	static $r = []; if (isset($r[$lang])) return $r[$lang];
	$all = pll_the_languages(['raw' => 1, 'hide_if_empty' => 0]); $x = $all[$lang] ?? null;
	if ($x && empty($x['no_translation'])) return $r[$lang] = $x['url'];
	if (is_singular(['lesson', 'post'])) { $was = lc_lang(); lc_lang($lang); $u = lc_list_url(get_post_type()); lc_lang($was); return $r[$lang] = $u; }
	return $r[$lang] = pll_home_url($lang);
}

/* ---------- Icons ---------- */
// Every icon has its own small movement when you point at it or at the link it belongs to
function lc_icon($i, $class = 'size-8') {
	static $files = [];
	$i = preg_replace('/[^a-z0-9-]/', '', (string) $i);
	$files[$i] ??= is_file($f = get_theme_file_path("icons/$i.svg")) ? file_get_contents($f) : '';
	if (!$files[$i]) return '';
	$moves = ['drive' => 'hover:animate-drive group-hover:animate-drive', 'turn' => 'hover:animate-turn group-hover:animate-turn', 'shake' => 'hover:animate-shake group-hover:animate-shake', 'swing' => 'hover:animate-swing group-hover:animate-swing', 'pop' => 'hover:animate-pop group-hover:animate-pop', 'look' => 'hover:animate-look group-hover:animate-look', 'parts' => 'hover:parts group-hover:parts'];
	$which = [
		'car-profile' => 'drive', 'car' => 'drive', 'car-simple' => 'drive', 'jeep' => 'drive', 'van' => 'drive', 'truck' => 'drive', 'bus' => 'drive', 'motorcycle' => 'drive', 'bicycle' => 'drive', 'scooter' => 'drive', 'train' => 'drive', 'tractor' => 'drive', 'paper-plane-tilt' => 'drive', 'rocket-launch' => 'drive',
		'wrench' => 'turn', 'gear' => 'turn', 'gear-six' => 'turn', 'gear-fine' => 'turn', 'screwdriver' => 'turn', 'hammer' => 'turn', 'key' => 'turn', 'steering-wheel' => 'turn', 'tire' => 'turn', 'fan' => 'turn', 'nut' => 'turn',
		'engine' => 'shake', 'warning' => 'shake', 'warning-circle' => 'shake', 'alarm' => 'shake', 'bell-ringing' => 'shake', 'car-battery' => 'shake',
		'flask' => 'parts', 'gauge' => 'parts',
		'ear' => 'swing', 'tag' => 'swing', 'lightbulb' => 'swing', 'microphone' => 'swing', 'bell' => 'swing', 'hand-waving' => 'swing', 'test-tube' => 'swing', 'flag' => 'swing', 'thermometer' => 'swing',
		'magnifying-glass' => 'look', 'users' => 'look', 'microscope' => 'look', 'binoculars' => 'look', 'eyeglasses' => 'look', 'eyes' => 'look'];
	return '<svg viewBox="0 0 256 256" class="flex-none overflow-visible fill-current ' . $moves[$which[$i] ?? 'pop'] . ' ' . $class . '" aria-hidden="true">' . $files[$i] . '</svg>';
}

/* ---------- Colours that never repeat ---------- */
// Gives every section the colour it likes best, unless its neighbour has that one already.
// $list holds what each section wants: 'hero', or [favourite, chosen by hand]. The footer is always burgundy.
// assets/editor.js has the same calculation, so the editor shows the same colours.
function lc_colours($list, $last = 'field') {
	$all = ['paper' => 1, 'pink' => 1.1, 'field' => 1.4, 'flame' => 3]; $n = count($list); $best = [];
	for ($i = $n - 1; $i >= 0; $i--) {
		$hero = $list[$i] === 'hero';
		foreach ($hero ? ['hero' => 0] : $all as $c => $cost) {
			$price = $hero ? 0 : (($list[$i][1] ? $c === $list[$i][1] : $c === $list[$i][0]) ? 0 : $cost + ($list[$i][1] ? 20 : 0));
			$rest = INF; $pick = null;
			if ($i === $n - 1) $rest = lc_clash($c, $last) ? 90 : 0;
			else foreach ($best[$i + 1] as $d => $x) { $y = $x[0] + (lc_clash($c, $d) ? 90 : 0); if ($y < $rest) { $rest = $y; $pick = $d; } }
			$best[$i][$c] = [$price + $rest, $pick];
		}
	}
	$out = []; $c = null;
	for ($i = 0; $i < $n; $i++) {
		if ($i === 0) { $min = INF; foreach ($best[0] as $k => $x) if ($x[0] < $min) { $min = $x[0]; $c = $k; } }
		else $c = $best[$i - 1][$c][1];
		$out[] = $c;
	}
	return $out;
}
// The opening is pink and burgundy, so neither may touch it
function lc_clash($a, $b) { return $a === $b || ($a === 'hero' && in_array($b, ['pink', 'field'], true)) || ($b === 'hero' && in_array($a, ['pink', 'field'], true)); }

/* ---------- Lessons and articles ---------- */
// Reads the filled-in boxes of a lesson or article
function lc_data($post) {
	static $r = []; $post = get_post($post); if (isset($r[$post->ID])) return $r[$post->ID];
	$d = ['id' => $post->ID, 'url' => get_permalink($post), 'title' => $post->post_title, 'icon' => $post->post_type === 'lesson' ? 'chalkboard-teacher' : 'article', 'text' => wp_trim_words(wp_strip_all_tags(strip_shortcodes(excerpt_remove_blocks($post->post_content))), 24), 'steps' => []];
	foreach (parse_blocks($post->post_content) as $b) {
		$n = substr((string) $b['blockName'], 3);
		if (!in_array($n, ['lesson-info', 'lesson-plan', 'article-info'], true)) continue;
		$a = $b['attrs'];
		foreach (lc_attributes(lc_schema()[$n]) as $k => $x) $a[$k] ??= $x['default'];
		$d = array_merge($d, $a);
	}
	if (trim($d['title']) === '') $d['title'] = $post->post_title;
	if (!empty($d['aim'])) { $d['text'] = $d['aim']; }
	return $r[$post->ID] = $d;
}
function lc_items($type) {
	static $r = [];
	return $r[$type . lc_lang()] ??= get_posts((lc_poly() ? ['lang' => lc_lang()] : []) + ['post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => ['date' => 'DESC', 'ID' => 'ASC'], 'has_password' => false]);
}
function lc_date($post) {
	$nl = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
	$en = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
	$d = get_post_datetime($post) ?: current_datetime(); $m = $d->format('n') - 1; $j = $d->format('j'); $y = $d->format('Y');
	return '<time datetime="' . $d->format('Y-m-d') . '">' . lc_two("$j {$en[$m]} $y", "$j {$nl[$m]} $y") . '</time>';
}
