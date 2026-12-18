# Wrenderr - Security design targets

The 1.0 release candidate is for loopback review only. A private reporting channel still needs to be selected before release.

Keep the generated Compose file and host directories private. Protect them with host permissions. Anyone with the setup token and access to the unconfigured site can claim ownership. Enter the token only in the setup form. Setup requires a CSRF-protected POST, checks the random token and conditionally writes the owner password hash once. The stored hash locks setup even if token cleanup fails. Check that the token file is gone after setup. The setup session is temporary and grants no admin access.

## Owner access

Local mode relies on the generated loopback binding. Never expose local mode to a network. Owner operations require an active site session and state-changing requests require CSRF protection. Session records and login lockout state persist in SQLite. The scheduler expires inactive devices and the application checks expiry on every protected request. The local password reset revokes all owner sessions.

### Pangolin integration contract

This has been tested with simulated requests only. Before using a live proxy, verify these requirements on the specific deployment.

1. Require HTTPS and owner-only Pangolin user authentication for setup, /admin and all management subpaths. Default to requiring authentication for unknown routes. Allow only the public paths and methods listed below without upstream authentication. Keep the origin private and reachable only by the trusted upstream. Preserve the external host and port.
2. Configure [Pangolin identity forwarding](https://docs.pangolin.net/about/changelog) for `Remote-User`. Set `WRENDERR_ACCESS` to `pangolin` and `WRENDERR_PROXY_USER` to the exact expected username. Configure a trusted upstream to strip any incoming identity and proxy headers and set them only after successful authentication.
3. Provision 32 random bytes represented by 64 lowercase hexadecimal characters in `/config/proxy.key`. Have the trusted upstream send the matching value as `X-Wrenderr-Proxy`. Protect the upstream connection, restrict file access and exclude these headers from logs. If the proxy cannot securely overwrite both headers, keep the installation private until that is resolved.
4. Confirm unauthenticated users cannot reach sign-in. With Pangolin authorization, confirm the site password is still required. Check that an expired proxy session blocks access even with a valid site cookie. Test the origin separately with no proxy credentials. Expect network denial or HTTP 403.

For site presentation the application exempts GET and HEAD on the exact paths `/`, `/blog`, `/rss.xml`, `/health`, `/palette.css`, `/branding/logo`, `/branding/icon`, `/branding/avatar` and `/branding/background` from proxy checks. Static bundled assets are public. The homepage does not start a visitor session. The branding controller serves only configured images appropriate for the current mode. Maintenance does not grant any access to administration. The shared key authenticates the upstream, which is responsible for validating the actual Pangolin session. Wrenderr does not configure Pangolin session durations.

## Theme and branding boundaries

See [theme restrictions](docs/themes.md). Never grant theme authors write access to application code. Image files are private on disk, but published branding is public and may contain metadata. Remove sensitive metadata before upload. An old image that is detached remains on disk and has no direct route.

## File delivery

In addition to the site paths above, allow GET and HEAD for /f, /d, /preview and /raw followed by a share identifier and optional numeric collection member ID. For file delivery, POST is public only on the corresponding /f and /d share routes for password entry and explicit downloads. Require HTTPS. Apply the owner-only upstream policy to all /admin/files paths including upload, replacement, scan, review, owner previews and downloads. Do not expose the files mount as an Nginx alias.

The application checks both member and collection rules on nested requests. It checks the opened stream against the recorded digest and rechecks authorization inside an immediate SQLite transaction before claiming any downloads. A protected share requires a browser session, separate from owner authorization. Changing the password invalidates its grant. File responses use a sandbox policy, no-store caching and MIME sniffing protection. Only supported raster images are displayed as images.

Only trusted operators should write directly to the files mount. The scanner ignores filesystem links and hidden paths. Scan and delivery checks are not a sandbox for hostile concurrent host writes. Avoid in-place writes while serving a file. Treat original IDs and aliases as sensitive links and avoid logging them at the upstream.

## Publishing

Allow anonymous GET and HEAD requests for `/blog/{slug}` and `/pages/{slug}`, and POST to those entry URLs for password submission. Allow only reads for their `/media/{token}` subpaths. Protect Writing, Markdown previews, imports, exports and the media library under `/admin` with both authentication layers in the reference deployment.

Only published posts appear in the blog and RSS. Previously distributed RSS items may remain in readers after removal. Live file cards apply the current share policy and link through the share controller. Embedding an unlisted file shares its link with every reader. A protected entry cannot revoke access to a link already copied from it.

Public requests check the current entry state before redirecting, rendering or reading media. Draft, deleted and hidden entries do not expose old addresses. Only published pages can appear in automatic navigation. Unlisted links can be shared by anyone who receives them. Password grants are tied to the entry and password hash. Changing the password invalidates previous grants. Failed password checks are throttled after ten attempts in five minutes.

The CommonMark renderer escapes raw HTML, disables unsafe link schemes and rewrites image nodes to scoped library paths. Imported image destinations cannot automatically request File-bin downloads. Editing and reading an entry use separate image routes. Never serve the media directory directly. Treat uploaded images as potentially containing private metadata.

## Backup access

Protect all of /admin/backups and /setup/backup at the upstream. Keep the backups mount private and writable only by trusted operators and Wrenderr. A ZIP can hold private writing, file contents, share credentials in hashed form and an optional owner password hash. Checksums detect damage. Anyone who can replace an archive can also change its checksums. Import only known, trusted copies. Keep a separately protected copy off the Docker host.

Restores invalidate sessions and can reinstate previously active links, download allowances and published content. Review visibility before reopening access. See [backup scope](docs/backups.md).

## Later milestones

- Repeat owner and proxy checks for every new management route.
- Repeat session checks during deployment rehearsals.
- Keep backup archives and secrets outside the public site. Exclude passwords, session tokens and protected content from activity logs.






## Activity and version checks

Keep the activity log, anonymous totals, recycle bin and system information behind both owner checks on the reference deployment. Event names omit URLs, request bodies, credentials, tokens and item names. Activity archives still reveal the timing of operations. Store them privately.

Configuring a repository enables outbound HTTPS to api.github.com. GitHub sees the host's outbound IP and the requested repository. Wrenderr sends no site credentials and follows no redirects. Select a trusted source and independently verify the image before pulling it. The checker cannot install code.
