<?php
/* What every block looks like on the site. The classes are Tailwind; src/theme.css holds the colours. */
defined('ABSPATH') || exit;

const LC_H = 'font-bold tracking-tight text-balance';
const LC_H2 = 'text-4xl md:text-5xl leading-none font-bold tracking-tight text-balance';
const LC_H3 = 'text-2xl lg:text-3xl leading-tight font-bold tracking-tight text-balance';
const LC_LEAD = 'text-xl md:text-2xl leading-normal max-w-xl mt-6';
const LC_LINK = 'underline underline-offset-4';
const LC_COLS = 'grid gap-x-8 md:gap-x-12 lg:gap-x-16 gap-y-14 md:grid-cols-2';
// Colour of a timeline block: the skill students practise in it
const LC_SKILLS = [
	'listen' => ['ear', 'Listening', 'Luisteren', 'bg-pink text-wine [--i2:#fff]'],
	'speak' => ['chats-circle', 'Speaking', 'Spreken', 'bg-berry text-white [--i2:var(--color-flame)]'],
	'read' => ['book-open-text', 'Reading', 'Lezen', 'bg-night text-white [--i2:var(--color-flame)]'],
	'write' => ['pencil-simple', 'Writing', 'Schrijven', 'bg-flame text-wine [--i2:#ffb8cc]'],
];
function lc_quiet() { return is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || is_admin(); }

/* ---------- Menu ---------- */
function lc_menu_items() {
	static $r; if ($r !== null) return $r;
	$t = get_block_template(get_stylesheet() . '//header', 'wp_template_part');
	$find = function ($blocks) use (&$find) { foreach ($blocks as $b) { if ($b['blockName'] === 'lc/menu') return $b['attrs']['items'] ?? []; if ($x = $find($b['innerBlocks'])) return $x; } return []; };
	return $r = $t ? $find(parse_blocks($t->content)) : [];
}
function lc_is_current($url) {
	$here = is_singular('lesson') ? lc_list_url('lesson') : (is_singular('post') ? lc_list_url('post') : (is_page() ? get_permalink() : ''));
	return $here && untrailingslashit($here) === untrailingslashit($url);
}
function lc_logo() { static $s; return $s ??= file_get_contents(get_theme_file_path('assets/logo.svg')); }
function lc_home_link() { return '<a href="' . esc_url(lc_home()) . '" aria-label="' . esc_attr(get_bloginfo('name')) . '" class="group/logo mr-auto flex h-11 items-center">' . lc_logo() . '</a>'; }
// EN | NL. Each goes to this page in that language
function lc_switch($class, $size) {
	if (!lc_poly()) return ''; $h = '';
	foreach (['en' => 'English', 'nl' => 'Nederlands'] as $l => $name) $h .= '<a href="' . esc_url(lc_other($l)) . "\" data-l=\"$l\" lang=\"$l\" hreflang=\"$l\" aria-label=\"" . strtoupper($l) . ", $name\"" . ($l === lc_lang() ? ' aria-current="true"' : '') . " class=\"relative grid $size place-content-center text-t aria-[current]:text-f\">" . strtoupper($l) . '</a>';
	return '<div data-lang role="group" aria-label="Language / Taal" class="relative border-2 border-t ' . $class . '"><span data-thumb class="absolute inset-y-0 w-1/2 bg-t ' . (lc_lang() === 'nl' ? 'left-1/2' : 'left-0') . '"></span>' . $h . '</div>';
}
// A copy of the bar sits in every section, cut off at its edges. Screen readers and the Tab key use only the first one
function lc_bar($again = false) {
	static $bar, $i = 0; if (lc_quiet() && !$again) return '';
	if (!$bar) {
		$links = '';
		foreach (lc_menu_items() as $l) { $u = lc_url($l['url'] ?? ''); $links .= '<a href="' . $u . '"' . lc_target($u) . (lc_is_current($u) ? ' aria-current="page"' : '') . ' class="flex h-11 items-center gap-1 decoration-2 underline-offset-4 hover:underline aria-[current]:underline">' . lc_t($l, 'label') . lc_away($u, 'size-4') . '</a>'; }
		$bar = '<div class="gutter pointer-events-auto fixed inset-x-0 top-(--adm) h-(--bar) bg-f text-t"><div class="mx-auto flex h-full max-w-7xl items-center gap-5">' . lc_home_link()
			. '<nav aria-label="Main" class="hidden gap-4 text-base md:flex">' . $links . '</nav>'
			. lc_switch('hidden text-sm font-medium md:flex', 'h-10 w-11')
			. '<button type="button" data-open aria-haspopup="dialog" aria-label="' . lc_two('Open menu', 'Menu openen') . '" class="grid size-13 place-content-center gap-1.75 rounded-full bg-dot md:hidden"><span class="h-0.75 w-6 bg-white"></span><span class="h-0.75 w-6 bg-white"></span></button></div></div>';
	}
	$first = !$i++;
	return '<div data-clip' . ($first ? '' : ' aria-hidden="true"') . ' class="pointer-events-none absolute inset-0 z-10 [clip-path:inset(0)]">' . ($first ? $bar : str_replace(['<a ', '<button '], ['<a tabindex="-1" ', '<button tabindex="-1" '], $bar)) . '</div>';
}

