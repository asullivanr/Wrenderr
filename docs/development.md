# Wrenderr - Development plan

Follow the [architecture](../ARCHITECTURE.md) and [roadmap](../ROADMAP.md). Implement one milestone at a time. At each review, provide a runnable build, reproduction steps, test results, documentation changes and known limitations. Wait for owner feedback before beginning the next milestone.

## Naming and versioning

| Item | Convention |
| --- | --- |
| Product | Wrenderr |
| Repository and container | `wrenderr` |
| Image | `ghcr.io/<owner>/wrenderr` |
| Application-specific environment variables | `WRENDERR_*` |
| Container application directory | `/app` |
| Persistent configuration directory | `/config` |

Use semantic versioning. Example progression for the first milestone is `0.1.0-alpha.1`, `0.1.0-alpha.2`, then `0.1.0`. Use beta and release candidate identifiers such as `1.0.0-beta.1` and `1.0.0-rc.1` before the first stable release. These are examples, not published tags.

## Local environment

Develop locally on Windows with Docker Desktop. Before the first build, verify that `docker version` reports both client and server and that `docker compose version` succeeds. Keep local tests separate from the ZimaOS installation.

## Milestone 0.1 review

**Status** — 0.1.0-alpha.1 passed local Docker Desktop verification on 2026-12-11. Owner accepted the installation and authorized 0.2.

The goal is a repeatable fresh installation on one Docker host. Use sample data and disposable test mounts.

- [x] Initialize Laravel without overwriting existing project files.
- [x] Build the Dockerfile and start one Compose service containing Nginx, PHP-FPM, Laravel, the scheduler and a queue worker.
- [x] Verify the container health check reports readiness on successful startup and detects an unavailable web process.
- [x] Run the installation script to generate Compose configuration with separate host paths. Check that missing or unwritable required mounts produce actionable errors without resetting existing data.
- [x] Initialize SQLite from migrations. Complete protected first-run setup with site name, URL, owner password, timezone and homepage mode. Confirm setup cannot be repeated after initialization.
- [x] Exercise one allowed environment override and remove it. Verify the original database preference returns.
- [x] Run a scheduled test job and confirm a worker processes it once.
- [x] Automate startup and persistence tests. Recreate the container with the same mounts. Verify settings, application key, database and a sample stored file survive.
- [x] Document the tested build, startup and verification commands and any ZimaOS-specific differences.

Full session management belongs to 0.2. The coming soon page belongs to 0.3. Backup import is tested at 0.7.

### Automated review

Follow the [local installation guide](../INSTALLATION.md) for manual setup. To repeat the isolated checks from the project root, run `node tests/install.mjs` with Docker on PATH. It builds the image, runs a unique Compose project on an ephemeral loopback port and tears down its containers. It leaves only its disposable test directories under `.work/review-*` for inspection. Treat these as private. Allow several minutes for the scheduler, health transitions and replacements.

Verified on Windows with Node 24.19.0, Docker Desktop 4.102.0 (Linux engine and CLI 29.10.1), Compose 5.8.1, PHP 8.4 and Laravel 13.46.0. The test submitted HTTP forms with CSRF cookies, checked denied access and validation, inspected the migrated database, checked the saved password hash format, and verified settings, file and key retention. It created a local `/config/probe.request`, waited for the scheduler and checked for one worker receipt in `/logs/probe.log`. It suspended Nginx to observe unhealthy status, resumed it and saw recovery. Missing and swapped mounts, read-only storage, invalid timezone, missing or mismatched key and missing database produced startup failures. The service recovered with the original data.

PHP syntax checks passed. Route inspection showed only health and setup. Browser layout, keyboard and screen reader behavior, ZimaOS and non-Windows permissions remain unverified. Both installer modes were exercised. The interactive check supplied nine distinct paths and verified the generated mappings.

## Milestone 0.2 review

**Status** — Owner accepted 0.2.0-alpha.1 and authorized 0.3. Live Pangolin integration remains unverified.

- [x] Upgrade a configured 0.1 container with its original mounts, site password, settings, key and sample file.
- [x] Require owner authentication, deny invalid credentials and missing CSRF tokens, and lock password sign-in for 15 minutes after five failures.
- [x] Retain sign-in through a Chrome restart and container replacement. Enforce configurable inactivity and maximum age.
- [x] List devices, revoke one, log out locally and log out everywhere.
- [x] Reset the password locally. Verify old password rejection, lockout clearing and session revocation.
- [x] Verify a compact dashboard in dark mode at 375px and light mode at 1200px. Submit sign-in by keyboard and check logout in Chrome.
- [x] Simulate authenticated and unauthenticated proxy requests. Require both the expected identity and upstream key, plus the site session. Check Secure cookies and HTTPS redirects.
- [ ] Verify real Pangolin sign-in, origin isolation, proxy logout and expiry on the reference deployment before public exposure.

Run from the root with the Docker CLI on PATH.

```powershell
node tests/install.mjs
node tests/install.mjs --admin --upgrade
npm.cmd install --prefix .work/browser --no-audit --no-fund --ignore-scripts playwright-core
node tests/install.mjs --browser
```

The upgrade test needs the local `wrenderr:0.1.0-alpha.1` image. Omit `--upgrade` to exercise owner access on a fresh site. The optional browser test uses installed Chrome with an isolated profile. The installation regression suite passed. Browser testing caught a lost port on redirects, fixed by forwarding the numeric port alongside the Nginx-validated hostname. The browser and admin suites were rerun after the fix.

