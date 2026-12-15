<?php
/* Mariam staff insights: shop tracking, figures, activity log, discount codes, CSV export (v47) */
defined('ABSPATH') || exit;

/* ---------- tracking store: one row per day ---------- */
function mcs_t_get() { $t = get_option('mcs_track', []); return is_array($t) ? $t : []; }
function mcs_t_bump($fn) {
    $t = mcs_t_get(); $d = wp_date('Y-m-d');
    if (!isset($t[$d])) $t[$d] = ['v' => 0, 'pv' => 0, 'src' => [], 'dev' => [], 'p' => [], 'c' => [], 'w' => []];
    $fn($t[$d]);
    if (count($t) > 420) { ksort($t); $t = array_slice($t, -400, null, true); }
    update_option('mcs_track', $t, false);
}
function mcs_is_bot() { $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? ''); return !$ua || preg_match('/bot|crawl|spider|slurp|preview|lighthouse|headless|facebookexternalhit|whatsapp\/|curl|wget|python/', $ua); }

/* small beacon on shop pages: visits, page views, product views, where visitors came from */
add_action('wp_footer', function () {
    if (is_admin() || is_page('staff') || (is_user_logged_in() && current_user_can('manage_woocommerce'))) return;
    $pid = is_product() ? get_queried_object_id() : 0; ?>
<script>(function(){try{var d=new Date(),k=d.getFullYear()+'-'+(d.getMonth()+1)+'-'+d.getDate(),n=localStorage.getItem('mcv')!==k;if(n)localStorage.setItem('mcv',k);
var r=document.referrer,h='';try{h=r?new URL(r).hostname:''}catch(e){}if(h===location.hostname)h='';var u=new URLSearchParams(location.search).get('utm_source')||'';
var b=JSON.stringify({p:<?php echo (int) $pid; ?>,n:n?1:0,r:h,u:u,m:/Mobi|Android|iPhone/i.test(navigator.userAgent)?1:0});
navigator.sendBeacon?navigator.sendBeacon(<?php echo wp_json_encode(esc_url_raw(rest_url('mc/v1/hit'))); ?>,new Blob([b],{type:'application/json'})):fetch(<?php echo wp_json_encode(esc_url_raw(rest_url('mc/v1/hit'))); ?>,{method:'POST',body:b,headers:{'Content-Type':'application/json'},keepalive:true})}catch(e){}})();</script>
<?php }, 50);

function mcs_src_name($host, $utm) {
    $s = strtolower($utm ?: $host);
    if ($s === '') return 'Direct';
    foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'fb' => 'Facebook', 'tiktok' => 'TikTok', 'google' => 'Google', 'whatsapp' => 'WhatsApp', 'wa.me' => 'WhatsApp', 'twitter' => 'X (Twitter)', 't.co' => 'X (Twitter)', 'x.com' => 'X (Twitter)', 'bing' => 'Bing', 'youtube' => 'YouTube', 'pinterest' => 'Pinterest', 'snapchat' => 'Snapchat'] as $k => $v) if (strpos($s, $k) !== false) return $v;
    return 'Other sites';
}

/* bag adds and wishlist adds */
add_action('woocommerce_add_to_cart', function ($key, $pid, $qty) {
    if (is_admin() && !wp_doing_ajax()) return; if (mcs_is_bot() || (defined('REST_REQUEST') && REST_REQUEST && current_user_can('manage_woocommerce'))) return;
    mcs_t_bump(function (&$r) use ($pid, $qty) { $r['c'][$pid] = ($r['c'][$pid] ?? 0) + max(1, (int) $qty); });
}, 10, 3);
$mcs_wish = function () {
    $id = (int) ($_POST['id'] ?? 0); if (!$id || !function_exists('mc_wishlist') || in_array($id, mc_wishlist(), true)) return;
    mcs_t_bump(function (&$r) use ($id) { $r['w'][$id] = ($r['w'][$id] ?? 0) + 1; });
};
add_action('wp_ajax_mc_wish', $mcs_wish, 1); add_action('wp_ajax_nopriv_mc_wish', $mcs_wish, 1);

