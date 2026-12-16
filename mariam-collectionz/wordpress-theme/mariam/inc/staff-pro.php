<?php
/* Staff app: shop settings (store, delivery, payments, tracking), product create/delete/photos,
   customer add/edit/delete, email campaigns with unsubscribe. */
if (!defined('ABSPATH')) exit;

function mcs_adm() { return current_user_can('manage_options'); }
function mcs_mask($v) { $v = (string) $v; return $v === '' ? '' : '••••' . substr($v, -4); }

/* shared product writer, used by create and edit */
function mcs_apply_piece($p, $q) {
    if (($n = sanitize_text_field((string) ($q['name'] ?? ''))) !== '') $p->set_name($n);
    if (isset($q['price']) && $q['price'] !== '' && is_numeric($q['price']) && (float) $q['price'] >= 0) $p->set_regular_price((string) (float) $q['price']);
    if (isset($q['sale'])) {
        $s = ($q['sale'] === '' || $q['sale'] === null) ? '' : (float) $q['sale'];
        if ($s !== '' && $s >= (float) $p->get_regular_price()) return new WP_Error('bad', 'The sale price must be lower than the normal price.', ['status' => 400]);
        $p->set_sale_price($s === '' ? '' : (string) $s);
    }
    if (isset($q['stock'])) {
        if ($q['stock'] === '' || $q['stock'] === null) { $p->set_manage_stock(false); $p->set_stock_status('instock'); }
        else { $p->set_manage_stock(true); $p->set_stock_quantity((int) $q['stock']); $p->set_stock_status((int) $q['stock'] > 0 ? 'instock' : 'outofstock'); }
    }
    if (in_array($q['status'] ?? '', ['publish', 'draft'], true)) $p->set_status($q['status']);
    if (isset($q['featured'])) $p->set_featured((bool) $q['featured'] && $q['featured'] !== 'false');
    if (isset($q['short'])) $p->set_short_description(sanitize_textarea_field((string) $q['short']));
    if (isset($q['desc'])) $p->set_description(wp_kses_post(wpautop(sanitize_textarea_field((string) $q['desc']))));
    if (!empty($q['cat']) && term_exists((int) $q['cat'], 'product_cat')) $p->set_category_ids([(int) $q['cat']]);
    if (!empty($q['img']) && wp_attachment_is_image((int) $q['img'])) $p->set_image_id((int) $q['img']);
    if (isset($q['gallery'])) $p->set_gallery_image_ids(array_values(array_filter(array_map('intval', (array) $q['gallery']), 'wp_attachment_is_image')));
    $p->save();
    if (isset($q['sizes'])) { $sz = implode(',', array_filter(array_map(fn($x) => strtoupper(trim(sanitize_text_field($x))), explode(',', (string) $q['sizes'])))); update_post_meta($p->get_id(), '_mc_sizes', $sz ?: 'XS,S,M,L,XL'); }
    return $p;
}

/* unsubscribe tokens */
function mcs_unsub_url($email) { $e = strtolower(trim($email)); return add_query_arg('mc_unsub', rawurlencode(base64_encode($e) . '.' . substr(hash_hmac('sha256', $e, wp_salt('auth')), 0, 20)), home_url('/')); }
function mcs_unsubbed($email) { $u = get_option('mc_unsubs', []); return isset($u[strtolower(trim($email))]); }
add_action('template_redirect', function () {
    if (empty($_GET['mc_unsub'])) return;
    $parts = explode('.', (string) wp_unslash($_GET['mc_unsub']), 2); $e = strtolower((string) base64_decode($parts[0] ?? '', true));
    if (!is_email($e) || !hash_equals(substr(hash_hmac('sha256', $e, wp_salt('auth')), 0, 20), (string) ($parts[1] ?? ''))) wp_die('This link is not valid.', 'Mariam Collectionzz', ['response' => 400]);
    $u = get_option('mc_unsubs', []); $u[$e] = current_time('mysql'); update_option('mc_unsubs', $u, false);
    wp_die('<h1 style="font-family:Georgia,serif;font-weight:400">You are unsubscribed</h1><p>' . esc_html($e) . ' will not get our news emails any more. Order emails still arrive as normal.</p><p><a href="' . esc_url(home_url('/')) . '">Back to the shop</a></p>', 'Unsubscribed · Mariam Collectionzz', ['response' => 200]);
});
/* signing up again clears an unsubscribe */
add_action('update_option_mc_subscribers', function ($old, $new) { $u = get_option('mc_unsubs', []); $ch = 0; foreach (array_diff_key((array) $new, (array) $old) as $e => $t) if (isset($u[$e])) { unset($u[$e]); $ch = 1; } if ($ch) update_option('mc_unsubs', $u, false); }, 10, 2);

