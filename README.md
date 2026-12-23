# Liam Camps, WordPress theme

Block theme for the bilingual (English and Dutch) portfolio of an English teacher. Needs WordPress 6.9, PHP 8.1 and the free Polylang plugin.

The texts in `inc/content.json` are examples. The schools, diplomas and talks in them are made up.

## Install

Download `liam-camps.zip` from the [latest release](https://github.com/liamcamps/liam-camps-theme/releases/latest) and upload it under Appearance > Themes > Add New > Upload Theme. Don't use the green Code button: that zip has the wrong folder name.

## Make a new version

1. Change the files.
2. Raise `Version` in `style.css`, for example from 1.1.0 to 1.1.1.
3. Commit to `main`.

GitHub then makes a release by itself, and WordPress offers it as an update within about twelve hours. To see it at once, go to Dashboard > Updates > Check again.

Without a higher version number nothing is released, so you can commit unfinished work safely.

An update replaces the theme's files. Pages, lessons, articles, and the menu and footer you edited in WordPress stay as they are.

## Files

See `readme.txt`. After changing `src/theme.css` or `src/editor.jsx`, the release builds the final files itself. To build on your own computer: `cd src && npm install && npm run build`.

Icons: [Phosphor Icons](https://phosphoricons.com) (MIT). Font: Familjen Grotesk (SIL Open Font License).
