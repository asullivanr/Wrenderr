# Wrenderr contributor instructions

## Start here

Wrenderr is a self-hosted, single-owner publishing and file-sharing application. Preserve the two final r characters. Keep installation-specific domains, branding and data out of the distributed defaults.

1. Read [the roadmap](ROADMAP.md) and [development checklist](docs/development.md) to identify the active milestone and review status.
2. Consult [the product specification](SPEC.md), [architecture](ARCHITECTURE.md), [security goals](SECURITY.md) and the relevant guides in [docs](docs/). The specification includes future work. The roadmap determines release scope.
3. Inspect existing files and local changes before editing. Preserve the planning documents and [design study](design-preview.html) when scaffolding Laravel.

## Work one milestone at a time

Complete and verify the agreed milestone before requesting owner review. Report what works, how to reproduce it, tests run, untested areas and remaining decisions. Wait for owner review before proceeding to the next milestone. Keep review status in the development checklist.

Resolve routine implementation details within the agreed architecture. Discuss changes to the stack, release scope, access model, storage compatibility or licensing with the owner. Keep proposals distinct from approved requirements. Wrenderr uses [AGPL-3.0-only](LICENSE). Preserve [third-party notices](docs/licensing.md#third-party-notices).

## Implementation conventions

- Follow the [naming and versioning conventions](docs/development.md#naming-and-versioning). Use Docker Desktop on Windows for local development. Keep the Compose deployment portable to ZimaOS.
- Run Laravel, PHP-FPM, Nginx, the scheduler and a queue worker in one container. Use SQLite for v1. Keep persistent state on the configured mounts and ensure container replacement preserves it.
- Use Blade for application-owned views, Alpine.js and Tailwind CSS for interaction and styling, and CommonMark for Markdown. Store canonical content in SQLite.
- Use restricted Twig for themes. Keep public and admin template roots and fallback chains separate. Enforce permissions before rendering. Preserve mobile usability, keyboard navigation and light and dark theme support.
- Keep the paste-bin and plugin system outside v1. Avoid unused routes, menu entries and service dependencies for deferred features.

## Safety and verification

- Protect setup and owner operations. Keep credentials, keys, SQLite files, uploads and backups out of source control, image layers, logs and public web paths. Use sanitized examples.
- Respect [configuration precedence](docs/configuration.md). Never silently replace missing persistent data or regenerate a configured installation's key.
- Use disposable test data and isolated mounts. Test fresh startup, repeat startup, failure handling and persistence when changing installation or storage. Exercise both allowed and denied access when changing permissions.
- Run relevant automated tests and the milestone checks. Record actual results and missing prerequisites. Never mark a check complete based only on reading the code.
- Update affected guides, the roadmap and [changelog](CHANGELOG.md) alongside behavior changes. Document reproducible commands after verifying them.
