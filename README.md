# Liam Camps, WordPress theme

Block theme for the bilingual (English and Dutch) portfolio of an English teacher. Needs WordPress 6.9, PHP 8.1 and the free Polylang plugin.

The texts in `inc/content.json` are examples. The schools, diplomas and talks in them are made up.

## Install

Download [the theme as a zip](https://github.com/liamcamps/liam-camps-theme/archive/refs/heads/main.zip), unpack it, rename the folder to `liam-camps` and zip that folder again. Upload it under Appearance > Themes > Add New > Upload Theme. This is only needed the first time.

## Make a new version

1. Change the files.
2. Raise `Version` in `style.css`, for example from 1.1.0 to 1.1.1.
3. Commit to `main`.

WordPress offers it as an update within about twelve hours. To see it at once, go to Dashboard > Updates > Check again.

Until the version number goes up, WordPress offers nothing. Keep unfinished work on another branch: an update always takes everything that is on `main` at that moment.

An update replaces the theme's files. Pages, lessons, articles, and the menu and footer you edited in WordPress stay as they are.

## Files

See `readme.txt`. After changing `src/theme.css`, `src/editor.jsx` or a Tailwind class in `inc/`, run `cd src && npm install && npm run build` and commit the new files in `assets/` too.

Icons: [Phosphor Icons](https://phosphoricons.com) (MIT). Font: Familjen Grotesk (SIL Open Font License).
