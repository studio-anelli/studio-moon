<?php
namespace StudioMoon;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Sliders {
    const TYPE = 'sm_slider';
    const META = '_sm_slider';
    public static function boot() {
        add_action( 'init', array( __CLASS__, 'register_type' ) );
        add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
        add_action( 'save_post_' . self::TYPE, array( __CLASS__, 'save' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_action( 'vc_before_init', array( __CLASS__, 'builder' ) );
        add_shortcode( 'studio_moon_slider', array( __CLASS__, 'shortcode' ) );
        add_filter( 'manage_' . self::TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
        add_action( 'manage_' . self::TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
    }
    public static function register_type() {
        register_post_type( self::TYPE, array( 'labels' => array( 'name' => 'Sliders', 'singular_name' => 'Slider', 'add_new_item' => 'Add new slider', 'edit_item' => 'Edit slider' ), 'public' => false, 'show_ui' => true, 'show_in_menu' => 'studio-moon', 'supports' => array( 'title' ), 'capability_type' => 'post', 'map_meta_cap' => true, 'show_in_rest' => false, 'exclude_from_search' => true ) );
    }
    public static function defaults() {
        return array( 'ids' => array(), 'source' => 'images', 'post_type' => 'us_portfolio', 'limit' => 12, 'layout' => 'filmstrip', 'filmstrip_sizing' => 'columns', 'columns' => 3, 'mobile_columns' => 1, 'ratio' => '4/3', 'fit' => 'cover', 'gap' => 20, 'radius' => 0, 'canvas_radius' => 0, 'height' => 75, 'wall_width' => 100, 'autoplay' => 0, 'speed' => 25, 'loop' => 1, 'pause_hover' => 1, 'drag' => 1, 'captions' => 0, 'navigation' => 1, 'drift' => 0, 'image_parallax' => 'off', 'image_parallax_amount' => 16, 'image_parallax_invert' => 0, 'scroll_response' => 'off', 'scroll_strength' => 40, 'smoothness' => 72, 'easing' => 'editorial', 'transition_duration' => 900, 'depth' => 45, 'click' => 'none' );
    }
    public static function settings( $id ) { $raw = (array) get_post_meta( $id, self::META, true ); $settings = wp_parse_args( $raw, self::defaults() ); if ( ! isset( $raw['image_parallax'] ) && ! empty( $raw['drift'] ) ) { $settings['image_parallax'] = 'horizontal'; if ( ! isset( $raw['image_parallax_amount'] ) ) { $settings['image_parallax_amount'] = 6; } } return $settings; }
    public static function sanitize( $input ) {
        $d = self::defaults(); $input = is_array( $input ) ? $input : array();
        $ids = is_array( $input['ids'] ?? null ) ? $input['ids'] : explode( ',', is_scalar( $input['ids'] ?? null ) ? (string) $input['ids'] : '' );
        $d['ids'] = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ), 'wp_attachment_is_image' ) ) ), 0, 80 );
        foreach ( array( 'source' => array( 'images', 'posts' ), 'layout' => array( 'filmstrip', 'cards', 'columns' ), 'filmstrip_sizing' => array( 'columns', 'wall', 'natural' ), 'ratio' => array( '16/9', '4/3', '3/2', '1/1', '3/4', 'auto' ), 'fit' => array( 'cover', 'contain' ), 'scroll_response' => array( 'off', 'gentle', 'dynamic' ), 'image_parallax' => array( 'off', 'horizontal', 'vertical' ), 'easing' => array( 'soft', 'editorial', 'cinematic' ), 'click' => array( 'none', 'lightbox', 'project' ) ) as $key => $allowed ) { if ( isset( $input[$key] ) && in_array( $input[$key], $allowed, true ) ) { $d[$key] = $input[$key]; } }
        $type = isset( $input['post_type'] ) && is_string( $input['post_type'] ) ? sanitize_key( $input['post_type'] ) : $d['post_type'];
        $types = Settings::post_types(); if ( isset( $types[$type] ) ) { $d['post_type'] = $type; }
        foreach ( array( 'limit' => array( 1, 80 ), 'columns' => array( 1, 6 ), 'mobile_columns' => array( 1, 3 ), 'gap' => array( 0, 80 ), 'radius' => array( 0, 100 ), 'canvas_radius' => array( 0, 200 ), 'height' => array( 30, 100 ), 'wall_width' => array( 10, 100 ), 'speed' => array( 3, 160 ), 'scroll_strength' => array( 0, 150 ), 'smoothness' => array( 0, 95 ), 'transition_duration' => array( 300, 1800 ), 'depth' => array( 0, 100 ), 'image_parallax_amount' => array( 0, 60 ) ) as $key => $range ) { if ( isset( $input[$key] ) && is_numeric( $input[$key] ) ) { $d[$key] = max( $range[0], min( $range[1], (int) $input[$key] ) ); } }
        foreach ( array( 'autoplay', 'loop', 'pause_hover', 'drag', 'captions', 'navigation', 'drift', 'image_parallax_invert' ) as $key ) { $d[$key] = empty( $input[$key] ) ? 0 : 1; }
        return $d;
    }
    public static function boxes() {
        add_meta_box( 'sm-slider-content', 'Content', array( __CLASS__, 'content_box' ), self::TYPE, 'normal', 'high' );
        add_meta_box( 'sm-slider-layout', 'Layout', array( __CLASS__, 'layout_box' ), self::TYPE, 'normal' );
        add_meta_box( 'sm-slider-playback', 'Playback and interaction', array( __CLASS__, 'playback_box' ), self::TYPE, 'normal' );
    }
    public static function admin_assets( $hook ) {
        $screen = get_current_screen();
        if ( function_exists( 'vc_map' ) && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) { wp_enqueue_script( 'sm-slider-builder-admin', plugins_url( '../assets/slider-builder-admin.js', __FILE__ ), array( 'jquery' ), SM_ATMOSPHERE_VERSION, true ); }
        if ( ! $screen || self::TYPE !== $screen->post_type || ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) { return; }
        wp_enqueue_media();
        wp_enqueue_script( 'sm-slider-admin', plugins_url( '../assets/slider-admin.js', __FILE__ ), array( 'jquery', 'jquery-ui-sortable' ), SM_ATMOSPHERE_VERSION, true );
    }
    private static function field( $key, $label, $s, $options = null, $range = null ) {
        $id = 'sm-slider-' . $key; $name = 'sm_slider[' . $key . ']';
        echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
        if ( $options ) {
            echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
            foreach ( $options as $value => $title ) { echo '<option value="' . esc_attr( $value ) . '" ' . selected( $s[$key], $value, false ) . '>' . esc_html( $title ) . '</option>'; } echo '</select>';
        } elseif ( $range ) { echo '<input type="number" class="small-text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" min="' . (int) $range[0] . '" max="' . (int) $range[1] . '" value="' . (int) $s[$key] . '"> ' . esc_html( $range[2] ); }
        else { echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( $s[$key], 1, false ) . '> Enable</label>'; }
        echo '</td></tr>';
    }
    public static function content_box( $post ) {
        $s = self::settings( $post->ID ); wp_nonce_field( 'sm_slider_save', 'sm_slider_nonce' );
        echo '<p>Embed with <code>[studio_moon_slider id="' . (int) $post->ID . '"]</code> or the Studio Moon Slider element in WPBakery.</p><table class="form-table"><tbody>';
        self::field( 'source', 'Source', $s, array( 'images' => 'Selected Media Library images', 'posts' => 'Portfolio / posts with featured images' ) );
        echo '</tbody></table><div data-sm-slider-source="images"><p><button type="button" class="button" id="sm-slider-choose">Choose images</button></p><p>Drag to reorder, or use Earlier / Later. Captions and alt text come from the Media Library.</p><input type="hidden" id="sm-slider-ids" name="sm_slider[ids]" value="' . esc_attr( implode( ',', $s['ids'] ) ) . '"><ul id="sm-slider-images">';
        foreach ( $s['ids'] as $id ) { echo '<li data-id="' . (int) $id . '">' . wp_get_attachment_image( $id, array( 80, 80 ) ) . ' <span>' . esc_html( get_the_title( $id ) ) . '</span> <button type="button" class="button" data-sm-earlier>Earlier</button> <button type="button" class="button" data-sm-later>Later</button> <button type="button" class="button-link-delete" data-sm-remove>Remove</button></li>'; }
        echo '</ul></div><div data-sm-slider-source="posts"><table class="form-table"><tbody>';
        $types = array(); foreach ( Settings::post_types() as $type => $object ) { $types[$type] = $object->labels->name; }
        self::field( 'post_type', 'Post type', $s, $types ); self::field( 'limit', 'Number of projects', $s, null, array( 1, 80, 'most recent published items with featured images' ) );
        echo '</tbody></table></div>';
    }
    public static function layout_box( $post ) {
        $s = self::settings( $post->ID ); echo '<table class="form-table"><tbody>';
        self::field( 'layout', 'Layout', $s, array( 'filmstrip' => 'Filmstrip — multiple images across', 'cards' => 'Cards — prominent centre, neighbours visible', 'columns' => 'Columns — alternating vertical flow' ) );
        self::field( 'filmstrip_sizing', 'Filmstrip sizing', $s, array( 'columns' => 'By columns', 'wall' => 'Wall height — use chosen image fit', 'natural' => 'Fit images to wall height — no crop' ) );
        self::field( 'columns', 'Desktop columns', $s, null, array( 1, 6, 'filmstrip / columns layout' ) );
        self::field( 'mobile_columns', 'Mobile columns', $s, null, array( 1, 3, 'below 768px' ) );
        self::field( 'ratio', 'Image ratio', $s, array( '4/3' => '4:3', '16/9' => '16:9', '3/2' => '3:2', '1/1' => 'Square', '3/4' => 'Portrait 3:4', 'auto' => 'Original proportions' ) );
        self::field( 'fit', 'Image fit', $s, array( 'cover' => 'Cover', 'contain' => 'Contain' ) );
        self::field( 'gap', 'Gap', $s, null, array( 0, 80, 'px' ) ); self::field( 'radius', 'Image corner radius', $s, null, array( 0, 100, 'px' ) );
        self::field( 'canvas_radius', 'Canvas border radius', $s, null, array( 0, 200, 'px; clips the whole image area, excluding controls' ) );
        self::field( 'wall_width', 'Column wall width', $s, null, array( 10, 100, '% of the containing column; centred. Columns layout only' ) );
        self::field( 'height', 'Wall height', $s, null, array( 30, 100, 'vh; image area. Columns or height-based Filmstrip; captions sit below.' ) );
        self::field( 'captions', 'Show captions / project titles', $s );
        echo '</tbody></table><p>Cards uses one large central image with the adjacent cards visible. Columns alternate direction and use the chosen image proportions. Nothing moves neighbouring page sections.</p>';
    }
    public static function playback_box( $post ) {
        $s = self::settings( $post->ID ); echo '<table class="form-table"><tbody>';
        self::field( 'autoplay', 'Continuous playback', $s ); self::field( 'speed', 'Playback speed', $s, null, array( 3, 160, 'px / second' ) );
        self::field( 'loop', 'Seamless looping', $s ); self::field( 'pause_hover', 'Pause on hover', $s ); self::field( 'drag', 'Mouse drag / touch swipe', $s );
        self::field( 'scroll_response', 'Page scroll response', $s, array( 'off' => 'Off', 'gentle' => 'Gentle', 'dynamic' => 'Dynamic acceleration' ) );
        self::field( 'scroll_strength', 'Scroll influence', $s, null, array( 0, 150, '%' ) ); self::field( 'smoothness', 'Inertia', $s, null, array( 0, 95, '/ 100' ) );
        self::field( 'easing', 'Navigation easing', $s, array( 'soft' => 'Soft — balanced arrival', 'editorial' => 'Editorial — responsive glide, long settle', 'cinematic' => 'Cinematic — slow pickup and arrival' ) );
        self::field( 'transition_duration', 'Navigation duration', $s, null, array( 300, 1800, 'ms; arrows and release settling' ) );
        self::field( 'depth', 'Card depth', $s, null, array( 0, 100, '%; Cards layout only' ) );
        self::field( 'image_parallax', 'Image parallax', $s, array( 'off' => 'Off', 'horizontal' => 'Horizontal', 'vertical' => 'Vertical' ) );
        self::field( 'image_parallax_invert', 'Invert parallax direction', $s );
        self::field( 'image_parallax_amount', 'Image parallax amount', $s, null, array( 0, 60, 'px; maximum offset inside each image frame. Parallax adds slight zoom to keep moving edges filled' ) ); self::field( 'navigation', 'Previous / next buttons', $s );
        self::field( 'click', 'Image click', $s, array( 'none' => 'No action', 'lightbox' => 'Open full image', 'project' => 'Open project (portfolio source)' ) );
        echo '</tbody></table><p>Playback pauses offscreen, while the tab is hidden and when keyboard focus enters the gallery. Hover pause is optional. Reduced motion uses a manually navigable gallery. Vertical column touch gestures keep normal page scrolling; use navigation buttons to browse the wall.</p>';
    }
    public static function save( $id ) {
        if ( ! isset( $_POST['sm_slider_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sm_slider_nonce'] ) ), 'sm_slider_save' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) { return; }
        update_post_meta( $id, self::META, self::sanitize( isset( $_POST['sm_slider'] ) ? wp_unslash( $_POST['sm_slider'] ) : array() ) );
    }
    public static function columns( $columns ) { $columns['sm_shortcode'] = 'Shortcode'; return $columns; }
    public static function column( $column, $id ) { if ( 'sm_shortcode' === $column ) { echo '<code>[studio_moon_slider id="' . (int) $id . '"]</code>'; } }
    public static function assets() {
        // Styles are small and loaded in the head, including sliders rendered by templates.
        wp_enqueue_style( 'sm-slider', plugins_url( '../assets/slider.css', __FILE__ ), array(), SM_ATMOSPHERE_VERSION );
        wp_register_script( 'sm-slider', plugins_url( '../assets/slider.js', __FILE__ ), array(), SM_ATMOSPHERE_VERSION, true );
    }
    public static function builder() {
        if ( ! function_exists( 'vc_map' ) ) { return; }
        $defaults = self::defaults();
        $params = array(
            array( 'type' => 'textfield', 'heading' => 'Gallery label', 'edit_field_class' => 'vc_col-sm-12 sm-slider-builder-label', 'param_name' => 'title', 'value' => 'Image gallery', 'group' => 'Content', 'description' => 'Accessible label; no visible heading is added.' ),
            array( 'type' => 'dropdown', 'heading' => 'Source', 'param_name' => 'source', 'value' => array( 'Media Library images' => 'images', 'Portfolio / posts' => 'posts' ), 'std' => 'images', 'group' => 'Content' ),
            array( 'type' => 'attach_images', 'heading' => 'Images', 'param_name' => 'ids', 'group' => 'Content', 'admin_label' => true, 'dependency' => array( 'element' => 'source', 'value' => 'images' ), 'description' => 'Choose multiple images, then drag their thumbnails to set the order.' ),
        );
        $types = array(); foreach ( Settings::post_types() as $type => $object ) { $types[$object->labels->name] = $type; }
        $params[] = array( 'type' => 'dropdown', 'heading' => 'Post type', 'param_name' => 'post_type', 'value' => $types, 'std' => isset( Settings::post_types()['us_portfolio'] ) ? 'us_portfolio' : 'post', 'group' => 'Content', 'dependency' => array( 'element' => 'source', 'value' => 'posts' ) );
        $params[] = array( 'type' => 'textfield', 'heading' => 'Number of projects', 'param_name' => 'limit', 'value' => 12, 'group' => 'Content', 'dependency' => array( 'element' => 'source', 'value' => 'posts' ), 'description' => '1–80 published items with featured images, newest first.' );
        $params[] = array( 'type' => 'textfield', 'heading' => 'Saved slider ID (optional)', 'param_name' => 'id', 'group' => 'Content', 'description' => 'Leave empty to edit this slider directly here. Enter a published saved slider ID only to reuse it; its saved settings then take priority.' );
        $dropdowns = array(
            'layout' => array( 'Layout', 'Layout', array( 'Filmstrip — multiple images across' => 'filmstrip', 'Cards — centre image and visible neighbours' => 'cards', 'Columns — alternating vertical streams' => 'columns' ) ),
            'filmstrip_sizing' => array( 'Filmstrip sizing', 'Layout', array( 'By columns' => 'columns', 'Wall height — use chosen image fit' => 'wall', 'Fit images to wall height — no crop' => 'natural' ) ),
            'ratio' => array( 'Image ratio', 'Layout', array( '4:3' => '4/3', '16:9' => '16/9', '3:2' => '3/2', 'Square' => '1/1', 'Portrait 3:4' => '3/4', 'Original proportions' => 'auto' ) ),
            'fit' => array( 'Image fit', 'Layout', array( 'Cover' => 'cover', 'Contain' => 'contain' ) ),
            'easing' => array( 'Navigation easing', 'Playback', array( 'Soft — balanced arrival' => 'soft', 'Editorial — responsive glide, long settle' => 'editorial', 'Cinematic — slow pickup and arrival' => 'cinematic' ) ),
            'image_parallax' => array( 'Image parallax', 'Playback', array( 'Off' => 'off', 'Horizontal' => 'horizontal', 'Vertical' => 'vertical' ) ),
            'scroll_response' => array( 'Page scroll response', 'Playback', array( 'Off' => 'off', 'Gentle' => 'gentle', 'Dynamic acceleration' => 'dynamic' ) ),
            'click' => array( 'Image click', 'Playback', array( 'No action' => 'none', 'Open full image' => 'lightbox', 'Open project (portfolio source)' => 'project' ) ),
        );
        foreach ( $dropdowns as $key => $field ) { $params[] = array( 'type' => 'dropdown', 'heading' => $field[0], 'param_name' => $key, 'group' => $field[1], 'value' => $field[2], 'std' => $defaults[$key], 'admin_label' => 'layout' === $key ); }
        $numbers = array(
            'columns' => array( 'Desktop columns', 'Layout', '1–6; Filmstrip and Columns layouts.' ),
            'mobile_columns' => array( 'Mobile columns', 'Layout', '1–3; below 768px.' ),
            'gap' => array( 'Gap', 'Layout', '0–80 px.' ), 'radius' => array( 'Image corner radius', 'Layout', '0–100 px.' ),
            'canvas_radius' => array( 'Canvas border radius', 'Layout', '0–200 px; rounds the whole image area, with navigation controls outside.' ),
            'wall_width' => array( 'Column wall width', 'Layout', '10–100% of the containing WPBakery column; centred. Default 100%. Columns layout only.' ),
            'height' => array( 'Wall height', 'Layout', '30–100 vh; image area for Columns or height-based Filmstrip. Captions sit below.' ),
            'speed' => array( 'Playback speed', 'Playback', '3–160 px per second.' ),
            'transition_duration' => array( 'Navigation duration', 'Playback', '300–1800 ms; arrows and release settling. Default 900 ms.' ),
            'depth' => array( 'Card depth', 'Layout', '0–100%; centre-card emphasis and subtle movement. Default 45.' ),
            'image_parallax_amount' => array( 'Image parallax amount', 'Playback', '0–60 px; maximum offset inside each image frame. Parallax adds slight zoom to keep moving edges filled.' ),
            'smoothness' => array( 'Inertia', 'Playback', '0–95; higher values settle more slowly.' ),
            'scroll_strength' => array( 'Scroll influence', 'Playback', '0–150%; applies to Gentle or Dynamic page scroll response.' ),
        );
        foreach ( $numbers as $key => $field ) { $params[] = array( 'type' => 'textfield', 'heading' => $field[0], 'param_name' => $key, 'group' => $field[1], 'value' => $defaults[$key], 'description' => $field[2] ); }
        foreach ( array( 'captions' => 'Show captions / project titles', 'autoplay' => 'Continuous playback', 'loop' => 'Seamless looping', 'pause_hover' => 'Pause on hover', 'drag' => 'Mouse drag / touch swipe', 'navigation' => 'Previous / next buttons', 'image_parallax_invert' => 'Invert parallax direction' ) as $key => $label ) {
            $params[] = array( 'type' => 'dropdown', 'heading' => $label, 'param_name' => $key, 'group' => 'captions' === $key ? 'Layout' : 'Playback', 'value' => array( 'No' => '0', 'Yes' => '1' ), 'std' => (string) $defaults[$key] );
        }
        $dependencies = array(
            'columns' => array( 'layout', array( 'filmstrip', 'columns' ) ),
            'mobile_columns' => array( 'layout', array( 'filmstrip', 'columns' ) ),
            'height' => array( 'layout', array( 'filmstrip', 'columns' ) ), 'filmstrip_sizing' => array( 'layout', array( 'filmstrip' ) ), 'wall_width' => array( 'layout', array( 'columns' ) ), 'depth' => array( 'layout', array( 'cards' ) ),
            'image_parallax_invert' => array( 'image_parallax', array( 'horizontal', 'vertical' ) ), 'speed' => array( 'autoplay', array( '1' ) ), 'image_parallax_amount' => array( 'image_parallax', array( 'horizontal', 'vertical' ) ),
            'scroll_strength' => array( 'scroll_response', array( 'gentle', 'dynamic' ) ),
        );
        foreach ( $params as &$param ) { if ( isset( $dependencies[$param['param_name']] ) ) { $rule = $dependencies[$param['param_name']]; $param['dependency'] = array( 'element' => $rule[0], 'value' => $rule[1] ); } } unset( $param );
        vc_map( array( 'name' => 'Studio Moon Slider', 'base' => 'studio_moon_slider', 'category' => 'Content', 'description' => 'Images, cards or a moving column wall', 'params' => $params ) );
    }
    public static function shortcode( $atts ) {
        $defaults = self::defaults(); if ( ! post_type_exists( $defaults['post_type'] ) ) { $defaults['post_type'] = 'post'; }
        $a = shortcode_atts( array_merge( $defaults, array( 'id' => 0, 'title' => 'Image gallery' ) ), $atts, 'studio_moon_slider' ); $id = absint( $a['id'] );
        if ( $id ) {
            if ( self::TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) { return ''; }
            $s = self::settings( $id ); $title = get_the_title( $id ) ?: 'Image gallery';
        } else {
            foreach ( array( 'autoplay', 'loop', 'pause_hover', 'drag', 'captions', 'navigation', 'drift', 'image_parallax_invert' ) as $key ) { $a[$key] = is_scalar( $a[$key] ) && in_array( strtolower( (string) $a[$key] ), array( '1', 'true', 'yes', 'on' ), true ) ? 1 : 0; }
            if ( ! isset( $atts['image_parallax'] ) && ! empty( $a['drift'] ) ) { $a['image_parallax'] = 'horizontal'; if ( ! isset( $atts['image_parallax_amount'] ) ) { $a['image_parallax_amount'] = 6; } }
            $s = self::sanitize( $a ); $title = is_scalar( $a['title'] ) ? sanitize_text_field( (string) $a['title'] ) : 'Image gallery';
        }
        $natural = 'filmstrip' === $s['layout'] && 'natural' === $s['filmstrip_sizing'];
        if ( $natural ) { $s['fit'] = 'contain'; }
        $items = array();
        if ( 'posts' === $s['source'] ) {
            $type = get_post_type_object( $s['post_type'] ); if ( ! $type || ! $type->public ) { return ''; }
            $query = new \WP_Query( array( 'post_type' => $s['post_type'], 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => $s['limit'], 'no_found_rows' => true, 'meta_key' => '_thumbnail_id', 'orderby' => 'date', 'order' => 'DESC' ) );
            foreach ( $query->posts as $post ) { $image = get_post_thumbnail_id( $post->ID ); if ( $image && Palette::is_public( $image ) ) { $items[] = array( 'image' => $image, 'caption' => get_the_title( $post ), 'link' => get_permalink( $post ) ); } }
        } else { foreach ( $s['ids'] as $image ) { if ( 'attachment' !== get_post_type( $image ) || ! Palette::is_public( $image ) ) { continue; } $items[] = array( 'image' => $image, 'caption' => wp_get_attachment_caption( $image ), 'link' => '' ); } }
        $slides = '';
        foreach ( $items as $index => $item ) {
            $image = wp_get_attachment_image( $item['image'], 'large', false, array( 'loading' => $index < max( 1, $s['columns'] ) ? 'eager' : 'lazy', 'decoding' => 'async', 'sizes' => $natural ? '160vw' : '(max-width:767px) ' . (int) ceil( 100 / $s['mobile_columns'] ) . 'vw, ' . ( 'cards' === $s['layout'] ? '76' : (int) ceil( 100 / $s['columns'] ) ) . 'vw' ) ); if ( ! $image ) { continue; }
            $full = wp_get_attachment_image_url( $item['image'], 'full' ); $label = $item['caption'] ?: get_the_title( $item['image'] );
            $media = '<span class="sm-slide-media">' . $image . '</span>';
            if ( 'lightbox' === $s['click'] && $full ) { $media = '<a class="sm-slide-link" href="' . esc_url( $full ) . '" data-sm-full="' . esc_url( $full ) . '" aria-label="' . esc_attr( 'Open image: ' . $label ) . '">' . $media . '</a>'; }
            elseif ( 'project' === $s['click'] && $item['link'] ) { $media = '<a class="sm-slide-link" href="' . esc_url( $item['link'] ) . '" aria-label="' . esc_attr( $label ) . '">' . $media . '</a>'; }
            $dimensions = wp_get_attachment_image_src( $item['image'], 'large' );
            $aspect = $dimensions && $dimensions[2] > 0 ? $dimensions[1] / $dimensions[2] : 1;
            $slides .= '<li class="sm-slide" style="--sm-image-ratio:' . esc_attr( (string) round( $aspect, 6 ) ) . '"><figure>' . $media . ( $s['captions'] && $item['caption'] ? '<figcaption>' . esc_html( $item['caption'] ) . '</figcaption>' : '' ) . '</figure></li>';
        }
        if ( ! $slides ) { return ''; }
        wp_enqueue_script( 'sm-slider' );
        $options = array_intersect_key( $s, array_flip( array( 'layout', 'filmstrip_sizing', 'columns', 'mobile_columns', 'autoplay', 'speed', 'loop', 'pause_hover', 'drag', 'scroll_response', 'scroll_strength', 'smoothness', 'drift', 'easing', 'transition_duration', 'depth', 'fit', 'image_parallax', 'image_parallax_amount', 'image_parallax_invert' ) ) );
        $uid = wp_unique_id( 'sm-gallery-' );
        $style = '--sm-gallery-columns:' . $s['columns'] . ';--sm-gallery-mobile:' . $s['mobile_columns'] . ';--sm-gallery-gap:' . $s['gap'] . 'px;--sm-gallery-radius:' . $s['radius'] . 'px;--sm-gallery-canvas-radius:' . $s['canvas_radius'] . 'px;--sm-gallery-ratio:' . ( 'auto' === $s['ratio'] ? 'auto' : $s['ratio'] ) . ';--sm-gallery-fit:' . $s['fit'] . ';--sm-gallery-height:' . $s['height'] . 'svh;--sm-gallery-wall-width:' . $s['wall_width'] . '%;';
        $filmstrip_class = 'filmstrip' === $s['layout'] && 'columns' !== $s['filmstrip_sizing'] ? ' sm-filmstrip-wall' . ( $natural ? ' sm-filmstrip-natural' : '' ) : '';
        $controls = '';
        if ( $s['navigation'] ) { $controls .= '<button type="button" data-sm-prev aria-label="Previous images">←</button><button type="button" data-sm-next aria-label="Next images">→</button>'; }
        return '<section id="' . esc_attr( $uid ) . '" class="sm-slider sm-slider--' . esc_attr( $s['layout'] ) . esc_attr( $filmstrip_class ) . '" aria-roledescription="carousel" aria-label="' . esc_attr( $title ?: 'Image gallery' ) . '" data-sm-slider="' . esc_attr( wp_json_encode( $options ) ) . '" style="' . esc_attr( $style ) . '"><div class="sm-gallery-wall"><div class="sm-gallery-viewport" tabindex="0" aria-label="Gallery images"><ul class="sm-gallery-list">' . $slides . '</ul></div></div>' . ( $controls ? '<div class="sm-gallery-controls" hidden>' . $controls . '</div>' : '' ) . '<span class="screen-reader-text" data-sm-gallery-status aria-live="polite"></span></section>';
    }
}
