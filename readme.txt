=== Studio Moon ===
Contributors: anelli-studio
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.10.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Image-derived, grained colour atmospheres while content and background images load.

== Description ==
Uses existing images and backgrounds. Native WordPress central page, post-type and archive selection, with media exclusions. No new WPBakery element or custom administration styling. Viewport-triggered reveal with a 1–3 second hold, followed by Snap or an adjustable fade.

See README.md for installation, scope, exclusions and validation details.

== Installation ==
Upload and activate the ZIP. Open Studio Moon in the WordPress sidebar, prepare existing images, and choose individual pages, post types or archives.

== Changelog ==

= 0.10.6 =
* Restore explicit Lenis frame scheduling and transform-based slider image motion.
* Use the actual rendered scroll position for image motion and avoid elapsed-time jumps on resume.
* Reduce loop copies to one set per side when sufficient to fill the viewport.
* Preserve page-scroll routing, image direction controls and existing motion strengths.

= 0.10.5 =
* Add optional invert parallax direction to slider images, single images, row/column backgrounds and section content.
* Keep normal direction by default and hide inversion controls when parallax is off.

= 0.10.4 =
* Keep contain-fit slider frames fixed and parallax their image content with edge-filling overscan.
* Clarify that enabling image parallax adds slight zoom.

= 0.10.3 =
* Drive slider image parallax from vertical page scrolling, independently of autoplay, hover and gallery scroll response.
* Ease page-driven image motion while keeping slider frames and navigation independent.

= 0.10.2 =
* Remove the white inset from contain-fit parallax: move the complete image frame at full size.

= 0.10.1 =
* Show image parallax controls in every slider sizing mode; preserve all image edges for contain fit.
* Prevent horizontal galleries from trapping vertical page scrolling.

= 0.10.0 =
* Render permanent hero fields at display density with finer tiled grain and a dedicated grain control.
* Add optional slow crossfade between selected images’ atmospheres, with hold and fade duration.
* Pause sequences offscreen, in hidden tabs and for reduced motion; pre-render rather than recompute fields during fades.

= 0.9.2 =
* Add Filmstrip wall-height sizing and Fit images to wall height — no crop.
* Preserve original image proportions with variable slide widths in no-crop mode.
* Hide unused ratio/column/parallax controls and disable image zoom in no-crop mode.

= 0.9.1 =
* Preserve Impreza fixed-ratio image frames for single-image parallax and add per-image travel.
* Add Off / Horizontal / Vertical image parallax with amount control inside all slider layouts.
* Keep slider frames and corners stationary, moving image pixels and loading overlays together.

= 0.9.0 =
* Permanent atmospheric row background for homepage heroes, separate from loading effects.
* Combine colours from up to four selected project images with stable seed, optional slow drift and text-contrast tint.
* Native Moonstudio row controls; existing typography and row layout remain theme-controlled.

= 0.8.0 =
* Add a Moonstudio tab to WPBakery rows, columns and single-image elements, including Impreza images.
* Add per-element atmosphere Default / Enable / Disable controls, including opt-in outside selected pages.
* Add horizontal or vertical parallax for single images, with axis-aware clipping overscan.

= 0.7.5 =
* Limit Atmosphere content selections and exclusions to Atmosphere only.
* Enabled Lenis applies site-wide; enabled parallax applies to marked elements independently.
* Clarify module descriptions without changing saved atmosphere selections.

= 0.7.4 =
* Keep Lenis active for vertical trackpad gestures over horizontal galleries; only horizontal gestures stay native.
* Smooth wheel/trackpad input on hybrid devices while keeping touch gestures native.

= 0.7.3 =
* Cache slider geometry instead of interleaving card measurements and style writes every frame.
* Ignore motion-only atmosphere mutations, reuse bounded cached colour-field renders and release overlays for removed loop copies.
* Preserve transitions across unchanged image loads and legitimate layout updates.
* Let native touch momentum settle before autoplay resumes.
* Avoid per-image parallax competing with slider-owned image motion.


= 0.7.2 =
* Refine card handover: pull back, travel as a rounded card, then expand at arrival.
* Add a separate Canvas border radius control for the complete image area in all layouts.

= 0.7.1 =
* Add Column wall width (10–100%, centred) to the Columns layout in WPBakery and saved slider editors.

= 0.7.0 =
* Give vertical columns distinct playback and scroll-response speeds.
* Expand cover-fit centre cards to the gallery edges at their zenith, then recede.
* Hide unrelated layout/source/playback controls in WPBakery and saved slider editors while preserving their values.

= 0.6.2 =
* Remove the visible Pause motion button; retain optional hover pause, offscreen/focus pauses and reduced-motion support.

= 0.6.1 =
* Stop cached loop-copy loads from repeatedly rebuilding the gallery and cancelling movement.
* Separate manual slide navigation from continuous inertia; target measured slide positions.
* Add Soft, Editorial and Cinematic navigation easing, duration and card depth controls.
* Prevent theme smooth-scroll and scroll-anchor interference; recover from interrupted drags.

= 0.6.0 =
* Self-contained WPBakery slider element with native image picker, ordering, Content / Layout / Playback tabs and portfolio sources.
* Saved slider IDs remain supported as an optional reusable source.

= 0.5.2 =
* Use additive Media Library selection so clicking another image keeps previous selections without modifier keys.

= 0.5.1 =
* Restore an explicit Settings submenu alongside Sliders in the WordPress sidebar.

= 0.5.0 =
* Native reusable slider editor and Sliders main tab.
* Filmstrip, centre-card gallery and alternating vertical column layouts.
* Media Library or published portfolio/post sources, responsive column counts and image proportions.
* Seamless looping, inertial drag, swipe, scroll acceleration, optional image drift and lightbox.
* Pause controls, offscreen suspension, reduced-motion manual browsing and WPBakery embedding.


= 0.4.2 =
* Replace radial atmosphere blobs with broad, softly blended colour meshes.
* Keep seeded image-derived compositions and fine grain, without central star shapes.

= 0.4.1 =
* Organize native admin by module: Atmosphere (Content / Settings), Parallax (Settings), Scroll (Settings).
* Preserve existing settings, content selections and old settings links.

= 0.4.0 =
* Optional locally bundled Lenis smooth scrolling with smoothing and wheel controls.
* Optional image, background and inner-section parallax with travel, overscan and easing controls.
* Native settings subtabs and WPBakery Extra controls; shared content targeting.
* Reduced-motion/native touch fallbacks and atmosphere/parallax coordination.

= 0.3.0 =
Native Content/Settings tabs and sub-tabs. Viewport-only reveals with a 1, 2 or 3-second visible hold, restarting on re-entry. Existing selections preserved.

= 0.2.0 =
Own WordPress menu, central content selection, post-type/archive bulk targeting, migrated legacy page choices and adjustable fade duration.

= 0.1.1 =
Start lazy-image observation before the browser preload boundary. Add an optional viewport trigger for images and backgrounds, including cached images.

= 0.1.0 =
First test release of atmospheric content/background image loading.
