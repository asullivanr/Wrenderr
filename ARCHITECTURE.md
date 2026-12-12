# Wrenderr - Architecture

Wrenderr v1 runs one PHP/Laravel application in one Docker container. Publish versioned images to GitHub Container Registry. Compose describes the same single service for ZimaOS and other Docker hosts.

## Runtime

```text
Browser → reverse proxy → Wrenderr container
                          ├─ Nginx → PHP-FPM → Laravel
                          ├─ Laravel scheduler
                          └─ Laravel queue worker
                                    ↓
                          Persistent host mounts
```

Use the same configuration, application key and SQLite database across web and background processes. Start workers only after storage validation and migrations. Keep setup available on a fresh installation. Report failed initialization without silently creating a replacement database on a missing mount.

Proposed implementation defaults are a process supervisor for startup and shutdown and a SQLite-backed job queue. No additional database or queue container is planned for v1.

## Application boundaries

| Area | Responsibility |
| --- | --- |
| Core | Setup, settings, authentication, authorization, routing and shared jobs |
| Publishing | Posts, pages, categories, tags, media references, feeds and Markdown exchange |
| Sharing | File discovery, collections, share policy, usage limits and delivery |
| Administration | Owner workflows, backups, logs, maintenance and update checks |
| Presentation | Public and admin theme selection, template resolution and view data |

Keep modules internal to Laravel. Publishing requests file embeds through the sharing module so the same access policy applies everywhere. Future plugin support is a low priority. Do not build a plugin loader or public extension API for v1.

## Presentation

Use Blade for application-owned views, Alpine.js for interactive controls and Tailwind CSS for styling. Use restricted Twig templates for both public and admin theme overrides. Keep Blade and PHP execution outside the theme interface. See [theme boundaries](docs/themes.md).

## Data and configuration

SQLite is the v1 database. Plan for MariaDB/MySQL and PostgreSQL later. Store authoritative post and page Markdown and metadata in the database. Use CommonMark with extensions for preview and published output. Support Markdown import and export. Store uploaded binaries on mounted storage.

Separate deployment variables, mounted configuration and secrets, and database preferences as described in [configuration](docs/configuration.md). Keep runtime data outside the image so it persists across container replacement.

## Request paths

In the reference deployment, Pangolin forwards requests to the Docker deployment. The application checks visibility and share limits before rendering pages or streaming files. Keep the mounted file store outside direct public URL mappings. Group management operations under `/admin`.

## Background work

Run scheduled scans, backups, analytics aggregation, retention and update checks inside the deployment. Enforce expiration on each request even if background work stops. Do not register paste routes or require a paste service in v1.
