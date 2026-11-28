<?php
/**
 * Plugin Name: IR Hero Preload
 * Description: Loads each page's banner photo first (preload, high priority) so the hero never appears blank.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'wp_head', function () {
	if ( ! is_page() ) { return; }
	$map = [ 2561 => 2588, 2573 => 2677, 2580 => 2678, 2551 => 2679, 2548 => 2661, 2618 => 2591, 812 => 2595, 3019 => 2677, 3020 => 2677, 3037 => 2713, 3038 => 2713 ];
	$id = (int) get_queried_object_id();
	if ( empty( $map[ $id ] ) ) { return; }
	$u = wp_get_attachment_image_url( $map[ $id ], 'full' );
	if ( $u ) { echo '<link rel="preload" as="image" href="' . esc_url( $u ) . '" fetchpriority="high">' . "\n"; }
}, 1 );
