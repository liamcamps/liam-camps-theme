<?php
/* Every block of the site, and the boxes you fill in for it.
   Field types: t text, T longer text, S several lines, b text in both languages, B longer text in both languages (only in the menu, footer and coming soon page), i icon, n number, u link, o choice, m photo, l list.
   'tone' marks a full-width section; its value is the colour the section likes best. */
defined('ABSPATH') || exit;

function lc_schema() {
	static $s; if ($s) return $s;
	$btn = [['btn', 't', 'Button text', 'Leave empty for no button'], ['url', 'u', 'Button link']];
	$skills = ['read' => 'Reading', 'listen' => 'Listening', 'speak' => 'Speaking', 'write' => 'Writing'];
	$s = [
	/* ----- Sections for pages ----- */
	'hero' => ['Opening', 'The large greeting with the portrait', 'hand-waving', 'tone' => 'hero', 'fields' => [
		['hello', 't', 'Greeting', '', 'Hello'], ['text', 'T', 'Introduction'], ...$btn, ['photo', 'm', 'Own photo', 'Replaces the drawn portrait']]],
	'page-header' => ['Page title', 'Top of a page: title, introduction and a large icon', 'text-h-one', 'tone' => 'pink', 'fields' => [
		['title', 't', 'Title'], ['text', 'T', 'Introduction'], ['note', 'T', 'Extra line', 'Smaller text under the introduction'], ['icon', 'i', 'Icon', '', 'lightbulb']]],
	'statement' => ['Large sentence', 'One big sentence with a short explanation', 'quotes', 'tone' => 'paper', 'fields' => [
		['title', 't', 'Small heading'], ['big', 'T', 'Large sentence'], ['text', 'T', 'Explanation'], ...$btn]],
	'lesson-cards' => ['Lesson cards', 'Your newest lessons as cards. They fill themselves', 'cards', 'tone' => 'pink', 'fields' => [
		['title', 't', 'Heading'], ['count', 'n', 'Number of lessons', '', 3], ...$btn]],
	'grammar' => ['Grammar website', 'Link to your grammar website, with the changing verbs', 'text-aa', 'tone' => 'field', 'fields' => [
		['title', 't', 'Heading'], ['text', 'T', 'Text'], ...$btn, ['verbs', 'S', 'Verbs', 'One verb on each line: go, went, gone', "go, went, gone\nwrite, wrote, written\ndrive, drove, driven\nbreak, broke, broken\nspeak, spoke, spoken\nchoose, chose, chosen\nknow, knew, known"]]],
	'latest' => ['Newest articles', 'Your newest articles. They fill themselves', 'newspaper', 'tone' => 'paper', 'fields' => [
		['title', 't', 'Heading'], ['count', 'n', 'Number of articles', '', 2], ...$btn]],
	'beliefs' => ['Beliefs', 'Large sentences under each other', 'lightbulb', 'tone' => 'paper', 'fields' => [
		['items', 'l', 'Beliefs', 'belief', 'fields' => [['big', 'T', 'Belief'], ['text', 'T', 'Explanation'], ['link', 't', 'Link text', 'Optional'], ['url', 'u', 'Link']]]]],
	'steps' => ['Steps with icons', 'A row of short steps', 'list-numbers', 'tone' => 'pink', 'fields' => [
		['title', 't', 'Heading'], ['text', 'T', 'Introduction'],
		['items', 'l', 'Steps', 'step', 'fields' => [['icon', 'i', 'Icon', '', 'ear'], ['title', 't', 'Name'], ['text', 'T', 'Text']]], ...$btn]],
	'cv' => ['CV', 'Work, education, courses and personal details', 'briefcase', 'tone' => 'paper', 'fields' => [
		['items', 'l', 'Parts', 'part', 'fields' => [['icon', 'i', 'Icon', '', 'briefcase'], ['title', 't', 'Heading'],
			['rows', 'l', 'Lines', 'line', 'fields' => [['when', 't', 'Years or label'], ['title', 't', 'Name', 'Bold. May stay empty'], ['text', 'T', 'Text']]]]]]],
	'talks' => ['Talks and workshops', 'List of talks', 'microphone-stage', 'tone' => 'pink', 'fields' => [
		['icon', 'i', 'Icon', '', 'chalkboard-teacher'], ['title', 't', 'Heading'],
		['items', 'l', 'Talks', 'talk', 'fields' => [['title', 't', 'Title'], ['text', 't', 'Place and year'], ['url', 'u', 'Link', 'Optional, for example to your slides']]]]],
	'lesson-list' => ['All lessons', 'Every lesson with its timeline. It fills itself', 'list-dashes', 'tone' => 'paper', 'fields' => [['count', 'n', 'Lessons on one page', '', 6]]],
	'article-list' => ['All articles', 'Every article. It fills itself', 'article', 'tone' => 'paper', 'fields' => [['count', 'n', 'Articles on one page', '', 6]]],
	'free' => ['Free section', 'Put anything in here: text, pictures, video, icons', 'shapes', 'tone' => 'paper', 'inner' => true, 'fields' => []],

	/* ----- Fill-in template of a lesson ----- */
	'lesson-info' => ['Lesson: title and card', 'Used on the lesson page, the lesson list and the homepage', 'identification-badge', 'tone' => 'pink', 'only' => 'lesson', 'fields' => [
		['title', 't', 'Title of the lesson'], ['icon', 'i', 'Icon', '', 'chalkboard-teacher'], ['group', 't', 'For which students', 'For example: Car mechanics'], ['aim', 'T', 'What students do', 'One sentence. Also on the card']]],
	'lesson-plan' => ['Lesson: minute by minute', 'The plan, what you need and the sentences to take away', 'timer', 'tone' => 'paper', 'only' => 'lesson', 'fields' => [
		['why', 'T', 'Why it works', 'One sentence'],
		['steps', 'l', 'Steps', 'step', 'quiet' => true,
			'fields' => [['min', 'n', 'Minutes', '', 10], ['skill', 'o', 'Skill', '', 'speak', 'options' => $skills], ['icon', 'i', 'Icon', '', 'chats-circle'], ['title', 't', 'Name of the step'], ['text', 'T', 'What happens']]],
		['needs', 'l', 'What you need', 'item', 'fields' => [['text', 't', 'Item']]],
		['phrases', 'l', 'Sentences to take away', 'sentence', 'fields' => [['text', 't', 'English sentence']]]]],

	/* ----- Fill-in template of an article ----- */
	'article-info' => ['Article: title and summary', 'Used on the article itself, the blog and the homepage. The date fills itself', 'identification-badge', 'tone' => 'flame', 'only' => 'post', 'fields' => [
		['title', 't', 'Title of the article'], ['icon', 'i', 'Icon', '', 'article'], ['text', 'T', 'Summary', 'One or two sentences']]],
	'article-text' => ['Article: text', 'Write the article here', 'text-align-left', 'tone' => 'paper', 'only' => 'post', 'inner' => true, 'fields' => []],

	/* ----- Small blocks, for in an article or a free section ----- */
	'example' => ['Example sentences', 'English sentences with a note', 'quotes', 'fields' => [['items', 'l', 'Sentences', 'sentence', 'fields' => [['big', 't', 'English sentence'], ['text', 't', 'Note']]]]],
	'button' => ['Button', 'Button in the style of the site', 'cursor-click', 'fields' => $btn],
	'icon' => ['Icon', 'Any icon from the set', 'smiley', 'fields' => [['icon', 'i', 'Icon', '', 'lightbulb'], ['size', 'o', 'Size', '', 'm', 'options' => ['s' => 'Small', 'm' => 'Medium', 'l' => 'Large', 'xl' => 'Very large']]]],

	/* ----- Parts of the theme itself ----- */
	'menu' => ['Menu', 'Shown in every section, in the colour of that section', 'list', 'only' => 'site', 'fields' => [
		['items', 'l', 'Links', 'link', 'fields' => [['label', 'b', 'Name'], ['url', 'u', 'Link']]]]],
	'footer' => ['Footer', 'Invitation, contact details and links', 'envelope-simple', 'tone' => 'field', 'only' => 'site', 'fields' => [
		['title', 'b', 'First line'], ['text', 'b', 'Second line'], ['email', 't', 'Email address'], ['linkedin', 'u', 'LinkedIn address']]],
	'soon' => ['Coming soon', 'What visitors see while the coming soon page is on', 'hourglass', 'only' => 'site', 'fields' => [
		['word', 't', 'Large word', '', 'Soon'], ['text', 'B', 'Text'], ['btn', 'b', 'Button text'], ['url', 'u', 'Button link'], ['photo', 'm', 'Own photo', 'Replaces the drawn portrait']]],
	'lost' => ['Page not found', 'What visitors see when an address does not exist', 'signpost', 'only' => 'site', 'fields' => [
		['word', 't', 'Large word', '', 'Lost'], ['text', 'B', 'Text'], ['btn', 'b', 'Button text'], ['url', 'u', 'Button link'], ['more', 'b', 'Second link'], ['moreUrl', 'u', 'Address of the second link']]],
	'next' => ['Read next', 'Links to the next lesson or article', 'arrow-circle-right', 'tone' => 'pink', 'only' => 'site', 'fields' => []],
	'results' => ['Search results and archives', 'Fills itself', 'magnifying-glass', 'only' => 'site', 'fields' => []],
	];
	return $s;
}
// Choices for the colour of a section
function lc_tones() { return ['' => 'Automatic', 'pink' => 'Pink', 'paper' => 'White', 'flame' => 'Orange', 'field' => 'Burgundy']; }

