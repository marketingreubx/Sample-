<?php
/* Mariam Collectionzz customer dashboard: overview, orders, wishlist, measurements, messages */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    add_rewrite_endpoint('measurements', EP_ROOT | EP_PAGES); add_rewrite_endpoint('messages', EP_ROOT | EP_PAGES);
    if (get_option('mcc_rw') != 1) { flush_rewrite_rules(false); update_option('mcc_rw', 1); }
});
add_filter('woocommerce_get_query_vars', fn($v) => $v + ['measurements' => 'measurements', 'messages' => 'messages']);
add_filter('woocommerce_endpoint_measurements_title', fn() => 'My measurements');
add_filter('woocommerce_endpoint_messages_title', fn() => 'Messages');
add_filter('woocommerce_account_menu_items', function () {
    return ['dashboard' => 'Overview', 'orders' => 'My orders', 'wishlist' => 'Wishlist', 'measurements' => 'My measurements', 'messages' => 'Messages', 'edit-address' => 'Addresses', 'edit-account' => 'Account details', 'customer-logout' => 'Sign out'];
}, 20);

function mcc_icon($k) {
    $p = ['dashboard' => 'M3 12l9-8 9 8v8a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z', 'orders' => 'M6 7h12l-1 13H7zM9 7a3 3 0 0 1 6 0', 'wishlist' => 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z',
        'measurements' => 'M3 8h18v8H3zM7 8v3M11 8v4M15 8v3M19 8v4', 'messages' => 'M4 5h16v11H8l-4 4z', 'edit-address' => 'M12 21s-7-6-7-11a7 7 0 0 1 14 0c0 5-7 11-7 11zM12 12a2 2 0 1 0 0-4 2 2 0 0 0 0 4',
        'edit-account' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21a8 8 0 0 1 16 0', 'customer-logout' => 'M15 4h4v16h-4M10 16l-4-4 4-4M6 12h10'][$k] ?? 'M12 12h.01';
    return '<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $p . '"/></svg>';
}
/* icons + unread badge in the account menu */
add_filter('woocommerce_account_menu_item_classes', function ($c, $ep) { $c[] = 'mcc-ep-' . $ep; return $c; }, 10, 2);
add_action('woocommerce_before_account_navigation', function () { ob_start(); });
add_action('woocommerce_after_account_navigation', function () {
    $h = ob_get_clean(); $unread = is_user_logged_in() && get_user_meta(get_current_user_id(), 'mc_msgs_cust_unread', true) === '1';
    $h = preg_replace_callback('~(<li class="[^"]*mcc-ep-([a-z\-]+)[^"]*">\s*<a [^>]*>)~', function ($m) use ($unread) { return $m[1] . mcc_icon($m[2]) . ($m[2] === 'messages' && $unread ? '<i class="mcc-dot" aria-label="New message"></i>' : ''); }, $h);
    echo $h;
});

/* account page assets */
add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_account_page') || !is_account_page()) return;
    $d = get_template_directory();
    wp_enqueue_style('mc-client', get_template_directory_uri() . '/client.css', ['mc-style'], filemtime($d . '/client.css'));
}, 30);

function mcc_member_since($u) { return wp_date('F Y', strtotime($u->user_registered)); }

