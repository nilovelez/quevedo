# Changelog

## 2.2.1

- The editor now shows its layout while it loads, instead of flashing
- Fixed posts by users with the Writer role, which showed "(no author)" in the block editor
- Fixed the "Session expired" notice, which could appear for a moment when opening the editor

## 2.2

- New: a guide to writing with Quevedo, in Writing > Guide
- New: Markdown shortcuts for bold and italic, with asterisks around the words
- "How it works" now goes to the guide
- Fixed a keyboard shortcut that added level 1 headings

## 2.1

- New: the Writer role, for people who only write. They only see the Writing Room and their profile, and can't publish
- The block editor now opens with the post settings visible when you move your work to editing
- Fixed the writing screen, which was always shown in English
- Fixed work marked as ready for editing, which could stay locked for a couple of minutes

## 2.0

- New: a writing editor, simple and free of distractions, with light, sepia, and dark color themes
- New: the Writing Room, a list of everything you're working on, separate from your posts
- New: people who can't publish can mark their work as ready for editing
- Settings are now in Writing > Quevedo Settings, instead of Tools > Quevedo
- Removed "Simplify editor blocks": the block editor shows all its blocks again
- Removed the Open Graph and Twitter image tags. If you were using them, an SEO plugin can add them for you
- The default featured image will be removed in a future version. It still works on sites that already use it, but it can't be set up on new ones
- The [year] and [lipsum] shortcodes no longer replace shortcodes with the same name from other plugins
- Requires WordPress 7.0
- Tested up to WordPress 7.2

## 1.5

- Fixed lists in the simplified editor: pressing Enter now adds a new list item
- Fixed the Open Graph and Twitter image: the post featured image now takes priority over the default featured image
- Fixed the [lipsum] shortcode with invalid word counts, which now fall back to the default of 200 words
- Fixed "Disable post formats", which only worked in the admin
- Settings can only be saved by users allowed to manage options
- The settings page styles and scripts are now separate files, loaded only on that page
- Improved output escaping on the settings page
- "Disable post tags" now also hides existing tags on the site, in feeds and in the sitemap, and redirects tag archives to the homepage
- "Redirect attachment pages" is now "Disable attachment pages": it redirects attachment pages to the file, using the setting WordPress added in version 6.4
- Author, date and tag archives now redirect to the homepage in a single step
- The default featured image is no longer shown in the editor as if the post had it; it is only used on the site
- Added a "Select image" button for the default featured image
- The settings switches can now be used with the keyboard and screen readers
- Fixed typos in the settings page
- Requires WordPress 5.9 and PHP 8.2
- Tested up to WordPress 7.1
- Translations now come only from translate.wordpress.org, where WordPress downloads them automatically
- Code cleanup to follow the WordPress Coding Standards, with no changes in behavior

## 1.4

- Compatibility tested with WordPress 7.0 and PHP 8.4
- Added disable date archives feature
- Featured image settings reorganized as a collection of options
- Added Open Graph and Twitter image metadata option for posts
- Fixed featured image media uploader on the settings page

## 1.3

- Compatibility checked with WordPress 6.8

## 1.2

- Fixed PHP 8.2+ deprecation warnings
- Improved code documentation
- Added proper global variable declarations
- Fixed dynamic property creation warnings
- Added editor simplification: When editing a blog post, the available blocks are reduced to: paragraph, heading, list, image, quote, separator, code, preformatted

## 1.1

- Initial release

## 1.0

- First Release