/* Google Analytics 4 and TikTok pixel, printed only when set */
add_action('wp_head', function () {
    if (is_admin() || is_page('staff')) return;
    $ga = preg_replace('/[^A-Z0-9-]/', '', strtoupper((string) get_option('mc_ga', '')));
    if (preg_match('/^G-[A-Z0-9]{4,}$/', $ga)) echo '<script async src="https://www.googletagmanager.com/gtag/js?id=' . esc_attr($ga) . '"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config",' . wp_json_encode($ga) . ');</script>' . "\n";
    $tt = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) get_option('mc_ttpx', '')));
    if (strlen($tt) >= 10) echo '<script>!function(w,d,t){w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.load=function(e){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{};var o=d.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=d.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};ttq.load(' . wp_json_encode($tt) . ');ttq.page()}(window,document,"ttq");</script>' . "\n";
}, 6);

/* email campaign sender */
function mcs_mail_html($c, $email, $name) {
    $body = '';
    if (!empty($c['image'])) $body .= '<p style="margin:0 0 18px"><img src="' . esc_url($c['image']) . '" alt="" style="width:100%;max-width:560px;border-radius:14px;display:block"></p>';
    $first = $name ? strtok($name, ' ') : 'there';
    $body .= wpautop(esc_html(str_replace('{name}', $first, $c['body'])));
    if (!empty($c['pieces'])) {
        $body .= '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:18px 0"><tr>';
        $i = 0;
        foreach ($c['pieces'] as $pid) { $p = wc_get_product($pid); if (!$p || $p->get_status() !== 'publish') continue;
            if ($i && $i % 2 === 0) $body .= '</tr><tr>';
            $body .= '<td width="50%" style="padding:6px;vertical-align:top"><a href="' . esc_url(get_permalink($pid)) . '" style="text-decoration:none;color:#2b1d24"><img src="' . esc_url(get_the_post_thumbnail_url($pid, 'medium_large')) . '" alt="" style="width:100%;border-radius:12px;display:block"><p style="margin:8px 0 2px;font-weight:600">' . esc_html($p->get_name()) . '</p><p style="margin:0;color:#612f46">₦' . number_format((float) $p->get_price()) . '</p></a></td>';
            $i++; }
        $body .= '</tr></table>';
    }
    if (!empty($c['btn']) && !empty($c['link'])) $body .= '<p style="margin:22px 0"><a href="' . esc_url($c['link']) . '" style="display:inline-block;padding:14px 30px;border-radius:30px;background:#612f46;color:#ffffff;text-decoration:none;font-weight:600">' . esc_html($c['btn']) . '</a></p>';
    $body .= '<p style="font-size:12px;color:#8a7880;margin-top:26px">You get this because you shop with or signed up to Mariam Collectionzz. <a href="' . esc_url(mcs_unsub_url($email)) . '" style="color:#8a7880">Unsubscribe</a></p>';
    return WC()->mailer()->wrap_message($c['heading'] ?: $c['subject'], $body);
}
function mcs_mail_send_one($c, $email, $name) {
    $m = WC()->mailer();
    return $m->send($email, str_replace('{name}', $name ? strtok($name, ' ') : '', $c['subject']), mcs_mail_html($c, $email, $name), "Content-Type: text/html\r\nList-Unsubscribe: <" . mcs_unsub_url($email) . ">\r\n");
}
function mcs_mail_batch($id, $n = 15) {
    $c = get_option('mcs_camp_' . $id); if (!$c || $c['status'] === 'done') return $c;
    if (get_transient('mcs_camp_lock_' . $id)) return $c;
    set_transient('mcs_camp_lock_' . $id, 1, 60);
    $todo = array_slice($c['to'], $c['pos'], $n, true);
    foreach ($todo as $r) { if (!mcs_unsubbed($r[0]) && mcs_mail_send_one($c, $r[0], $r[1])) $c['sent']++; else $c['failed']++; $c['pos']++; }
    if ($c['pos'] >= count($c['to'])) { $c['status'] = 'done'; $c['done_at'] = current_time('mysql'); }
    update_option('mcs_camp_' . $id, $c, false); delete_transient('mcs_camp_lock_' . $id);
    if ($c['status'] !== 'done' && !wp_next_scheduled('mcs_mail_tick', [$id])) wp_schedule_single_event(time() + 60, 'mcs_mail_tick', [$id]);
    return $c;
}
add_action('mcs_mail_tick', function ($id) { mcs_mail_batch($id, 25); });