// Links that leave this site open in a new tab. The arrow shows that before you click; screen readers hear it
function lc_away($url, $class) { return lc_outside($url) ? lc_icon('arrow-square-out', $class . ' [--i2:transparent]') . '<span class="sr-only"> (' . lc_two('opens in a new tab', 'opent in een nieuw tabblad') . ')</span>' : ''; }

/* ---------- Pieces ---------- */
function lc_btn($a, $space = 'mt-9', $text = null, $url = null) {
	$url = lc_url($url ?? $a['url'] ?? ''); $text ??= lc_t($a, 'btn');
	if ($text === '' || $url === '') return '';
	$l = $text . lc_away($url, 'size-6');
	return '<a href="' . $url . '"' . lc_target($url) . " class=\"cta $space\"><span>$l</span><span aria-hidden=\"true\">$l</span></a>";
}
function lc_band($a, $html, $o = []) {
	$tone = $a['autoTone'] ?? '' ?: ($a['color'] ?? '' ?: $o['tone'] ?? 'paper');
	if (!in_array($tone, ['pink', 'paper', 'flame', 'field'], true)) $tone = 'paper';
	$first = !empty($a['autoFirst']);
	$pad = !empty($o['head']) ? ($first ? 'pt-22 pb-10 lg:pb-12' : 'pt-12 pb-10 lg:pb-12') : ($first ? 'pt-26 pb-12 md:pt-30 lg:pb-20' : ($o['pad'] ?? 'pt-12 pb-12 md:pt-16 lg:pb-20'));
	return '<section data-block class="gutter relative tone-' . $tone . ' ' . $pad . ' ' . ($o['class'] ?? '') . '"' . (isset($o['id']) ? ' id="' . $o['id'] . '"' : '') . '>' . lc_bar() . '<div class="mx-auto max-w-7xl">' . $html . '</div></section>';
}
function lc_h2($a, $class = 'mb-8 lg:mb-12') { return lc_has($a, 'title') ? '<h2 class="' . LC_H2 . " $class\">" . lc_t($a, 'title') . '</h2>' : ''; }
function lc_lead($a, $k = 'text') { return lc_has($a, $k) ? '<p class="' . LC_LEAD . '">' . lc_t($a, $k) . '</p>' : ''; }
function lc_h3($icon, $text) { return '<h2 class="mb-5 flex items-center gap-3 ' . LC_H3 . '">' . lc_icon($icon) . $text . '</h2>'; }
function lc_head($a, $tone, $intro, $icon, $back = null) {
	return lc_band($a, '<div class="grid items-center gap-x-8 md:gap-x-12 lg:gap-x-20 gap-y-5 sm:grid-cols-[1fr_auto]"><div>' . ($back ? '<a class="mb-2.5 inline-flex min-h-11 items-center ' . LC_LINK . '" href="' . esc_url($back[0]) . "\">$back[1]</a>" : '')
		. '<h1 class="max-w-3xl text-4xl sm:text-5xl lg:text-6xl leading-none outline-none ' . LC_H . '">' . lc_t($a, 'title') . '</h1>' . $intro . '</div><span id="lc-head" class="max-sm:-order-1">' . lc_icon($icon, 'head-icon -ml-2 size-20 sm:ml-0 sm:size-32 lg:size-44') . '</span></div>', ['head' => true, 'tone' => $tone]);
}
// Lesson timeline: as long as the minutes, stacked on small screens and side by side on wide ones.
// The blocks slide in one by one (longer blocks take a little longer), with a pause of 0.15 seconds in between
function lc_time($steps, $names = true) {
	$at = 0; $h = '<ul data-time data-wait class="group/time flex gap-0.5 text-wine">';
	foreach ($steps as $p) {
		$m = max(1, (int) ($p['min'] ?? 10)); $k = LC_SKILLS[$p['skill'] ?? 'speak'] ?? LC_SKILLS['speak'];
		$len = 120 + $m * 10;
		$h .= "<li style=\"--m:$m;--at:{$at}ms;--len:{$len}ms\" class=\"group flex-[var(--m)_1_0] [clip-path:inset(0)] transition-[clip-path] delay-(--at) duration-(--len) ease-out group-data-wait/time:transition-none group-data-wait/time:[clip-path:inset(0_100%_0_0)] px-2 py-3 leading-tight lg:px-3 $k[3]\"><b class=\"block text-base lg:text-2xl leading-tight\">$m<span class=\"max-lg:sr-only\"> min</span></b>"
			. ($names ? '<span class="max-lg:sr-only block min-h-12 lg:mt-1">' . lc_t($p, 'title') . '</span>' . lc_icon($p['icon'] ?? 'chats-circle', 'mt-3 size-9 max-lg:hidden') : '') . '</li>';
		$at += $len + 150;
	}
	return $h . '</ul>';
}
function lc_legend($keys, $space = 'mt-4') {
	$h = ''; foreach (LC_SKILLS as $k => $s) if (in_array($k, $keys, true)) $h .= "<li class=\"flex items-center gap-2\"><span class=\"size-4 $s[3]\"></span>" . lc_two($s[1], $s[2]) . '</li>';
	return "<ul class=\"$space flex flex-wrap gap-x-5 gap-y-1.5 text-base\">$h</ul>";
}
// $top: the list starts right under the page title, so its titles are second-level headings and the first has no line above it
function lc_post_rows($posts, $top = false) {
	$h = ''; $n = $top ? 'h2' : 'h3';
	foreach ($posts as $i => $p) { $d = lc_data($p);
		$h .= '<li><a href="' . esc_url($d['url']) . '" class="group grid grid-cols-[auto_1fr] items-start gap-x-4 gap-y-2 ' . ($i || !$top ? 'border-t-3 border-current py-6' : 'pb-6') . ' sm:grid-cols-[auto_1fr_auto] sm:items-center sm:gap-x-6">' . lc_icon($d['icon'], 'size-13 sm:size-18') . "<div><$n class=\"mb-1.5 text-2xl lg:text-3xl leading-tight font-bold tracking-tight decoration-2 underline-offset-4 group-hover:underline\">" . lc_t($d, 'title') . "</$n>" . lc_t($d, 'text') . '</div>'
			. ($p->post_type === 'post' ? '<span class="col-start-2 text-base whitespace-nowrap sm:col-start-3">' . lc_date($p) . '</span>' : '') . '</a></li>'; }
	return "<ul>$h</ul>";
}
function lc_pager($at, $last, $look = 'border-current') {
	if ($last < 2) return '';
	$to = fn($p) => esc_url($p > 1 ? add_query_arg('list', $p) : remove_query_arg('list'));
	$step = fn($p, $en, $nl) => '<a href="' . $to($p) . '" class="inline-flex min-h-12 items-center font-bold ' . LC_LINK . ' decoration-2">' . lc_two($en, $nl) . '</a>';
	$h = '';
	for ($p = 1; $p <= $last; $p++) $h .= '<li><a href="' . $to($p) . "\" aria-label=\"" . lc_two('Page', 'Pagina') . " $p\"" . ($p === $at ? ' aria-current="page"' : '') . " class=\"grid size-12 place-content-center text-2xl font-bold decoration-4 underline-offset-8 hover:underline aria-[current]:underline\">$p</a></li>";
	return "<nav aria-label=\"" . lc_two('Pages', 'Pagina’s') . "\" class=\"$look flex flex-wrap items-center justify-between gap-x-6 border-t-3 pt-6\"><ol class=\"-ml-4 flex flex-wrap\">$h</ol><div class=\"flex gap-6\">" . ($at > 1 ? $step($at - 1, 'Previous', 'Vorige') : '') . ($at < $last ? $step($at + 1, 'Next', 'Volgende') : '') . '</div></nav>';
}
function lc_page_of($list, $per) {
	$per = max(1, (int) $per); $last = max(1, (int) ceil(count($list) / $per)); $at = min($last, max(1, (int) ($_GET['list'] ?? 1)));
	return [array_slice($list, ($at - 1) * $per, $per), $at, $last];
}
function lc_empty($en, $nl) { return '<p class="text-xl">' . lc_two($en, $nl) . '</p>'; }