/* ---------- activity log ---------- */
function mcs_log($text, $kind = 'info') {
    $l = get_option('mcs_log', []); if (!is_array($l)) $l = [];
    $u = wp_get_current_user();
    array_unshift($l, ['t' => time(), 'text' => $text, 'kind' => $kind, 'by' => $u && $u->ID ? ($u->first_name ?: $u->display_name) : '']);
    update_option('mcs_log', array_slice($l, 0, 150), false);
}
function mcs_log_new($o) { mcs_log('New website order #' . $o->get_order_number() . ' from ' . (trim($o->get_formatted_billing_full_name()) ?: 'a guest') . ' · ₦' . number_format((float) $o->get_total()), 'order'); }
add_action('woocommerce_new_order', function ($id) {
    $o = wc_get_order($id); if (!$o || $o->get_status() === 'checkout-draft' || $o->get_meta('_mc_channel')) return;
    if (defined('REST_REQUEST') && REST_REQUEST && current_user_can('manage_woocommerce')) return; /* staff sales log themselves */
    mcs_log_new($o);
}, 20);
add_action('woocommerce_order_status_changed', function ($id, $from, $to, $o) {
    if ($to === 'checkout-draft') return;
    if ($from === 'checkout-draft') { mcs_log_new($o); return; }
    if ($from === 'pending' && $o->get_meta('_mc_channel')) return;
    mcs_log('Order #' . $o->get_order_number() . ' moved to ' . (function_exists('mcs_status_label') ? mcs_status_label($to) : $to), $to === 'cancelled' || $to === 'refunded' ? 'bad' : 'status');
}, 20, 4);

/* ---------- date ranges ---------- */
function mcs_range($q) {
    $tz = wp_timezone(); $rg = sanitize_key($q['range'] ?? '') ?: 'month';
    switch ($rg) {
        case 'today': $f = new DateTime('today', $tz); $t = new DateTime('tomorrow', $tz); $lbl = 'Today'; break;
        case 'yesterday': $f = new DateTime('yesterday', $tz); $t = new DateTime('today', $tz); $lbl = 'Yesterday'; break;
        case '7d': $f = new DateTime('-6 days 00:00', $tz); $t = new DateTime('tomorrow', $tz); $lbl = 'Last 7 days'; break;
        case '30d': $f = new DateTime('-29 days 00:00', $tz); $t = new DateTime('tomorrow', $tz); $lbl = 'Last 30 days'; break;
        case 'lastmonth': $f = new DateTime('first day of last month 00:00', $tz); $t = new DateTime('first day of this month 00:00', $tz); $lbl = 'Last month'; break;
        case 'year': $f = new DateTime(wp_date('Y') . '-01-01 00:00', $tz); $t = new DateTime('tomorrow', $tz); $lbl = 'This year'; break;
        case 'custom':
            $a = DateTime::createFromFormat('Y-m-d H:i', sanitize_text_field($q['from'] ?? '') . ' 00:00', $tz); $b = DateTime::createFromFormat('Y-m-d H:i', sanitize_text_field($q['to'] ?? '') . ' 00:00', $tz);
            if ($a && $b && $a <= $b) { $f = $a; $t = (clone $b)->modify('+1 day'); $lbl = $f->format('j M') . ' – ' . $b->format('j M Y'); break; }
        default: $rg = 'month'; $f = new DateTime('first day of this month 00:00', $tz); $t = new DateTime('tomorrow', $tz); $lbl = 'This month';
    }
    $len = $t->getTimestamp() - $f->getTimestamp(); $pf = (new DateTime('@' . ($f->getTimestamp() - $len)))->setTimezone($tz);
    return ['key' => $rg, 'label' => $lbl, 'from' => $f, 'to' => $t, 'pfrom' => $pf, 'pto' => clone $f, 'days' => max(1, (int) round($len / 86400))];
}
function mcs_orders_between($a, $b, $status = null) {
    return wc_get_orders(['status' => $status ?: mcs_paid_statuses(), 'limit' => -1, 'type' => 'shop_order', 'date_created' => $a->getTimestamp() . '...' . ($b->getTimestamp() - 1)]);
}
function mcs_ckey($o) { $e = strtolower(trim($o->get_billing_email())); return $e ?: ('tel:' . preg_replace('/\D/', '', $o->get_billing_phone())); }
function mcs_size_of($it) {
    foreach ($it->get_formatted_meta_data('') as $m) { $k = strtolower(wp_strip_all_tags($m->display_key)); if (strpos($k, 'size') !== false) return trim(wp_strip_all_tags($m->display_value)); }
    $p = $it->get_product(); if ($p && $p->is_type('variation')) foreach ($p->get_attributes() as $k => $v) if (strpos($k, 'size') !== false) return strtoupper((string) $v);
    return '';
}
function mcs_order_source($o) {
    $c = $o->get_meta('_mc_channel'); if ($c) return mcs_channels()[$c] ?? 'Other';
    $u = (string) $o->get_meta('_wc_order_attribution_utm_source'); $type = (string) $o->get_meta('_wc_order_attribution_source_type');
    if ($type === 'typein' || ($u === '(direct)')) return 'Website · direct';
    if ($u) return 'Website · ' . mcs_src_name('', $u);
    return 'Website';
}

