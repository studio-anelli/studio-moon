# Studio Moon 0.2.0

Atmospheric loading and image reveals for existing WordPress content images and backgrounds. A static, image-derived colour field with fine grain reveals the photograph using Snap or Fade. No new page-builder element or custom administration branding.

## Setup

1. Install/activate the plugin, or update through Git Updater from the private `studio-anelli/studio-moon` repository, branch `main`.
2. Open **Studio Moon** in the WordPress sidebar.
3. Use **Prepare existing images** once for the current Media Library. New uploads are prepared automatically. Source image files are not changed.
4. Enable the atmosphere and choose where it runs, then save.
5. Clear the site’s HTML/optimization cache after changing settings or preparing palettes.

## Where it runs

All targeting is managed in **Studio Moon**, not in individual page editors.

- **Enable atmosphere** is the master switch.
- **Apply to → All public pages and archives** uses the effect throughout the site, except individual exclusions.
- **Apply to → Selected pages, post types and archives** combines the selections below:
  - **All items by post type:** every current and future singular item of a checked type. Pages, Posts, Portfolio and other registered public types are detected automatically.
  - **Archives by post type:** archives are selected independently of singular items. Posts includes the blog index, category/tag, author and date archives. A custom type includes its own archive and associated taxonomy archives, such as Portfolio categories.
  - **Individual pages or items:** choose a content type, search, and check results to add them to the saved selection.
- **Individual exclusions** always take priority, including over a selected post type or global coverage. Use the same search controls to add exclusions; uncheck a saved item to remove it.

Selecting Portfolio singular items does not automatically select its archive, and vice versa. A regular page containing a portfolio grid is still a Page; select that page or the Pages post type.

When upgrading from 0.1.x, old per-page enabled/disabled choices are migrated into the central selections/exclusions. The page-editor metabox is removed. If only individual pages were enabled before, the upgrade uses Selected mode to preserve that scope. A previous global enable remains All mode with its exclusions preserved.

## Images and reveal

- **Content images** and **Background images** can be enabled independently.
- **Reveal trigger:**
  - **While the image loads:** show the atmosphere only during loading. Images already downloaded appear immediately.
  - **When the image enters the viewport:** reveal each image once it is both decoded and visible, including cached/preloaded images. Use this mode when the desired effect should be visible while scrolling.
- **Reveal:** Fade or Snap.
- **Fade duration:** 0–3 seconds, in 0.05-second increments. Default 0.2 seconds. Applies to both content and background images. Snap is immediate regardless of duration.
- **Grain**, **Field softness** and **Colour separation:** 0–100%.
- **Composition seed:** keeps the colour arrangement consistent across visits.

No artificial hold time is added. Reduced motion uses an immediate reveal.

## Image/element exclusions

- **Media Library → image attachment → Exclude this image** excludes that attachment everywhere, including backgrounds resolved from its URL.
- Standard WPBakery row, column and single-image settings include **Extra → Atmospheric loading → Exclude this item and its images**.
- For Impreza-specific elements or theme templates, use the existing CSS class field: `sm-no-atmosphere`. The class excludes the element and its descendants. `data-sm-atmosphere="off"` is also supported.
- Logos/icons, SVGs and images in headers/navigation are skipped. Image files whose longest side is 128px or less are not prepared.

## Behaviour and compatibility

- The plugin preserves original image elements, `srcset`, `sizes` and native lazy loading. It does not replace image sources or wrap them in new layout elements.
- Content-image canvases are positioned within the existing parent and removed after reveal. A static parent is temporarily made relative, then restored.
- Backgrounds use an additional CSS background layer, preserving the element’s content, cover/position/repeat settings and existing gradient overlays. This covers inline backgrounds, standard WPBakery row/column backgrounds and recognized Impreza background layers.
- Dynamically inserted images and changed backgrounds are observed.
- If JavaScript is unavailable or a resource fails, original browser loading remains usable. Loading failures release the atmosphere after 20 seconds.
- No external API, script, webfont or remote image analysis is required.

## Palette preparation and limits

- Palettes are prepared locally through the WordPress image editor plus GD or Imagick. At least one of those image-processing extensions is required.
- Previously unprepared attachments encountered on the front end are scheduled through WP-Cron. Run the preparation button for reliable first-visit coverage.
- Automatic background URL lookup is limited to local Media Library URLs. External/CDN-rewritten URLs, CSS `image-set()`, pseudo-element backgrounds and slideshow/video backgrounds are left untouched in this release.
- Unsupported/unprepared resources use normal browser loading.
- A restrictive Content Security Policy that blocks `data:` images prevents the atmospheric background layer; the original background remains usable.
- Premium Impreza/WPBakery packages were not available in the test environment. Their standard adapters are included, but theme-specific layouts and slider interactions should still be checked on the actual site.

## Validation

Tested in WordPress 7.1.4 / PHP 8.3.36:

- Activation, native settings forms and palette generation.
- Central singular-page, post-type, blog-index, Portfolio archive and Portfolio-taxonomy targeting.
- Exclusion precedence and the master switch.
- Migration of legacy enabled/disabled pages.
- Native UI search, selection, save and duration persistence.
- Prepared palettes, source/`srcset` retention and local-media-only public lookup with private-parent protection.
- Slow-loading content/background fixtures; background layers and positions restored after reveal.
- Cached offscreen image/background atmospheres waiting for visibility and being removed after entry.

All source is included; no build step is needed. Deactivation stops the effect. Settings and prepared palettes remain for reactivation.

Extension points: `sm_atmosphere_enabled` filters the resolved enabled state; `_sm_atmosphere_exclude` attachment meta (`1`) excludes an attachment.

License: GPL-2.0-or-later.
