<?php
if (!defined('ABSPATH')) { exit; }

add_filter('woocommerce_get_query_vars', fn($v) => $v + ['wishlist' => 'wishlist', 'rewards' => 'rewards', 'returns' => 'returns']);
add_filter('woocommerce_account_menu_items', fn() => ['dashboard' => 'Overview', 'orders' => 'Orders', 'returns' => 'Returns', 'wishlist' => 'Saved items', 'rewards' => 'Rewards', 'edit-address' => 'Addresses', 'edit-account' => 'Details and sizes', 'customer-logout' => 'Sign out']);
foreach (['wishlist' => 'Saved items', 'rewards' => 'Rewards', 'returns' => 'Returns'] as $k => $t) { add_filter("woocommerce_endpoint_{$k}_title", fn() => $t); }

add_action('woocommerce_account_wishlist_endpoint', function () {
	$w = korvra_wishlist();
	if (!$w) { echo '<div class="k-blank"><h3>Nothing saved yet</h3><p>Tap the heart on any product to keep it here.</p><a class="btn" href="' . esc_url(wc_get_page_permalink('shop')) . '">Browse the shop</a></div>'; return; }
	$q = new WP_Query(['post_type' => 'product', 'post__in' => $w, 'orderby' => 'post__in', 'posts_per_page' => 48]);
	woocommerce_product_loop_start();
	while ($q->have_posts()) { $q->the_post(); wc_get_template_part('content', 'product'); }
	woocommerce_product_loop_end(); wp_reset_postdata();
});

add_action('woocommerce_account_rewards_endpoint', function () {
	$u = get_current_user_id(); $n = korvra_points($u); $need = (int) korvra_opt('points_block'); ?>
	<div class="k-points"><div><strong><?php echo esc_html(number_format_i18n($n)); ?></strong><span>points</span></div>
	<div><p>You earn one point for every US$1 spent, added when your order is completed. Every <?php echo (int) $need; ?> points is worth <?php echo wp_kses_post(wc_price(korvra_opt('points_value'))); ?>.</p>
	<form method="post"><?php wp_nonce_field('korvra_redeem'); ?><input type="hidden" name="korvra_do" value="redeem"><button class="btn" <?php disabled($n < $need); ?>>Redeem <?php echo (int) $need; ?> points</button></form></div></div>
	<?php
	$codes = [];
	foreach (get_user_meta($u, '_korvra_codes') as $id) { $c = new WC_Coupon((int) $id); if ($c->get_code() && $c->get_usage_count() < 1) { $codes[] = $c; } }
	if ($codes) { echo '<h3>Codes ready to use</h3><ul class="k-list">'; foreach ($codes as $c) { printf('<li><code>%s</code><span>%s off</span></li>', esc_html(strtoupper($c->get_code())), wp_kses_post(wc_price($c->get_amount()))); } echo '</ul>'; }
	$log = array_filter((array) (get_user_meta($u, '_korvra_points_log', true) ?: []));
	if ($log) { echo '<h3>History</h3><ul class="k-list">'; foreach ($log as $l) { printf('<li><span>%s</span><span>%s</span><b>%+d</b></li>', esc_html(wp_date('j M Y', $l['t'])), esc_html($l['why']), (int) $l['n']); } echo '</ul>'; }
});

