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
<div class="ann">Free delivery over ₦300,000 &nbsp;·&nbsp; Call or text <?php echo MC_PHONE; ?></div>
<header id="hd"><div class="wrap"><div class="nav1">
  <div class="l"><button class="ic burger" id="burger" aria-label="Menu"><?php echo mc_icon('menu'); ?></button><a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Mariam Collectionz"><img src="<?php echo esc_url(mc_img('logo.png')); ?>" alt="Mariam Collectionz"></a></div>
  
  <div class="r">
  <nav class="mainnav" aria-label="Main"><a href="<?php echo esc_url(home_url('/')); ?>" class="<?php echo is_front_page() ? 'on' : ''; ?>">Home</a><a href="<?php echo esc_url($shop); ?>" class="<?php echo is_shop() ? 'on' : ''; ?>">Shop</a><div class="dd"><a href="#" class="ddb <?php echo is_product_category() ? 'on' : ''; ?>" aria-haspopup="true">Category <i>▾</i></a><div class="ddm"><?php foreach ($cats as $s => $l) : $u = get_term_link($s, 'product_cat'); if (is_wp_error($u)) continue; ?><a href="<?php echo esc_url($u); ?>"><?php echo $l; ?></a><?php endforeach; ?></div></div><a href="<?php echo esc_url(home_url('/about/')); ?>" class="<?php echo is_page('about') ? 'on' : ''; ?>">About</a><a href="<?php echo esc_url(home_url('/contact/')); ?>" class="<?php echo is_page('contact') ? 'on' : ''; ?>">Contact</a></nav>
    <button class="ic" id="sbtn" aria-label="Search"><?php echo mc_icon('search'); ?></button>
    <a class="ic" href="<?php echo esc_url(wc_get_account_endpoint_url('wishlist')); ?>" aria-label="Wishlist"><?php echo mc_icon('heart'); ?><b data-wn data-n="<?php echo count(mc_wishlist()); ?>"><?php echo count(mc_wishlist()); ?></b></a>
    <a class="ic" href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" aria-label="Account"><?php echo mc_icon('user'); ?></a>
    <a class="ic" href="<?php echo esc_url(wc_get_cart_url()); ?>" aria-label="Bag"><?php echo mc_icon('bag'); ?><b class="mc-cart-n" data-n="<?php echo WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?>"><?php echo WC()->cart ? WC()->cart->get_cart_contents_count() : 0; ?></b></a>
  </div>
</div></div>
<form class="sbar" id="sbar" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>"><div class="wrap"><input type="search" name="s" placeholder="Search kaftans, sets, gowns…" aria-label="Search" value="<?php echo esc_attr(get_search_query()); ?>"><input type="hidden" name="post_type" value="product"><button class="btn" style="height:44px;padding:0 1.6rem">Search</button></div></form>

</header>
<div class="ov" id="ov"></div>
<aside class="drawer left" id="mdrawer"><div class="dhead"><h3>Menu</h3><button class="x" data-close>&times;</button></div><div class="dbody mnav">
  <a href="<?php echo esc_url(home_url('/')); ?>">Home</a><a href="<?php echo esc_url($shop); ?>">Shop</a>
  <div class="mcat"><span>Category</span><?php foreach ($cats as $s => $l) : $u = get_term_link($s, 'product_cat'); if (!is_wp_error($u)) echo '<a href="' . esc_url($u) . '">' . $l . '</a>'; endforeach; ?></div>
  <a href="<?php echo esc_url(home_url('/about/')); ?>">About</a><a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a>
  <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">My Account</a><a href="tel:+234<?php echo ltrim(MC_PHONE, '0'); ?>">Call <?php echo MC_PHONE; ?></a>
</div></aside>
