# Product design

The design of Quevedo since 2.0: the concept, what is settled, and what is still open. What is described here is in the published plugin, unless it says otherwise. The pending work is in [BACKLOG.md](BACKLOG.md).

Started on 2026-12-23 from a conversation between Nilo and Claude.

## The idea

**A word processor for WordPress.**

Word processors and layout programs used to be separate tools: you wrote the text in one and laid it out in the other. WordPress worked that way too: the classic editor held the text and the theme took care of the design. Page builders, and then the block editor, merged writing and layout into a single step.

Quevedo adds the missing step back. It is a place to write the text, before the block editor, with nothing in it that is not about writing. Page builders extended a basic editor with layout tools; this does the opposite, and adds a basic editor to a WordPress that already has the layout tools.

> Gutenberg is the editor. Quevedo is the writer.
>
> Gutenberg es el editor. Quevedo es el escritor.

This is the line to open the video, the readme, the WordPress.org page and any talk. It is not used inside the plugin, where the three steps already explain it. It goes as it is: no notes about who Quevedo was. It has two meanings at once: the man who printed books and the man who wrote them, and the block editor and the plugin.

The title in the plugin directory is **Quevedo – A classic editor for Gutenberg** (*Quevedo – Un editor clásico para Gutenberg*). "Classic" has two meanings: the editor of the old days, and a classic of literature. "Classic editor" goes in lowercase, in both languages, because it is used as a generic term and not as the name of the other plugin, but people who search for it will find it. The title goes in `readme.txt`, where it can be translated; inside WordPress the plugin is just "Quevedo".

The short description, under the title:

> Gutenberg is the editor. Quevedo is the writer. Write without distractions and leave the rest to the block editor.
>
> Gutenberg es el editor. Quevedo es el escritor. Escribe sin distracciones y deja el resto en manos del editor de bloques.

**The argument.** Each tool has its place. The block editor is really a layout tool, and it is good at that. The trouble comes from using it for something it was not made for: writing. Quevedo is the tool for writing, and the block editor is the tool for what comes next. Never say that the block editor is bad or useless: this is also how to win over the people who do not like it.

## Who it is for

