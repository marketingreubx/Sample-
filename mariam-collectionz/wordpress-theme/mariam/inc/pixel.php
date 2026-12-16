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
    apply_filters('mcp_events_ready', $ev, isset($o) ? $o : null);
    echo '<script>if(window.fbq){'; foreach ($ev as $e) echo 'fbq("track",' . wp_json_encode($e[0]) . ',' . wp_json_encode($e[1]) . ',{eventID:' . wp_json_encode($e[2]) . '});'; echo '}</script>';
}, 50);

/* Conversions API (server side). Needs the pixel ID plus an access token; a test code sends events to Events Manager > Test events. */
function mcp_token() { return trim((string) get_option('mc_pixel_token', '')); }
function mcp_test_code() { return preg_replace('/[^A-Za-z0-9_]/', '', (string) get_option('mc_pixel_test', '')); }
function mcp_h($v) { $v = strtolower(trim((string) $v)); return $v === '' ? null : hash('sha256', $v); }
function mcp_user($o = null) {
    $u = ['client_ip_address' => $_SERVER['REMOTE_ADDR'] ?? '', 'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''];
    if (!empty($_COOKIE['_fbp'])) $u['fbp'] = sanitize_text_field(wp_unslash($_COOKIE['_fbp']));
    if (!empty($_COOKIE['_fbc'])) $u['fbc'] = sanitize_text_field(wp_unslash($_COOKIE['_fbc']));
    $em = $ph = $fn = $ln = $ct = '';
    if ($o) { $em = $o->get_billing_email(); $ph = preg_replace('/\D/', '', $o->get_billing_phone()); $fn = $o->get_billing_first_name(); $ln = $o->get_billing_last_name(); $ct = $o->get_billing_city(); }
    elseif (is_user_logged_in()) { $cu = wp_get_current_user(); $em = $cu->user_email; $fn = $cu->first_name; $ln = $cu->last_name; }
    foreach (['em' => $em, 'ph' => $ph, 'fn' => $fn, 'ln' => $ln, 'ct' => $ct] as $k => $v) if ($h = mcp_h($v)) $u[$k] = [$h];
    return $u;
}
function mcp_capi($events, $wait = false, $order = null) {
    $id = mcp_id(); $tok = mcp_token(); if (!$id || !$tok || !$events) return null;
    $url = (is_ssl() ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? parse_url(home_url(), PHP_URL_HOST)) . ($_SERVER['REQUEST_URI'] ?? '/');
    $data = [];
    foreach ($events as $e) $data[] = ['event_name' => $e[0], 'event_time' => time(), 'event_id' => $e[2], 'action_source' => 'website', 'event_source_url' => $url, 'user_data' => mcp_user($order), 'custom_data' => $e[1]];
    $body = ['data' => $data]; $tc = mcp_test_code(); if ($tc) $body['test_event_code'] = $tc;
    $r = wp_remote_post('https://graph.facebook.com/v19.0/' . $id . '/events?access_token=' . rawurlencode($tok), ['timeout' => $wait ? 15 : 3, 'blocking' => $wait, 'headers' => ['Content-Type' => 'application/json'], 'body' => wp_json_encode($body)]);
    if (!$wait) return null;
    if (is_wp_error($r)) return ['ok' => false, 'msg' => $r->get_error_message()];
    $j = json_decode(wp_remote_retrieve_body($r), true); $code = wp_remote_retrieve_response_code($r);
    if ($code >= 200 && $code < 300) return ['ok' => true, 'received' => $j['events_received'] ?? 0, 'test' => (bool) $tc];
    return ['ok' => false, 'msg' => $j['error']['message'] ?? ('Facebook answered ' . $code)];
}
/* every browser event is mirrored on the server with the same event_id, so Meta merges them */
add_filter('mcp_events_ready', function ($ev, $order = null) { mcp_capi($ev, false, $order); return $ev; }, 10, 2);
