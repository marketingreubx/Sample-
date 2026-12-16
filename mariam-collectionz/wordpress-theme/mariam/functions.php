<?php
if (!defined('ABSPATH')) exit;
define('MC_VER', '1.0.0');
define('MC_PHONE', get_option('mc_phone') ?: '09038232917');
define('MC_EMAIL', get_option('mc_email') ?: 'hello@mariamcollectionz.com');
function mc_free() { $v = (float) get_option('mc_free_ship', 300000); return $v > 0 ? $v : 300000; }
function mc_free_txt() { return '₦' . number_format(mc_free()); }
require_once get_template_directory() . '/inc/shop.php';
require_once get_template_directory() . '/inc/account.php';
require_once get_template_directory() . '/inc/staff.php';
require_once get_template_directory() . '/inc/delivery.php';
require_once get_template_directory() . '/inc/assistant.php';
require_once get_template_directory() . '/inc/staff-app.php';
require_once get_template_directory() . '/inc/staff-more.php';
require_once get_template_directory() . '/inc/client.php';
require_once get_template_directory() . '/inc/autologin.php';
require_once get_template_directory() . '/inc/dash.php';
require_once get_template_directory() . '/inc/staff-pro.php';
require_once get_template_directory() . '/inc/pixel.php';
require_once get_template_directory() . '/inc/checkout.php';
require_once get_template_directory() . '/inc/mobile.php';
require_once get_template_directory() . '/inc/bestsellers.php';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag'); add_image_size('mc-card', 900, 1260, false); add_image_size('mc-big', 1400, 2000, false);
    add_filter('jpeg_quality', fn() => 90); add_filter('big_image_size_threshold', '__return_false');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-slider');
    add_theme_support('custom-logo');
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('mc-fonts', 'https://fonts.googleapis.com/css2?family=Marcellus&family=Red+Hat+Text:wght@400;500;600&display=swap', [], null);
    wp_enqueue_style('mc-style', get_stylesheet_uri(), ['mc-fonts'], MC_VER . '.' . filemtime(get_stylesheet_directory() . '/style.css'));
    wp_enqueue_script('mc-js', get_template_directory_uri() . '/mariam.js', [], MC_VER . '.' . filemtime(get_stylesheet_directory() . '/mariam.js'), true);
    wp_localize_script('mc-js', 'MC', [
        'ajax'  => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('mc'),
        'login' => function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/'),
        'cart'  => function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/'),
        'in'    => is_user_logged_in(),
        'wish'  => mc_wishlist(),
        'looks' => (is_front_page() || is_page('shop-the-looks')) ? mc_looks() : [],
        'best'  => is_front_page() ? mc_best_looks(12) : [],
        'cur'   => '₦',
        'size'  => home_url('/size-guide/'),
        'looksUrl' => home_url('/shop-the-looks/'),
    ]);
});
add_filter('woocommerce_enqueue_styles', '__return_empty_array');
add_filter('body_class', fn($c) => array_merge($c, ['mc']));
add_filter('show_admin_bar', fn($s) => current_user_can('edit_posts') ? $s : false);

function mc_img($f) { return get_template_directory_uri() . '/img/' . $f; }
function mc_icon($n) {
    $i = [
        'bag'    => '<svg viewBox="0 0 24 24"><path d="M5 8h14l-1 12H6L5 8zM9 8V6a3 3 0 016 0v2"/></svg>',
        'user'   => '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4 4-6 8-6s7 2 8 6"/></svg>',
        'heart'  => '<svg viewBox="0 0 24 24"><path d="M12 20s-7-4.6-7-10a4 4 0 017-2.6A4 4 0 0119 10c0 5.4-7 10-7 10z"/></svg>',
        'search' => '<svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4 4"/></svg>',
        'menu'   => '<svg viewBox="0 0 24 24"><path d="M4 8h16M4 16h10"/></svg>',
    ];
    return $i[$n] ?? '';
}

// ---- newsletter ----
function mc_subscribe() {
    check_ajax_referer('mc', 'n');
    $e = sanitize_email($_POST['email'] ?? '');
    if (!is_email($e)) wp_send_json_error('Enter a valid email.');
    $l = get_option('mc_subscribers', []);
    if (!isset($l[$e])) { $l[$e] = current_time('mysql'); update_option('mc_subscribers', $l, false); }
    wp_send_json_success('Thank you. You’re on the list.');
}
add_action('wp_ajax_mc_subscribe', 'mc_subscribe');
add_action('wp_ajax_nopriv_mc_subscribe', 'mc_subscribe');

