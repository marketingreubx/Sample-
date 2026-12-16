<?php
if (!defined('ABSPATH')) exit;

/* ---------- wishlist (user meta or cookie) ---------- */
function mc_wishlist() {
    if (is_user_logged_in()) { $w = get_user_meta(get_current_user_id(), 'mc_wishlist', true); return is_array($w) ? array_values(array_map('intval', $w)) : []; }
    $w = isset($_COOKIE['mc_wish']) ? array_filter(array_map('intval', explode(',', $_COOKIE['mc_wish']))) : [];
    return array_values($w);
}
add_action('wp_ajax_mc_wish', 'mc_wish_ajax'); add_action('wp_ajax_nopriv_mc_wish', 'mc_wish_ajax');
function mc_wish_ajax() {
    check_ajax_referer('mc', 'n');
    $id = (int) ($_POST['id'] ?? 0); if (!$id || get_post_type($id) !== 'product') wp_send_json_error();
    $w = mc_wishlist(); $on = !in_array($id, $w, true);
    $w = $on ? array_merge($w, [$id]) : array_values(array_diff($w, [$id]));
    if (is_user_logged_in()) update_user_meta(get_current_user_id(), 'mc_wishlist', $w);
    wp_send_json_success(['on' => $on, 'count' => count($w), 'ids' => $w]);
}

/* ---------- sizes ---------- */
function mc_sizes($id) { $s = get_post_meta($id, '_mc_sizes', true); $s = $s ? $s : 'XS,S,M,L,XL'; return array_values(array_filter(array_map('trim', explode(',', $s)))); }
add_action('woocommerce_product_options_general_product_data', function () {
    woocommerce_wp_text_input(['id' => '_mc_sizes', 'label' => 'Sizes (comma separated)', 'placeholder' => 'XS,S,M,L,XL']);
    woocommerce_wp_text_input(['id' => '_mc_subtitle', 'label' => 'Short subtitle', 'placeholder' => 'Hand-beaded aso-oke']);
});
add_action('woocommerce_process_product_meta', function ($id) {
    foreach (['_mc_sizes', '_mc_subtitle'] as $k) if (isset($_POST[$k])) update_post_meta($id, $k, sanitize_text_field($_POST[$k]));
});
add_action('woocommerce_before_add_to_cart_button', function () {
    global $product; $sz = mc_sizes($product->get_id());
    echo '<span class="lbl">Select size</span><div class="mc-sizes">';
    foreach ($sz as $s) echo '<label><input type="radio" name="mc_size" value="' . esc_attr($s) . '" required><span>' . esc_html($s) . '</span></label>';
    echo '</div>';
});
add_filter('woocommerce_add_to_cart_validation', function ($ok, $pid) {
    if (get_post_type($pid) === 'product' && empty($_REQUEST['mc_size'])) { wc_add_notice('Please choose a size.', 'error'); return false; }
    return $ok;
}, 10, 2);
add_filter('woocommerce_add_cart_item_data', function ($d, $pid) {
    if (!empty($_REQUEST['mc_size'])) { $s = sanitize_text_field($_REQUEST['mc_size']); if (in_array($s, mc_sizes($pid), true)) { $d['mc_size'] = $s; $d['unique_key'] = md5($pid . $s); } }
    return $d;
}, 10, 2);
add_filter('woocommerce_get_item_data', function ($d, $ci) { if (!empty($ci['mc_size'])) $d[] = ['key' => 'Size', 'value' => $ci['mc_size']]; return $d; }, 10, 2);
add_action('woocommerce_checkout_create_order_line_item', function ($item, $k, $v) { if (!empty($v['mc_size'])) $item->add_meta_data('Size', $v['mc_size']); }, 10, 3);

/* ---------- ajax add to cart (looks panel) ---------- */
add_action('wp_ajax_mc_add', 'mc_add'); add_action('wp_ajax_nopriv_mc_add', 'mc_add');
function mc_add() {
    check_ajax_referer('mc', 'n');
    $id = (int) ($_POST['id'] ?? 0); $_REQUEST['mc_size'] = sanitize_text_field($_POST['size'] ?? '');
    $p = wc_get_product($id);
    if (!$p || !$p->is_purchasable() || !$p->is_in_stock()) wp_send_json_error('Sorry, this piece is sold out.');
    if (!in_array($_REQUEST['mc_size'], mc_sizes($id), true)) wp_send_json_error('Please choose a size.');
    if (!WC()->cart->add_to_cart($id, 1)) wp_send_json_error('Could not add to bag.');
    wp_send_json_success(['count' => WC()->cart->get_cart_contents_count(), 'total' => wp_strip_all_tags(WC()->cart->get_cart_total()), 'cart' => wc_get_cart_url(), 'checkout' => wc_get_checkout_url()]);
}
add_filter('woocommerce_add_to_cart_fragments', function ($f) { $n = WC()->cart->get_cart_contents_count(); $f['b.mc-cart-n'] = '<b class="mc-cart-n" data-n="' . $n . '">' . $n . '</b>'; return $f; });