- **First: the solo blogger.** One person who writes all the content of their own site and mostly publishes text. The model is a columnist: nobody else touches their articles.
- **Also: sites where some people write and others publish.** Community blogs, schools where students write and teachers approve, associations. See [Writing for others](#writing-for-others).

## The problem

- Going into WordPress to write means walking past plugin updates, half-finished drafts and settings. It is easy to end up fixing something else and not writing.
- The block editor asks for layout decisions while you are still writing.
- Writing somewhere else (a Markdown editor, Google Docs) avoids both, but the text then has to be copied into WordPress.

## The journey of a text

1. **Writing.** The text is created in Quevedo and can only contain basic elements. It carries a mark that says it is in the writing stage.
2. **Finishing.** The writer decides the text is finished. What happens next depends on their permissions:
   - **Users who can publish** go to the block editor with the text open, for the final review. The text leaves Quevedo.
   - **Users who cannot publish** go back to the list in Quevedo, where the text is now marked as ready for editing. Someone with permission takes it from there.
3. **Final review, layout and publishing.** From here it is a normal WordPress post in the block editor. This is where it gets its categories, excerpt and featured image, and any layout it needs.

Rules:

- **It is one way.** Once a text leaves the writing stage, it cannot be opened in Quevedo again. This avoids having to deal with blocks and styles that Quevedo does not understand.
- **Quevedo never publishes.** Every text goes through the block editor before it is published, so Quevedo does not need to ask for categories, excerpt or featured image.
- **Quevedo only holds unpublished texts.** Its list is what is still being written, never a mix of drafts and published posts. Corrections after publishing are made in the block editor.
- **Texts in the writing stage are visible in WordPress.** The list of posts leaves them out, but has an "In progress" link, with their number, that goes to the list in Quevedo. Opening one in the block editor through a direct link shows a warning and asks whether to move it to the next stage. Accepting removes the mark.
- **A text is in one place or the other, never in both.** In Quevedo while it is being written, in Posts from then on. Drafts that already exist stay in Posts.
- **The result is a normal post.** Texts are saved as standard WordPress blocks. If the plugin is removed, the content stays intact.

Details:

- The block editor opens with the post settings sidebar visible, because that is where the excerpt, categories and featured image are. It only happens when a text arrives from Quevedo, and not on small screens or in distraction-free mode, where the sidebar would cover the text.
- Leaving the writing stage saves a revision, so a clean copy of the text is kept.

## The editor

It should be completely obvious to use, like a word processor from the nineties.

- A separate full-screen editor, outside the block editor. It is not an editor embedded in the site's pages.
- A toolbar of elements, not styles: this is bold, this is a link, this is a heading. No sizes, colors, alignment or any other design setting.
- An allow list by design: the editor only has what it needs, instead of hiding parts of a bigger one.
- The writer never sees or needs to know about blocks.
- Images belong to the layout stage, not to writing.
- The toolbar has, in this order: Text, H2 to H6, bulleted list, numbered list, quote, code, bold, italic, and link. There is no H1, because that is the title: a pasted H1 becomes an H2.
- When the toolbar does not fit, the least used elements move to a "⋯" menu, starting with the lower heading levels. Text, bold, italic, and link are always visible. On small screens the tools have their own line.
- Writing environments, in the style of Typora: light, sepia (with a serif typeface), and dark. They are chosen with small two-color circles. They do not try to match the site's theme. Each user's choice is kept in their profile, in a single user meta for all the editor settings (`quevedo_editor_settings`), so it is the same on any computer. There is no settings screen for it.
- It saves on its own, and there is no save button, because it would suggest that anything not saved by hand is lost. The status text is in the bottom left corner, out of the way: an empty text says "Saves automatically as you write", and a saved one "✓ Saved". Cmd+S or Ctrl+S saves right away.
- Without a connection, the writer can go on writing. The open tab keeps trying to save, waiting up to a minute between attempts, and tries at once when the connection comes back. If the text was changed somewhere else in the meantime, it asks which version to keep.
- It has to work well on phones, with the toolbar and the status always visible above the on-screen keyboard.
- Markdown shortcuts (`##`, `-`, `>`, `1.`, and asterisks for bold and italic) also work for those who know them, but nobody needs them. The guide lists them.
- Code is part of the text: whoever writes a tutorial needs the example in its place. It is the code block of WordPress (`core/code`), with plain text only. No syntax colors or languages, which belong to the layout stage, and no code inside a sentence.
- No separator or tables.
- While it loads, it shows the shape of the page (the toolbar, the title, and some lines if there is text) in the color theme of the user, and then it fades into the editor. Without it, the loading was a series of flashes.
- What is pasted keeps its text and loses what Quevedo does not have. Images are left out, with a notice that says when to add them, and their captions stay. Each row of a table becomes a paragraph, with its cells separated by "|". Code keeps its lines and spaces. The same goes for Markdown and for blocks copied from the block editor.

## Getting in

- A "Write" button in the admin bar opens an empty text ready to write. "New post" is not changed: it still opens the block editor.
- A top-level "Writing" menu with three entries: "Writing Room", the list of texts being written, which is also what the menu itself opens; "Write", the empty editor; and "Quevedo Settings", only for administrators. The list has a "Write" button above it.
- The list is a standard WordPress table (`WP_List_Table`), like the list of posts, because people already know how to use it. The editor is something new and has its own design; the list is not. Its columns are title (or first words), author, words and date, and the last changed text goes first. The actions appear under the title when pointing at a row: "Keep writing", "Move to editing" and "Trash". It has search, bulk actions, and 20 texts per page, but no "Screen Options", which would save settings for each user.
- The filters above the list are "All", "Mine", "Ready for editing" and "Trash". The trash is the one of WordPress, but it only shows the texts that were in the writing stage, so a text is recovered in the same place where it was deleted. It goes back to the state it had.
- The back arrow of the editor saves and goes back to the list.
- Quevedo has its own icon, a quill, in the menu, the admin bar and the "Write" button. On small screens the admin bar shows only the quill, next to "+", and it opens the list.
- Leaving the writing stage always goes through the same confirmation, a small dialog over the list or the editor, which offers to keep writing. A direct link to the block editor opens it over the list.
- The lock does not tell apart the devices of the same person. An editor left open loads the latest version by itself if the text changes somewhere else, and if there are changes in both places it asks which one to keep. The other one is kept in the revisions.
- Only one person writes in a text at a time, using the post lock of WordPress. Opening, reviewing or trashing a text that somebody else has open says who it is, and offers to cancel or take over. There is no preview, unlike in WordPress. Whoever loses the text sees it on the screen, and any change not yet saved is kept as a revision.

Details:

- A new text opens with the cursor in the body. The title is optional until the text leaves Quevedo.

## The words

The process has three steps, always with the same words: **write, edit, publish**. The welcome, the readme, the guide and the video all tell the same story.

| What it is | English | Spanish |
| --- | --- | --- |
| The menu | Writing | Escritura |
| The list | Writing Room | Sala de escritura |
| What is written in Quevedo | text | texto |
| What it becomes in WordPress | post | entrada |
| Start a text | Write | Escribir |
| Link in the list of posts | In progress | En escritura |
| Way out, in the list and in the editor | Move to editing | Pasar a edición |
| Way out for people who cannot publish | Ready for editing | Listo para editar |
| Cancel the way out, or go back to writing a text that is ready | Keep writing | Seguir escribiendo |

- In Quevedo there are texts, and in WordPress there are posts. In English, only in the singular: "texts" sounds like phone messages, so the plural is "items", or nothing.
- The English has to sound like English, not like translated Spanish. "In writing", for example, means "por escrito".
- In Quevedo you write, you do not edit. "Edit" is only for what comes after, so the list says "Last modified 5 minutes ago".
- Do not say "blocks", "status", or "draft" about something that is in Quevedo. The block editor is "WordPress".
- Not "Edit post" for the way out: next to an unfinished text, it looks like the way to go on with it.

## The welcome

The Writing Room explains the three steps while it is empty, because people do not read. After activating the plugin (not together with others), it goes there. There is no welcome window: it would say the same twice. When the room has texts, "How it works" goes to the guide, which starts with the same explanation. The steps do not say who edits and publishes the post, because it may not be the person who writes.

## The look

The explanation of the three steps has some personality of its own, instead of blending in with WordPress. It is a rounded box with one picture for each step, made by Nilo in the style of the plugin's icon (`img/write.png`, `img/edit.png` and `img/publish.png`). They show the trade of making books:

1. **Write:** the manuscript, being written with the quill.
2. **Edit:** the type case, composing the page piece by piece.
3. **Publish:** the printing press, a traditional one like Gutenberg's.

- The metaphor is in the pictures, not in the words: the buttons still say write, edit and publish.
- The drawing of Quevedo in the settings page sets the style.
- The personality goes in the empty room and in the guide. The list and the editor stay plain, because that is where people work.

## What happens to the current plugin

Version 2.0 was a full remake: general settings that make sense for writers, plus the word processor.

| Feature in 1.5 | Since 2.0 |
| --- | --- |
| Disable author archives | Kept |
| Disable tags, post formats, date archives and attachment pages | Kept, as general settings |
| Simplify editor blocks | Removed: it restricted the block editor, which is now the layout stage and needs all the blocks. Writing without distractions is the job of the word processor |
| Default featured image | Deprecated, to be removed in a later version. Sites that already have an image set keep the option, with a notice asking them to remove it because it will stop working. Everyone else no longer sees it. The same image on hundreds of posts adds little; a default image makes more sense for sharing, and that is a job for an SEO plugin |
| Featured image in Open Graph and Twitter metadata | Removed, for the same reason: it is a job for an SEO plugin |
| `[year]` and `[lipsum]` shortcodes | Kept working, because sites use them, but only if no other plugin has declared them. They are not part of writing, so they are not offered in the editor or listed in the settings, only mentioned in the readme |

## Writing for others

Added in 2.1: a user role, "Writer" (`quevedo_writer`), for people who only write.

- It can do the same as the Contributor role of WordPress (`read`, `edit_posts` and `delete_posts`, with `level_0` and `level_1`): write, but not publish or upload files. It marks the text as ready for editing, and someone with more responsibility lays it out and publishes it.
- WordPress only lists as authors the users with a level above 0. Versions 2.1 and 2.2 created the role without levels, so 2.2.1 adds them, once, to the role and to its users.
- It only sees the Writing Room, the editor, the guide and its own profile. Any other screen goes to the Writing Room, also after logging in, and the menus and links to other screens are hidden. The exception is the Customizer: whoever types its address sees the usual WordPress notice about permissions.
- This only hides screens; what the role can do depends on its permissions. A user who also has another role that can publish sees the whole admin.
- The role is created when the plugin runs, so sites that update also get it. It stays when the plugin is deactivated. Deleting the plugin removes it, and its users become contributors.
- The benefit is that the text never leaves WordPress, instead of being drafted in Google Docs and copied over.
- Comments are the gap: Google Docs lets a reviewer comment on a sentence, and Quevedo would need some answer to that.

## Out of scope

- **A desktop app** that writes offline and syncs with WordPress, in the spirit of Windows Live Writer. Attractive, but a lot of work in a crowded field.
- **An editor inside the site's front end.** Replaced by the full-screen editor.
- **A separate CMS** forked from b2/cafelog.
- **Working offline, or keeping a copy of the unsaved text in the browser.** The open tab already keeps trying to save. What is left is the browser closing suddenly without a connection, too rare to justify something this complex to maintain.

## The mark

A custom post status, `quevedo-writing`. It works because nothing in the writing stage is published and the block editor never opens a text that has it.

- When the plugin is deactivated, all the texts in the writing stage become drafts, because WordPress would not show them anywhere. Reactivating it does not bring them back to the list. Deleting the plugin's files without deactivating it skips this step.
- WordPress fixes the permalink of any post that is not a draft, so the first words of the title would stay in it. It is cleared when the text leaves the stage.
- A text restored from the trash goes back to the writing stage.
- An editor left open in another tab cannot change a text that has already left the stage.

### The ready mark

For people who cannot publish. The text stays in the writing stage, with the same post status, and gets a post meta:

- **Name:** `_quevedo_ready`. The underscore hides it from the custom fields.
- **Content:** the date when it was marked, in UTC, like `2026-12-23 18:40:00`. A text without it is still being written.
- **It is deleted** when somebody keeps writing the text, when it moves to editing, and when the plugin is deactivated. The trash keeps it.

How it works:

- A text that is ready is not open for writing: opening it asks first, and "Keep writing" removes the mark. Both the writer and whoever can publish can do it, so this is also how a text is sent back.
- A text that is ready cannot be locked. Marking it releases it, and an editor that is closing or open in another tab cannot lock it again, so whoever edits it can take it right away.
- People who can publish see the number of texts that are ready in the menu. The list has a filter for them, those that have waited longest first.
- Once the text has moved to editing it does not come back, as always.
- There are no notices by email and no comments for the writer.

## Research: the editing engine

Looked into on 2026-12-23. The reference is the reply box of the WordPress.org support forums: a small toolbar of elements that saves blocks.

- The forums use [Blocks Everywhere](https://github.com/Automattic/blocks-everywhere), by Automattic, which is built on [isolated-block-editor](https://github.com/Automattic/isolated-block-editor).
- **Blocks Everywhere is not a good dependency.** Its README says it is deprecated, not maintained and only a historical reference, although it still got fixes in October 2026. It is also made for comments, bbPress and BuddyPress, not for posts.
- **isolated-block-editor is a risky one.** It still gets releases (2.31.0, October 2026), but it calls itself experimental and is tied to specific versions of the Gutenberg packages.
- **WordPress already includes the pieces.** The `wp-block-editor` script has the canvas, the block toolbar and a fixed toolbar setting, and there is an [official guide](https://github.com/WordPress/gutenberg/blob/trunk/docs/how-to-guides/platform/custom-block-editor.md) to building a custom editor with them. Checked in the files of WordPress 7.1.4.

The editor is built on the components included in WordPress. The engine is maintained by core and there is nothing to bundle; Quevedo only maintains its own toolbar, screen, and saving. The risk was that it would still feel like blocks and not like a word processor, and the prototype answered that.

## What the prototype showed

The prototype became the editor of 2.0, in the folder `writer/`. Nilo tried it on a computer and on an Android phone on 2026-12-23. The writing experience is much better than the block editor's, and on the phone much better than WordPress's own editor.

- Selecting across paragraphs, and applying bold or quote to the selection, works like in a word processor.
- Cmd+A selects the whole text at once. WordPress selects only the paragraph the first time. If there is a list at the start or the end, whole elements are selected, and formats like bold are not available. The same happens in WordPress 7.0 and 7.1 with any text of more than one element.
- Tried on older versions of WordPress on 2026-12-23: it works on 7.0, 7.1 and 7.2. On 6.9 and before, the editor opens but there is nowhere to write the text.
- Pasted text loses colors and sizes, and keeps links, lists, and headings.
- WordPress does not clean up pasted images, code, and tables well when their blocks are missing, so `paste.js` prepares them first.
- WordPress refuses to save a post with no title and no content. The writer needs an exception, or deleted text comes back.
- Several details rely on internal parts of the block editor (hiding its interface, the slots of the formatting buttons, the styles of the canvas), so it has to be tested with every WordPress release.

Still to polish:

- Not tried on an iPhone, or on Safari itself. All the tests pass on Chrome, Firefox and WebKit, the engine of Safari.
- On Firefox, typing over a selection of several paragraphs loses the first letter. The block editor has the same problem.

## First test

The first version should be enough for Nilo to write a real post with it, from the empty page to published.