/* page banner */
function mc_banner($title, $eyebrow = '', $img = 'leaf-kaftan.jpg', $text = '', $pos = '') {
    $L = [['leaf-kaftan','#d6c8ee','petal'],['striped-set','#ecc9b8','stripe'],['blue-overall','#c5d5f2','indigo'],['pink-fringe','#f2cdd7','rose'],['gold-kaftan','#ecdcae','gilded'],['agbada','#c4d6e4','spiral'],['hijab-set','#f5dcc0','sunrise'],['stripe-kaftan','#e1d0c3','cocoa'],['gown','#c8d8ec','lace']];
    $k = preg_replace('/(-2|-close)?\.jpg$/', '', $img); $i = 0; foreach ($L as $n => $x) if ($x[0] === $k) $i = $n;
    $m = $L[$i]; $a = $L[($i + 8) % 9][0]; $c = $L[($i + 1) % 9][0];
    echo '<section class="pb2" style="--bg:' . $m[1] . '"><div class="pb2-ghost">' . $m[2] . '</div><div class="pb2-floor"></div><div class="pb2-in"><nav class="pb2-cr"><a href="' . esc_url(home_url('/')) . '">Home</a><span>/</span>' . esc_html($title) . '</nav>' . ($eyebrow ? '<small>' . esc_html($eyebrow) . '</small>' : '') . '<h1>' . esc_html($title) . '</h1>' . ($text ? '<p>' . esc_html($text) . '</p>' : '') . '</div><div class="pb2-m pb2-run" data-i="' . $i . '"><div class="pb2-row">' . implode('', array_map(function ($x) { return '<figure><img src="' . esc_url(mc_img('hero-' . $x[0] . '.webp')) . '" alt="" draggable="false"></figure>'; }, $L)) . '</div></div></section>';
}
function mc_page_banner() {
    if (is_front_page() || (function_exists('mc_is_dash') && mc_is_dash())) return;
    if (is_shop()) mc_banner('New In', 'The collection', 'striped-set.jpg', 'Hand-woven aso-oke, finished by hand in small batches. Every piece ships from Abuja.', 'center 30%');
    elseif (is_product_category()) { $t = get_queried_object(); $m = ['kaftans' => ['leaf-kaftan-2.jpg', 'Floor-length, generous and easy to wear. Hand-appliquéd, beaded or fringed.', 'center 40%'], 'sets' => ['blue-overall.jpg', 'Tailored two-piece sets in strip-woven cloth. Wear together or split.', 'center 35%'], 'occasion' => ['gown.jpg', 'Lace, pearl and pleated satin for weddings and big days. Made to measure on request.', 'center 30%']][$t->slug] ?? ['leaf-kaftan.jpg', '', 'center 30%']; mc_banner($t->name, 'Shop', $m[0], $m[1], $m[2]); }
    elseif (is_search()) mc_banner('Search', 'Results', 'gold-kaftan.jpg', get_search_query());
    elseif (is_account_page()) mc_banner(is_user_logged_in() ? 'My Account' : 'Sign in', 'Your account', 'pink-fringe.jpg', 'Track orders, save pieces you love and manage your details.', 'center 40%');
    elseif (is_cart()) mc_banner('Your Bag', 'Review your order', 'agbada.jpg', 'Free delivery on orders over ' . mc_free_txt() . '.', 'center 35%');
    elseif (is_checkout()) { if (function_exists('mc_checkout_head')) mc_checkout_head(); }
    elseif (is_page()) { $m = ['about' => ['About Mariam Collectionzz', 'Our story', 'agbada-2.jpg', 'A women’s ready-to-wear label built on hand-woven aso-oke, since 2017.'], 'categories' => ['Shop by category', 'Categories', 'leaf-kaftan.jpg', 'Kaftans, sets and occasion wear. Pick a category to see every piece.'], 'contact' => ['Contact us', 'We’d love to hear from you', 'gown-close.jpg', 'Questions, custom orders, or help choosing a size. Call or send an enquiry.'], 'shop-the-looks' => ['Shop the Looks', 'See it styled', 'leaf-kaftan.jpg', 'Explore each outfit, tap the details, then add it to your bag.'], 'size-guide' => ['Size guide', 'Find your fit', 'blue-overall-2.jpg', 'Measure once, order with confidence.'], 'shipping-returns' => ['Shipping & returns', 'Nationwide and international', 'gold-kaftan-2.jpg', 'Delivery across Nigeria, the UK and the US. Free delivery in Nigeria on orders over ' . mc_free_txt() . '.']][get_post_field('post_name')] ?? [get_the_title(), 'Mariam Collectionzz', 'agbada-2.jpg', '']; mc_banner($m[0], $m[1], $m[2], $m[3], 'center 30%'); }
}
function mc_promo($title, $text, $btn, $url, $img = '', $bg = 'stripe-kaftan.jpg', $cut = '', $dance = false) {
    $dz = '';
    if ($dance) { $list = []; foreach (['cut-gown.webp','cut-pink-fringe.webp','cut-gold-kaftan.webp','cut-stripe-kaftan.webp','cut-hijab-set.webp','cut-leaf-kaftan.webp'] as $x) $list[] = mc_img($x); $dz = ' data-cuts="' . esc_attr(implode('|', $list)) . '"'; }
    $vid = $dance ? get_option('mc_promo_video', '') : '';
    if ($vid) { echo '<div class="wrap"><div class="gx gx-pr gx-hasvid" style="--im:url(' . esc_url(mc_img($bg)) . ')"><video class="gx-vid" autoplay muted loop playsinline preload="metadata" poster="' . esc_url(mc_img($bg)) . '"><source src="' . esc_url($vid) . '" type="video/mp4"></video><div class="gp"><small>Mariam Collectionzz</small><h2>' . esc_html($title) . '</h2><p>' . esc_html($text) . '</p><a class="btn gold" href="' . esc_url($url) . '">' . esc_html($btn) . '</a></div></div></div>'; return; }
    echo '<div class="wrap"><div class="gx gx-pr' . ($dance ? ' gx-dance' : '') . '"' . $dz . ' style="--im:url(' . esc_url(mc_img($bg)) . ')"><div class="gp"><small>Mariam Collectionzz</small><h2>' . esc_html($title) . '</h2><p>' . esc_html($text) . '</p><a class="btn gold" href="' . esc_url($url) . '">' . esc_html($btn) . '</a></div>' . ($cut ? '<img class="gx-cut" loading="lazy" src="' . esc_url(mc_img($cut)) . '" alt="">' : '') . '</div></div>';
}

