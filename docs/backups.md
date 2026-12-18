# Wrenderr - Backups and restoration

## Create and protect a copy

1. Sign in and open **Backups** in administration. For a current File-bin copy, run **Rescan storage** first. Finish pending edits and pause direct host writes.
2. Select the components you need. Choose **Create ZIP** and wait for the archive to appear under **Saved archives**. Large operations can block File-bin changes and may exceed request or memory limits.
3. Choose **Download**. Store an independently protected copy away from the Docker host. Test recovery on disposable mounts before relying on the archive.

Archives are unencrypted. Treat every copy as private. File-bin and publishing data may contain password hashes, notes, unlisted URLs, unpublished work and trashed items. Only import trusted archives from a protected source. SHA-256 checks detect corruption but cannot authenticate the sender.

## Schedule copies

Select the components, expand **Schedule this selection**, choose daily, weekly or monthly, enter a retention count from 1 through 365 and choose **Add schedule**. Repeat for other selections. For example, keep 14 daily site and writing copies and eight weekly copies that also include media and File-bin bytes.

The first run is due on the next scheduler tick. Each successful run sets the next due time one day, week or month ahead in the effective timezone. Short months use the last valid day. A missed run executes once when the scheduler resumes. A failed job shows a warning and retries after an hour. Check the mount markers, permissions, available space and whether any indexed files changed. Each schedule prunes only its tracked copies after a new archive passes verification. **Stop schedule** keeps the archives already created. Manage manual copies privately on the host.

## What travels

| Selection | Contents and effects |
| --- | --- |
| Site and sharing settings | Name, origin URL, stored timezone, scan interval and default expiration. Leave this out when moving to a new domain and set the destination details during setup. |
| Branding and theme choices | Active branding images, colors, typography and theme names. Copy custom theme folders separately. Missing themes fall back to the bundled choices. |
| Navigation and footer | Configured links and footer text. Automatic page navigation follows the page records. |
| Homepage and maintenance | Mode, sections, launch time, maintenance notice and visibility switches. Check these before making the site accessible. |
| Posts or pages | Each kind replaces its own records including Markdown, redirects, publication state, image references and access rules. Include media for referenced images. Conflicting IDs across kinds require restoring both together. |
| Categories and writing tags | Each replaces its own assignments across posts and pages by kind and slug. Unselected assignments survive for matching entries. Include both with writing to preserve classification on a new site. |
| Media | Library records and image bytes. Missing referenced items block restore. Include the matching writing or use a different copy. |
| File records and limits | Indexed paths, hashes, share rules, tags, download counts and limits. Missing or different bytes mark a record missing and prevent delivery. Review and rescan after copying the correct bytes. |
| Collections | Collection rules, counters and membership by file code. Include file records if a member is absent. |
| Physical File-bin copies | Indexed files present at backup time. This includes retained trash. Restoring bytes alone grants no new share permissions. Rescan and review changed or new files. |
| Activity logs | Dated event names. Restoring replaces the log and records the restore. |
| Anonymous counters | UTC daily view, download and requested byte totals. These do not change link allowances. |
| Application error log | The application.log file when present. Other host logs and the installation probe are excluded. |
| Owner password hash | Explicit opt-in for an existing site. Replaces the password and clears lockout. Fresh setup always requires a new password. |

The application key, setup token, proxy secrets, deployment variables, mount markers, sessions, jobs, schedules and other backups stay outside the archive. Preserve your original deployment configuration separately. Release preferences, retention windows and health timestamps stay local. Older schedules keep their original selections. Create a new schedule to include activity or anonymous counters. Download counts stay with the limits they enforce.

## Restore

1. Restrict access during recovery. Before replacing existing data, take an independent copy of the destination. Pause edits, direct writes and other operations. Allow space for the ZIP, restored files and temporary copies of overwritten files.
2. Copy a trusted ZIP into the destination backups mount. Use a simple filename such as `recovery.zip` with letters, digits, hyphens, underscores or periods. Keep the original .wrenderr marker.
3. **Existing site** — Open **Backups** and choose **Inspect** beside the archive. **New site** — Follow [installation](../INSTALLATION.md) on fresh mounts, then open **Restore from a backup** on the setup page. Enter the filename and setup token. Supply the token at each protected step.
4. Select components and choose **Preview replacement**. Review incoming counts, overwritten paths, site details, broken references and any blockers. Resolve blockers before proceeding. Any changes to the selected records, archive or targeted file contents may require another preview.
5. Confirm replacement. On a fresh installation, complete any remaining site fields and set a new owner password. On an existing site, all devices sign out. Sign back in and check the origin, visibility, share limits, links, media and scheduled jobs. Recreate the container to refresh long-running processes after changing timezone.

Replacement can undo later edits and reinstate older passwords, published content and exhausted download allowances. Matching file paths are overwritten. Other physical paths remain, so a later scan can rediscover unindexed files as pending. Restore onto empty mounts when you need a clean file tree. SQLite changes use a transaction and replaced files have temporary rollback copies during the request. An abrupt process or host failure can interrupt filesystem updates. Keep the independent copy until recovery is verified.

## Compatibility for review

Wrenderr produces ZIP format 1 with manifest.json, data.json and selected binary entries. The manifest identifies Wrenderr, version, UTC creation time, component list and SHA-256 checksums. The reader currently accepts 0.7.0-alpha.1, 0.8.0-alpha.1, 0.9.0-alpha.1 and 1.0.0-rc.1. Earlier milestones did not create archives. The number of future releases supporting prior archives is an open owner decision.

The reader limits each JSON file to 8 MiB and checksummed entries to 100 GiB in total. Runtime memory, disk space and HTTP timeouts may impose smaller limits. Large archives and interrupted disk writes remain untested. Individual record restore and merge import are outside this milestone.
