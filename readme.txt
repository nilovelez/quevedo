=== Quevedo – A classic editor for Gutenberg ===
Contributors: nilovelez
Tags: writing, editor, classic editor, distraction free, blogging
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 2.2.1
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Gutenberg is the editor. Quevedo is the writer. Write without distractions and leave the rest to the block editor.

== Description ==

**Quevedo is a word processor for WordPress.** It gives you a screen just for writing, with no panels and no design options. When your text is finished, it moves to the block editor, where it's edited and published like any other post.

https://www.youtube.com/watch?v=xnbxnstQoKc

= How it works =

1. **Write.** Write your text in a simple, clean, distraction-free editor.
2. **Edit.** Edit the post in the WordPress block editor, with its categories and design.
3. **Publish.** The post is published from the block editor.

= Just what you need to write =

* A full-screen editor that saves as you type, with only the essentials: headings, lists, quotes, code, bold, italics, and links.
* Three color themes: light, sepia, and dark. Each user can pick their own.

= A place for unfinished work =

* The Writing Room keeps everything you're working on in one place, separate from your posts.
* Do some people write and others publish on your site? Writers can mark their work as ready for editing.
* The Writer role is for people who only write: when they log in, they see the Writing Room and nothing else to distract them.

= Why Quevedo? =

Gutenberg is the editor. Quevedo is the writer.

Writing and layout used to be two separate jobs. You wrote in a word processor, and once the text was finished, it was laid out in a different program. WordPress used to work much the same way: you wrote, and your theme took care of the design. With page builders and the block editor, you do both at once, on the same screen.

The block editor is for layout. Quevedo is for writing. The right tool for each job.

= Your work stays yours =

Everything is saved as standard WordPress blocks. If you deactivate Quevedo, your unfinished work is turned into regular drafts.

= What it doesn't do =

Quevedo doesn't replace or disable the block editor. It doesn't open existing posts, either: it's for writing new ones.

= Extras for bloggers =

In the settings, you can turn off features that small blogs rarely need: tags, post formats, author archives, date archives, and attachment pages. There are also two shortcodes: `[year]`, which shows the current year, and `[lipsum]`, which adds filler text.

== Installation ==

1. Upload the plugin files to the /wp-content/plugins/quevedo directory, or install the plugin through the WordPress plugins screen
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to **Writing** and start writing. The settings are in **Writing > Quevedo Settings**

== Screenshots ==

1. A simple, clean editor with only what you need to write
2. The writing screen with the sepia color theme
3. The writing screen with the dark color theme
4. The Writing Room, with everything you're working on
5. When you finish writing, move your post to the block editor

== Changelog ==

= 2.2.1 =
* The editor now shows its layout while it loads, instead of flashing
* Fixed posts by users with the Writer role, which showed "(no author)" in the block editor
* Fixed the "Session expired" notice, which could appear for a moment when opening the editor

= 2.2 =
* New: a guide to writing with Quevedo, in Writing > Guide
* New: Markdown shortcuts for bold and italic, with asterisks around the words
* "How it works" now goes to the guide
* Fixed a keyboard shortcut that added level 1 headings

= 2.1 =
* New: the Writer role, for people who only write. They only see the Writing Room and their profile, and can't publish
* The block editor now opens with the post settings visible when you move your work to editing
* Fixed the writing screen, which was always shown in English
* Fixed work marked as ready for editing, which could stay locked for a couple of minutes

= 2.0 =
* New: a writing editor, simple and free of distractions, with light, sepia, and dark color themes
* New: the Writing Room, a list of everything you're working on, separate from your posts
* New: people who can't publish can mark their work as ready for editing
* Settings are now in Writing > Quevedo Settings, instead of Tools > Quevedo
* Removed "Simplify editor blocks": the block editor shows all its blocks again
* Removed the Open Graph and Twitter image tags. If you were using them, an SEO plugin can add them for you
* The default featured image will be removed in a future version. It still works on sites that already use it, but it can't be set up on new ones
* The [year] and [lipsum] shortcodes no longer replace shortcodes with the same name from other plugins
* Requires WordPress 7.0
* Tested up to WordPress 7.2

= 1.5 =
* Fixed lists in the simplified editor: pressing Enter now adds a new list item
* Fixed the Open Graph and Twitter image: the post featured image now takes priority over the default featured image
* Fixed the [lipsum] shortcode with invalid word counts, which now fall back to the default of 200 words
* Fixed "Disable post formats", which only worked in the admin
* Settings can only be saved by users allowed to manage options
* The settings page styles and scripts are now separate files, loaded only on that page
* Improved output escaping on the settings page
* "Disable post tags" now also hides existing tags on the site, in feeds and in the sitemap, and redirects tag archives to the homepage
* "Redirect attachment pages" is now "Disable attachment pages": it redirects attachment pages to the file, using the setting WordPress added in version 6.4
* Author, date and tag archives now redirect to the homepage in a single step
* The default featured image is no longer shown in the editor as if the post had it; it is only used on the site
* Added a "Select image" button for the default featured image
* The settings switches can now be used with the keyboard and screen readers
* Fixed typos in the settings page
* Requires WordPress 5.9 and PHP 8.2
* Tested up to WordPress 7.1
* Translations now come only from translate.wordpress.org, where WordPress downloads them automatically
* Code cleanup to follow the WordPress Coding Standards, with no changes in behavior

= 1.4 =
* Compatibility tested with WordPress 7.0 and PHP 8.4
* Added disable date archives feature
* Featured image settings reorganized as a collection of options
* Added Open Graph and Twitter image metadata option for posts
* Fixed featured image media uploader on the settings page

= 1.3 =
* Compatibility checked with WordPress 6.8

= 1.2 =
* Fixed PHP 8.2+ deprecation warnings
* Improved code documentation
* Added proper global variable declarations
* Fixed dynamic property creation warnings
* Added editor simplification: When editing a blog post, the available blocks are reduced to: paragraph, heading, list, image, quote, separator, code, preformatted

= 1.1 =
* Initial release

= 1.0 =
* First Release

== Upgrade Notice ==

= 2.0 =
Quevedo is now a word processor for WordPress. This version removes "Simplify editor blocks" and the Open Graph and Twitter image tags.
