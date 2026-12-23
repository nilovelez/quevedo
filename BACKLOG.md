# Backlog

Known issues and pending work. The design of the plugin is in [PRODUCT.md](PRODUCT.md).

## Current version

Nothing pending.

## Writing editor

- **Editor settings for each user.** Store the settings of the writing editor per user, as an array in a single user meta (for example, `quevedo_editor_settings`), so that more settings can be added later. For now it only needs one: the editor theme (`theme`: light, sepia, or dark). If a user chooses the dark theme, the editor opens with it the next time, on any computer, and other users keep their own. The prototype stores the theme in the browser (`localStorage`), so it is lost when changing computers and shared by everyone who uses the same browser.
