# Wrenderr - Administration

## Local review

Open [the dashboard](http://127.0.0.1:8080/admin). Sign in with the owner password chosen during setup. No username is needed. Five failed attempts lock password sign-in across the installation for 15 minutes. A successful sign-in clears the count.

Use a second browser profile to see another device. Refresh the dashboard to update the list. Device descriptions come from the browser and may be inaccurate. Timestamps use the effective site timezone. **Revoke** ends one other session. **Log out** ends the current session. **Log out everywhere** ends all Wrenderr sessions, including the current one. Revocation takes effect on the next request. Sign out of Pangolin separately when using it.

## Password recovery

Run this on the Docker host from the project root using your installation's Compose path.

```powershell
docker compose -f .work/compose.yaml exec wrenderr php artisan wrenderr:reset-password
```

Enter the new password twice at the hidden prompts. Use at least 12 characters and at most 72 bytes. Keep credentials out of command arguments. A successful reset clears the lockout and signs out all devices. There is no web reset endpoint.

## Later milestones

The planned v1 sidebar groups content, file sharing, appearance and system settings. Use pinned shortcuts and a compact activity summary on the dashboard. Keep detailed logs and system information on their own pages.

Deleted records stay in the recycle bin until manually removed. Expiration disables public access without moving items to the bin.

## Homepage and appearance in 0.3

Open [Appearance](http://127.0.0.1:8080/admin/appearance) after sign-in. The homepage starts in the mode chosen at setup. Select a mode to edit its title, message, featured links and up to three optional sections. Each section has its own heading, text, links, visibility and position. Equal positions keep the original section order. Switch between modes in the form and leave the one to publish selected before saving. All four configurations are saved together.

- **Coming soon** supports square artwork and an optional countdown in the effective site timezone. The countdown disappears at zero. Only the owner changes modes.
- **Welcome** supports an introduction and selected links.
- **Personal landing** uses the avatar, biography and featured links. Use sections for projects and social links.
- **Blog** shows an editable empty state pending posts and the feed.

Use one `Label | https://example.org` per line for navigation, footer, featured and section links. Only absolute HTTP and HTTPS destinations are supported. An empty footer text uses the site name. Choose light and dark backgrounds and accents with readable contrast against the fixed text colors. Public visitors can follow their system or save a light or dark preference in their own browser. The admin palette follows the system independently.

Branding accepts PNG, JPEG and WebP files up to 1 MiB and 4096 × 4096 per image. Remove detaches an image from the site. Replaced and detached files stay on the private branding mount. New uploads take precedence over removal. Choose [themes](themes.md) independently for public pages and administration.

**Maintenance** replaces the public page with HTTP 503 and a retry interval of one hour. Visitors see the notice instead of the selected mode, links, sections, countdown or mode artwork. The site identity, footer text, palette and theme remain visible. The owner can sign in, edit the notice or homepage and turn maintenance off. Health checks continue to run. Use the two Disable shares switches to control [file and collection access](file-bin.md) in each mode.


## Writing and media in 0.5

See [Publishing](publishing.md) for Markdown, visibility, import and export, category filters, images and navigation. The writing editor and media library require the same owner session and proxy controls as the dashboard. Posts and pages can be visited directly after publication. The Blog homepage feed is planned for 0.6.