function mcs_audience($aud) {
    $unsub = get_option('mc_unsubs', []); $out = []; $crm = get_option('mcs_crm', []); $hidden = get_option('mcs_hidden', []);
    $put = function ($e, $n, $tag) use (&$out, $unsub, $hidden) { $e = strtolower(trim((string) $e)); if (!is_email($e) || isset($unsub[$e]) || isset($hidden[$e])) return; if (!isset($out[$e])) $out[$e] = [$e, $n, []]; if (!$out[$e][1] && $n) $out[$e][1] = $n; $out[$e][2][$tag] = 1; };
    $spent = [];
    foreach (wc_get_orders(['limit' => 2000, 'status' => array_keys(wc_get_order_statuses()), 'return' => 'objects']) as $o) {
        $e = strtolower($o->get_billing_email()); if (!$e) continue;
        $put($e, trim($o->get_billing_first_name() . ' ' . $o->get_billing_last_name()), 'buyer');
        if (in_array($o->get_status(), mcs_paid_statuses(), true)) $spent[$e] = ($spent[$e] ?? 0) + (float) $o->get_total();
    }
    foreach (get_users(['role__in' => ['customer', 'subscriber'], 'number' => 3000]) as $u) $put($u->user_email, trim($u->first_name . ' ' . $u->last_name), 'account');
    foreach ((array) get_option('mcs_contacts', []) as $c) if (!empty($c['email'])) $put($c['email'], $c['name'] ?? '', 'contact');
    foreach ((array) get_option('mc_subscribers', []) as $e => $t) $put($e, '', 'sub');
    foreach ($out as $e => &$r) { $st = $crm[$e]['stage'] ?? (isset($spent[$e]) ? ($spent[$e] >= 500000 ? 'vip' : 'customer') : 'lead'); $r[3] = $st; }
    unset($r);
    $f = array_filter($out, function ($r) use ($aud) {
        if ($aud === 'all') return true; if ($aud === 'subs') return isset($r[2]['sub']); if ($aud === 'buyers') return isset($r[2]['buyer']);
        return $r[3] === $aud; });
    return array_values(array_map(fn($r) => [$r[0], $r[1]], $f));
}