/* ---------- looks data ---------- */
function mc_looks() {
    $L = [
        ['petal-kaftan','leaf-kaftan','petal','#d6c8ee','Petal Kaftan',[[.5,.17,'Appliqué petal collar'],[.12,.3,'Petal-trim sleeves'],[.5,.92,'Patchwork aso-oke hem']]],
        ['striped-set','striped-set','stripe','#ecc9b8','Kente Stripe Suit',[[.5,.2,'Scalloped beaded lapel'],[.5,.4,'Ring-buckle belt'],[.22,.56,'Cargo pocket with beadwork']]],
        ['indigo-set','blue-overall','indigo','#c5d5f2','Indigo Strap Set',[[.5,.2,'Cross-strap bodice'],[.5,.46,'Fringed woven panel'],[.5,.85,'Wide-leg trouser']]],
        ['rose-tunic','pink-fringe','rose','#f2cdd7','Rose Fringe Tunic',[[.5,.35,'Floral beaded panel'],[.1,.22,'Striped kimono sleeves'],[.5,.66,'Hand-knotted fringe hem']]],
        ['gilded-kaftan','gold-kaftan','gilded','#ecdcae','Gilded Kaftan',[[.3,.42,'Hand-beaded gold half'],[.62,.52,'Oversized patch pocket'],[.62,.78,'Woven plaid half']]],
        ['spiral-kaftan','agbada','spiral','#c4d6e4','Spiral Kaftan',[[.5,.28,'Beaded spiral panel'],[.1,.42,'Beaded side pockets'],[.5,.94,'Fringed hem']]],
        ['sunrise-set','hijab-set','sunrise','#f5dcc0','Sunrise Set',[[.5,.27,'Embellished corset top'],[.12,.28,'Patchwork shawl'],[.5,.72,'Wide-leg striped trouser']]],
        ['cocoa-kaftan','stripe-kaftan','cocoa','#e1d0c3','Cocoa Stripe Kaftan',[[.2,.45,'Beaded patch pockets'],[.5,.71,'Embellished hem band'],[.5,.93,'Fringed edge']]],
        ['lace-gown','gown','lace','#c8d8ec','Lace Corset Gown',[[.5,.27,'Pearl-beaded corset bodice'],[.18,.33,'French lace sleeves'],[.5,.72,'Pleated satin skirt']]],
    ];
    $bb = ['leaf-kaftan' => [.216,.195,.574,.75], 'striped-set' => [.188,.092,.633,.85], 'blue-overall' => [.199,.1,.599,.889], 'pink-fringe' => [.132,.08,.669,.909], 'gold-kaftan' => [.221,.03,.591,.969], 'agbada' => [.196,.084,.667,.909], 'hijab-set' => [.188,.123,.611,.809], 'stripe-kaftan' => [.216,.08,.574,.909], 'gown' => [.256,.059,.459,.909]];
    $out = [];
    foreach ($L as $idx => [$slug, $img, $word, $bg, $tag, $hs]) {
        $post = get_page_by_path($slug, OBJECT, 'product'); if (!$post) continue; [$bx, $by, $bw, $bh] = $bb[$img]; $hs = array_map(fn($h) => [round($bx + $h[0] * $bw, 3), round($by + $h[1] * $bh, 3), $h[2]], $hs);
        $p = wc_get_product($post->ID); if (!$p) continue;
        $out[] = ['id' => $p->get_id(), 'name' => $p->get_name(), 'sub' => get_post_meta($p->get_id(), '_mc_subtitle', true), 'price' => wc_price($p->get_price()),
            'in' => $p->is_in_stock(), 'sizes' => mc_sizes($p->get_id()), 'thumb' => get_the_post_thumbnail_url($p->get_id(), 'medium_large'), 'url' => get_permalink($p->get_id()),
            'img' => mc_img($img . '.jpg'), 'hero' => mc_img('hero-' . $img . '.webp'), 'idx' => count($out), 'word' => $word, 'bg' => $bg, 'tag' => $tag, 'hs' => $hs];
    }
    /* extra looks: the newer pieces, shown only in Shop the Looks (not the home runway) */
    $bgs = ['#efe6e9','#e9ecef','#f1ebe3','#e8eee9','#eee8f1'];
    $ids = get_posts(['post_type' => 'product', 'post_status' => 'publish', 'posts_per_page' => -1, 'post__in' => range(90, 196), 'orderby' => 'ID', 'order' => 'DESC', 'fields' => 'ids']);
    foreach ($ids as $k => $pid) {
        $p = wc_get_product($pid); $im = get_the_post_thumbnail_url($pid, 'large'); if (!$p || !$im) continue;
        $sub = (string) get_post_meta($pid, '_mc_subtitle', true);
        $det = array_values(array_filter(array_map(fn($s) => ucfirst(trim($s)), preg_split('/,|&/', $sub))));
        $nm = preg_replace('/^The /', '', $p->get_name()); $w = strtolower(strtok($nm, ' '));
        $out[] = ['id' => $pid, 'name' => $p->get_name(), 'sub' => $sub, 'price' => wc_price($p->get_price()), 'in' => $p->is_in_stock(), 'sizes' => mc_sizes($pid),
            'thumb' => $im, 'url' => get_permalink($pid), 'img' => $im, 'hero' => $im, 'idx' => count($out), 'word' => $w, 'bg' => $bgs[$k % 5], 'tag' => $nm,
            'hs' => array_map(fn($t) => [null, null, $t], $det), 'x' => 1];
    }
    return $out;
}

