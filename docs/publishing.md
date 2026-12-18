# Wrenderr - Publishing

## Write a post or a standalone page

Sign in at [Writing](http://127.0.0.1:8080/admin/writing). Choose **New post** or **New page**. Enter a title and optional slug. Save explicitly to store the Markdown and metadata in SQLite. A preview does not save a draft. The browser warns before leaving a changed editor. A stale revision returns HTTP 409 so that a second tab cannot overwrite a newer save. Copy any unsaved changes before reopening the latest version.

Posts use `/blog/{slug}` and pages use `/pages/{slug}`. A blank slug is derived from the title. Use lowercase letters, digits and hyphens for custom slugs. Old addresses remain reserved for the entry. A previous address redirects to the current URL only for a published entry. Unlisted and protected entries require the current link.

| Visibility | What visitors see |
| --- | --- |
| Draft | No public entry or media. Review in the editor. |
| Published | Direct access. A page can opt into the main navigation. |
| Unlisted | Direct access without a navigation listing or old-slug redirects. |
| Password protected | A password prompt with no article title or content. Set a separate password of at least 8 characters and at most 72 bytes. |

**Coming soon** hides posts and pages. **Maintenance** shows the maintenance notice with HTTP 503 and hides article media. The owner can still edit. Switch to Welcome, Personal or Blog in Appearance to test direct URLs. Moving an entry to trash removes public access immediately. Use the [Recycle bin](administration.md#operations-in-08) to recover a draft.

Use slash-separated categories such as `Technology / Home lab` and comma-separated tags. A parent category filter includes its children. The tag filter matches a whole tag. Search matches titles, addresses and tags. Add an excerpt for the blog and RSS. Mark a post as featured to place it before ordinary posts in the blog.

## Markdown and preview

The editor and public page use one CommonMark renderer with GitHub-flavored tables, task lists, strikethrough and autolinks. Indicate the language on a fenced code block for local syntax highlighting of supported languages. Each block has a copy control. The preview updates as you type. Raw HTML is escaped, unsafe link schemes are disabled and unsupported image destinations are replaced with a notice.

**Import Markdown** accepts a UTF-8 `.md` or `.markdown` file up to 1 MiB. Each import creates a draft. The first level-one heading or filename suggests the title. Duplicate slugs get numbered suffixes. The original heading remains in the body. Text uses LF line endings and an initial UTF-8 byte order mark is removed on import.

**Export Markdown** downloads the last saved source. Metadata, passwords and image binaries are not included. Editing the downloaded file has no effect until it is imported. The editor preserves surrounding whitespace. A draft from another installation may need its media references reinserted before saving.

## Images and covers

Use [Media](http://127.0.0.1:8080/admin/media) to upload, rename or update alternative text on JPEG, PNG, WebP and GIF files up to 5 MiB and 8192 pixels per side. You can also upload from the editor. Select **Image** to insert an existing item at the cursor. A cover is selected separately. Inserted Markdown stores the alternative text at the time of insertion. Update that text directly in the Markdown when needed.

The syntax is `![Description](media:token)`, where the library supplies the token. Only media attached to the requested entry can load through that entry's URL. If the same image is used on multiple entries, it is accessible through each entry according to that entry's visibility. Media stays outside the File-bin. Unused items can be removed from the library. The bytes remain on the media mount until permanently deleted in the Recycle bin. Entries in trash retain their references.

## Blog and RSS

Open [Blog](http://127.0.0.1:8080/blog) to see ten published posts per page, newest first within each group. Choose Blog in Appearance to show the same list at the site root. The Blog introduction applies to both addresses. The old default message “No posts yet.” appears only on an empty feed.

[RSS](http://127.0.0.1:8080/rss.xml) lists the latest 20 published posts in publication order. Links use the origin saved at setup. Changing a slug preserves the item identifier. Only explicit excerpts are included, so a reader must open the entry to see its body and live cards. Standalone pages and restricted posts stay out of both lists. Coming soon returns 404 for both feed addresses. Maintenance returns 503. Copies saved by subscribers can outlive a visibility change.

## Live file cards

In Writing, select a File-bin share code or alias in the Markdown and choose **File card**, or type `{{file:example-config}}`. Review the preview and publish. Use backticks to show the syntax literally. Links and image descriptions do not expand cards.

A card shares the file link with everyone who can read the entry. Prefer the permanent code because an alias can change or be reassigned. The link opens the current share, including its configured delivery behavior. Replacing the file updates the card on the next read. Password links show an unlock prompt without file details. Limited downloads require a separate action. Private, missing, expired, disabled, exhausted and trashed shares show **File unavailable**. Collections are unsupported.

## Later milestones

Scheduled publishing, series, advanced Markdown features, external embeds and galleries are deferred beyond v1.
