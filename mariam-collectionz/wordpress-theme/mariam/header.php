<?php if (!defined('ABSPATH')) exit; $cats = ['kaftans' => 'Kaftans', 'sets' => 'Sets', 'occasion' => 'Occasion']; $shop = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/'); ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#3f1c2e"><style>html{background:#3f1c2e}</style>
<link rel="icon" href="<?php echo esc_url(mc_img('mark.png')); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); if (function_exists('mc_is_dash') && mc_is_dash()) mc_dash_bar(); ?>
<div class="ann"><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>"><?php $ann = trim((string) get_option('mc_ann', '')); echo $ann !== '' ? esc_html($ann) : 'Free delivery over ' . mc_free_txt(); ?> &nbsp;·&nbsp; <u>Shop now</u></a></div>
<header id="hd"><div class="wrap"><div class="nav1">
  <div class="l"><button class="ic burger" id="burger" aria-label="Menu"><?php echo mc_icon('menu'); ?></button><a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Mariam Collectionzz"><img src="<?php echo esc_url(mc_img('logo.png')); ?>" alt="Mariam Collectionzz"></a></div>
  
  <div class="r">
  <nav class="mainnav" aria-label="Main"><a href="<?php echo esc_url(home_url('/')); ?>" class="<?php echo is_front_page() ? 'on' : ''; ?>">Home</a><a href="<?php echo esc_url($shop); ?>" class="<?php echo is_shop() ? 'on' : ''; ?>">Shop</a><div class="dd"><a href="<?php echo esc_url(home_url('/categories/')); ?>" class="ddb <?php echo (is_product_category() || is_page('categories')) ? 'on' : ''; ?>" aria-haspopup="true">Category <i>▾</i></a><div class="ddm"><a href="<?php echo esc_url(home_url('/categories/')); ?>">All categories</a><?php foreach ($cats as $s => $l) : $u = get_term_link($s, 'product_cat'); if (is_wp_error($u)) continue; ?><a href="<?php echo esc_url($u); ?>"><?php echo $l; ?></a><?php endforeach; ?></div></div><a href="<?php echo esc_url(home_url('/about/')); ?>" class="<?php echo is_page('about') ? 'on' : ''; ?>">About</a><a href="<?php echo esc_url(home_url('/contact/')); ?>" class="<?php echo is_page('contact') ? 'on' : ''; ?>">Contact</a></nav>
    <?php echo mc_cur_switch('hd-cur'); ?>
    <button class="ic" id="sbtn" aria-label="Search"><?php echo mc_icon('search'); ?></button>
    <a class="ic" href="<?php echo esc_url(wc_get_account_endpoint_url('wishlist')); ?>" aria-label="Wishlist"><?php echo mc_icon('heart'); ?><b data-wn data-n="<?php echo count(mc_wishlist()); ?>"><?php echo count(mc_wishlist()); ?></b></a>
    <a class="ic" href="<?php echo esc_url(is_user_logged_in() && function_exists('mcs_can') && mcs_can() ? mcs_url() : wc_get_page_permalink('myaccount')); ?>" aria-label="Account"><?php echo mc_icon('user'); ?></a>
    <a class="ic" href="<?php echo esc_url(wc_get_cart_url()); ?>" aria-label="Bag"><?php echo mc_icon('bag'); ?><b class="mc-cart-n" data-n="<?php echo WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?>"><?php echo WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?></b></a>
  </div>
</div></div>
<form class="sbar" id="sbar" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>"><div class="wrap"><input type="search" name="s" placeholder="Search kaftans, sets, gowns…" aria-label="Search" value="<?php echo esc_attr(get_search_query()); ?>"><input type="hidden" name="post_type" value="product"><button class="btn" style="height:44px;padding:0 1.6rem">Search</button></div></form>

</header>
<div class="ov" id="ov"></div>
<?php
$mdr_now = trailingslashit(strtok(home_url(add_query_arg([])), '?'));
$mdr_on = function ($u) use ($mdr_now) { return trailingslashit(strtok($u, '?')) === $mdr_now ? ' class="on" aria-current="page"' : ''; };
$mdr_img = ['kaftans' => 148, 'sets' => 165, 'occasion' => 162];
$mdr_tel = '+234' . ltrim(MC_PHONE, '0');
?>
<aside class="drawer left mdr" id="mdrawer" aria-label="Menu"><div class="dhead"><a class="mdr-logo" href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url(mc_img('logo.png')); ?>" alt="Mariam Collectionzz"></a><button class="x" data-close aria-label="Close menu">&times;</button></div><div class="dbody mnav">
  <nav class="mdr-main"><?php foreach ([[home_url('/'), 'Home'], [$shop, 'Shop']] as $l) echo '<a href="' . esc_url($l[0]) . '"' . $mdr_on($l[0]) . '><span>' . esc_html($l[1]) . '</span></a>'; ?>
   <details class="mdr-dd"><summary>Category</summary><div><?php foreach ($cats as $s => $l) { $u = get_term_link($s, 'product_cat'); if (!is_wp_error($u)) echo '<a href="' . esc_url($u) . '">' . esc_html($l) . '</a>'; } ?><a href="<?php echo esc_url(home_url('/categories/')); ?>">All categories</a></div></details>
   <?php foreach ([[home_url('/about/'), 'About'], [home_url('/contact/'), 'Contact']] as $l) echo '<a href="' . esc_url($l[0]) . '"' . $mdr_on($l[0]) . '><span>' . esc_html($l[1]) . '</span></a>'; ?></nav>
  <div class="mdr-cur"><span>Currency</span><?php echo mc_cur_switch('m-cur'); ?></div>
</div></aside>
