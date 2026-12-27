<picture><img src="assets/banner-1544x500.jpg" alt="Banner Quevedo"></picture>

# Quevedo

Version 2.2.1

**Quevedo is a word processor for WordPress.** It gives you a screen just for writing, with no panels and no design options. When your text is finished, it moves to the block editor, where it's edited and published like any other post.

## How it works

| <picture><img src="img/write.png" alt="" width="128"></picture> | <picture><img src="img/edit.png" alt="" width="128"></picture> | <picture><img src="img/publish.png" alt="" width="128"></picture> |
| :---: | :---: | :---: |
| **1. Write** | **2. Edit** | **3. Publish** |
| Write your text in a simple, clean, distraction-free editor. | Edit the post in the WordPress block editor, with its categories and design. | The post is published from the block editor. |

## Just what you need to write

- A full-screen editor that saves as you type, with only the essentials: headings, lists, quotes, code, bold, italics, and links.
- Three color themes: light, sepia, and dark. Each user can pick their own.

## A place for unfinished work

- The Writing Room keeps everything you're working on in one place, separate from your posts.
- Do some people write and others publish on your site? Writers can mark their work as ready for editing.
- The Writer role is for people who only write: when they log in, they see the Writing Room and nothing else to distract them.

## Why Quevedo?

Gutenberg is the editor. Quevedo is the writer.

Writing and layout used to be two separate jobs. You wrote in a word processor, and once the text was finished, it was laid out in a different program. WordPress used to work much the same way: you wrote, and your theme took care of the design. With page builders and the block editor, you do both at once, on the same screen.

The block editor is for layout. Quevedo is for writing. The right tool for each job.

## Your work stays yours

Everything is saved as standard WordPress blocks. If you deactivate Quevedo, your unfinished work is turned into regular drafts.

## What it doesn't do

Quevedo doesn't replace or disable the block editor. It doesn't open existing posts, either: it's for writing new ones.

## Extras for bloggers

In the settings, you can turn off features that small blogs rarely need:

- **Disable post tags**: If not used properly, post tags can create a lot of duplicate content in your site. This feature hides them and redirects tag archives to the homepage
- **Disable post formats**: If you're not using post formats, they only add clutter to the post editor
- **Disable author archives**: For single-user blogs, author archives are identical to the homepage, which can lead to SEO issues
- **Disable date archives**: Redirects year, month and day archive pages to the homepage to avoid duplicate or thin content
- **Disable attachment pages**: WordPress can create a page for each uploaded file, creating thin content. This feature redirects those pages to the file itself, as WordPress does by default on sites created with version 6.4 or later

There are also two shortcodes:

- `[year]`: Returns the current year in four-digit format. Perfect for copyright notices
- `[lipsum words="200"]`: Generates Lorem ipsum placeholder text. The optional "words" attribute controls the length (default: 200)

If another plugin already has a shortcode with one of these names, Quevedo does not replace it.

## Requirements

- WordPress 7.0 or higher
- PHP 8.2 or higher

## Installation

1. Upload the plugin files to the `/wp-content/plugins/quevedo` directory, or install the plugin through the WordPress plugins screen
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Go to **Writing** and start writing. The settings are in **Writing > Quevedo Settings**

## Development

### Coding standards

The code follows the [WordPress Coding Standards](https://github.com/WordPress/WordPress-Coding-Standards), configured in `phpcs.xml.dist`. Install the development tools with Composer and run the checks from the repository root:

```sh
composer install
composer lint    # report
composer fix     # fix what can be fixed automatically
```

### Building the release zip

The release zip is built with `git archive` from the repository root:

```sh
git archive --format=zip --prefix=quevedo/ -o quevedo-2.2.1.zip HEAD
```

- `--prefix` puts the files inside a `quevedo/` folder, as WordPress expects when uploading a plugin zip. The zip file name includes the version, but the folder inside does not.
- Development files, such as this README, the changelog, the WordPress.org assets and the project notes, are left out through `export-ignore` rules in `.gitattributes`. To leave out a new development file, add it there.
- Only committed files are included: commit your changes before building the zip.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for the changes in each version.

## License

This plugin is licensed under the GPLv2 or later.

## Author

Created by [Nilo Velez](https://www.nilovelez.com)
