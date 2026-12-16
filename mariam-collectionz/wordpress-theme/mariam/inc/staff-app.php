<?php
/* Mariam Collectionzz staff app at /staff/ + customer messages & measurements API */
if (!defined('ABSPATH')) exit;

function mcs_can() { return current_user_can('manage_woocommerce'); }
function mcs_url() { return home_url('/staff/'); }

/* the /staff/ page exists, never cached, never indexed */
add_action('init', function () {
    if (get_option('mcs_page_v') == 1) return;
    if (!get_page_by_path('staff')) wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'staff', 'post_title' => 'Staff', 'post_content' => '']);
    update_option('mcs_page_v', 1);
});
add_filter('wp_sitemaps_posts_query_args', function ($a, $t) { if ($t === 'page' && ($p = get_page_by_path('staff'))) $a['post__not_in'] = array_merge($a['post__not_in'] ?? [], [$p->ID]); return $a; }, 10, 2);

add_action('template_redirect', function () {
    if (!is_page('staff')) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    nocache_headers(); header('X-Robots-Tag: noindex, nofollow');
    $d = get_template_directory(); $u = get_template_directory_uri();
    $css = $u . '/staff-app.css?v=' . filemtime($d . '/staff-app.css');
    $logo = mc_img('logo.png'); $logo_w = mc_img('logo-white.png');
    if ($id = get_theme_mod('custom_logo')) $logo = wp_get_attachment_image_url($id, 'medium');
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Staff · Mariam Collectionzz</title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Marcellus&family=Red+Hat+Text:wght@400;500;600;700&display=swap"><link rel="stylesheet" href="<?php echo esc_url($css); ?>"><?php if (function_exists('get_site_icon_url') && get_site_icon_url()) echo '<link rel="icon" href="' . esc_url(get_site_icon_url(64)) . '">'; ?></head><body class="mcs">
<?php
    if (!is_user_logged_in() || !mcs_can()) {
        echo '<div class="mcs-login"><div class="mcs-lcard">';
        if ($logo) echo '<img class="mcs-llogo" src="' . esc_url($logo) . '" alt="Mariam Collectionzz">';
        echo '<p class="mcs-eyebrow">Mariam Collectionzz · Staff</p><h1>Staff sign in</h1>';
        if (is_user_logged_in()) echo '<p class="mcs-note">You are signed in with a customer account. <a href="' . esc_url(wp_logout_url(mcs_url())) . '">Sign out</a> and use your staff email.</p>';
        else { echo '<p class="mcs-muted">Use the email and password from your staff invite.</p>'; wp_login_form(['redirect' => mcs_url(), 'label_username' => 'Email', 'remember' => true, 'label_log_in' => 'Sign in']); echo '<p class="mcs-small"><a href="' . esc_url(wp_lostpassword_url(mcs_url())) . '">Forgot your password?</a></p>'; }
        echo '<p class="mcs-small"><a href="' . esc_url(home_url('/')) . '">← Back to the shop</a></p></div></div></body></html>';
        exit;
    }
    $me = wp_get_current_user();
    $cfg = [
        'api' => esc_url_raw(rest_url('mc/v1/staff/')), 'nonce' => wp_create_nonce('wp_rest'),
        'me' => $me->first_name ?: $me->display_name, 'admin' => current_user_can('manage_options'),
        'logout' => wp_logout_url(mcs_url()), 'shop' => home_url('/'), 'logo' => $logo, 'logo_w' => $logo_w,
        'wpadmin' => current_user_can('manage_options') ? admin_url() : '', 'phone' => MC_PHONE,
        'channels' => mcs_channels(), 'methods' => mcs_methods(),
    ];
    echo '<div id="mcs-app"><p class="mcs-muted" style="padding:40px">Loading…</p></div>';
    echo '<script>window.MCS=' . wp_json_encode($cfg) . ';</script>';
    echo '<script src="' . esc_url($u . '/staff-app.js?v=' . filemtime($d . '/staff-app.js')) . '"></script></body></html>';
    exit;
}, 1);

/* staff land on /staff/ after signing in */
add_filter('login_redirect', function ($to, $req, $user) {
    if ($user instanceof WP_User && array_intersect(['mariam_staff', 'shop_manager', 'administrator'], (array) $user->roles)) return mcs_url();
    return $to;
}, 20, 3);
add_filter('woocommerce_login_redirect', function ($to, $user) {
    if (array_intersect(['mariam_staff', 'shop_manager', 'administrator'], (array) $user->roles)) return mcs_url();
    return $to;
}, 20, 2);

