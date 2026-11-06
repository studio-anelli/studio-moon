<?php
namespace StudioMoon;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Settings {
    const OPTION = 'sm_atmosphere_settings';
    const META = '_sm_atmosphere_mode';
    public static function defaults() {
        return array( 'enabled' => 0, 'images' => 1, 'backgrounds' => 1, 'reveal' => 'fade', 'trigger' => 'load', 'grain' => 35, 'softness' => 65, 'separation' => 70, 'seed' => 3 );
    }
    public static function get() { return wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() ); }
    public static function boot() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'register' ) );
        add_action( 'add_meta_boxes', array( __CLASS__, 'metabox' ) );
        add_action( 'save_post', array( __CLASS__, 'save_meta' ) );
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
        $out['seed'] = max( 1, min( 99999, isset( $value['seed'] ) ? (int) $value['seed'] : 3 ) );
        return $out;
    }
    public static function menu() { add_options_page( __( 'Studio Moon', 'studio-moon' ), __( 'Studio Moon', 'studio-moon' ), 'manage_options', 'studio-moon', array( __CLASS__, 'page' ) ); }
    public static function register() {
        register_setting( 'sm_atmosphere', self::OPTION, array( 'type' => 'array', 'sanitize_callback' => array( __CLASS__, 'sanitize' ), 'default' => self::defaults() ) );
        add_settings_section( 'sm_loading', __( 'Image loading', 'studio-moon' ), '__return_false', 'studio-moon' );
        $fields = array( 'enabled' => 'Enable by default', 'images' => 'Content images', 'backgrounds' => 'Background images', 'reveal' => 'Reveal', 'trigger' => 'Reveal trigger', 'grain' => 'Grain', 'softness' => 'Field softness', 'separation' => 'Colour separation', 'seed' => 'Composition seed' );
        foreach ( $fields as $key => $label ) { add_settings_field( 'sm_' . $key, esc_html( $label ), array( __CLASS__, 'field' ), 'studio-moon', 'sm_loading', array( 'key' => $key, 'label_for' => 'sm_' . $key ) ); }
    }
    public static function field( $args ) {
        $key = $args['key']; $settings = self::get(); $name = self::OPTION . '[' . $key . ']';
        if ( in_array( $key, array( 'enabled', 'images', 'backgrounds' ), true ) ) {
            $labels = array( 'enabled' => 'Use atmospheric loading unless a page overrides it', 'images' => 'Apply to content images', 'backgrounds' => 'Apply to image backgrounds, including rows and columns' );
            echo '<label><input id="sm_' . esc_attr( $key ) . '" type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( $settings[$key], 1, false ) . '> ' . esc_html( $labels[$key] ) . '</label>';
        } elseif ( 'trigger' === $key ) {
            echo '<select id="sm_trigger" name="' . esc_attr( $name ) . '"><option value="load" ' . selected( $settings[$key], 'load', false ) . '>While the image loads</option><option value="viewport" ' . selected( $settings[$key], 'viewport', false ) . '>When the image enters the viewport</option></select><p class="description">Loading mode skips images already downloaded. Viewport mode reveals each image once as it becomes visible, including cached images.</p>';
        } elseif ( 'reveal' === $key ) {
            echo '<select id="sm_reveal" name="' . esc_attr( $name ) . '"><option value="fade" ' . selected( $settings[$key], 'fade', false ) . '>Fade (0.2 seconds)</option><option value="snap" ' . selected( $settings[$key], 'snap', false ) . '>Snap</option></select>';
        } else {
            $seed = 'seed' === $key;
            echo '<input class="small-text" type="number" id="sm_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" min="' . ( $seed ? '1' : '0' ) . '" max="' . ( $seed ? '99999' : '100' ) . '" step="1" value="' . esc_attr( $settings[$key] ) . '"> ' . ( $seed ? '' : '%' );
            if ( $seed ) { echo '<p class="description">A fixed number gives the same colour arrangement on every visit.</p>'; }
        }
    }
    public static function page() {
        if ( ! current_user_can( 'manage_options' ) ) { return; }
        echo '<div class="wrap"><h1>Studio Moon</h1><p>Show an image-derived colour field while an image loads. Choose loading-only behaviour or reveal images once as they enter the viewport. There is no artificial hold time.</p>';
        settings_errors();
        echo '<form action="options.php" method="post">'; settings_fields( 'sm_atmosphere' ); do_settings_sections( 'studio-moon' ); submit_button(); echo '</form>';
        echo '<hr><h2>Existing Media Library images</h2><p>Prepare colour palettes once for existing images. New uploads are prepared automatically. The original image files are not modified.</p><button type="button" class="button" id="sm-prepare">Prepare existing images</button><p id="sm-prepare-status" role="status" aria-live="polite"></p>';
        echo '<h2>Exclusions</h2><p>Use the Media Library checkbox to exclude an image everywhere. Add <code>sm-no-atmosphere</code> to a row, column or image’s CSS classes to exclude that item and its children. Logos, icons, SVGs and images inside headers or navigation are skipped.</p><p>Page overrides are available in the <strong>Image loading</strong> box when editing a page or post.</p></div>';
        wp_enqueue_script( 'sm-atmosphere-admin', plugins_url( '../assets/admin.js', __FILE__ ), array(), SM_ATMOSPHERE_VERSION, true );
        wp_localize_script( 'sm-atmosphere-admin', 'SMAtmosphereAdmin', array( 'ajaxUrl' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'sm_prepare_palettes' ) ) );
    }
    public static function metabox() {
        foreach ( get_post_types( array( 'public' => true ), 'names' ) as $type ) {
            if ( 'attachment' !== $type ) { add_meta_box( 'sm-atmosphere', __( 'Image loading', 'studio-moon' ), array( __CLASS__, 'meta_html' ), $type, 'side', 'default', array( '__block_editor_compatible_meta_box' => true ) ); }
        }
    }
    public static function meta_html( $post ) {
        wp_nonce_field( 'sm_atmosphere_page', 'sm_atmosphere_nonce' ); $mode = get_post_meta( $post->ID, self::META, true );
        echo '<p><label for="sm-atmosphere-mode">Atmospheric image loading</label></p><select name="sm_atmosphere_mode" id="sm-atmosphere-mode" class="widefat">';
        foreach ( array( '' => 'Use global setting', 'enabled' => 'Enable on this page', 'disabled' => 'Disable on this page' ) as $value => $label ) { echo '<option value="' . esc_attr( $value ) . '" ' . selected( $mode, $value, false ) . '>' . esc_html( $label ) . '</option>'; }
        echo '</select><p class="description">Applies to content images and image backgrounds on this page.</p>';
    }
    public static function save_meta( $id ) {
        if ( empty( $_POST['sm_atmosphere_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['sm_atmosphere_nonce'] ) ), 'sm_atmosphere_page' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) || wp_is_post_revision( $id ) ) { return; }
        $mode = isset( $_POST['sm_atmosphere_mode'] ) ? sanitize_key( wp_unslash( $_POST['sm_atmosphere_mode'] ) ) : '';
        if ( in_array( $mode, array( 'enabled', 'disabled' ), true ) ) { update_post_meta( $id, self::META, $mode ); } else { delete_post_meta( $id, self::META ); }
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
    public static function plugin_link( $links ) { array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=studio-moon' ) ) . '">Settings</a>' ); return $links; }
}
