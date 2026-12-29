<?php
if (!defined('ABSPATH')) { exit; }

/** Which half of an outfit a product is: top, bottom or ''. Read from the shop categories. */
function korvra_half($product_id) {
	$p = wc_get_product($product_id);
	if (!$p) { return ''; }
	$id = $p->get_parent_id() ?: $p->get_id();
	if (has_term(['sports-bras', 'tanks'], 'product_cat', $id)) { return 'top'; }
	if (has_term(['leggings', 'shorts'], 'product_cat', $id)) { return 'bottom'; }
	return '';
}

/** Set price: each top paired with a bottom takes a percentage off that pair, dearest first. */
function korvra_pair_saving($cart) {
	$h = ['top' => [], 'bottom' => []];
	foreach ($cart->get_cart() as $i) {
		$half = korvra_half($i['product_id']);
		if (!$half || !empty($i['korvra_gift'])) { continue; }
		for ($n = 0; $n < $i['quantity']; $n++) { $h[$half][] = (float) wc_get_price_to_display($i['data']); }
	}
	rsort($h['top']); rsort($h['bottom']);
	$pairs = min(count($h['top']), count($h['bottom']));
	$sum = array_sum(array_slice($h['top'], 0, $pairs)) + array_sum(array_slice($h['bottom'], 0, $pairs));
	return ['pairs' => $pairs, 'amount' => round($sum * korvra_opt('pair_pct') / 100, 2), 'missing' => $h['top'] && !$h['bottom'] ? 'bottom' : ($h['bottom'] && !$h['top'] ? 'top' : '')];
}

add_action('woocommerce_cart_calculate_fees', function ($cart) {
	$s = korvra_pair_saving($cart);
	if ($s['amount'] > 0) { $cart->add_fee(sprintf('Set saving (%d%% off)', korvra_opt('pair_pct')), -$s['amount'], false); }
});

/** Gift and checkout add-on prices are set here, never taken from the browser. */
add_action('woocommerce_before_calculate_totals', function ($cart) {
	foreach ($cart->get_cart() as $i) {
		if (!empty($i['korvra_gift'])) { $i['data']->set_price(0); }
		elseif (!empty($i['korvra_bump'])) { $i['data']->set_price((float) korvra_opt('bump_price')); }
	}
}, 20);

/** Spend that counts toward free delivery and the gift: goods, less coupons. */
function korvra_spend() {
	$c = WC()->cart;
	return $c ? max(0, (float) $c->get_displayed_subtotal() - (float) $c->get_discount_total()) : 0;
}

add_action('woocommerce_after_calculate_totals', function ($cart) {
	static $busy = false;
	if ($busy) { return; }
	$busy = true;
	$gift = null; $goods = false;
	foreach ($cart->get_cart() as $k => $i) {
		if (!empty($i['korvra_gift'])) { $gift = $k; } else { $goods = true; }
	}
	$spend = max(0, (float) $cart->get_displayed_subtotal() - (float) $cart->get_discount_total());
	$id = (int) korvra_opt('gift_id');
	$earned = $goods && $id && $spend >= korvra_opt('gift_at');
	if ($earned && !$gift) {
		$g = wc_get_product($id);
		if ($g && $g->is_purchasable() && $g->is_in_stock()) { $cart->add_to_cart($id, 1, 0, [], ['korvra_gift' => 1]); }
	} elseif (!$earned && $gift) {
		$cart->remove_cart_item($gift);
	}
	$busy = false;
}, 50);

add_filter('woocommerce_cart_item_quantity', fn($h, $k, $i) => (!empty($i['korvra_gift']) || !empty($i['korvra_bump'])) ? '1' : $h, 10, 3);
add_filter('woocommerce_update_cart_validation', fn($ok, $k, $i, $q) => (!empty($i['korvra_gift']) || !empty($i['korvra_bump'])) && $q > 1 ? false : $ok, 10, 4);
add_filter('woocommerce_cart_item_remove_link', function ($h, $k) {
	$i = WC()->cart->get_cart_item($k);
	return !empty($i['korvra_gift']) ? '' : $h;
}, 10, 2);
add_filter('woocommerce_cart_item_name', fn($n, $i) => !empty($i['korvra_gift']) ? $n . ' <em class="k-tag">Free gift</em>' : (!empty($i['korvra_bump']) ? $n . ' <em class="k-tag">Checkout price</em>' : $n), 10, 2);
add_action('woocommerce_checkout_create_order_line_item', function ($item, $key, $values) {
	if (!empty($values['korvra_gift'])) { $item->add_meta_data('Free gift', 'Yes'); }
	if (!empty($values['korvra_bump'])) { $item->add_meta_data('Checkout add-on', 'Yes'); }
}, 10, 3);

