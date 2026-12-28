# Status

WordPress plugin published on WordPress.org. Version 2.2.1 is published there (SVN r3896258) and on GitHub (tag v2.2.1): Quevedo is a word processor for WordPress, a writing stage before the block editor. It requires WordPress 7.0 and PHP 8.2. The design is in `PRODUCT.md`.

Version 2.2.1 shows the layout of the editor while it loads, and fixes two bugs: posts by users with the Writer role without author in the block editor, and the notice of the expired session, visible for a moment when opening the editor. Version 2.2 added the guide (Writing > Guide) and Markdown shortcuts for bold and italic, and removed the keyboard shortcut for heading 1. Version 2.1 added the Writer role, opened the post settings after moving to editing, and fixed two bugs of 2.0: the writing screen always in English, and texts marked as ready that stayed locked. WordPress.org holds new versions for about 6 hours before offering them to sites. The plugin and its readme are fully translated into Spanish on translate.wordpress.org, checked on 2026-12-28.

The live preview (WordPress Playground) is public in the plugin directory; its blueprint is `assets/blueprints/blueprint.json`.

The plugin page has a promotional video: the English one (https://www.youtube.com/watch?v=xnbxnstQoKc) is in `readme.txt`, and the Spanish one (https://www.youtube.com/watch?v=y0oDCj5H5BA) is the translation of that line on translate.wordpress.org. If the address changes in `readme.txt`, it has to be translated again. The videos are not in the repo: they are in `/Volumes/Datos/scratch/quevedo/finales vídeo/`, and what is needed to make them in `/Volumes/Datos/scratch/quevedo/video/` (start with its `README.md`). Scratch has no backup. They were recorded just before 2.2.1 was finished, so they don't show the new loading of the editor; they will be recorded again with the next version. The session that makes them uses the local `marketing` branch, in `/Volumes/Datos/repos/quevedo-marketing`; it has no commits of its own.

The banner and the screenshots of the plugin page are in English and Spanish. The files ending in `-es` are for every variant of Spanish; other languages get the ones without an ending. They are published with a commit in the root `assets/` of SVN, without a new version. `master` still has the old ones until the next merge, so take the images from `development`. The screenshots are made with the scripts in `/Volumes/Datos/scratch/quevedo/screenshots-221/` (no backup). From the next version, the phrases of the banner can be translated (`i18n-strings.php`), to make it in more languages.

Next: the article for Nilo's website, which Nilo is writing, from the BrandScript in `TEXTS.md`.

Later: see `BACKLOG.md`.

Branches: work happens in `development`. `master` keeps the stable version.

## Machine

The project lives on bender (Mac mini M1, macOS). Repo at `~/repos/quevedo` (`~/repos` is a link to `/Volumes/Datos/repos`). Run `composer install` after a fresh clone: `vendor/` is not in the repo.

## Publishing to WordPress.org (SVN)

Version 2.2.1 was published on 2026-12-27: Claude prepared the working copy and Nilo ran the commit. How it is done, for the next release:

- Working copy at `~/repos-svn/quevedo` (link to `/Volumes/Datos/repos-svn`), a sparse checkout of https://plugins.svn.wordpress.org/quevedo/: `trunk/` and `assets/` at full depth, and in `tags/` only the versions published from here (2.0 and later). Run `svn update` before starting. Its trunk matches `git archive v2.2.1`, except for the video in `readme.txt`, added later without a new version. A change of the readme alone goes in `trunk/` and in the tag of the stable version, because the plugin page is made from the tag.
- The command-line client is Homebrew's `svn`. The WordPress.org credentials of `nilovelez` may not be stored on bender: `svn auth` shows the user name even when there is no password, and a commit with `--non-interactive` then fails with E215004. In that case Nilo runs `svn commit` in the Terminal and enters the SVN password there, never in the chat.
- Steps: replace the contents of `trunk/` (keeping `.svn`) with `git archive --format=zip v<version>`; `svn add` the new files and `svn rm` the missing ones; `svn cp trunk tags/<version>`; compare the root `assets/` with the repo's by hash; commit trunk and tag together with the message "Release version <version>.".
- Afterwards: wait for the plugin API to report the new version, download the zip from wordpress.org, compare it with `git archive`, and check the plugin page.
- The old trunk's development files (`README.md`, `phpcs.xml`, `trunk/assets/`, `languages/`) were removed with 1.5. The root `assets/` matched the repo's and was not touched.

## Test environment

- Studio site at `/Volumes/Datos/scratch/quevedo/quevedo` (http://quevedo.local/, admin / password), WordPress 7.2 in Spanish, with the plugin linked from the repo (symbolic link to `/Volumes/Datos/repos/quevedo`) and Plugin Check 2.1.0 installed. It lives in scratch (no backup) and can be recreated with the wp-agentic-workflow `studio-site.mjs` script. If it is stopped, start it with `studio start --path "/Volumes/Datos/scratch/quevedo/quevedo" --skip-browser` (adding `quevedo.local` to the hosts file may ask for the administrator password at bender).
- For Playground: `blueprint.json` at the repo root. Port 9400 may be taken by another project: use `--port 9401` together with `--site-url`.
- Studio sites can only be opened from bender itself since Studio 2.5.0. To try the plugin from another computer or a phone, use Playground. There is a persistent site in `/Volumes/Datos/scratch/quevedo/playground` (no backup); serve it on the address given by the wp-agentic-workflow `site-address.mjs` script, on port 9473, because other projects use the ports from 9400.

## Log

Newest entries first. One per work session, brief.

- 2026-12-28: new banner (SVN r3897590) and screenshots (SVN r3897676) in the plugin directory, in English and Spanish, without a new version. In `development`, for the next maintenance version: the phrases of the banner as strings to translate. Decided not to save without a connection beyond what the open tab already does.
- 2026-12-28: the promotional video is on the plugin page, in English and Spanish. Only the readme changed (SVN r3896384), without a new version.
- 2026-12-27: version 2.2.1 merged into master (tag v2.2.1) and published on WordPress.org (SVN r3896258). All the tests pass in Chrome, Firefox, and WebKit, except the known `customize.php` case; updating from 2.2 tested on WordPress 7.0, 7.2 and multisite. The bugs were found while recording the videos.
- 2026-12-26: version 2.2 merged into master (tag v2.2) and published on WordPress.org (SVN r3893695). All the tests pass in Chrome, Firefox, and WebKit; updating from 2.1 tested on WordPress 7.0, 7.2 and multisite. Wrote the BrandScript (`TEXTS.md`).
- 2026-12-26: sites already get 2.1. Added the guide, the Markdown shortcuts for bold and italic, and new pictures, and merged them into master. Checked the keyboard shortcuts against the ones of WordPress: Ctrl+K adds a link only when there are words selected, and opens the command palette otherwise, like in the block editor.
- 2026-12-25: version 2.1 merged into master (tag v2.1) and published on WordPress.org (SVN r3892189). Updating from 2.0 tested on WordPress 7.0, 7.2 and multisite; Plugin Check only gives the two accepted warnings about the name.
- 2026-12-25: live preview published in the plugin directory. Version 2.1 programmed, tested in Chrome, Firefox, and WebKit, and documented in `development`, and tried by Nilo.
- 2026-12-25: Nilo translated 2.0 into Spanish, plugin and readme. Reviewed the published PO files and updated the Spanish texts in TEXTS.md to match. Status changed to active.
- 2026-12-25: checked that WordPress.org distributes 2.0: the update API offers it to sites with 1.5 and the download zip contains it. The Spanish translation is still missing.
- 2026-12-24: session closed, waiting for the 2.0 package and its strings on WordPress.org. Translated the 30 pending readme strings from 1.5 into Spanish, for Nilo to import. The Playground site is stopped; its data is kept in scratch.
- 2026-12-24: version 2.0 finished and merged into master (tag v2.0) and published on WordPress.org (SVN r3890386); the download zip is identical to `git archive v2.0`. Since the prototype: onboarding, editor settings per user, locks and version conflicts, the ready mark for users who cannot publish, the Writing Room as a native WordPress table, the code element, and clean pasting. New readme, GitHub README, CHANGELOG.md, and screenshots. Tests pass in Chrome, Firefox, and WebKit; updating from 1.5 keeps the settings; Plugin Check has no errors, only two accepted warnings about the plugin name.
- 2026-12-23: `development` branch created with the prototype, replacing `experiment/writing-editor`. Added the quill icon, access to the list from the mobile admin bar, the back arrow, and clearer saving messages.
- 2026-12-23: writing stage added to the prototype: custom post status, list of texts, confirmation to move to the block editor, and conversion to drafts on deactivation. Decisions in PRODUCT.md.
- 2026-12-23: product design conversation with Nilo, written up in PRODUCT.md: a word processor for WordPress, as a writing stage before the block editor. Points marked "(proposal)" are not confirmed. Researched the editor of the WordPress.org forums as a possible engine (see PRODUCT.md) and emptied the backlog. Then built and tried a prototype of the editor on the components included in WordPress (branch `experiment/writing-editor`).
- 2026-11-04: moved to bender. composer install and lint clean; SVN sparse checkout redone (trunk identical to v1.5), credentials not cached yet; Studio site recreated in /Volumes/Datos/scratch/quevedo.
- 2026-11-04: preparing the move to bender (Mac mini M1); repo and memory checked. Machine-specific setup listed under "Pending: migration to bender".

- 2026-10-18: version 1.5 published on WordPress.org (SVN r3753561), without an Upgrade Notice. Download zip verified identical to `git archive v1.5`; the plugin page shows 1.5 and PHP 8.2.
- 2026-10-16: migrated to the new Guppy format (STATUS.json).
- 2026-10-14: repo moved from `C:\Users\manolito\quevedo` to `D:\repos\quevedo`; Studio plugin junction recreated to point to the new path.
- 2026-10-13: session closed. SVN release plan documented above; servers stopped.
- 2026-10-13: version 1.5 published on GitHub (tag v1.5), tested in Studio with WordPress 7.1.3.
- 2026-10-13: 1.5 milestone merged into master. Plugin Check with no errors on the Studio site (Studio/quevedo); its only warning (load_plugin_textdomain) is resolved by removing the bundled translations, which already come from translate.wordpress.org (branch chore/remove-bundled-translations, not merged).
- 2026-10-13: 1.5 milestone: tags hidden and redirected, attachment pages following the WordPress setting, a single redirect, default image only on the website, "Select image" button, accessible toggles, typos (new strings untranslated), PHP 8.2 and Tested up to 7.1.
- 2026-10-13: 1.5 milestone: fixed the four bugs (lists, og:image, [lipsum], formats), capability check on save, escaping, and CSS/JS enqueued in admin/. Tested in Playground.
- 2026-10-13: 1.5 milestone opened on the release/1.5 branch; its changelog includes the WPCS cleanup. Scope: the "Bugs" and "Security and WordPress.org review" sections of BACKLOG.md.
- 2026-10-13: code clean under WPCS (composer lint with no warnings) and tested in Playground (branch fix/phpcs, not merged).
- 2026-10-13: PHPCS configured with the full WordPress standard, prefix and text domain `quevedo`, and `composer lint` (branch chore/phpcs-setup, not merged). 28 warnings left in the code.
- 2026-10-13: backlog of what needs fixing in BACKLOG.md; the Playground blueprint merged into master.
- 2026-10-13: code analysis and tests in Playground with a new blueprint (branch chore/playground-blueprint, not merged).
- 2026-10-13: guppy/STATUS.md created.
