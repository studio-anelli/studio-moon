# Studio Moon 0.3.0

Atmospheric loading and image reveals for existing WordPress content images and backgrounds. A static, image-derived colour field with fine grain reveals the photograph using Snap or Fade. No new page-builder element or custom administration branding.

## Setup

1. Install/activate the plugin, or update through Git Updater from the private `studio-anelli/studio-moon` repository, branch `main`.
2. Open **Studio Moon** in the WordPress sidebar.
3. Use **Prepare existing images** once for the current Media Library. New uploads are prepared automatically. Source image files are not changed.
4. In **Content**, enable the atmosphere and choose where it runs, then save.
5. In **Settings → Images & reveal**, choose a 1, 2 or 3-second hold, plus Snap or Fade.
6. Clear the site’s HTML/optimization cache after changing settings or preparing palettes.

## Tabs

The native WordPress settings screen has two main tabs:

| Main tab | Sub-tabs |
| --- | --- |
| Content | Pages, Post types, Archives, Exclusions |
| Settings | Images & reveal, Appearance, Media Library |

Tab switching preserves unsaved edits. Save Changes saves all panels together. The selected sub-tab is remembered during the browser session.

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
- Images reveal **only after entering the viewport**, including cached and preloaded images.
- **Hold before reveal:** 1, 2 or 3 seconds, default 1. The timer starts when the atmosphere is visible, not when the page or image starts loading. If you scroll away before the reveal, it resets and starts again on re-entry. The photograph must also be decoded before revealing, so a slow image never reveals before it is ready.
- **Reveal:** Fade or Snap.
- **Fade duration:** 0–3 seconds, in 0.05-second increments. Default 0.2 seconds. Applies to both content and background images. Snap is immediate regardless of duration.
- **Grain**, **Field softness** and **Colour separation:** 0–100%.
- **Composition seed:** keeps the colour arrangement consistent across visits.

Reduced motion skips the hold and fade and uses an immediate reveal on viewport entry.

## Image/element exclusions

- **WordPress Media Library → image attachment → Exclude this image** excludes that attachment everywhere, including backgrounds resolved from its URL.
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
- Previously unprepared attachments encountered on the front end are scheduled through WP-Cron. Run **Settings → Media Library → Prepare existing images** for reliable first-visit coverage.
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
- Native UI search, selection, save, cross-tab edit preservation and hold/duration persistence.
- Deterministic hold tests: no offscreen countdown, exact elapsed hold, cancellation on exit and restart on re-entry.
- Prepared palettes, source/`srcset` retention and local-media-only public lookup with private-parent protection.
- Slow-loading content/background fixtures; background layers and positions restored after reveal.
- Cached offscreen image/background atmospheres waiting for visibility and being removed after entry.

All source is included; no build step is needed. Deactivation stops the effect. Settings and prepared palettes remain for reactivation.

Extension points: `sm_atmosphere_enabled` filters the resolved enabled state; `_sm_atmosphere_exclude` attachment meta (`1`) excludes an attachment.

License: GPL-2.0-or-later.

## Upgrade to 0.3.0

Existing targeting and appearance choices are preserved. Reveals now always wait for viewport entry, with a one-second default hold. Loading-only mode has been removed as requested.

## Smooth scrolling and parallax (0.4.0)

Both modules are optional and disabled on upgrade. In **Scroll → Settings**, enable Lenis (locally bundled v1.3.27, MIT). Defaults: smoothing 10/100 = 0.10, wheel response 85%. Touch, reduced motion, nested scroll areas and unavailable scripts retain native scrolling. An existing Lenis instance is respected.

In **Parallax → Settings**, enable the module and set image travel (0–150px), background travel (0–150px), section content travel (0–80px), overscan (0–30%) and Direct / Soft / Cinematic easing. Defaults match DURF Motion: 35px / 45px / 20px, 8% overscan, Soft easing. Both modules are independent of Atmosphere targeting: Lenis applies site-wide when enabled, and parallax applies to explicitly marked elements.

Use WPBakery’s existing element **Moonstudio → Parallax** dropdown, or these Extra CSS classes:

- `sm-image-parallax`: an image inside a clipped frame. Can be put on an image element or its image container.
- `sm-bg-parallax`: a background image, with the row and text stationary. Supports Impreza background layers and CSS backgrounds; keeps gradients, positioning, fit and repeat.
- `sm-section-parallax`: inner section content; the row stays in document flow. Supports Impreza and WPBakery inner wrappers and columns.
- `sm-no-parallax`: exclude an element and descendants. `sm-no-smooth` / `data-lenis-prevent`: retain native scrolling in a container.

