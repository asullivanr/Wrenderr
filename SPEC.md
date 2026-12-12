# Wrenderr

Working specification · Round 10

This document covers the full product. The [roadmap](ROADMAP.md) defines release scope. **The entire paste-bin is deferred beyond v1.** All paste references below, including routes, admin controls, logs, backups, templates and embeds, apply only after that module ships. File embeds remain in v1.

## Purpose and access

Wrenderr is a reusable single-owner publishing application. Each installation chooses its site identity during setup and can change it later. Keep domains, personal themes, content and credentials outside the distributed defaults. See the [licensing goals](docs/licensing.md).

| Proposed path | Visitor access | Owner controls |
| --- | --- | --- |
| `/` | View the selected homepage | Switch between welcome, coming soon, blog feed and personal landing page with links |
| `/blog` | Read published posts | Create, edit and delete posts |
| `/f/{id}` | Open shared files and collections | Upload, manage and optionally expire access |
| `/p/{id}` | Read pastes via shared links | Create and manage pastes |
| `/admin` | No public access | Manage the site |

Only the owner can upload, create, edit, publish or delete content. No visitor accounts, registration, comments, reactions or guest submissions. Shared items do not appear in a public directory.

## Administration

- One owner per installation. Require a site password without a username. In the Pangolin deployment, require proxy authentication first.
- All configured checks must cover the admin interface and all management operations, including upload and editing endpoints.
- Remember the site session across browser restarts. Make inactivity and maximum session timeouts configurable. List authenticated devices, allow revoking individual sessions and provide **Log out everywhere**. Provide a local Docker command to reset the site password.
- Proposed defaults pending confirmation: 60 minutes idle, 30 days maximum, concurrent devices allowed, and a 15-minute lockout after five failed attempts. Pangolin session settings remain open.

### Navigation and appearance

Use a persistent sidebar, modern dashboard styling and compact tables with technical detail. Support pinned admin shortcuts and an admin dark mode independent of the public theme.

| Sidebar group | Destinations in order |
| --- | --- |
| Start | Dashboard |
| Content | Posts, Pages, Categories, Tags, Series, Media Library |
| Sharing | File-bin, Paste-bin, Collections |
| Appearance | Homepage, Navigation, Branding, Theme, Footer |
| System | General Settings, Sharing Settings, Security, Maintenance, Activity Logs, Backups, Recycle Bin, System Information |
| Footer | View Website, Log Out |

### Dashboard

Keep the initial view compact. Proposed layout pending review:

- Show pinned shortcuts, a quick-action menu, a short recent activity list and a compact health summary. Expand issues such as failed backups only when relevant.
- Group counts into publishing (published, draft and scheduled posts), sharing (files, pastes, active and expiring shares) and storage usage. Link to filtered lists.
- Offer actions to create a post, page or paste, upload a file, enable maintenance, rescan storage and clear cache.
- Link to full activity for recent edits, uploads, pastes, downloads, administrative actions and expired shares. Link to System Information for application and PHP versions, database status, available storage, last successful backup and background task status.
- Link to a dedicated analytics report from the dashboard. Keep historical charts off the initial view.

### Site settings

The site is English-only. Provide settings for site name, description, URL, owner display name, contact email, timezone, date and time formats, logo, favicon, default social sharing image, social links, copyright text, default theme, custom error page content and search engine indexing.

### Analytics and activity logs

- Provide built-in historical charts and aggregated statistics for page views, unique visitors, popular posts, referrers, browsers, operating systems, approximate countries, downloads, bandwidth transferred, search queries, broken links and 404 requests.
- Log successful and failed admin logins, content creation, edits and deletion, file uploads and downloads, paste creation and views, configuration and password changes, automatic expiration, storage synchronization, backup operations and application errors.
- Offer log retention of 7, 30, 90 or 365 days or indefinitely. Make analytics retention independently configurable.
- Use local, anonymous, aggregated analytics without persistent visitor identifiers. Aim to limit application cookies to admin sessions. Label unique visitor counts as estimates. Decide how to handle protected content and third-party embeds without public cookies.

### Recycle bin and notifications

Provide one recycle bin filterable by posts, pages, files, collections, pastes and media. Retain deleted items indefinitely until manually emptied. Expired shares stay outside the bin. Defer notifications until after v1.

## Hosting and routing

- Support portable Docker deployments. The reference deployment uses ZimaOS behind an externally hosted Pangolin instance.
- Store uploaded files in a host directory mounted into the container.
- Launch with paths on the configured domain. Use PHP, Laravel and SQLite for v1.
- Longer-term preference: separate subdomains, potentially with individual apps sharing a central data service. No specific API or deployment split has been selected.

