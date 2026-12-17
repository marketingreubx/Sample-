<?php
/** Abaya Wholesale Nigeria theme. */
defined( 'ABSPATH' ) || exit;
define( 'AWN_VER', '1.0.0' );
define( 'AWN_URI', get_template_directory_uri() );

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'woocommerce', array( 'thumbnail_image_width' => 600, 'single_image_width' => 900 ) );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	register_nav_menus( array( 'primary' => 'Primary Menu', 'footer' => 'Footer Menu' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( class_exists( 'WooCommerce' ) ) { wp_enqueue_script( 'wc-add-to-cart-variation' ); }
	wp_enqueue_style( 'awn-main', AWN_URI . '/assets/css/main.css', array(), AWN_VER );
	wp_enqueue_script( 'awn-main', AWN_URI . '/assets/js/main.js', array(), AWN_VER, true );
} );

/* WooCommerce layout tweaks */
add_filter( 'loop_shop_columns', fn() => 4 );
add_filter( 'loop_shop_per_page', fn() => 16 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
add_filter( 'woocommerce_output_related_products_args', function ( $a ) { $a['posts_per_page'] = 4; $a['columns'] = 4; return $a; } );

/** Theme image URL helper. */
function awn_img( $file ) { return esc_url( AWN_URI . '/assets/img/' . $file ); }

/** Logo: custom logo if set, otherwise bundled logo. */
function awn_logo() {
	if ( has_custom_logo() ) { the_custom_logo(); return; }
	printf( '<a class="awn-logo" href="%s"><img src="%s" alt="%s" width="520" height="265"></a>', esc_url( home_url( '/' ) ), awn_img( 'logo-wordmark.png' ), esc_attr( get_bloginfo( 'name' ) ) );
}

/** Fallback menu when none assigned. */
function awn_menu_fallback() {
	$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop' );
	$items = array(
		'New In'          => add_query_arg( 'orderby', 'date', $shop ),
		'Best Sellers'    => add_query_arg( 'orderby', 'popularity', $shop ),
		'Wholesale'       => home_url( '/wholesale/' ),
	);
	echo '<ul class="awn-menu">';
	echo '<li class="awn-has-mega"><a href="' . esc_url( $shop ) . '">Shop</a>' . awn_mega_menu() . '</li>';
	foreach ( $items as $label => $url ) { printf( '<li><a href="%s">%s</a></li>', esc_url( $url ), esc_html( $label ) ); }
	echo '</ul>';
}

/** Mega menu with category links and a featured upsell product. */
function awn_mega_menu() {
	ob_start();
	echo '<div class="awn-mega"><div class="awn-mega__cols"><div><h6>Collections</h6><ul>';
	if ( taxonomy_exists( 'product_cat' ) ) {
		$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
		if ( ! is_wp_error( $cats ) ) {
			foreach ( $cats as $c ) { printf( '<li><a href="%s">%s</a></li>', esc_url( get_term_link( $c ) ), esc_html( $c->name ) ); }
		}
	}
	echo '</ul></div><div><h6>Shop by</h6><ul><li><a href="' . esc_url( home_url( '/?s=black&post_type=product' ) ) . '">Classic Black</a></li><li><a href="' . esc_url( home_url( '/?s=lace&post_type=product' ) ) . '">Lace Details</a></li><li><a href="' . esc_url( home_url( '/?s=crystal&post_type=product' ) ) . '">Crystal Work</a></li><li><a href="' . esc_url( home_url( '/wholesale/' ) ) . '">Wholesale Packs</a></li></ul></div></div>';
	echo apply_filters( 'awn_mega_menu_feature', '' ); // filled by Abaya Wholesale Core.
	echo '</div>';
	return ob_get_clean();
}

/** Product grid for a category slug (falls back to latest). */
function awn_products( $cat = '', $limit = 8, $orderby = 'date' ) {
	if ( ! class_exists( 'WooCommerce' ) ) { return; }
	$atts = sprintf( 'limit="%d" columns="4" orderby="%s" order="DESC"', $limit, esc_attr( $orderby ) );
	if ( $cat && term_exists( $cat, 'product_cat' ) ) { $atts .= ' category="' . esc_attr( $cat ) . '"'; }
	echo do_shortcode( '[products ' . $atts . ']' );
}

/** First product image in a category, for category tiles. */
function awn_cat_image( $slug ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $term ) {
		$tid = get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $tid ) { return wp_get_attachment_image_url( $tid, 'large' ); }
	}
	if ( function_exists( 'wc_get_products' ) ) {
		$p = wc_get_products( array( 'limit' => 1, 'category' => array( $slug ), 'return' => 'objects' ) );
		if ( $p && $p[0]->get_image_id() ) { return wp_get_attachment_image_url( $p[0]->get_image_id(), 'large' ); }
	}
	return '';
}

