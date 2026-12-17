<?php
/** Product card in all WooCommerce loops. */
defined( 'ABSPATH' ) || exit;
global $product;
if ( empty( $product ) || ! $product->is_visible() ) { return; }
echo '<li class="awn-li">';
awn_card( $product );
echo '</li>';
