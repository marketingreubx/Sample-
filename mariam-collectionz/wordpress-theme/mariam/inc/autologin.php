<?php
/* Seamless customer accounts: account made at checkout, one-tap sign-in links, set a password without knowing one, offers in the account. */
if (!defined('ABSPATH')) exit;
function mc_note($m, $t) { if (WC()->session && !WC()->session->has_session()) WC()->session->set_customer_session_cookie(true); wc_add_notice($m, $t); }

/* ---------- one-tap sign-in links (single use, 14 days, stored hashed) ---------- */
function mc_magic_link($uid, $days = 14) {
    $tok = wp_generate_password(40, false, false);
    $keys = array_filter((array) get_user_meta($uid, 'mc_magic', true), fn($k) => is_array($k) && $k['exp'] > time());
    $keys[] = ['h' => wp_hash_password($tok), 'exp' => time() + $days * DAY_IN_SECONDS];
    update_user_meta($uid, 'mc_magic', array_slice(array_values($keys), -5));
    return add_query_arg('mc_key', $uid . '.' . $tok, wc_get_page_permalink('myaccount'));
}
add_action('template_redirect', function () {
    if (empty($_GET['mc_key'])) return;
    $raw = sanitize_text_field(wp_unslash($_GET['mc_key'])); $to = remove_query_arg('mc_key');
    [$uid, $tok] = array_pad(explode('.', $raw, 2), 2, '');
    $uid = (int) $uid; $keys = (array) get_user_meta($uid, 'mc_magic', true); $ok = false;
    foreach ($keys as $i => $k) { if (is_array($k) && $k['exp'] > time() && $tok && wp_check_password($tok, $k['h'])) { $ok = true; unset($keys[$i]); break; } }
    $u = $uid ? get_userdata($uid) : null;
    if (!$ok || !$u || array_intersect(['administrator', 'shop_manager', 'mariam_staff'], $u->roles)) { mc_note('That sign-in link has expired or was already used. Enter your email below and we will send a new one.', 'error'); wp_safe_redirect($to); exit; }
    update_user_meta($uid, 'mc_magic', array_values($keys));
    wp_clear_auth_cookie(); wp_set_current_user($uid); wp_set_auth_cookie($uid, true);
    mc_note(get_user_meta($uid, 'mc_pw_unset', true) ? 'You are signed in. Set a password in Account details if you want one, or keep using email links.' : 'You are signed in.', 'success');
    wp_safe_redirect($to); exit;
}, 1);

/* ---------- account made automatically at checkout ---------- */
function mc_attach_account($order_id) {
    $o = wc_get_order($order_id); if (!$o || $o->get_customer_id()) return;
    $email = $o->get_billing_email(); if (!is_email($email)) return;
    $uid = email_exists($email); $new = false;
    if (!$uid) {
        add_filter('woocommerce_email_enabled_customer_new_account', '__return_false');
        $uid = wc_create_new_customer($email, '', wp_generate_password(24), ['first_name' => $o->get_billing_first_name(), 'last_name' => $o->get_billing_last_name()]);
        if (is_wp_error($uid)) return;
        update_user_meta($uid, 'mc_pw_unset', 1); $new = true;
        foreach (['first_name', 'last_name', 'phone', 'address_1', 'address_2', 'city', 'state', 'country'] as $f) { $g = 'get_billing_' . $f; if (method_exists($o, $g) && $o->$g()) update_user_meta($uid, 'billing_' . $f, $o->$g()); }
    }
    $u = get_userdata($uid); if (!$u || array_intersect(['administrator', 'shop_manager', 'mariam_staff'], $u->roles)) return;
    $o->set_customer_id($uid); $o->update_meta_data('_mc_new_acct', $new ? 1 : 0); $o->save();
    if ($new && !is_user_logged_in() && !wp_doing_cron()) { wp_set_current_user($uid); wc_set_customer_auth_cookie($uid); }
}
add_action('woocommerce_checkout_order_processed', 'mc_attach_account', 5);
add_action('woocommerce_store_api_checkout_order_processed', fn($o) => mc_attach_account($o->get_id()), 5);
add_filter('pre_option_woocommerce_enable_signup_and_login_from_checkout', fn() => 'no');

