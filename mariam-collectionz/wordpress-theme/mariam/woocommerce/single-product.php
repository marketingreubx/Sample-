<?php defined('ABSPATH') || exit; get_header(); while (have_posts()) : the_post(); global $product; $product = wc_get_product(get_the_ID()); $id = $product->get_id();
$ids = array_values(array_filter(array_merge([$product->get_image_id()], $product->get_gallery_image_ids()))); $on = in_array($id, mc_wishlist(), true); $sub = get_post_meta($id, '_mc_subtitle', true); ?>
<main class="wrap"><?php woocommerce_breadcrumb(); ?>
<div class="pd"><div class="gal"><div class="main"><?php echo $ids ? wp_get_attachment_image($ids[0], 'mc-big', false, ['id' => 'mainimg']) : ''; ?></div>
<?php if (count($ids) > 1) : ?><div class="th"><?php foreach ($ids as $i => $a) echo '<button type="button" class="' . ($i ? '' : 'on') . '" data-full="' . esc_url(wp_get_attachment_image_url($a, 'mc-big')) . '">' . wp_get_attachment_image($a, 'thumbnail') . '</button>'; ?></div><?php endif; ?></div>
<div class="info"><span class="eyebrow"><?php echo esc_html($sub); ?></span><h1><?php the_title(); ?></h1>
<?php if ($product->get_average_rating()) echo '<div class="meta"><span class="stars">' . str_repeat('★', round($product->get_average_rating())) . '</span> ' . esc_html($product->get_average_rating()) . ' (' . $product->get_review_count() . ')</div>'; ?>
<div class="price"><?php echo $product->get_price_html(); ?></div>
<div class="note">Free delivery in Nigeria over <?php echo mc_free_txt(); ?> · Your delivery fee shows at checkout</div>
<?php if ($product->is_in_stock()) : ?>
<form class="cart" method="post" enctype="multipart/form-data"><?php do_action('woocommerce_before_add_to_cart_button'); ?><div class="err" id="sizeerr"></div>
<div class="buyrow"><button type="submit" name="add-to-cart" value="<?php echo $id; ?>" class="single_add_to_cart_button">Shop now</button><button type="button" class="heartbtn heart <?php echo $on ? 'on' : ''; ?>" data-heart="<?php echo $id; ?>" aria-label="Wishlist"><?php echo mc_icon('heart'); ?></button></div>
<input type="hidden" name="quantity" value="1"></form>
<?php else : ?><p class="empty">Sold out. Call <a class="ul" href="tel:+234<?php echo ltrim(MC_PHONE, '0'); ?>"><?php echo MC_PHONE; ?></a> to be notified.</p><?php endif; ?>
<ul class="pdtrust"><li>Pay by bank transfer</li><li>Free delivery over <?php echo mc_free_txt(); ?></li><li>Hand-finished in small batches</li><li><a class="ul" href="<?php echo esc_url(home_url('/size-guide/')); ?>">Size guide</a> · <a class="ul" href="<?php echo esc_url(home_url('/contact/')); ?>">Need help?</a></li></ul>
<?php if ($d = $product->get_description()) : ?><details class="acc" open><summary>Description</summary><div class="in"><?php echo wp_kses_post(wpautop($d)); ?></div></details><?php endif; ?>
<details class="acc"><summary>Shipping &amp; returns</summary><div class="in"><div class="ship4"><div><small>South West, North &amp; Middle Belt</small><b>₦5,000</b></div><div><small>South East &amp; South South</small><b>₦8,000</b></div><div><small>Abuja</small><b>Pickup or ₦4,000 home delivery</b></div><div><small>UK &amp; US</small><b>Priced by weight at checkout</b></div><div><small>Free delivery</small><b>Orders over <?php echo mc_free_txt(); ?></b></div><div><small>Questions</small><b><?php echo MC_PHONE; ?></b></div></div></div></details>
</div></div>
<?php if (comments_open()) : ?><section id="reviews" style="padding-top:1rem"><?php comments_template(); ?></section><?php endif; ?>
<?php $rel = array_filter(array_map('wc_get_product', wc_get_related_products($id, 4))); if ($rel) : ?><section style="padding-top:0"><div class="sh"><h2>You might also like</h2></div><div class="grid"><?php foreach ($rel as $r) echo mc_card($r); ?></div></section><?php endif; ?>
</main><?php endwhile; get_footer(); ?>