/** Once delivery is free, do not also list the paid option. */
add_filter('woocommerce_package_rates', function ($rates) {
	$free = array_filter($rates, fn($r) => 'free_shipping' === $r->get_method_id());
	return $free ? $free + array_filter($rates, fn($r) => 'local_pickup' === $r->get_method_id()) : $rates;
}, 50);

/* ---------- Cart drawer ---------- */

function korvra_progress_html() {
	$spend = korvra_spend(); $ship = (float) korvra_opt('free_ship'); $gift = (float) korvra_opt('gift_at');
	$has_gift = (int) korvra_opt('gift_id') > 0;
	$top = $has_gift ? $gift : $ship;
	if ($spend < $ship) { $m = sprintf('%s away from free delivery', '<b>' . wc_price($ship - $spend) . '</b>'); }
	elseif ($has_gift && $spend < $gift) { $m = sprintf('Delivery is free. %s more adds a free steel bottle', '<b>' . wc_price($gift - $spend) . '</b>'); }
	else { $m = $has_gift ? 'Free delivery and a free steel bottle are yours' : 'Delivery is free'; }
	$h = '<div class="k-prog"><p>' . $m . '</p><div class="k-prog__bar"><i style="transform:scaleX(' . round(min(1, $spend / max(1, $top)), 3) . ')"></i>';
	if ($has_gift) { $h .= '<span class="' . ($spend >= $ship ? 'on' : '') . '" style="left:' . round($ship / $top * 100) . '%"></span>'; }
	return $h . '<span class="' . ($spend >= $top ? 'on' : '') . '" style="left:100%"></span></div></div>';
}

/** Suggestions: complete the outfit first, then hand-picked cross-sells, then accessories. */
function korvra_suggestions($limit = 3) {
	$in = []; $ids = [];
	foreach (WC()->cart->get_cart() as $i) {
		$in[] = $i['product_id'];
		if ($p = wc_get_product($i['product_id'])) { $ids = array_merge($ids, $p->get_upsell_ids(), $p->get_cross_sell_ids()); }
	}
	if (count(array_diff($ids, $in)) < $limit) { $ids = array_merge($ids, wc_get_products(['category' => ['accessories'], 'limit' => 6, 'return' => 'ids', 'stock_status' => 'instock'])); }
	$miss = korvra_pair_saving(WC()->cart)['missing'];
	$ids = array_values(array_unique(array_diff($ids, $in)));
	if ($miss) { usort($ids, fn($a, $b) => (korvra_half($b) === $miss) <=> (korvra_half($a) === $miss)); }
	$out = [];
	foreach ($ids as $id) {
		$p = wc_get_product($id);
		if ($p && $p->is_visible() && $p->is_in_stock()) { $out[] = $p; }
		if (count($out) >= $limit) { break; }
	}
	return $out;
}

/** Sizes of a variable product as [variation id, label, in stock]. */
function korvra_sizes($p) {
	if (!$p->is_type('variable')) { return []; }
	$o = [];
	foreach ($p->get_children() as $vid) {
		$v = wc_get_product($vid);
		if (!$v || 'publish' !== $v->get_status()) { continue; }
		$t = get_term_by('slug', $v->get_attribute('pa_size') ? $v->get_attributes()['pa_size'] : '', 'pa_size');
		$o[] = ['id' => $vid, 'label' => $t ? $t->name : $v->get_attribute('pa_size'), 'stock' => $v->is_in_stock(), 'qty' => $v->get_stock_quantity(), 'order' => $t ? (int) get_term_meta($t->term_id, 'order', true) : 0];
	}
	usort($o, fn($a, $b) => $a['order'] <=> $b['order']);
	return $o;
}