Parallax is opt-in per element. Disable the theme’s own parallax on that element. Existing CSS individual translate/scale properties are respected by skipping conflicting targets. Reduced motion disables parallax. Image and cloned-background movement starts after any active atmospheric reveal. The atmosphere is not replayed when its background is transferred into a parallax layer. Optional per-element attributes: `data-sm-parallax="60"` (travel in px), `data-sm-easing="cinematic"`. Dynamic content can call `window.StudioMoonMotion.refresh()`.

## Administration (0.4.1)

Native WordPress main tabs: **Atmosphere**, **Parallax**, **Scroll**. Atmosphere has **Content** (individual items, post types, archives and exclusions) and **Settings** (enable, reveal, appearance and media preparation). Parallax and Scroll each have their own **Settings** subtab. Atmosphere → Content controls Atmosphere only. Scroll and Parallax operate independently. Saving any tab preserves all other fields and selections.

### Atmosphere fields (0.4.2)

Broad, smoothly interpolated colour meshes replace radial blobs, avoiding central star shapes. Palette colours, blend balance, gentle curvature and orientation vary deterministically with the composition seed and image key. Softness, colour separation and fine grain controls remain available.

## Sliders (0.5.0)

Open **Studio Moon → Sliders → Add new slider**. A native WordPress editor provides three metaboxes: Content, Layout, Playback and interaction. Publish the slider and embed its shortcode `[studio_moon_slider id="123"]` in a Shortcode block or WPBakery Text Block, or use the **Studio Moon Slider** WPBakery element.

| Layout | Behaviour |
| --- | --- |
| Filmstrip | Multiple images across; native horizontal swipe and inertial mouse drag. |
| Cards | One prominent central card with visible, subtly receding neighbours; manual dragging snaps to a card. |
| Columns | Independent vertical image streams with alternating travel directions; desktop and mobile column counts. |

Sources: ordered Media Library images, or the latest published items of a public post type, including Impreza portfolios. Portfolio items use featured images and can link to their projects. Private/password-protected items and media belonging to private parents are excluded. Sliders are explicitly placed and do not depend on Atmosphere’s page targeting.

Per-slider controls include desktop/mobile columns, image ratio (including natural proportions), cover/contain fit, gap, radius, wall height, captions, looping, continuous autoplay speed, inertia, drag, hover pause, optional page-scroll influence, image drift, previous/next buttons and full-image lightbox. The editor uses the native media picker, sortable image list and keyboard-accessible Earlier/Later controls. No custom admin branding or styles.

Autoplay is off by default. Continuous motion pauses offscreen/in hidden tabs/on keyboard focus and respects reduced motion. Hover pause is optional. Vertical column touch gestures scroll the page; use the buttons, arrow keys or mouse drag to browse a column. Horizontal galleries retain native swipe. Lightbox uses the native dialog focus trap and Escape to close; image links work without JavaScript. Without JavaScript galleries remain readable, scrollable content. Gallery assets are bundled locally; the runtime script only loads when a slider renders.

Validation: WordPress/PHP integration covers published/draft visibility, unique instance IDs, image captions/alt text, portfolio selection, bounded settings, nonce/capability checks and native editor rendering. DOM-based behavioural tests cover counter-motion, continuous looping, pause/manual navigation, offscreen suspension, reduced motion and responsive rebuilds. Final appearance should also be checked in the active theme, particularly mobile image proportions and gaps.

## Direct WPBakery element (0.6.0)

In WPBakery choose **Add Element → Studio Moon Slider**. **Content** selects and orders Media Library images with the native `attach_images` picker, or selects a portfolio/post source. **Layout** controls Filmstrip / Cards / Columns, responsive counts, proportions, fit, gaps, radius and captions. **Playback** controls autoplay, looping, inertia, scroll response, drag, navigation, drift and lightbox. No separate saved slider is required.

For reusable galleries, the optional **Saved slider ID** field still loads a published saved slider, whose settings take priority. Existing ID-only embeds continue to work. Inline shortcodes also work: `[studio_moon_slider ids="12,34,56" layout="columns" columns="3" autoplay="1"]`. Boolean options accept 1/0, yes/no, true/false or on/off; omitted values retain normal slider defaults.

## Slider motion refinement (0.6.1)

