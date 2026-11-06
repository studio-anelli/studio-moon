<?php
namespace StudioMoon;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Settings {
    const OPTION = 'sm_atmosphere_settings';
    const META = '_sm_atmosphere_mode';
    public static function defaults() {
        return array( 'enabled' => 0, 'images' => 1, 'backgrounds' => 1, 'reveal' => 'fade', 'trigger' => 'load', 'grain' => 35, 'softness' => 65, 'separation' => 70, 'seed' => 3, 'duration' => 0.2, 'scope' => 'all', 'post_types' => array(), 'archives' => array(), 'include_ids' => array(), 'exclude_ids' => array(), 'targeting_version' => 2 );
    }
    public static function get() { return wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() ); }
    public static function boot() {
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
    public static function sanitize( $value ) {
        $value = is_array( $value ) ? $value : array(); $out = self::defaults();
        foreach ( array( 'enabled', 'images', 'backgrounds' ) as $key ) { $out[$key] = empty( $value[$key] ) ? 0 : 1; }
        $out['trigger'] = isset( $value['trigger'] ) && 'viewport' === $value['trigger'] ? 'viewport' : 'load';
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
    public static function menu() { add_menu_page( 'Studio Moon', 'Studio Moon', 'manage_options', 'studio-moon', array( __CLASS__, 'page' ), 'dashicons-format-image', 59 ); }
    public static function legacy_redirect() {
        global $pagenow;
        if ( 'options-general.php' === $pagenow && isset( $_GET['page'] ) && 'studio-moon' === $_GET['page'] && current_user_can( 'manage_options' ) ) { wp_safe_redirect( admin_url( 'admin.php?page=studio-moon' ) ); exit; }
    }
    public static function post_types() { $types = get_post_types( array( 'public' => true ), 'objects' ); unset( $types['attachment'] ); return $types; }
    public static function migrate() {
        $raw = (array) get_option( self::OPTION, array() );
        if ( isset( $raw['targeting_version'] ) && 2 <= (int) $raw['targeting_version'] ) { return; }
        $query = array( 'post_type' => array_keys( self::post_types() ), 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true, 'suppress_filters' => true, 'meta_key' => self::META );
        $query['meta_value'] = 'enabled'; $included = get_posts( $query );
        $query['meta_value'] = 'disabled'; $excluded = get_posts( $query );
        $settings = wp_parse_args( $raw, self::defaults() );
        $settings['include_ids'] = array_map( 'intval', $included ); $settings['exclude_ids'] = array_map( 'intval', $excluded );
        if ( empty( $raw['enabled'] ) && $included ) { $settings['enabled'] = 1; $settings['scope'] = 'selected'; }
        $settings['targeting_version'] = 2;
        update_option( self::OPTION, $settings );
    }
    public static function register() {
        register_setting( 'sm_atmosphere', self::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ), 'default' => self::defaults() ) );
        add_settings_section( 'sm_targeting', 'Where it runs', '__return_false', 'studio-moon' );
        $targeting = array( 'enabled' => 'Enable atmosphere', 'scope' => 'Apply to', 'post_types' => 'All items by post type', 'archives' => 'Archives by post type', 'include_ids' => 'Individual pages or items', 'exclude_ids' => 'Individual exclusions' );
        foreach ( $targeting as $key => $label ) { add_settings_field( 'sm_' . $key, esc_html( $label ), array( __CLASS__, 'field' ), 'studio-moon', 'sm_targeting', array( 'key' => $key, 'label_for' => 'sm_' . $key ) ); }
        add_settings_section( 'sm_loading', 'Images and reveal', '__return_false', 'studio-moon' );
        $fields = array( 'images' => 'Content images', 'backgrounds' => 'Background images', 'trigger' => 'Reveal trigger', 'reveal' => 'Reveal', 'duration' => 'Fade duration', 'grain' => 'Grain', 'softness' => 'Field softness', 'separation' => 'Colour separation', 'seed' => 'Composition seed' );
        foreach ( $fields as $key => $label ) { add_settings_field( 'sm_' . $key, esc_html( $label ), array( __CLASS__, 'field' ), 'studio-moon', 'sm_loading', array( 'key' => $key, 'label_for' => 'sm_' . $key ) ); }
    }
    public static function field( $args ) {
        $key = $args['key']; $settings = self::get(); $name = self::OPTION . '[' . $key . ']';
        if ( in_array( $key, array( 'enabled', 'images', 'backgrounds' ), true ) ) {
            $labels = array( 'enabled' => 'Enable atmospheric images on the content selected below', 'images' => 'Apply to content images', 'backgrounds' => 'Apply to image backgrounds, including rows and columns' );
            echo '<label><input id="sm_' . esc_attr( $key ) . '" type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( $settings[$key], 1, false ) . '> ' . esc_html( $labels[$key] ) . '</label>';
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
        } elseif ( 'trigger' === $key ) {
            echo '<select id="sm_trigger" name="' . esc_attr( $name ) . '"><option value="load" ' . selected( $settings[$key], 'load', false ) . '>While the image loads</option><option value="viewport" ' . selected( $settings[$key], 'viewport', false ) . '>When the image enters the viewport</option></select><p class="description">Loading mode skips images already downloaded. Viewport mode reveals each image once as it becomes visible, including cached images.</p>';
        } elseif ( 'reveal' === $key ) {
            echo '<select id="sm_reveal" name="' . esc_attr( $name ) . '"><option value="fade" ' . selected( $settings[$key], 'fade', false ) . '>Fade</option><option value="snap" ' . selected( $settings[$key], 'snap', false ) . '>Snap</option></select>';
        } else {
            $seed = 'seed' === $key;
            echo '<input class="small-text" type="number" id="sm_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" min="' . ( $seed ? '1' : '0' ) . '" max="' . ( $seed ? '99999' : '100' ) . '" step="1" value="' . esc_attr( $settings[$key] ) . '"> ' . ( $seed ? '' : '%' );
            if ( $seed ) { echo '<p class="description">A fixed number gives the same colour arrangement on every visit.</p>'; }
        }
    }
    public static function page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        echo '<div class="wrap"><h1>Studio Moon</h1><p>Show an image-derived colour field while an image loads. Choose loading-only behaviour or reveal images once as they enter the viewport. Set the content selection, reveal timing and appearance here.</p>';
        settings_errors();
        echo '<form action="options.php" method="post">'; settings_fields( 'sm_atmosphere' ); do_settings_sections( 'studio-moon' ); submit_button(); echo '</form>';
        echo '<hr><h2>Existing Media Library images</h2><p>Prepare colour palettes once for existing images. New uploads are prepared automatically. The original image files are not modified.</p><button type="button" class="button" id="sm-prepare">Prepare existing images</button><p id="sm-prepare-status" role="status" aria-live="polite"></p>';
        echo '<h2>Exclusions</h2><p>Use the Media Library checkbox to exclude an image everywhere. Add <code>sm-no-atmosphere</code> to a row, column or image’s CSS classes to exclude that item and its children. Logos, icons, SVGs and images inside headers or navigation are skipped.</p><p>Pages, post types and archives are controlled above. No page-editor setting is required.</p></div>';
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
        foreach ( array( 'vc_row', 'vc_row_inner', 'vc_column', 'vc_column_inner', 'vc_single_image' ) as $tag ) {
            vc_add_param( $tag, array( 'type' => 'checkbox', 'heading' => 'Atmospheric loading', 'param_name' => 'sm_atmosphere_exclude', 'value' => array( 'Exclude this item and its images' => 'yes' ), 'group' => 'Extra', 'description' => 'Uses the page and global settings unless excluded.' ) );
        }
    }
    public static function builder_exclusion( $html, $tag, $attr ) {
        if ( empty( $attr['sm_atmosphere_exclude'] ) || 'yes' !== $attr['sm_atmosphere_exclude'] || ! is_string( $html ) ) { return $html; }
        $processor = new \WP_HTML_Tag_Processor( $html );
        while ( $processor->next_tag() ) {
            if ( in_array( $processor->get_tag(), array( 'STYLE', 'SCRIPT', 'LINK', 'META' ), true ) ) { continue; }
            $processor->add_class( 'sm-no-atmosphere' ); break;
        }
        return $processor->get_updated_html();
    }
    public static function plugin_link( $links ) { array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=studio-moon' ) ) . '">Settings</a>' ); return $links; }
}