/* ---------- card ---------- */
function mc_card($p) {
    $id = $p->get_id(); $on = in_array($id, mc_wishlist(), true);
    $imgs = array_filter(array_merge([get_post_thumbnail_id($id)], $p->get_gallery_image_ids()));
    $b = isset($imgs[1]) ? wp_get_attachment_image($imgs[1], 'mc-card', false, ['class' => 'b', 'loading' => 'lazy']) : '';
    $badge = $p->is_on_sale() ? 'Sale' : (get_post_meta($id, '_mc_badge', true));
    $avg = $p->get_average_rating(); $sub = get_post_meta($id, '_mc_subtitle', true);
    ob_start(); ?>
    <article class="card"><div class="ph"><a href="<?php echo esc_url(get_permalink($id)); ?>" aria-label="<?php echo esc_attr($p->get_name()); ?>" style="position:absolute;inset:0;z-index:1"></a>
    <?php if (!$p->is_in_stock()) echo '<div class="sold">Sold out</div>'; elseif ($p->managing_stock() && $p->get_stock_quantity() > 0 && $p->get_stock_quantity() <= 3) echo '<span class="badge low">Only ' . (int) $p->get_stock_quantity() . ' left</span>'; elseif ($badge) echo '<span class="badge">' . esc_html($badge) . '</span>'; ?>
    <?php echo wp_get_attachment_image($imgs ? reset($imgs) : 0, 'mc-card', false, ['loading' => 'lazy', 'sizes' => '(max-width:700px) 50vw, 25vw']) ?: '<img src="' . esc_url(wc_placeholder_img_src()) . '" alt="">'; echo $b; ?>
    <button class="heart <?php echo $on ? 'on' : ''; ?>" data-heart="<?php echo $id; ?>" aria-label="Wishlist"><?php echo mc_icon('heart'); ?></button>
    <?php if ($p->is_in_stock()) : ?><a class="quick" href="<?php echo esc_url(get_permalink($id)); ?>" style="z-index:3">Choose size</a><?php endif; ?></div>
    <h3><a href="<?php echo esc_url(get_permalink($id)); ?>"><?php echo esc_html($p->get_name()); ?></a></h3>
    <div class="meta"><?php echo $avg ? '<span class="stars">' . str_repeat('★', round($avg)) . '</span> ' . esc_html($avg) : esc_html($sub); ?></div>
    <div class="pr"><?php echo $p->get_price_html(); ?></div></article>
    <?php return ob_get_clean();
}

/* ---------- loop / archive overrides ---------- */
add_filter('loop_shop_columns', fn() => 4);
add_filter('loop_shop_per_page', fn() => 12);
remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
remove_all_actions('woocommerce_sidebar');
add_filter('woocommerce_breadcrumb_defaults', fn($d) => array_merge($d, ['wrap_before' => '<nav class="crumbs">', 'wrap_after' => '</nav>', 'delimiter' => ' / ']));
add_filter('woocommerce_currency_symbol', fn($s, $c) => $c === 'NGN' ? '₦' : $s, 10, 2);