/* reviews: approved shop reviews first, then the sample ones below (replace with Mariam's real client reviews) */
function mc_reviews($n = 3) {
    $out = [];
    foreach (get_comments(['type' => 'review', 'status' => 'approve', 'number' => 12]) as $c) {
        $r = (int) get_comment_meta($c->comment_ID, 'rating', true);
        if ($r && $r < 4) continue;
        $out[] = ['q' => wp_trim_words($c->comment_content, 40), 'n' => $c->comment_author, 'p' => get_the_title($c->comment_post_ID), 'r' => $r ?: 5];
        if (count($out) >= $n) return $out;
    }
    $sample = get_option('mc_reviews', [
        ['q' => 'The beading on my kaftan is even better in person. I wore it to my sister\'s introduction and people kept asking where it came from.', 'n' => 'Funmi A.', 'p' => 'The Gilded Kaftan · Lagos', 'r' => 5],
        ['q' => 'I ordered on Monday and it reached Abuja by Thursday, packed so neatly. The fabric is heavy and soft, you can tell it is hand-woven.', 'n' => 'Halima B.', 'p' => 'The Spiral Kaftan · Abuja', 'r' => 5],
        ['q' => 'They made my occasion gown to my measurements and the fit was right the first time. Worth every naira.', 'n' => 'Chioma O.', 'p' => 'The Lace Corset Gown · Port Harcourt', 'r' => 5],
        ['q' => 'Wore the Sunrise Set to a wedding in Ibadan and I lost count of the compliments. The shawl is my favourite part.', 'n' => 'Bisola K.', 'p' => 'The Sunrise Set · Ibadan', 'r' => 5],
        ['q' => 'Comfortable enough for a long owambe and still looks expensive. My second order already.', 'n' => 'Kemi O.', 'p' => 'The Cocoa Stripe Kaftan · Lagos', 'r' => 5],
        ['q' => 'The size guide was spot on. I picked 2XL and it fits beautifully, not too loose.', 'n' => 'Amina S.', 'p' => 'The Petal Kaftan · Kano', 'r' => 5],
        ['q' => 'Ordered for my mum\'s 60th. She has worn it twice since. Delivery to Enugu was quick.', 'n' => 'Ngozi E.', 'p' => 'The Rose Fringe Tunic · Enugu', 'r' => 5],
        ['q' => 'The suit is so sharp. Heavy aso-oke, neat finishing inside and out.', 'n' => 'Tolu A.', 'p' => 'The Kente Stripe Suit · Abeokuta', 'r' => 5],
        ['q' => 'Paid online, got my confirmation straight away and could track the order. Easy from start to finish.', 'n' => 'Zainab M.', 'p' => 'The Indigo Strap Set · Abuja', 'r' => 5],
        ['q' => 'I wore it for Sallah and my whole family wanted the link. The colours are even richer than the photos.', 'n' => 'Fatima Y.', 'p' => 'The Spiral Kaftan · Kaduna', 'r' => 5],
        ['q' => 'Beautiful gown, the pleats hold their shape all night. I felt like the best dressed guest.', 'n' => 'Ada N.', 'p' => 'The Lace Corset Gown · Lagos', 'r' => 5],
        ['q' => 'Love that every piece feels one of a kind. The fringe and beadwork are done by hand and it shows.', 'n' => 'Yetunde F.', 'p' => 'The Gilded Kaftan · Oyo', 'r' => 5],
        ['q' => 'Picked it up at the studio in Abuja and the team helped me with the fit. Lovely people, lovely clothes.', 'n' => 'Hauwa D.', 'p' => 'The Cocoa Stripe Kaftan · Abuja', 'r' => 5],
        ['q' => 'I live in London and it arrived in under a week. The quality is better than pieces I have bought here.', 'n' => 'Ronke L.', 'p' => 'The Sunrise Set · London', 'r' => 5],
        ['q' => 'My go-to for every event now. Each time I wear Mariam, someone asks for the name.', 'n' => 'Maryam I.', 'p' => 'The Petal Kaftan · Abuja', 'r' => 5],
        ['q' => 'The colours are rich and the cut is flattering on a fuller figure. I finally feel seen.', 'n' => 'Joy U.', 'p' => 'The Rose Fringe Tunic · Uyo', 'r' => 5],
        ['q' => 'Ordered two sets for my bridal shower. Both came beautifully wrapped and right on time.', 'n' => 'Aisha G.', 'p' => 'The Indigo Strap Set · Abuja', 'r' => 5],
        ['q' => 'Sent one to my cousin in Houston as a gift. She called me screaming. Shipping was smooth.', 'n' => 'Ifeoma C.', 'p' => 'The Gilded Kaftan · Houston', 'r' => 5],
    ]);
    return array_slice(array_merge($out, $sample), 0, $n);
}

