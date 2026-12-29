<?php
/** Product card. @version 9.4.0 */
if (!defined('ABSPATH')) { exit; }
global $product; if (!$product instanceof WC_Product || !$product->is_visible()) { return; }
$id = $product->get_id(); $url = $product->get_permalink(); $g = array_slice(array_unique(array_filter(array_merge([(int) $product->get_image_id()], array_map('intval', $product->get_gallery_image_ids())))), 0, 4); $in = $product->is_in_stock(); ?>
<li <?php wc_product_class('card', $product); ?>><div class="card__p"><a class="card__t" href="<?php echo esc_url($url); ?>" tabindex="-1" aria-hidden="true"><?php if ($g) { foreach ($g as $m) { echo wp_get_attachment_image($m, 'woocommerce_thumbnail', false, ['loading' => 'lazy']); } } else { echo wc_placeholder_img('woocommerce_thumbnail'); } // phpcs:ignore ?></a><?php echo korvra_badges($product), korvra_heart($id); // phpcs:ignore
if (count($g) > 1) { echo '<button type="button" class="card__a" data-sl="-1" aria-label="Previous photo" disabled>' . korvra_icon('left') . '</button><button type="button" class="card__a card__a--n" data-sl="1" aria-label="Next photo">' . korvra_icon('right') . '</button><span class="card__d" aria-hidden="true">' . '<i class="on"></i>' . str_repeat('<i></i>', count($g) - 1) . '</span>'; } // phpcs:ignore ?></div>
<div class="card__b"><h3><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($product->get_name()); ?></a></h3><?php echo korvra_color($product); // phpcs:ignore ?><p class="price"><?php echo wp_kses_post($product->get_price_html()); ?></p>
<?php if ($product->get_review_count()) { echo '<p class="card__r">' . wc_get_rating_html($product->get_average_rating()) . '<span>' . (int) $product->get_review_count() . '</span></p>'; } // phpcs:ignore ?>
<a class="btn btn--full card__s" href="<?php echo esc_url($url); ?>" aria-label="<?php echo esc_attr(($in ? 'Shop now: ' : 'Sold out: ') . $product->get_name()); ?>"><?php echo $in ? 'Shop now' : 'Sold out'; ?></a></div></li>
