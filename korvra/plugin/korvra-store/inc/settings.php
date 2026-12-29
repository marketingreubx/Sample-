<?php
if (!defined('ABSPATH')) { exit; }

add_action('admin_menu', fn() => add_submenu_page('woocommerce', 'Korvra settings', 'Korvra settings', 'korvra_manage', 'korvra-settings', function () {
	$f = ['free_ship' => 'Free delivery from ($)', 'gift_at' => 'Free gift from ($)', 'gift_id' => 'Gift product ID (0 turns it off)', 'pair_pct' => 'Set discount (%)', 'bump_id' => 'Checkout add-on product ID (0 turns it off)', 'bump_price' => 'Checkout add-on price ($)', 'points_block' => 'Points per reward', 'points_value' => 'Reward value ($)', 'return_days' => 'Return window (days)'];
	if (isset($_POST['korvra'])) {
		check_admin_referer('korvra_settings');
		$n = [];
		foreach ($f as $k => $l) { $n[$k] = max(0, (float) ($_POST['korvra'][$k] ?? 0)); }
		$n['pair_pct'] = min(90, $n['pair_pct']); $n['points_block'] = max(1, $n['points_block']);
		update_option('korvra_rules', $n);
		echo '<div class="notice notice-success"><p>Saved. If you changed the free delivery amount, set the same amount in WooCommerce > Settings > Shipping.</p></div>';
	}
	echo '<div class="wrap"><h1>Korvra settings</h1><form method="post">'; wp_nonce_field('korvra_settings'); echo '<table class="form-table">';
	foreach ($f as $k => $l) { printf('<tr><th><label for="k-%1$s">%2$s</label></th><td><input id="k-%1$s" name="korvra[%1$s]" type="number" step="0.01" min="0" value="%3$s"></td></tr>', esc_attr($k), esc_html($l), esc_attr(korvra_opt($k))); }
	echo '</table>'; submit_button(); echo '</form></div>';
}), 99);
