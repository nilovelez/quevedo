# Product design

Where Quevedo could go after 1.5. This is a design document, not a development plan: it records the concept, what is settled, and what is still open. Nothing here is implemented or scheduled.

Started on 2026-12-23 from a conversation between Nilo and Claude. Items marked **(proposal)** came up in that conversation but Nilo has not confirmed them.

## The idea

**A word processor for WordPress.**

Word processors and layout programs used to be separate tools: you wrote the text in one and laid it out in the other. WordPress worked that way too: the classic editor held the text and the theme took care of the design. Page builders, and then the block editor, merged writing and layout into a single step.

Quevedo would add the missing step back. It is a place to write the text, before the block editor, with nothing in it that is not about writing. Page builders extended a basic editor with layout tools; this does the opposite, and adds a basic editor to a WordPress that already has the layout tools.

## Who it is for

- **First: the solo blogger.** One person who writes all the content of their own site and mostly publishes text. The model is a columnist: nobody else touches their articles.
- **Later: sites where some people write and others publish.** Community blogs, schools where students write and teachers approve, associations. See [Later: writing for others](#later-writing-for-others).

## The problem

- Going into WordPress to write means walking past plugin updates, half-finished drafts and settings. It is easy to end up fixing something else and not writing.
- The block editor asks for layout decisions while you are still writing.
- Writing somewhere else (a Markdown editor, Google Docs) avoids both, but the text then has to be copied into WordPress.

## The journey of a text

1. **Writing.** The text is created in Quevedo and can only contain basic elements. It carries a mark that says it is in the writing stage.
2. **Leaving Quevedo.** The writer decides the text is finished and it moves on to WordPress.
3. **Layout and publishing.** From here it is a normal WordPress post, edited in the block editor: images, columns, colors, whatever it needs.

Rules:

- **It is one way.** Once a text leaves the writing stage, it cannot be opened in Quevedo again. This avoids having to deal with blocks and styles that Quevedo does not understand.
- **Quevedo only holds unpublished texts.** Its list is what is still being written, never a mix of drafts and published posts. Corrections after publishing are made in the block editor.
- **Texts in the writing stage are visible in WordPress.** Opening one in the block editor shows a warning and asks whether to move it to the next stage. Accepting removes the mark.
- **The result is a normal post.** Texts are saved as standard WordPress blocks. If the plugin is removed, the content stays intact.

Details **(proposal)**:

- Two ways out: publish as is, for posts that are only text and need no layout, or move to draft to work on the layout. Both are final.
- The warning in the block editor also offers "Keep writing in Quevedo".
- Leaving the writing stage saves a revision, so a clean copy of the text is kept.
- When opening a text, Quevedo checks that it only has elements it knows, because other plugins or the mobile app could have changed it. If not, it says so and leaves the content alone.

## The editor

It should be completely obvious to use, like a word processor from the nineties.

- A separate full-screen editor, outside the block editor. It is not an editor embedded in the site's pages.
- A toolbar of elements, not styles: this is bold, this is a link, this is a heading. No sizes, colors, alignment or any other design setting.
- An allow list by design: the editor only has what it needs, instead of hiding parts of a bigger one.
- The writer never sees or needs to know about blocks.
- Images belong to the layout stage, not to writing.
- Three or four writing environments to choose from, in the style of Typora: for example, white background with a modern sans serif, cream background with a traditional serif, and dark. They do not try to match the site's theme.

Details **(proposal)**:

- Elements: bold, italic, link, two heading levels, bulleted and numbered lists, and quote. Not sure about code and separator. No tables.
- Markdown shortcuts (`##`, `-`, `>`) also work for those who know them, but nobody needs them.

## Getting in

- A button in the admin bar, clearly different from "New post", opens an empty text ready to write.
- A menu in the dashboard lists the texts being written.

Details **(proposal)**:

- The menu is a top-level one, not a subsection of Posts, because for a writer-only user it would be the only one.
- A new text opens with the cursor in the body. The title is optional until the text leaves Quevedo.

## What happens to the current plugin

The direction is a full remake: general settings that make sense for writers, plus the word processor.

| Feature in 1.5 | Direction |
| --- | --- |
| Disable author archives | Keep |
| Disable tags, post formats, date archives and attachment pages | Probably keep, as general settings. To be reviewed one by one |
| Simplify editor blocks | Superseded by the word processor. See the open questions |
| Default featured image | Remove, probably. The same image on hundreds of posts adds little; a default image makes more sense for sharing, and that is a job for an SEO plugin |
| Featured image in Open Graph and Twitter metadata | To be decided, together with the default image |
| `[year]` shortcode | Keep it working for existing sites, but remove it from the settings page and the documentation |
| `[lipsum]` shortcode | Remove from the settings page and the documentation. To be decided whether it keeps working |

## Later: writing for others

Not part of the first version, but the design should not get in its way.

- A writer role that only sees Quevedo: no dashboard, no other menus.
- It cannot publish. It hands the text over for review, and someone with more responsibility lays it out and publishes it.
- The core Contributor role is close to this: it can write and submit for review, but not publish or upload files.
- The benefit is that the text never leaves WordPress, instead of being drafted in Google Docs and copied over.
- Comments are the gap: Google Docs lets a reviewer comment on a sentence, and Quevedo would need some answer to that.

## Out of scope

- **A desktop app** that writes offline and syncs with WordPress, in the spirit of Windows Live Writer. Attractive, but a lot of work in a crowded field.
- **An editor inside the site's front end.** Replaced by the full-screen editor.
- **A separate CMS** forked from b2/cafelog.

## Open questions

- **The mark.** Custom post status, post meta or something else. A status is possible because nothing in the writing stage is published, but the block editor has never integrated custom statuses well.
- **The way out.** Are there two exits (publish as is, or go to layout), or does everything go through draft?
- **Returning a text to its writer.** If an editor wants changes before any layout work, can it go back to the writing stage? Only matters for teams.
- **Simplify editor blocks.** It restricts the block editor for all posts, which is now the layout stage and needs the full set of blocks. Remove it, or keep it as an independent option?
- **Existing sites.** What happens on update to sites that use a feature that is going away, especially the default featured image?
- **Categories, excerpt and slug.** Does Quevedo ask for them when the text is finished, or are they left to WordPress?
- **Autosave and lost connections.** The editor must not lose text, but how far does it go when offline?
- **The editing engine.** An existing library, the TinyMCE included in WordPress, or a stripped-down block editor. Not one written from scratch.
- **The current backlog.** Both items in `BACKLOG.md` are about the default featured image, so they may no longer be worth doing.

## First test

The first version should be enough for Nilo to write a real post with it, from the empty page to published.
