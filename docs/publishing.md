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

**Coming soon** hides posts and pages. **Maintenance** shows the maintenance notice with HTTP 503 and hides article media. The owner can still edit. Switch to Welcome, Personal or Blog in Appearance to test direct URLs. Moving an entry to trash removes public access immediately. Restoration is planned for 0.8.

Use slash-separated categories such as `Technology / Home lab` and comma-separated tags. A parent category filter includes its children. The tag filter matches a whole tag. Search matches titles, addresses and tags. Excerpts and the featured flag are saved for later display.

## Markdown and preview

The editor and public page use one CommonMark renderer with GitHub-flavored tables, task lists, strikethrough and autolinks. Indicate the language on a fenced code block for local syntax highlighting of supported languages. Each block has a copy control. The preview updates as you type. Raw HTML is escaped, unsafe link schemes are disabled and unsupported image destinations are replaced with a notice.

**Import Markdown** accepts a UTF-8 `.md` or `.markdown` file up to 1 MiB. Each import creates a draft. The first level-one heading or filename suggests the title. Duplicate slugs get numbered suffixes. The original heading remains in the body. Text uses LF line endings and an initial UTF-8 byte order mark is removed on import.

**Export Markdown** downloads the last saved source. Metadata, passwords and image binaries are not included. Editing the downloaded file has no effect until it is imported. The editor preserves surrounding whitespace. A draft from another installation may need its media references reinserted before saving.

## Images and covers

Use [Media](http://127.0.0.1:8080/admin/media) to upload, rename or update alternative text on JPEG, PNG, WebP and GIF files up to 5 MiB and 8192 pixels per side. You can also upload from the editor. Select **Image** to insert an existing item at the cursor. A cover is selected separately. Inserted Markdown stores the alternative text at the time of insertion. Update that text directly in the Markdown when needed.

The syntax is `![Description](media:token)`, where the library supplies the token. Only media attached to the requested entry can load through that entry's URL. If the same image is used on multiple entries, it is accessible through each entry according to that entry's visibility. Media stays outside the File-bin. Unused items can be removed from the library. The bytes remain on the media mount. Entries in trash retain their references.

## Later milestones

The feed, RSS and live file cards are planned for 0.6. The Blog homepage remains an empty state in 0.5. A file placeholder such as `{{file:example-config}}` currently renders as text. Scheduled publishing, series, advanced Markdown features, external embeds and galleries are deferred beyond v1.