## Deployment and installation

- Use a public GitHub repository and publish versioned images to GitHub Container Registry. Deploy one Wrenderr container through Compose or the ZimaOS custom application interface. Keep branding, domain, host paths and proxy settings configurable.
- A host-side installation script asks for each directory mapping and generates the Compose configuration before startup. Allow separate mounts for configuration, database, shared files, media, branding, trash, backups and logs.
- Use environment variables for infrastructure settings. A protected first-run wizard offers a fresh site or backup import. For a new site, configure the site name, URL, owner password, timezone and initial homepage mode.
- Run scheduled publishing, expiration bookkeeping, storage scans, analytics aggregation, log retention, scheduled backups, temporary file cleanup and cache maintenance inside the Docker deployment. Check share expiration at access time even if scheduled work is delayed.
- Serve essential assets locally. Use optional external integrations only when enabled.

### Backups and import

- Create manual and scheduled backups in a dedicated mounted backup directory. Allow manual download from the authenticated Backups page.
- Let the owner select configuration, branding, navigation, homepage, posts and pages, categories, tags, series, media, file metadata, physical files, pastes and revisions, collections, analytics, logs and authentication configuration separately.
- Use a portable ZIP with structured data and selected files. Include a `manifest.json` with application version, backup format version, creation time, included components and integrity checksums.
- Support import during first-run setup and on an existing site. Default to replacing only selected data. Before writing, validate compatibility and checksums, show missing dependencies and summarize what will be replaced. Leave unselected data intact.
- Support the current release and a fixed number of previous versions. The size and unit of this compatibility window remain open. Reject unsupported archives before changing data. A standalone converter for older backups is a future option.
- Allow multiple independent schedules with their own content selections and retention counts. Example schedules follow.

| Frequency | Contents | Backups retained |
| --- | --- | --- |
| Daily | Database and configuration | 14 |
| Weekly | Website content and media | 8 |
| Monthly | Full backup | 3 |

### Docker image updates

