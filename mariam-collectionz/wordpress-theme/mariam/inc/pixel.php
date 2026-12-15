<?php
/* Meta (Facebook) pixel. Prints nothing until a pixel ID is saved (option mc_pixel_id). */
if (!defined('ABSPATH')) exit;
function mcp_id() { $id = preg_replace('/\D/', '', (string) get_option('mc_pixel_id', '')); return strlen($id) >= 10 ? $id : ''; }
function mcp_on() { return mcp_id() && !is_admin() && !is_page('staff') && !(function_exists('is_customize_preview') && is_customize_preview()); }
function mcp_queue($ev, $data) { if (function_exists('WC') && WC()->session) { $q = (array) WC()->session->get('mcp_q', []); $q[] = [$ev, $data, 'mc' . wp_generate_password(10, false)]; WC()->session->set('mcp_q', $q); } }
function mcp_item_data($p, $qty = 1) { return ['content_ids' => [(string) ($p->get_sku() ?: $p->get_id())], 'content_name' => $p->get_name(), 'content_type' => 'product', 'value' => round((float) $p->get_price() * $qty, 2), 'currency' => get_woocommerce_currency()]; }
add_action('woocommerce_add_to_cart', function ($key, $pid, $qty, $vid) { if (!mcp_id()) return; $p = wc_get_product($vid ?: $pid); if ($p) mcp_queue('AddToCart', mcp_item_data($p, $qty)); }, 10, 4);
add_action('wp_head', function () {
    if (!mcp_on()) return; $id = mcp_id();
    echo "<!-- Meta Pixel -->\n<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','" . esc_js($id) . "');fbq('track','PageView');</script>\n<noscript><img height=\"1\" width=\"1\" style=\"display:none\" alt=\"\" src=\"https://www.facebook.com/tr?id=" . esc_attr($id) . "&ev=PageView&noscript=1\"></noscript>\n";
}, 5);
add_action('wp_footer', function () {
    if (!mcp_on()) return; $ev = [];
    if (function_exists('WC') && WC()->session) { foreach ((array) WC()->session->get('mcp_q', []) as $q) $ev[] = $q; WC()->session->set('mcp_q', []); }
    if (function_exists('is_product') && is_product()) { $p = wc_get_product(get_queried_object_id()); if ($p) $ev[] = ['ViewContent', mcp_item_data($p), 'vc' . $p->get_id()]; }
    if (function_exists('is_checkout') && is_checkout() && !is_order_received_page() && WC()->cart) {
        $ids = []; $n = 0; foreach (WC()->cart->get_cart() as $it) { $ids[] = (string) ($it['data']->get_sku() ?: $it['data']->get_id()); $n += $it['quantity']; }
        $ev[] = ['InitiateCheckout', ['content_ids' => $ids, 'content_type' => 'product', 'num_items' => $n, 'value' => round((float) WC()->cart->get_total('edit'), 2), 'currency' => get_woocommerce_currency()], 'ic' . md5(implode(',', $ids))];
    }
    if (function_exists('is_order_received_page') && is_order_received_page()) {
        $oid = absint(get_query_var('order-received')); $o = $oid ? wc_get_order($oid) : null;
        if ($o && !$o->get_meta('_mcp_purchase') && hash_equals($o->get_order_key(), (string) ($_GET['key'] ?? ''))) {
            $ids = []; $n = 0; foreach ($o->get_items() as $it) { $p = $it->get_product(); $ids[] = (string) ($p ? ($p->get_sku() ?: $p->get_id()) : $it->get_product_id()); $n += $it->get_quantity(); }
            $ev[] = ['Purchase', ['content_ids' => $ids, 'content_type' => 'product', 'num_items' => $n, 'value' => round((float) $o->get_total(), 2), 'currency' => $o->get_currency()], 'order' . $o->get_id()];
            $o->update_meta_data('_mcp_purchase', 1); $o->save();
        }
    }
    if (!$ev) return;
    echo '<script>if(window.fbq){'; foreach ($ev as $e) echo 'fbq("track",' . wp_json_encode($e[0]) . ',' . wp_json_encode($e[1]) . ',{eventID:' . wp_json_encode($e[2]) . '});'; echo '}</script>';
}, 50);
