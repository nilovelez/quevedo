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
2. **Finishing.** The writer decides the text is finished. What happens next depends on their permissions:
   - **Users who can publish** go to the block editor with the text open, for the final review. The text leaves Quevedo.
   - **Users who cannot publish** go back to the list in Quevedo, where the text is now marked as ready to publish. Someone with permission takes it from there.
3. **Final review, layout and publishing.** From here it is a normal WordPress post in the block editor. This is where it gets its categories, excerpt and featured image, and any layout it needs.

Rules:

- **It is one way.** Once a text leaves the writing stage, it cannot be opened in Quevedo again. This avoids having to deal with blocks and styles that Quevedo does not understand.
- **Quevedo never publishes.** Every text goes through the block editor before it is published, so Quevedo does not need to ask for categories, excerpt or featured image.
- **Quevedo only holds unpublished texts.** Its list is what is still being written, never a mix of drafts and published posts. Corrections after publishing are made in the block editor.
- **Texts in the writing stage are visible in WordPress.** Opening one in the block editor shows a warning and asks whether to move it to the next stage. Accepting removes the mark.
- **The result is a normal post.** Texts are saved as standard WordPress blocks. If the plugin is removed, the content stays intact.

Details **(proposal)**:

- The block editor opens with the post settings sidebar visible, because that is where the excerpt, categories and featured image are.
- A text marked as ready is still in Quevedo, so it can go back to writing if the reviewer asks for changes. It only leaves for good when someone with permission opens it in the block editor and accepts the warning.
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
| Default featured image | Deprecate, then remove after a couple of versions. Sites that already have an image set keep the option, with a notice asking them to remove it because it will stop working. Everyone else no longer sees it. The same image on hundreds of posts adds little; a default image makes more sense for sharing, and that is a job for an SEO plugin |
| Featured image in Open Graph and Twitter metadata | Remove, for the same reason: it is a job for an SEO plugin |
| `[year]` and `[lipsum]` shortcodes | Leave as they are for now. They could be offered inside the editor as small utilities, without turning it into an editor where everything is a shortcode |

## Later: writing for others

Not part of the first version, but the design should not get in its way.

- A writer role that only sees Quevedo: no dashboard, no other menus.
- It cannot publish. It marks the text as ready to publish, and someone with more responsibility lays it out and publishes it.
- The core Contributor role is close to this: it can write and submit for review, but not publish or upload files.
- The benefit is that the text never leaves WordPress, instead of being drafted in Google Docs and copied over.
- Comments are the gap: Google Docs lets a reviewer comment on a sentence, and Quevedo would need some answer to that.

## Out of scope

- **A desktop app** that writes offline and syncs with WordPress, in the spirit of Windows Live Writer. Attractive, but a lot of work in a crowded field.
- **An editor inside the site's front end.** Replaced by the full-screen editor.
- **A separate CMS** forked from b2/cafelog.

## Open questions

- **The mark.** Custom post status, post meta or something else. A status is possible because nothing in the writing stage is published, but the block editor has never integrated custom statuses well.
- **The ready mark.** Can the writer still edit a text marked as ready? Can it go back to writing, also after it reaches the block editor? It depends on how the post status ends up working, so it waits until there is something to try.
- **Shortcodes in the editor.** `[year]` always returns the current year, so an article that uses it would change every January. Is it useful inside a post?
- **Simplify editor blocks.** It restricts the block editor for all posts, which is now the layout stage and needs the full set of blocks. Remove it, or keep it as an independent option?
- **Autosave and lost connections.** The editor must not lose text, but how far does it go when offline?
- **The editing engine.** See the research below. The proposal needs a prototype before deciding.

## Research: the editing engine

Looked into on 2026-12-23. The reference is the reply box of the WordPress.org support forums: a small toolbar of elements that saves blocks.

- The forums use [Blocks Everywhere](https://github.com/Automattic/blocks-everywhere), by Automattic, which is built on [isolated-block-editor](https://github.com/Automattic/isolated-block-editor).
- **Blocks Everywhere is not a good dependency.** Its README says it is deprecated, not maintained and only a historical reference, although it still got fixes in October 2026. It is also made for comments, bbPress and BuddyPress, not for posts.
- **isolated-block-editor is a risky one.** It still gets releases (2.31.0, October 2026), but it calls itself experimental and is tied to specific versions of the Gutenberg packages.
- **WordPress already includes the pieces.** The `wp-block-editor` script has the canvas, the block toolbar and a fixed toolbar setting, and there is an [official guide](https://github.com/WordPress/gutenberg/blob/trunk/docs/how-to-guides/platform/custom-block-editor.md) to building a custom editor with them. Checked in the files of WordPress 7.1.4, not tried.

**(proposal)** Build the editor on the components included in WordPress. The engine is maintained by core and there is nothing to bundle; Quevedo only maintains its own toolbar, screen, and saving. The risk is that it still feels like blocks and not like a word processor, for example when selecting text across paragraphs. That is what a prototype has to answer.

## First test

The first version should be enough for Nilo to write a real post with it, from the empty page to published.