Review the proposed defaults of concurrent devices, 60 minutes idle, 30 days total and a 15-minute lockout after five failed attempts. See [configuration](configuration.md), [administration](administration.md) and [proxy setup](../SECURITY.md). Physical mobile devices, assistive technology and ZimaOS have not been tested.

## Milestone 0.3 review

**Status** — 0.3.0-alpha.1 passed local review checks on 2026-12-11. Owner accepted 0.3 and authorized 0.4.

- [x] Upgrade a disposable 0.2 installation, preserve original sign-in, key, sample file and homepage mode, then verify settings and branding after container replacement.
- [x] Serve anonymous homepage reads without a visitor session. Reject unauthorized settings access and missing CSRF credentials.
- [x] Exercise coming soon, personal, welcome and empty blog modes, countdown, navigation, footer, colors, image uploads, section visibility and order. Verify mode retention.
- [x] Check independent public and admin themes. Test missing fragments, cross-area includes, unavailable variables and rejected scripts or attributes.
- [x] Verify HTTP 503 maintenance precedence, anonymous content suppression, owner edits and return to the saved homepage. Exercise both proxy and site checks with simulated headers.
- [x] Review Chrome screenshots at 1200px light and 360px dark and the 390px editor. Check saved scheme, keyboard focus, long content and overflow with enlarged text.
- [ ] Verify the actual Pangolin deployment and origin isolation before public rollout.

Use the Chrome prerequisite from the 0.2 review. From the project root with Docker on PATH, build and run the isolated review with these commands.

```powershell
node tests/install.mjs --browser
node tests/install.mjs --appearance --no-build
node tests/install.mjs --appearance --upgrade --no-build
node tests/install.mjs --admin --no-build
node tests/install.mjs --no-build
```

The appearance upgrade run requires the local `wrenderr:0.2.0-alpha.1` image. The other commands use the current image. All five runs passed, along with PHP syntax checks. See the [appearance guide](administration.md#homepage-and-appearance-in-03) and [theme interface](themes.md). The editor provides three optional sections per mode. Blog publication, shared file controls and live feeds are reserved for their respective milestones. No physical device, assistive technology, ZimaOS or production proxy tests were performed.

## Milestone 0.4 review

**Status** — 0.4.0-alpha.1 passed local checks. Owner tested uploads and downloads and authorized 0.5.

The owner chose numbered conflict renaming with explicit replacement, and counting raw and direct downloads with previews disabled for limited links.

- [x] Upgrade a disposable 0.3 installation and retain owner access, key, settings and stored sample. Repeat startup with shared data.
- [x] Exercise Chrome file selection, simulated drop and clipboard events, concurrent uploads, folder separation, conflict renaming, replacement, owner previews and small-screen layout.
- [x] Run the scheduler and manual scan, review externally copied files, identify a move, deny changed and missing content, and verify marker loss and recovery.
- [x] Verify anonymous denial, private and password access, password rotation, disabled and expired links, image delivery, raw and direct counters, concurrent single-use requests and nested collection limits.
- [x] Verify coming soon and maintenance restrictions and overrides, trash denial, persistence and simulated upstream isolation.
- [x] Run the existing installation, session, browser and appearance regression checks.

Follow the Chrome prerequisite in the 0.2 section. Run from the repository root with Docker on PATH. The upgrade variant needs the local 0.3.0-alpha.1 image.

```powershell
node tests/install.mjs --files
node tests/install.mjs --files --upgrade --no-build
node tests/install.mjs --admin --no-build
node tests/install.mjs --appearance --no-build
node tests/install.mjs --no-build
```

Tests use disposable mounts and simulated host copies. No SSH server is required. The preview test compares the GIF response bytes. Actual network SSH transfers, near-limit uploads, large-library performance, live Pangolin, ZimaOS and physical mobile devices remain unverified. [File-bin](file-bin.md) documents owner workflows, the link policy and limitations. Full trash management remains scheduled for 0.8.

## Milestone 0.5 review

**Status** — 0.5.0-alpha.1 passed local checks. Awaiting owner review. Stop before 0.6.

- [x] Upgrade from 0.4 with the existing key, sample file and owner access. Recreate the container and verify entry and media persistence.
- [x] Create posts and pages, preview Markdown, check highlighted code, tables, unsafe input handling and media insertion, and review desktop and mobile-width rendering.
- [x] Export and reimport source as a draft. Verify whitespace, category hierarchy, tag filters, stale revision handling, duplicate slug denial and removal from public access.
- [x] Test draft, published, unlisted and password-protected content, password changes, old slugs, navigation, coming soon and maintenance behavior.
- [x] Verify owner-only editing and export, entry-specific media protection, blocked removal of attached media and simulated upstream enforcement.
- [x] Run the browser, installation, session, appearance and file-sharing regression checks.

Use the Chrome prerequisite from 0.2. From the project root with Docker on PATH run the checks below. The upgrade run needs the 0.4.0-alpha.1 image. Omit `--upgrade` to use a fresh installation.

```powershell
node tests/install.mjs --writing --upgrade
node tests/install.mjs --files --no-build
node tests/install.mjs --appearance --no-build
node tests/install.mjs --admin --no-build
node tests/install.mjs --browser --no-build
node tests/install.mjs --no-build
```

See [Publishing](publishing.md) for the review workflow. Testing used disposable data on Docker Desktop, simulated proxy headers and headless Chrome. Actual Pangolin, ZimaOS, assistive technology, physical mobile devices and maximum-size media remain untested. Blog feed, RSS and live file embeds are reserved for 0.6.

## First public preview

For the first public preview, verify that a visitor sees the coming soon page, both authentication layers protect management routes, and the owner can still edit the page during maintenance. No production deployment is required for this check.