function mcs_channels() { return ['website' => 'Website', 'whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'walkin' => 'Walk-in', 'phone' => 'Phone call', 'tiktok' => 'TikTok', 'other' => 'Other']; }
function mcs_methods() { return ['transfer' => 'Bank transfer', 'pos' => 'POS', 'cash' => 'Cash', 'paystack' => 'Paystack link']; }
function mcs_stages() { return ['lead' => 'New lead', 'contacted' => 'Contacted', 'customer' => 'Customer', 'vip' => 'VIP']; }
function mcs_status_label($s) {
    return ['pending' => 'Awaiting payment', 'on-hold' => 'Awaiting payment', 'processing' => 'Paid · to pack', 'shipped' => 'Shipped', 'completed' => 'Delivered', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded', 'failed' => 'Failed', 'checkout-draft' => 'Draft'][$s] ?? ucfirst($s);
}
function mcs_paid_statuses() { return ['processing', 'shipped', 'completed']; }
function mcs_channel($o) { $c = $o->get_meta('_mc_channel'); return $c ?: 'website'; }

function mcs_order_row($o) {
    $n = 0; foreach ($o->get_items() as $i) $n += $i->get_quantity();
    return ['id' => $o->get_id(), 'num' => $o->get_order_number(), 'date' => $o->get_date_created() ? $o->get_date_created()->date_i18n('j M, g:i A') : '',
        'ts' => $o->get_date_created() ? $o->get_date_created()->getTimestamp() : 0,
        'name' => trim($o->get_formatted_billing_full_name()) ?: 'Guest', 'phone' => $o->get_billing_phone(), 'email' => $o->get_billing_email(),
        'items' => $n, 'total' => (float) $o->get_total(), 'cur' => $o->get_currency(), 'status' => $o->get_status(), 'label' => mcs_status_label($o->get_status()),
        'channel' => mcs_channel($o), 'method' => $o->get_payment_method_title()];
}
function mcs_order_full($o) {
    $r = mcs_order_row($o); $items = [];
    foreach ($o->get_items() as $it) {
        $p = $it->get_product(); $size = '';
        foreach ($it->get_formatted_meta_data('') as $m) $size .= ($size ? ', ' : '') . wp_strip_all_tags($m->display_key . ': ' . $m->display_value);
        $items[] = ['name' => $it->get_name(), 'qty' => $it->get_quantity(), 'total' => (float) $it->get_total(), 'meta' => $size, 'img' => $p ? get_the_post_thumbnail_url($p->get_id(), 'thumbnail') : ''];
    }
    $notes = array_map(fn($n) => ['text' => wp_strip_all_tags($n->content), 'date' => $n->date_created->date_i18n('j M, g:i A'), 'by' => $n->added_by, 'customer' => (bool) $n->customer_note], wc_get_order_notes(['order_id' => $o->get_id()]));
    $addr = $o->get_formatted_shipping_address() ?: $o->get_formatted_billing_address();
    return $r + ['lines' => $items, 'subtotal' => (float) $o->get_subtotal(), 'shipping' => (float) $o->get_shipping_total(), 'ship_method' => $o->get_shipping_method(),
        'address' => wp_strip_all_tags(str_replace('<br/>', "\n", (string) $addr)), 'customer_note' => $o->get_customer_note(), 'notes' => $notes, 'tracking' => $o->get_meta('_mc_tracking'), 'staff' => $o->get_meta('_mc_staff'), 'discount' => abs(array_sum(array_map(fn($f) => min(0, (float) $f->get_total()), $o->get_fees()))) + (float) $o->get_discount_total()];
}
function mcs_enquiries() {
    $en = get_option('mc_enquiries', []); $st = get_option('mcs_enq_status', []); $out = [];
    foreach ((array) $en as $q) { $id = substr(md5(($q['t'] ?? '') . ($q['email'] ?? '') . ($q['msg'] ?? '')), 0, 10); $out[] = ['id' => $id, 'when' => $q['t'] ?? '', 'name' => $q['name'] ?? '', 'phone' => $q['phone'] ?? '', 'email' => $q['email'] ?? '', 'topic' => $q['topic'] ?? '', 'msg' => $q['msg'] ?? '', 'status' => $st[$id] ?? 'new']; }
    return $out;
}
function mcs_low_stock() {
    $out = [];
    foreach (wc_get_products(['limit' => 200, 'status' => 'publish', 'manage_stock' => true, 'orderby' => 'title', 'order' => 'ASC']) as $p) { $q = (int) $p->get_stock_quantity(); if ($q <= 2) $out[] = ['id' => $p->get_id(), 'name' => $p->get_name(), 'stock' => $q, 'img' => get_the_post_thumbnail_url($p->get_id(), 'thumbnail')]; }
    return $out;
}
function mcs_sum($orders) { return array_sum(array_map(fn($o) => (float) $o->get_total(), $orders)); }
function mcs_unread_threads() { return count(get_users(['meta_key' => 'mc_msgs_staff_unread', 'meta_value' => '1', 'fields' => 'ID'])); }

/* -------- REST -------- */
add_action('rest_api_init', function () {
    $ns = 'mc/v1'; $p = 'mcs_can';
    $r = function ($path, $m, $cb, $perm = 'mcs_can') use ($ns) { register_rest_route($ns, $path, ['methods' => $m, 'callback' => $cb, 'permission_callback' => $perm]); };

    $r('/staff/overview', 'GET', function () {
        $tz = wp_timezone(); $today = (new DateTime('today', $tz))->getTimestamp(); $month = (new DateTime('first day of this month 00:00', $tz))->getTimestamp();
        $paid = mcs_paid_statuses();
        $c = fn($s) => count(wc_get_orders(['status' => $s, 'limit' => -1, 'return' => 'ids']));
        $en = array_filter(mcs_enquiries(), fn($e) => $e['status'] === 'new');
        return ['sales_today' => mcs_sum(wc_get_orders(['status' => $paid, 'limit' => -1, 'date_created' => '>=' . $today])),
            'sales_month' => mcs_sum(wc_get_orders(['status' => $paid, 'limit' => -1, 'date_created' => '>=' . $month])),
            'orders_today' => count(wc_get_orders(['limit' => -1, 'return' => 'ids', 'date_created' => '>=' . $today])),
            'awaiting' => $c(['pending', 'on-hold']), 'topack' => $c('processing'), 'shipped' => $c('shipped'),
            'enquiries' => count($en), 'messages' => mcs_unread_threads(), 'low' => mcs_low_stock(),
            'action' => array_map('mcs_order_row', wc_get_orders(['status' => ['pending', 'on-hold', 'processing'], 'limit' => 8, 'orderby' => 'date', 'order' => 'ASC'])),
            'recent' => array_map('mcs_order_row', wc_get_orders(['limit' => 8]))];
    });

    $r('/staff/orders', 'GET', function ($q) {
        $map = ['awaiting' => ['pending', 'on-hold'], 'topack' => ['processing'], 'shipped' => ['shipped'], 'delivered' => ['completed'], 'cancelled' => ['cancelled', 'refunded', 'failed']];
        $args = ['limit' => 30, 'page' => max(1, (int) $q['page']), 'paginate' => true, 'status' => $map[$q['status']] ?? array_keys(wc_get_order_statuses())];
        if ($s = sanitize_text_field((string) $q['q'])) { if (ctype_digit(ltrim($s, '#'))) $args['id'] = [(int) ltrim($s, '#')]; else $args['s'] = $s; }
        if (!empty($args['id'])) { $o = wc_get_order($args['id'][0]); return ['orders' => $o ? [mcs_order_row($o)] : [], 'pages' => 1]; }
        if (!empty($args['s'])) { $args['field_query'] = []; $args['billing_first_name'] = ''; unset($args['billing_first_name']); }
        $res = wc_get_orders($args);
        $rows = array_map('mcs_order_row', $res->orders);
        if (!empty($args['s'])) { $needle = strtolower($args['s']); $all = wc_get_orders(['limit' => 300, 'status' => $args['status']]); $rows = array_values(array_map('mcs_order_row', array_filter($all, fn($o) => strpos(strtolower($o->get_formatted_billing_full_name() . ' ' . $o->get_billing_phone() . ' ' . $o->get_billing_email()), $needle) !== false))); return ['orders' => array_slice($rows, 0, 60), 'pages' => 1]; }
        return ['orders' => $rows, 'pages' => (int) $res->max_num_pages];
    });

    $r('/staff/order/(?P<id>\d+)', 'GET', function ($q) { $o = wc_get_order((int) $q['id']); return $o ? mcs_order_full($o) : new WP_Error('nf', 'Order not found', ['status' => 404]); });

    $r('/staff/order/(?P<id>\d+)/status', 'POST', function ($q) {
        $o = wc_get_order((int) $q['id']); if (!$o) return new WP_Error('nf', 'Order not found', ['status' => 404]);
        $to = sanitize_key($q['status']); if (!in_array($to, ['processing', 'shipped', 'completed', 'cancelled', 'on-hold'], true)) return new WP_Error('bad', 'Unknown status', ['status' => 400]);
        $me = wp_get_current_user()->display_name;
        if ($to === 'shipped' && ($t = sanitize_text_field((string) $q['tracking']))) { $o->update_meta_data('_mc_tracking', $t); $o->add_order_note('Delivery update: ' . $t, 1); }
        $o->update_status($to, sprintf('%s marked this order "%s".', $me, mcs_status_label($to)));
        return mcs_order_full(wc_get_order($o->get_id()));
    });

    $r('/staff/order/(?P<id>\d+)/note', 'POST', function ($q) {
        $o = wc_get_order((int) $q['id']); $t = sanitize_textarea_field((string) $q['text']);
        if (!$o || !$t) return new WP_Error('bad', 'Write a note first', ['status' => 400]);
        $o->add_order_note($t, !empty($q['customer']) ? 1 : 0, true);
        return mcs_order_full($o);
    });

    $r('/staff/products', 'GET', function ($q) {
        $args = ['limit' => 200, 'status' => ['publish', 'draft'], 'orderby' => 'date', 'order' => 'DESC'];
        if ($s = sanitize_text_field((string) $q['q'])) $args['s'] = $s;
        $out = [];
        foreach (wc_get_products($args) as $p) {
            $out[] = ['id' => $p->get_id(), 'name' => $p->get_name(), 'price' => (float) $p->get_regular_price(), 'sale' => $p->get_sale_price() === '' ? null : (float) $p->get_sale_price(),
                'stock' => $p->managing_stock() ? (int) $p->get_stock_quantity() : null, 'instock' => $p->is_in_stock(), 'img' => get_the_post_thumbnail_url($p->get_id(), 'medium_large'), 'th' => get_the_post_thumbnail_url($p->get_id(), 'thumbnail'),
                'sizes' => function_exists('mc_sizes') ? mc_sizes($p->get_id()) : [], 'cat' => implode(', ', wp_list_pluck(get_the_terms($p->get_id(), 'product_cat') ?: [], 'name')),
                'edit' => current_user_can('edit_post', $p->get_id()) ? get_edit_post_link($p->get_id(), 'raw') : '', 'live' => $p->get_status() === 'publish'];
        }
        return $out;
    });

    $r('/staff/product/(?P<id>\d+)', 'POST', function ($q) {
        $p = wc_get_product((int) $q['id']); if (!$p) return new WP_Error('nf', 'Not found', ['status' => 404]);
        if (isset($q['price']) && $q['price'] !== '' && (float) $q['price'] >= 0) { $p->set_regular_price((string) (float) $q['price']); }
        if (isset($q['stock']) && $q['stock'] !== '' && $q['stock'] !== null) { $p->set_manage_stock(true); $p->set_stock_quantity((int) $q['stock']); $p->set_stock_status((int) $q['stock'] > 0 ? 'instock' : 'outofstock'); }
        $p->save();
        return ['ok' => true, 'price' => (float) $p->get_regular_price(), 'stock' => $p->managing_stock() ? (int) $p->get_stock_quantity() : null];
    });

    $r('/staff/customers', 'GET', function ($q) {
        $crm = get_option('mcs_crm', []); $people = [];
        $add = function ($email, $name, $phone) use (&$people) { $k = strtolower(trim($email)) ?: 'tel:' . preg_replace('/\D/', '', $phone); if ($k === 'tel:') return null; if (!isset($people[$k])) $people[$k] = ['key' => $k, 'email' => $email, 'name' => $name, 'phone' => $phone, 'orders' => 0, 'spent' => 0, 'last' => '', 'last_ts' => 0, 'source' => '', 'uid' => 0]; if (!$people[$k]['name'] && $name) $people[$k]['name'] = $name; if (!$people[$k]['phone'] && $phone) $people[$k]['phone'] = $phone; return $k; };
        foreach (wc_get_orders(['limit' => 1000, 'status' => array_keys(wc_get_order_statuses())]) as $o) {
            $k = $add($o->get_billing_email(), trim($o->get_formatted_billing_full_name()), $o->get_billing_phone()); if (!$k) continue;
            $people[$k]['orders']++; if (in_array($o->get_status(), mcs_paid_statuses(), true)) $people[$k]['spent'] += (float) $o->get_total();
            $ts = $o->get_date_created() ? $o->get_date_created()->getTimestamp() : 0; if ($ts > $people[$k]['last_ts']) { $people[$k]['last_ts'] = $ts; $people[$k]['last'] = wp_date('j M Y', $ts); }
            if (!$people[$k]['source']) $people[$k]['source'] = mcs_channel($o); if ($o->get_customer_id()) $people[$k]['uid'] = $o->get_customer_id();
        }
        foreach (get_users(['role__in' => ['customer', 'subscriber'], 'number' => 1000]) as $u) { $k = $add($u->user_email, trim($u->first_name . ' ' . $u->last_name) ?: $u->display_name, get_user_meta($u->ID, 'billing_phone', true)); if ($k) { $people[$k]['uid'] = $u->ID; if (!$people[$k]['source']) $people[$k]['source'] = 'account'; } }
        foreach (mcs_enquiries() as $e) { $k = $add($e['email'], $e['name'], $e['phone']); if ($k && !$people[$k]['source']) $people[$k]['source'] = 'enquiry'; }
        foreach ((array) get_option('mcs_contacts', []) as $c) { $k = $add($c['email'] ?? '', $c['name'] ?? '', $c['phone'] ?? ''); if ($k) { $people[$k]['addr'] = trim(($c['address'] ?? '') . ' ' . ($c['city'] ?? '')); if (!$people[$k]['source']) $people[$k]['source'] = 'added'; } }
        $people = array_diff_key($people, (array) get_option('mcs_hidden', []));
        foreach ($people as $k => &$pp) { $c = $crm[$k] ?? []; $pp['stage'] = $c['stage'] ?? ($pp['orders'] ? ($pp['spent'] >= 500000 ? 'vip' : 'customer') : 'lead'); $pp['note'] = $c['note'] ?? ''; $pp['follow'] = $c['follow'] ?? ''; }
        $list = array_values($people); usort($list, fn($a, $b) => $b['last_ts'] <=> $a['last_ts']);
        return $list;
    });

    $r('/staff/customer', 'GET', function ($q) {
        $k = strtolower(sanitize_text_field((string) $q['key'])); $crm = get_option('mcs_crm', []); $out = ['crm' => $crm[$k] ?? new stdClass(), 'orders' => [], 'measure' => null, 'uid' => 0];
        $email = strpos($k, 'tel:') === 0 ? '' : $k;
        if ($email) { $out['orders'] = array_map('mcs_order_row', wc_get_orders(['billing_email' => $email, 'limit' => 50])); if ($u = get_user_by('email', $email)) { $out['uid'] = $u->ID; $out['measure'] = get_user_meta($u->ID, 'mc_measure', true) ?: null; } }
        return $out;
    });
    $r('/staff/customer', 'POST', function ($q) {
        $k = strtolower(sanitize_text_field((string) $q['key'])); if (!$k) return new WP_Error('bad', 'Missing customer', ['status' => 400]);
        $crm = get_option('mcs_crm', []); $c = $crm[$k] ?? [];
        if (isset($q['stage']) && array_key_exists($q['stage'], mcs_stages())) $c['stage'] = $q['stage'];
        if (isset($q['note'])) $c['note'] = sanitize_textarea_field((string) $q['note']);
        if (isset($q['follow'])) $c['follow'] = sanitize_text_field((string) $q['follow']);
        $c['by'] = wp_get_current_user()->display_name; $c['at'] = current_time('mysql'); $crm[$k] = $c; update_option('mcs_crm', $crm, false);
        return ['ok' => true];
    });

    $r('/staff/enquiries', 'GET', fn() => mcs_enquiries());
    $r('/staff/enquiry', 'POST', function ($q) {
        $st = get_option('mcs_enq_status', []); $id = sanitize_key($q['id']); $s = sanitize_key($q['status']);
        if (!in_array($s, ['new', 'contacted', 'closed'], true)) return new WP_Error('bad', 'Unknown status', ['status' => 400]);
        $st[$id] = $s; update_option('mcs_enq_status', $st, false); return ['ok' => true];
    });

    $r('/staff/messages', 'GET', function () {
        $out = [];
        foreach (get_users(['meta_key' => 'mc_msgs_last', 'orderby' => 'meta_value_num', 'order' => 'DESC', 'number' => 100]) as $u) {
            $m = (array) get_user_meta($u->ID, 'mc_msgs', true); $last = end($m) ?: [];
            $out[] = ['uid' => $u->ID, 'name' => trim($u->first_name . ' ' . $u->last_name) ?: $u->display_name, 'email' => $u->user_email, 'phone' => get_user_meta($u->ID, 'billing_phone', true), 'last' => $last['text'] ?? '', 'when' => isset($last['t']) ? wp_date('j M, g:i A', $last['t']) : '', 'unread' => get_user_meta($u->ID, 'mc_msgs_staff_unread', true) === '1'];
        }
        return $out;
    });
    $r('/staff/messages/(?P<uid>\d+)', 'GET', function ($q) { $uid = (int) $q['uid']; delete_user_meta($uid, 'mc_msgs_staff_unread'); return mcs_thread($uid); });
    $r('/staff/messages/(?P<uid>\d+)', 'POST', function ($q) {
        $uid = (int) $q['uid']; $t = sanitize_textarea_field((string) $q['text']); if (!$t || !get_userdata($uid)) return new WP_Error('bad', 'Write a message first', ['status' => 400]);
        mcs_add_msg($uid, 'shop', $t, wp_get_current_user()->first_name ?: wp_get_current_user()->display_name);
        update_user_meta($uid, 'mc_msgs_cust_unread', '1');
        $u = get_userdata($uid);
        wp_mail($u->user_email, 'New message from Mariam Collectionzz', "Hello " . ($u->first_name ?: '') . ",\n\nYou have a new message from Mariam Collectionzz:\n\n\"" . $t . "\"\n\nReply here: " . wc_get_account_endpoint_url('messages') . "\n\nMariam Collectionzz");
        return mcs_thread($uid);
    });

    $r('/staff/reports', 'GET', function ($q) {
        $tz = wp_timezone(); $range = sanitize_key($q['range'] ?: 'month');
        switch ($range) {
            case 'today': $from = new DateTime('today', $tz); $to = new DateTime('tomorrow', $tz); break;
            case '7d': $from = new DateTime('-6 days 00:00', $tz); $to = new DateTime('tomorrow', $tz); break;
            case 'lastmonth': $from = new DateTime('first day of last month 00:00', $tz); $to = new DateTime('first day of this month 00:00', $tz); break;
            default: $from = new DateTime('first day of this month 00:00', $tz); $to = new DateTime('tomorrow', $tz);
        }
        $orders = wc_get_orders(['status' => mcs_paid_statuses(), 'limit' => -1, 'date_created' => $from->getTimestamp() . '...' . ($to->getTimestamp() - 1)]);
        $days = []; for ($d = clone $from; $d < $to; $d->modify('+1 day')) $days[$d->format('Y-m-d')] = 0;
        $ch = []; $me = []; $top = []; $items = 0; $total = 0;
        foreach ($orders as $o) {
            $t = (float) $o->get_total(); $total += $t; $k = $o->get_date_created()->setTimezone($tz)->format('Y-m-d'); if (isset($days[$k])) $days[$k] += $t;
            $c = mcs_channels()[mcs_channel($o)] ?? 'Website'; $ch[$c] = ($ch[$c] ?? 0) + $t;
            $m = $o->get_payment_method_title() ?: 'Other'; $me[$m] = ($me[$m] ?? 0) + $t;
            foreach ($o->get_items() as $it) { $n = $it->get_name(); $items += $it->get_quantity(); if (!isset($top[$n])) $top[$n] = ['name' => $n, 'qty' => 0, 'total' => 0]; $top[$n]['qty'] += $it->get_quantity(); $top[$n]['total'] += (float) $it->get_total(); }
        }
        usort($top, fn($a, $b) => $b['total'] <=> $a['total']); arsort($ch); arsort($me);
        $series = []; foreach ($days as $k => $v) $series[] = ['d' => wp_date('j M', strtotime($k . ' 12:00')), 'v' => $v];
        return ['total' => $total, 'count' => count($orders), 'avg' => count($orders) ? $total / count($orders) : 0, 'items' => $items, 'series' => $series, 'channels' => $ch, 'methods' => $me, 'top' => array_slice($top, 0, 8)];
    });

    $r('/staff/sale', 'POST', function ($q) {
        $items = (array) $q['items']; $name = sanitize_text_field((string) $q['name']); $phone = sanitize_text_field((string) $q['phone']); $email = sanitize_email((string) $q['email']);
        if (!$items) return new WP_Error('bad', 'Add at least one piece', ['status' => 400]);
        $walk = ($q['channel'] ?? '') === 'walkin';
        if (!$name && $walk) $name = 'Walk-in customer';
        if (!$name || (!$phone && !$walk)) return new WP_Error('bad', 'Add the customer name and phone number', ['status' => 400]);
        $uid = 0; if ($email && ($u = get_user_by('email', $email))) $uid = $u->ID;
        $o = wc_create_order(['customer_id' => $uid, 'created_via' => 'staff']);
        foreach ($items as $it) {
            $p = wc_get_product((int) ($it['id'] ?? 0)); $qty = max(1, (int) ($it['qty'] ?? 1)); if (!$p) continue;
            $args = []; if (isset($it['price']) && $it['price'] !== '') { $line = (float) $it['price'] * $qty; $args = ['subtotal' => $line, 'total' => $line]; }
            $iid = $o->add_product($p, $qty, $args);
            if ($iid && !empty($it['size'])) wc_add_order_item_meta($iid, 'Size', sanitize_text_field($it['size']));
        }
        if (!$o->get_items()) { $o->delete(true); return new WP_Error('bad', 'Those pieces could not be found', ['status' => 400]); }
        $parts = explode(' ', $name, 2);
        $o->set_billing_first_name($parts[0]); $o->set_billing_last_name($parts[1] ?? ''); $o->set_billing_phone($phone); if ($email) $o->set_billing_email($email);
        if ($addr = sanitize_textarea_field((string) $q['address'])) { $o->set_shipping_address_1($addr); $o->set_billing_address_1($addr); }
        $disc = (float) $q['discount']; if ($disc > 0) { $f = new WC_Order_Item_Fee(); $f->set_name('Discount'); $f->set_amount(-$disc); $f->set_total(-$disc); $f->set_tax_status('none'); $o->add_item($f); }
        $fee = (float) $q['delivery']; if ($fee > 0) { $s = new WC_Order_Item_Shipping(); $s->set_method_title('Delivery'); $s->set_total($fee); $o->add_item($s); }
        $ch = array_key_exists($q['channel'], mcs_channels()) ? $q['channel'] : 'other'; $mt = array_key_exists($q['method'], mcs_methods()) ? $q['method'] : 'transfer';
        $o->set_payment_method_title(mcs_methods()[$mt]); $o->update_meta_data('_mc_channel', $ch); $o->update_meta_data('_mc_staff', wp_get_current_user()->display_name);
        if ($n = sanitize_textarea_field((string) $q['note'])) $o->set_customer_note($n);
        $o->calculate_totals(false);
        $o->update_status(!empty($q['paid']) ? (($walk && !$addr && $fee <= 0) ? 'completed' : 'processing') : 'on-hold', sprintf('Recorded by %s (%s sale).', wp_get_current_user()->display_name, mcs_channels()[$ch]));
        if (!empty($q['paid'])) $o->set_date_paid(time());
        $o->save();
        if (function_exists('mcs_log')) mcs_log('Sale recorded #'.$o->get_order_number().' · ₦'.number_format((float)$o->get_total()).' · '.mcs_channels()[$ch], 'order');
        return mcs_order_full(wc_get_order($o->get_id()));
    });

    $adm = fn() => current_user_can('manage_options');
    $r('/staff/team', 'GET', function () {
        return array_map(fn($u) => ['id' => $u->ID, 'name' => $u->display_name, 'email' => $u->user_email, 'role' => in_array('shop_manager', $u->roles, true) ? 'Manager' : 'Staff', 'since' => wp_date('j M Y', strtotime($u->user_registered))], get_users(['role__in' => ['mariam_staff', 'shop_manager']]));
    }, $adm);
    $r('/staff/team', 'POST', function ($q) {
        $email = sanitize_email((string) $q['email']); $name = sanitize_text_field((string) $q['name']); $role = $q['role'] === 'manager' ? 'shop_manager' : 'mariam_staff';
        if (!is_email($email) || !$name) return new WP_Error('bad', 'Add a name and a valid email', ['status' => 400]);
        if ($u = get_user_by('email', $email)) { if (in_array('administrator', $u->roles, true)) return new WP_Error('bad', 'That email is an admin account', ['status' => 400]); $u->set_role($role); return ['ok' => true, 'existing' => true]; }
        $parts = explode(' ', $name, 2);
        $id = wp_insert_user(['user_login' => sanitize_user(strtok($email, '@') . '_' . wp_generate_password(4, false), true), 'user_email' => $email, 'user_pass' => wp_generate_password(20), 'first_name' => $parts[0], 'last_name' => $parts[1] ?? '', 'display_name' => $name, 'role' => $role]);
        if (is_wp_error($id)) return $id;
        wp_new_user_notification($id, null, 'user');
        return ['ok' => true];
    }, $adm);
    $r('/staff/team/remove', 'POST', function ($q) {
        $u = get_userdata((int) $q['id']); if (!$u || in_array('administrator', $u->roles, true)) return new WP_Error('bad', 'Cannot remove that account', ['status' => 400]);
        $u->set_role('customer'); return ['ok' => true];
    }, $adm);

    $r('/staff/settings', 'GET', fn() => ['pixel' => (string) get_option('mc_pixel_id', '')], $adm);
    $r('/staff/settings', 'POST', function ($q) {
        $px = preg_replace('/\D/', '', (string) ($q['pixel'] ?? ''));
        if ($px !== '' && strlen($px) < 10) return new WP_Error('bad', 'That pixel ID looks too short. It is the long number in Meta Events Manager.', ['status' => 400]);
        update_option('mc_pixel_id', $px); return ['pixel' => $px];
    }, $adm);

    /* customer side: measurements and messages */
    $cust = 'is_user_logged_in';
    $r('/me/measure', 'GET', fn() => get_user_meta(get_current_user_id(), 'mc_measure', true) ?: new stdClass(), $cust);
    $r('/me/measure', 'POST', function ($q) {
        $keys = ['unit', 'bust', 'waist', 'hips', 'shoulder', 'sleeve', 'length', 'height', 'size', 'notes']; $m = [];
        foreach ($keys as $k) $m[$k] = $k === 'notes' ? sanitize_textarea_field((string) $q[$k]) : sanitize_text_field((string) $q[$k]);
        $m['updated'] = wp_date('j M Y'); update_user_meta(get_current_user_id(), 'mc_measure', $m); return $m;
    }, $cust);
    $r('/me/messages', 'GET', function () { delete_user_meta(get_current_user_id(), 'mc_msgs_cust_unread'); return mcs_thread(get_current_user_id()); }, $cust);
    $r('/me/messages', 'POST', function ($q) {
        $t = sanitize_textarea_field((string) $q['text']); if (!$t) return new WP_Error('bad', 'Write a message first', ['status' => 400]);
        $uid = get_current_user_id(); $first = empty(get_user_meta($uid, 'mc_msgs', true));
        mcs_add_msg($uid, 'me', $t); update_user_meta($uid, 'mc_msgs_staff_unread', '1');
        if ($first) mcs_add_msg($uid, 'shop', 'Thank you for your message. Our team will reply here shortly. For anything urgent, call ' . MC_PHONE . '.', 'Mariam Collectionzz');
        return mcs_thread($uid);
    }, $cust);
});

function mcs_add_msg($uid, $from, $text, $by = '') {
    $m = get_user_meta($uid, 'mc_msgs', true); $m = is_array($m) ? $m : [];
    $m[] = ['from' => $from, 'text' => $text, 't' => time(), 'by' => $by]; if (count($m) > 300) $m = array_slice($m, -300);
    update_user_meta($uid, 'mc_msgs', $m); update_user_meta($uid, 'mc_msgs_last', time());
}
function mcs_thread($uid) {
    $m = get_user_meta($uid, 'mc_msgs', true); $m = is_array($m) ? $m : [];
    return array_map(fn($x) => ['from' => $x['from'], 'text' => $x['text'], 'when' => wp_date('j M, g:i A', $x['t']), 'by' => $x['by'] ?? ''], $m);
}

/* staff and admins get a link to the app in wp-admin */
add_action('admin_bar_menu', function ($bar) { if (mcs_can()) $bar->add_node(['id' => 'mcs', 'title' => 'Staff app', 'href' => mcs_url()]); }, 80);
require_once __DIR__ . '/staff-insights.php';
