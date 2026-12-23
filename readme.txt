=== Liam Camps ===
Requires at least: 6.9
Requires PHP: 8.1
License: GPLv2 or later

Block theme for an English teacher's portfolio, in English and Dutch (with the free Polylang plugin).

inc/schema.php   every block and its boxes
inc/render.php   what every block looks like
inc/helpers.php  languages, links, icons, automatic colours
inc/page.php     puts a page together
inc/admin.php    editor and translations
inc/setup.php    the one-click setup and its texts (content.json)
inc/soon.php     the coming soon page
inc/backend.php  WordPress itself in the style of the site
inc/updates.php  looks on GitHub for new versions
src/             source of the styles (Tailwind) and the editor script. Run "npm install" and "npm run build" in src after changing them.

Icons: Phosphor Icons, MIT licence (icons/LICENSE.txt). Font: Familjen Grotesk, SIL Open Font License.

== Changelog ==

= 1.5.0 =
* WordPress itself in the style of the site: colour scheme, login page and a welcome on the Dashboard.

= 1.4.3 =
* The font starts loading earlier, so text no longer appears in another font first.
* The emoji script of WordPress is off. Emojis still work.

= 1.4.2 =
* Lessons are presented as examples of how you work. A button on the Dashboard updates the sentences on your pages.
* The explanation of the lesson colours comes before the first lesson.

= 1.4.1 =
* The page not found page fills the whole screen.

= 1.4.0 =
* New design for the page not found page.
* Dates in the list of articles.
* Privacy page, to add with one click on the Dashboard.
* Titles are headings for screen readers, and the language buttons have clearer names.
* Search engines get facts about you, your lessons and your articles in their own format.

= 1.3.1 =
* An arrow in the menu shows that the grammar website opens in a new tab.

= 1.3.0 =
* A shared link shows a preview with picture, title and description.
* The title of the book is on its front cover.

= 1.2.6 =
* Portrait: beard and hair follow one line, glasses rest on the ears, fingers line up with the hands, collar and its shadow fit the neck and shoulders.

= 1.2.1 =
* The page in the portrait turns over in an arc.

= 1.2.0 =
* Coming soon page, to switch on and off on the Dashboard.
* The page in the portrait turns the right way.

= 1.1.2 =
* The lesson timeline comes in block by block, with a short pause between the blocks.

= 1.1.1 =
* The Dashboard list "Still to make your own" shows the version of the theme.

= 1.1.0 =
* New versions come from GitHub.

= 1.0.0 =
* First version.
