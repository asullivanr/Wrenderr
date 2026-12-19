# Wrenderr - Changelog

## Unreleased

- Added public Compose and environment examples with relative storage paths and a local-only port binding.

- Published the [audited prerelease](https://github.com/asullivanr/Wrenderr/releases/tag/v1.0.0-rc.1) for Linux AMD64 on GHCR with matching source downloads.

- Excluded Laravel's debug exception views and bundled browser assets from the production image.

- Build offline packages from an included Wrenderr source snapshot. Added `--with-sources` to include verified browser and Debian source archives, plus a [release audit](docs/development.md#source-and-notice-audit).
- Included Docker PHP helper and Console_Getopt notices and exposed PHP and Zend license texts in the image documentation.

- Adopted AGPL-3.0-only for Wrenderr and included the license in the image and offline package. Product credit is optional for all hosts.

- Added third-party copyright and license notices to the Alpine.js, syntax highlighting and Tailwind CSS bundles.

### 1.0.0-rc.1 · local release candidate

- Added a versioned Linux image with an OCI version label and an offline package with SHA-256 checksums. The installer, System information and archive writer read the same VERSION file.
- Added a prebuilt-image mode to generate a single-service Compose file without a source path. The installer checks the output location before writing mount markers.
- Retained support for format 1 archives from 0.7 through 0.9. See the [installation and upgrade guide](INSTALLATION.md).

### 0.9.0-alpha.1

- Added keyboard-accessible links to skip navigation on public and admin pages. Kept the admin sidebar scrollable on short screens and named the Markdown preview region for assistive technology.
- Added a clean installation rehearsal with Chrome touch and keyboard input, mobile layout checks and axe-core. See the [verification checklist](docs/development.md#milestone-09-review).
- Documented and automated [0.8 upgrade and offline rollback](INSTALLATION.md#upgrade-a-local-review). Kept format 1 support for archives from the 0.7 and 0.8 review builds.

### 0.8.0-alpha.1 · owner accepted

- Added owner activity, independent retention and anonymous view and transfer totals. Back up and restore activity and counters separately.
- Enabled SQLite foreign key enforcement so deleting shares also clears expiration records.
- Added a filterable recycle bin with private restoration, confirmed deletion and protection for changed File-bin bytes.
- Added system information, background heartbeats and optional GitHub version checks. Updates remain manual. See [administration](docs/administration.md#operations-in-08).

### 0.7.0-alpha.1 · owner accepted

- Added selective manual ZIP creation, owner downloads and independent daily, weekly and monthly schedules with retention.
- Added setup and existing-site restore previews, SHA-256 verification, dependency checks, explicit replacement and session revocation.
- Added PHP ZIP support and a schedule table. Reuse the existing backup mount. See [recovery instructions](docs/backups.md).

### 0.6.0-alpha.1 · owner accepted

- Added the paginated Blog homepage and /blog, featured ordering, and RSS 2.0 at /rss.xml with stable item identifiers.
- Added live File-bin cards in Markdown preview and public entries. Review existing file references and published excerpts before upgrading.
- Added discovery, visibility, redirect and file-card regression tests.

### 0.5.0-alpha.1 · local review

- Added Writing for posts and standalone pages with live CommonMark preview, local syntax highlighting, Markdown import and export, nested category filters, tags and stale-edit checks.
- Added a media library, editor uploads, covers and entry-specific image authorization.
- Added direct publication, restricted slug redirects, optional page navigation, visibility checks and a restricted article heading slot.
- Tested in desktop and mobile-width Chrome with a disposable upgrade from the 0.4 image.

### 0.4.0-alpha.1 · local review

- Added private browser uploads, conflict renaming, explicit replacement, metadata editing, folder organization, collections, bulk expiration and removal from active storage listings.
- Added scheduled and manual discovery of external files with private review, changed-content checks, missing-file tracking and mount checks.
- Added share pages, direct downloads, raw responses, image and GIF previews, aliases, passwords, expiry, atomic download limits and independent site-mode controls.
- Added browser, storage and concurrent single-use delivery tests.

### 0.3.0-alpha.1 · local review

- Added a public homepage with coming soon, welcome, personal and empty blog modes. Preserved the mode chosen during setup.
- Added Appearance for branding images, palettes, fonts, links, footer, per-mode sections, countdown and maintenance controls.
- Added independent restricted Twig fragments with bundled fallbacks for public and admin presentation.
- Added disposable Chrome, upgrade and simulated proxy tests for the first local public preview.

### 0.2.0-alpha.1 · local review

- Added password-only owner sign-in, persistent SQLite sessions, individual revocation, logout everywhere, failed-login lockout and a local password reset command.
- Added a responsive dashboard with session activity and an explicit choice of local or Pangolin access at startup.
- Tested upgrades from the 0.1 image and simulated authenticated proxy requests. Live Pangolin verification is pending.
- Corrected the Compose ignore pattern for composer.json and preserved Linux entrypoint line endings.

### 0.1.0-alpha.1 · local review

- Added the Laravel 13 application, one-container Docker build, interactive host installer and startup checks for nine persistent mounts.
- Added SQLite migrations, token-protected fresh setup, a timezone override, web readiness checks and an opt-in scheduled queue probe.
- Added an isolated Docker Desktop integration test covering setup, failures, recovery and container replacement.

### Planning

- Added contributor instructions, Docker Desktop development conventions, semantic versioning and the approved milestone 0.1 checks.

- Selected a single-container Laravel and SQLite architecture, restricted Twig themes and Markdown exchange. Defined the first milestone review.

- Documented the initial application design and release plan.
- Added a light, dark and retro blog design study.
- Deferred the paste-bin and its integrations until after v1.
- Adopted the Wrenderr name and documented icon, mascot, managed hosting credit and paid theme preferences.
