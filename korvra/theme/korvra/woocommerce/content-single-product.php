<?php
/** Product page. @version 3.6.0 */
if (!defined('ABSPATH')) { exit; }
global $product; $id = $product->get_id(); $sizes = korvra_sizes($product); $half = korvra_half($id);
$pref = $half && is_user_logged_in() ? get_user_meta(get_current_user_id(), "_korvra_size_$half", true) : '';
$imgs = array_filter(array_merge([$product->get_image_id()], $product->get_gallery_image_ids()));
$cats = wc_get_product_terms($id, 'product_cat', ['orderby' => 'parent', 'order' => 'DESC']); $sup = [1 => 'Light', 2 => 'Medium', 3 => 'High'][(int) $product->get_meta('_korvra_support')] ?? '';
$ups = array_values(array_filter(array_map('wc_get_product', $product->get_upsell_ids()), fn($p) => $p && $p->is_visible() && $p->is_in_stock()));
$mate = null; foreach ($ups as $u) { if ($half && korvra_half($u->get_id()) === ('top' === $half ? 'bottom' : 'top')) { $mate = $u; break; } } ?>
<main id="main"><?php $b = $cats ? (korvra_cats()[$cats[0]->slug] ?? null) : null; korvra_banner($cats ? $cats[0]->name : 'Shop', '', $b[1] ?? 'shop', ['slim' => 1, 'tag' => 'p', 'over' => '<nav class="crumb" aria-label="Breadcrumb"><a href="' . esc_url(home_url('/')) . '">Home</a> / <a href="' . esc_url(wc_get_page_permalink('shop')) . '">Shop</a>' . ($cats ? ' / <a href="' . esc_url(get_term_link($cats[0])) . '">' . esc_html($cats[0]->name) . '</a>' : '') . '</nav>']); ?><div class="wrap pdp-w"><div class="notices"><?php woocommerce_output_all_notices(); ?></div>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class('pdp', $product); ?>>
<div class="pdp__g"><?php foreach ($imgs as $i => $m) { echo '<a href="' . esc_url(wp_get_attachment_image_url($m, 'full')) . '" data-zoom>' . wp_get_attachment_image($m, 'woocommerce_single', false, $i ? ['loading' => 'lazy'] : ['fetchpriority' => 'high', 'loading' => 'eager']) . '</a>'; } echo korvra_badges($product); // phpcs:ignore ?></div>
<div class="pdp__i"><div class="pdp__s"><h1><?php the_title(); ?></h1><p class="pdp__p price"><?php echo wp_kses_post($product->get_price_html()); ?></p>
<?php if ($product->get_review_count()) { echo '<a class="pdp__r" href="#reviews">' . wc_get_rating_html($product->get_average_rating()) . '<span>' . (int) $product->get_review_count() . ' reviews</span></a>'; } // phpcs:ignore ?>
<p class="pdp__d"><?php echo esc_html(wp_strip_all_tags($product->get_short_description())); ?></p>
<p class="pdp__c"><?php echo korvra_color($product); if ($sup) { echo '<span>' . esc_html($sup) . ' support</span>'; } // phpcs:ignore ?></p>
<form class="buy" method="post" data-buy action="<?php echo esc_url($product->get_permalink()); ?>"><input type="hidden" name="add-to-cart" value="<?php echo (int) $id; ?>">
<?php if ($sizes) { ?><fieldset><legend>Size <button type="button" class="link" data-open="sizes">Find my size</button></legend><div class="chips chips--l"><?php foreach ($sizes as $s) { printf('<label><input type="radio" name="variation_id" value="%d" required %s %s data-qty="%s"><span>%s</span></label>', (int) $s['id'], $s['stock'] ? '' : 'disabled', checked($s['stock'] && $pref === $s['label'], true, false), esc_attr((string) $s['qty']), esc_html($s['label'])); } ?></div><p class="buy__n" role="status"></p></fieldset><?php } ?>
<div class="buy__b"><button class="btn btn--full" <?php disabled(!$product->is_in_stock()); ?>><?php echo $product->is_in_stock() ? 'Shop now' : 'Sold out'; ?></button><?php echo korvra_heart($id); // phpcs:ignore ?></div><p class="k-form__msg" role="status"></p></form>
<ul class="pdp__f"><li>Free delivery from <?php echo wp_kses_post(wc_price(korvra_opt('free_ship'), ['decimals' => 0])); ?></li><li><?php echo (int) korvra_opt('return_days'); ?> days to return or swap sizes</li></ul>
<?php if ($mate) { 'top' === $half ? korvra_pair_box($product, $mate) : korvra_pair_box($mate, $product); } ?>
<div class="acc"><details open><summary>Details</summary><p><?php echo wp_kses_post($product->get_description()); ?></p></details>
<details><summary>Good for</summary><p><?php $tg = array_intersect_key(korvra_activities(), array_flip(wp_list_pluck(wc_get_product_terms($id, 'product_tag'), 'slug'))); echo esc_html($tg ? implode(', ', $tg) : 'Rest days and everything between.'); ?></p></details>
<details><summary>Delivery and returns</summary><p>US delivery is <?php echo wp_kses_post(wc_price(6.95)); ?>, or free from <?php echo wp_kses_post(wc_price(korvra_opt('free_ship'), ['decimals' => 0])); ?>. Send items back unworn within <?php echo (int) korvra_opt('return_days'); ?> days. <a href="<?php echo esc_url(home_url('/shipping-returns/')); ?>">Read more</a></p></details></div></div></div></div>
<?php if ($ups) { echo '<section class="sec"><h2 class="h">Wear it with</h2>'; korvra_loop(array_slice($ups, 0, 4)); echo '</section>'; } ?>
<section class="sec revw"><?php comments_template(); ?></section>
<div class="stick" data-stick><?php echo $product->get_image('woocommerce_gallery_thumbnail'); // phpcs:ignore ?><div><b><?php the_title(); ?></b><span><?php echo wp_kses_post($product->get_price_html()); ?></span></div><button type="button" class="btn">Shop now</button></div></div></main>
<div class="modal" id="sizes" role="dialog" aria-modal="true" aria-label="Find my size" inert><div><header><h2>Find my size</h2><button type="button" class="ib" data-close aria-label="Close"><?php echo korvra_icon('x'); // phpcs:ignore ?></button></header><?php echo do_shortcode('[korvra_size_finder]'); ?></div></div>
