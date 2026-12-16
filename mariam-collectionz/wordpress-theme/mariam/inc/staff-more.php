<?php
/* Staff app extras: full product editor, customer sign-in links, resend order emails. */
if (!defined('ABSPATH')) exit;
add_action('rest_api_init', function () {
    $r = fn($path, $m, $cb) => register_rest_route('mc/v1', $path, ['methods' => $m, 'callback' => $cb, 'permission_callback' => 'mcs_can']);

    $pdata = function ($p) {
        $cats = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
        return ['id' => $p->get_id(), 'name' => $p->get_name(), 'price' => (float) $p->get_regular_price(), 'sale' => $p->get_sale_price() === '' ? '' : (float) $p->get_sale_price(),
            'stock' => $p->managing_stock() ? (int) $p->get_stock_quantity() : '', 'status' => $p->get_status(), 'featured' => $p->get_featured(), 'short' => wp_strip_all_tags($p->get_short_description()), 'desc' => trim(wp_strip_all_tags(str_replace(['</p>', '<br />', '<br>'], ["\n\n", "\n", "\n"], $p->get_description()))), 'img_id' => $p->get_image_id(), 'gallery' => array_map(fn($g) => ['id' => $g, 'url' => wp_get_attachment_image_url($g, 'thumbnail')], $p->get_gallery_image_ids()), 'price_raw' => $p->get_regular_price(),
            'cat' => (int) (wp_get_post_terms($p->get_id(), 'product_cat', ['fields' => 'ids'])[0] ?? 0), 'cats' => array_map(fn($t) => ['id' => $t->term_id, 'name' => $t->name], is_array($cats) ? array_values(array_filter($cats, fn($t) => $t->slug !== 'uncategorized')) : []),
            'img' => get_the_post_thumbnail_url($p->get_id(), 'medium_large') ?: '', 'link' => get_permalink($p->get_id()), 'sold' => (int) $p->get_total_sales(),
            'sizes' => function_exists('mc_sizes') ? mc_sizes($p->get_id()) : [], 'edit' => current_user_can('edit_post', $p->get_id()) ? get_edit_post_link($p->get_id(), 'raw') : ''];
    };
    $r('/staff/piece/(?P<id>\d+)', 'GET', function ($q) use ($pdata) {
        $p = wc_get_product((int) $q['id']); return $p ? $pdata($p) : new WP_Error('nf', 'Not found', ['status' => 404]);
    });
    $r('/staff/piece/(?P<id>\d+)', 'POST', function ($q) use ($pdata) {
        $p = wc_get_product((int) $q['id']); if (!$p) return new WP_Error('nf', 'Not found', ['status' => 404]);
        $res = mcs_apply_piece($p, $q->get_params()); if (is_wp_error($res)) return $res;
        if (function_exists('mcs_log')) mcs_log('Updated ' . $p->get_name(), 'product');
        return $pdata($p);
    });
    $r('/staff/order/(?P<id>\d+)/signin', 'POST', function ($q) {
        $o = wc_get_order((int) $q['id']); if (!$o) return new WP_Error('nf', 'Not found', ['status' => 404]);
        if (!$o->get_customer_id() && function_exists('mc_attach_account')) mc_attach_account($o->get_id());
        $o = wc_get_order($o->get_id()); $uid = $o->get_customer_id(); $u = $uid ? get_userdata($uid) : null;
        if (!$u || !is_email($u->user_email)) return new WP_Error('nomail', 'This order has no customer email.', ['status' => 400]);
        $link = mc_magic_link($uid); $m = WC()->mailer();
        $body = '<p>Hello ' . esc_html($u->first_name ?: 'there') . ',</p><p>Here is your link to sign in to your Mariam Collectionzz account and follow order #' . esc_html($o->get_order_number()) . '. No password needed.</p><p><a href="' . esc_url($link) . '" style="display:inline-block;padding:13px 26px;border-radius:30px;background:#612f46;color:#fff;text-decoration:none;font-weight:600">Sign in to my account</a></p><p style="color:#8a7880;font-size:13px">The link works once and lasts 14 days.</p>';
        $m->send($u->user_email, 'Sign in to follow your order · Mariam Collectionzz', $m->wrap_message('Your account', $body));
        $o->add_order_note('Sign-in link emailed to the customer by ' . wp_get_current_user()->display_name . '.'); return ['ok' => true, 'to' => $u->user_email];
    });
    $r('/staff/order/(?P<id>\d+)/resend', 'POST', function ($q) {
        $o = wc_get_order((int) $q['id']); if (!$o) return new WP_Error('nf', 'Not found', ['status' => 404]);
        $map = ['pending' => 'WC_Email_Customer_Invoice', 'on-hold' => 'WC_Email_Customer_On_Hold_Order', 'processing' => 'WC_Email_Customer_Processing_Order', 'completed' => 'WC_Email_Customer_Completed_Order'];
        $cls = $map[$o->get_status()] ?? 'WC_Email_Customer_Invoice'; $em = WC()->mailer()->get_emails()[$cls] ?? null;
        if (!$em) return new WP_Error('no', 'No email for this order status.', ['status' => 400]);
        $em->trigger($o->get_id(), $o); $o->add_order_note('Order email resent by ' . wp_get_current_user()->display_name . '.');
        return ['ok' => true];
    });
});
