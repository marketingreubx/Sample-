<?php
if (!defined('ABSPATH')) exit;
add_action('init', function () { add_rewrite_endpoint('wishlist', EP_ROOT | EP_PAGES); });
add_filter('woocommerce_get_query_vars', fn($v) => $v + ['wishlist' => 'wishlist']);
add_filter('woocommerce_account_menu_items', function ($i) {
    return ['dashboard' => 'Overview', 'orders' => 'My orders', 'wishlist' => 'Wishlist', 'edit-address' => 'Addresses', 'edit-account' => 'Account details', 'customer-logout' => 'Sign out'];
});
add_filter('woocommerce_endpoint_wishlist_title', fn() => 'Wishlist');
add_action('woocommerce_account_wishlist_endpoint', function () {
    $ids = mc_wishlist(); echo '<h2>Wishlist</h2>';
    if (!$ids) { echo '<div class="empty">Nothing saved yet. Tap the heart on any piece.<br><a class="btn" style="margin-top:1rem" href="' . esc_url(wc_get_page_permalink('shop')) . '">Shop now</a></div>'; return; }
    echo '<div class="mc-wish">'; foreach ($ids as $id) { $p = wc_get_product($id); if ($p) echo mc_card($p); } echo '</div>';
});
add_action('woocommerce_account_dashboard', function () {
    $u = wp_get_current_user(); $orders = wc_get_customer_order_count($u->ID); $spent = wc_get_customer_total_spent($u->ID);
    $last = wc_get_orders(['customer' => $u->ID, 'limit' => 1]);
    echo '<div class="mc-hello"><h2>Hello, ' . esc_html($u->first_name ?: $u->display_name) . '</h2><p>Track your orders, save pieces you love and manage your details.</p></div>';
    echo '<div class="stats4"><div class="stat"><small>Orders</small><b>' . (int) $orders . '</b></div><div class="stat"><small>Total spent</small><b>' . wc_price($spent) . '</b></div><div class="stat"><small>Wishlist</small><b>' . count(mc_wishlist()) . '</b></div></div>';
    if ($last) { $o = $last[0]; echo '<div class="panel2"><h3>Latest order #' . $o->get_order_number() . '</h3>'; mc_tracker($o); echo '<a class="btn ghost" href="' . esc_url($o->get_view_order_url()) . '">View order</a></div>'; }
    else echo '<div class="panel2 empty">No orders yet.</div>';
    echo '<div class="mc-note">Need help? Call <a href="tel:+234' . ltrim(MC_PHONE, '0') . '"><b>' . MC_PHONE . '</b></a></div>';
});
function mc_tracker($o) {
    $steps = ['pending' => 'Placed', 'processing' => 'Paid', 'shipped' => 'Shipped', 'completed' => 'Delivered'];
    $st = $o->get_status(); $idx = array_search($st, array_keys($steps)); if ($st === 'on-hold') $idx = 0;
    if (in_array($st, ['cancelled', 'refunded', 'failed'], true)) { echo '<span class="st cancelled">' . esc_html(wc_get_order_status_name($st)) . '</span>'; return; }
    echo '<div class="tl">'; $i = 0; foreach ($steps as $k => $l) { echo '<div class="' . ($idx !== false && $i <= $idx ? 'done' : '') . '">' . esc_html($l) . '</div>'; $i++; } echo '</div>';
    if ($t = $o->get_meta('_mc_tracking')) echo '<div class="mc-note">Delivery update: ' . esc_html($t) . '</div>';
}
add_action('woocommerce_view_order', fn($id) => mc_tracker(wc_get_order($id)), 5);
add_filter('woocommerce_my_account_my_orders_columns', fn($c) => $c);
add_action('woocommerce_register_form', function () { echo '<p class="mc-note">Create an account to track orders and save your wishlist.</p>'; });
add_filter('login_redirect', function ($to, $req, $user) {
    if ($user instanceof WP_User && !is_wp_error($user)) { if (array_intersect(['mariam_staff', 'shop_manager', 'administrator'], $user->roles)) return admin_url('admin.php?page=mc-portal'); return wc_get_page_permalink('myaccount'); }
    return $to;
}, 10, 3);
add_filter('woocommerce_login_redirect', function ($to, $user) { if (array_intersect(['mariam_staff', 'shop_manager', 'administrator'], (array) $user->roles)) return admin_url('admin.php?page=mc-portal'); return $to; }, 10, 2);
add_action('admin_init', function () {
    if (wp_doing_ajax() || current_user_can('edit_posts') || current_user_can('manage_woocommerce')) return;
    wp_safe_redirect(wc_get_page_permalink('myaccount')); exit;
});