add_action('rest_api_init', function () {
    $r = function ($path, $m, $cb, $perm = 'mcs_can') { register_rest_route('mc/v1', $path, ['methods' => $m, 'callback' => $cb, 'permission_callback' => $perm]); };

    /* ---------- settings ---------- */
    $r('/staff/store', 'GET', function () {
        $zones = [];
        foreach (WC_Shipping_Zones::get_zones() as $z) {
            $ms = [];
            foreach ($z['shipping_methods'] as $m) { if (!in_array($m->id, ['flat_rate', 'free_shipping', 'local_pickup'], true)) continue;
                $ms[] = ['iid' => $m->instance_id, 'type' => $m->id, 'title' => $m->get_title(), 'cost' => $m->id === 'free_shipping' ? '' : (string) $m->get_option('cost'), 'min' => $m->id === 'free_shipping' ? (string) $m->get_option('min_amount') : '', 'on' => $m->is_enabled()]; }
            $zones[] = ['id' => $z['id'], 'name' => $z['zone_name'], 'where' => $z['formatted_zone_location'], 'methods' => $ms];
        }
        $b = get_option('woocommerce_bacs_settings', []); $acc = get_option('woocommerce_bacs_accounts', []); $ps = get_option('woocommerce_paystack_settings', []); $cod = get_option('woocommerce_cod_settings', []);
        $country = explode(':', (string) get_option('woocommerce_default_country', 'NG:FC'));
        return [
            'store' => ['name' => get_bloginfo('name'), 'phone' => MC_PHONE, 'email' => MC_EMAIL, 'address' => get_option('woocommerce_store_address'), 'city' => get_option('woocommerce_store_city'), 'state' => $country[1] ?? '', 'states' => WC()->countries->get_states('NG') ?: [],
                'ann' => (string) get_option('mc_ann', ''), 'free' => mc_free(), 'ig' => (string) get_option('mc_ig', ''), 'fb' => (string) get_option('mc_fb', ''), 'tt' => (string) get_option('mc_tt', ''),
                'from_name' => get_option('woocommerce_email_from_name'), 'from_email' => get_option('woocommerce_email_from_address')],
            'zones' => $zones,
            'pay' => ['bacs_on' => ($b['enabled'] ?? 'no') === 'yes', 'bacs_desc' => $b['description'] ?? '', 'acc' => ['name' => $acc[0]['account_name'] ?? '', 'bank' => $acc[0]['bank_name'] ?? '', 'number' => $acc[0]['account_number'] ?? ''],
                'ps_on' => ($ps['enabled'] ?? 'no') === 'yes', 'ps_test' => ($ps['testmode'] ?? 'yes') === 'yes', 'ps_test_pk' => $ps['test_public_key'] ?? '', 'ps_live_pk' => $ps['live_public_key'] ?? '',
                'ps_test_sk' => mcs_mask($ps['test_secret_key'] ?? ''), 'ps_live_sk' => mcs_mask($ps['live_secret_key'] ?? ''), 'ps_ok' => class_exists('WC_Gateway_Paystack') || isset(WC()->payment_gateways()->payment_gateways()['paystack']),
                'cod_on' => ($cod['enabled'] ?? 'no') === 'yes', 'webhook' => home_url('/wc-api/Tbz_WC_Paystack_Webhook/')],
            'track' => ['pixel' => (string) get_option('mc_pixel_id', ''), 'token' => mcs_mask(get_option('mc_pixel_token', '')), 'test' => (string) get_option('mc_pixel_test', ''), 'ga' => (string) get_option('mc_ga', ''), 'tt' => (string) get_option('mc_ttpx', '')],
        ];
    }, 'mcs_adm');

    $r('/staff/store', 'POST', function ($q) {
        $sec = (string) $q['section'];
        if ($sec === 'store') {
            $name = sanitize_text_field((string) $q['name']); if ($name) update_option('blogname', $name);
            $ph = preg_replace('/[^\d+]/', '', (string) $q['phone']); if ($ph && strlen(preg_replace('/\D/', '', $ph)) < 10) return new WP_Error('bad', 'That phone number looks too short.', ['status' => 400]); if ($ph) update_option('mc_phone', $ph);
            $em = sanitize_email((string) $q['email']); if ($q['email'] !== '' && !is_email($em)) return new WP_Error('bad', 'That contact email is not valid.', ['status' => 400]); if ($em) update_option('mc_email', $em);
            update_option('woocommerce_store_address', sanitize_text_field((string) $q['address'])); update_option('woocommerce_store_city', sanitize_text_field((string) $q['city']));
            $st = strtoupper(sanitize_key((string) $q['state'])); if ($st && isset((WC()->countries->get_states('NG') ?: [])[$st])) update_option('woocommerce_default_country', 'NG:' . $st);
            update_option('mc_ann', sanitize_text_field((string) $q['ann']));
            foreach (['ig' => 'mc_ig', 'fb' => 'mc_fb', 'tt' => 'mc_tt'] as $k => $o) { $u = trim((string) $q[$k]); if ($u !== '' && !preg_match('#^https?://#', $u)) $u = 'https://' . $u; update_option($o, $u === '' ? '' : esc_url_raw($u)); }
            $free = (float) $q['free'];
            if ($free > 0) { update_option('mc_free_ship', $free);
                foreach (WC_Shipping_Zones::get_zones() as $z) foreach ($z['shipping_methods'] as $m) if ($m->id === 'free_shipping') { update_option($m->get_instance_option_key(), array_merge((array) get_option($m->get_instance_option_key(), []), ['min_amount' => (string) $free, 'requires' => 'min_amount'])); } }
            if (($fn = sanitize_text_field((string) $q['from_name'])) !== '') update_option('woocommerce_email_from_name', $fn);
            $fe = sanitize_email((string) $q['from_email']); if ($fe && is_email($fe)) update_option('woocommerce_email_from_address', $fe);
            WC_Cache_Helper::get_transient_version('shipping', true);
        } elseif ($sec === 'zones') {
            foreach ((array) $q['methods'] as $m) {
                $iid = (int) ($m['iid'] ?? 0); $sm = $iid ? WC_Shipping_Zones::get_shipping_method($iid) : null; if (!$sm) continue;
                $key = $sm->get_instance_option_key(); $opt = (array) get_option($key, []);
                if (isset($m['title']) && trim($m['title']) !== '') $opt['title'] = sanitize_text_field($m['title']);
                if ($sm->id === 'flat_rate' && isset($m['cost'])) $opt['cost'] = (string) max(0, (float) $m['cost']);
                if ($sm->id === 'free_shipping' && isset($m['min'])) $opt['min_amount'] = (string) max(0, (float) $m['min']);
                update_option($key, $opt);
                global $wpdb; $wpdb->update($wpdb->prefix . 'woocommerce_shipping_zone_methods', ['is_enabled' => !empty($m['on']) && $m['on'] !== 'false' ? 1 : 0], ['instance_id' => $iid]);
            }
            foreach ((array) $q['names'] as $zid => $zn) { $zn = sanitize_text_field($zn); if ($zn && ($z = WC_Shipping_Zones::get_zone((int) $zid))) { $z->set_zone_name($zn); $z->save(); } }
            WC_Cache_Helper::get_transient_version('shipping', true);
        } elseif ($sec === 'pay') {
            $b = get_option('woocommerce_bacs_settings', []); $b['enabled'] = !empty($q['bacs_on']) ? 'yes' : 'no'; if (isset($q['bacs_desc'])) $b['description'] = sanitize_textarea_field((string) $q['bacs_desc']); update_option('woocommerce_bacs_settings', $b);
            $acc = ['account_name' => sanitize_text_field((string) $q['acc_name']), 'bank_name' => sanitize_text_field((string) $q['acc_bank']), 'account_number' => preg_replace('/\D/', '', (string) $q['acc_number']), 'sort_code' => '', 'iban' => '', 'bic' => ''];
            if ($acc['account_number'] && strlen($acc['account_number']) !== 10) return new WP_Error('bad', 'Nigerian account numbers have 10 digits.', ['status' => 400]);
            update_option('woocommerce_bacs_accounts', $acc['account_number'] ? [$acc] : []);
            $ps = (array) get_option('woocommerce_paystack_settings', []);
            $ps['testmode'] = !empty($q['ps_test']) ? 'yes' : 'no';
            foreach (['ps_test_pk' => ['test_public_key', 'pk_test_'], 'ps_live_pk' => ['live_public_key', 'pk_live_'], 'ps_test_sk' => ['test_secret_key', 'sk_test_'], 'ps_live_sk' => ['live_secret_key', 'sk_live_']] as $in => $d) {
                $v = trim((string) ($q[$in] ?? '')); if ($v === '' || strpos($v, '••••') === 0) continue;
                if ($v === '-') { $ps[$d[0]] = ''; continue; }
                if (strpos($v, $d[1]) !== 0 || !preg_match('/^[a-z]{2}_(test|live)_[A-Za-z0-9]+$/', $v)) return new WP_Error('bad', 'That key should start with ' . $d[1] . '. Copy it again from Paystack, Settings, API Keys.', ['status' => 400]);
                $ps[$d[0]] = $v;
            }
            $want = !empty($q['ps_on']);
            if ($want) { $mode = $ps['testmode'] === 'yes' ? 'test' : 'live'; if (empty($ps[$mode . '_public_key']) || empty($ps[$mode . '_secret_key'])) return new WP_Error('bad', 'Add both ' . $mode . ' keys before switching Paystack on.', ['status' => 400]); }
            $ps['enabled'] = $want ? 'yes' : 'no'; if (empty($ps['title'])) $ps['title'] = 'Pay with card, bank or USSD'; if (empty($ps['payment_page'])) $ps['payment_page'] = '';
            update_option('woocommerce_paystack_settings', $ps);
            $cod = (array) get_option('woocommerce_cod_settings', []); $cod['enabled'] = !empty($q['cod_on']) ? 'yes' : 'no'; if (empty($cod['title'])) $cod['title'] = 'Pay on delivery'; update_option('woocommerce_cod_settings', $cod);
            if (!$want && empty($q['bacs_on']) && empty($q['cod_on'])) return new WP_Error('bad', 'Keep at least one way to pay switched on.', ['status' => 400]);
        } elseif ($sec === 'track') {
            $px = preg_replace('/\D/', '', (string) $q['pixel']); if ($px !== '' && strlen($px) < 10) return new WP_Error('bad', 'That Meta pixel ID looks too short. It is the long number in Meta Events Manager.', ['status' => 400]); update_option('mc_pixel_id', $px);
            $tk = trim((string) ($q['token'] ?? '')); if ($tk === '-') update_option('mc_pixel_token', '', false); elseif ($tk !== '' && strpos($tk, '••••') !== 0) { if (!preg_match('/^[A-Za-z0-9_-]{40,}$/', $tk)) return new WP_Error('bad', 'That access token looks wrong. It is the long code from Events Manager, Settings, Conversions API, Generate access token.', ['status' => 400]); update_option('mc_pixel_token', $tk, false); }
            $tc = preg_replace('/[^A-Za-z0-9_]/', '', (string) ($q['testcode'] ?? '')); update_option('mc_pixel_test', $tc, false);
            $ga = strtoupper(trim((string) $q['ga'])); if ($ga !== '' && !preg_match('/^G-[A-Z0-9]{4,}$/', $ga)) return new WP_Error('bad', 'Google Analytics IDs look like G-XXXXXXX.', ['status' => 400]); update_option('mc_ga', $ga);
            $tt = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $q['tt'])); if ($tt !== '' && strlen($tt) < 10) return new WP_Error('bad', 'That TikTok pixel ID looks too short.', ['status' => 400]); update_option('mc_ttpx', $tt);
        } else return new WP_Error('bad', 'Unknown section', ['status' => 400]);
        if (function_exists('mcs_log')) mcs_log('Shop settings updated (' . $sec . ')', 'settings');
        if (function_exists('litespeed_purge_all')) litespeed_purge_all(); do_action('litespeed_purge_all'); wp_cache_flush();
        return ['ok' => true];
    }, 'mcs_adm');

    $r('/staff/track/test', 'POST', function () {
        if (!mcp_id()) return new WP_Error('bad', 'Save your pixel ID first.', ['status' => 400]);
        if (!mcp_token()) return new WP_Error('bad', 'Save your access token first.', ['status' => 400]);
        $res = mcp_capi([['PageView', ['test' => 'staff'], 'qa' . wp_generate_password(8, false)]], true);
        if (empty($res['ok'])) return new WP_Error('fb', $res['msg'] ?? 'Facebook did not accept the test.', ['status' => 400]);
        return $res;
    }, 'mcs_adm');

    /* ---------- products ---------- */
    $r('/staff/piece/new', 'POST', function ($q) {
        if (trim((string) $q['name']) === '') return new WP_Error('bad', 'Give the piece a name.', ['status' => 400]);
        if (!is_numeric($q['price'] ?? '') || (float) $q['price'] <= 0) return new WP_Error('bad', 'Add a price.', ['status' => 400]);
        $p = new WC_Product_Simple(); $p->set_status('draft'); $p->save();
        $res = mcs_apply_piece($p, $q); if (is_wp_error($res)) { wp_delete_post($p->get_id(), true); return $res; }
        if (function_exists('mcs_log')) mcs_log('Added ' . $p->get_name(), 'product');
        return ['id' => $p->get_id()];
    });
    $r('/staff/piece/(?P<id>\d+)/delete', 'POST', function ($q) {
        $p = wc_get_product((int) $q['id']); if (!$p) return new WP_Error('nf', 'Not found', ['status' => 404]);
        $n = $p->get_name(); wp_trash_post($p->get_id()); if (function_exists('mcs_log')) mcs_log('Deleted ' . $n, 'product');
        return ['ok' => true];
    });
    $r('/staff/upload', 'POST', function ($q) {
        if (empty($_FILES['file'])) return new WP_Error('bad', 'No photo received.', ['status' => 400]);
        $t = wp_check_filetype_and_ext($_FILES['file']['tmp_name'], $_FILES['file']['name']);
        if (!in_array($t['type'], ['image/jpeg', 'image/png', 'image/webp'], true)) return new WP_Error('bad', 'Use a JPG, PNG or WEBP photo.', ['status' => 400]);
        if ($_FILES['file']['size'] > 12 * 1048576) return new WP_Error('bad', 'That photo is too large (max 12 MB).', ['status' => 400]);
        require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
        $id = media_handle_upload('file', 0); if (is_wp_error($id)) return $id;
        return ['id' => $id, 'url' => wp_get_attachment_image_url($id, 'medium')];
    });
    $r('/staff/cats', 'GET', function () { $c = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]); return is_array($c) ? array_values(array_map(fn($t) => ['id' => $t->term_id, 'name' => $t->name], array_filter($c, fn($t) => $t->slug !== 'uncategorized'))) : []; });
    $r('/staff/category', 'POST', function ($q) {
        $n = sanitize_text_field((string) $q['name']); if (!$n) return new WP_Error('bad', 'Name the category.', ['status' => 400]);
        $t = term_exists($n, 'product_cat') ?: wp_insert_term($n, 'product_cat'); if (is_wp_error($t)) return $t;
        return ['id' => (int) $t['term_id'], 'name' => $n];
    });

    $r('/staff/order/(?P<id>\d+)/delete', 'POST', function ($q) {
        $o = wc_get_order((int) $q['id']); if (!$o) return new WP_Error('nf', 'Order not found', ['status' => 404]);
        if (in_array($o->get_status(), ['pending', 'on-hold', 'processing'], true)) $o->update_status('cancelled', 'Cancelled before deleting, by ' . wp_get_current_user()->display_name . '.');
        $n = $o->get_order_number(); $o->delete(false);
        if (function_exists('mcs_log')) mcs_log('Order #' . $n . ' deleted', 'order');
        return ['ok' => true];
    });

    /* ---------- customers ---------- */
    $r('/staff/customer/save', 'POST', function ($q) {
        $key = strtolower(sanitize_text_field((string) $q['key'])); $name = sanitize_text_field((string) $q['name']); $email = strtolower(sanitize_email((string) $q['email']));
        $phone = sanitize_text_field((string) $q['phone']); $addr = sanitize_textarea_field((string) $q['address']); $city = sanitize_text_field((string) $q['city']);
        if (!$name) return new WP_Error('bad', 'Add the customer name.', ['status' => 400]);
        if ($q['email'] !== '' && !is_email($email)) return new WP_Error('bad', 'That email is not valid.', ['status' => 400]);
        if (!$email && !$phone) return new WP_Error('bad', 'Add an email or a phone number.', ['status' => 400]);
        $parts = explode(' ', $name, 2); $uid = 0;
        if ($key && strpos($key, 'tel:') !== 0 && ($u = get_user_by('email', $key))) $uid = $u->ID;
        if (!$uid && $email && ($u = get_user_by('email', $email))) $uid = $u->ID;
        if ($uid && array_intersect(['administrator', 'shop_manager', 'mariam_staff'], get_userdata($uid)->roles)) return new WP_Error('bad', 'That email belongs to a staff account.', ['status' => 400]);
        if (!$uid && $email) {
            $uid = wc_create_new_customer($email, '', wp_generate_password(20), ['first_name' => $parts[0], 'last_name' => $parts[1] ?? '']);
            if (is_wp_error($uid)) return $uid; update_user_meta($uid, 'mc_pw_unset', 1);
        }
        if ($uid) {
            $upd = ['ID' => $uid, 'first_name' => $parts[0], 'last_name' => $parts[1] ?? '', 'display_name' => $name];
            if ($email && $email !== strtolower(get_userdata($uid)->user_email)) { if (email_exists($email)) return new WP_Error('bad', 'Another account already uses that email.', ['status' => 400]); $upd['user_email'] = $email; }
            wp_update_user($upd);
            foreach (['billing_first_name' => $parts[0], 'billing_last_name' => $parts[1] ?? '', 'billing_phone' => $phone, 'billing_address_1' => $addr, 'billing_city' => $city, 'billing_email' => $email ?: get_userdata($uid)->user_email] as $k => $v) update_user_meta($uid, $k, $v);
            if (!empty($q['invite']) && $q['invite'] !== 'false' && function_exists('mc_magic_link')) {
                $m = WC()->mailer(); $link = mc_magic_link($uid);
                $m->send(get_userdata($uid)->user_email, 'Your Mariam Collectionzz account', $m->wrap_message('Welcome', '<p>Hello ' . esc_html($parts[0]) . ',</p><p>We have made you an account so you can follow your orders, save your measurements and see offers.</p><p><a href="' . esc_url($link) . '" style="display:inline-block;padding:13px 26px;border-radius:30px;background:#612f46;color:#fff;text-decoration:none;font-weight:600">Open my account</a></p><p style="color:#8a7880;font-size:13px">This link signs you in without a password. It works once.</p>'));
            }
        }
        $ckey = $email ?: 'tel:' . preg_replace('/\D/', '', $phone);
        $cs = get_option('mcs_contacts', []);
        if ($key && $key !== $ckey) unset($cs[$key]);
        if (!$uid) $cs[$ckey] = ['email' => $email, 'name' => $name, 'phone' => $phone, 'address' => $addr, 'city' => $city, 'added' => current_time('mysql')];
        else unset($cs[$ckey]);
        update_option('mcs_contacts', $cs, false);
        $h = get_option('mcs_hidden', []); unset($h[$ckey]); update_option('mcs_hidden', $h, false);
        if (!empty($q['stage']) && array_key_exists($q['stage'], mcs_stages())) { $crm = get_option('mcs_crm', []); $crm[$ckey] = array_merge($crm[$ckey] ?? [], ['stage' => $q['stage']]); update_option('mcs_crm', $crm, false); }
        return ['ok' => true, 'key' => $ckey, 'uid' => $uid];
    });
    $r('/staff/customer/delete', 'POST', function ($q) {
        $key = strtolower(sanitize_text_field((string) $q['key'])); if (!$key) return new WP_Error('bad', 'Missing customer', ['status' => 400]);
        if (strpos($key, 'tel:') !== 0 && ($u = get_user_by('email', $key))) {
            if (array_diff($u->roles, ['customer', 'subscriber'])) return new WP_Error('bad', 'That is a staff account. Remove it from Team instead.', ['status' => 400]);
            require_once ABSPATH . 'wp-admin/includes/user.php'; wp_delete_user($u->ID);
        }
        $cs = get_option('mcs_contacts', []); unset($cs[$key]); update_option('mcs_contacts', $cs, false);
        $crm = get_option('mcs_crm', []); unset($crm[$key]); update_option('mcs_crm', $crm, false);
        $s = get_option('mc_subscribers', []); if (isset($s[$key])) { unset($s[$key]); update_option('mc_subscribers', $s, false); }
        $h = get_option('mcs_hidden', []); $h[$key] = current_time('mysql'); update_option('mcs_hidden', $h, false);
        if (function_exists('mcs_log')) mcs_log('Customer removed', 'customer');
        return ['ok' => true];
    });

    /* ---------- email marketing ---------- */
    $r('/staff/mail', 'GET', function () {
        $cnt = []; foreach (['all', 'buyers', 'vip', 'customer', 'lead', 'subs'] as $a) $cnt[$a] = count(mcs_audience($a));
        $ids = array_reverse((array) get_option('mcs_camps', [])); $list = [];
        foreach (array_slice($ids, 0, 30) as $id) { $c = get_option('mcs_camp_' . $id); if ($c) $list[] = ['id' => $id, 'subject' => $c['subject'], 'aud' => $c['aud'], 'total' => count($c['to']), 'sent' => $c['sent'], 'failed' => $c['failed'], 'status' => $c['status'], 'at' => wp_date('j M Y, g:i A', strtotime($c['at']))]; }
        return ['counts' => $cnt, 'camps' => $list, 'unsubs' => count((array) get_option('mc_unsubs', [])), 'me' => wp_get_current_user()->user_email];
    });
    $r('/staff/mail', 'POST', function ($q) {
        $c = ['subject' => sanitize_text_field((string) $q['subject']), 'heading' => sanitize_text_field((string) $q['heading']), 'body' => sanitize_textarea_field((string) $q['body']),
            'btn' => sanitize_text_field((string) $q['btn']), 'link' => esc_url_raw((string) $q['link']), 'image' => esc_url_raw((string) $q['image']), 'pieces' => array_slice(array_map('intval', (array) $q['pieces']), 0, 6)];
        if (!$c['subject'] || !$c['body']) return new WP_Error('bad', 'Add a subject and a message.', ['status' => 400]);
        if ($c['btn'] && !$c['link']) $c['link'] = home_url('/shop/');
        if (!empty($q['test'])) {
            $to = sanitize_email((string) $q['test_to']) ?: wp_get_current_user()->user_email; if (!is_email($to)) return new WP_Error('bad', 'Add an email for the test.', ['status' => 400]);
            return mcs_mail_send_one($c, $to, wp_get_current_user()->first_name) ? ['ok' => true, 'to' => $to] : new WP_Error('mail', 'The test email could not be sent. Check the sender email in Settings.', ['status' => 500]);
        }
        $aud = in_array($q['aud'], ['all', 'buyers', 'vip', 'customer', 'lead', 'subs'], true) ? $q['aud'] : 'all';
        $to = mcs_audience($aud); if (!$to) return new WP_Error('bad', 'Nobody in that group has an email yet.', ['status' => 400]);
        $id = time() . wp_rand(10, 99);
        update_option('mcs_camp_' . $id, $c + ['aud' => $aud, 'to' => $to, 'pos' => 0, 'sent' => 0, 'failed' => 0, 'status' => 'sending', 'at' => current_time('mysql'), 'by' => wp_get_current_user()->display_name], false);
        $all = (array) get_option('mcs_camps', []); $all[] = $id; update_option('mcs_camps', array_slice($all, -60), false);
        if (function_exists('mcs_log')) mcs_log('Email "' . $c['subject'] . '" to ' . count($to) . ' people', 'settings');
        $c2 = mcs_mail_batch($id, 15);
        return ['id' => $id, 'total' => count($to), 'sent' => $c2['sent'], 'done' => $c2['status'] === 'done'];
    });
    $r('/staff/mail/(?P<id>\d+)/next', 'POST', function ($q) {
        $c = mcs_mail_batch(sanitize_key($q['id']), 15); if (!$c) return new WP_Error('nf', 'Not found', ['status' => 404]);
        return ['total' => count($c['to']), 'sent' => $c['sent'], 'failed' => $c['failed'], 'pos' => $c['pos'], 'done' => $c['status'] === 'done'];
    });
});

/* staff never land on the customer dashboard: send them to the staff portal */
add_action('template_redirect', function () {
    if (!is_user_logged_in() || !mcs_can() || !function_exists('is_account_page') || !is_account_page() || isset($_GET['customer'])) return;
    if (is_wc_endpoint_url()) return;
    wp_safe_redirect(mcs_url()); exit;
}, 5);
