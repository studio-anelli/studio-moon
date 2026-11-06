<?php
namespace StudioMoon;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Hero {
    public static function boot() {
        add_action( 'vc_after_init', array( __CLASS__, 'fields' ) );
        add_filter( 'do_shortcode_tag', array( __CLASS__, 'decorate' ), 20, 3 );
    }
    public static function fields() {
        if ( ! function_exists( 'vc_add_param' ) ) { return; }
        foreach ( array( 'vc_row', 'vc_row_inner' ) as $tag ) {
            $dependency = array( 'element' => 'sm_hero', 'value' => 'yes' );
            vc_add_param( $tag, array( 'type' => 'dropdown', 'heading' => 'Atmosphere background', 'edit_field_class' => 'vc_col-sm-12 sm-hero-builder-marker', 'param_name' => 'sm_hero', 'value' => array( 'Off' => '', 'Permanent background' => 'yes' ), 'group' => 'Moonstudio', 'description' => 'A permanent colour atmosphere behind this row, for example the homepage hero. Separate from image loading.' ) );
            vc_add_param( $tag, array( 'type' => 'attach_images', 'heading' => 'Background palette images', 'param_name' => 'sm_hero_images', 'group' => 'Moonstudio', 'dependency' => $dependency, 'description' => 'Choose 1–4 project images. Their prepared colours are combined; the photographs themselves are not shown. Prepare existing images under Atmosphere → Settings → Media Library if needed.' ) );
            vc_add_param( $tag, array( 'type' => 'textfield', 'heading' => 'Background composition seed', 'param_name' => 'sm_hero_seed', 'value' => '3', 'group' => 'Moonstudio', 'dependency' => $dependency, 'description' => '1–99999. Change this number to remix the same palette. A fixed number keeps the same composition on every visit.' ) );
            vc_add_param( $tag, array( 'type' => 'dropdown', 'heading' => 'Background movement', 'param_name' => 'sm_hero_movement', 'value' => array( 'Still' => 'still', 'Slow drift' => 'drift' ), 'group' => 'Moonstudio', 'dependency' => $dependency, 'description' => 'Still by default. Drift pauses offscreen and respects reduced motion.' ) );
            vc_add_param( $tag, array( 'type' => 'textfield', 'heading' => 'Background grain', 'param_name' => 'sm_hero_grain', 'value' => '12', 'group' => 'Moonstudio', 'dependency' => $dependency, 'description' => '0–50%. Fine grain rendered at display resolution; independent of loading effects.' ) );
            vc_add_param( $tag, array( 'type' => 'dropdown', 'heading' => 'Background sequence', 'param_name' => 'sm_hero_sequence', 'value' => array( 'Combined palette — one atmosphere' => 'blend', 'Slow crossfade between image atmospheres' => 'cycle' ), 'group' => 'Moonstudio', 'dependency' => $dependency, 'description' => 'Crossfade cycles each selected image’s colour field. Use at least two images. The photographs are not shown.' ) );
            vc_add_param( $tag, array( 'type' => 'textfield', 'heading' => 'Hold per atmosphere', 'param_name' => 'sm_hero_hold', 'value' => '8', 'group' => 'Moonstudio', 'dependency' => array( 'element' => 'sm_hero_sequence', 'value' => 'cycle' ), 'description' => '2–30 seconds before the next crossfade.' ) );
            vc_add_param( $tag, array( 'type' => 'textfield', 'heading' => 'Crossfade duration', 'param_name' => 'sm_hero_fade', 'value' => '6', 'group' => 'Moonstudio', 'dependency' => array( 'element' => 'sm_hero_sequence', 'value' => 'cycle' ), 'description' => '2–20 seconds. Offscreen, hidden-tab and reduced-motion states pause the sequence.' ) );
            vc_add_param( $tag, array( 'type' => 'dropdown', 'heading' => 'Text contrast', 'param_name' => 'sm_hero_contrast', 'value' => array( 'Original colours' => 'none', 'Lighten background for dark text' => 'light', 'Darken background for light text' => 'dark' ), 'group' => 'Moonstudio', 'dependency' => $dependency, 'description' => 'Adds a restrained tint. Set the heading colour with the normal WPBakery typography controls.' ) );
            vc_add_param( $tag, array( 'type' => 'textfield', 'heading' => 'Contrast strength', 'param_name' => 'sm_hero_tint', 'value' => '20', 'group' => 'Moonstudio', 'dependency' => array( 'element' => 'sm_hero_contrast', 'value' => array( 'light', 'dark' ) ), 'description' => '0–80%. Applies only when the permanent background is enabled.' ) );
        }
    }
    public static function decorate( $html, $tag, $attr ) {
        if ( ! is_string( $html ) || ! in_array( $tag, array( 'vc_row', 'vc_row_inner' ), true ) || 'yes' !== ( $attr['sm_hero'] ?? '' ) ) { return $html; }
        $ids = isset( $attr['sm_hero_images'] ) && is_scalar( $attr['sm_hero_images'] ) ? explode( ',', (string) $attr['sm_hero_images'] ) : array();
        $ids = array_slice( array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) ), 0, 4 );
        $sources = array();
        foreach ( $ids as $id ) {
            if ( ! wp_attachment_is_image( $id ) || ! Palette::is_public( $id ) || get_post_meta( $id, '_sm_atmosphere_exclude', true ) ) { continue; }
            $url = wp_get_attachment_image_url( $id, 'full' ); if ( ! $url ) { continue; }
            $palette = Palette::get( $id ); $sources[] = array( 'url' => $url, 'colors' => $palette ? $palette['colors'] : array() );
        }
        if ( ! $sources ) { return $html; }
        $options = array( 'sources' => $sources, 'sequence' => 'cycle' === ( $attr['sm_hero_sequence'] ?? '' ) ? 'cycle' : 'blend', 'grain' => max( 0, min( 50, (int) ( $attr['sm_hero_grain'] ?? 12 ) ) ), 'hold' => max( 2, min( 30, (int) ( $attr['sm_hero_hold'] ?? 8 ) ) ), 'fade' => max( 2, min( 20, (int) ( $attr['sm_hero_fade'] ?? 6 ) ) ), 'seed' => max( 1, min( 99999, absint( $attr['sm_hero_seed'] ?? 3 ) ) ), 'movement' => 'drift' === ( $attr['sm_hero_movement'] ?? '' ) ? 'drift' : 'still', 'contrast' => in_array( $attr['sm_hero_contrast'] ?? '', array( 'light', 'dark' ), true ) ? $attr['sm_hero_contrast'] : 'none', 'tint' => max( 0, min( 80, (int) ( $attr['sm_hero_tint'] ?? 20 ) ) ) );
        $processor = new \WP_HTML_Tag_Processor( $html );
        while ( $processor->next_tag() ) {
            if ( in_array( $processor->get_tag(), array( 'STYLE', 'SCRIPT', 'LINK', 'META' ), true ) ) { continue; }
            $processor->set_attribute( 'data-sm-hero', wp_json_encode( $options ) ); break;
        }
        return $processor->get_updated_html();
    }
}