function korvra_drawer_html() {
	$cart = WC()->cart; $cart->calculate_totals();
	ob_start();
	if ($cart->is_empty()) { ?>
		<div class="k-empty"><h3>Your bag is empty</h3><p>Start with a set. A top and bottom together take <?php echo (int) korvra_opt('pair_pct'); ?>% off the pair.</p>
		<a class="btn" href="<?php echo esc_url(home_url('/build-a-set/')); ?>">Build a set</a><a class="link" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">See everything</a></div>
	<?php return ob_get_clean(); }
	$pair = korvra_pair_saving($cart);
	echo korvra_progress_html(); // phpcs:ignore -- built above from escaped parts
	echo '<div class="k-lines">';
	foreach ($cart->get_cart() as $k => $i) {
		$p = $i['data']; $lock = !empty($i['korvra_gift']) || !empty($i['korvra_bump']); ?>
		<div class="k-line" data-key="<?php echo esc_attr($k); ?>">
			<a href="<?php echo esc_url($p->get_permalink()); ?>"><?php echo $p->get_image('woocommerce_thumbnail'); // phpcs:ignore ?></a>
			<div><a class="k-line__n" href="<?php echo esc_url($p->get_permalink()); ?>"><?php echo esc_html(get_the_title($i['product_id'])); ?></a>
			<?php if ($p->is_type('variation')) { echo '<small>Size ' . esc_html(strtoupper($p->get_attribute('pa_size'))) . '</small>'; } ?>
			<?php if (!empty($i['korvra_gift'])) { echo '<small class="k-tag">Free gift</small>'; } elseif ($lock) { echo '<small class="k-tag">Checkout price</small>'; } else { ?>
				<div class="k-qty"><button type="button" data-q="-1" aria-label="One fewer">&minus;</button><span><?php echo (int) $i['quantity']; ?></span><button type="button" data-q="1" aria-label="One more">+</button></div>
			<?php } ?></div>
			<div class="k-line__p"><?php echo !empty($i['korvra_gift']) ? 'Free' : $cart->get_product_subtotal($p, $i['quantity']); // phpcs:ignore ?>
			<?php if (empty($i['korvra_gift'])) { ?><button type="button" class="link" data-remove>Remove</button><?php } ?></div>
		</div>
	<?php }
	echo '</div>';
	if ($pair['missing']) {
		printf('<p class="k-nudge">Add a %s and take <b>%d%% off both</b>.</p>', 'top' === $pair['missing'] ? 'sports bra or tank' : 'pair of leggings or shorts', (int) korvra_opt('pair_pct'));
	}
	$sug = korvra_suggestions();
	if ($sug) {
		echo '<div class="k-sug"><h4>' . ($pair['missing'] ? 'Finish the set' : 'Goes with your bag') . '</h4>';
		foreach ($sug as $p) {
			$sizes = array_filter(korvra_sizes($p), fn($s) => $s['stock']);
			echo '<form class="k-sug__i" data-quick><a href="' . esc_url($p->get_permalink()) . '">' . $p->get_image('woocommerce_gallery_thumbnail') . '</a><div><a href="' . esc_url($p->get_permalink()) . '">' . esc_html($p->get_name()) . '</a><span>' . $p->get_price_html() . '</span></div>'; // phpcs:ignore
			if ($sizes) {
				echo '<select name="id" aria-label="Size" required><option value="">Size</option>';
				foreach ($sizes as $s) { printf('<option value="%d">%s</option>', (int) $s['id'], esc_html($s['label'])); }
				echo '</select>';
			} else { printf('<input type="hidden" name="id" value="%d">', (int) $p->get_id()); }
			echo '<button type="submit">Add</button></form>';
		}
		echo '</div>';
	} ?>
	<div class="k-drawer__foot">
		<?php foreach ($cart->get_fees() as $f) { printf('<p class="k-row k-row--save"><span>%s</span><span>%s</span></p>', esc_html($f->name), wp_kses_post(wc_price($f->total))); } ?>
		<?php if ($cart->get_discount_total() > 0) { printf('<p class="k-row k-row--save"><span>Code</span><span>-%s</span></p>', wp_kses_post(wc_price($cart->get_discount_total()))); } ?>
		<p class="k-row k-row--t"><span>Subtotal</span><span><?php echo wp_kses_post(wc_price(max(0, $cart->get_displayed_subtotal() - $cart->get_discount_total() + $cart->get_fee_total()))); ?></span></p>
		<?php echo korvra_cur_note(); // phpcs:ignore ?>
		<a class="btn btn--full" href="<?php echo esc_url(wc_get_checkout_url()); ?>">Go to checkout</a>
		<a class="link" href="<?php echo esc_url(wc_get_cart_url()); ?>">View bag</a>
	</div>
	<?php return ob_get_clean();
}