/* Attach the mega menu to the "Shop" item of an assigned menu. */
add_filter( 'nav_menu_css_class', function ( $classes, $item, $args ) {
	if ( isset( $args->theme_location ) && 'primary' === $args->theme_location && 0 === (int) $item->menu_item_parent && 'shop' === strtolower( $item->title ) ) {
		$classes[] = 'awn-has-mega';
	}
	return $classes;
}, 10, 3 );
add_filter( 'walker_nav_menu_start_el', function ( $output, $item, $depth, $args ) {
	if ( isset( $args->theme_location ) && 'primary' === $args->theme_location && 0 === $depth && 'shop' === strtolower( $item->title ) ) {
		$output .= awn_mega_menu();
	}
	return $output;
}, 10, 4 );

/** Icon set (stroke icons). */
function awn_icon( $n ) {
	$p = array(
		'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
		'heart'  => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
		'bag'    => '<path d="M5.5 8h13l-1 12h-11z"/><path d="M9 8V7a3 3 0 0 1 6 0v1"/>',
		'user'   => '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c1-4 4-5.5 7-5.5s6 1.5 7 5.5"/>',
		'arrow'  => '<path d="M7 17 17 7M9 7h8v8"/>',
		'right'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'left'   => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		'down'   => '<path d="m6 9 6 6 6-6"/>',
		'truck'  => '<path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.6"/><circle cx="17" cy="17.5" r="1.6"/>',
		'swap'   => '<path d="M4 9h13l-3-3M20 15H7l3 3"/>',
		'shield' => '<path d="M12 3 5 6v5c0 4.5 3 8 7 10 4-2 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-4"/>',
	);
	return '<svg class="awn-i" viewBox="0 0 24 24" aria-hidden="true">' . ( $p[ $n ] ?? '' ) . '</svg>';
}

/** Product card used on the homepage, shop, search and related products. */
function awn_card( $product ) {
	if ( ! $product ) { return; }
	$id    = $product->get_id();
	$cats  = wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'slugs' ) );
	$badge = $product->is_on_sale() ? 'Sale' : ( $product->is_featured() ? 'Popular' : ( ( time() - strtotime( $product->get_date_created() ) ) < 30 * DAY_IN_SECONDS ? 'New' : '' ) );
	$desc  = wp_trim_words( wp_strip_all_tags( $product->get_short_description() ), 12 );
	?>
	<article class="awn-card" data-cats="<?php echo esc_attr( implode( ' ', (array) $cats ) ); ?>">
		<a class="awn-card__media" href="<?php echo esc_url( $product->get_permalink() ); ?>">
			<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore ?>
			<?php if ( $badge ) : ?><span class="awn-badge"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
		</a>
		<div class="awn-card__body">
			<h3 class="awn-card__title"><a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
			<?php if ( $desc ) : ?><p class="awn-card__desc"><?php echo esc_html( $desc ); ?></p><?php endif; ?>
			<div class="awn-card__foot">
				<span class="awn-price-pill"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
				<span class="awn-card__acts">
					<button type="button" class="awn-round" data-awc-wish="<?php echo (int) $id; ?>" aria-label="Save to wishlist"><?php echo awn_icon( 'heart' ); // phpcs:ignore ?></button>
					<button type="button" class="awn-round awn-round--dark" data-awc-qv="<?php echo (int) $id; ?>" aria-label="Quick add"><?php echo awn_icon( 'bag' ); // phpcs:ignore ?></button>
				</span>
			</div>
		</div>
	</article>
	<?php
}

/** Grid of cards from a WC query. */
function awn_grid( $args = array(), $class = '' ) {
	if ( ! function_exists( 'wc_get_products' ) ) { return; }
	$items = wc_get_products( wp_parse_args( $args, array( 'limit' => 8, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ) ) );
	echo '<div class="awn-grid ' . esc_attr( $class ) . '">';
	foreach ( $items as $p ) { awn_card( $p ); }
	echo '</div>';
}

/* Product page: trust row under the add to cart. */
add_action( 'woocommerce_single_product_summary', function () {
	echo '<ul class="awn-assure"><li>' . awn_icon( 'truck' ) . '<span><b>5–7 day delivery</b>Nationwide &amp; abroad</span></li><li>' . awn_icon( 'swap' ) . '<span><b>Easy exchanges</b>Within 7 days</span></li><li>' . awn_icon( 'shield' ) . '<span><b>Secure payment</b>Card, transfer, USSD</span></li></ul>'; // phpcs:ignore
}, 35 );
add_action( 'woocommerce_single_product_summary', function () {
	global $product;
	$new = ( time() - strtotime( $product->get_date_created() ) ) < 30 * DAY_IN_SECONDS;
	echo '<span class="awn-tag">' . esc_html( $product->is_on_sale() ? 'Sale' : ( $new ? 'New' : 'In stock' ) ) . '</span>';
}, 4 );
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
add_filter( 'woocommerce_product_description_heading', '__return_empty_string' );
add_filter( 'woocommerce_product_related_products_heading', fn() => 'Top picks for you' );