/* overview */
add_action('woocommerce_account_dashboard', function () {
    $u = wp_get_current_user(); $id = $u->ID; $name = $u->first_name ?: $u->display_name;
    $orders = wc_get_customer_order_count($id); $spent = wc_get_customer_total_spent($id); $wish = function_exists('mc_wishlist') ? mc_wishlist() : [];
    $last = wc_get_orders(['customer' => $id, 'limit' => 1]); $open = wc_get_orders(['customer' => $id, 'status' => ['pending', 'on-hold', 'processing', 'shipped'], 'limit' => -1, 'return' => 'ids']);
    $m = get_user_meta($id, 'mc_measure', true); $msgs = get_user_meta($id, 'mc_msgs', true); $msgs = is_array($msgs) ? $msgs : []; $lastmsg = end($msgs);
    $unread = get_user_meta($id, 'mc_msgs_cust_unread', true) === '1';
    echo '<section class="mcc-hero"><div><img class="mcc-logo" src="' . esc_url(mc_img('logo-white.png')) . '" alt="Mariam Collectionzz"><p class="mcc-eye">Member since ' . esc_html(mcc_member_since($u)) . '</p><h2>Hello, ' . esc_html($name) . '</h2><p>Your orders, saved pieces and fit details, all in one place.</p></div>';
    echo '<div class="mcc-stats"><a href="' . esc_url(wc_get_account_endpoint_url('orders')) . '"><b>' . (int) $orders . '</b><small>Orders</small></a><a href="' . esc_url(wc_get_account_endpoint_url('orders')) . '"><b>' . count($open) . '</b><small>On the way</small></a><a href="' . esc_url(wc_get_account_endpoint_url('wishlist')) . '"><b>' . count($wish) . '</b><small>Saved</small></a><div><b>' . wp_strip_all_tags(wc_price($spent, ['decimals' => 0])) . '</b><small>Total spent</small></div></div></section>';
    echo '<div class="mcc-quick"><a href="' . esc_url(wc_get_account_endpoint_url('store')) . '">' . mcc_icon('orders') . 'Shop new in</a><a href="' . esc_url(wc_get_account_endpoint_url('messages')) . '">' . mcc_icon('messages') . 'Message us</a><a href="' . esc_url(wc_get_account_endpoint_url('measurements')) . '">' . mcc_icon('measurements') . 'My measurements</a><a href="tel:+234' . esc_attr(ltrim(MC_PHONE, '0')) . '">' . mcc_icon('messages') . 'Call us</a></div>';
    echo '<div class="mcc-grid">';
    echo '<section class="mcc-card mcc-wide"><div class="mcc-ch"><h3>' . ($last ? 'Latest order #' . esc_html($last[0]->get_order_number()) : 'Your orders') . '</h3>';
    if ($last) {
        $o = $last[0]; echo '<a class="mcc-link" href="' . esc_url($o->get_view_order_url()) . '">View order</a></div>';
        echo '<div class="mcc-ord">'; $n = 0;
        foreach ($o->get_items() as $it) { if ($n++ > 2) break; $p = $it->get_product(); echo '<div class="mcc-oi">' . ($p ? get_the_post_thumbnail($p->get_id(), 'thumbnail') : '') . '<span><b>' . esc_html($it->get_name()) . '</b><small>Qty ' . (int) $it->get_quantity() . '</small></span></div>'; }
        echo '<div class="mcc-ot"><small>' . esc_html($o->get_date_created() ? $o->get_date_created()->date_i18n('j M Y') : '') . '</small><b>' . wp_kses_post($o->get_formatted_order_total()) . '</b></div></div>';
        mc_tracker($o);
    } else echo '</div><p class="mcc-muted">When you place an order, you can follow it here from payment to your door.</p><a class="btn" href="' . esc_url(wc_get_account_endpoint_url('store')) . '">Start shopping</a>';
    echo '</section>';
    if (function_exists('mcc_offers')) mcc_offers();
    echo '<section class="mcc-card"><div class="mcc-ch"><h3>My measurements</h3><a class="mcc-link" href="' . esc_url(wc_get_account_endpoint_url('measurements')) . '">' . ($m ? 'Update' : 'Add') . '</a></div>';
    if ($m) { echo '<div class="mcc-meas">'; foreach (['bust', 'waist', 'hips', 'length'] as $k) if (!empty($m[$k])) echo '<span><small>' . ucfirst($k) . '</small><b>' . esc_html($m[$k] . ' ' . ($m['unit'] ?? 'in')) . '</b></span>'; echo '</div><p class="mcc-muted">Saved ' . esc_html($m['updated'] ?? '') . '. Our tailors use these for made-to-measure pieces.</p>'; }
    else echo '<p class="mcc-muted">Save your bust, waist, hips and length once, and we use them for every made-to-measure order.</p>';
    echo '</section>';
    echo '<section class="mcc-card"><div class="mcc-ch"><h3>Messages' . ($unread ? ' <i class="mcc-dot"></i>' : '') . '</h3><a class="mcc-link" href="' . esc_url(wc_get_account_endpoint_url('messages')) . '">Open</a></div>';
    if ($lastmsg) echo '<p class="mcc-last"><small>' . ($lastmsg['from'] === 'shop' ? 'Mariam Collectionzz' : 'You') . ' · ' . esc_html(wp_date('j M, g:i A', $lastmsg['t'])) . '</small>' . esc_html(wp_trim_words($lastmsg['text'], 22)) . '</p>';
    else echo '<p class="mcc-muted">Questions about a size, a delivery or a custom piece? Write to us here and we reply in your account.</p>';
    echo '</section>';
    mcc_more($id, $wish);
    echo '</div><div class="mcc-help">Need help with an order? Call <a href="tel:+234' . esc_attr(ltrim(MC_PHONE, '0')) . '"><b>' . esc_html(MC_PHONE) . '</b></a> or <a href="' . esc_url(wc_get_account_endpoint_url('messages')) . '">send us a message</a>.</div>';
});