Arrow navigation now animates to measured slide positions, independently of autoplay and scroll impulses. **Playback → Navigation easing** offers Soft (balanced pickup/arrival), Editorial (responsive glide with a long settle; default), and Cinematic (slower pickup/arrival). **Navigation duration** is 300–1800ms, default 900ms. **Layout → Card depth** controls neighbouring-card emphasis and subtle movement through an arrival (0–100%, default 45%). These controls are also available in saved slider editors. Continuous autoplay/scroll response retain their separate speed and inertia controls.

Loop-copy image loads no longer rebuild the gallery. Cached cloned images previously triggered a repeating load/rebuild cycle that kept resetting movement, including arrow navigation. Gallery viewports also isolate their scrolling from theme smooth-scroll, snap and anchoring rules. Browser checks confirmed next/previous arrivals in Cards, Filmstrip and alternating Columns; a regression test covers cached-clone loads during navigation.

### Slider controls (0.6.2)

The visible Pause motion button has been removed. Optional previous/next buttons remain. Hover pause, offscreen/hidden-tab/focus pauses and reduced-motion behaviour are unchanged.

## Layout refinements (0.7.0)

Vertical columns keep alternating directions and use different stable speed multipliers: the first three are 0.78×, 1.14× and 0.94× the playback speed. Scroll response uses the same relative speeds. This applies automatically, including when desktop/mobile column counts change.

For Cards with Cover fit, the centred card grows to the full gallery width at its zenith and recedes into a smaller card as it moves away. The viewport crops the expanded image to fill the stage. Contain retains the card treatment; Card depth still controls recession.

WPBakery uses native dependencies to hide column counts in Cards, wall height outside Columns, card depth outside Cards, playback speed without autoplay and scroll influence when scroll response is off. Compound conditions also hide inertia and hover pause without continuous motion, and inline settings when a saved slider ID is entered. The saved-slider editor follows the same visibility rules. Hidden controls stay in the form so switching layouts does not erase settings.

Validation: server and DOM checks cover native field dependencies, preserved hidden values, distinct column velocities, full-width card geometry and neighbouring-card recession. Browser preview was unavailable for this revision; final appearance should be reviewed in the active theme.

### Column wall width (0.7.1)

In the Columns layout, **Layout → Column wall width** sets the centred wall to 10–100% of its containing WPBakery column. Default 100% preserves existing walls. Available in the direct element and saved editor; hidden for Filmstrip and Cards. Inline shortcode attribute: `wall_width="80"`. To span the page, use a full-width WPBakery row and keep this at 100%.

### Card handover and canvas radius (0.7.2)

Manual card navigation now follows three overlapping phases: pull back into a rounded card, move laterally, then expand during the final arrival. Cover retains a brief full-width zenith around the centre; cards stay opaque during handover. Continuous playback uses the position-based arrival envelope.

**Layout → Canvas border radius** (0–200px, default 0) clips the complete gallery image area in all layouts. It is separate from **Image corner radius** (individual images); navigation stays outside the rounded canvas. Shortcode attribute: `canvas_radius="32"`.

## Stability pass (0.7.3)

Slider geometry and image radius are measured during layout, not between card style writes every animation frame. Animation uses local layout coordinates, so an ancestor scale/translation does not change the card’s own zoom calculation. Only nearby cards receive visual updates. Unchanged image dimensions do not rebuild the loop or cancel navigation; actual layout changes preserve the remaining animation.

Atmosphere observation ignores transform, card-radius and other Studio Moon animation variables while retaining image source, real background and external custom-property changes. A bounded 12-entry colour-field cache shares identical renders across loop copies. Revealed-image state follows a clone, avoiding replays when a loop is rebuilt. Detached loop copies cancel pending image/background overlays instead of retaining viewport observers.

Horizontal touch interactions leave scroll position to native momentum until it settles, before autoplay resumes. Individual image parallax is skipped within slider-controlled galleries; section parallax on an outer section remains available.

Regression checks cover zero per-card geometry/style reads during steady animation, field-cache reuse and bounds, background change detection, native touch momentum, unchanged-image loads, navigation, loop boundaries and reduced motion. These fix identified sources of stutter; a final subjective smoothness comparison still needs review on the active site/device.

### Trackpad routing (0.7.4)

Lenis smoothWheel handles mouse wheels and trackpad wheel events. Horizontal galleries now use `data-lenis-prevent-horizontal`, so horizontal swipes stay in the gallery and vertical trackpad gestures keep Lenis page scrolling. Device-level coarse-pointer detection no longer disables Lenis wholesale: `syncTouch:false` preserves native touch while external mouse/trackpad wheel input is still smoothed. Reduced motion, scrollable nested content and another active Lenis instance remain respected.

