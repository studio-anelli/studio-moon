<?php
namespace StudioMoon;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Palette {
    const META = '_sm_atmosphere_palette';
    public static function boot() {
        add_filter( 'wp_generate_attachment_metadata', array( __CLASS__, 'generated' ), 20, 2 );
        add_action( 'sm_prepare_attachment_palette', array( __CLASS__, 'prepare' ) );
        add_action( 'wp_ajax_sm_prepare_palettes', array( __CLASS__, 'batch' ) );
        add_action( 'rest_api_init', function () {
            register_rest_route( 'studio-moon/v1', '/palettes', array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => array( __CLASS__, 'lookup' ) ) );
        } );
    }
    public static function generated( $metadata, $id ) { self::prepare( $id ); return $metadata; }
    public static function get( $id ) {
        if ( ! $id || get_post_meta( $id, '_sm_atmosphere_exclude', true ) || ! wp_attachment_is_image( $id ) ) { return null; }
        $mime = get_post_mime_type( $id );
        if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif' ), true ) ) { return null; }
        $data = get_post_meta( $id, self::META, true );
        if ( is_array( $data ) && ! empty( $data['colors'] ) ) { return $data; }
        if ( ! wp_next_scheduled( 'sm_prepare_attachment_palette', array( $id ) ) ) { wp_schedule_single_event( time() + 1, 'sm_prepare_attachment_palette', array( $id ) ); }
        return null;
    }
    public static function prepare( $id ) {
        $id = absint( $id ); $path = get_attached_file( $id );
        if ( ! $path || ! is_file( $path ) || ! wp_attachment_is_image( $id ) ) { return false; }
        if ( ! function_exists( 'imagecreatefromstring' ) && ! class_exists( 'Imagick' ) ) { return false; }
        $editor = wp_get_image_editor( $path ); if ( is_wp_error( $editor ) ) { return false; }
        $size = $editor->get_size();
        if ( empty( $size['width'] ) || empty( $size['height'] ) ) { return false; }
        if ( max( $size['width'], $size['height'] ) <= 128 ) { return false; }
        $editor->resize( 48, 48, false );
        $tmp = wp_tempnam( 'sm-palette' ); if ( ! $tmp ) { return false; }
        $saved = $editor->save( $tmp, 'image/png' );
        if ( is_wp_error( $saved ) ) { @unlink( $tmp ); return false; }
        $pixels = array(); $sample_path = $saved['path'];
        try {
            if ( function_exists( 'imagecreatefromstring' ) ) {
                $image = @imagecreatefromstring( file_get_contents( $sample_path ) );
                if ( $image ) {
                    for ( $y = 0; $y < imagesy( $image ); $y++ ) { for ( $x = 0; $x < imagesx( $image ); $x++ ) {
                        $color = imagecolorsforindex( $image, imagecolorat( $image, $x, $y ) );
                        if ( $color['alpha'] > 90 ) { continue; }
                        $pixels[] = array( $color['red'], $color['green'], $color['blue'] );
                    } } imagedestroy( $image );
                }
            } elseif ( class_exists( 'Imagick' ) ) {
                $image = new \Imagick( $sample_path );
                foreach ( $image->getPixelIterator() as $row ) { foreach ( $row as $pixel ) { $c = $pixel->getColor(); if ( isset( $c['a'] ) && $c['a'] < 0.3 ) { continue; } $pixels[] = array( $c['r'], $c['g'], $c['b'] ); } }
                $image->clear();
            }
        } catch ( \Throwable $error ) { $pixels = array(); }
        if ( is_file( $sample_path ) ) { @unlink( $sample_path ); } if ( $tmp !== $sample_path && is_file( $tmp ) ) { @unlink( $tmp ); }
        if ( ! $pixels ) { return false; }
        $colors = self::cluster( $pixels );
        $data = array( 'version' => 1, 'colors' => $colors, 'width' => (int) $size['width'], 'height' => (int) $size['height'] );
        update_post_meta( $id, self::META, $data ); return $data;
    }
    public static function cluster( $pixels ) {
        $bins = array();
        foreach ( $pixels as $rgb ) {
            $key = implode( '-', array_map( function ( $v ) { return (int) $v >> 4; }, $rgb ) );
            if ( ! isset( $bins[$key] ) ) { $bins[$key] = array( 'n' => 0, 'sum' => array( 0, 0, 0 ) ); }
            $bins[$key]['n']++; foreach ( $rgb as $i => $v ) { $bins[$key]['sum'][$i] += $v; }
        }
        uasort( $bins, function ( $a, $b ) { return $b['n'] <=> $a['n']; } );
        $candidates = array(); $total = count( $pixels );
        foreach ( $bins as $bin ) {
            if ( $bin['n'] < max( 1, $total * .003 ) ) { continue; }
            $candidates[] = array( 'n' => $bin['n'], 'rgb' => array_map( function ( $v ) use ( $bin ) { return (int) round( $v / $bin['n'] ); }, $bin['sum'] ) );
        }
        if ( ! $candidates ) { return array( array( 128, 128, 128 ) ); }
        $chosen = array( array_shift( $candidates ) );
        while ( count( $chosen ) < 5 && $candidates ) {
            $best = null; $best_score = -1; $best_distance = 0;
            foreach ( $candidates as $key => $candidate ) {
                $distance = INF;
                foreach ( $chosen as $selected ) { $distance = min( $distance, self::distance( $candidate['rgb'], $selected['rgb'] ) ); }
                $score = $distance * pow( $candidate['n'] / $total, .15 );
                if ( $score > $best_score ) { $best = $key; $best_score = $score; $best_distance = $distance; }
            }
            if ( $best_distance < 900 ) { break; }
            $chosen[] = $candidates[$best]; unset( $candidates[$best] );
        }
        return array_map( function ( $bin ) { return $bin['rgb']; }, $chosen );
    }
    private static function distance( $a, $b ) { return pow( $a[0] - $b[0], 2 ) + pow( $a[1] - $b[1], 2 ) + pow( $a[2] - $b[2], 2 ); }
    public static function resolve( $url ) {
        $url = esc_url_raw( $url ); $uploads = wp_upload_dir();
        $base = trailingslashit( $uploads['baseurl'] );
        $clean = strtok( $url, '?#' );
        if ( ! $clean || 0 !== strpos( $clean, $base ) ) { return 0; }
        $key = 'sm_url_' . md5( $clean ); $cached = get_transient( $key );
        if ( false !== $cached ) { return (int) $cached; }
        $id = attachment_url_to_postid( $clean );
        if ( ! $id ) { $original = preg_replace( '/-\d+x\d+(?=\.[a-zA-Z0-9]+$)/', '', $clean ); if ( $original !== $clean ) { $id = attachment_url_to_postid( $original ); } }
        set_transient( $key, (int) $id, HOUR_IN_SECONDS ); return (int) $id;
    }
    public static function is_public( $id ) {
        $post = get_post( $id ); if ( ! $post || 'attachment' !== $post->post_type ) { return false; }
        if ( $post->post_parent ) { $parent = get_post( $post->post_parent ); if ( $parent && ( ! is_post_publicly_viewable( $parent ) || ! empty( $parent->post_password ) ) ) { return false; } }
        return in_array( $post->post_status, array( 'inherit', 'publish' ), true );
    }
    public static function lookup( $request ) {
        $urls = $request->get_param( 'urls' );
        if ( ! is_array( $urls ) || count( $urls ) > 20 ) { return new \WP_Error( 'sm_invalid_urls', 'Provide up to 20 local Media Library URLs.', array( 'status' => 400 ) ); }
        $items = array();
        foreach ( $urls as $url ) {
            if ( ! is_string( $url ) || strlen( $url ) > 2048 ) { continue; }
            $id = self::resolve( $url );
            if ( $id && self::is_public( $id ) ) { $data = self::get( $id ); if ( $data ) { $items[$url] = $data; } }
        }
        return rest_ensure_response( $items );
    }
    public static function batch() {
        check_ajax_referer( 'sm_prepare_palettes', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Not allowed.' ), 403 ); }
        $offset = isset( $_POST['offset'] ) ? max( 0, absint( $_POST['offset'] ) ) : 0;
        $query = new \WP_Query( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => 'image', 'posts_per_page' => 10, 'offset' => $offset, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids' ) );
        $prepared = 0; $skipped = 0;
        foreach ( $query->posts as $id ) {
            if ( get_post_meta( $id, self::META, true ) || self::prepare( $id ) ) { $prepared++; } else { $skipped++; }
        }
        $next = $offset + count( $query->posts );
        wp_send_json_success( array( 'offset' => $next, 'total' => (int) $query->found_posts, 'prepared' => $prepared, 'skipped' => $skipped, 'done' => $next >= $query->found_posts ) );
    }
}