function mcc_js_cfg() { return '<script>window.MCC=' . wp_json_encode(['api' => esc_url_raw(rest_url('mc/v1/me/')), 'nonce' => wp_create_nonce('wp_rest')]) . ';</script>'; }

/* measurements */
add_action('woocommerce_account_measurements_endpoint', function () {
    $m = get_user_meta(get_current_user_id(), 'mc_measure', true); $m = is_array($m) ? $m : []; $v = fn($k) => esc_attr($m[$k] ?? '');
    $unit = $m['unit'] ?? 'in';
    echo '<div class="mcc-head"><h2>My measurements</h2><p class="mcc-muted">Save them once. Our tailors use them for made-to-measure and alterations, so you never have to send them again.</p></div>';
    echo '<form id="mcc-meas" class="mcc-card mcc-form"><div class="mcc-unit"><label><input type="radio" name="unit" value="in"' . checked($unit, 'in', false) . '> Inches</label><label><input type="radio" name="unit" value="cm"' . checked($unit, 'cm', false) . '> Centimetres</label></div><div class="mcc-fields">';
    $f = ['bust' => ['Bust', 'Around the fullest part'], 'waist' => ['Waist', 'Around your natural waist'], 'hips' => ['Hips', 'Around the fullest part'], 'shoulder' => ['Shoulder', 'Across the back, edge to edge'], 'sleeve' => ['Sleeve', 'Shoulder to wrist'], 'length' => ['Dress length', 'Shoulder to where it should fall'], 'height' => ['Height', 'For example 5ft 6'], 'size' => ['Usual size', 'For example UK 12 or M']];
    foreach ($f as $k => $l) echo '<label><span>' . $l[0] . '</span><input name="' . $k . '" value="' . $v($k) . '" inputmode="' . (in_array($k, ['height', 'size']) ? 'text' : 'decimal') . '"><small>' . $l[1] . '</small></label>';
    echo '</div><label class="mcc-full"><span>Notes for the tailor</span><textarea name="notes" rows="3" placeholder="For example: I like my sleeves a little longer">' . esc_textarea($m['notes'] ?? '') . '</textarea></label>';
    echo '<div class="mcc-actions"><button class="btn" type="submit">Save measurements</button><span class="mcc-saved" aria-live="polite">' . (!empty($m['updated']) ? 'Last saved ' . esc_html($m['updated']) : '') . '</span></div></form>';
    echo '<div class="mcc-card mcc-tip"><h3>How to measure</h3><p>Use a soft tape over light clothing and keep it snug, not tight. Not sure? Call ' . esc_html(MC_PHONE) . ' and we will guide you, or book a fitting.</p></div>';
    echo mcc_js_cfg() . '<script>(function(){var f=document.getElementById("mcc-meas");f.addEventListener("submit",function(e){e.preventDefault();var b=f.querySelector("button"),s=f.querySelector(".mcc-saved"),d={};new FormData(f).forEach(function(v,k){d[k]=v});b.disabled=true;s.textContent="Saving…";fetch(MCC.api+"measure",{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","X-WP-Nonce":MCC.nonce},body:JSON.stringify(d)}).then(function(r){return r.json()}).then(function(r){b.disabled=false;s.textContent="Saved. Last saved "+(r.updated||"today")}).catch(function(){b.disabled=false;s.textContent="Could not save. Please try again."})})})();</script>';
});

