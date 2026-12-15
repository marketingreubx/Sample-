<?php if (!defined('ABSPATH')) exit; $cats = ['kaftans' => 'Kaftans', 'sets' => 'Sets', 'occasion' => 'Occasion']; $shop = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/'); ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#612f46">
<link rel="icon" href="<?php echo esc_url(mc_img('mark.png')); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="ann"><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Free delivery over ₦300,000 &nbsp;·&nbsp; <u>Shop now</u></a></div>
<header id="hd"><div class="wrap"><div class="nav1">
  <div class="l"><button class="ic burger" id="burger" aria-label="Menu"><?php echo mc_icon('menu'); ?></button><a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Mariam Collectionzz"><img src="<?php echo esc_url(mc_img('logo.png')); ?>" alt="Mariam Collectionzz"></a></div>
  
  <div class="r">
  <nav class="mainnav" aria-label="Main"><a href="<?php echo esc_url(home_url('/')); ?>" class="<?php echo is_front_page() ? 'on' : ''; ?>">Home</a><a href="<?php echo esc_url($shop); ?>" class="<?php echo is_shop() ? 'on' : ''; ?>">Shop</a><div class="dd"><a href="<?php echo esc_url(home_url('/categories/')); ?>" class="ddb <?php echo (is_product_category() || is_page('categories')) ? 'on' : ''; ?>" aria-haspopup="true">Category <i>▾</i></a><div class="ddm"><a href="<?php echo esc_url(home_url('/categories/')); ?>">All categories</a><?php foreach ($cats as $s => $l) : $u = get_term_link($s, 'product_cat'); if (is_wp_error($u)) continue; ?><a href="<?php echo esc_url($u); ?>"><?php echo $l; ?></a><?php endforeach; ?></div></div><a href="<?php echo esc_url(home_url('/about/')); ?>" class="<?php echo is_page('about') ? 'on' : ''; ?>">About</a><a href="<?php echo esc_url(home_url('/contact/')); ?>" class="<?php echo is_page('contact') ? 'on' : ''; ?>">Contact</a></nav>
    <?php echo mc_cur_switch('hd-cur'); ?>
    <button class="ic" id="sbtn" aria-label="Search"><?php echo mc_icon('search'); ?></button>
    <a class="ic" href="<?php echo esc_url(wc_get_account_endpoint_url('wishlist')); ?>" aria-label="Wishlist"><?php echo mc_icon('heart'); ?><b data-wn data-n="<?php echo count(mc_wishlist()); ?>"><?php echo count(mc_wishlist()); ?></b></a>
    <a class="ic" href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" aria-label="Account"><?php echo mc_icon('user'); ?></a>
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
  <nav class="mdr-main"><?php foreach ([[home_url('/'), 'Home'], [$shop, 'Shop']] as $l) echo '<a href="' . esc_url($l[0]) . '"' . $mdr_on($l[0]) . '><span>' . esc_html($l[1]) . '</span></a>'; ?></nav>
  <div class="mdr-cat"><div class="mdr-lbl"><span>Shop by category</span><a href="<?php echo esc_url(home_url('/categories/')); ?>">View all</a></div><div class="mdr-tiles"><?php foreach ($cats as $s => $l) : $u = get_term_link($s, 'product_cat'); if (is_wp_error($u)) continue; $im = isset($mdr_img[$s]) ? wp_get_attachment_image_url(get_post_thumbnail_id($mdr_img[$s]), 'medium') : ''; ?><a class="mdr-tile" href="<?php echo esc_url($u); ?>"><i><?php if ($im) echo '<img src="' . esc_url($im) . '" alt="" loading="lazy">'; ?></i><b><?php echo esc_html($l); ?></b></a><?php endforeach; ?></div></div>
  <nav class="mdr-main"><?php foreach ([[home_url('/about/'), 'About'], [home_url('/contact/'), 'Contact']] as $l) echo '<a href="' . esc_url($l[0]) . '"' . $mdr_on($l[0]) . '><span>' . esc_html($l[1]) . '</span></a>'; ?></nav>
  <div class="mdr-acc"><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">My account</a><a href="<?php echo esc_url(wc_get_account_endpoint_url('orders')); ?>">My orders</a><a href="<?php echo esc_url(home_url('/my-account/wishlist/')); ?>">Wishlist</a></div>
  <a class="mdr-call" href="tel:<?php echo esc_attr($mdr_tel); ?>"><i aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg></i><span><small>Need help choosing?</small>Call <?php echo esc_html(MC_PHONE); ?></span></a>
  <div class="mdr-cur"><span>Currency</span><?php echo mc_cur_switch('m-cur'); ?></div>
</div></aside>
