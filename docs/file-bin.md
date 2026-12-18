# Wrenderr - File-bin

## Upload and organize

Sign in and open [File-bin](http://127.0.0.1:8080/admin/files). Choose files, drop files on the upload box or paste a screenshot into the page. Set a folder such as `Projects/Examples` and choose Upload. The browser sends up to three requests concurrently. Uploads start private. Interrupted files must be selected again. The local build accepts up to 1 GiB per file. Allow temporary disk space for Nginx and PHP and check upstream limits separately.

A same-folder conflict creates a numbered name such as `photo (2).gif`. Identical contents and matching names in different folders are allowed. Open an item to rename it, move it by changing the folder, edit its tags, public description and private notes, or explicitly replace the contents. Replacement overwrites the original file, preserving its ID, alias, access rules and download count. Keep your own copy of important data.

Search checks name, path, alias, tags, description and notes. Filter by state and sort by newest, name, folder, size or downloads. The indexed size includes retained files in trash and excludes missing files. Select rows on the current page to set their expiration or move them to trash. Trash immediately blocks delivery and hides items from the active list. The original paths remain reserved and bytes stay on disk. Use the [Recycle bin](administration.md#operations-in-08) to restore privately or permanently delete. Rescan after restoring if host files changed.

## Host imports

Copy ordinary files into the host directory mapped to `/files`. For large transfers, stage under a hidden name and rename after the copy finishes. Keep the mount private and avoid editing files in place while they are being delivered. The scanner skips dot-prefixed names, filesystem links and names that are not portable. Folder paths use forward slashes. The app does not run an SSH server.

Choose **Rescan storage** or wait for the scheduled scan. The default is five minutes. **Storage settings** accepts 1–1440 minutes and a default expiration for new browser uploads and collections. Scheduled scans skip stable files. Manual scans recheck contents. The scanner lists nested files by relative path, preserves a moved file's link when its filesystem identity and SHA-256 match uniquely, and flags missing files. Cross-device moves or ambiguous matches can create new pending records. An unavailable mount pauses scanning. Restore the original mount and marker, then rescan.

Filter by **Pending**. Review the owner copy, choose **Approve as private**, then explicitly choose a sharing mode and save. New imports and externally changed contents require review. Delivery checks the digest of the opened file before streaming, which can delay the first byte of large downloads. Renaming or copying a file via SSH never creates an automatically public link for new content.

## Share access

Both files and collections use a permanent random identifier. An optional alias starts with a letter and accepts up to 64 letters, digits, underscores or hyphens. The 20-character lowercase hexadecimal ID namespace is reserved. Changing or removing an alias leaves the original ID working. Use **Disabled** or **Private** to revoke sharing.

| Route | Behavior |
| --- | --- |
| `/f/{id}` | Details, password prompt, collection or configured opening behavior |
| `/d/{id}` | Attachment download. Single-use shares require the explicit form POST. |
| `/raw/{id}` | Inline PNG, JPEG, WebP or GIF. Other content is served as sandboxed plain text. |
| `/preview/{id}` | Inline raster image or animated GIF for unlimited shares |

Private files are available only through owner controls. Unlisted links are accessible to anyone who knows the link. Password links require a separate password of 8 characters minimum and 72 bytes maximum. Unlock the details page first. A browser session holds the grant. Changing the password invalidates earlier grants. Ten incorrect attempts on one share trigger a five-minute throttle.

Details and HEAD requests do not spend downloads. Raw and direct transfers each consume one download when authorized, even if the transfer is interrupted. Unlimited shares can open an immediate download or inline preview. Any limit disables previews and automatic download. A limit of one also blocks raw access and GET downloads. The counter includes past downloads and survives replacement. Raise the total limit to allow more downloads. Expiration uses the effective site timezone. Presets run from the current save time. Expired, disabled, private, missing and exhausted shares return 404 and remain in owner storage.

## Collections and site modes

Create a collection, select reviewed files, set access and save. Members keep independent links. A collection password controls entry through the collection. Protect each file separately if its own link also needs a password. Visitors see only eligible members. A locked file's name is hidden until unlocked. Member routes append the numeric member ID to the collection URL and check both policies. The tighter restrictions apply. A successful transfer spends one download on both the file and collection.

In **Appearance**, choose whether to disable sharing independently during coming soon or maintenance. Both switches default off. Maintenance takes precedence. A file or collection can opt in during either or both modes. Both the collection and member must qualify. These exceptions never bypass visibility, passwords, expiration or quotas.

ZIP downloads, folder uploads, additional previews, ShareX and upload API integration are outside v1. See [live file cards](publishing.md#live-file-cards) for sharing a file in Markdown.