/* messages */
add_action('woocommerce_account_messages_endpoint', function () {
    $id = get_current_user_id(); delete_user_meta($id, 'mc_msgs_cust_unread');
    $t = function_exists('mcs_thread') ? mcs_thread($id) : [];
    echo '<div class="mcc-head"><h2>Messages</h2><p class="mcc-muted">Write to the Mariam Collectionzz team about sizes, deliveries or a custom piece. We reply here and send you an email.</p></div>';
    echo '<div class="mcc-card mcc-chat"><div class="mcc-thread" id="mcc-thread">';
    if (!$t) echo '<p class="mcc-muted mcc-empty">No messages yet. Say hello and tell us what you need.</p>';
    foreach ($t as $m) echo '<div class="mcc-msg ' . ($m['from'] === 'me' ? 'me' : 'shop') . '"><p>' . nl2br(esc_html($m['text'])) . '</p><small>' . esc_html(($m['from'] === 'me' ? 'You' : ($m['by'] ?: 'Mariam Collectionzz')) . ' · ' . $m['when']) . '</small></div>';
    echo '</div><form id="mcc-send" class="mcc-send"><textarea name="text" rows="2" placeholder="Write a message" required></textarea><button class="btn" type="submit">Send</button></form></div>';
    echo mcc_js_cfg() . '<script>(function(){var f=document.getElementById("mcc-send"),th=document.getElementById("mcc-thread");th.scrollTop=th.scrollHeight;function e(s){return String(s).replace(/[&<>"]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;","\\"":"&quot;"}[c]})}f.addEventListener("submit",function(ev){ev.preventDefault();var t=f.text.value.trim();if(!t)return;var b=f.querySelector("button");b.disabled=true;fetch(MCC.api+"messages",{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json","X-WP-Nonce":MCC.nonce},body:JSON.stringify({text:t})}).then(function(r){return r.json()}).then(function(l){b.disabled=false;f.text.value="";th.innerHTML=l.map(function(m){return "<div class=\"mcc-msg "+(m.from==="me"?"me":"shop")+"\"><p>"+e(m.text).replace(/\n/g,"<br>")+"</p><small>"+(m.from==="me"?"You":(m.by||"Mariam Collectionzz"))+" · "+e(m.when)+"</small></div>"}).join("");th.scrollTop=th.scrollHeight}).catch(function(){b.disabled=false;alert("Could not send. Please try again.")})})})();</script>';
});