/* ---------- sign-in block in order emails ---------- */
add_action('woocommerce_email_before_order_table', function ($o, $admin, $plain, $email) {
    if ($admin || !$o instanceof WC_Order || !in_array($email->id, ['customer_on_hold_order', 'customer_processing_order', 'customer_completed_order', 'customer_invoice'], true)) return;
    $uid = $o->get_customer_id(); if (!$uid) return;
    $link = mc_magic_link($uid); $new = (int) $o->get_meta('_mc_new_acct');
    $head = $new ? 'Your Mariam account is ready' : 'Your account';
    $text = 'Sign in with ' . $o->get_billing_email() . '. Track this order, see offers made for you, save your measurements and message us.' . ($new ? ' No password needed: the button signs you in. You can set a password inside under Account details.' : '');
    if ($plain) { echo "\n" . strtoupper($head) . "\n" . $text . "\nSign in: " . $link . "\n(This link works once and lasts 14 days.)\n\n"; return; }
    echo '<div style="margin:0 0 28px;padding:22px 24px;border-radius:10px;background:#f7f0ea;border:1px solid #ead9cc"><p style="margin:0 0 6px;font-size:18px;font-weight:600;color:#3f1c2e">' . esc_html($head) . '</p><p style="margin:0 0 16px;color:#5d4a54;line-height:1.55">' . esc_html($text) . '</p>'
        . '<a href="' . esc_url($link) . '" style="display:inline-block;padding:13px 26px;border-radius:30px;background:#612f46;color:#fff;text-decoration:none;font-weight:600;letter-spacing:.04em">Sign in to my account</a>'
        . '<p style="margin:12px 0 0;font-size:12px;color:#8a7880">This button works once and lasts 14 days. You can always get a new one from the sign-in page.</p></div>';
}, 5, 4);

/* ---------- "email me a sign-in link" on the sign-in page ---------- */
add_action('woocommerce_login_form_end', function () {
    echo '<p class="mc-magic-alt"><a href="#mc-magic" onclick="document.getElementById(\'mc-magic\').hidden=false;this.parentNode.hidden=true;document.getElementById(\'mc-magic-e\').focus();return false">Or sign in with a one-tap link sent to your email</a></p>';
});
add_action('woocommerce_after_customer_login_form', function () {
    echo '<form id="mc-magic" class="mc-magic" method="post" hidden><h3>Sign in without a password</h3><p>Enter the email you shop with. We will send a link that signs you straight in.</p>'
        . '<input type="email" class="input-text" id="mc-magic-e" name="mc_magic_email" required placeholder="you@example.com" autocomplete="email">'
        . wp_nonce_field('mc_magic', '_mcm', true, false) . '<button type="submit" class="button">Email me a link</button></form>';
});
add_action('woocommerce_before_customer_login_form', function () { echo '<div class="mc-quick-in"><p><b>Shopped with us before?</b> You already have an account. Use the sign-in link in your order email, or get a new one below.</p></div>'; });
add_action('template_redirect', function () {
    if (empty($_POST['mc_magic_email']) || !isset($_POST['_mcm']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['_mcm'])), 'mc_magic')) return;
    $email = sanitize_email(wp_unslash($_POST['mc_magic_email']));
    $ip = 'mcm_' . md5(WC_Geolocation::get_ip_address()); $n = (int) get_transient($ip);
    if ($n < 5 && is_email($email) && ($uid = email_exists($email))) {
        set_transient($ip, $n + 1, HOUR_IN_SECONDS);
        $u = get_userdata($uid);
        if ($u && !array_intersect(['administrator', 'shop_manager', 'mariam_staff'], $u->roles) && !get_transient('mcm_u' . $uid)) {
            set_transient('mcm_u' . $uid, 1, MINUTE_IN_SECONDS);
            $link = mc_magic_link($uid, 1); $mailer = WC()->mailer();
            $body = '<p>Hello ' . esc_html($u->first_name ?: 'there') . ',</p><p>Tap the button to sign in to your Mariam Collectionzz account. It works once and lasts 24 hours.</p><p><a href="' . esc_url($link) . '" style="display:inline-block;padding:13px 26px;border-radius:30px;background:#612f46;color:#fff;text-decoration:none;font-weight:600">Sign in now</a></p><p style="color:#8a7880;font-size:13px">Did not ask for this? You can ignore this email.</p>';
            $mailer->send($email, 'Your sign-in link · Mariam Collectionzz', $mailer->wrap_message('Sign in to your account', $body));
        }
    }
    mc_note('If that email has an account, a sign-in link is on its way. Check your inbox (and spam folder).', 'success');
    wp_safe_redirect(wc_get_page_permalink('myaccount')); exit;
}, 2);

