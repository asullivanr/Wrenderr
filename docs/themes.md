# Wrenderr - Themes

## Installing a theme

On the host, open the themes mount chosen at installation. Create `public/paper` or `admin/paper` inside it. Folder names start with a lowercase letter and can contain lowercase letters, digits, underscores and hyphens (48 characters maximum). The name `default` is reserved. Reload **Appearance → Themes**, choose the theme for the appropriate area and save. Select **default** to return to the bundled presentation.

Each area has a separate folder, template list and bundled fallback under `resources/themes`. The 0.3 theme interface changes the presentation of these fragments. Blade owns document structure, navigation, links, artwork, countdown, form controls, scripts, authentication and authorization. Admin fragments render only after the owner checks succeed. Both areas supply footer slots. [Product credit](licensing.md#provider-attribution) is optional, including for managed hosting.

| Area | File | Available values |
| --- | --- | --- |
| Public | `hero.twig` | `site`, `mode`, `title`, `message` for the active page or maintenance notice |
| Public | `section.twig` | `title`, `message` for one visible section |
| Public | `article.twig` | `title`, `kind`, `site` for an authorized post or page heading |
| Public | `footer.twig` | `site`, `footer` |
| Admin | `heading.twig` | `site`, `title` |
| Admin | `footer.twig` | `site` |

For example, save this as `public/paper/hero.twig` in the themes mount.

```twig
<small>{{ site | upper }}</small>
<h1>{{ title }}</h1>
{% if message %}<p>{{ message }}</p>{% endif %}
```

## Template boundaries

Use UTF-8 text up to 16 KiB per file. The restricted Twig environment accepts scalar names, optional upper or lower filters and simple if, else and endif blocks testing one value. Interpolated values are HTML escaped. Allowed markup consists of balanced h1, h2, p, strong, em, small, span, div, blockquote, mark and br tags without attributes. Use a single h1 in the hero and admin heading. Include and inheritance, raw output, executable code, scripts, custom CSS and arbitrary attributes are unsupported.

Missing, malformed, linked outside the selected root or unsupported templates fall back individually to the bundled fragment for their own area. A file in the other root cannot supply a missing fragment. Keep write access to the theme mount restricted to the operator. Review custom content, contrast, keyboard use, long text, mobile widths and both palettes before public use. The [blog study](../design-preview.html) remains the visual reference.

