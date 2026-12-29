<?php
/**
 * Plugin Name: Korvra Store
 * Description: Set pricing, free gift, order add-on, rewards, wishlist, returns, contact inbox and the staff dashboard for the Korvra shop.
 * Version: 1.1.1
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 * Text Domain: korvra
 */
if (!defined('ABSPATH')) { exit; }

define('KORVRA_VER', '1.1.0');
define('KORVRA_DIR', plugin_dir_path(__FILE__));

add_action('before_woocommerce_init', function () {
	if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
	}
});

/** Store rules. Edited under WooCommerce > Korvra settings. */
function korvra_opt($key) {
	$d = [
		'free_ship' => 100, 'gift_at' => 160, 'gift_id' => 0, 'pair_pct' => 15,
		'bump_id' => 0, 'bump_price' => 12, 'points_block' => 100, 'points_value' => 5, 'return_days' => 30,
	];
	$o = wp_parse_args((array) get_option('korvra_rules', []), $d);
	return $o[$key] ?? null;
}

function korvra_install() {
	add_role('korvra_staff', 'Store staff', ['read' => true, 'korvra_staff' => true]);
	foreach (['administrator', 'shop_manager'] as $r) {
		$role = get_role($r);
		if ($role) { $role->add_cap('korvra_staff'); $role->add_cap('korvra_manage'); }
	}
	korvra_register();
	flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'korvra_install');

/** Non-public record types: customer messages, return requests, newsletter sign-ups. */
function korvra_register() {
	$caps = array_fill_keys(['edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'create_posts'], 'korvra_manage');
	foreach (['korvra_message' => 'Messages', 'korvra_return' => 'Returns', 'korvra_subscriber' => 'Subscribers'] as $t => $l) {
		register_post_type($t, [
			'label' => $l, 'public' => false, 'show_ui' => true, 'show_in_menu' => 'woocommerce', 'show_in_rest' => false,
			'supports' => ['title', 'editor', 'custom-fields'], 'capabilities' => $caps, 'map_meta_cap' => false,
		]);
	}
	foreach (['wishlist', 'rewards', 'returns'] as $e) { add_rewrite_endpoint($e, EP_ROOT | EP_PAGES); }
}
add_action('init', 'korvra_register');

add_action('plugins_loaded', function () {
	if (!class_exists('WooCommerce')) { return; }
	foreach (['currency', 'cart', 'sets', 'rewards', 'forms', 'account', 'staff', 'settings'] as $f) { require KORVRA_DIR . "inc/$f.php"; }
});
