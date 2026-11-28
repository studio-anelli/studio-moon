<?php
namespace StudioMoon;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Settings {
    const OPTION = 'sm_atmosphere_settings';
    const META = '_sm_atmosphere_mode';
    public static function defaults() {
        return array( 'font_emoji_glyphs' => 0, 'enabled' => 0, 'images' => 1, 'backgrounds' => 1, 'reveal' => 'fade', 'trigger' => 'viewport', 'grain' => 35, 'softness' => 65, 'separation' => 70, 'seed' => 3, 'duration' => 0.2, 'hold' => 1, 'scope' => 'all', 'post_types' => array(), 'archives' => array(), 'include_ids' => array(), 'exclude_ids' => array(), 'targeting_version' => 3, 'scroll_enabled' => 0, 'scroll_smoothing' => 10, 'scroll_wheel' => 85, 'parallax_enabled' => 0, 'image_parallax' => 35, 'background_parallax' => 45, 'section_parallax' => 20, 'background_overscan' => 8, 'parallax_easing' => 'soft' );
    }
    public static function get() { return wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() ); }
    public static function boot() {
        add_action( 'init', array( __CLASS__, 'configure_emoji' ) );
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'register' ) );
        add_action( 'init', array( __CLASS__, 'migrate' ), 30 );
        add_action( 'admin_init', array( __CLASS__, 'legacy_redirect' ) );
        add_action( 'wp_ajax_sm_search_content', array( __CLASS__, 'search_content' ) );
        add_filter( 'attachment_fields_to_edit', array( __CLASS__, 'attachment_field' ), 10, 2 );
        add_filter( 'attachment_fields_to_save', array( __CLASS__, 'attachment_save' ), 10, 2 );
        add_action( 'vc_after_init', array( __CLASS__, 'builder_fields' ) );
        add_filter( 'do_shortcode_tag', array( __CLASS__, 'builder_exclusion' ), 10, 3 );
        add_filter( 'plugin_action_links_' . plugin_basename( dirname( __DIR__ ) . '/studio-moon.php' ), array( __CLASS__, 'plugin_link' ) );
    }
    public static function configure_emoji() {
        if ( empty( self::get()['font_emoji_glyphs'] ) ) {
            return;
        }

        remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
        remove_action( 'embed_head', 'print_emoji_detection_script' );
        remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
        remove_action( 'wp_print_styles', 'print_emoji_styles' );
        remove_action( 'admin_print_styles', 'print_emoji_styles' );
        remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
        remove_action( 'admin_enqueue_scripts', 'wp_enqueue_emoji_styles' );
        remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
        remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
        remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
        add_filter( 'tiny_mce_plugins', array( __CLASS__, 'remove_tinymce_emoji' ) );
    }

    public static function remove_tinymce_emoji( $plugins ) {
        return array_values( array_diff( (array) $plugins, array( 'wpemoji' ) ) );
    }

    public static function sanitize( $value ) {
        $value = is_array( $value ) ? $value : array(); $out = self::defaults();
        foreach ( array( 'enabled', 'images', 'backgrounds', 'scroll_enabled', 'parallax_enabled', 'font_emoji_glyphs' ) as $key ) { $out[$key] = empty( $value[$key] ) ? 0 : 1; }
        foreach ( array( 'scroll_smoothing' => array( 4, 22 ), 'scroll_wheel' => array( 50, 140 ), 'image_parallax' => array( 0, 150 ), 'background_parallax' => array( 0, 150 ), 'section_parallax' => array( 0, 80 ), 'background_overscan' => array( 0, 30 ) ) as $key => $range ) { $out[$key] = max( $range[0], min( $range[1], isset( $value[$key] ) && is_numeric( $value[$key] ) ? (int) $value[$key] : $out[$key] ) ); }
        $out['parallax_easing'] = isset( $value['parallax_easing'] ) && in_array( $value['parallax_easing'], array( 'direct', 'soft', 'cinematic' ), true ) ? $value['parallax_easing'] : 'soft';
        $out['trigger'] = 'viewport';
        $out['hold'] = isset( $value['hold'] ) && in_array( (string) $value['hold'], array( '1', '2', '3' ), true ) ? (int) $value['hold'] : 1;
        $out['reveal'] = isset( $value['reveal'] ) && 'snap' === $value['reveal'] ? 'snap' : 'fade';
        foreach ( array( 'grain', 'softness', 'separation' ) as $key ) { $out[$key] = max( 0, min( 100, isset( $value[$key] ) ? (int) $value[$key] : $out[$key] ) ); }
        $out['duration'] = max( 0, min( 3, isset( $value['duration'] ) && is_numeric( $value['duration'] ) ? (float) $value['duration'] : 0.2 ) );
        $out['scope'] = isset( $value['scope'] ) && 'selected' === $value['scope'] ? 'selected' : 'all';
        $allowed = array_keys( self::post_types() );
        foreach ( array( 'post_types', 'archives' ) as $key ) { $out[$key] = array_values( array_intersect( $allowed, array_map( 'sanitize_key', (array) ( $value[$key] ?? array() ) ) ) ); }
        foreach ( array( 'include_ids', 'exclude_ids' ) as $key ) { $out[$key] = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $value[$key] ?? array() ) ) ) ) ); }
        $out['seed'] = max( 1, min( 99999, isset( $value['seed'] ) ? (int) $value['seed'] : 3 ) );
        return $out;
    }
    public static function menu() {
        add_menu_page( 'Studio Moon', 'Studio Moon', 'manage_options', 'studio-moon', array( __CLASS__, 'page' ), 'dashicons-format-image', 59 );
        // CPT submenus can be registered before the parent menu; do not rely on WP's implicit parent link.
        add_submenu_page( 'studio-moon', 'Studio Moon settings', 'Settings', 'manage_options', 'studio-moon', array( __CLASS__, 'page' ), 0 );
    }
    public static function legacy_redirect() {
        global $pagenow;
        if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && 'studio-moon' === $_GET['page'] && current_user_can( 'manage_options' ) ) { wp_safe_redirect( admin_url( 'admin.php?page=studio-moon' ) ); exit; }
    }
    public static function post_types() { $types = get_post_types( array( 'public' => true ), 'objects' ); unset( $types['attachment'] ); return $types; }
    public static function migrate() {
        $raw = (array) get_option( self::OPTION, array() );
        if ( isset( $raw['targeting_version'] ) && 3 <= (int) $raw['targeting_version'] ) { return; }
        if ( isset( $raw['targeting_version'] ) && 2 <= (int) $raw['targeting_version'] ) {
            $raw['trigger'] = 'viewport'; $raw['hold'] = isset( $raw['hold'] ) && in_array( (int) $raw['hold'], array( 1, 2, 3 ), true ) ? (int) $raw['hold'] : 1; $raw['targeting_version'] = 3;
            update_option( self::OPTION, $raw ); return;
        }
        $query = array( 'post_type' => array_keys( self::post_types() ), 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true, 'suppress_filters' => true, 'meta_key' => self::META );
        $query['meta_value'] = 'enabled'; $included = get_posts( $query );
        $query['meta_value'] = 'disabled'; $excluded = get_posts( $query );
        $settings = wp_parse_args( $raw, self::defaults() );
        $settings['include_ids'] = array_map( 'intval', $included ); $settings['exclude_ids'] = array_map( 'intval', $excluded );
        if ( empty( $raw['enabled'] ) && $included ) { $settings['enabled'] = 1; $settings['scope'] = 'selected'; }
        $settings['trigger'] = 'viewport'; $settings['targeting_version'] = 3;
        update_option( self::OPTION, $settings );
    }
    public static function register() {
        register_setting( 'sm_atmosphere', self::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ), 'default' => self::defaults() ) );
        $groups = array(
            'sm_scope' => array( 'scope' => 'Apply to' ),
            'sm_pages' => array( 'include_ids' => 'Individual pages or items' ),
            'sm_types' => array( 'post_types' => 'All items by post type' ),
            'sm_archives' => array( 'archives' => 'Archives by post type' ),
            'sm_exclusions' => array( 'exclude_ids' => 'Individual exclusions' ),
            'sm_reveal' => array( 'enabled' => 'Enable atmosphere', 'images' => 'Content images', 'backgrounds' => 'Background images', 'hold' => 'Hold before reveal', 'reveal' => 'Reveal', 'duration' => 'Fade duration' ),
            'sm_scroll' => array( 'scroll_enabled' => 'Enable Lenis', 'scroll_smoothing' => 'Smoothing', 'scroll_wheel' => 'Wheel response' ),
            'sm_parallax' => array( 'parallax_enabled' => 'Enable parallax', 'image_parallax' => 'Image travel', 'background_parallax' => 'Background travel', 'section_parallax' => 'Section content travel', 'background_overscan' => 'Background overscan', 'parallax_easing' => 'Easing' ),
            'sm_appearance' => array( 'grain' => 'Grain', 'softness' => 'Field softness', 'separation' => 'Colour separation', 'seed' => 'Composition seed', 'font_emoji_glyphs' => 'Emoji' ),
        );
        foreach ( $groups as $section => $fields ) {
            add_settings_section( $section, '', '__return_false', 'studio-moon' );
            foreach ( $fields as $key => $label ) { add_settings_field( 'sm_' . $key, esc_html( $label ), array( __CLASS__, 'field' ), 'studio-moon', $section, array( 'key' => $key, 'label_for' => 'sm_' . $key ) ); }
        }
    }
    public static function field( $args ) {
        $key = $args['key']; $settings = self::get(); $name = self::OPTION . '[' . $key . ']';
        if ( in_array( $key, array( 'enabled', 'images', 'backgrounds', 'scroll_enabled', 'parallax_enabled', 'font_emoji_glyphs' ), true ) ) {
            $labels = array( 'font_emoji_glyphs' => 'Use font glyphs for emoji by disabling WordPress emoji replacement', 'scroll_enabled' => 'Enable smooth wheel and trackpad scrolling across the site', 'parallax_enabled' => 'Enable parallax on marked images, backgrounds and sections', 'enabled' => 'Enable atmospheric images on the content selected below', 'images' => 'Apply to content images', 'backgrounds' => 'Apply to image backgrounds, including rows and columns' );
            echo '<label><input id="sm_' . esc_attr( $key ) . '" type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( $settings[$key], 1, false ) . '> ' . esc_html( $labels[$key] ) . '</label>';
        } elseif ( 'parallax_easing' === $key ) {
            echo '<select id="sm_parallax_easing" name="' . esc_attr( $name ) . '">';
            foreach ( array( 'direct' => 'Direct', 'soft' => 'Soft', 'cinematic' => 'Cinematic' ) as $value => $label ) { echo '<option value="' . esc_attr( $value ) . '" ' . selected( $settings[$key], $value, false ) . '>' . esc_html( $label ) . '</option>'; } echo '</select>';
        } elseif ( in_array( $key, array( 'scroll_smoothing', 'scroll_wheel', 'image_parallax', 'background_parallax', 'section_parallax', 'background_overscan' ), true ) ) {
            $ranges = array( 'scroll_smoothing' => array( 4, 22, '/ 100 (default 10 = 0.10)' ), 'scroll_wheel' => array( 50, 140, '%' ), 'image_parallax' => array( 0, 150, 'px' ), 'background_parallax' => array( 0, 150, 'px' ), 'section_parallax' => array( 0, 80, 'px' ), 'background_overscan' => array( 0, 30, '%' ) ); $range = $ranges[$key];
            echo '<input type="number" class="small-text" id="sm_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" min="' . (int) $range[0] . '" max="' . (int) $range[1] . '" step="1" value="' . esc_attr( $settings[$key] ) . '"> ' . esc_html( $range[2] );
        } elseif ( 'scope' === $key ) {
            echo '<select id="sm_scope" name="' . esc_attr( $name ) . '"><option value="all" ' . selected( $settings[$key], 'all', false ) . '>All public pages and archives</option><option value="selected" ' . selected( $settings[$key], 'selected', false ) . '>Selected pages, post types and archives</option></select><p class="description">In Selected mode, the checked post types, archives and individual items are combined. Individual exclusions always take priority.</p>';
        } elseif ( 'post_types' === $key || 'archives' === $key ) {
            echo '<fieldset id="sm_' . esc_attr( $key ) . '"><legend class="screen-reader-text">' . esc_html( $key ) . '</legend><input type="hidden" name="' . esc_attr( $name ) . '[]" value="">';
            foreach ( self::post_types() as $type => $object ) {
                if ( 'archives' === $key && 'post' !== $type && ! $object->has_archive && ! get_object_taxonomies( $type ) ) { continue; }
                echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $type ) . '" ' . checked( in_array( $type, (array) $settings[$key], true ), true, false ) . '> ' . esc_html( $object->labels->name ) . '</label><br>';
            }
            echo '</fieldset><p class="description">' . ( 'post_types' === $key ? 'Includes every current and future single item of each checked type. Archives are selected separately.' : 'Posts includes the blog index, categories, tags, author and date archives. Custom types include their archive and associated taxonomy archives.' ) . '</p>';
        } elseif ( 'include_ids' === $key || 'exclude_ids' === $key ) {
            self::content_picker( $key, (array) $settings[$key] );
        } elseif ( 'duration' === $key ) {
            echo '<input type="number" class="small-text" id="sm_duration" name="' . esc_attr( $name ) . '" min="0" max="3" step="0.05" value="' . esc_attr( $settings[$key] ) . '"> seconds<p class="description">Default: 0.2 seconds. Applies to content and background images. Snap is always immediate.</p>';
        } elseif ( 'hold' === $key ) {
            echo '<select id="sm_hold" name="' . esc_attr( $name ) . '">';
            foreach ( array( 1, 2, 3 ) as $seconds ) { echo '<option value="' . (int) $seconds . '" ' . selected( (int) $settings[$key], $seconds, false ) . '>' . (int) $seconds . ( 1 === $seconds ? ' second' : ' seconds' ) . '</option>'; }
            echo '</select><p class="description">Starts when the image enters the viewport. If you scroll past before it finishes, the hold restarts on re-entry. The reveal also waits for the photograph to be ready.</p>';
        } elseif ( 'reveal' === $key ) {
            echo '<select id="sm_reveal" name="' . esc_attr( $name ) . '"><option value="fade" ' . selected( $settings[$key], 'fade', false ) . '>Fade</option><option value="snap" ' . selected( $settings[$key], 'snap', false ) . '>Snap</option></select>';
        } else {
            $seed = 'seed' === $key;
            echo '<input class="small-text" type="number" id="sm_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" min="' . ( $seed ? '1' : '0' ) . '" max="' . ( $seed ? '99999' : '100' ) . '" step="1" value="' . esc_attr( $settings[$key] ) . '"> ' . ( $seed ? '' : '%' );
            if ( $seed ) { echo '<p class="description">A fixed number gives the same colour arrangement on every visit.</p>'; }
        }
    }
    private static function table( $section ) {
        echo '<table class="form-table" role="presentation"><tbody>'; do_settings_fields( 'studio-moon', $section ); echo '</tbody></table>';
    }
    public static function page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        echo '<div class="wrap"><h1>Studio Moon</h1>'; settings_errors();
        echo '<h2 class="nav-tab-wrapper" aria-label="Studio Moon modules"><a href="#atmosphere/content" class="nav-tab nav-tab-active" data-sm-main="atmosphere">Atmosphere</a><a href="#parallax/settings" class="nav-tab" data-sm-main="parallax">Parallax</a><a href="#scroll/settings" class="nav-tab" data-sm-main="scroll">Scroll</a><a href="#sliders/manage" class="nav-tab" data-sm-main="sliders">Sliders</a></h2>';
        $navigation = array( 'atmosphere' => array( 'content' => 'Content', 'settings' => 'Settings' ), 'parallax' => array( 'settings' => 'Settings' ), 'scroll' => array( 'settings' => 'Settings' ), 'sliders' => array( 'manage' => 'Manage sliders' ) );
        foreach ( $navigation as $group => $tabs ) {
            echo '<ul class="subsubsub" data-sm-subnav="' . esc_attr( $group ) . '"' . ( 'atmosphere' === $group ? '' : ' hidden' ) . '>';
            $index = 0; foreach ( $tabs as $tab => $label ) { echo '<li>' . ( $index++ ? ' | ' : '' ) . '<a href="#' . esc_attr( $group . '/' . $tab ) . '" data-sm-route="' . esc_attr( $group . '/' . $tab ) . '"' . ( 'atmosphere/content' === $group . '/' . $tab ? ' class="current" aria-current="page"' : '' ) . '>' . esc_html( $label ) . '</a></li>'; }
            echo '</ul>';
        }
        echo '<div class="clear"></div><form action="options.php" method="post" id="sm-settings-form">'; settings_fields( 'sm_atmosphere' );
        echo '<div data-sm-panel="atmosphere/content"><h2>Content</h2><p>Choose where atmospheric images apply. These selections and exclusions affect Atmosphere only. Individual exclusions take priority.</p>'; self::table( 'sm_scope' );
        foreach ( array( 'sm_pages' => 'Individual pages and items', 'sm_types' => 'Post types', 'sm_archives' => 'Archives', 'sm_exclusions' => 'Exclusions' ) as $section => $title ) {
            echo '<h3>' . esc_html( $title ) . '</h3>'; self::table( $section );
        }
        echo '</div><div data-sm-panel="atmosphere/settings" hidden><h2>Atmosphere settings</h2><h3>Images and reveal</h3><p>Images reveal once after entering the viewport. Hold time and fade duration are separate. Reduced motion uses an immediate reveal.</p>'; self::table( 'sm_reveal' );
        echo '<h3>Appearance</h3><p>Adjust the image-derived colour field, static grain, and emoji rendering.</p>'; self::table( 'sm_appearance' );
        echo '<h3>Media Library</h3><p>Prepare colour palettes once for existing images. New uploads are prepared automatically. Original image files are not modified.</p><button type="button" class="button" id="sm-prepare">Prepare existing images</button><p id="sm-prepare-status" role="status" aria-live="polite"></p><p>Use the Media Library checkbox to exclude an image everywhere. The CSS class <code>sm-no-atmosphere</code> excludes an element and its children.</p></div>';
        echo '<div data-sm-panel="parallax/settings" hidden><h2>Parallax settings</h2><p>Applies to marked elements across the site, independently of Atmosphere selections and exclusions.</p><p>Enable the module, then choose a mode in the WPBakery element’s Moonstudio tab. Rows stay in place; section mode moves their inner content. Disable native theme parallax on the same element.</p>'; self::table( 'sm_parallax' ); echo '</div>';
        echo '<div data-sm-panel="scroll/settings" hidden><h2>Scroll settings</h2><p>When enabled, Lenis applies across the site. Atmosphere selections and exclusions do not affect scrolling.</p><p>Lenis smooths wheel scrolling. Touch, reduced motion and nested scroll areas keep native scrolling. Lower smoothing values feel heavier.</p>'; self::table( 'sm_scroll' ); echo '</div>';
        echo '<div data-sm-panel="sliders/manage" hidden><h2>Sliders</h2><p>In WPBakery, add a <strong>Studio Moon Slider</strong> element. Select and reorder its images in Content, then use Layout and Playback to adjust it directly on the page. No separate slider or ID is required.</p><h3>Saved sliders (optional)</h3><p>Create reusable galleries with Media Library images or published portfolio projects. Each slider has its own Content, Layout and Playback controls in a native WordPress editor.</p><p><a class="button button-primary" href="' . esc_url( admin_url( 'post-new.php?post_type=sm_slider' ) ) . '">Add new slider</a> <a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=sm_slider' ) ) . '">Manage sliders</a></p><h3>Layouts</h3><ul><li><strong>Filmstrip:</strong> multiple images across with drag, swipe and seamless looping.</li><li><strong>Cards:</strong> a large central card, visible neighbours and subtle depth.</li><li><strong>Columns:</strong> several vertical image streams moving in alternating directions.</li></ul><p>Choose column counts, proportions, gaps, corner radius, autoplay, scroll response and image drift per slider. Hover pause is optional; playback also pauses offscreen and on keyboard focus. Reduced motion keeps manual browsing.</p><h3>Embed</h3><p>The WPBakery element can optionally reference a saved slider ID. Or paste the slider’s <code>[studio_moon_slider id="123"]</code> shortcode into a Shortcode block or WPBakery Text Block. Sliders are placed explicitly and work independently of the Atmosphere content selection.</p></div>';
        submit_button(); echo '</form></div>';
        wp_enqueue_script( 'sm-atmosphere-admin', plugins_url( '../assets/admin.js', __FILE__ ), array(), SM_ATMOSPHERE_VERSION, true );
        wp_localize_script( 'sm-atmosphere-admin', 'SMAtmosphereAdmin', array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'sm_prepare_palettes' ), 'searchNonce' => wp_create_nonce( 'sm_search_content' ) ) );
    }
    public static function content_picker( $key, $ids ) {
        $name = self::OPTION . '[' . $key . '][]';
        echo '<div data-sm-picker="' . esc_attr( $key ) . '"><input type="hidden" name="' . esc_attr( $name ) . '" value=""><fieldset data-sm-selected><legend class="screen-reader-text">Selected items</legend>';
        foreach ( $ids as $id ) { $post = get_post( $id ); if ( ! $post ) { continue; } echo '<label data-sm-selected-id="' . (int) $id . '"><input type="checkbox" name="' . esc_attr( $name ) . '" value="' . (int) $id . '" checked> ' . esc_html( ( get_the_title( $post ) ?: '(No title)' ) . ' — ' . $post->post_type . ' #' . $id ) . '</label><br>'; }
        echo '</fieldset><p><label><span class="screen-reader-text">Content type</span><select data-sm-search-type>';
        foreach ( self::post_types() as $type => $object ) { echo '<option value="' . esc_attr( $type ) . '" ' . selected( $type, 'page', false ) . '>' . esc_html( $object->labels->name ) . '</option>'; }
        echo '</select></label> <label><span class="screen-reader-text">Search by title</span><input type="search" class="regular-text" data-sm-search placeholder="Search by title"></label> <button type="button" class="button" data-sm-search-button>Search</button></p><fieldset data-sm-results><legend class="screen-reader-text">Search results</legend></fieldset><p class="description" data-sm-search-status aria-live="polite">Choose a content type and search to add individual items.</p></div>';
    }
    public static function search_content() {
        check_ajax_referer( 'sm_search_content', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Not allowed.' ), 403 ); }
        $type = isset( $_POST['post_type'] ) ? sanitize_key( wp_unslash( $_POST['post_type'] ) ) : 'page';
        if ( ! isset( self::post_types()[$type] ) ) { wp_send_json_error( array( 'message' => 'Unknown content type.' ), 400 ); }
        $query = new \WP_Query( array( 'post_type' => $type, 'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future' ), 's' => isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '', 'posts_per_page' => 30, 'search_columns' => array( 'post_title' ), 'orderby' => 'title', 'order' => 'ASC', 'update_post_meta_cache' => false, 'update_post_term_cache' => false ) );
        $items = array(); foreach ( $query->posts as $post ) { $items[] = array( 'id' => $post->ID, 'label' => ( get_the_title( $post ) ?: '(No title)' ) . ' — ' . $post->post_type . ' #' . $post->ID ); }
        wp_send_json_success( array( 'items' => $items, 'total' => (int) $query->found_posts ) );
    }
    public static function attachment_field( $fields, $post ) {
        if ( ! wp_attachment_is_image( $post->ID ) ) { return $fields; }
        $fields['sm_exclude'] = array( 'label' => 'Atmospheric loading', 'input' => 'html', 'html' => '<label><input type="hidden" name="attachments[' . (int) $post->ID . '][sm_exclude]" value="0"><input type="checkbox" name="attachments[' . (int) $post->ID . '][sm_exclude]" value="1" ' . checked( get_post_meta( $post->ID, '_sm_atmosphere_exclude', true ), '1', false ) . '> Exclude this image</label>' );
        return $fields;
    }
    public static function attachment_save( $post, $attachment ) {
        if ( isset( $attachment['sm_exclude'] ) && current_user_can( 'edit_post', $post['ID'] ) ) { update_post_meta( $post['ID'], '_sm_atmosphere_exclude', empty( $attachment['sm_exclude'] ) ? '0' : '1' ); }
        return $post;
    }
    public static function builder_fields() {
        if ( ! function_exists( 'vc_add_param' ) ) { return; }
        foreach ( array( 'vc_row', 'vc_row_inner', 'vc_column', 'vc_column_inner', 'vc_single_image', 'us_image', 'studio_moon_slider' ) as $tag ) {
            vc_add_param( $tag, array( 'type' => 'dropdown', 'heading' => 'Atmospheric loading', 'param_name' => 'sm_atmosphere', 'value' => array( 'Default — use Atmosphere page settings' => '', 'Enable atmospheric loading' => 'on', 'Disable atmospheric loading' => 'off' ), 'group' => 'Moonstudio', 'description' => 'Enable applies to this element and its images, even outside the Atmosphere page selection. Explicit exclusions still take priority.' ) );
            if ( 'studio_moon_slider' === $tag ) { continue; }
            $image = in_array( $tag, array( 'vc_single_image', 'us_image' ), true );
            $modes = $image ? array( 'None' => '', 'Image in clipped frame' => 'image' ) : array( 'None' => '', 'Section content' => 'section', 'Background image' => 'bg' );
            vc_add_param( $tag, array( 'type' => 'dropdown', 'heading' => 'Parallax', 'param_name' => 'sm_parallax', 'value' => $modes, 'group' => 'Moonstudio', 'description' => 'Enable Parallax in Studio Moon settings. Independent of Atmosphere selection.' ) );
            if ( $image ) { vc_add_param( $tag, array( 'type' => 'dropdown', 'heading' => 'Parallax direction', 'param_name' => 'sm_parallax_axis', 'value' => array( 'Vertical' => 'vertical', 'Horizontal' => 'horizontal' ), 'group' => 'Moonstudio', 'dependency' => array( 'element' => 'sm_parallax', 'value' => 'image' ), 'description' => 'Image motion follows page scrolling inside a fixed clipping frame.' ) ); }
            vc_add_param( $tag, array( 'type' => 'checkbox', 'heading' => 'Invert parallax direction', 'param_name' => 'sm_parallax_invert', 'value' => array( 'Invert direction' => 'yes' ), 'group' => 'Moonstudio', 'dependency' => array( 'element' => 'sm_parallax', 'value' => array( 'image', 'bg', 'section' ) ) ) );
            if ( $image ) { vc_add_param( $tag, array( 'type' => 'textfield', 'heading' => 'Parallax travel', 'param_name' => 'sm_parallax_travel', 'group' => 'Moonstudio', 'dependency' => array( 'element' => 'sm_parallax', 'value' => 'image' ), 'description' => '0–150 px of total travel. Leave blank to use the global Image travel setting. Try 80 px for a clearer effect.' ) ); }
        }
    }
    public static function builder_exclusion( $html, $tag, $attr ) {
        if ( ! is_string( $html ) ) { return $html; }
        $atmosphere = isset( $attr['sm_atmosphere'] ) && in_array( $attr['sm_atmosphere'], array( 'on', 'off' ), true ) ? $attr['sm_atmosphere'] : '';
        // Keep exclusions stored by older versions without retaining the old duplicate checkbox.
        $exclude = 'off' === $atmosphere || ( ! $atmosphere && isset( $attr['sm_atmosphere_exclude'] ) && 'yes' === $attr['sm_atmosphere_exclude'] );
        $mode = isset( $attr['sm_parallax'] ) && in_array( $attr['sm_parallax'], array( 'image', 'bg', 'section' ), true ) ? $attr['sm_parallax'] : '';
        if ( ! $exclude && ! $mode && ! $atmosphere ) { return $html; }
        $processor = new \WP_HTML_Tag_Processor( $html );
        while ( $processor->next_tag() ) {
            if ( in_array( $processor->get_tag(), array( 'STYLE', 'SCRIPT', 'LINK', 'META' ), true ) ) { continue; }
            if ( $exclude ) { $processor->add_class( 'sm-no-atmosphere' ); $processor->set_attribute( 'data-sm-atmosphere', 'off' ); }
            elseif ( $atmosphere ) { $processor->set_attribute( 'data-sm-atmosphere', $atmosphere ); }
            if ( $mode ) {
                $processor->add_class( 'sm-' . $mode . '-parallax' );
                $processor->set_attribute( 'data-sm-parallax-invert', isset( $attr['sm_parallax_invert'] ) && 'yes' === $attr['sm_parallax_invert'] ? '1' : '0' );
                if ( 'image' === $mode && isset( $attr['sm_parallax_travel'] ) && '' !== $attr['sm_parallax_travel'] && is_numeric( $attr['sm_parallax_travel'] ) ) { $processor->set_attribute( 'data-sm-parallax', (string) max( 0, min( 150, (int) $attr['sm_parallax_travel'] ) ) ); }
                if ( 'image' === $mode ) { $processor->set_attribute( 'data-sm-parallax-axis', isset( $attr['sm_parallax_axis'] ) && 'horizontal' === $attr['sm_parallax_axis'] ? 'horizontal' : 'vertical' ); }
            } break;
        }
        return $processor->get_updated_html();
    }
    public static function plugin_link( $links ) { array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=studio-moon' ) ) . '">Settings</a>' ); return $links; }
}
