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

**Status** — 0.5.0-alpha.1 passed local checks. Owner authorized moving on to 0.6.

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

## Milestone 0.6 review

**Status** — 0.6.0-alpha.1 passed local checks. The owner completed testing and accepted 0.6.

- [x] Upgrade a disposable 0.5 installation, verify key, sample file and owner access, then check publication after container replacement.
- [x] Check the Blog homepage and /blog for empty and populated lists, featured ordering, pagination and desktop and mobile-width layout.
- [x] Parse RSS in Chrome. Verify absolute links, escaping, publication order and stable identifiers after a slug change.
- [x] Check restricted entries, slug history, media, navigation, coming soon and maintenance. Verify anonymous feed reads without cookies and simulated proxy isolation.
- [x] Exercise file cards in preview and publication, including private, password, disabled, expired, limited, exhausted and replaced files.
- [x] Repeat installation, File-bin, appearance, session and browser regression checks.

Use Docker Desktop and the Chrome prerequisite from 0.2. Run from the project root. The upgrade test requires the local 0.5.0-alpha.1 image. Omit --upgrade for a fresh installation.

```powershell
node tests/install.mjs --writing --upgrade
node tests/install.mjs --files --no-build
node tests/install.mjs --appearance --no-build
node tests/install.mjs --admin --no-build
node tests/install.mjs --browser --no-build
node tests/install.mjs --no-build
```

