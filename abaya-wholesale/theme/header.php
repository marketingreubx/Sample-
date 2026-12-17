<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="awn-topbar">
	<div class="awn-topbar__track">
		<span>Nationwide &amp; international delivery in 5–7 working days</span><span>Wholesale prices from 6 pieces</span><span>Pay securely with card or bank transfer</span><span>Nationwide &amp; international delivery in 5–7 working days</span><span>Wholesale prices from 6 pieces</span><span>Pay securely with card or bank transfer</span>
	</div>
</div>
<header class="awn-header" id="awn-header">
	<div class="awn-header__inner">
		<button class="awn-burger" aria-label="Open menu" data-awn-toggle="nav"><span></span><span></span></button>
		<?php awn_logo(); ?>
		<nav class="awn-nav" id="awn-nav" aria-label="Primary">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'awn-menu', 'depth' => 2 ) );
			} else {
				awn_menu_fallback();
			}
			?>
		</nav>
		<div class="awn-tools">
			<?php do_action( 'awn_header_tools' ); // currency switcher from plugin ?>
			<a class="awn-icon" href="<?php echo esc_url( home_url( '/?s=&post_type=product' ) ); ?>" data-awn-toggle="search" aria-label="Search"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></a>
			<a class="awn-icon awn-wish-link" href="<?php echo esc_url( home_url( '/wishlist/' ) ); ?>" aria-label="Wishlist"><svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg><b class="awn-wish-count">0</b></a>
			<?php if ( function_exists( 'WC' ) ) : ?>
			<a class="awn-icon awn-cart-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>" data-awn-toggle="cart" aria-label="Cart"><svg viewBox="0 0 24 24"><path d="M6 7h12l-1 13H7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg><b class="awn-cart-count"><?php echo esc_html( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ); ?></b></a>
			<?php endif; ?>
		</div>
	</div>
	<form class="awn-search" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<input type="search" name="s" placeholder="Search abayas, colours, styles…" aria-label="Search">
		<input type="hidden" name="post_type" value="product">
	</form>
</header>
<main class="awn-main">
