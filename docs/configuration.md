# Wrenderr - Configuration

The installer maps configuration, database, files, media, branding, trash, themes, logs and backup directories. Infrastructure settings belong in the deployment environment. Site identity, timezone, appearance and sharing defaults belong in administration.

The proposed scan interval is five minutes. Check for updates weekly by default. Keep analytics retention separate from activity log retention.

## Compose image selection

By default the installer includes the source directory as a build context. With `--image` it omits the build context and accepts the local tag `wrenderr:1.0.0-rc.1` or the matching version under `ghcr.io/<owner>/wrenderr`. Both modes set `pull_policy: never`. Load, build or pull the image before starting. See the [installation guide](../INSTALLATION.md#github-container-registry) for the published image and digest.

The [portable examples](../INSTALLATION.md#portable-compose-examples) specify `ghcr.io/asullivanr/wrenderr:latest` directly in Compose and read only the installer-generated instance ID from a private `.env` file. Keep the nine directories under `wrenderr-data` beside the Compose file.

## Mounts and initialization

The installer writes a JSON-formatted Compose file (valid YAML). Each host directory maps to the matching absolute path in the container. The targets are `/config`, `/database`, `/files`, `/media`, `/branding`, `/trash`, `/themes`, `/logs` and `/backups`.

| Variable | Meaning |
| --- | --- |
| `WRENDERR_INSTANCE` | Required installer-generated identifier. Keep it with the matching `.wrenderr` markers on all nine mounts. |
| `WRENDERR_TIMEZONE` | Optional timezone from PHP's timezone identifier list. Empty and invalid values stop startup. Defaults to the saved preference, then UTC. |

To test an override, add `"WRENDERR_TIMEZONE": "Europe/Paris"` as a second entry in the service environment object, including the comma between entries. Recreate the service and run `php artisan wrenderr:verify` inside it to see the effective timezone. Remove that entry and recreate to return to the stored value. Setup always saves the selected preference.

The installer places a single-use `.fresh` marker in configuration. Startup checks each mount and probes write access as www-data before consuming it. First boot creates `/config/app.key`, `/config/setup.token` and `/database/wrenderr.sqlite`. Later boots check database integrity and match the key fingerprint before migration. Keep SQLite on storage with local locking semantics. Never run two instances against the same directories.

## Configuration sources

| Source | Examples | Managed by |
| --- | --- | --- |
| Docker environment | Proxy settings, runtime options, explicitly supported preference overrides | Deployment operator |
| Mounted configuration | Persistent application key, secret files and instance configuration | Installer and operator |
| SQLite | Site identity, appearance, timezone and sharing defaults | Owner through the admin panel |

For a preference that supports overrides, use the defined environment value first, then the stored preference, then the application default. Preserve the database value while an override is active. Removing the variable restores the saved preference on restart.

Proposed behavior: mark overridden settings read-only in administration and show their source. Validate types and distinguish an explicit false or zero from an absent variable. Report invalid settings by name without exposing secrets. Document each supported variable alongside its implementation.

## 0.2 access and session settings

| Variable | Behavior |
| --- | --- |
| `WRENDERR_ACCESS` | Required. The installer writes `local` for loopback review. Use `pangolin` with the [proxy requirements](../SECURITY.md). Missing or unknown modes stop startup. |
| `WRENDERR_PROXY_USER` | Exact expected Remote-User value, required in Pangolin mode. The proxy secret belongs in `/config/proxy.key`. |
| `WRENDERR_IDLE_MINUTES` | Maximum inactivity between protected requests. Review default 60. |
| `WRENDERR_MAX_MINUTES` | Maximum total time from sign-in. Review default 43200 (30 days). |

Both durations accept whole minutes from 1 through 525600. The first limit reached ends access. Recreate the container to apply changes. Existing sessions are evaluated against the new limits. Changes cannot extend a cookie that a browser has already discarded.

## 0.3 appearance

The installation row keeps the site name and homepage mode in their original columns and stores the appearance settings as JSON in SQLite. The upgrade adds a nullable column. Until the first save, the application uses the existing name and mode with bundled presentation defaults. No new environment variables or mounts are required. Store theme fragments in the [themes mount](themes.md) and upload images through [Appearance](administration.md). No custom host directory is served directly.

## 0.4 file storage and sharing

The existing `/files` bind mount holds browser uploads and host imports in their actual folders. Keep it separate from all other mounts. The SQLite installation row stores scan frequency (5 minutes initially) and default expiration (never initially). The appearance settings hold separate disable-shares flags for maintenance and coming soon. The owner can change these through File-bin and Appearance. There are no new required environment variables.

See [File-bin](file-bin.md) for scan timing, access policies and transfer limits. The two large upload locations accept 1030 MiB request bodies with a 1024 MiB PHP per-file limit. Allow sufficient temporary disk space and account for request limits at the proxy.

## 0.7 backups

The existing /backups mount holds private ZIPs. SQLite stores the schedules, retention counts, next runs, tracked archive names and success or failure status in backup_schedules. No new environment variables are required. The scheduler uses the effective timezone. A configuration restore changes the saved timezone without overriding WRENDERR_TIMEZONE. [Backup scope](backups.md) describes which settings travel with an archive.

## 0.6 publishing

The entries, entry_slugs, entry_media and media tables store canonical Markdown, metadata, reserved addresses and media references. The existing `/media` mount holds image bytes under generated identifiers. Keep this mount private and separate from `/files`. Preview and publication use the same CommonMark configuration. Code highlighting is bundled locally at build time. No new runtime services, mounts or environment variables are required.

## Release checks in 0.8

In **System information**, enter a trusted public GitHub repository as `owner/repository`. No official source has been designated. Leave the field empty to keep checks off. The scheduler checks weekly by default. Daily and six-hour intervals are also available. **Save and check now** requests an immediate check when configured.

Wrenderr reads `version.json` on the default branch through the GitHub contents API. Use a JSON object under 64 KiB. The example below illustrates the proposed format with fictional versions. Only list versions with available images.

```json
{
  "stable": "1.0.0",
  "beta": "1.1.0-beta.1",
  "development": "1.2.0-alpha.1",
  "versions": ["1.0.0", "1.1.0-beta.1", "1.2.0-alpha.1"]
}
```

A channel selects its named value in the versions list. Pinned selects the exact version you enter. A missing pin, invalid file or failed request leaves the previous successful result for that selection visible alongside an error. Changing the selection or source clears the old result. Release settings and retention policies persist in SQLite on this installation. No image is pulled or installed by the checker.
