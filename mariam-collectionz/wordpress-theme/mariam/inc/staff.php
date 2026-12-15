<?php
if (!defined('ABSPATH')) exit;
function mc_staff_setup() {
    $caps = ['read' => true, 'manage_woocommerce' => true, 'view_woocommerce_reports' => true, 'edit_products' => true, 'edit_others_products' => true, 'edit_published_products' => true,
        'read_private_products' => true, 'edit_shop_orders' => true, 'edit_others_shop_orders' => true, 'read_shop_order' => true, 'edit_published_shop_orders' => true, 'read_private_shop_orders' => true,
        'moderate_comments' => true, 'upload_files' => true, 'edit_posts' => true, 'list_users' => false];
    remove_role('mariam_staff'); add_role('mariam_staff', 'Mariam Staff', $caps);
}
add_action('switch_theme', fn() => remove_role('mariam_staff'));
add_action('after_switch_theme', 'mc_staff_setup');
add_action('admin_menu', function () {
    add_menu_page('Staff Portal', 'Portal', 'manage_woocommerce', 'mc-portal', 'mc_portal_page', 'dashicons-store', 2);
    if (!current_user_can('manage_options')) foreach (['tools.php', 'edit.php', 'edit-comments.php', 'index.php', 'edit.php?post_type=page', 'profile.php'] as $m) remove_menu_page($m);
}, 999);
add_action('admin_head', function () { echo '<style>#wpadminbar .ab-top-menu>#wp-admin-bar-wp-logo,#wp-admin-bar-comments,#wp-admin-bar-new-content,#wp-admin-bar-updates{display:none}#adminmenu li.current a.menu-top,#adminmenu .wp-has-current-submenu{background:#612f46!important}#adminmenu,#adminmenuback,#adminmenuwrap{background:#3f1c2e}.mc-p h1{font-family:Georgia,serif;font-weight:500}.mc-cards{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin:16px 0}.mc-cards div{background:#fff;border-radius:18px;padding:18px;border:1px solid #e8e0d9}.mc-cards small{color:#7d7378}.mc-cards b{display:block;font:500 28px Georgia,serif;margin-top:4px}.mc-box{background:#fff;border-radius:18px;padding:18px;border:1px solid #e8e0d9;margin-bottom:16px}</style>'; });
add_action('wp_dashboard_setup', fn() => null);
function mc_portal_page() {
    $c = [];
    foreach (['pending', 'on-hold', 'processing', 'shipped', 'completed'] as $s) $c[$s] = count(wc_get_orders(['status' => $s, 'limit' => -1, 'return' => 'ids']));
    $today = wc_get_orders(['limit' => -1, 'date_created' => '>' . strtotime('today'), 'status' => ['processing', 'shipped', 'completed']]);
    $rev = array_sum(array_map(fn($o) => (float) $o->get_total(), $today));
    $recent = wc_get_orders(['limit' => 10]);
    $low = wc_get_products(['limit' => -1, 'status' => 'publish', 'manage_stock' => true, 'stock_quantity' => 2, 'stock_status' => 'instock']);
    echo '<div class="wrap mc-p"><h1>Mariam Collectionzz — Staff Portal</h1><div class="mc-cards">';
    printf('<div><small>Awaiting payment</small><b>%d</b></div><div><small>To ship (paid)</small><b>%d</b></div><div><small>Shipped</small><b>%d</b></div><div><small>Revenue today</small><b>%s</b></div>', $c['pending'] + $c['on-hold'], $c['processing'], $c['shipped'], wc_price($rev));
    echo '</div><p><a class="button button-primary" href="' . esc_url(admin_url('edit.php?post_type=shop_order')) . '">All orders</a> <a class="button" href="' . esc_url(admin_url('edit.php?post_type=product')) . '">Products &amp; stock</a> <a class="button" href="' . esc_url(admin_url('edit-comments.php?comment_type=review')) . '">Reviews</a></p>';
    echo '<div class="mc-box"><h2>Recent orders</h2><table class="widefat striped"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>';
    foreach ($recent as $o) printf('<tr><td>#%s</td><td>%s</td><td>%s</td><td>%s</td><td><a href="%s">Open</a></td></tr>', $o->get_order_number(), esc_html($o->get_formatted_billing_full_name()), wc_price($o->get_total()), esc_html(wc_get_order_status_name($o->get_status())), esc_url($o->get_edit_order_url()));
    if (!$recent) echo '<tr><td colspan="5">No orders yet.</td></tr>';
    echo '</tbody></table></div><div class="mc-box"><h2>Low stock (2 or fewer)</h2><ul>';
    foreach ($low as $p) printf('<li><a href="%s">%s</a> — %d left</li>', esc_url(get_edit_post_link($p->get_id())), esc_html($p->get_name()), $p->get_stock_quantity());
    if (!$low) echo '<li>All stocked.</li>'; echo '</ul></div>'; $en = get_option('mc_enquiries', []); echo '<div class="mc-box"><h2>Customer enquiries</h2><table class="widefat striped"><thead><tr><th>When</th><th>Name</th><th>Contact</th><th>Topic</th><th>Message</th></tr></thead><tbody>'; foreach (array_slice($en, 0, 15) as $q) printf('<tr><td>%s</td><td>%s</td><td>%s<br>%s</td><td>%s</td><td>%s</td></tr>', esc_html($q['t']), esc_html($q['name']), esc_html($q['phone']), esc_html($q['email']), esc_html($q['topic']), esc_html($q['msg'])); if (!$en) echo '<tr><td colspan="5">No enquiries yet.</td></tr>'; echo '</tbody></table></div></div>';
}
