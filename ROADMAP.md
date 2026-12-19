# Wrenderr - Release roadmap

Milestone numbers describe planned work. They are not published releases. The first deployment is optional at 0.3. The owner can wait until a later milestone.

The owner authorized work on 1.0 after the 0.9 verification build. The [1.0 release candidate](docs/development.md#milestone-10-review) is for local review. The [audited prerelease](https://github.com/asullivanr/Wrenderr/releases/tag/v1.0.0-rc.1) is public on GHCR. Stable release remains pending. Live Pangolin verification remains open before deployment.

| Milestone | What should work |
| --- | --- |
| 0.1 | Start a single Wrenderr container, map storage, initialize SQLite and complete fresh setup. See the [review checklist](docs/development.md#milestone-01-review). |
| 0.2 | Sign in behind Pangolin, manage persistent sessions, reset the password locally and use the compact admin dashboard. |
| 0.3 | Show a coming soon page, switch homepage modes, configure branding, colors, typography, navigation, footer and sections, and load independent public and admin themes. Verify maintenance and administrative access. |
| 0.4 | Upload and manage files and collections, review SSH imports, preview images and GIFs, and enforce share restrictions. |
| 0.5 | Write Markdown posts and pages with live preview, import and export Markdown, manage media and organize content. |
| 0.6 | Publish the feed, RSS and live file embeds. Verify redirects and visibility across all public routes. |
| 0.7 | Create selective manual and scheduled backups. Restore into fresh and existing installations. |
| 0.8 | Finish activity logs, retention, recycle bin, basic counters, system information and the release channel checker. |
| 0.9 | Test upgrades, recovery, accessibility and mobile use. Rehearse a clean install using the published documentation. |
| 1.0 | Release a versioned Docker image, Compose configuration and installation guide. |

Wrenderr uses [AGPL-3.0-only](LICENSE). The rebuilt local rc.1 image excludes Laravel's debug renderer resources and passed the [source and notice audit](docs/development.md#source-and-notice-audit). Repeat it on the final build and verify anonymous access to matching downloads before announcing a release.

## After v1

- Add MariaDB/MySQL and PostgreSQL support. Consider a plugin system only as a low-priority future project.

- Entire paste-bin, including its dashboard entries, backup options and blog embeds.
- Folder uploads, ZIP downloads, additional previews, ShareX and upload API, advanced bulk actions.
- Scheduled publishing, series, advanced Markdown and reading features, related posts, galleries, external embeds, advanced search and archives.
- Historical analytics, notifications, PWA, extra theme installation methods, theme previews, visual layout tools and a retro theme example.
- Merge imports, individual record restoration and a legacy backup converter.
