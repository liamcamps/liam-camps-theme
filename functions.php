<?php
/* Liam Camps: a two-language block theme. The blocks are listed in inc/schema.php and drawn in inc/render.php. */
defined('ABSPATH') || exit;
foreach (['schema', 'helpers', 'render', 'page', 'admin', 'setup', 'updates', 'soon', 'backend'] as $f) require get_theme_file_path("inc/$f.php");
