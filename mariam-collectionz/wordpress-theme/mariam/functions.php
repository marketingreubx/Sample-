<?php
if (!defined('ABSPATH')) exit;
define('MC_VER', '1.0.0');
define('MC_PHONE', '09048312109');
require_once get_template_directory() . '/inc/shop.php';
require_once get_template_directory() . '/inc/account.php';
require_once get_template_directory() . '/inc/staff.php';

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
    wp_enqueue_style('mc-fonts', 'https://fonts.googleapis.com/css2?family=Libre+Caslon+Display&family=Libre+Caslon+Text:ital@0;1&family=Hanken+Grotesk:wght@300;400;500;600&display=swap', [], null);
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
    echo '<section class="pb2" style="--bg:' . $m[1] . '"><div class="pb2-ghost">' . $m[2] . '</div><div class="pb2-floor"></div><div class="pb2-in"><nav class="pb2-cr"><a href="' . esc_url(home_url('/')) . '">Home</a><span>/</span>' . esc_html($title) . '</nav>' . ($eyebrow ? '<small>' . esc_html($eyebrow) . '</small>' : '') . '<h1>' . esc_html($title) . '</h1>' . ($text ? '<p>' . esc_html($text) . '</p>' : '') . '</div><div class="pb2-m"><img class="s" src="' . esc_url(mc_img('hero-' . $a . '.webp')) . '" alt=""><img class="c" src="' . esc_url(mc_img('hero-' . $k . '.webp')) . '" alt=""><img class="s" src="' . esc_url(mc_img('hero-' . $c . '.webp')) . '" alt=""></div></section>';
}
function mc_page_banner() {
    if (is_front_page()) return;
    if (is_shop()) mc_banner('New In', 'The collection', 'striped-set.jpg', 'Hand-woven aso-oke, finished by hand in small batches. Every piece ships from Lagos.', 'center 30%');
    elseif (is_product_category()) { $t = get_queried_object(); $m = ['kaftans' => ['leaf-kaftan-2.jpg', 'Floor-length, generous and easy to wear. Hand-appliquéd, beaded or fringed.', 'center 40%'], 'sets' => ['blue-overall.jpg', 'Tailored two-piece sets in strip-woven cloth. Wear together or split.', 'center 35%'], 'occasion' => ['gown.jpg', 'Lace, pearl and pleated satin for weddings and big days. Made to measure on request.', 'center 30%']][$t->slug] ?? ['leaf-kaftan.jpg', '', 'center 30%']; mc_banner($t->name, 'Shop', $m[0], $m[1], $m[2]); }
    elseif (is_search()) mc_banner('Search', 'Results', 'gold-kaftan.jpg', get_search_query());
    elseif (is_account_page()) mc_banner(is_user_logged_in() ? 'My Account' : 'Sign in', 'Your account', 'pink-fringe.jpg', 'Track orders, save pieces you love and manage your details.', 'center 40%');
    elseif (is_cart()) mc_banner('Your Bag', 'Review your order', 'agbada.jpg', 'Free delivery on orders over ₦300,000.', 'center 35%');
    elseif (is_checkout()) mc_banner('Checkout', 'Almost yours', 'hijab-set.jpg', 'Pay by card or bank transfer. Delivery across Nigeria.', 'center 35%');
    elseif (is_page()) { $m = ['about' => ['About Mariam Collectionz', 'Our story', 'agbada-2.jpg', 'A women’s ready-to-wear label built on hand-woven aso-oke, since 2017.'], 'contact' => ['Contact us', 'We’d love to hear from you', 'gown-close.jpg', 'Questions, custom orders, or help choosing a size. Call or send an enquiry.'], 'shop-the-looks' => ['Shop the Looks', 'See it styled', 'leaf-kaftan.jpg', 'Explore each outfit, tap the details, then add it to your bag.'], 'size-guide' => ['Size guide', 'Find your fit', 'blue-overall-2.jpg', 'Measure once, order with confidence.'], 'shipping-returns' => ['Shipping & returns', 'Delivery across Nigeria', 'gold-kaftan-2.jpg', 'Lagos 1–3 days, nationwide 3–7 days. Free over ₦300,000.']][get_post_field('post_name')] ?? [get_the_title(), 'Mariam Collectionz', 'agbada-2.jpg', '']; mc_banner($m[0], $m[1], $m[2], $m[3], 'center 30%'); }
}
function mc_promo($title, $text, $btn, $url, $img) {
    echo '<div class="wrap"><div class="promo"><div><small>Mariam Collectionz</small><h2>' . esc_html($title) . '</h2><p>' . esc_html($text) . '</p><a class="btn gold" href="' . esc_url($url) . '">' . esc_html($btn) . '</a></div><img loading="lazy" src="' . esc_url(mc_img($img)) . '" alt=""></div></div>';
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
add_action('wp_head', function () { if (is_front_page()) echo '<meta name="description" content="Mariam Collectionz: luxury ready-to-wear kaftans, sets and gowns in hand-woven aso-oke. Delivered across Nigeria.">' . "\n"; });

/* trust strip */
function mc_trust() {
    echo '<div class="wrap"><div class="trust">';
    foreach ([['Free delivery', 'On orders over ₦300,000'], ['Secure payment', 'Card or bank transfer'], ['Hand-finished', 'Small batches since 2017'], ['Made to measure', 'Call ' . MC_PHONE]] as $x) echo '<div><b>' . $x[0] . '</b><span>' . $x[1] . '</span></div>';
    echo '</div></div>';
}
/* looks section (home + dedicated page) */
function mc_looks_section($intro = true) { ?>
<section class="sl" id="looks"><div class="wrap">
 <?php if ($intro) : ?><div class="sl-head"><span class="eyebrow">See it styled</span><h2>Shop the Looks</h2><p>Pick an outfit below. Tap the numbered dots on the photo to see the details, choose your size, and add it to your bag.</p></div><?php endif; ?>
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
