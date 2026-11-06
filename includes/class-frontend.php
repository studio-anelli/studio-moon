<?php
namespace StudioMoon;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Frontend {
    public static function boot() {
        add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_filter( 'wp_get_attachment_image', array( __CLASS__, 'attachment' ), 20, 2 );
        add_filter( 'wp_content_img_tag', array( __CLASS__, 'content_image' ), 20, 3 );
        add_filter( 'the_content', array( __CLASS__, 'content' ), 25 );
    }
    public static function enabled() {
        if ( is_admin() || is_feed() || is_embed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) { return false; }
        if ( function_exists( 'vc_is_inline' ) && vc_is_inline() ) { return false; }
        if ( is_singular() && post_password_required() ) { return false; }
        $settings = Settings::get(); $enabled = self::matches_selection( $settings );
        return (bool) apply_filters( 'sm_atmosphere_enabled', $enabled );
    }
    public static function matches_selection( $settings ) {
        if ( empty( $settings['enabled'] ) ) { return false; }
        $id = is_singular() ? get_queried_object_id() : ( is_home() ? (int) get_option( 'page_for_posts' ) : 0 );
        if ( $id && in_array( (int) $id, array_map( 'intval', (array) $settings['exclude_ids'] ), true ) ) { return false; }
        if ( 'all' === $settings['scope'] ) { return true; }
        if ( $id && in_array( (int) $id, array_map( 'intval', (array) $settings['include_ids'] ), true ) ) { return true; }
        if ( is_singular() ) { return in_array( get_post_type( $id ), (array) $settings['post_types'], true ); }
        $archives = (array) $settings['archives'];
        if ( is_home() ) { return in_array( 'post', $archives, true ); }
        if ( is_post_type_archive() ) { $types = (array) get_query_var( 'post_type' ); return (bool) array_intersect( $types, $archives ); }
        if ( is_category() || is_tag() || is_tax() ) {
            $term = get_queried_object(); $taxonomy = isset( $term->taxonomy ) ? get_taxonomy( $term->taxonomy ) : null;
            return $taxonomy && (bool) array_intersect( (array) $taxonomy->object_type, $archives );
        }
        if ( is_author() || is_date() ) { $types = (array) get_query_var( 'post_type' ); if ( ! $types ) { $types = array( 'post' ); } return (bool) array_intersect( $types, $archives ); }
        return false;
    }
    public static function assets() {
        $settings = Settings::get();
        $selection = $settings; $selection['enabled'] = 1;
        $safe = ! is_admin() && ! is_feed() && ! is_embed() && ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && ! ( function_exists( 'vc_is_inline' ) && vc_is_inline() ) && ! ( is_singular() && post_password_required() );
        if ( $safe && self::matches_selection( $selection ) && ( $settings['scroll_enabled'] || $settings['parallax_enabled'] ) ) {
            $dependencies = array();
            if ( $settings['scroll_enabled'] ) {
                wp_enqueue_style( 'sm-lenis', plugins_url( '../assets/vendor/lenis.css', __FILE__ ), array(), '1.3.27' );
                wp_enqueue_script( 'sm-lenis', plugins_url( '../assets/vendor/lenis.min.js', __FILE__ ), array(), '1.3.27', true ); $dependencies[] = 'sm-lenis';
            }
            wp_enqueue_style( 'sm-motion', plugins_url( '../assets/motion.css', __FILE__ ), array(), SM_ATMOSPHERE_VERSION );
            wp_enqueue_script( 'sm-motion', plugins_url( '../assets/motion.js', __FILE__ ), $dependencies, SM_ATMOSPHERE_VERSION, true );
            $motion = array_intersect_key( $settings, array_flip( array( 'scroll_enabled', 'scroll_smoothing', 'scroll_wheel', 'parallax_enabled', 'image_parallax', 'background_parallax', 'section_parallax', 'background_overscan', 'parallax_easing' ) ) );
            wp_add_inline_script( 'sm-motion', 'window.SMMotionConfig=' . wp_json_encode( $motion ) . ';', 'before' );
        }
        if ( ! self::enabled() ) { return; }
        if ( empty( $settings['images'] ) && empty( $settings['backgrounds'] ) ) { return; }
        wp_enqueue_style( 'sm-atmosphere', plugins_url( '../assets/atmosphere.css', __FILE__ ), array(), SM_ATMOSPHERE_VERSION );
        // Head script observes newly parsed images; no output buffering or source replacement.
        wp_enqueue_script( 'sm-atmosphere', plugins_url( '../assets/atmosphere.js', __FILE__ ), array(), SM_ATMOSPHERE_VERSION, false );
        $config = array( 'images' => (bool) $settings['images'], 'backgrounds' => (bool) $settings['backgrounds'], 'reveal' => $settings['reveal'], 'trigger' => 'viewport', 'hold' => (int) $settings['hold'], 'duration' => (float) $settings['duration'], 'grain' => $settings['grain'] / 100, 'diffusion' => $settings['softness'] / 100, 'strength' => $settings['separation'] / 100, 'seed' => (int) $settings['seed'], 'endpoint' => rest_url( 'studio-moon/v1/palettes' ) );
        wp_add_inline_script( 'sm-atmosphere', 'window.SMAtmosphere=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
    }
    public static function attachment( $html, $id ) { return self::annotate( $html, $id ); }
    public static function content_image( $html, $context, $id ) { return self::annotate( $html, $id ); }
    public static function annotate( $html, $id = 0 ) {
        if ( ! self::enabled() || empty( Settings::get()['images'] ) ) { return $html; }
        $processor = new \WP_HTML_Tag_Processor( $html );
        if ( ! $processor->next_tag( 'IMG' ) || $processor->get_attribute( 'data-sm-palette' ) || $processor->has_class( 'sm-no-atmosphere' ) || $processor->has_class( 'custom-logo' ) ) { return $html; }
        if ( ! $id ) { $class = (string) $processor->get_attribute( 'class' ); if ( preg_match( '/\bwp-image-(\d+)\b/', $class, $matches ) ) { $id = (int) $matches[1]; } }
        if ( ! $id ) { $id = Palette::resolve( (string) $processor->get_attribute( 'src' ) ); }
        if ( $id === (int) get_theme_mod( 'custom_logo' ) || get_post_meta( $id, '_sm_atmosphere_exclude', true ) ) { $processor->add_class( 'sm-no-atmosphere' ); return $processor->get_updated_html(); }
        $data = Palette::get( $id );
        if ( $data ) { $processor->set_attribute( 'data-sm-palette', wp_json_encode( $data['colors'] ) ); $processor->set_attribute( 'data-sm-image', (string) $id ); }
        return $processor->get_updated_html();
    }
    public static function content( $html ) {
        if ( ! self::enabled() ) { return $html; }
        $settings = Settings::get(); $processor = new \WP_HTML_Tag_Processor( $html );
        while ( $processor->next_tag() ) {
            if ( $processor->has_class( 'sm-no-atmosphere' ) ) { continue; }
            if ( 'IMG' === $processor->get_tag() && ! empty( $settings['images'] ) && ! $processor->get_attribute( 'data-sm-palette' ) ) {
                $id = 0; if ( preg_match( '/\bwp-image-(\d+)\b/', (string) $processor->get_attribute( 'class' ), $matches ) ) { $id = (int) $matches[1]; }
                if ( ! $id ) { $id = Palette::resolve( (string) $processor->get_attribute( 'src' ) ); }
                if ( get_post_meta( $id, '_sm_atmosphere_exclude', true ) || $id === (int) get_theme_mod( 'custom_logo' ) ) { $processor->add_class( 'sm-no-atmosphere' ); continue; }
                $data = Palette::get( $id ); if ( $data ) { $processor->set_attribute( 'data-sm-palette', wp_json_encode( $data['colors'] ) ); $processor->set_attribute( 'data-sm-image', (string) $id ); }
            }
            if ( ! empty( $settings['backgrounds'] ) ) {
                $style = (string) $processor->get_attribute( 'style' );
                if ( preg_match( '/background[^;]*url\(\s*[\'\"]?([^\'\"\)]+)[\'\"]?\s*\)/i', $style, $matches ) ) {
                    $id = Palette::resolve( $matches[1] );
                    if ( get_post_meta( $id, '_sm_atmosphere_exclude', true ) ) { $processor->add_class( 'sm-no-atmosphere' ); continue; }
                    $data = Palette::get( $id ); if ( $data ) { $processor->set_attribute( 'data-sm-bg-palette', wp_json_encode( $data['colors'] ) ); $processor->set_attribute( 'data-sm-bg-url', $matches[1] ); }
                }
            }
        }
        return $processor->get_updated_html();
    }
}
