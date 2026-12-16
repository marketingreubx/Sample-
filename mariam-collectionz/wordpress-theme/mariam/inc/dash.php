<?php
/* Signed-in account = clean app: no site menu, banner, reviews or footer. Shop and pay from inside it. */
if (!defined('ABSPATH')) exit;
function mc_is_dash() { return function_exists('is_account_page') && is_account_page() && is_user_logged_in() && !is_checkout(); }
add_filter('body_class', function ($c) { if (mc_is_dash()) $c[] = 'mc-dash'; return $c; });
add_action('init', function () {
    add_rewrite_endpoint('store', EP_ROOT | EP_PAGES);
    if (get_option('mc_dash_rw') != 1) { flush_rewrite_rules(false); update_option('mc_dash_rw', 1); }
});
add_filter('woocommerce_get_query_vars', fn($v) => $v + ['store' => 'store']);
add_filter('woocommerce_endpoint_store_title', fn() => 'Shop');
add_filter('woocommerce_account_menu_items', function ($i) { return array_slice($i, 0, 1, true) + ['store' => 'Shop'] + array_slice($i, 1, null, true); }, 30);

function mc_dash_bar() {
    $n = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    $bag = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7h12l-1 13H7zM9 7a3 3 0 0 1 6 0"/></svg>';
    echo '<header class="dsh-bar"><a class="dsh-logo" href="' . esc_url(wc_get_page_permalink('myaccount')) . '"><img src="' . esc_url(mc_img('logo.png')) . '" alt="Mariam Collectionzz"></a>'
        . '<nav><a class="dsh-shop" href="' . esc_url(wc_get_account_endpoint_url('store')) . '">Shop</a>'
        . '<a class="dsh-bag" href="' . esc_url(wc_get_checkout_url()) . '" aria-label="Bag and checkout">' . $bag . '<b class="mc-cart-n" data-n="' . (int) $n . '">' . (int) $n . '</b></a>'
        . '</nav></header>';
}

add_action('woocommerce_account_store_endpoint', function () {
    $cats = ['' => 'All', 'kaftans' => 'Kaftans', 'sets' => 'Sets', 'occasion' => 'Occasion']; $c = sanitize_key($_GET['c'] ?? '');
    $args = ['limit' => 60, 'status' => 'publish', 'stock_status' => 'instock', 'orderby' => 'date', 'order' => 'DESC'];
    if ($c && isset($cats[$c])) $args['category'] = [$c];
    $base = wc_get_account_endpoint_url('store');
    echo '<div class="dsh-shop-h"><h2>Shop</h2><p>Pick your size, add to your bag and pay without leaving your account.</p><div class="dsh-chips">';
    foreach ($cats as $k => $l) echo '<a class="' . ($k === $c ? 'on' : '') . '" href="' . esc_url($k ? add_query_arg('c', $k, $base) : $base) . '">' . esc_html($l) . '</a>';
    echo '</div></div><div class="dsh-grid">';
    foreach (wc_get_products($args) as $p) {
        $id = $p->get_id(); $sz = mc_sizes($id);
        echo '<article class="dsh-p" data-id="' . $id . '"><a class="dsh-img" href="' . esc_url($p->get_permalink()) . '">' . $p->get_image('medium_large', ['loading' => 'lazy', 'sizes' => '(max-width:700px) 50vw, 260px']) . '</a><div class="dsh-pb"><b>' . esc_html($p->get_name()) . '</b><span class="dsh-pr">' . wp_kses_post($p->get_price_html()) . '</span>'
            . '<div class="dsh-sz">' . implode('', array_map(fn($s) => '<button type="button" data-s="' . esc_attr($s) . '">' . esc_html($s) . '</button>', $sz)) . '</div>'
            . '<button type="button" class="dsh-add">Add to bag</button></div></article>';
    }
    echo '</div>';
    $n = WC()->cart ? WC()->cart->get_cart_contents_count() : 0; $t = WC()->cart ? wp_strip_all_tags(WC()->cart->get_cart_total()) : '';
    echo '<div class="dsh-pay' . ($n ? ' on' : '') . '" id="dshPay"><span><b id="dshN">' . (int) $n . '</b> in your bag · <b id="dshT">' . esc_html($t) . '</b></span><a class="btn" href="' . esc_url(wc_get_checkout_url()) . '">Pay now</a></div>';
    ?><script>(function(){var g=document.querySelector('.dsh-grid');if(!g)return;
g.addEventListener('click',function(e){var s=e.target.closest('.dsh-sz button'),a=e.target.closest('.dsh-add');
 if(s){var w=s.parentNode;w.querySelectorAll('button').forEach(function(b){b.classList.toggle('on',b===s)});w.classList.remove('need');return}
 if(!a)return;var c=a.closest('.dsh-p'),on=c.querySelector('.dsh-sz .on');if(!on){c.querySelector('.dsh-sz').classList.add('need');a.textContent='Choose a size';setTimeout(function(){a.textContent='Add to bag'},1600);return}
 a.disabled=true;a.textContent='Adding…';
 fetch(MC.ajax,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({action:'mc_add',n:MC.nonce,id:c.dataset.id,size:on.dataset.s})}).then(function(r){return r.json()}).then(function(r){a.disabled=false;
  if(!r.success){a.textContent=r.data||'Try again';setTimeout(function(){a.textContent='Add to bag'},1800);return}
  a.textContent='Added ✓';setTimeout(function(){a.textContent='Add to bag'},1600);
  document.querySelectorAll('.mc-cart-n').forEach(function(b){b.textContent=r.data.count;b.dataset.n=r.data.count});
  document.getElementById('dshN').textContent=r.data.count;if(r.data.total)document.getElementById('dshT').textContent=r.data.total;document.getElementById('dshPay').classList.add('on')})
 .catch(function(){a.disabled=false;a.textContent='Add to bag'})});})();</script><?php
});

/* dashboard: one tidy account card at the bottom instead of sign-out links in the bar and menu */
add_filter('woocommerce_account_menu_items', function ($i) { if (function_exists('mc_is_dash') && mc_is_dash()) unset($i['customer-logout']); return $i; }, 99);
add_action('woocommerce_account_content', function () {
    if (!mc_is_dash()) return; $u = wp_get_current_user(); $nm = trim($u->first_name) ?: $u->display_name;
    $ic = fn($d) => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="' . $d . '"/></svg>';
    echo '<div class="dsh-acct"><div class="dsh-ac-h"><span class="dsh-av">' . esc_html(mb_strtoupper(mb_substr($nm, 0, 1))) . '</span><div><b>' . esc_html($nm) . '</b><small>' . esc_html($u->user_email) . '</small></div></div><div class="dsh-ac-l">'
        . '<a href="' . esc_url(wc_get_account_endpoint_url('store')) . '">' . $ic('M6 7h12l-1 13H7zM9 7a3 3 0 0 1 6 0') . '<span>Shop</span></a>'
        . '<a href="' . esc_url('tel:+234' . ltrim(MC_PHONE, '0')) . '">' . $ic('M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2') . '<span>Call us</span></a>'
        . '<a href="' . esc_url(wc_logout_url()) . '">' . $ic('M15 4h4v16h-4M10 16l-4-4 4-4M6 12h10') . '<span>Sign out</span></a></div></div>';
}, 99);
