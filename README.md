# Studio Moon 0.1.1

First test release: atmospheric loading for existing images. No new page-builder element, custom dashboard, logo, palette or typography.

## Install and start on one page

1. In WordPress, open **Plugins → Add Plugin → Upload Plugin** and upload `studio-moon-0.1.1.zip`. Activate it.
2. Open **Settings → Studio Moon**. Leave **Enable by default** unchecked for the first test.
3. Click **Prepare existing images** and wait for completion. New image uploads are prepared automatically. This stores small colour palettes in attachment metadata; the source files are not changed.
4. Edit a test page. In the native **Image loading** box, choose **Enable on this page**, then save.
5. View the page with an uncached image request. The static, grained colour field covers a pending image; it leaves with a **0.2-second fade** or **Snap** once the image is decoded. In loading mode, already loaded images appear immediately. For a visible reveal on scroll, choose **When the image enters the viewport**. No artificial hold time is added.
6. Once the test looks right, check **Enable by default** to apply it across the site. A page can still choose **Disable on this page**.

If the site caches HTML, clear that cache after changing global/page settings, preparing palettes or excluding media. A palette already embedded in a cached page cannot update until that HTML cache is refreshed.

## Standard WordPress controls

**Settings → Studio Moon**

- Global default on/off.
- Content images and background images enabled independently.
- Reveal: 0.2-second fade (default) or Snap.
- Reveal trigger: **While the image loads** (default) or **When the image enters the viewport**. Viewport mode reveals cached and preloaded images once as they become visible.
- Grain, field softness and colour separation, 0–100%.
- Composition seed. The same number keeps compositions consistent across visits.
- Prepare existing Media Library images.

**Page/post → Image loading**

- Use global setting.
- Enable on this page.
- Disable on this page.

This affects the front-end page, including its backgrounds. The WPBakery inline editor is left alone.

**Media Library → image attachment**

- Check **Exclude this image** to exclude that attachment everywhere, including backgrounds resolved from its URL.

**WPBakery → existing row/column/single-image settings → Extra**

- **Atmospheric loading → Exclude this item and its images**, when standard WPBakery elements are registered.
- Impreza-specific elements can use the existing CSS class field: `sm-no-atmosphere`. No new builder element is registered.
- The class works on any element and excludes its descendants. `data-sm-atmosphere="off"` is also supported for theme templates.

## What is supported

- Existing WordPress content and attachment images, including `srcset`, `sizes` and native lazy loading. The plugin does not replace the image source or wrap it in a new element.
- WordPress image backgrounds, inline CSS backgrounds, standard WPBakery row/column backgrounds and Impreza background layers detected through their standard markup.
- Background cover/position/repeat and existing gradient layers remain attached to the original element. Text and content do not sit inside a new overlay wrapper.
- Both server-annotated markup and dynamically inserted images/backgrounds are observed.
- Reduced motion uses an immediate reveal. With JavaScript unavailable, the original images and backgrounds still work.
- Failed, unsupported or unprepared images fall back to ordinary browser loading.
- No third-party API, external scripts, webfonts or remote colour analysis.

## Palette preparation and limits

- Palettes are prepared locally on the WordPress server through its image editor plus GD or Imagick. GD or Imagick must be available for image preparation.
- Existing media not yet prepared is scheduled for background preparation when encountered. Run the preparation button for reliable first-visit coverage, particularly on sites with infrequent WP-Cron runs.
- Automatic colour lookup for CSS backgrounds is restricted to local Media Library URLs. External/CDN-rewritten background URLs, CSS `image-set()`, pseudo-element backgrounds and slideshow/video backgrounds are left untouched in this version.
- Unprepared, external or unsupported backgrounds load normally. The plugin never proxies remote images or delays the original image request.
- SVGs, small image assets, logos/icons and images inside headers/navigation are skipped. Tiny image files (longest side 128px or less) are not prepared.
- Content image canvases are positioned within the image’s existing parent and removed after reveal. A static parent is temporarily made relative, then restored. Complex theme-specific positioning and sliders still require a test on the real site.
- CSS background atmospheres use an added background layer with an embedded image. A restrictive Content Security Policy that disallows `data:` images prevents that layer; the original background remains usable.
- Failure protection releases an atmosphere after 20 seconds rather than allowing it to cover content indefinitely.

## Validation

Validated in an isolated WordPress 7.1.4 / PHP 8.3.36 installation:

- Activation and native settings rendering.
- Server palette generation through the WordPress image editor.
- Global/page override precedence.
- Attachment and content annotations; native responsive image attributes retained.
- Individual Media Library exclusions and WPBakery container exclusion markup.
- Public palette lookup accepts local media and rejects media attached to private/password-protected content.
- Value validation and removal of unapproved reveal modes.
- Native palette preparation interface and front-end slow-loading content/background fixtures.

The premium Impreza and WPBakery packages were not available in this environment. This release implements their standard adapters, but a real Impreza/WPBakery test remains necessary before production use.

## Files and deactivation

All source is in this ZIP. There is no build step or proprietary dependency.

Deactivation stops the effect without modifying images or page layouts. Options and prepared attachment palettes remain in the database so reactivation does not require rebuilding them.

PHP extension hooks:

- `sm_atmosphere_enabled`: override the resolved page/global enabled state.
- `_sm_atmosphere_mode`: page meta (`enabled`, `disabled`, absent = inherit).
- `_sm_atmosphere_exclude`: attachment meta (`1` excludes).

License: GPL-2.0-or-later.

## 0.1.1 changes

Lazy-image preparation now starts before the browser’s usual native preload boundary, rather than waiting until 300px from the viewport. The optional viewport trigger waits for both image decoding and visibility before revealing. Existing settings keep loading-only mode until explicitly changed.