/* ---------- set a password without knowing the one we made up ---------- */
add_action('woocommerce_save_account_details_errors', function (&$errors, &$user) {
    if (!get_user_meta($user->ID, 'mc_pw_unset', true)) return;
    $p1 = $_POST['password_1'] ?? ''; $p2 = $_POST['password_2'] ?? '';
    if ($p1 === '' || $p1 !== $p2) return;
    $keep = [];
    foreach ($errors->get_error_messages('error') as $m) if (stripos($m, 'current password') === false) $keep[] = $m;
    $errors->remove('error'); foreach ($keep as $m) $errors->add('error', $m);
    if (!$keep) { $user->user_pass = $p1; delete_user_meta($user->ID, 'mc_pw_unset'); }
}, 10, 2);
add_action('woocommerce_edit_account_form_start', function () {
    if (get_user_meta(get_current_user_id(), 'mc_pw_unset', true)) echo '<div class="mc-pw-note"><b>Set your password</b><p>You have not set a password yet. Leave “Current password” empty and type your new password twice below.</p></div><style>#password_current,label[for=password_current]{display:none}</style>';
});

/* ---------- offers inside the account ---------- */
function mcc_offers() {
    $u = wp_get_current_user(); $now = time(); $codes = [];
    foreach (get_posts(['post_type' => 'shop_coupon', 'post_status' => 'publish', 'numberposts' => 20]) as $cp) {
        $c = new WC_Coupon($cp->ID); $exp = $c->get_date_expires();
        if ($exp && $exp->getTimestamp() < $now) continue;
        if ($c->get_usage_limit() && $c->get_usage_count() >= $c->get_usage_limit()) continue;
        $em = $c->get_email_restrictions(); if ($em && !in_array(strtolower($u->user_email), array_map('strtolower', $em), true)) continue;
        $codes[] = ['code' => strtoupper($c->get_code()), 'off' => $c->get_discount_type() === 'percent' ? (float) $c->get_amount() . '% off' : '₦' . number_format((float) $c->get_amount()) . ' off', 'min' => (float) $c->get_minimum_amount(), 'exp' => $exp ? $exp->date_i18n('j M') : ''];
    }
    $sale = array_slice(wc_get_product_ids_on_sale(), 0, 4);
    echo '<section class="mcc-card mcc-wide mcc-offers"><div class="mcc-ch"><h3>Offers for you</h3><a class="mcc-link" href="' . esc_url(wc_get_account_endpoint_url('store')) . '">Shop</a></div>';
    if ($codes) { echo '<div class="mcc-codes">'; foreach (array_slice($codes, 0, 4) as $c) echo '<button type="button" class="mcc-code" data-code="' . esc_attr($c['code']) . '" onclick="navigator.clipboard&&navigator.clipboard.writeText(this.dataset.code);this.querySelector(\'em\').textContent=\'Copied\'"><b>' . esc_html($c['code']) . '</b><span>' . esc_html($c['off'] . ($c['min'] ? ' orders over ₦' . number_format($c['min']) : '') . ($c['exp'] ? ' · ends ' . $c['exp'] : '')) . '</span><em>Tap to copy</em></button>'; echo '</div>'; }
    $free = (float) get_option('mc_free_ship', 300000);
    echo '<p class="mcc-muted">Free delivery on orders over ₦' . number_format($free ?: 300000) . '.' . ($codes ? ' Use a code at checkout.' : ' New codes and early access to drops appear here first.') . '</p>';
    if ($sale) { echo '<div class="mcc-wishrow">'; foreach ($sale as $id) { $p = wc_get_product($id); if ($p && $p->is_visible()) echo mcc_card_p($p); } echo '</div>'; }
    echo '</section>';
}