- Distribute versioned Docker images from v1. The admin panel reports the installed and available versions. The operator updates through ZimaOS or Docker by pulling the chosen image and recreating the Wrenderr container.
- Check a public version file using the [GitHub repository contents API](https://docs.github.com/en/rest/repos/contents#get-repository-content) weekly by default, with configurable shorter intervals. Proposed filename is `version.json`. Publish version entries only after their images are available.
- Support stable, beta, development and pinned versions. Keep a pinned version selected until the owner changes it.
- A failed check leaves the site running and shows the last successful check and error. A failed installation leaves the site in maintenance mode until manual repair. Do not roll back automatically.

## Application architecture

Follow the [architecture](ARCHITECTURE.md). Group management routes under `/admin`. Generate links centrally so future hostnames can be configured. Verify the reference Pangolin access rules before deployment. Support explicitly defined [environment overrides](docs/configuration.md). Reserve plugin support for later at low priority.

## File-bin

### Uploads and storage

- Support file selection, drag and drop, clipboard uploads including screenshots, simultaneous multi-file uploads, folder uploads and an owner-only upload API for tools such as ShareX.
- Expect most web uploads to be under 1 GB. This is a sizing target, not a hard limit. Restart interrupted uploads from the beginning.
- Discover files copied into the mounted folder over SSH or other external tools, including large files. Keep new files private in a pending review list. Let the owner choose what to do with each item from the admin panel. Never publish on discovery.
- Scan automatically at a configurable interval (default five minutes) and provide **Rescan Storage**. Mirror new directories, preserve links for identifiable renames and moves, refresh changed metadata and mark missing files. Suspend synchronization and warn the owner if the mount is unavailable.
- Check only for a matching filename in the same folder. Allow identical names in different folders and identical contents anywhere. No content deduplication.
- Show storage usage. Leave quota enforcement to the host.

### Sharing and previews

- Generate short random IDs and allow custom aliases. Use the same identifier for the file page (`/f/{id}`), direct download (`/d/{id}`) and raw content (`/raw/{id}`).
- Default shared links to a page with file details and a download button. The owner can choose immediate download or in-browser preview per upload. Keep direct and raw links available independently where access rules allow.
- Prioritize images and animated GIFs for v1. The full preview scope includes video, audio, PDFs, plain text, syntax-highlighted source code and Markdown.
- Share collections through a single link with individual downloads and a Download All ZIP option.
- Support unlisted links, a separate share password, owner-only private files and temporary disabling. Apply access and expiration rules to every delivery path, including previews, raw content and collection ZIPs.

### Expiration and deletion

- Offer never, 10 minutes, 1 hour, 24 hours, 7 days, 30 days and a custom date and time. Allow a configurable default and extensions after upload.
- Support download limits, including single-use links. When a time or download limit is reached, disable access and retain the file until the owner deletes it. Show visitors a generic HTTP 404 file-not-found page.
- Opening the information page never consumes a download. Single-use files require an explicit download action. Disable previews and raw access for these files.
- Keep expiration separate from manual deletion. Provide a recycle bin for deleted items.

### Administration

Support folders, tags, search, sorting, filtering, bulk deletion, bulk expiration changes, renaming, replacement at the same URL, download counters, storage usage statistics, descriptions and internal notes.

### Proposed defaults and open decisions

- Proposed filename conflict choices are rename, replace or skip.
- Define how previews and raw links count for multi-use files and how collection ZIPs handle download limits.
- Confirm how the owner-only API will authenticate through both Pangolin and the application before implementation.

## Paste-bin (after v1)

### Creation and editing

- Support code, scripts, configuration, logs, error messages, plain text, Markdown and temporary sensitive text.
- Initially, only the owner can create pastes through the admin panel. Plan for owner-only API, command-line and ShareX creation later.
- Support multiple named files in one paste. Each file has its own syntax highlighting and raw link.
- Provide syntax highlighting, automatic and manual language selection, line numbers, word wrap, tab indentation, find and replace, fullscreen editing, live Markdown preview, text file drag and drop and automatic draft saving.
- On edit, let the owner overwrite at the same URL, save a new independent paste with a new URL, or save a revision at the same URL. Only the owner can access prior revisions.

### Sharing and viewer

Use short random IDs or custom identifiers such as `docker-compose`.

| URL | Behavior |
| --- | --- |
| `/p/{id}` | Formatted viewer |
| `/p/{id}/raw` | Raw plain text |
| `/p/{id}/download` | File download |
| `/p/{id}#L15` | Jump to line 15 |
| `/p/{id}#L15-L30` | Highlight lines 15 through 30 |

Visitors can copy the entire paste, selected lines or the link, view raw text, download a file, toggle line numbers and wrapping, change highlighting, switch between rendered Markdown and source, and choose a light or dark theme. Viewer preferences do not edit the stored paste.

### Access and lifecycle

- Inherit file-bin privacy modes, expiration presets, custom expiration, default duration and extensions. Support maximum view counts and burn after reading (one view).
- Apply restrictions across all files and formats. After expiration or exhaustion of the view allowance, return a generic 404 to visitors. Retain the content for the owner until manually deleted, including single-view pastes.
- Provide titles, descriptions, folders, tags, full-text search, view counters, bulk actions, a recycle bin and internal notes. Pin important pastes to the top of the admin index. There is no public paste index.

## Live blog embeds

- Resolve `{{paste:docker-compose}}` to a code block and `{{file:example-config}}` to a file download card. Use the latest saved version of the referenced item without republishing the post. Saving an independent copy leaves the original reference unchanged.
- Show a generic unavailable placeholder for expired, deleted, private or disabled items. Show an unlock link for password-protected items. Require explicit interaction for limited-use items so reading the post does not consume a view or download.

## Publishing

### Markdown editor

Store posts and pages in SQLite as the source of truth. Provide Markdown import and export. Use the same CommonMark rendering rules for live preview and published content.

Use Markdown with live preview for posts and standalone pages. Support the following features.

- Headings, bold, italics, underline, strikethrough, ordered and unordered lists, task lists, tables, blockquotes, horizontal rules, footnotes, collapsible sections, callouts and mathematical expressions.
- Inline code, syntax-highlighted blocks with copy buttons, generated tables of contents, heading anchors and live paste and file embeds.
- Images, GIFs, galleries, captions, click-to-expand images, video, audio, YouTube and external website embeds.

### Posts and discovery

- Use editable slugs at `/blog/{slug}`. Automatically redirect previous slugs to the current URL while respecting post visibility.
- Support varied subjects through nested categories and multiple tags per post. Provide ordered series, pinned and featured posts, related posts, previous and next navigation, publication and update dates, and cover images.
- Provide full-text search, category and tag filters, monthly and yearly archives, RSS, Atom, a sitemap, social sharing and copy-link buttons, reading progress, print-friendly views, and light and dark themes.

| State | Visitor access |
| --- | --- |
| Draft | Owner only |
| Scheduled | Owner only until automatic publication at the selected time |
| Published | Public and listed |
| Unlisted | Direct link only, excluded from discovery including feeds and sitemap |
| Password protected | Password required to read content |
| Archived | Accessible but removed from the main feed |
| Deleted | Owner's recycle bin only |

### Standalone pages and media

Create pages outside the blog with independent URLs and navigation settings. Use shared storage for blog media and file-bin uploads, with separate management interfaces. The editor can upload and select media without adding it to the normal file-sharing index.

## Homepage and maintenance

Keep each homepage configuration when switching modes. Allow the owner to enable, disable, reorder and configure sections.

| Homepage mode | Configurable content |
| --- | --- |
| Coming soon | Logo, title, message, background and optional countdown |
| Welcome | Introduction and selected links |
| Blog | Latest posts, featured posts and pagination |
| Personal landing | Avatar, biography, social links, projects and recent posts |

Maintenance mode temporarily replaces the public site while retaining authenticated admin access. Coming soon and maintenance each have an independent **Disable shares** toggle, off by default.

- When the active mode allows shares, files, pastes and collections follow their normal rules.
- When the active mode disables shares, block public sharing across all delivery routes unless an override applies. Each file, paste and collection can inherit global settings, allow sharing during coming soon, allow sharing during maintenance, or allow sharing during both. Overrides never bypass privacy, passwords, expiration, usage limits or manual disabling.
- Proposed behavior pending confirmation: maintenance takes precedence over coming soon, and coming soon hides the blog and standalone pages. Define how collection overrides interact with member files.

## Managed hosting attribution

For provider-operated publishing services, include “Powered by Wrenderr” in both public and admin footers. Link the product name to the official GitHub repository or future project website. This credit is optional for self-hosting and Softaculous-style installations. See [licensing goals](docs/licensing.md#provider-attribution) for scope and pending legal review.

## Theme architecture

Use restricted Twig for public and admin themes. Reserve Blade for application-owned views. See [theme boundaries](docs/themes.md).

- Ship a default public theme and an independent admin theme in v1. Discover custom themes from separate mounted directories. Proposed paths are `themes/public/{name}/` and `themes/admin/{name}/`. Select and activate each independently.
- Install custom themes in v1 by placing a folder in the appropriate directory. A public theme may replace every public template, including homepage, navigation, posts, pages, files, collections and pastes. Resolve missing templates from the corresponding bundled theme. Keep public and admin fallback separate.
- The application enforces access rules and usage limits before rendering. Theme changes preserve content, URLs and share rules.
- After v1, add more bundled choices, ZIP upload, GitHub installation and owner-only preview of inactive themes without changing the live site.

## Customization roadmap

The target is owner control over content, navigation, branding, typography, colors, themes, page layouts, custom CSS and custom HTML sections.

Start with one responsive public theme, light and dark palettes, branding, font and color controls, editable navigation and footer, and configurable homepage sections. Use shared templates for posts and standalone pages. Add custom CSS, custom HTML sections, advanced theme controls and per-page layout editing later.

## Visual direction

Spell the product name **Wrenderr**, with two final r characters. Use a simple wren icon for the application and a detailed illustrated mascot for documentation and promotional materials. Each site retains its own branding. Keep the reusable theme, personal styling and admin interface independent.

- Default public theme: minimalist with restrained technical details, horizontal navigation, minimal motion, serif headings and sans-serif body text. Follow the visitor's OS by default and support explicit light and dark modes. Soften the light background to avoid bright white. Explore navy, graphite, violet and cyan. Use the simple navigation and chronological writing on [Plastic Shards](https://plasticshards.studio/blog/) as inspiration.
- Optional custom theme example: explore a retro theme inspired by [NeoTokyo HQ in 2022](https://web.archive.org/web/20220914181618/https://neotokyohq.com/index.html) after completing the default application.
- Blog index: prefer a vertical list of titles, dates and excerpts. Additional feed layouts are low priority.
- Articles: support centered and wide layouts, sticky contents, reading progress, cover image, breadcrumbs, category and tag badges, back-to-top control, related articles, previous and next cards, collapsible navigation and distraction-free reading. Treat these as options so the page can remain simple.
- Prioritize mobile usability across reading, sharing and administration. Keep the admin theme independent of public theme changes.
- Default formatted share pages are standalone with compact site branding, a home link and prominent content and actions. Keep raw and direct-download responses free of page elements. Allow themes to customize each service independently.
- Include keyboard navigation, visible focus indicators, screen reader support, reduced motion, accessible contrast in both color modes, responsive text sizing and image alternative text in the default theme. Defer installable PWA support until after v1.

The [interactive design study](design-preview.html) establishes the approved direction for the default blog. Its example posts, exact palette and preview controls are illustrative.

## Release planning

The earliest optional public deployment is the coming soon page with protected administration. No public rollout is scheduled. See the [milestones](ROADMAP.md) for the v1 sequence.

## Remaining design rounds

Develop and review [one milestone at a time](docs/development.md). Resolve outstanding policy choices and review license terms before release.
