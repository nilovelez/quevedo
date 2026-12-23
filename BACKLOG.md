# Backlog

Known issues and pending work. The design of the plugin is in [PRODUCT.md](PRODUCT.md).

## Current version

Nothing pending.

## Next version

Changes for users since 1.5, to write the changelog when it is released:

- The settings are now in Writing > Quevedo Settings, instead of Tools > Quevedo.
- Removed "Add featured image to post metadata". Sites that had it enabled stop getting the Open Graph and Twitter image tags: an SEO plugin can add them.
- Removed "Simplify editor blocks": the block editor shows all the blocks again. To write without distractions, use the Quevedo editor.
- The default featured image is deprecated. It keeps working where there is an image selected, but it cannot be set on other sites, and a future version will remove it.
- The [year] and [lipsum] shortcodes do not replace those of other plugins with the same name.
- The shortcodes are no longer listed in the settings page; they are explained in the readme.

## Writing editor

- **Editor settings for each user.** Store the settings of the writing editor per user, as an array in a single user meta (for example, `quevedo_editor_settings`), so that more settings can be added later. For now it only needs one: the editor theme (`theme`: light, sepia, or dark). If a user chooses the dark theme, the editor opens with it the next time, on any computer, and other users keep their own. The prototype stores the theme in the browser (`localStorage`), so it is lost when changing computers and shared by everyone who uses the same browser.