Lenis must be enabled under **Scroll → Settings**. It applies site-wide, independently of **Atmosphere → Content**. Merely adding a slider does not enable page scrolling. Cached HTML generated with scrolling disabled must be cleared after saving the settings.

## Independent module scope (0.7.5)

**Atmosphere → Content** selections and exclusions apply only to atmosphere. **Scroll → Settings → Enable Lenis** enables page scrolling site-wide. **Parallax → Settings → Enable parallax** activates explicitly marked images, backgrounds and sections across the site. Sliders remain explicitly placed elements. No saved Atmosphere settings or choices are changed. Admin, feed, embed, REST, inline-builder and protected-page safeguards remain in place.

## Element controls (0.8.0)

WPBakery rows, columns and single-image elements have a **Moonstudio** tab. **Atmospheric loading** offers Default (page settings), Enable, or Disable. Enable opts the element and its images/backgrounds in even outside the Atmosphere selection or with the global atmosphere checkbox off. Element/ancestor and Media Library exclusions still take priority. The slider element also has the atmosphere control. Existing saved exclusions remain respected.

For **Single Image** and Impreza **Image**, choose **Parallax → Image in clipped frame**, then **Parallax direction → Vertical / Horizontal**. Motion follows page scrolling; the fixed frame stays in document flow, with overscan based on the chosen axis. Parallax must be enabled in its own settings. Slider-managed images retain their own controller.

The atmosphere runtime is available on public pages to discover element opt-ins in late-rendered templates and reusable blocks. It renders no automatic fields outside Atmosphere coverage unless an element explicitly opts in.

## Permanent homepage atmosphere (0.9.0)

Edit the homepage hero row in WPBakery and open **Moonstudio → Atmosphere background → Permanent background**. Choose **Background palette images** (up to four project images), then set a fixed composition seed. Their prepared colours are blended into one persistent field. The photographs are not displayed by this option. Prepare existing images through Atmosphere settings if palettes are missing, then reload the page.

Use **Background movement → Still** initially; optional Slow drift uses a 28-second GPU transform, pauses offscreen/in hidden tabs and respects reduced motion. **Text contrast** can lighten the field for dark typography or darken it for light typography, with 0–80% tint strength. Typography, row size and alignment remain native WPBakery settings. Existing content is not replaced or wrapped. This background is independent of image-loading reveal and Atmosphere page selection.

The option is off by default and does not alter the homepage until enabled on its row. Private/protected/excluded image sources are not used. If no usable palette is available, the row’s native background remains visible.

### Image parallax controls (0.9.1)

Impreza fixed-aspect Image elements retain their existing link/image frame rather than inserting an auto-height clipping wrapper. Single-image **Moonstudio → Parallax travel** overrides the global image travel (0–150px); leave blank to inherit. Horizontal motion follows vertical page scrolling, so its visible range depends on viewport travel.

All slider layouts now have **Playback → Image parallax → Off / Horizontal / Vertical**, plus **Image parallax amount** (0–60px maximum offset, default 16px). This is driven by each slide’s position in the slider and works independently of the global Parallax switch. The image pixels and atmospheric loading overlay share the transform; the frame, corners, captions and links remain fixed. Amount is hidden when Off. Old `drift="1"` settings retain horizontal motion at their prior 6px amplitude.

### Filmstrip wall height (0.9.2)

In **Layout → Filmstrip sizing**, choose **Wall height** to set the image area's height with normal Cover/Contain fit, or **Fit images to wall height — no crop** to give all images the same height and natural, variable widths. **Wall height** uses 30–100vh; captions sit below the images. The no-crop mode hides ratio/column/parallax controls and skips image parallax zoom so the complete photograph remains visible. Settings are preserved when changing modes. Existing filmstrips keep **By columns** sizing until changed.

## Hero resolution and sequence (0.10.0)

Permanent backgrounds render at up to 2× device density, capped at 3840px wide and six million pixels. Fine grain uses a native-resolution tile instead of upscaling the loading placeholder's coarse texture. **Moonstudio → Background grain** is independent of loading grain, default 12%.

Choose **Background sequence → Slow crossfade between image atmospheres** to cycle the separate fields of the selected images. The default **Hold per atmosphere** is 8 seconds, followed by a **Crossfade duration** of 6 seconds. Combined palette mode remains available. At least two usable source palettes are required to cycle. Fields are cached/prepared between fades; the fade only blends two canvases. Offscreen/hidden/reduced-motion states pause the sequence. The heading is unchanged and stays above both fields and the contrast tint.
