<?php if (!defined('ABSPATH')) { exit; } ?><!doctype html>
<html <?php language_attributes(); ?>>
<head><meta charset="<?php bloginfo('charset'); ?>"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#15181a"><?php wp_head(); ?></head>
<body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="sr skip" href="#main">Skip to content</a>
<?php if (is_page('staff')) { return; }
$pay = is_checkout() && !is_wc_endpoint_url();
if ($pay) { ?><header class="head head--pay"><a class="logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Korvra home"><?php echo korvra_logo(); // phpcs:ignore ?></a><a class="link" href="<?php echo esc_url(wc_get_cart_url()); ?>">Back to bag</a></header><?php return; }
$bar = array_values(array_filter(array_map('trim', explode("\n", function_exists('korvra_cur_in_text') ? korvra_cur_in_text(kv('bar')) : kv('bar'))))); ?>
<div class="bar" data-bar><button type="button" data-d="-1" aria-label="Previous message"><?php echo korvra_icon('left'); // phpcs:ignore ?></button><div><?php foreach ($bar as $i => $m) { echo '<p' . ($i ? '' : ' class="on"') . '>' . esc_html($m) . '</p>'; } ?></div><button type="button" data-d="1" aria-label="Next message"><?php echo korvra_icon('right'); // phpcs:ignore ?></button></div>
<header class="head" data-head>
	<button class="ib only-m" type="button" data-open="menu" aria-label="Menu"><?php echo korvra_icon('menu'); // phpcs:ignore ?></button>
	<nav class="nav" aria-label="Main"><ul>
		<li><a href="<?php echo esc_url(home_url('/')); ?>">Home</a></li>
		<li class="has"><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Shop</a>
			<div class="mega"><div class="mega__in">
				<div><h4>Tops</h4><?php korvra_menu('x', ['Sports bras' => korvra_cat_url('sports-bras'), 'Tanks' => korvra_cat_url('tanks'), 'Layers' => korvra_cat_url('layers')]); ?></div>
				<div><h4>Bottoms</h4><?php korvra_menu('x', ['Leggings' => korvra_cat_url('leggings'), 'Shorts' => korvra_cat_url('shorts'), 'One-pieces' => korvra_cat_url('one-pieces')]); ?></div>
				<div><h4>Train for</h4><ul><?php foreach (korvra_activities() as $k => $l) { echo '<li><a href="' . esc_url(add_query_arg('for', $k, wc_get_page_permalink('shop'))) . '">' . esc_html($l) . '</a></li>'; } ?></ul></div>
				<div><h4>More</h4><?php korvra_menu('x', ['Accessories' => korvra_cat_url('accessories'), 'On sale' => add_query_arg('sale', 1, wc_get_page_permalink('shop')), 'Everything' => wc_get_page_permalink('shop')]); ?></div>
				<a class="mega__pic" href="<?php echo esc_url(home_url('/build-a-set/')); ?>"><img src="<?php echo esc_url(get_theme_file_uri('assets/img/about.webp')); ?>" alt="" loading="lazy"><b>Build a set, keep 15%</b></a>
			</div></div></li>
		<li><a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a></li><li><a href="<?php echo esc_url(home_url('/about/')); ?>">About</a></li>
	</ul></nav>
	<a class="logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Korvra home"><?php echo korvra_logo(); // phpcs:ignore ?></a>
	<div class="tools"><?php echo function_exists('korvra_cur_switch') ? korvra_cur_switch() : ''; // phpcs:ignore ?><button class="ib" type="button" data-open="search" aria-label="Search"><?php echo korvra_icon('search'); // phpcs:ignore ?></button>
	<a class="ib" href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" aria-label="Your account"><?php echo korvra_icon('user'); // phpcs:ignore ?></a>
	<button class="ib" type="button" data-open="bag" aria-label="Your bag"><?php echo korvra_icon('bag'); // phpcs:ignore ?><b data-count <?php echo WC()->cart && WC()->cart->get_cart_contents_count() ? '' : 'hidden'; ?>><?php echo WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0; ?></b></button></div>
</header>