/* enquiry form */
function mc_contact() {
    check_ajax_referer('mc', 'n');
    $n = sanitize_text_field($_POST['name'] ?? ''); $e = sanitize_email($_POST['email'] ?? ''); $ph = sanitize_text_field($_POST['phone'] ?? ''); $t = sanitize_text_field($_POST['topic'] ?? ''); $m = sanitize_textarea_field($_POST['message'] ?? '');
    if (!$n || (!is_email($e) && !$ph) || !$m) wp_send_json_error('Please add your name, a phone or email, and a message.');
    $l = get_option('mc_enquiries', []); array_unshift($l, ['t' => current_time('mysql'), 'name' => $n, 'email' => $e, 'phone' => $ph, 'topic' => $t, 'msg' => $m]); update_option('mc_enquiries', array_slice($l, 0, 200), false);
    wp_mail(get_option('admin_email'), 'New enquiry: ' . $t, "Name: $n\nPhone: $ph\nEmail: $e\nTopic: $t\n\n$m", $e ? ['Reply-To: ' . $e] : []);
    wp_send_json_success('Thank you. We’ll reply within one working day. For anything urgent call ' . MC_PHONE . '.');
}
add_action('wp_ajax_mc_contact', 'mc_contact'); add_action('wp_ajax_nopriv_mc_contact', 'mc_contact');
add_action('wp_head', function () { if (is_front_page()) echo '<meta name="description" content="Mariam Collectionzz: luxury ready-to-wear kaftans, sets and gowns in hand-woven aso-oke. Delivered across Nigeria, the UK and the US.">' . "\n"; });

