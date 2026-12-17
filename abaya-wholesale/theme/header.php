<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="preload" href="<?php echo esc_url( AWN_URI . '/assets/fonts/instrument-sans.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="awn-announce" data-awn-rotator>
	<button type="button" class="awn-announce__nav" data-dir="-1" aria-label="Previous"><?php echo awn_icon( 'left' ); // phpcs:ignore ?></button>
	<div class="awn-announce__msgs">
		<p class="is-active">Delivery in 5–7 working days, nationwide &amp; abroad</p>
		<p>Wholesale pricing from 6 pieces, mix any styles</p>
		<p>The Ramadan &amp; Eid 2027 edit is here</p>
	</div>
	<button type="button" class="awn-announce__nav" data-dir="1" aria-label="Next"><?php echo awn_icon( 'right' ); // phpcs:ignore ?></button>
</div>
<header class="awn-header" id="awn-header">
	<div class="awn-header__inner">
		<button class="awn-burger" aria-label="Open menu" data-awn-toggle="nav"><span></span><span></span></button>
		<nav class="awn-nav" id="awn-nav" aria-label="Primary">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'awn-menu', 'depth' => 2 ) );
			} else {
				awn_menu_fallback();
			}
			?>
		</nav>
		<?php awn_logo(); ?>
		<div class="awn-tools">
			<?php do_action( 'awn_header_tools' ); ?>
			<a class="awn-icon" href="#" data-awn-toggle="search" aria-label="Search"><?php echo awn_icon( 'search' ); // phpcs:ignore ?></a>
			<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
			<a class="awn-icon awn-hide-sm" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="Account"><?php echo awn_icon( 'user' ); // phpcs:ignore ?></a>
			<?php endif; ?>
			<a class="awn-icon awn-hide-sm" href="<?php echo esc_url( home_url( '/wishlist/' ) ); ?>" aria-label="Wishlist"><?php echo awn_icon( 'heart' ); // phpcs:ignore ?><b class="awn-wish-count">0</b></a>
			<?php if ( function_exists( 'WC' ) ) : ?>
			<a class="awn-icon awn-cart-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="Bag"><?php echo awn_icon( 'bag' ); // phpcs:ignore ?><b class="awn-cart-count"><?php echo esc_html( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></b></a>
			<?php endif; ?>
		</div>
	</div>
	<form class="awn-search" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<div class="awn-search__in"><?php echo awn_icon( 'search' ); // phpcs:ignore ?><input type="search" name="s" placeholder="Search abayas, colours, styles" aria-label="Search"><input type="hidden" name="post_type" value="product"></div>
	</form>
</header>
<main class="awn-main">
