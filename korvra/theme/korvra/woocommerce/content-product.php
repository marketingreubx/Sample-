<?php
/** Product card. @version 9.4.0 */
if (!defined('ABSPATH')) { exit; }
global $product; if (!$product instanceof WC_Product || !$product->is_visible()) { return; }
$id = $product->get_id(); $g = $product->get_gallery_image_ids(); $url = $product->get_permalink(); $sz = $product->is_type('variable') && function_exists('korvra_sizes') ? korvra_sizes($product) : []; ?>
<li <?php wc_product_class('card', $product); ?>><div class="card__p"><a href="<?php echo esc_url($url); ?>" tabindex="-1" aria-hidden="true"><?php echo $product->get_image('woocommerce_thumbnail'); if ($g) { echo wp_get_attachment_image($g[0], 'woocommerce_thumbnail', false, ['class' => 'alt', 'loading' => 'lazy', 'alt' => '']); } // phpcs:ignore ?></a><?php echo korvra_badges($product), korvra_heart($id); // phpcs:ignore
if ($sz) { echo '<div class="card__q" role="group" aria-label="Quick add a size">'; foreach ($sz as $s) { printf('<button type="button" data-add="%d" %s aria-label="%s">%s</button>', (int) $s['id'], $s['stock'] ? '' : 'disabled', esc_attr($s['stock'] ? 'Add size ' . $s['label'] : 'Size ' . $s['label'] . ' sold out'), esc_html($s['label'])); } echo '</div>'; } ?></div>
<div class="card__b"><h3><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($product->get_name()); ?></a></h3><span class="price"><?php echo wp_kses_post($product->get_price_html()); ?></span><p class="card__m"><?php echo korvra_color($product); // phpcs:ignore ?></p>
<a class="card__s" href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr(($product->is_in_stock() ? 'Shop now: ' : 'Sold out: ') . $product->get_name()); ?>"><span><?php echo $product->is_in_stock() ? 'Shop now' : 'Sold out'; ?></span><?php echo korvra_icon('right'); // phpcs:ignore ?></a></div></li>