function lc_attributes($b) {
	$a = [];
	foreach ($b['fields'] as $f) {
		[$k, $type] = $f;
		if ($type === 'l') $a[$k] = ['type' => 'array', 'default' => $f['default'] ?? []];
		else $a[$k] = ['type' => $type === 'n' ? 'number' : 'string', 'default' => $f[4] ?? ($type === 'n' ? 0 : '')];
		if ($type === 'b' || $type === 'B') $a[$k . 'Nl'] = ['type' => 'string', 'default' => ''];
	}
	if (isset($b['tone'])) $a += ['color' => ['type' => 'string', 'default' => ''], 'autoTone' => ['type' => 'string', 'default' => ''], 'autoFirst' => ['type' => 'boolean', 'default' => false]];
	return $a;
}

add_action('init', function () {
	register_post_type('lesson', [
		'labels' => ['name' => 'Lessons', 'singular_name' => 'Lesson', 'add_new' => 'Add lesson', 'add_new_item' => 'Add lesson', 'edit_item' => 'Edit lesson', 'new_item' => 'New lesson', 'view_item' => 'View lesson', 'all_items' => 'All lessons', 'search_items' => 'Search lessons', 'not_found' => 'No lessons yet', 'item_published' => 'Lesson is on the site.', 'item_updated' => 'Lesson updated.'],
		'public' => true, 'show_in_rest' => true, 'has_archive' => false, 'menu_position' => 4, 'menu_icon' => 'dashicons-welcome-learn-more',
		'rewrite' => ['slug' => 'lessons', 'with_front' => false], 'supports' => ['title', 'editor', 'revisions'],
		'template' => [['lc/lesson-info'], ['lc/lesson-plan']], 'template_lock' => 'all',
	]);
	$post = get_post_type_object('post');
	$post->template = [['lc/article-info'], ['lc/article-text', [], [['core/paragraph', ['placeholder' => 'Write the article here. Press / for a heading, picture, example sentences or a button']]]]];
	$post->template_lock = 'all';
	// Boxes in the sidebar that this site doesn't use
	foreach (['thumbnail', 'excerpt', 'comments', 'trackbacks', 'custom-fields', 'post-formats'] as $x) remove_post_type_support('post', $x);
	remove_post_type_support('page', 'thumbnail'); remove_post_type_support('page', 'comments');

	foreach (lc_schema() as $name => $b) register_block_type("lc/$name", [
		'api_version' => 3, 'title' => $b[0], 'description' => $b[1], 'category' => 'liam', 'attributes' => lc_attributes($b),
		'supports' => ['html' => false, 'customClassName' => false, 'className' => false, 'anchor' => false, 'reusable' => empty($b['only']), 'inserter' => empty($b['only']), 'lock' => empty($b['only']), 'multiple' => !in_array($name, ['hero', 'lesson-info', 'lesson-plan', 'article-info', 'article-text', 'menu', 'footer', 'soon', 'lost'], true)],
		'render_callback' => fn($a, $inner = '') => lc_render($name, $a, $inner),
	]);
	register_block_pattern_category('liam', ['label' => 'Liam Camps']);
	register_block_pattern('liam/new-page', ['title' => 'New page: title and free text', 'categories' => ['liam'], 'postTypes' => ['page'], 'blockTypes' => ['core/post-content'], 'content' => "<!-- wp:lc/page-header /-->\n<!-- wp:lc/free -->\n<!-- wp:paragraph --><p></p><!-- /wp:paragraph -->\n<!-- /wp:lc/free -->"]);
});
add_filter('block_categories_all', fn($c) => array_merge([['slug' => 'liam', 'title' => 'Liam Camps']], $c));

// A new lesson starts with the reading that opens every class, in the language of the lesson
add_filter('block_editor_settings_all', function ($set, $context) {
	if (($context->post->post_type ?? '') !== 'lesson') return $set;
	lc_lang(lc_post_lang($context->post->ID));
	$set['template'] = [['lc/lesson-info'], ['lc/lesson-plan', ['steps' => [
		['min' => 30, 'skill' => 'read', 'icon' => 'book-open-text', 'title' => lc_two('Read your own choice', 'Lees wat je zelf koos'), 'text' => lc_two('Everyone reads something they have chosen themselves. Every class starts this way.', 'Iedereen leest iets wat die zelf heeft gekozen. Zo begint elke les.')],
		['min' => 15, 'skill' => 'listen', 'icon' => 'ear'], ['min' => 30, 'skill' => 'speak', 'icon' => 'chats-circle'], ['min' => 15, 'skill' => 'write', 'icon' => 'pencil-simple']]]]];
	return $set;
}, 10, 2);
