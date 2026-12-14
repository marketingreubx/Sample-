<?php
if (!defined('ABSPATH')) exit;
define('MC_VER', '1.0.0');
define('MC_PHONE', '09048312109');
require_once get_template_directory() . '/inc/shop.php';
require_once get_template_directory() . '/inc/account.php';
require_once get_template_directory() . '/inc/staff.php';

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('woocommerce');
    add_theme_support('wc-product-gallery-slider');
    add_theme_support('custom-logo');
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('mc-fonts', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Montserrat:wght@300;400;500;600&display=swap', [], null);
    wp_enqueue_style('mc-style', get_stylesheet_uri(), ['mc-fonts'], MC_VER . '.' . filemtime(get_stylesheet_directory() . '/style.css'));
    wp_enqueue_script('mc-js', get_template_directory_uri() . '/mariam.js', [], MC_VER . '.' . filemtime(get_stylesheet_directory() . '/mariam.js'), true);
    wp_localize_script('mc-js', 'MC', [
        'ajax'  => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('mc'),
        'login' => function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/'),
        'cart'  => function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/'),
        'in'    => is_user_logged_in(),
        'wish'  => mc_wishlist(),
        'looks' => is_front_page() ? mc_looks() : [],
        'cur'   => '₦',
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