/* overview: order history, saved pieces, fit and pieces picked for this customer */
function mcc_card_p($p) {
    return '<a href="' . esc_url($p->get_permalink()) . '">' . $p->get_image('woocommerce_thumbnail') . '<b>' . esc_html($p->get_name()) . '</b><small>' . wp_kses_post($p->get_price_html()) . '</small></a>';
}
function mcc_more($id, $wish) {
    $all = wc_get_orders(['customer' => $id, 'limit' => 20, 'type' => 'shop_order']);
    $cats = []; $sizes = []; $own = [];
    foreach ($all as $o) foreach ($o->get_items() as $it) {
        $pid = $it->get_product_id(); $own[$pid] = 1;
        foreach (wc_get_product_term_ids($pid, 'product_cat') as $c) $cats[$c] = ($cats[$c] ?? 0) + 2;
        if (function_exists('mcs_size_of') && ($s = mcs_size_of($it))) $sizes[$s] = ($sizes[$s] ?? 0) + (int) $it->get_quantity();
    }
    foreach ($wish as $pid) foreach (wc_get_product_term_ids($pid, 'product_cat') as $c) $cats[$c] = ($cats[$c] ?? 0) + 1;
    /* order history */
    if (count($all) > 1) {
        echo '<section class="mcc-card mcc-wide"><div class="mcc-ch"><h3>Order history</h3><a class="mcc-link" href="' . esc_url(wc_get_account_endpoint_url('orders')) . '">See all</a></div><div class="mcc-hist">';
        foreach (array_slice($all, 0, 4) as $o) {
            $n = $o->get_item_count(); $st = $o->get_status();
            echo '<a href="' . esc_url($o->get_view_order_url()) . '"><span><b>#' . esc_html($o->get_order_number()) . '</b><small>' . esc_html($o->get_date_created() ? $o->get_date_created()->date_i18n('j M Y') : '') . ' · ' . (int) $n . ' ' . ($n === 1 ? 'piece' : 'pieces') . '</small></span><em class="mcc-st st-' . esc_attr($st) . '">' . esc_html(wc_get_order_status_name($st)) . '</em><b>' . wp_kses_post($o->get_formatted_order_total()) . '</b></a>';
        }
        echo '</div></section>';
    }
    /* fit profile */
    if ($sizes) { arsort($sizes); $top = array_key_first($sizes);
        echo '<section class="mcc-card mcc-wide mcc-sizec"><div class="mcc-ch"><h3>Your size</h3></div><p class="mcc-size"><b>' . esc_html($top) . '</b><small>The size you order most. We pre-select it where we can.</small></p></section>'; }
    /* saved pieces */
    echo '<section class="mcc-card mcc-wide"><div class="mcc-ch"><h3>Saved pieces</h3>' . ($wish ? '<a class="mcc-link" href="' . esc_url(wc_get_account_endpoint_url('wishlist')) . '">See all ' . count($wish) . '</a>' : '') . '</div>';
    if ($wish) { echo '<div class="mcc-wishrow">'; foreach (array_slice($wish, 0, 4) as $pid) { $p = wc_get_product($pid); if ($p) echo mcc_card_p($p); } echo '</div>'; }
    else echo '<p class="mcc-muted">Tap the heart on any piece to keep it here for later.</p>';
    echo '</section>';
    /* picked for you: same categories as orders and saved pieces, else best sellers */
    $skip = array_map('intval', array_merge(array_keys($own), $wish)); $pick = [];
    if ($cats) { arsort($cats); $slugs = [];
        foreach (array_slice(array_keys($cats), 0, 3) as $c) { $t = get_term($c, 'product_cat'); if ($t && !is_wp_error($t)) $slugs[] = $t->slug; }
        if ($slugs) $pick = wc_get_products(['status' => 'publish', 'limit' => 8, 'category' => $slugs, 'exclude' => $skip, 'stock_status' => 'instock', 'orderby' => 'meta_value_num', 'meta_key' => 'total_sales', 'order' => 'DESC']); }
    if (count($pick) < 4) { $have = array_merge($skip, array_map(fn($p) => $p->get_id(), $pick));
        $pick = array_merge($pick, wc_get_products(['status' => 'publish', 'limit' => 4 - count($pick), 'exclude' => $have, 'stock_status' => 'instock', 'orderby' => 'meta_value_num', 'meta_key' => 'total_sales', 'order' => 'DESC'])); }
    if ($pick) { echo '<section class="mcc-card mcc-wide"><div class="mcc-ch"><h3>' . ($cats ? 'Picked for you' : 'Our best sellers') . '</h3><a class="mcc-link" href="' . esc_url(wc_get_page_permalink('shop')) . '">Shop all</a></div><div class="mcc-wishrow">';
        foreach (array_slice($pick, 0, 4) as $p) echo mcc_card_p($p); echo '</div></section>'; }
}
