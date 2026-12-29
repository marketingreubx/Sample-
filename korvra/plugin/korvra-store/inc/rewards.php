<?php
if (!defined('ABSPATH')) { exit; }

function korvra_points($uid) { return (int) get_user_meta($uid, '_korvra_points', true); }

function korvra_points_move($uid, $n, $why) {
	update_user_meta($uid, '_korvra_points', max(0, korvra_points($uid) + $n));
	$log = (array) (get_user_meta($uid, '_korvra_points_log', true) ?: []);
	array_unshift($log, ['t' => time(), 'n' => $n, 'why' => $why]);
	update_user_meta($uid, '_korvra_points_log', array_slice($log, 0, 50));
}

/** One point per currency unit of goods, when the order is completed. Taken back if it is refunded or cancelled. */
add_action('woocommerce_order_status_completed', function ($oid) {
	$o = wc_get_order($oid);
	if (!$o || !$o->get_customer_id() || $o->get_meta('_korvra_points')) { return; }
	$n = (int) floor(max(0, $o->get_total() - $o->get_shipping_total() - $o->get_total_tax() - $o->get_total_refunded()));
	if ($n < 1) { return; }
	$o->update_meta_data('_korvra_points', $n); $o->save();
	korvra_points_move($o->get_customer_id(), $n, 'Order #' . $o->get_order_number());
});
$korvra_reverse = function ($oid) {
	$o = wc_get_order($oid);
	$n = $o ? (int) $o->get_meta('_korvra_points') : 0;
	if ($n < 1) { return; }
	$o->delete_meta_data('_korvra_points'); $o->save();
	korvra_points_move($o->get_customer_id(), -$n, 'Order #' . $o->get_order_number() . ' returned');
};
add_action('woocommerce_order_status_refunded', $korvra_reverse);
add_action('woocommerce_order_status_cancelled', $korvra_reverse);

/** Turn a block of points into a single-use code tied to the customer's email. */
add_action('template_redirect', function () {
	if (($_POST['korvra_do'] ?? '') !== 'redeem' || !is_user_logged_in()) { return; }
	check_admin_referer('korvra_redeem');
	$u = wp_get_current_user(); $need = (int) korvra_opt('points_block');
	if (korvra_points($u->ID) < $need) { wc_add_notice('You need ' . $need . ' points to redeem.', 'error'); }
	else {
		korvra_points_move($u->ID, -$need, 'Redeemed');
		$c = new WC_Coupon();
		$c->set_code('kr-' . strtolower(wp_generate_password(8, false)));
		$c->set_discount_type('fixed_cart'); $c->set_amount((float) korvra_opt('points_value'));
		$c->set_usage_limit(1); $c->set_email_restrictions([$u->user_email]);
		$c->set_date_expires(strtotime('+6 months')); $c->save();
		add_user_meta($u->ID, '_korvra_codes', $c->get_id());
		wc_add_notice('Your code is ' . strtoupper($c->get_code()) . '. It is saved below.');
	}
	wp_safe_redirect(wc_get_account_endpoint_url('rewards')); exit;
});