/* ---------- order statuses + tracking ---------- */
add_action('init', function () {
    register_post_status('wc-shipped', ['label' => 'Shipped', 'public' => true, 'show_in_admin_all_list' => true, 'show_in_admin_status_list' => true, 'label_count' => _n_noop('Shipped <span class="count">(%s)</span>', 'Shipped <span class="count">(%s)</span>')]);
});
add_filter('wc_order_statuses', function ($s) { $o = []; foreach ($s as $k => $v) { $o[$k] = $v; if ($k === 'wc-processing') $o['wc-shipped'] = 'Shipped'; } return $o; });
add_filter('woocommerce_valid_order_statuses_for_payment_complete', fn($s) => $s);
add_action('woocommerce_admin_order_data_after_billing_address', function ($o) {
    woocommerce_wp_text_input(['id' => '_mc_tracking', 'label' => 'Tracking / courier note (customer sees this)', 'value' => $o->get_meta('_mc_tracking'), 'wrapper_class' => 'form-field-wide']);
});
add_action('woocommerce_process_shop_order_meta', function ($id) { if (isset($_POST['_mc_tracking'])) { $o = wc_get_order($id); $o->update_meta_data('_mc_tracking', sanitize_text_field($_POST['_mc_tracking'])); $o->save(); } });

/* ---------- defaults: shipping + bank transfer (run once) ---------- */
function mc_setup_store() {
    update_option('woocommerce_currency', 'NGN'); update_option('woocommerce_default_country', 'NG:LA');
    update_option('woocommerce_price_num_decimals', 0); update_option('woocommerce_enable_reviews', 'yes');
    update_option('woocommerce_review_rating_verification_required', 'yes'); update_option('woocommerce_enable_guest_checkout', 'yes');
    update_option('woocommerce_enable_myaccount_registration', 'yes'); update_option('woocommerce_calc_taxes', 'no'); update_option('woocommerce_manage_stock', 'yes');
    update_option('woocommerce_allowed_countries', 'specific'); update_option('woocommerce_specific_allowed_countries', ['NG']);
    update_option('woocommerce_store_address', 'Lagos'); update_option('woocommerce_store_city', 'Lagos'); update_option('woocommerce_email_from_name', 'Mariam Collectionzz');
    $zones = WC_Shipping_Zones::get_zones(); foreach ($zones as $z) { (new WC_Shipping_Zone($z['id']))->delete(); }
    $lag = new WC_Shipping_Zone(); $lag->set_zone_name('Lagos'); $lag->set_zone_order(1); $lag->save(); $lag->add_location('NG:LA', 'state'); $lag->save();
    $iid = $lag->add_shipping_method('flat_rate'); $m = WC_Shipping_Zones::get_shipping_method($iid); $m->init_instance_settings(); $m->update_option('title', 'Lagos delivery'); $m->update_option('cost', '3500');
    $fid = $lag->add_shipping_method('free_shipping'); $f = WC_Shipping_Zones::get_shipping_method($fid); $f->init_instance_settings(); $f->update_option('requires', 'min_amount'); $f->update_option('min_amount', '300000'); $f->update_option('title', 'Free delivery');
    $ng = new WC_Shipping_Zone(); $ng->set_zone_name('Rest of Nigeria'); $ng->set_zone_order(2); $ng->save(); $ng->add_location('NG', 'country'); $ng->save();
    $iid = $ng->add_shipping_method('flat_rate'); $m = WC_Shipping_Zones::get_shipping_method($iid); $m->init_instance_settings(); $m->update_option('title', 'Nationwide delivery'); $m->update_option('cost', '6000');
    $fid = $ng->add_shipping_method('free_shipping'); $f = WC_Shipping_Zones::get_shipping_method($fid); $f->init_instance_settings(); $f->update_option('requires', 'min_amount'); $f->update_option('min_amount', '300000'); $f->update_option('title', 'Free delivery');
    $b = get_option('woocommerce_bacs_settings', []); $b['enabled'] = 'yes'; $b['title'] = 'Bank transfer'; $b['description'] = 'Transfer to our account; we ship once payment is confirmed. Call ' . MC_PHONE . ' with questions.'; update_option('woocommerce_bacs_settings', $b);
}


/* cart: free-delivery progress */
add_action('woocommerce_before_cart_table', function () {
    $min = mc_free(); $t = WC()->cart->get_subtotal(); $left = max(0, $min - $t); $pct = min(100, round($t / $min * 100));
    echo '<div class="fdp"><div>' . ($left > 0 ? 'You’re <b>' . wc_price($left) . '</b> away from free delivery.' : '<b>You’ve unlocked free delivery.</b>') . '</div><i><u style="width:' . $pct . '%"></u></i></div>';
});

/* v47 Shop now on a product page goes straight to checkout */
add_filter('woocommerce_add_to_cart_redirect', function ($url) { return wp_doing_ajax() ? $url : wc_get_checkout_url(); }, 99);