Follow [Publishing](publishing.md#blog-and-rss) to review the ten-post page size, featured ordering, twenty-item RSS limit and explicit excerpts. Tests used isolated mounts and headless Chrome. Live Pangolin, ZimaOS, dedicated RSS readers, physical mobile devices and assistive technology remain unverified.

## Milestone 0.7 review

**Status** — Owner accepted 0.7.0-alpha.1 and authorized 0.8.

- [x] Upgrade from the 0.6 image with the original owner password, key and sample file. Check the Backups page at 360px in dark Chrome.
- [x] Verify authenticated download bytes, anonymous denial, CSRF rejection, invalid components, invalid paths, unsupported version, damaged checksum and simulated proxy denial.
- [x] Run daily, weekly and monthly schedules with forced due times. Verify independent retention, manual archive survival, stop, missing marker failure and dashboard alert.
- [x] Check metadata-only recovery with absent bytes, preservation of unselected settings, stale preview denial, password hash selection, device sign-out and full data restoration.
- [x] Import into fresh mounts with the setup token, reject a missing image dependency, sign in with a new password and verify key and file retention after replacement.
- [x] Run PHP syntax checks and the installation, browser, session, appearance, File-bin and publishing regressions.

Use Docker Desktop and the Chrome prerequisite from 0.2. From the root, build the image and run the tests below. The upgrade case uses the local wrenderr:0.6.0-alpha.1 image. Tests use disposable directories under .work and isolated Compose projects.

```powershell
docker build -q -t wrenderr:0.7.0-alpha.1 .
node tests/install.mjs --backups --upgrade --no-build
node tests/install.mjs --writing --no-build
node tests/install.mjs --files --no-build
node tests/install.mjs --appearance --no-build
node tests/install.mjs --admin --no-build
node tests/install.mjs --browser --no-build
node tests/install.mjs --no-build
```

Follow [Backups and restoration](backups.md) to review component boundaries, schedule defaults and recovery on a separate site. The first format 1 writer shipped in the 0.7 review build. The longer-term compatibility window remains open. Real calendar intervals, large archives, process interruption during restore, ZimaOS, live Pangolin and physical mobile devices remain unverified.

## Milestone 0.8 review

**Status** — Owner tested and accepted 0.8.0-alpha.1 and authorized 0.9.

- [x] Keep the 0.7 key, owner access and sample file, and preview a configuration backup created by the 0.7 image.
- [x] Check activity privacy, login failure, independent retention, repeated expiration processing, anonymous views, HEAD exclusion and transfer totals.
- [x] Filter the recycle bin, restore a draft and private file, reject unconfirmed deletion, preserve externally changed bytes, and remove files, collection membership, expiration records, media and a page.
- [x] Exercise anonymous denial, CSRF and Chrome dark-mode layout at 360px across the four pages.
- [x] Verify mocked GitHub channels and failures, selective activity and counter recovery, scheduler and worker timestamps, pin persistence and simulated proxy denial on fresh and upgraded installations.
- [x] Run PHP syntax checks and the installation, session, browser, appearance, File-bin, writing and backup regressions.

Use Docker Desktop and the Chrome prerequisite from 0.2. From the project root, run these isolated checks. The upgrade run requires the local wrenderr:0.7.0-alpha.1 image.

```powershell
docker build -q -t wrenderr:0.8.0-alpha.1 .
node tests/install.mjs --operations --upgrade --no-build
node tests/install.mjs --operations --no-build
node tests/install.mjs --backups --no-build
node tests/install.mjs --writing --no-build
node tests/install.mjs --files --no-build
node tests/install.mjs --appearance --no-build
node tests/install.mjs --admin --no-build
node tests/install.mjs --browser --no-build
node tests/install.mjs --no-build
```

Review [Operations](administration.md#operations-in-08) and the [proposed release file](configuration.md#release-checks-in-08). No official repository was configured. Live GitHub checks, real weekly intervals, large event volumes, ZimaOS, live Pangolin, physical mobile devices and assistive technology remain unverified.

## Milestone 0.9 review

**Status** — The owner authorized moving from 0.9.0-alpha.1 into 1.0. The 0.8 installation stays separate.

- [x] Rehearse the [installation guide](../INSTALLATION.md) with the generated Compose bindings on port 8080, a unique project and fresh directories. Submit setup in Chrome, verify the setup lock, sign in, replace the container and check the installed version.
- [x] Upgrade a stopped 0.8.0-alpha.1 site with its owner password, key, sample file and configuration archive. Preview that archive, exercise operations and roll back using the saved Compose file and offline copies of all nine mounts. Verify the old version, sign-in, setup lock, key and file.
- [x] Test the scheduled probe, web outage, replacement, invalid configuration, missing and read-only mounts, missing database and missing or mismatched key. Restore the originals and verify startup.
- [x] Check touch setup, keyboard sign-in and skip links. Scan the homepage, blog and eleven admin screens with details expanded at 320 × 740 in light mode and 390 × 844 and 812 × 375 in dark mode. Verify viewport width and horizontal fit. Chrome used reduced motion and axe-core WCAG 2.0 and 2.1 A and AA tags. Setup and login were scanned at 320px.
- [x] Verify damaged archive rejection, scheduled retention, selective and full restoration on an existing site and setup import on fresh mounts. Check media dependencies, key preservation and simulated proxy denial.
- [x] Test owner session expiration and revocation, lockout, local password reset, prior password rejection and simulated proxy enforcement.
- [x] Run PHP syntax checks and the browser, appearance, File-bin and publishing suites.

Use Docker Desktop, Chrome and Node.js 24 from the project root. Keep port 8080 free for the rehearsal. These are the commands from the 0.9 checkout. The upgrade test needs the existing local wrenderr:0.8.0-alpha.1 image. The rehearsal builds the new image. Each run uses disposable data under .work and stops its own project.

```powershell
npm.cmd install --prefix .work/browser --no-audit --no-fund --ignore-scripts playwright-core axe-core
node tests/install.mjs --rehearsal
node tests/install.mjs --operations --upgrade --no-build
node tests/install.mjs --no-build
node tests/install.mjs --backups --no-build
node tests/install.mjs --admin --no-build
node tests/install.mjs --browser --no-build
node tests/install.mjs --appearance --no-build
node tests/install.mjs --files --no-build
node tests/install.mjs --writing --no-build
```

For owner review, press Tab then Enter on the dashboard to skip navigation. Check the Writing preview and reach System information in landscape. Review the [rollback instructions](../INSTALLATION.md#upgrade-a-local-review). Automated checks cover selected page states. Physical devices, screen readers, live Pangolin, ZimaOS and power loss during restore remain unverified. The release repository, license and long-term archive support window remain open.

## Milestone 1.0 review

**Status** — 1.0.0-rc.1 is public on GHCR for Linux AMD64. Stable release awaits owner review.

- [x] Verify the [portable examples](../INSTALLATION.md#portable-compose-examples) on Docker Desktop with isolated mounts and the GHCR image tagged `1.0.0-rc.1`. Compose rejected a blank instance ID. Fresh startup and forced replacement both returned HTTP 200 at `/setup` and retained the same application key.
- [ ] Test startup with the example's default `latest` tag once published. GHCR returned `manifest unknown` during review.

- [x] Build the frontend stage with `docker build --target assets -q .`. Verify the [browser notices](licensing.md#third-party-notices) against the five package notices using the updated build script on copies of the rc.1 assets.
- [x] Owner selected standard AGPL v3 without a mandatory hosting credit.
- [x] Rebuild rc.1 with `node release.mjs`. Verify all 13 checksums, the `AGPL-3.0-only` image label and identical copies of `LICENSE` and `docs/licensing.md` in the checkout, image and offline package.
- [x] Audit the full local Linux AMD64 rc.1 package. All 497 checksums passed. The image digest matched, a no-cache rebuild from the 115 packaged source files succeeded, and the five browser notices matched their upstream license files. Verified 76 Composer packages, the PHP source digest and 197 Debian package notices. APT verified 362 source files for 114 exact Debian source versions.
- [x] Rebuild the local AMD64 image without Laravel's debug renderer resources. All 497 checksums passed again. Inspected all 21 exported layers for the excluded directory and confirmed the production error templates remain. The installation test exercised a generic 500 response without disclosing exception details.
- [x] On the rebuilt image, PHP syntax checks, installer checks, the prebuilt rehearsal and the standard prebuilt installation suite passed. The prebuilt admin, browser, writing, files, appearance, backups and operations suites also passed with disposable mounts. Prior-version upgrades were not repeated for this change.
- [x] Verified anonymous downloads of the source, license and full [release archive](https://github.com/asullivanr/Wrenderr/releases/download/v1.0.0-rc.1/wrenderr-1.0.0-rc.1-linux-amd64.tar) at `cc4dba5`. Repeated the 497-checksum audit and no-cache rebuild. Pulled the matching Linux AMD64 manifest with an empty Docker configuration. A fresh isolated Compose project became healthy and returned HTTP 200 at `/setup`.

- [x] Build the image and run PHP syntax checks. Rehearse source and prebuilt installs with Chrome, keyboard navigation, mobile layout, axe and replacement.
- [x] Validate a pinned GHCR Compose configuration without contacting the registry. Reject mismatched tags, reused paths and invalid output locations before writing markers.
- [x] Verify scheduler and worker, web outage recovery, persistence and failed starts with missing or invalid storage, configuration and key.
- [x] Check sessions, password reset, browser restart, appearance, themes, sharing, selective and full restore, setup import and simulated proxy enforcement.
- [x] Verify publishing, media, feed behavior and persistence across replacement.
- [x] Upgrade disposable 0.9 and 0.8 sites, preview old archives and roll back from stopped copies. Both recovered the old version, owner access, setup lock, key and sample file.
- [x] Verify all offline package checksums, load the Linux AMD64 image, match the exported image ID and start from the bundled installer with separate fresh mounts. Compose reported healthy and setup returned HTTP 200 on loopback. Stop the disposable project.

Use the 0.9 browser prerequisites, Docker Desktop and both earlier local images. Run from the checkout. The package builder saves the current Linux engine architecture under a unique ignored `.work/wrenderr-*` directory. Keep the directory intact and follow [offline installation](../INSTALLATION.md#offline-package). No host-specific Compose file is included. Each installation generates its own instance ID, nine markers and absolute paths.

```powershell
node tests/installer.mjs
node tests/install.mjs --rehearsal
node release.mjs
node tests/install.mjs --rehearsal --prebuilt
node tests/install.mjs --prebuilt
node tests/install.mjs --operations --upgrade --prebuilt
node tests/install.mjs --operations --upgrade --from-08 --prebuilt
node tests/install.mjs --backups --prebuilt
foreach ($suite in 'admin','browser','appearance','files','writing') {
    node tests/install.mjs --prebuilt "--$suite"
    if ($LASTEXITCODE -ne 0) { exit 1 }
}
```

Before stable release, confirm the private security contact and archive support window. Verify the target deployment with live Pangolin before exposure. ZimaOS, physical devices, screen readers, and other CPU architectures remain untested.

### Source and notice audit

Use Node.js 24, Git, tar and Docker Desktop with Linux containers. Run from the checkout. Plain `node release.mjs` is for local review only. For the complete package, use the commands below. Enter the printed package path without the image ID.

```powershell
node release.mjs --with-sources
$package = Read-Host 'Package directory'
node tests/release.mjs $package
docker build --no-cache -q "$package/source"
```

Run the audit before changing the checkout or replacing the image tag. It checks the inventory against Git and the checkout, inspects the saved image metadata and uses read-only containers with networking disabled. The independent rebuild needs network access. Inspect the source snapshot for unintended local files before sharing. Discard incomplete builds without a final checksum manifest.

The full builder downloads about 592 MB of source for this candidate. It checks pinned frontend archives and requests exact Debian versions from signed Bookworm indexes. If an archive changes, review the upstream tag and license before refreshing its digest in `release.mjs`. If Debian removes a version, recover the matching files from a signed snapshot or rebuild and recheck the image. Retain verified packages with their sources. See [source access](licensing.md#obtaining-the-source).

For an approved release, update VERSION and the matching Dockerfile default, retain approved prior archive versions and repeat the checks. Tag the verified image ID as `ghcr.io/<owner>/wrenderr:<version>`. Push that exact tag, record its digest and verify a clean pull and installation before adding the version to [version.json](configuration.md#release-checks-in-08). Never advertise an unavailable image or promote a candidate to stable by retagging it.

## First public preview

For the first public preview, verify that a visitor sees the coming soon page, both authentication layers protect management routes, and the owner can still edit the page during maintenance. No production deployment is required for this check.