function korvra_send_bag($error = '') {
	WC()->cart->calculate_totals();
	$html = korvra_drawer_html();
	wc_clear_notices();
	wp_send_json(['ok' => !$error, 'error' => $error, 'html' => $html, 'count' => WC()->cart->get_cart_contents_count()]);
}

function korvra_first_notice() {
	$n = wc_get_notices('error');
	return $n ? wp_strip_all_tags(is_array($n[0]) ? $n[0]['notice'] : $n[0]) : 'That could not be added. Please try again.';
}

/** The bag is a session of the visitor's own, as with WooCommerce's own add-to-cart, so no nonce is needed to change it. */
add_action('wc_ajax_korvra_bag', fn() => korvra_send_bag());
add_action('wc_ajax_korvra_add', function () {
	$ids = array_slice(array_filter(array_map('absint', (array) ($_POST['ids'] ?? []))), 0, 6); // phpcs:ignore
	$qty = min(20, max(1, absint($_POST['qty'] ?? 1))); // phpcs:ignore
	$err = $ids ? '' : 'Choose a size first.';
	foreach ($ids as $id) {
		$p = wc_get_product($id);
		if (!$p || $p->is_type('variable')) { $err = 'Choose a size first.'; continue; }
		$parent = $p->get_parent_id();
		if (!apply_filters('woocommerce_add_to_cart_validation', true, $parent ?: $id, $qty)) { $err = korvra_first_notice(); continue; }
		$ok = $parent ? WC()->cart->add_to_cart($parent, $qty, $id, $p->get_variation_attributes()) : WC()->cart->add_to_cart($id, $qty);
		if (!$ok) { $err = korvra_first_notice(); }
	}
	korvra_send_bag($err);
});
add_action('wc_ajax_korvra_qty', function () {
	$k = sanitize_key($_POST['key'] ?? ''); $i = WC()->cart->get_cart_item($k); $err = ''; // phpcs:ignore
	if ($i && empty($i['korvra_gift'])) {
		$q = max(0, absint($_POST['qty'] ?? 0)); // phpcs:ignore
		if (!empty($i['korvra_bump'])) { $q = min(1, $q); }
		$p = $i['data'];
		if ($q > $i['quantity'] && !$p->has_enough_stock($q)) { $err = 'That is all we have in this size.'; }
		else { WC()->cart->set_quantity($k, $q); }
	}
	korvra_send_bag($err);
});

/* ---------- Checkout add-on ---------- */

function korvra_bump_key() {
	foreach (WC()->cart->get_cart() as $k => $i) { if (!empty($i['korvra_bump'])) { return $k; } }
	return '';
}
add_action('wc_ajax_korvra_bump', function () {
	$id = (int) korvra_opt('bump_id'); $k = korvra_bump_key();
	if ($k) { WC()->cart->remove_cart_item($k); }
	elseif ($id) { WC()->cart->add_to_cart($id, 1, 0, [], ['korvra_bump' => 1]); }
	wc_clear_notices();
	wp_send_json(['ok' => true]);
});
add_action('woocommerce_review_order_before_payment', function () {
	$p = wc_get_product((int) korvra_opt('bump_id'));
	if (!$p || !$p->is_in_stock()) { return; }
	$on = (bool) korvra_bump_key();
	foreach (WC()->cart->get_cart() as $i) { if ($i['product_id'] === $p->get_id() && empty($i['korvra_bump'])) { return; } }
	printf('<label class="k-bump"><input type="checkbox" id="korvra-bump" %s>%s<span><b>Add the %s for %s</b><small>Usually %s. This price is only here at checkout.</small></span></label>',
		checked($on, true, false), $p->get_image('woocommerce_gallery_thumbnail'), esc_html($p->get_name()), wp_kses_post(wc_price(korvra_opt('bump_price'))), wp_kses_post(wc_price($p->get_price()))); // phpcs:ignore
});
