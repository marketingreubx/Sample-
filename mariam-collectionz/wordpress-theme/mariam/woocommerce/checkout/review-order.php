<?php
/**
 * Mariam Collectionzz order summary (v48), based on WooCommerce review-order.php 11.2.2
 * @version 11.2.2
 */
defined('ABSPATH') || exit;
?>
<div class="shop_table woocommerce-checkout-review-order-table mc-rev">
	<ul class="mc-items">
		<?php
		do_action('woocommerce_review_order_before_cart_contents');
		foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
			$_product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
			$visible  = apply_filters('woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key);
			if (!($_product instanceof WC_Product) || !$_product->exists() || $cart_item['quantity'] <= 0 || !$visible) continue;
			$name = apply_filters('woocommerce_cart_item_name', WC()->cart->get_item_product_name($cart_item, $_product), $cart_item, $cart_item_key);
			$size = $cart_item['mc_size'] ?? '';
			$qty  = (int) $cart_item['quantity'];
			?>
			<li class="mc-item <?php echo esc_attr(apply_filters('woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key)); ?>">
				<span class="mc-ithumb"><?php echo $_product->get_image('woocommerce_thumbnail'); // phpcs:ignore ?><?php if ($qty > 1) echo '<b>' . $qty . '</b>'; ?></span>
				<span class="mc-iinfo">
					<strong><?php echo wp_kses_post($name); ?></strong>
					<small><?php echo $size ? 'Size ' . esc_html($size) . ' · ' : ''; ?>Qty <?php echo $qty; ?></small>
					<a class="mc-irm" href="<?php echo esc_url(wc_get_cart_remove_url($cart_item_key)); ?>">Remove</a>
				</span>
				<span class="mc-iprice"><?php echo apply_filters('woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal($_product, $qty), $cart_item, $cart_item_key); // phpcs:ignore ?></span>
			</li>
			<?php
		}
		do_action('woocommerce_review_order_after_cart_contents');
		?>
	</ul>
	<table class="mc-tot">
		<tbody>
		<tr class="cart-subtotal"><th>Subtotal</th><td><?php wc_cart_totals_subtotal_html(); ?></td></tr>
		<?php foreach (WC()->cart->get_coupons() as $code => $coupon) : ?>
			<tr class="cart-discount coupon-<?php echo esc_attr(sanitize_title($code)); ?>"><th><?php wc_cart_totals_coupon_label($coupon); ?></th><td><?php wc_cart_totals_coupon_html($coupon); ?></td></tr>
		<?php endforeach; ?>
		<?php if (WC()->cart->needs_shipping() && WC()->cart->show_shipping()) : ?>
			<?php do_action('woocommerce_review_order_before_shipping'); ?>
			<?php wc_cart_totals_shipping_html(); ?>
			<?php do_action('woocommerce_review_order_after_shipping'); ?>
		<?php endif; ?>
		<?php foreach (WC()->cart->get_fees() as $fee) : ?>
			<tr class="fee"><th><?php echo esc_html($fee->name); ?></th><td><?php wc_cart_totals_fee_html($fee); ?></td></tr>
		<?php endforeach; ?>
		<?php if (wc_tax_enabled() && !WC()->cart->display_prices_including_tax()) : ?>
			<tr class="tax-total"><th><?php echo esc_html(WC()->countries->tax_or_vat()); ?></th><td><?php wc_cart_totals_taxes_total_html(); ?></td></tr>
		<?php endif; ?>
		<?php do_action('woocommerce_review_order_before_order_total'); ?>
		<tr class="order-total"><th>Total</th><td><?php wc_cart_totals_order_total_html(); ?></td></tr>
		<?php do_action('woocommerce_review_order_after_order_total'); ?>
		</tbody>
	</table>
</div>
