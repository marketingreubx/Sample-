<?php
/**
 * Plugin Name: Abaya Wholesale Core
 * Description: Store features for Abaya Wholesale Nigeria: currency switcher, mega-menu upsell, side cart with upsells, wholesale tier discounts, checkout add-on, delivery estimates, WhatsApp ordering, wishlist, quick view and size guide.
 * Version: 1.0.0
 * Requires Plugins: woocommerce
 * Text Domain: abaya-wholesale-core
 */
defined( 'ABSPATH' ) || exit;

final class AWC {
	const OPT = 'awc_settings';
	const VER = '1.0.0';
	private static $converting = true;

	public static function defaults() {
		return array(
			'whatsapp'      => '2348000000000',
			'currencies'    => "USD|1550\nGBP|2050\nEUR|1800\nAED|420",
			'delivery_min'  => 5,
			'delivery_max'  => 7,
			'tiers'         => "6|10\n12|15\n24|20",
			'bump_label'    => 'Add a luxury gift box & handwritten card',
			'bump_price'    => 3500,
			'mega_product'  => 0,
			'upsell_count'  => 3,
		);
	}

	public static function opt( $k ) {
		$o = wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
		return $o[ $k ];
	}

	public static function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', function () { echo '<div class="notice notice-error"><p>Abaya Wholesale Core needs WooCommerce.</p></div>'; } );
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );

		// Currency switcher.
		add_action( 'init', array( __CLASS__, 'set_currency_cookie' ) );
		add_filter( 'raw_woocommerce_price', array( __CLASS__, 'convert_price' ), 99 );
		add_filter( 'wc_price_args', array( __CLASS__, 'price_args' ), 99 );
		add_action( 'awn_header_tools', array( __CLASS__, 'currency_switcher' ) );
		add_shortcode( 'awc_currency', function () { ob_start(); self::currency_switcher(); return ob_get_clean(); } );
		add_action( 'woocommerce_review_order_before_payment', array( __CLASS__, 'checkout_currency_note' ) );

		// Mega menu upsell + wholesale tiers display + newsletter.
		add_filter( 'awn_mega_menu_feature', array( __CLASS__, 'mega_feature' ) );
		add_action( 'awn_wholesale_tiers', array( __CLASS__, 'tiers_table' ) );
		add_shortcode( 'awc_wholesale_tiers', function () { ob_start(); self::tiers_table(); return ob_get_clean(); } );
		add_action( 'awn_footer_newsletter', array( __CLASS__, 'newsletter_form' ) );
		add_action( 'admin_post_nopriv_awc_subscribe', array( __CLASS__, 'subscribe' ) );
		add_action( 'admin_post_awc_subscribe', array( __CLASS__, 'subscribe' ) );

		// Product page.
		add_action( 'woocommerce_single_product_summary', array( __CLASS__, 'delivery_estimate' ), 25 );
		add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'whatsapp_button' ), 5 );
		add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'size_guide_link' ), 6 );
		add_action( 'wp_footer', array( __CLASS__, 'footer_ui' ) );

		// Loop: wishlist + quick view buttons.
		add_shortcode( 'awc_wishlist', function () { return '<div class="awc-wishlist" data-awc-wishlist><p class="awc-muted">Your wishlist is empty. Tap the heart on any abaya to save it here.</p></div>'; } );

		// AJAX.
		foreach ( array( 'awc_add', 'awc_quickview', 'awc_wishlist', 'awc_drawer' ) as $a ) {
			add_action( 'wc_ajax_' . $a, array( __CLASS__, 'ajax_' . substr( $a, 4 ) ) );
		}
		add_filter( 'woocommerce_add_to_cart_fragments', array( __CLASS__, 'fragments' ) );

		// Cart: wholesale tiers + gift box add-on.
		add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'cart_fees' ) );
		add_action( 'woocommerce_review_order_before_submit', array( __CLASS__, 'bump_box' ) );
		add_action( 'woocommerce_checkout_update_order_review', array( __CLASS__, 'bump_capture' ) );
		add_action( 'woocommerce_before_cart_table', array( __CLASS__, 'tier_progress' ) );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'checkout_delivery_note' ), 5 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'order_meta' ) );
	}

	/* ---------- Settings ---------- */

	public static function admin_menu() {
		add_submenu_page( 'woocommerce', 'Abaya Store Settings', 'Abaya Store', 'manage_woocommerce', 'awc', array( __CLASS__, 'settings_page' ) );
	}

	public static function register_settings() {
		register_setting( 'awc', self::OPT, array( 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
	}

	public static function sanitize( $in ) {
		$d = self::defaults();
		$out = array();
		foreach ( $d as $k => $v ) {
			$val = isset( $in[ $k ] ) ? $in[ $k ] : $v;
			$out[ $k ] = is_int( $v ) ? absint( $val ) : sanitize_textarea_field( $val );
		}
		$out['whatsapp'] = preg_replace( '/\D/', '', $out['whatsapp'] );
		return $out;
	}

	public static function settings_page() {
		$o = wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
		$f = function ( $k, $label, $help = '', $type = 'text' ) use ( $o ) {
			$name = esc_attr( self::OPT . "[$k]" );
			echo '<tr><th><label>' . esc_html( $label ) . '</label></th><td>';
			if ( 'textarea' === $type ) {
				echo '<textarea name="' . $name . '" rows="5" cols="40">' . esc_textarea( $o[ $k ] ) . '</textarea>';
			} else {
				echo '<input type="' . esc_attr( $type ) . '" class="regular-text" name="' . $name . '" value="' . esc_attr( $o[ $k ] ) . '">';
			}
			if ( $help ) { echo '<p class="description">' . wp_kses_post( $help ) . '</p>'; }
			echo '</td></tr>';
		};
		echo '<div class="wrap"><h1>Abaya Store Settings</h1><form method="post" action="options.php">';
		settings_fields( 'awc' );
		echo '<table class="form-table">';
		$f( 'whatsapp', 'WhatsApp number', 'International format, digits only, e.g. 2348012345678.' );
		$f( 'currencies', 'Currencies & rates', 'One per line: <code>CODE|naira per 1 unit</code>. Store base currency stays ' . esc_html( get_woocommerce_currency() ) . '; customers are charged in it.', 'textarea' );
		$f( 'delivery_min', 'Delivery from (working days)', '', 'number' );
		$f( 'delivery_max', 'Delivery to (working days)', '', 'number' );
		$f( 'tiers', 'Wholesale tiers', 'One per line: <code>minimum pieces|percent off</code>.', 'textarea' );
		$f( 'bump_label', 'Checkout add-on label' );
		$f( 'bump_price', 'Checkout add-on price (base currency)', 'Set 0 to hide.', 'number' );
		$f( 'mega_product', 'Mega menu featured product ID', '0 = latest featured product, else newest product.', 'number' );
		$f( 'upsell_count', 'Side cart upsells', '', 'number' );
		echo '</table>';
		submit_button();
		$subs = (array) get_option( 'awc_subscribers', array() );
		echo '</form><h2>Newsletter sign-ups (' . count( $subs ) . ')</h2><textarea readonly rows="6" cols="60">' . esc_textarea( implode( "\n", $subs ) ) . '</textarea></div>';
	}

	/* ---------- Assets ---------- */

	public static function assets() {
		$u = plugin_dir_url( __FILE__ ) . 'assets/';
		wp_enqueue_style( 'awc', $u . 'awc.css', array(), self::VER );
		wp_enqueue_script( 'awc', $u . 'awc.js', array( 'jquery', 'wc-add-to-cart-variation' ), self::VER, true );
		wp_enqueue_script( 'wc-cart-fragments' );
		wp_localize_script( 'awc', 'AWC', array(
			'ajax'     => WC_AJAX::get_endpoint( '%%endpoint%%' ),
			'cartUrl'  => wc_get_cart_url(),
			'checkout' => wc_get_checkout_url(),
			'wa'       => self::opt( 'whatsapp' ),
			'swatches' => self::swatches(),
		) );
	}

	/* ---------- Currency ---------- */

	public static function rates() {
		$base  = get_option( 'woocommerce_currency', 'NGN' );
		$rates = array( $base => 1 );
		foreach ( preg_split( '/\r?\n/', (string) self::opt( 'currencies' ) ) as $line ) {
			$p = array_map( 'trim', explode( '|', $line ) );
			if ( 2 === count( $p ) && preg_match( '/^[A-Z]{3}$/', strtoupper( $p[0] ) ) && (float) $p[1] > 0 ) {
				$rates[ strtoupper( $p[0] ) ] = (float) $p[1];
			}
		}
		return $rates;
	}

	public static function current_currency() {
		$r = self::rates();
		$c = isset( $_COOKIE['awc_cur'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_COOKIE['awc_cur'] ) ) ) : '';
		return isset( $r[ $c ] ) ? $c : key( $r );
	}

	public static function set_currency_cookie() {
		if ( isset( $_GET['currency'] ) ) {
			$c = strtoupper( sanitize_text_field( wp_unslash( $_GET['currency'] ) ) );
			if ( isset( self::rates()[ $c ] ) ) {
				setcookie( 'awc_cur', $c, time() + 30 * DAY_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN );
				$_COOKIE['awc_cur'] = $c;
			}
		}
	}

	/** Prices are shown converted; checkout, emails and admin stay in the base currency. */
	private static function should_convert() {
		if ( ! self::$converting ) { return false; }
		if ( is_admin() && ! wp_doing_ajax() ) { return false; }
		if ( did_action( 'woocommerce_checkout_order_processed' ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) { return false; }
		if ( wp_doing_ajax() && isset( $_REQUEST['wc-ajax'] ) && in_array( $_REQUEST['wc-ajax'], array( 'update_order_review', 'checkout' ), true ) ) { return false; }
		return get_option( 'woocommerce_currency' ) !== self::current_currency();
	}

	public static function convert_price( $price ) {
		if ( ! self::should_convert() ) { return $price; }
		$rate = self::rates()[ self::current_currency() ];
		return (float) $price / $rate;
	}

	public static function price_args( $args ) {
		if ( ! self::should_convert() ) { return $args; }
		$args['currency'] = self::current_currency();
		$args['decimals'] = 2;
		return $args;
	}

	public static function currency_switcher() {
		$cur = self::current_currency();
		echo '<div class="awc-cur"><button type="button" class="awc-cur__btn" aria-haspopup="true">' . esc_html( $cur ) . ' <span>' . esc_html( html_entity_decode( get_woocommerce_currency_symbol( $cur ) ) ) . '</span></button><ul class="awc-cur__list">';
		foreach ( array_keys( self::rates() ) as $c ) {
			printf( '<li><a href="%s" class="%s">%s <span>%s</span></a></li>', esc_url( add_query_arg( 'currency', $c ) ), $c === $cur ? 'is-active' : '', esc_html( $c ), esc_html( html_entity_decode( get_woocommerce_currency_symbol( $c ) ) ) );
		}
		echo '</ul></div>';
	}

	public static function checkout_currency_note() {
		if ( get_option( 'woocommerce_currency' ) !== self::current_currency() ) {
			echo '<p class="awc-note">Prices were shown in ' . esc_html( self::current_currency() ) . ' for reference. Your order is charged in ' . esc_html( get_option( 'woocommerce_currency' ) ) . '.</p>';
		}
	}

	/* ---------- Mega menu upsell ---------- */

	private static function feature_product() {
		$id = (int) self::opt( 'mega_product' );
		$p  = $id ? wc_get_product( $id ) : null;
		if ( ! $p ) {
			$ids = wc_get_featured_product_ids();
			$p   = $ids ? wc_get_product( $ids[ array_rand( $ids ) ] ) : null;
		}
		if ( ! $p ) {
			$l = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'orderby' => 'date' ) );
			$p = $l ? $l[0] : null;
		}
		return $p;
	}

	public static function mega_feature( $html ) {
		$p = self::feature_product();
		if ( ! $p ) { return $html; }
		return '<a class="awc-mega-card" href="' . esc_url( $p->get_permalink() ) . '">' . $p->get_image( 'woocommerce_thumbnail' ) . '<span class="awc-mega-card__tag">Editor\'s pick</span><strong>' . esc_html( $p->get_name() ) . '</strong><em>' . wp_kses_post( $p->get_price_html() ) . '</em><span class="awc-mega-card__cta">Shop now →</span></a>';
	}

	/* ---------- Wholesale tiers ---------- */

	public static function tiers() {
		$t = array();
		foreach ( preg_split( '/\r?\n/', (string) self::opt( 'tiers' ) ) as $line ) {
			$p = array_map( 'trim', explode( '|', $line ) );
			if ( 2 === count( $p ) && absint( $p[0] ) > 0 && (float) $p[1] > 0 ) { $t[ absint( $p[0] ) ] = min( 90, (float) $p[1] ); }
		}
		ksort( $t );
		return $t;
	}

	public static function tiers_table() {
		echo '<ul class="awc-tiers">';
		foreach ( self::tiers() as $min => $pct ) {
			printf( '<li><b>%s%%</b><span>off %d+ pieces</span></li>', esc_html( rtrim( rtrim( number_format( $pct, 1 ), '0' ), '.' ) ), (int) $min );
		}
		echo '</ul>';
	}

	private static function tier_for( $qty ) {
		$cur = 0; $next = null;
		foreach ( self::tiers() as $min => $pct ) {
			if ( $qty >= $min ) { $cur = $pct; } elseif ( null === $next ) { $next = array( $min, $pct ); }
		}
		return array( $cur, $next );
	}

	public static function tier_progress() {
		if ( ! WC()->cart ) { return; }
		$qty = WC()->cart->get_cart_contents_count();
		list( $cur, $next ) = self::tier_for( $qty );
		echo '<div class="awc-progress">';
		if ( $next ) {
			$pct = min( 100, round( $qty / $next[0] * 100 ) );
			printf( '<p>Add <b>%d more</b> piece%s to unlock <b>%s%% wholesale discount</b>.</p>', $next[0] - $qty, 1 === $next[0] - $qty ? '' : 's', esc_html( $next[1] ) );
			printf( '<div class="awc-progress__bar"><span style="width:%d%%"></span></div>', (int) $pct );
		} elseif ( $cur ) {
			printf( '<p>You unlocked our top <b>%s%% wholesale discount</b>.</p><div class="awc-progress__bar"><span style="width:100%%"></span></div>', esc_html( $cur ) );
		}
		echo '</div>';
	}

	public static function cart_fees( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) { return; }
		list( $pct ) = self::tier_for( $cart->get_cart_contents_count() );
		if ( $pct > 0 ) {
			$cart->add_fee( sprintf( 'Wholesale discount (%s%%)', $pct ), -1 * $cart->get_subtotal() * $pct / 100 );
		}
		$price = (float) self::opt( 'bump_price' );
		if ( $price > 0 && WC()->session && WC()->session->get( 'awc_bump' ) ) {
			$cart->add_fee( self::opt( 'bump_label' ), $price );
		}
	}

	/* ---------- Checkout add-on (order bump) ---------- */

	public static function bump_box() {
		$price = (float) self::opt( 'bump_price' );
		if ( $price <= 0 ) { return; }
		$on = WC()->session && WC()->session->get( 'awc_bump' );
		self::$converting = false;
		printf( '<label class="awc-bump"><input type="checkbox" name="awc_bump" value="1" %s> <span><b>Yes, %s</b> for %s. Perfect for gifting.</span></label>', checked( $on, true, false ), esc_html( lcfirst( self::opt( 'bump_label' ) ) ), wp_kses_post( wc_price( $price ) ) );
		self::$converting = true;
	}

	public static function bump_capture( $post_data ) {
		parse_str( $post_data, $d );
		WC()->session->set( 'awc_bump', ! empty( $d['awc_bump'] ) );
	}

	public static function checkout_delivery_note() {
		echo '<div class="awc-note awc-note--delivery">' . self::delivery_text() . '</div>';
	}

	public static function order_meta( $order ) {
		$order->update_meta_data( '_awc_delivery_window', wp_strip_all_tags( self::delivery_text() ) );
		$order->update_meta_data( '_awc_display_currency', self::current_currency() );
	}

	/* ---------- Delivery ---------- */

	private static function add_working_days( $days ) {
		$t = current_time( 'timestamp' );
		while ( $days > 0 ) {
			$t += DAY_IN_SECONDS;
			if ( (int) gmdate( 'N', $t ) < 6 ) { $days--; }
		}
		return $t;
	}

	public static function delivery_text() {
		$a = self::add_working_days( (int) self::opt( 'delivery_min' ) );
		$b = self::add_working_days( (int) self::opt( 'delivery_max' ) );
		return sprintf( 'Order today and receive it between <b>%s</b> and <b>%s</b> (%d–%d working days).', esc_html( wp_date( 'D j M', $a ) ), esc_html( wp_date( 'D j M', $b ) ), (int) self::opt( 'delivery_min' ), (int) self::opt( 'delivery_max' ) );
	}

	public static function delivery_estimate() {
		echo '<div class="awc-delivery"><svg viewBox="0 0 24 24"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="17.5" r="1.6"/><circle cx="17" cy="17.5" r="1.6"/></svg><p>' . self::delivery_text() . '</p></div>';
	}

	/* ---------- WhatsApp + size guide ---------- */

	public static function whatsapp_button() {
		global $product;
		$wa = self::opt( 'whatsapp' );
		if ( ! $wa || ! $product ) { return; }
		$msg = sprintf( "Hello Abaya Wholesale Nigeria, I'd like to order: %s (%s)", $product->get_name(), $product->get_permalink() );
		printf( '<a class="awc-wa-btn" target="_blank" rel="noopener" href="%s"><svg viewBox="0 0 24 24"><path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3z"/></svg>Order on WhatsApp</a>', esc_url( 'https://wa.me/' . $wa . '?text=' . rawurlencode( $msg ) ) );
	}

	public static function size_guide_link() {
		echo '<button type="button" class="awc-sg-link" data-awc-open="size-guide">Size guide</button>';
	}

	/* ---------- Loop buttons ---------- */

	public static function loop_buttons() {
		global $product;
		printf( '<div class="awc-loop-btns"><button type="button" class="awc-heart" data-awc-wish="%1$d" aria-label="Add to wishlist"><svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/></svg></button><button type="button" class="awc-qv" data-awc-qv="%1$d">Quick view</button></div>', (int) $product->get_id() );
	}

	/* ---------- Footer UI: drawer, modal, size guide, floating WhatsApp ---------- */

	public static function footer_ui() {
		$wa = self::opt( 'whatsapp' );
		?>
		<div class="awc-overlay" data-awc-close></div>
		<aside class="awc-drawer" aria-label="Shopping bag" aria-hidden="true">
			<header><h3>Your Bag</h3><button type="button" class="awc-x" data-awc-close aria-label="Close">×</button></header>
			<div class="awc-drawer__body"><?php echo self::drawer_html(); // phpcs:ignore ?></div>
		</aside>
		<div class="awc-modal" id="awc-modal" aria-hidden="true"><div class="awc-modal__box"><button type="button" class="awc-x" data-awc-close aria-label="Close">×</button><div class="awc-modal__body"></div></div></div>
		<template id="awc-size-guide">
			<h3>Abaya Size Guide</h3>
			<p class="awc-muted">Our abayas are sized by length, measured from the top of the shoulder to the hem. Pick the length closest to your height with flat shoes.</p>
			<table class="awc-table"><thead><tr><th>Length</th><th>Your height</th><th>Fits UK dress</th></tr></thead><tbody>
			<tr><td>52"</td><td>4'11" – 5'1" (150–155cm)</td><td>6 – 16</td></tr>
			<tr><td>54"</td><td>5'2" – 5'4" (157–163cm)</td><td>6 – 18</td></tr>
			<tr><td>56"</td><td>5'5" – 5'6" (165–168cm)</td><td>8 – 18</td></tr>
			<tr><td>58"</td><td>5'7" – 5'8" (170–173cm)</td><td>8 – 20</td></tr>
			<tr><td>60"</td><td>5'9" and above (175cm+)</td><td>8 – 20</td></tr>
			</tbody></table>
			<p class="awc-muted">Between sizes or wearing heels? Choose the longer length, or chat with us on WhatsApp.</p>
		</template>
		<?php if ( $wa ) : ?>
		<a class="awc-wa-float" href="<?php echo esc_url( 'https://wa.me/' . $wa ); ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp"><svg viewBox="0 0 32 32"><path fill="#fff" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.7a10.7 10.7 0 0 1-5.5-1.5l-.4-.2-3.9 1 1-3.8-.2-.4A10.7 10.7 0 1 1 16 26.7zm5.9-8c-.3-.2-1.9-1-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.8 8.8 0 0 1-4.4-3.8c-.3-.6.3-.5 1-1.7a.6.6 0 0 0 0-.6l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.6 3.6 0 0 0-1.1 2.7 6.3 6.3 0 0 0 1.3 3.3 14.4 14.4 0 0 0 5.5 4.9c2 .9 2.8 1 3.9.8a3.3 3.3 0 0 0 2.1-1.5 2.7 2.7 0 0 0 .2-1.5c0-.1-.3-.2-.6-.4z"/></svg></a>
		<?php endif;
	}

	/** Side cart contents: items, wholesale progress, upsells, totals. */
	public static function drawer_html() {
		if ( ! WC()->cart ) { return ''; }
		ob_start();
		$cart = WC()->cart;
		if ( $cart->is_empty() ) {
			echo '<div class="awc-empty"><p>Your bag is empty.</p><a class="awn-pill" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">Shop Abayas</a></div>';
			return ob_get_clean();
		}
		self::tier_progress();
		echo '<ul class="awc-items">';
		$in_cart = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			$p = $item['data'];
			$in_cart[] = $item['product_id'];
			printf(
				'<li>%s<div><a href="%s">%s</a><small>%s</small><span>%d × %s</span></div><a class="awc-rm" href="%s" aria-label="Remove">×</a></li>',
				$p->get_image( 'thumbnail' ),
				esc_url( $p->get_permalink() ),
				esc_html( $p->get_name() ),
				wp_kses_post( wc_get_formatted_cart_item_data( $item, true ) ),
				(int) $item['quantity'],
				wp_kses_post( WC()->cart->get_product_price( $p ) ),
				esc_url( wc_get_cart_remove_url( $key ) )
			);
		}
		echo '</ul>';

		// Upsells: cross-sells first, then same category, then newest.
		$ids = array_diff( $cart->get_cross_sells(), $in_cart );
		if ( count( $ids ) < (int) self::opt( 'upsell_count' ) ) {
			$cats = wp_get_post_terms( reset( $in_cart ), 'product_cat', array( 'fields' => 'slugs' ) );
			$more = wc_get_products( array( 'limit' => 8, 'status' => 'publish', 'category' => $cats, 'exclude' => $in_cart, 'return' => 'ids', 'orderby' => 'rand' ) );
			$ids  = array_unique( array_merge( $ids, $more ) );
		}
		if ( count( $ids ) < (int) self::opt( 'upsell_count' ) ) {
			$ids = array_unique( array_merge( $ids, wc_get_products( array( 'limit' => 6, 'status' => 'publish', 'exclude' => $in_cart, 'return' => 'ids', 'featured' => true ) ), wc_get_products( array( 'limit' => 6, 'status' => 'publish', 'exclude' => $in_cart, 'return' => 'ids' ) ) ) );
		}
		$ids = array_slice( $ids, 0, (int) self::opt( 'upsell_count' ) );
		if ( $ids ) {
			echo '<div class="awc-upsell"><h4>Complete the look</h4><ul>';
			foreach ( $ids as $id ) {
				$p = wc_get_product( $id );
				if ( ! $p || ! $p->is_purchasable() ) { continue; }
				printf( '<li><a href="%s">%s<strong>%s</strong><span>%s</span></a></li>', esc_url( $p->get_permalink() ), $p->get_image( 'woocommerce_thumbnail' ), esc_html( $p->get_name() ), wp_kses_post( $p->get_price_html() ) );
			}
			echo '</ul></div>';
		}
		$cart->calculate_totals();
		echo '<footer class="awc-drawer__foot">';
		foreach ( $cart->get_fees() as $fee ) {
			printf( '<p class="awc-row"><span>%s</span><span>%s</span></p>', esc_html( $fee->name ), wp_kses_post( wc_price( $fee->total ) ) );
		}
		printf( '<p class="awc-row awc-row--total"><span>Total</span><span>%s</span></p>', wp_kses_post( wc_price( $cart->get_total( 'edit' ) ) ) );
		echo '<p class="awc-muted">' . wp_kses_post( self::delivery_text() ) . '</p>';
		printf( '<a class="awn-pill awc-block" href="%s">Checkout securely</a><a class="awc-viewcart" href="%s">View bag</a>', esc_url( wc_get_checkout_url() ), esc_url( wc_get_cart_url() ) );
		echo '</footer>';
		return ob_get_clean();
	}

	public static function fragments( $f ) {
		$f['div.awc-drawer__body'] = '<div class="awc-drawer__body">' . self::drawer_html() . '</div>';
		$f['b.awn-cart-count']     = '<b class="awn-cart-count">' . WC()->cart->get_cart_contents_count() . '</b>';
		return $f;
	}

	/* ---------- AJAX ---------- */

	private static function send_fragments() {
		WC_AJAX::get_refreshed_fragments(); // sends JSON and exits.
	}

	/** Add simple or variable product to cart from the product form. */
	public static function ajax_add() {
		$pid = absint( $_POST['awc_pid'] ?? $_POST['product_id'] ?? 0 );
		$qty = max( 1, absint( $_POST['quantity'] ?? 1 ) );
		$vid = absint( $_POST['variation_id'] ?? 0 );
		$var = array();
		foreach ( $_POST as $k => $v ) {
			if ( 0 === strpos( $k, 'attribute_' ) ) { $var[ sanitize_title( $k ) ] = wc_clean( wp_unslash( $v ) ); }
		}
		$product = wc_get_product( $pid );
		if ( ! $product ) { wp_send_json_error( array( 'message' => 'Product not found.' ) ); }
		if ( $product->is_type( 'variable' ) && ! $vid ) { wp_send_json_error( array( 'message' => 'Please choose a length.' ) ); }
		$ok = WC()->cart->add_to_cart( $pid, $qty, $vid, $var );
		if ( ! $ok ) {
			$n = wc_get_notices( 'error' ); wc_clear_notices();
			wp_send_json_error( array( 'message' => $n ? wp_strip_all_tags( $n[0]['notice'] ) : 'Could not add to bag.' ) );
		}
		wc_clear_notices();
		self::send_fragments();
	}

	public static function ajax_drawer() { self::send_fragments(); }

	public static function ajax_quickview() {
		global $product, $post;
		$product = wc_get_product( absint( $_GET['id'] ?? 0 ) );
		if ( ! $product || 'publish' !== $product->get_status() ) { wp_die(); }
		$post = get_post( $product->get_id() ); // phpcs:ignore
		setup_postdata( $post );
		echo '<div class="awc-qv-grid"><div class="awc-qv-img">' . $product->get_image( 'woocommerce_single' ) . '</div><div class="awc-qv-info product">'; // phpcs:ignore
		printf( '<h3>%s</h3><p class="awc-qv-price">%s</p>', esc_html( $product->get_name() ), wp_kses_post( $product->get_price_html() ) );
		woocommerce_template_single_add_to_cart();
		echo '<div class="awc-delivery"><p>' . wp_kses_post( self::delivery_text() ) . '</p></div>';
		printf( '<a class="awc-qv-more" href="%s">View full details →</a></div></div>', esc_url( $product->get_permalink() ) );
		wp_reset_postdata();
		wp_die();
	}

	/** Swatch colours for the Colour attribute (term name => hex). */
	public static function swatches() {
		return apply_filters( 'awc_swatches', array(
			'black' => '#121212', 'white' => '#F3F2EE', 'navy' => '#1C2645', 'mocha' => '#7B6152', 'lilac' => '#B9A7DC',
			'sage' => '#8FA394', 'dusty-rose' => '#B87B80', 'aqua' => '#7DB2B3', 'caramel' => '#B27A54', 'fuchsia' => '#C0196B',
			'wine' => '#6C1B2B', 'olive' => '#55602F', 'black-sage' => 'linear-gradient(135deg,#121212 50%,#8FA394 50%)',
			'black-fuchsia' => 'linear-gradient(135deg,#121212 50%,#C0196B 50%)', 'cocoa' => '#4A362F', 'slate' => '#4E535B',
			'blush' => '#D7A898', 'plum' => '#5B2548', 'teal' => '#1F5E62', 'taupe' => '#A89A8D',
		) );
	}

	public static function ajax_wishlist() {
		$ids = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_GET['ids'] ?? '' ) ) ) ) );
		if ( ! $ids ) { echo '<p class="awc-muted">Your wishlist is empty. Tap the heart on any abaya to save it here.</p>'; wp_die(); }
		echo do_shortcode( '[products ids="' . implode( ',', array_slice( $ids, 0, 40 ) ) . '" columns="4" orderby="post__in"]' );
		wp_die();
	}

	/* ---------- Newsletter ---------- */

	public static function newsletter_form() {
		$done = isset( $_GET['subscribed'] );
		echo '<form class="awc-news" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="awc_subscribe">' . wp_nonce_field( 'awc_sub', '_awcn', true, false ) . '<input type="email" name="email" required placeholder="Your email address" aria-label="Email"><button type="submit">Join</button></form>';
		if ( $done ) { echo '<p class="awc-muted">Thank you. You are on the list.</p>'; }
	}

	public static function subscribe() {
		if ( ! isset( $_POST['_awcn'] ) || ! wp_verify_nonce( sanitize_key( $_POST['_awcn'] ), 'awc_sub' ) ) { wp_die( 'Expired form, please try again.' ); }
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		if ( is_email( $email ) ) {
			$s = (array) get_option( 'awc_subscribers', array() );
			$s[] = $email;
			update_option( 'awc_subscribers', array_values( array_unique( $s ) ), false );
		}
		wp_safe_redirect( add_query_arg( 'subscribed', 1, wp_get_referer() ?: home_url( '/' ) ) );
		exit;
	}
}
add_action( 'plugins_loaded', array( 'AWC', 'init' ), 20 );
