<?php
if (!defined('ABSPATH')) exit;

/* ---------- delivery by weight (US, UK) ---------- */
if (class_exists('WC_Shipping_Method') && !class_exists('MC_Weight_Shipping')) {
    class MC_Weight_Shipping extends WC_Shipping_Method {
        public function __construct($instance_id = 0) {
            $this->id = 'mc_weight'; $this->instance_id = absint($instance_id);
            $this->method_title = 'Delivery by weight';
            $this->method_description = 'Cost = first kg + each extra kg, in naira. Uses each product weight (1 kg if blank).';
            $this->supports = ['shipping-zones', 'instance-settings', 'instance-settings-modal'];
            $this->instance_form_fields = [
                'title' => ['title' => 'Title', 'type' => 'text', 'default' => 'International delivery'],
                'first' => ['title' => 'First kg (NGN)', 'type' => 'price', 'default' => '60000'],
                'extra' => ['title' => 'Each extra kg (NGN)', 'type' => 'price', 'default' => '25000'],
            ];
            $this->init_instance_settings();
            $this->title = $this->get_option('title');
            add_action('woocommerce_update_options_shipping_' . $this->id, [$this, 'process_admin_options']);
        }
        public function calculate_shipping($package = []) {
            $w = 0;
            foreach ($package['contents'] as $i) { $p = $i['data']; $w += (float) ($p->get_weight() !== '' ? $p->get_weight() : 1) * $i['quantity']; }
            $kg = max(1, (int) ceil(wc_get_weight($w, 'kg')));
            $cost = (float) $this->get_option('first') + ($kg - 1) * (float) $this->get_option('extra');
            $this->add_rate(['id' => $this->get_rate_id(), 'label' => $this->title . ' (' . $kg . ' kg)', 'cost' => $cost]);
        }
    }
}
add_filter('woocommerce_shipping_methods', function ($m) { if (class_exists('MC_Weight_Shipping')) $m['mc_weight'] = 'MC_Weight_Shipping'; return $m; });

/* free delivery (Nigeria, over 300k) replaces paid home delivery but keeps pickup */
add_filter('woocommerce_package_rates', function ($rates) {
    $free = array_filter($rates, fn($r) => $r->method_id === 'free_shipping');
    if (!$free) return $rates;
    return array_filter($rates, fn($r) => $r->method_id !== 'flat_rate');
}, 101);

/* ---------- currency switcher (display only, checkout in naira) ---------- */
function mc_rates() {
    $r = get_transient('mc_fx');
    if (!$r) {
        $res = wp_remote_get('https://open.er-api.com/v6/latest/NGN', ['timeout' => 8]);
        $j = is_wp_error($res) ? null : json_decode(wp_remote_retrieve_body($res), true);
        if (!empty($j['rates']['USD'])) { $r = ['USD' => $j['rates']['USD'], 'GBP' => $j['rates']['GBP'], 'EUR' => $j['rates']['EUR']]; update_option('mc_fx_last', $r, false); set_transient('mc_fx', $r, 12 * HOUR_IN_SECONDS); }
        else { $r = get_option('mc_fx_last', ['USD' => 0.000723, 'GBP' => 0.000564, 'EUR' => 0.000675]); set_transient('mc_fx', $r, HOUR_IN_SECONDS); }
    }
    return $r;
}
add_action('wp_enqueue_scripts', function () {
    wp_localize_script('mc-js', 'MCFX', ['rates' => mc_rates()]);
}, 20);
function mc_cur_switch($cls = '') {
    return '<label class="curs ' . esc_attr($cls) . '"><span class="screen-reader-text">Currency</span><select data-cur aria-label="Currency"><option value="NGN">₦ NGN</option><option value="USD">$ USD</option><option value="GBP">£ GBP</option><option value="EUR">€ EUR</option></select></label>';
}
/* checkout: tell shoppers the order is paid in naira */
add_action('woocommerce_review_order_before_payment', function () {
    echo '<p class="mc-fxnote" data-fxnote hidden></p>';
});
/* v31: when the address is not complete yet, say what is needed instead of hiding the delivery line */
add_action('woocommerce_review_order_before_order_total',function(){
	if(!WC()->cart||!WC()->cart->needs_shipping()||WC()->cart->show_shipping())return;
	$c=WC()->customer?WC()->customer->get_shipping_country():'';
	$msg=in_array($c,['GB','US'],true)?'Add your city and postcode to see the delivery fee.':'Pick your state to see the delivery fee.';
	echo '<tr class="shipping mc-ship-hint"><th>Delivery</th><td>'.esc_html($msg).'</td></tr>';
});