/* ---------- The blocks ---------- */
function lc_render($name, $a, $inner = '') {
	$f = 'lc_block_' . str_replace('-', '_', $name);
	return $f($a, $inner);
}
// The large word whose letters rise one after the other
function lc_word($word, $size = 'text-hero md:text-hero-wide') {
	$rise = '';
	foreach (mb_str_split($word) as $i => $c) $rise .= '<span data-rise class="animate-rise whitespace-pre" style="animation-delay:' . $i * .07 . 's">' . esc_html($c) . '</span>';
	return '<h1 lang="en" class="-ml-1 leading-none font-bold tracking-tighter outline-none ' . $size . '"' . (mb_strlen($word) > 5 ? ' style="font-size:min(' . round(195 / mb_strlen($word), 1) . 'vw,' . round(1250 / mb_strlen($word)) . 'px)"' : '') . '><span class="sr-only">' . esc_html($word) . '</span><span aria-hidden="true" class="flex overflow-y-clip">' . $rise . '</span></h1>';
}
function lc_portrait($photo, $class) {
	$in = $photo ? '<img src="' . esc_url($photo) . '" alt="' . esc_attr(get_bloginfo('name')) . '" class="absolute inset-0 size-full object-cover">' : file_get_contents(get_theme_file_path('assets/portrait.svg'));
	return '<div data-portrait class="relative cursor-pointer overflow-hidden rounded-t-full bg-flame portrait ' . $class . '">' . $in . '</div>';
}
function lc_block_hero($a) {
	return '<div data-hero class="grid md:min-h-140 xl:min-h-160 2xl:min-h-190 md:grid-cols-[55fr_45fr] md:supports-[width:round(down,1%,1px)]:grid-cols-[round(down,55%,1px)_minmax(0,1fr)]">
	<section data-block class="tone-pink relative flex flex-col items-start justify-center px-(--pad) pt-24 pb-11 md:pr-6 md:pb-10 md:pl-(--edge)">' . lc_bar() . lc_word($a['hello'] !== '' ? $a['hello'] : 'Hello')
		. (lc_has($a, 'text') ? '<p class="mt-5 lg:mt-8 max-w-xl text-xl md:text-2xl lg:text-3xl leading-snug text-balance">' . lc_t($a, 'text') . '</p>' : '') . lc_btn($a, 'mt-8') . '</section>
	<div data-block class="' . (($a['autoTone'] ?? '') === 'last' ? 'tone-paper' : 'tone-field') . ' relative flex justify-center px-6 pt-11 md:pt-24 md:max-xl:tone-pink">' . lc_bar() . lc_portrait($a['photo'], 'aspect-4/5 w-3/4 max-w-96 md:aspect-auto md:w-5/6 md:max-w-md xl:w-2/3') . '</div></div>';
}
// Page not found. The arch is empty at first; then he looks over the edge, searching for the page
function lc_block_lost($a) {
	$finger = fn($x) => '<rect x="' . $x . '" y="0" width="15" height="34" rx="7.5"/>';
	$hand = fn($class) => '<svg viewBox="0 0 66 34" aria-hidden="true" class="absolute bottom-0 w-[14%] translate-y-[25%] ' . $class . '">' . $finger(0) . $finger(17) . $finger(34) . $finger(51) . '</svg>';
	return '<div data-hero class="grid min-h-[calc(100svh-var(--adm))] grid-rows-[auto_1fr] md:grid-cols-[55fr_45fr] md:grid-rows-1 md:supports-[width:round(down,1%,1px)]:grid-cols-[round(down,55%,1px)_minmax(0,1fr)]">
	<section data-block class="tone-pink relative flex flex-col items-start justify-center px-(--pad) pt-22 pb-10 md:py-24 md:pr-6 md:pl-(--edge)">' . lc_bar() . lc_word($a['word'] !== '' ? $a['word'] : 'Lost', 'text-soon md:text-soon-wide')
		. (lc_has($a, 'text') ? '<p class="mt-5 lg:mt-8 max-w-xl text-xl md:text-2xl lg:text-3xl leading-snug text-balance">' . lc_t($a, 'text') . '</p>' : '') . '<div class="mt-8 flex flex-wrap items-center gap-x-7 gap-y-3">' . lc_btn($a, '') . (lc_has($a, 'more') && $a['moreUrl'] ? '<a class="inline-flex min-h-12 items-center text-xl ' . LC_LINK . '" href="' . lc_url($a['moreUrl']) . '">' . lc_t($a, 'more') . '</a>' : '') . '</div></section>
	<div data-block class="tone-paper relative flex justify-center px-6 pt-10 md:pt-28 md:max-xl:tone-pink">' . lc_bar() . '<div data-portrait class="relative min-h-56 w-3/4 max-w-80 overflow-hidden rounded-t-full bg-flame md:w-5/6 md:max-w-lg xl:w-3/4"><div class="absolute inset-x-0 top-full -translate-y-[47%] animate-peek [&_svg]:block [&_svg]:h-auto [&_svg]:w-full">' . file_get_contents(get_theme_file_path('assets/portrait.svg')) . '</div>' . $hand('left-[4%] animate-grip fill-[#ffb8cc]') . $hand('right-[4%] animate-grip fill-[#ee86a3]') . '</div></div></div>';
}
// The coming soon page: the opening of the site, filling the whole screen. No menu, only the logo and the languages
function lc_block_soon($a) {
	$bar = fn($again) => lc_quiet() ? '' : '<div data-clip' . ($again ? ' aria-hidden="true"' : '') . ' class="pointer-events-none absolute inset-0 z-10 [clip-path:inset(0)]"><div class="gutter pointer-events-auto fixed inset-x-0 top-(--adm) h-(--bar) bg-f text-t"><div class="mx-auto flex h-full max-w-7xl items-center gap-5">' . lc_home_link() . lc_switch('flex text-sm font-medium', 'h-10 w-11') . '</div></div></div>';
	return '<div class="grid min-h-[calc(100svh-var(--adm))] grid-rows-[auto_1fr] md:grid-cols-[55fr_45fr] md:grid-rows-1 md:supports-[width:round(down,1%,1px)]:grid-cols-[round(down,55%,1px)_minmax(0,1fr)]">
	<section data-block class="tone-pink relative flex flex-col items-start justify-center px-(--pad) pt-22 pb-10 md:py-24 md:pr-6 md:pl-(--edge)">' . $bar(false) . lc_word($a['word'] !== '' ? $a['word'] : 'Soon', 'text-soon md:text-soon-wide')
		. (lc_has($a, 'text') ? '<p class="mt-4 lg:mt-8 max-w-xl text-xl md:text-2xl lg:text-3xl leading-snug text-balance">' . lc_t($a, 'text') . '</p>' : '') . lc_btn($a, 'mt-7 lg:mt-9') . '</section>
	<div data-block class="tone-field relative flex justify-center px-6 pt-10 md:pt-28">' . $bar(true) . lc_portrait($a['photo'], 'min-h-64 w-3/4 max-w-80 md:w-5/6 md:max-w-lg xl:w-3/4') . '</div></div>';
}
function lc_block_page_header($a) { return lc_head($a, 'pink', lc_lead($a) . (lc_has($a, 'note') ? '<p class="mt-5 max-w-xl text-base">' . lc_t($a, 'note') . '</p>' : ''), $a['icon']); }
function lc_block_statement($a) {
	return lc_band($a, (lc_has($a, 'title') ? '<h2 class="mb-4 text-xl md:text-3xl leading-tight ' . LC_H . '">' . lc_t($a, 'title') . '</h2>' : '') . '<p class="max-w-5xl text-4xl sm:text-5xl lg:text-7xl leading-none font-bold tracking-tighter text-balance">' . lc_t($a, 'big') . '</p>'
		. (lc_has($a, 'text') ? '<p class="mt-6 max-w-xl text-xl">' . lc_t($a, 'text') . '</p>' : '') . lc_btn($a));
}
function lc_block_lesson_cards($a) {
	$h = '';
	foreach (array_slice(lc_items('lesson'), 0, max(1, (int) $a['count'])) as $x) { $d = lc_data($x); $skills = '';
		// The reading at the start is the same in every lesson, so it doesn't count as a skill of this one
		$steps = $d['steps']; if ($steps && ($steps[0]['skill'] ?? '') === 'read') array_shift($steps);
		$own = array_column($steps, 'skill');
		foreach (LC_SKILLS as $k => $s) if (in_array($k, $own, true)) $skills .= '<span class="inline-flex items-center gap-1.5 text-base font-bold">' . lc_icon($s[0], 'size-6') . lc_two($s[1], $s[2]) . '</span>';
		$h .= '<a href="' . esc_url($d['url']) . '" class="card group grid gap-y-3.5 px-5 py-6 md:row-span-3 md:grid-rows-subgrid xl:px-6 xl:pt-7 xl:pb-6"><span class="flex items-center gap-3">' . lc_icon($d['icon'], 'size-13') . '<span><h3 class="text-xl leading-tight font-bold tracking-tight text-balance">' . lc_t($d, 'title') . '</h3><small class="text-base">' . lc_t($d, 'group') . '</small></span></span><p class="text-pretty">' . lc_t($d, 'text') . '</p><span class="flex flex-wrap content-start gap-x-3 gap-y-1.5">' . $skills . '</span></a>'; }
	return lc_band($a, lc_h2($a) . ($h ? "<div class=\"grid gap-3 md:grid-cols-3 xl:gap-x-5 md:gap-y-3 xl:gap-y-5\">$h</div>" : lc_empty('The first lessons are on their way.', 'De eerste lessen komen eraan.')) . lc_btn($a), ['tone' => 'pink']);
}
function lc_block_grammar($a) {
	$verbs = array_values(array_filter(array_map(fn($l) => array_values(array_filter(array_map('trim', explode(',', $l)))), explode("\n", $a['verbs'])), fn($v) => count($v) === 3));
	$h = '';
	if ($verbs) { foreach (['text-v1', 'pl-8 lg:pl-12 text-v2', 'pl-16 lg:pl-24'] as $i => $c) $h .= "<span class=\"block overflow-clip pb-2.5 -mb-1.5 $c\"><span data-verb class=\"inline-block\">" . esc_html($verbs[0][$i]) . '</span></span>';
		$h = '<div class="w-64 md:w-80 lg:w-104 max-w-full text-6xl md:text-7xl lg:text-8xl"><div id="verbs" lang="en" data-verbs="' . esc_attr(wp_json_encode($verbs)) . "\" class=\"leading-none font-bold tracking-tighter\">$h</div></div>"; }
	return lc_band($a, '<div class="grid items-center gap-x-8 md:gap-x-12 lg:gap-x-20 gap-y-8 sm:grid-cols-[1fr_auto]"><div>' . lc_h2($a, '') . lc_lead($a) . lc_btn($a) . "</div>$h</div>", ['tone' => 'field', 'id' => 'grammar']);
}
function lc_block_latest($a) {
	$p = array_slice(lc_items('post'), 0, max(1, (int) $a['count']));
	return lc_band($a, lc_h2($a) . ($p ? lc_post_rows($p) : lc_empty('The first article is on its way.', 'Het eerste artikel komt eraan.')) . lc_btn($a));
}
function lc_block_beliefs($a) {
	$h = '';
	foreach ($a['items'] as $b) $h .= '<li class="border-t-3 border-current py-5 lg:py-8 first:border-t-0 first:pt-0 last:pb-0"><h2 class="text-2xl sm:text-4xl lg:text-5xl leading-tight ' . LC_H . '">' . lc_t($b, 'big') . '</h2>'
		. (lc_has($b, 'text') ? '<p class="mt-3.5 max-w-3xl text-xl leading-normal">' . lc_t($b, 'text') . (lc_has($b, 'link') && !empty($b['url']) ? ' <a class="' . LC_LINK . '" href="' . lc_url($b['url']) . '"' . lc_target($b['url']) . '>' . lc_t($b, 'link') . '</a>' : '') . '</p>' : '') . '</li>';
	return lc_band($a, "<ul>$h</ul>");
}
function lc_block_steps($a) {
	$h = '';
	foreach ($a['items'] as $s) $h .= '<div class="group flex flex-col gap-2.5">' . lc_icon($s['icon'] ?? 'ear', '-ml-2 size-18') . '<h3 class="' . LC_H3 . '">' . lc_t($s, 'title') . '</h3><p>' . lc_t($s, 'text') . '</p></div>';
	$cols = count($a['items']) % 3 ? 'lg:grid-cols-4' : 'lg:grid-cols-3';
	return lc_band($a, lc_h2($a, '') . lc_lead($a) . "<div class=\"mt-11 grid gap-x-6 lg:gap-x-10 gap-y-10 sm:grid-cols-2 $cols\">$h</div>" . lc_btn($a), ['tone' => 'pink']);
}
function lc_block_cv($a) {
	$h = '';
	foreach ($a['items'] as $p) { $rows = '';
		foreach ($p['rows'] ?? [] as $r) $rows .= '<li class="grid gap-x-5 gap-y-1 border-t border-line py-5 sm:grid-cols-4"><span>' . lc_t($r, 'when') . '</span><div class="sm:col-span-3">' . (lc_has($r, 'title') ? '<h3 class="mb-1 text-xl leading-snug font-bold">' . lc_t($r, 'title') . '</h3>' : '') . nl2br(lc_t($r, 'text')) . '</div></li>';
		$h .= '<div>' . lc_h3($p['icon'] ?? 'briefcase', lc_t($p, 'title')) . "<ul>$rows</ul></div>"; }
	return lc_band($a, '<div class="' . LC_COLS . "\">$h</div>");
}
function lc_block_talks($a) {
	$h = '';
	foreach ($a['items'] as $t) { $x = lc_t($t, 'title'); if (!empty($t['url'])) $x = '<a class="decoration-2 underline-offset-4 hover:underline" href="' . lc_url($t['url']) . '"' . lc_target($t['url']) . ">$x</a>";
		$h .= '<li class="border-t-3 border-current pt-5"><h3 class="mb-2.5 text-2xl lg:text-3xl leading-tight font-bold">' . $x . '</h3>' . lc_t($t, 'text') . '</li>'; }
	return lc_band($a, '<h2 class="flex items-center gap-3 ' . LC_H2 . ' mb-8 lg:mb-12">' . lc_icon($a['icon'], 'size-12') . '<span>' . lc_t($a, 'title') . '</span></h2><ul class="' . LC_COLS . "\">$h</ul>", ['tone' => 'pink']);
}
function lc_block_lesson_list($a) {
	[$list, $at, $last] = lc_page_of(lc_items('lesson'), $a['count']); $h = ''; $keys = [];
	foreach ($list as $x) { $d = lc_data($x); $keys = array_merge($keys, array_column($d['steps'], 'skill'));
		$h .= '<a href="' . esc_url($d['url']) . '" data-card class="group block border-t-3 border-line py-7 lg:py-9 last:pb-0 first:border-t-0 first:pt-0"><div class="mb-5 grid gap-x-12 gap-y-3 md:grid-cols-12"><div class="flex items-center gap-5 md:col-span-5">' . lc_icon($d['icon'], 'size-16 lg:size-20 text-rose') . '<div><h2 class="' . LC_H3 . ' decoration-2 underline-offset-4 group-hover:underline">' . lc_t($d, 'title') . '</h2><p class="mt-1">' . lc_t($d, 'group') . '</p></div></div><p class="max-w-xl self-center text-pretty md:col-span-7">' . lc_t($d, 'text') . '</p></div>' . lc_time($d['steps']) . '</a>'; }
	return lc_band($a, $h ? lc_legend($keys, 'mb-8 lg:mb-10') . "<div>$h</div>" . lc_pager($at, $last, 'mt-10 border-line') : lc_empty('The first lessons are on their way.', 'De eerste lessen komen eraan.'));
}
function lc_block_article_list($a) {
	[$list, $at, $last] = lc_page_of(lc_items('post'), $a['count']);
	return lc_band($a, $list ? lc_post_rows($list, true) . lc_pager($at, $last) : lc_empty('The first article is on its way.', 'Het eerste artikel komt eraan.'));
}
function lc_block_free($a, $inner) {
	return lc_band($a, "<div class=\"lc-text max-w-3xl text-xl leading-relaxed\">$inner</div>");
}
function lc_block_lesson_info($a) {
	$min = array_sum(array_map(fn($s) => (int) ($s['min'] ?? 0), get_the_ID() && get_post_type() === 'lesson' ? lc_data(get_the_ID())['steps'] : []));
	$line = lc_t($a, 'group'); if ($min) $line .= ($line ? ', ' : '') . "$min " . lc_two('minutes', 'minuten');
	return lc_head($a, 'pink', lc_lead($a, 'aim') . "<p class=\"mt-5\">$line</p>", $a['icon'], [lc_list_url('lesson'), lc_two('All lessons', 'Alle lessen')]);
}
function lc_block_lesson_plan($a) {
	$h = lc_has($a, 'why') ? '<h2 class="text-xl font-bold">' . lc_two('Why it works', 'Waarom het werkt') . '</h2><p class="mt-2 mb-10 max-w-4xl text-2xl lg:text-4xl leading-tight ' . LC_H . '">' . lc_t($a, 'why') . '</p>' : '';
	$h .= lc_time($a['steps'], false) . lc_legend(array_column($a['steps'], 'skill')) . '<ol class="mt-10 mb-12 lg:mb-16">';
	foreach ($a['steps'] as $p) $h .= '<li class="group grid grid-cols-[auto_1fr] gap-x-5 gap-y-2 border-t border-line py-5 md:grid-cols-12 md:items-center md:gap-x-6"><b class="row-span-2 w-20 self-start px-3 py-2 text-xl leading-tight md:row-span-1 md:col-span-1 md:w-auto md:self-center ' . (LC_SKILLS[$p['skill'] ?? 'speak'] ?? LC_SKILLS['speak'])[3] . '"><span class="text-2xl">' . (int) ($p['min'] ?? 10) . '</span> min</b><h3 class="flex items-center gap-3 text-2xl leading-tight font-bold tracking-tight md:col-span-5 lg:col-span-4">' . lc_icon($p['icon'] ?? 'chats-circle', 'size-10') . '<span>' . lc_t($p, 'title') . '</span></h3><p class="col-start-2 max-w-2xl text-pretty md:col-span-6 md:col-start-auto lg:col-span-7">' . lc_t($p, 'text') . '</p></li>';
	$h .= '</ol>'; $cols = ''; $li = '';
	foreach ($a['needs'] as $m) $li .= '<li class="border-t border-line py-3.5">' . lc_t($m, 'text') . '</li>';
	if ($li) $cols .= '<div>' . lc_h3('toolbox', lc_two('What I use', 'Wat ik gebruik')) . "<ul>$li</ul></div>";
	$li = ''; foreach ($a['phrases'] as $m) $li .= '<li class="border-t border-line py-3.5 text-xl leading-snug font-medium">' . lc_t($m, 'text') . '</li>';
	if ($li) $cols .= '<div>' . lc_h3('chats-circle', lc_two('Sentences to take away', 'Zinnen om mee te nemen')) . "<ul lang=\"en\">$li</ul></div>";
	return lc_band($a, $h . ($cols ? '<div class="' . LC_COLS . "\">$cols</div>" : ''));
}
function lc_block_article_info($a) {
	return lc_head($a, 'flame', lc_lead($a) . '<p class="mt-5">' . lc_date(get_the_ID()) . '</p>', $a['icon'], [lc_list_url('post'), lc_two('All blog posts', 'Alle blogberichten')]);
}
function lc_block_article_text($a, $inner) {
	return lc_band($a, "<article class=\"lc-text mx-auto max-w-2xl text-xl leading-relaxed\">$inner</article>");
}
function lc_block_example($a) {
	$h = '';
	foreach ($a['items'] as $e) $h .= '<li class="bg-tint text-ink px-5 py-3.5 text-lg"><strong lang="en" class="block text-xl">' . lc_t($e, 'big') . '</strong>' . lc_t($e, 'text') . '</li>';
	return "<ul class=\"my-7 space-y-1\">$h</ul>";
}
function lc_block_button($a) { $b = lc_btn($a, ''); return $b ? "<div class=\"mt-9\">$b</div>" : ''; }
function lc_block_icon($a) { return '<div class="group w-fit">' . lc_icon($a['icon'], ['s' => 'size-10', 'm' => 'size-18', 'l' => 'size-32', 'xl' => 'size-44'][$a['size']] ?? 'size-18') . '</div>'; }

/* ---------- Parts of the theme ---------- */
function lc_block_menu($a) {
	if (lc_quiet()) { $x = ''; foreach ($a['items'] as $l) $x .= '<span>' . lc_t($l, 'label') . '</span>'; return '<div class="gutter tone-pink flex flex-wrap items-center gap-5 py-4 text-base">' . lc_logo() . "$x</div>"; }
	$h = '';
	foreach ($a['items'] as $i => $l) { $u = lc_url($l['url'] ?? ''); $h .= '<a href="' . $u . '"' . lc_target($u) . (lc_is_current($u) ? ' aria-current="page"' : '') . ' class="group/link block flex-none overflow-hidden py-0.5 pr-3"><span style="--d:' . (.28 + $i * .06) . 's" class="block translate-y-full whitespace-nowrap pb-2 text-sheet leading-none font-bold tracking-tighter decoration-4 underline-offset-8 [text-decoration-skip-ink:none] transition-transform duration-250 group-data-open:translate-y-0 group-data-open:delay-(--d) group-data-open:duration-600 group-data-open:ease-out-soft group-aria-[current]/link:underline">' . lc_t($l, 'label') . lc_away($u, 'ml-[.12em] inline-block size-[.5em]') . '</span></a>'; }
	return '<div id="sheet" role="dialog" aria-modal="true" aria-label="Menu" inert class="group tone-flame gutter invisible fixed inset-x-0 top-(--adm) z-50 flex h-[calc(100dvh-var(--adm))] flex-col overflow-hidden [--at:calc(100%-var(--pad)-26px)_36px] [clip-path:circle(26px_at_var(--at))] transition-[clip-path,visibility] delay-[0s,.5s] duration-[.5s,0s] ease-in-out data-open:visible data-open:[clip-path:circle(calc(100vmax+45vmin)_at_var(--at))] data-open:delay-0 data-open:duration-[.8s,0s] data-open:ease-grow md:hidden">
	<svg viewBox="0 0 57.2 100" aria-hidden="true" class="absolute -right-14 -bottom-14 h-1/2 translate-x-16 translate-y-full rotate-24 fill-ember transition-transform duration-300 group-data-open:translate-x-0 group-data-open:translate-y-0 group-data-open:rotate-0 group-data-open:delay-200 group-data-open:duration-900 group-data-open:ease-out-soft"><path d="M0 100L0 98.2Q7.7 85.4 12.6 74.7Q17.5 64 20.5 55.4Q10.1 53 5 45.7Q0 38.4 0 28Q0 15.5 7.5 7.7Q14.9 0 28.6 0Q42.3 0 49.7 8.3Q57.1 16.7 57.1 33.3Q57.1 47.9 51.8 65.8Q46.4 83.6 37.5 100Z"/></svg>
	<div class="relative flex h-(--bar) flex-none items-center justify-between">' . lc_home_link() . '<button type="button" id="close" aria-label="' . lc_two('Close menu', 'Menu sluiten') . '" class="grid size-13 place-content-center gap-1.75 rounded-full bg-flame transition-colors duration-400 group-data-open:bg-wine"><span class="h-0.75 w-6 bg-white transition-transform duration-400 ease-grow group-data-open:translate-y-1.25 group-data-open:rotate-45"></span><span class="h-0.75 w-6 bg-white transition-transform duration-400 ease-grow group-data-open:-translate-y-1.25 group-data-open:-rotate-45"></span></button></div>
	<nav aria-label="Menu" class="relative flex flex-1 flex-col items-start justify-center overflow-y-auto short:grid short:grid-cols-2 short:content-center">' . $h . '</nav>' . lc_switch('mt-3 mb-6 flex w-fit flex-none font-bold opacity-0 transition-opacity duration-150 group-data-open:opacity-100 group-data-open:delay-700 group-data-open:duration-400', 'h-11 w-14') . '</div>';
}
function lc_block_footer($a) {
	$row = fn($icon, $html) => '<li class="flex items-center gap-3">' . lc_icon($icon, 'size-6 [--i2:transparent]') . $html . '</li>'; $c = '';
	if ($a['email']) $c .= $row('envelope-simple', '<a class="inline-flex min-h-11 items-center ' . LC_LINK . '" href="mailto:' . esc_attr(antispambot($a['email'])) . '">' . esc_html(antispambot($a['email'])) . '</a>');
	if ($a['linkedin']) $c .= $row('linkedin-logo', '<a class="inline-flex min-h-11 items-center ' . LC_LINK . '" href="' . esc_url($a['linkedin']) . '" target="_blank" rel="noopener">LinkedIn</a>');
	$map = '<li class="max-md:hidden"><a href="' . esc_url(lc_home()) . '" class="inline-flex min-h-11 items-center ' . LC_LINK . '">Home</a></li>';
	foreach (lc_menu_items() as $l) if (!str_starts_with($l['url'] ?? '', '#')) { $u = lc_url($l['url'] ?? ''); $map .= '<li class="max-md:hidden"><a href="' . $u . '"' . lc_target($u) . ' class="inline-flex min-h-11 items-center gap-1 ' . LC_LINK . '">' . lc_t($l, 'label') . lc_away($u, 'size-4') . '</a></li>'; }
	if ($u = lc_privacy_url()) $map .= '<li><a href="' . esc_url($u) . '" class="inline-flex min-h-11 items-center ' . LC_LINK . '">Privacy</a></li>';
	return '<div id="contact" data-block class="tone-field gutter relative pt-24 pb-12">' . lc_bar() . '<div class="mx-auto grid max-w-7xl items-start gap-x-8 lg:gap-x-12 gap-y-9 md:grid-cols-12"><h2 class="md:col-span-8 ' . LC_H2 . '"><span class="block">' . lc_t($a, 'title') . '</span> <span class="block">' . lc_t($a, 'text') . '</span></h2><ul class="space-y-2 text-xl md:col-span-4">' . $c . '</ul><ul class="flex gap-x-6 md:col-span-12">' . $map . '</ul></div></div>';
}
function lc_block_next($a) {
	$type = get_post_type() === 'lesson' ? 'lesson' : 'post'; $list = lc_items($type); $ids = wp_list_pluck($list, 'ID');
	if (lc_quiet()) return '<div class="gutter tone-pink py-6">The next lesson or article appears here.</div>';
	$i = array_search(get_the_ID(), $ids, true); if (count($list) < 2) return '';
	$d = lc_data($list[(($i === false ? -1 : $i) + 1) % count($list)]); $L = $type === 'lesson';
	return lc_band($a, '<div data-card class="flex flex-col items-start gap-5 sm:flex-row sm:items-center sm:justify-between sm:gap-10"><div><p>' . ($L ? lc_two('Next lesson', 'Volgende les') : lc_two('Read next', 'Lees hierna')) . '</p><h2 class="mt-1 flex items-center gap-4 text-2xl md:text-4xl leading-tight ' . LC_H . '">' . lc_icon($d['icon'], 'size-13 lg:size-16') . '<span>' . lc_t($d, 'title') . '</span></h2></div>'
		. lc_btn([], 'flex-none', $L ? lc_two('Open this lesson', 'Open deze les') : lc_two('Read this article', 'Lees dit artikel'), $d['url']) . '</div>', ['tone' => 'pink', 'pad' => 'pt-8 pb-8 lg:pt-10 lg:pb-10']);
}
function lc_block_results() {
	if (lc_quiet()) return '<div class="gutter tone-paper py-6">Search results and archives appear here.</div>';
	global $wp_query; $posts = array_filter($wp_query->posts, fn($p) => in_array($p->post_type, ['post', 'lesson', 'page'], true));
	$t = ['title' => is_search() ? lc_two('Search', 'Zoeken') . ': ' . esc_html(get_search_query(false)) : (is_home() ? 'Blog' : wp_strip_all_tags(get_the_archive_title()))];
	$links = get_the_posts_pagination(['mid_size' => 1]);
	return lc_head($t + ['autoFirst' => true], 'pink', '', 'magnifying-glass') . lc_band([], $posts ? lc_post_rows(array_values($posts), true) . "<div class=\"lc-text\">$links</div>" : lc_empty('Nothing here yet.', 'Hier staat nog niets.'));
}