/* trust strip */
function mc_trust() {
    $v = 'a';
        if ($v === 'a') {
        $rows = [['Complimentary delivery', 'On orders over ' . mc_free_txt() . ''], ['Secure payment', 'Pay by bank transfer'], ['Hand-finished', 'Small batches since 2017'], ['Sizes XS to 3XL', '<a href="' . esc_url(home_url('/size-guide/')) . '">See the size guide</a>']];
        echo '<section class="mc-tb2"><div class="wrap"><ul>';
        $li = '';
        foreach ($rows as $x) $li .= '<li><b>' . $x[0] . '</b><span>' . $x[1] . '</span></li>';
        echo $li . '</ul><ul class="tb2-dup" aria-hidden="true">' . str_replace('<a ', '<a tabindex="-1" ', $li) . '</ul></div></section>';
        return;
    }
    $rows = ['Complimentary delivery over ' . mc_free_txt() . '', 'Secure payment by bank transfer', 'Hand-finished in small batches since 2017', 'Sizes XS to 3XL'];
    $li = '';
    foreach ($rows as $x) $li .= '<li>' . $x . '</li>';
    echo '<section class="mc-tb" aria-label="Shopping with us"><div class="mc-tb-track"><ul>' . $li . '</ul><ul class="mc-tb-dup" aria-hidden="true">' . $li . '</ul></div></section>';
}

/* looks section (home + dedicated page) */
function mc_looks_section($intro = true) { ?>
<section class="sl" id="looks"><div class="wrap">
 <?php if ($intro) : ?><div class="sl-head"><?php if (is_front_page()) : ?><span class="eyebrow">Most loved</span><h2>Best Sellers</h2><p>Our most ordered pieces. Tap the numbered dots to see the details, choose your size, and add it to your bag.</p><?php else : ?><span class="eyebrow">See it styled</span><h2>Shop the Looks</h2><p>Pick an outfit below. Tap the numbered dots on the photo to see the details, choose your size, and add it to your bag.</p><?php endif; ?></div><?php endif; ?>
 <div class="sl-steps"><span><i>1</i>Pick a look</span><span><i>2</i>Tap the dots</span><span><i>3</i>Choose size &amp; add</span></div>
 <div class="sl-grid"><div class="sl-stage" id="slStage"><div class="sl-ghost" id="slGhost"></div><button class="sl-ar l" data-d="-1" aria-label="Previous look">←</button><div class="sl-fig" id="slFig"><img id="slImg" alt=""></div><button class="sl-ar r" data-d="1" aria-label="Next look">→</button><div class="sl-count" id="slCount"></div></div>
 <aside class="sl-panel" id="slPanel"></aside></div>
 <div class="sl-thumbs" id="slThumbs" role="tablist"></div>
</div></section>
<?php }

/* vertical focal point so the face is always inside the banner crop */
function mc_face_pos($img) {
    $fy = ['leaf-kaftan-2.jpg' => .206, 'striped-set.jpg' => .163, 'blue-overall.jpg' => .177, 'blue-overall-2.jpg' => .154, 'pink-fringe.jpg' => .171, 'gold-kaftan.jpg' => .185, 'gold-kaftan-2.jpg' => .209, 'agbada.jpg' => .178, 'agbada-2.jpg' => .163, 'hijab-set.jpg' => .196, 'gown.jpg' => .144, 'gown-close.jpg' => .179, 'stripe-kaftan.jpg' => .199, 'leaf-kaftan.jpg' => .19][$img] ?? .18;
    return round(max(0, min(100, ($fy - 0.124) / 0.724 * 100)), 1);
}

/* v33 best sellers: top looks by sales, original order breaks ties */
function mc_best_looks($n = 10) {
    $L = mc_looks();
    foreach ($L as $i => &$l) { $l['_s'] = (int) get_post_meta($l['id'] ?? 0, 'total_sales', true); $l['_o'] = $i; } unset($l);
    usort($L, fn($a, $b) => [$b['_s'], $a['_o']] <=> [$a['_s'], $b['_o']]);
    $L = array_slice($L, 0, $n);
    foreach ($L as $i => &$l) { $l['idx'] = $i; unset($l['_s'], $l['_o']); } unset($l);
    return $L;
}
/* v64 dancing model on home promo banner */
add_action('wp_footer', function () { if (!is_front_page()) return; ?>
<script>(function(){var b=document.querySelector('.gx-dance');if(!b)return;var im=b.querySelector('.gx-cut');var l=(b.getAttribute('data-cuts')||'').split('|').filter(Boolean);if(!im||l.length<2)return;l.forEach(function(u){var i=new Image();i.src=u;});im.classList.add('dance');if(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)return;var n=0;setInterval(function(){im.classList.add('swap');setTimeout(function(){n=(n+1)%l.length;im.src=l[n];im.classList.remove('swap');},450);},7200);})();</script>
<?php }, 99);
