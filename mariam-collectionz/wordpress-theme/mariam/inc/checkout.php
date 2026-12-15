<?php
/* v48 simple checkout: only what is needed to deliver, item card, no notice pile-up */
if (!defined('ABSPATH')) exit;

add_filter('woocommerce_default_address_fields', function ($f) {
    unset($f['company'], $f['address_2']);
    foreach (['first_name' => 10, 'last_name' => 20, 'phone' => 30, 'country' => 50, 'state' => 60, 'city' => 70, 'address_1' => 80, 'postcode' => 90] as $k => $p) if (isset($f[$k])) $f[$k]['priority'] = $p;
    if (isset($f['address_1'])) { $f['address_1']['label'] = 'Delivery address'; $f['address_1']['placeholder'] = 'House number, street and area'; }
    if (isset($f['city'])) $f['city']['label'] = 'Town / City';
    return $f;
}, 20);

add_filter('woocommerce_get_country_locale', function ($l) {
    $l['NG']['postcode'] = ['required' => false, 'hidden' => true];
    return $l;
}, 20);

add_filter('woocommerce_checkout_fields', function ($f) {
    unset($f['billing']['billing_company'], $f['billing']['billing_address_2'], $f['order']['order_comments']);
    if (isset($f['billing']['billing_phone'])) $f['billing']['billing_phone'] = array_merge($f['billing']['billing_phone'], ['priority' => 30, 'class' => ['form-row-first'], 'placeholder' => 'For delivery updates']);
    if (isset($f['billing']['billing_email'])) $f['billing']['billing_email'] = array_merge($f['billing']['billing_email'], ['priority' => 40, 'class' => ['form-row-last'], 'placeholder' => 'Your receipt goes here']);
    return $f;
}, 20);
add_filter('woocommerce_enable_order_notes_field', '__return_false');
add_filter('woocommerce_shipping_package_name', function () { return 'Delivery'; });

/* no "added to your cart" notices piling up on checkout */
add_action('template_redirect', function () {
    if (!function_exists('is_checkout') || !is_checkout() || !WC()->session) return;
    $n = WC()->session->get('wc_notices', []);
    if (!empty($n['success'])) { unset($n['success']); WC()->session->set('wc_notices', $n); }
}, 20);

/* Shop now twice on the same piece and size keeps one, not two */
add_action('woocommerce_add_to_cart', function ($key, $pid, $qty) {
    $c = WC()->cart; $it = $c ? $c->get_cart_item($key) : null;
    if ($it && $it['quantity'] > $qty) $c->set_quantity($key, $qty, true);
}, 20, 3);

/* slim checkout header instead of the big banner */
function mc_checkout_head() {
    $done = is_wc_endpoint_url('order-received');
    echo '<section class="mc-cohead"><div class="wrap"><ol class="mc-steps"><li class="ok"><a href="' . esc_url(wc_get_cart_url()) . '">Bag</a></li><li class="' . ($done ? 'ok' : 'on') . '">Details &amp; payment</li><li class="' . ($done ? 'on' : '') . '">Confirmed</li></ol><h1>' . ($done ? 'Thank you' : 'Checkout') . '</h1><p>' . ($done ? 'Your order is in. We’ll confirm your payment and get it ready.' : 'Paid securely in naira · Delivery across Nigeria, the UK and the US') . '</p></div></section>';
}