/* figures for one stretch of time */
function mcs_crunch($orders, $first) {
    $tz = wp_timezone(); $x = ['sales' => 0, 'orders' => count($orders), 'pieces' => 0, 'disc' => 0, 'ship' => 0, 'new' => 0, 'ret' => 0, 'cust' => [], 'site' => 0];
    foreach ($orders as $o) {
        $x['sales'] += (float) $o->get_total(); $x['disc'] += (float) $o->get_discount_total(); $x['ship'] += (float) $o->get_shipping_total();
        foreach ($o->get_items() as $it) $x['pieces'] += $it->get_quantity();
        if (!$o->get_meta('_mc_channel')) $x['site']++;
        $k = mcs_ckey($o); if (isset($x['cust'][$k])) continue; $x['cust'][$k] = 1;
        $ts = $o->get_date_created() ? $o->get_date_created()->getTimestamp() : 0;
        if (isset($first[$k]) && $first[$k] < $ts - 60) $x['ret']++; else $x['new']++;
    }
    $x['aov'] = $x['orders'] ? $x['sales'] / $x['orders'] : 0; $x['buyers'] = count($x['cust']); unset($x['cust']);
    return $x;
}
function mcs_track_between($a, $b) {
    $t = mcs_t_get(); $s = ['v' => 0, 'pv' => 0, 'src' => [], 'dev' => [], 'p' => [], 'c' => [], 'w' => []];
    $fa = $a->format('Y-m-d'); $fb = (clone $b)->modify('-1 second')->format('Y-m-d');
    foreach ($t as $d => $r) {
        if ($d < $fa || $d > $fb) continue;
        $s['v'] += $r['v'] ?? 0; $s['pv'] += $r['pv'] ?? 0;
        foreach (['src', 'dev', 'p', 'c', 'w'] as $k) foreach (($r[$k] ?? []) as $kk => $n) $s[$k][$kk] = ($s[$k][$kk] ?? 0) + $n;
    }
    return $s;
}
function mcs_open_bags() {
    global $wpdb; $n = 0; $val = 0; $now = time();
    foreach ((array) $wpdb->get_results("SELECT session_value, session_expiry FROM {$wpdb->prefix}woocommerce_sessions LIMIT 2000") as $r) {
        if ((int) $r->session_expiry < $now) continue; $s = maybe_unserialize($r->session_value); $c = isset($s['cart']) ? maybe_unserialize($s['cart']) : [];
        if (!is_array($c) || !$c) continue; $n++; foreach ($c as $l) $val += (float) ($l['line_total'] ?? 0);
    }
    return ['count' => $n, 'value' => $val];
}
function mcs_pinfo($id) {
    static $c = []; if (isset($c[$id])) return $c[$id];
    $p = wc_get_product($id); if ($p && $p->is_type('variation')) $p = wc_get_product($p->get_parent_id());
    return $c[$id] = $p ? ['id' => $p->get_id(), 'name' => $p->get_name(), 'img' => get_the_post_thumbnail_url($p->get_id(), 'thumbnail') ?: '', 'price' => (float) $p->get_price(), 'stock' => $p->managing_stock() ? (int) $p->get_stock_quantity() : null] : null;
}