/** Orders the customer can still send back. */
function korvra_returnable($u) {
	$out = [];
	foreach (wc_get_orders(['customer_id' => $u, 'status' => ['completed'], 'limit' => 20]) as $o) {
		$d = $o->get_date_completed();
		if ($d && $d->getTimestamp() > time() - korvra_opt('return_days') * DAY_IN_SECONDS) { $out[$o->get_id()] = $o; }
	}
	return $out;
}
add_action('woocommerce_account_returns_endpoint', function () {
	$u = get_current_user_id(); $orders = korvra_returnable($u);
	$mine = get_posts(['post_type' => 'korvra_return', 'post_status' => 'private', 'author' => $u, 'numberposts' => 20]);
	if ($orders) { ?>
		<form class="k-form" method="post"><?php wp_nonce_field('korvra_return'); ?><input type="hidden" name="korvra_do" value="return">
		<p class="wide"><label for="kr-i">Which item?</label><select id="kr-i" name="item" required><option value="">Choose an item</option>
		<?php foreach ($orders as $o) { foreach ($o->get_items() as $iid => $it) { if ($it->get_total() > 0) { printf('<option value="%d:%d">Order #%s, %s</option>', (int) $o->get_id(), (int) $iid, esc_html($o->get_order_number()), esc_html(wp_strip_all_tags($it->get_name()))); } } } ?></select></p>
		<p><label for="kr-w">What would you like?</label><select id="kr-w" name="want"><option>Exchange for another size</option><option>Store credit</option><option>Refund</option></select></p>
		<p><label for="kr-r">Reason</label><select id="kr-r" name="reason"><option>Too small</option><option>Too big</option><option>Not enough support</option><option>Not what I expected</option><option>Faulty</option></select></p>
		<p class="wide"><label for="kr-n">Anything we should know? (for exchanges, tell us the size you want)</label><textarea id="kr-n" name="note" rows="4"></textarea></p>
		<p class="wide"><button class="btn">Request return</button></p></form>
	<?php } else { echo '<div class="k-blank"><h3>Nothing to return right now</h3><p>Completed orders show here for ' . (int) korvra_opt('return_days') . ' days.</p></div>'; }
	if ($mine) { echo '<h3>Your requests</h3><ul class="k-list">'; foreach ($mine as $r) { printf('<li><span>%s</span><span>%s</span><b class="k-st k-st--%s">%s</b></li>', esc_html(get_the_date('j M Y', $r)), esc_html($r->post_title), esc_attr($r->_k_state), esc_html(ucfirst($r->_k_state))); } echo '</ul>'; }
});
add_action('template_redirect', function () {
	if (($_POST['korvra_do'] ?? '') !== 'return' || !is_user_logged_in()) { return; }
	check_admin_referer('korvra_return');
	$u = get_current_user_id();
	[$oid, $iid] = array_map('absint', explode(':', sanitize_text_field(wp_unslash($_POST['item'] ?? '')) . ':0'));
	$o = korvra_returnable($u)[$oid] ?? null; $it = $o ? $o->get_item($iid) : null;
	if (!$it) { wc_add_notice('Choose an item from a recent order.', 'error'); }
	elseif (get_posts(['post_type' => 'korvra_return', 'post_status' => 'private', 'author' => $u, 'meta_key' => '_k_item', 'meta_value' => $iid, 'fields' => 'ids'])) { wc_add_notice('You already have a request for that item.', 'error'); }
	else {
		$f = fn($k) => sanitize_textarea_field(wp_unslash($_POST[$k] ?? ''));
		$title = 'Order #' . $o->get_order_number() . ', ' . wp_strip_all_tags($it->get_name());
		$id = wp_insert_post(['post_type' => 'korvra_return', 'post_status' => 'private', 'post_author' => $u, 'post_title' => wp_slash($title), 'post_content' => wp_slash($f('note'))]);
		foreach (['item' => $iid, 'order' => $oid, 'want' => $f('want'), 'reason' => $f('reason'), 'state' => 'requested'] as $k => $v) { update_post_meta($id, "_k_$k", wp_slash($v)); }
		$o->add_order_note('Return requested: ' . $title . ' (' . $f('want') . ', ' . $f('reason') . ')');
		korvra_notify('Return requested', $title . "\n" . $f('want') . "\n" . $f('reason') . "\n\n" . $f('note'));
		wc_add_notice('Request received. We will email you the next step.');
	}
	wp_safe_redirect(wc_get_account_endpoint_url('returns')); exit;
});

/* Saved sizes: preselected on product pages. */
add_action('woocommerce_edit_account_form', function () {
	$u = get_current_user_id(); echo '<fieldset><legend>Your sizes</legend><p class="form-hint">We preselect these when you shop.</p>';
	foreach (['top' => 'Tops', 'bottom' => 'Bottoms'] as $k => $l) {
		$v = get_user_meta($u, "_korvra_size_$k", true);
		echo '<p class="form-row form-row-' . ('top' === $k ? 'first' : 'last') . '"><label for="ks-' . esc_attr($k) . '">' . esc_html($l) . '</label><select id="ks-' . esc_attr($k) . '" name="korvra_size_' . esc_attr($k) . '"><option value="">Not set</option>';
		foreach (array_keys(korvra_size_table()) as $s) { printf('<option %s>%s</option>', selected($v, $s, false), esc_html($s)); }
		echo '</select></p>';
	}
	echo '<div class="clear"></div></fieldset>';
});
add_action('woocommerce_save_account_details', function ($u) {
	foreach (['top', 'bottom'] as $k) {
		$v = strtoupper(sanitize_text_field(wp_unslash($_POST["korvra_size_$k"] ?? ''))); // phpcs:ignore -- WooCommerce checked the nonce
		if ('' === $v || isset(korvra_size_table()[$v])) { update_user_meta($u, "_korvra_size_$k", $v); }
	}
});