add_action('rest_api_init', function () {
    $ns = 'mc/v1';
    register_rest_route($ns, '/hit', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ($q) {
        if (mcs_is_bot()) return ['ok' => 1];
        $j = $q->get_json_params() ?: []; $pid = (int) ($j['p'] ?? 0); $new = !empty($j['n']);
        if ($pid && get_post_type($pid) !== 'product') $pid = 0;
        $src = mcs_src_name(substr(sanitize_text_field((string) ($j['r'] ?? '')), 0, 80), substr(sanitize_text_field((string) ($j['u'] ?? '')), 0, 40));
        $dev = !empty($j['m']) ? 'Phone' : 'Computer';
        mcs_t_bump(function (&$r) use ($pid, $new, $src, $dev) {
            $r['pv']++; if ($pid) $r['p'][$pid] = ($r['p'][$pid] ?? 0) + 1;
            if ($new) { $r['v']++; $r['src'][$src] = ($r['src'][$src] ?? 0) + 1; $r['dev'][$dev] = ($r['dev'][$dev] ?? 0) + 1; }
        });
        return ['ok' => 1];
    }]);

    $r = function ($path, $m, $cb) use ($ns) { register_rest_route($ns, $path, ['methods' => $m, 'callback' => $cb, 'permission_callback' => 'mcs_can']); };

    $r('/staff/insights', 'GET', function ($q) {
        $R = mcs_range($q); $tz = wp_timezone();
        /* first paid order per customer, for new vs returning */
        $first = [];
        foreach (wc_get_orders(['status' => mcs_paid_statuses(), 'limit' => 3000, 'type' => 'shop_order', 'orderby' => 'date', 'order' => 'ASC']) as $o) { $k = mcs_ckey($o); if (!isset($first[$k]) && $o->get_date_created()) $first[$k] = $o->get_date_created()->getTimestamp(); }
        $cur = mcs_orders_between($R['from'], $R['to']); $prev = mcs_orders_between($R['pfrom'], $R['pto']);
        $A = mcs_crunch($cur, $first); $B = mcs_crunch($prev, $first);
        $TA = mcs_track_between($R['from'], $R['to']); $TB = mcs_track_between($R['pfrom'], $R['pto']);
        $A['visitors'] = $TA['v']; $B['visitors'] = $TB['v']; $A['views'] = $TA['pv']; $B['views'] = $TB['pv'];
        $A['conv'] = $TA['v'] ? $A['site'] / $TA['v'] * 100 : 0; $B['conv'] = $TB['v'] ? $B['site'] / $TB['v'] * 100 : 0;
        $refunds = mcs_orders_between($R['from'], $R['to'], ['refunded']); $A['refunds'] = mcs_sum($refunds); $A['refund_n'] = count($refunds);
        $cancel = mcs_orders_between($R['from'], $R['to'], ['cancelled', 'failed']);

        /* buckets: days, or months for long ranges */
        $monthly = $R['days'] > 62; $fmt = $monthly ? 'Y-m' : 'Y-m-d'; $series = []; $pser = [];
        for ($d = clone $R['from']; $d < $R['to']; $d->modify($monthly ? 'first day of next month' : '+1 day')) $series[$d->format($fmt)] = ['d' => $d->format($monthly ? 'M' : 'j M'), 'v' => 0, 'n' => 0, 'p' => 0];
        $keys = array_keys($series); $pk = []; for ($d = clone $R['pfrom'], $i = 0; $d < $R['pto'] && $i < count($keys); $d->modify($monthly ? 'first day of next month' : '+1 day'), $i++) $pk[$d->format($fmt)] = $keys[$i];
        $src = []; $meth = []; $top = []; $cats = []; $sizes = []; $states = []; $week = array_fill(0, 7, 0); $hours = array_fill(0, 24, 0); $codes = [];
        $states_ng = WC()->countries->get_states('NG') ?: [];
        foreach ($cur as $o) {
            $t = (float) $o->get_total(); $dt = $o->get_date_created()->setTimezone($tz); $k = $dt->format($fmt);
            if (isset($series[$k])) { $series[$k]['v'] += $t; $series[$k]['n']++; }
            $s = mcs_order_source($o); $src[$s] = ($src[$s] ?? 0) + $t;
            $m = $o->get_payment_method_title() ?: 'Other'; $meth[$m] = ($meth[$m] ?? 0) + $t;
            $week[(int) $dt->format('N') - 1] += $t; $hours[(int) $dt->format('G')]++;
            $st = $o->get_shipping_state() ?: $o->get_billing_state(); $cty = $o->get_shipping_country() ?: $o->get_billing_country();
            $loc = $cty && $cty !== 'NG' ? (WC()->countries->countries[$cty] ?? $cty) : ($states_ng[$st] ?? ($st ?: 'Not given')); $states[$loc] = ($states[$loc] ?? 0) + $t;
            foreach ($o->get_coupon_codes() as $cc) { $cc = strtoupper($cc); if (!isset($codes[$cc])) $codes[$cc] = ['code' => $cc, 'n' => 0, 'sales' => 0]; $codes[$cc]['n']++; $codes[$cc]['sales'] += $t; }
            foreach ($o->get_items() as $it) {
                $pid = $it->get_product_id(); $qty = $it->get_quantity(); $lt = (float) $it->get_total();
                if (!isset($top[$pid])) $top[$pid] = ['id' => $pid, 'name' => $it->get_name(), 'qty' => 0, 'total' => 0, 'img' => get_the_post_thumbnail_url($pid, 'thumbnail') ?: ''];
                $top[$pid]['qty'] += $qty; $top[$pid]['total'] += $lt;
                foreach (wp_get_post_terms($pid, 'product_cat', ['fields' => 'names']) ?: ['Other'] as $cn) { if ($cn === 'Uncategorized') continue; $cats[$cn] = ($cats[$cn] ?? 0) + $lt; }
                $sz = mcs_size_of($it) ?: 'No size'; $sizes[$sz] = ($sizes[$sz] ?? 0) + $qty;
            }
        }
        foreach ($prev as $o) { $k = $o->get_date_created()->setTimezone($tz)->format($fmt); if (isset($pk[$k])) $series[$pk[$k]]['p'] += (float) $o->get_total(); }
        usort($top, fn($a, $b) => $b['total'] <=> $a['total']); arsort($src); arsort($meth); arsort($cats); arsort($states); arsort($sizes); usort($codes, fn($a, $b) => $b['sales'] <=> $a['sales']);

        /* demand: views, bag adds, wishlist adds, and sales per piece */
        $sold = []; foreach ($top as $p) $sold[$p['id']] = $p['qty'];
        $demand = [];
        foreach ([$TA['p'], $TA['c'], $TA['w']] as $i => $set) foreach ($set as $pid => $n) { if (!isset($demand[$pid])) $demand[$pid] = ['v' => 0, 'c' => 0, 'w' => 0]; $demand[$pid][['v', 'c', 'w'][$i]] += $n; }
        $dl = []; foreach ($demand as $pid => $d) { $pi = mcs_pinfo($pid); if (!$pi) continue; $dl[] = $pi + $d + ['s' => $sold[$pid] ?? 0]; }
        usort($dl, fn($a, $b) => [$b['v'] + 3 * $b['c'] + 2 * $b['w']] <=> [$a['v'] + 3 * $a['c'] + 2 * $a['w']]);
        $loved = []; foreach (get_users(['meta_key' => 'mc_wishlist', 'fields' => 'ID', 'number' => 2000]) as $uid) foreach ((array) get_user_meta($uid, 'mc_wishlist', true) as $pid) $loved[(int) $pid] = ($loved[(int) $pid] ?? 0) + 1;
        foreach ($TA['w'] as $pid => $n) $loved[$pid] = max($loved[$pid] ?? 0, $n); arsort($loved);
        $lv = []; foreach (array_slice($loved, 0, 6, true) as $pid => $n) if ($pi = mcs_pinfo($pid)) $lv[] = $pi + ['n' => $n];

        /* stock */
        $units = 0; $value = 0; $out = 0; $pieces = 0;
        foreach (wc_get_products(['limit' => -1, 'status' => 'publish']) as $p) { $pieces++; if (!$p->managing_stock()) continue; $s = max(0, (int) $p->get_stock_quantity()); $units += $s; $value += $s * (float) $p->get_price(); if ($s < 1) $out++; }

        $owed = wc_get_orders(['status' => ['pending', 'on-hold'], 'limit' => -1, 'type' => 'shop_order']);
        $cnt = fn($s) => count(wc_get_orders(['status' => $s, 'limit' => -1, 'return' => 'ids', 'type' => 'shop_order']));
        $en = array_filter(mcs_enquiries(), fn($e) => $e['status'] === 'new');
        $follow = 0; $today = wp_date('Y-m-d'); foreach ((array) get_option('mcs_crm', []) as $c) if (!empty($c['follow']) && $c['follow'] <= $today) $follow++;
        $log = array_map(fn($l) => ['when' => human_time_diff($l['t']) . ' ago', 'text' => $l['text'], 'kind' => $l['kind'], 'by' => $l['by']], array_slice((array) get_option('mcs_log', []), 0, 12));
        $dev = $TA['dev']; arsort($TA['src']);

        return ['range' => ['key' => $R['key'], 'label' => $R['label'], 'days' => $R['days'], 'from' => $R['from']->format('Y-m-d'), 'to' => (clone $R['to'])->modify('-1 day')->format('Y-m-d'), 'monthly' => $monthly],
            'now' => ['owed' => mcs_sum($owed), 'owed_n' => count($owed), 'topack' => $cnt('processing'), 'shipped' => $cnt('shipped'), 'enquiries' => count($en), 'messages' => mcs_unread_threads(), 'follow' => $follow, 'bags' => mcs_open_bags(), 'low' => mcs_low_stock()],
            'k' => $A, 'p' => $B, 'refunds' => ['n' => $A['refund_n'], 'v' => $A['refunds']], 'cancelled' => ['n' => count($cancel), 'v' => mcs_sum($cancel)],
            'series' => array_values($series), 'sources' => $src, 'visit_src' => $TA['src'], 'devices' => $dev, 'methods' => $meth, 'top' => array_slice($top, 0, 8), 'cats' => $cats, 'sizes' => $sizes,
            'places' => array_slice($states, 0, 8, true), 'week' => $week, 'hours' => $hours, 'codes' => array_slice($codes, 0, 6), 'demand' => array_slice($dl, 0, 8), 'loved' => $lv,
            'stock' => ['units' => $units, 'value' => $value, 'out' => $out, 'pieces' => $pieces], 'log' => $log];
    });

    $r('/staff/export', 'GET', function ($q) {
        $R = mcs_range($q); $rows = [['Order', 'Date', 'Status', 'Customer', 'Phone', 'Email', 'Where from', 'Payment', 'Pieces', 'Sizes', 'Discount code', 'Discount', 'Delivery', 'Total', 'State', 'City']];
        foreach (mcs_orders_between($R['from'], $R['to'], array_keys(wc_get_order_statuses())) as $o) {
            $pcs = []; $sz = []; foreach ($o->get_items() as $it) { $pcs[] = $it->get_quantity() . ' × ' . $it->get_name(); if ($s = mcs_size_of($it)) $sz[] = $s; }
            $rows[] = ['#' . $o->get_order_number(), $o->get_date_created()->date_i18n('Y-m-d g:i A'), mcs_status_label($o->get_status()), trim($o->get_formatted_billing_full_name()), $o->get_billing_phone(), $o->get_billing_email(), mcs_order_source($o), $o->get_payment_method_title(), implode('; ', $pcs), implode(', ', $sz), strtoupper(implode(', ', $o->get_coupon_codes())), $o->get_discount_total(), $o->get_shipping_total(), $o->get_total(), $o->get_shipping_state() ?: $o->get_billing_state(), $o->get_shipping_city() ?: $o->get_billing_city()];
        }
        $csv = ''; foreach ($rows as $row) $csv .= implode(',', array_map(fn($c) => '"' . str_replace('"', '""', preg_replace('/^([=+\-@])/', "'$1", (string) $c)) . '"', $row)) . "\r\n";
        return ['name' => 'mariam-orders-' . $R['from']->format('Y-m-d') . '-to-' . (clone $R['to'])->modify('-1 day')->format('Y-m-d') . '.csv', 'csv' => $csv, 'rows' => count($rows) - 1];
    });

    /* discount codes (WooCommerce coupons) */
    $r('/staff/coupons', 'GET', function () {
        $sales = []; foreach (wc_get_orders(['status' => mcs_paid_statuses(), 'limit' => 2000, 'type' => 'shop_order']) as $o) foreach ($o->get_coupon_codes() as $c) { $c = strtolower($c); $sales[$c] = ($sales[$c] ?? 0) + (float) $o->get_total(); }
        $out = [];
        foreach (get_posts(['post_type' => 'shop_coupon', 'post_status' => ['publish', 'draft'], 'numberposts' => 200]) as $p) {
            $c = new WC_Coupon($p->ID); $exp = $c->get_date_expires();
            $out[] = ['id' => $p->ID, 'code' => strtoupper($c->get_code()), 'type' => $c->get_discount_type(), 'amount' => (float) $c->get_amount(), 'used' => $c->get_usage_count(), 'limit' => $c->get_usage_limit(), 'min' => (float) $c->get_minimum_amount(),
                'expires' => $exp ? $exp->date_i18n('j M Y') : '', 'expired' => $exp && $exp->getTimestamp() < time(), 'active' => $p->post_status === 'publish', 'sales' => $sales[strtolower($c->get_code())] ?? 0, 'note' => $c->get_description()];
        }
        return $out;
    });
    $r('/staff/coupons', 'POST', function ($q) {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $q['code']));
        if (strlen($code) < 3) return new WP_Error('bad', 'Give the code at least 3 letters or numbers, for example SALE10.', ['status' => 400]);
        if (wc_get_coupon_id_by_code($code)) return new WP_Error('bad', 'That code already exists. Pick another one.', ['status' => 400]);
        $type = $q['type'] === 'fixed_cart' ? 'fixed_cart' : 'percent'; $amt = (float) $q['amount'];
        if ($amt <= 0 || ($type === 'percent' && $amt > 90)) return new WP_Error('bad', $type === 'percent' ? 'Enter a percentage between 1 and 90.' : 'Enter the naira amount off.', ['status' => 400]);
        $c = new WC_Coupon(); $c->set_code($code); $c->set_discount_type($type); $c->set_amount($amt); $c->set_individual_use(true);
        if ((int) $q['limit'] > 0) $c->set_usage_limit((int) $q['limit']);
        if ((int) $q['per'] > 0) $c->set_usage_limit_per_user((int) $q['per']);
        if ((float) $q['min'] > 0) $c->set_minimum_amount((float) $q['min']);
        if (!empty($q['expires']) && ($d = DateTime::createFromFormat('Y-m-d', (string) $q['expires'], wp_timezone()))) $c->set_date_expires($d->setTime(23, 59)->getTimestamp());
        $c->set_description(sanitize_text_field((string) $q['note'])); $c->save();
        mcs_log('Discount code ' . $code . ' created (' . ($type === 'percent' ? $amt . '% off' : '₦' . number_format($amt) . ' off') . ')', 'info');
        return ['id' => $c->get_id()];
    });
    $r('/staff/coupon/(?P<id>\d+)', 'POST', function ($q) {
        $id = (int) $q['id']; if (get_post_type($id) !== 'shop_coupon') return new WP_Error('nf', 'Code not found', ['status' => 404]);
        $on = !empty($q['active']); wp_update_post(['ID' => $id, 'post_status' => $on ? 'publish' : 'draft']);
        mcs_log('Discount code ' . strtoupper(get_the_title($id)) . ($on ? ' switched on' : ' paused'), 'info');
        return ['ok' => 1];
    });
});
