<?php
/**
 * One-time store setup for Abaya Wholesale Nigeria.
 * Run once (Novamira execute-php or `wp eval-file seed.php`) after WooCommerce,
 * the Abaya Wholesale theme and the Abaya Wholesale Core plugin are active.
 * Safe to re-run: existing products/pages are matched by slug and skipped.
 */
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
$log = array();

// Store basics.
update_option( 'woocommerce_currency', 'NGN' );
update_option( 'woocommerce_price_num_decimals', 0 );
update_option( 'woocommerce_default_country', 'NG:LA' );
update_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );
update_option( 'blogname', 'Abaya Wholesale Nigeria' );
update_option( 'blogdescription', 'Modest fashion, clothed in grace' );

// Categories.
$cats = array(
	'embellished-abayas' => 'Embellished Abayas',
	'cape-butterfly'     => 'Cape & Butterfly',
	'belted-abayas'      => 'Belted Abayas',
	'lace-sets'          => 'Lace & Sets',
);
$cat_ids = array();
foreach ( $cats as $slug => $name ) {
	$t = term_exists( $slug, 'product_cat' );
	if ( ! $t ) { $t = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) ); }
	$cat_ids[ $slug ] = (int) ( is_array( $t ) ? $t['term_id'] : $t );
}

// Global attributes.
function awn_seed_attr( $name, $slug, $terms ) {
	$id = wc_attribute_taxonomy_id_by_name( $slug );
	if ( ! $id ) {
		$id = wc_create_attribute( array( 'name' => $name, 'slug' => $slug, 'type' => 'select', 'order_by' => 'menu_order' ) );
		register_taxonomy( 'pa_' . $slug, 'product', array( 'hierarchical' => false ) );
	}
	foreach ( $terms as $t ) {
		if ( ! term_exists( $t, 'pa_' . $slug ) ) { wp_insert_term( $t, 'pa_' . $slug ); }
	}
	return $id;
}
$lengths = array( '52"', '54"', '56"', '58"', '60"' );
$len_id  = awn_seed_attr( 'Length', 'length', $lengths );

function awn_seed_image( $file, $title ) {
	$existing = get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_awn_src', 'meta_value' => $file, 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $existing ) { return $existing[0]; }
	$src = get_template_directory() . '/assets/products/' . $file . '.jpg';
	if ( ! file_exists( $src ) ) { return 0; }
	$tmp = wp_tempnam( $file );
	copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => $file . '.jpg', 'tmp_name' => $tmp ), 0, $title );
	if ( is_wp_error( $id ) ) { return 0; }
	update_post_meta( $id, '_awn_src', $file );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return $id;
}

// PRICES ARE PLACEHOLDERS (NGN). Edit in WooCommerce > Products.
$products = array(
	array( 'Sultana Gold Medallion Abaya', 'embellished-abayas', array( 'Teal', 'Taupe' ), 135000, array( 'teal-taupe-gold-medallion' ), 'Fluid satin-crepe abaya with hand-set gold crystal medallions running from shoulder to hem, flared bell sleeves and a matching belt and shayla.', true ),
	array( 'Aisha Cape Leaf Abaya', 'cape-butterfly', array( 'Blush', 'Plum' ), 125000, array( 'plum-blush-cape-duo', 'blush-cape-leaf', 'plum-cape-leaf' ), 'A two-layer chiffon cape abaya with satin leaf appliqué traced in crystals across the shoulders and sleeves. Inner slip dress, tassel closure and matching shayla included.', true ),
	array( 'Amira Belted Crystal Abaya', 'belted-abayas', array( 'Caramel', 'Fuchsia' ), 105000, array( 'caramel-fuchsia-belted-crystal' ), 'Layered front panel with crystal floral bands, covered buttons, a sparkling belt and tiered ribbed sleeves. Comes with a matching shayla.', true ),
	array( 'Dalia Shimmer Stripe Abaya', 'belted-abayas', array( 'Black', 'Olive' ), 102000, array( 'black-olive-shimmer-stripe' ), 'Soft satin abaya with vertical shimmer stripes, a wide flowing sleeve edged in crystals and a beaded tie belt.', false ),
	array( 'Safa Cut-Out Sleeve Abaya', 'cape-butterfly', array( 'Wine', 'Olive' ), 99000, array( 'wine-olive-cutout-sleeve' ), 'Butterfly abaya with crystal-dusted shoulders and statement teardrop cut-outs on the sleeves, finished with a crystal centre line.', false ),
	array( 'Layla Crystal Vine Abaya', 'embellished-abayas', array( 'Sage', 'Dusty Rose' ), 98000, array( 'sage-rose-crystal-vine' ), 'Pleated front abaya with trailing crystal vines in gold and silver, tiered bell sleeves and a matching embellished shayla.', false ),
	array( 'Rania Diamond Sleeve Abaya', 'belted-abayas', array( 'Cocoa', 'Slate' ), 96000, array( 'cocoa-slate-diamond-belt' ), 'Wrap-style abaya with jet bead detailing, a diamond-pattern crystal sleeve panel and a beaded belt.', false ),
	array( 'Noor Lace Butterfly Abaya', 'embellished-abayas', array( 'Navy', 'Mocha' ), 95000, array( 'navy-mocha-lace-butterfly' ), 'Silky butterfly abaya with a wide 3D lace and crystal border down the front and on the cuffs, with a crystal-trimmed shayla.', false ),
	array( 'Yasmin Petal Sculpt Abaya', 'embellished-abayas', array( 'Black', 'Aqua' ), 92000, array( 'black-aqua-petal-sculpt' ), 'Clean crepe abaya with sculpted 3D chiffon petals and beaded stems, wide sleeves and a concealed front zip.', false ),
	array( 'Salma Gold Trim Belted Abaya', 'belted-abayas', array( 'Aqua', 'Olive' ), 89000, array( 'teal-olive-gold-trim' ), 'Satin abaya with a scalloped lace and gold crystal trim, matching belt and wide flutter sleeves.', false ),
	array( 'Hana Contrast Lace Cuff Abaya', 'belted-abayas', array( 'Black Sage', 'Black Fuchsia' ), 88000, array( 'black-contrast-lace-cuff' ), 'Classic black abaya with contrast piping, a contrast belt and matching shayla, and floral 3D lace on the sleeve cuffs.', false ),
	array( 'Zahra 3D Bloom Abaya', 'embellished-abayas', array( 'Black', 'Lilac' ), 85000, array( 'black-lilac-3d-bloom' ), 'Flared crepe abaya with 3D chiffon blooms outlined in crystals, scattered bead accents and crystal-edged sleeves.', false ),
	array( 'Inaya Lace Overlay Set', 'lace-sets', array( 'White', 'Black' ), 115000, array( 'white-black-lace-overlay' ), 'Two-piece set: a pleated inner dress with a lace belt, under an open abaya framed in wide crystal lace.', false ),
);

$hero = array();
foreach ( $products as $i => $p ) {
	list( $name, $cat, $colours, $price, $imgs, $desc, $featured ) = $p;
	$slug = sanitize_title( $name );
	if ( get_page_by_path( $slug, OBJECT, 'product' ) ) { $log[] = "skip $name"; continue; }
	$col_id = awn_seed_attr( 'Colour', 'colour', $colours );
	$img_ids = array_filter( array_map( function ( $f ) use ( $name ) { return awn_seed_image( $f, $name ); }, $imgs ) );

	$prod = new WC_Product_Variable();
	$prod->set_name( $name );
	$prod->set_slug( $slug );
	$prod->set_status( 'publish' );
	$prod->set_description( '<p>' . $desc . '</p><ul><li>Matching shayla included</li><li>Lengths 52" to 60"</li><li>Gentle hand wash or dry clean</li><li>Delivered in 5–7 working days</li></ul>' );
	$prod->set_short_description( $desc );
	$prod->set_category_ids( array( $cat_ids[ $cat ] ) );
	$prod->set_featured( $featured );
	$prod->set_menu_order( $i );
	if ( $img_ids ) { $prod->set_image_id( array_shift( $img_ids ) ); $prod->set_gallery_image_ids( $img_ids ); }

	$a1 = new WC_Product_Attribute();
	$a1->set_id( wc_attribute_taxonomy_id_by_name( 'colour' ) ); $a1->set_name( 'pa_colour' ); $a1->set_options( array_map( function ( $c ) { return get_term_by( 'name', $c, 'pa_colour' )->term_id; }, $colours ) ); $a1->set_visible( true ); $a1->set_variation( true );
	$a2 = new WC_Product_Attribute();
	$a2->set_id( $len_id ); $a2->set_name( 'pa_length' ); $a2->set_options( array_map( function ( $l ) { return get_term_by( 'name', $l, 'pa_length' )->term_id; }, $lengths ) ); $a2->set_visible( true ); $a2->set_variation( true );
	$prod->set_attributes( array( $a1, $a2 ) );
	$pid = $prod->save();

	foreach ( $colours as $c ) {
		foreach ( $lengths as $l ) {
			$v = new WC_Product_Variation();
			$v->set_parent_id( $pid );
			$v->set_attributes( array( 'pa_colour' => get_term_by( 'name', $c, 'pa_colour' )->slug, 'pa_length' => get_term_by( 'name', $l, 'pa_length' )->slug ) );
			$v->set_regular_price( $price );
			$v->set_manage_stock( false );
			$v->set_stock_status( 'instock' );
			$v->save();
		}
	}
	WC_Product_Variable::sync( $pid );
	if ( $i < 3 && $prod->get_image_id() ) { $hero[] = wp_get_attachment_image_url( $prod->get_image_id(), 'large' ); }
	$log[] = "created $name #$pid";
}
if ( count( $hero ) === 3 ) { update_option( 'awn_hero_images', $hero ); }

// Category thumbnails = first product image.
foreach ( $cat_ids as $slug => $tid ) {
	$p = wc_get_products( array( 'limit' => 1, 'category' => array( $slug ), 'orderby' => 'menu_order', 'order' => 'ASC' ) );
	if ( $p && $p[0]->get_image_id() ) { update_term_meta( $tid, 'thumbnail_id', $p[0]->get_image_id() ); }
}

// Cross-sells: other products in the same category.
foreach ( wc_get_products( array( 'limit' => -1 ) ) as $p ) {
	$same = wc_get_products( array( 'limit' => 3, 'category' => wp_get_post_terms( $p->get_id(), 'product_cat', array( 'fields' => 'slugs' ) ), 'exclude' => array( $p->get_id() ), 'return' => 'ids' ) );
	$p->set_cross_sell_ids( $same ); $p->set_upsell_ids( $same ); $p->save();
}

// Pages.
$pages = array(
	'home'               => array( 'Home', '' ),
	'wishlist'           => array( 'Wishlist', '[awc_wishlist]' ),
	'wholesale'          => array( 'Wholesale', '<p>Stock your boutique with premium abayas at wholesale prices. Mix any styles, colours and lengths; your discount is applied in the cart automatically.</p>[awc_wholesale_tiers]<h3>How it works</h3><ol><li>Add 6 or more pieces to your bag, in any combination.</li><li>Your wholesale discount appears in the cart and checkout.</li><li>Pay securely and receive your order in 5–7 working days.</li></ol><p>Ordering 50+ pieces or need a custom pack? Message us on WhatsApp for a bulk quote.</p>' ),
	'shipping-delivery'  => array( 'Shipping & Delivery', '<p>Every order is delivered within <strong>5–7 working days</strong> across Nigeria and internationally. You will receive tracking details by email once your order ships.</p><p>Delivery fees are calculated at checkout based on your location.</p>' ),
	'size-guide'         => array( 'Size Guide', '<p>Our abayas are sized by length, measured from the top of the shoulder to the hem.</p><table><thead><tr><th>Length</th><th>Your height</th></tr></thead><tbody><tr><td>52"</td><td>4\'11" – 5\'1"</td></tr><tr><td>54"</td><td>5\'2" – 5\'4"</td></tr><tr><td>56"</td><td>5\'5" – 5\'6"</td></tr><tr><td>58"</td><td>5\'7" – 5\'8"</td></tr><tr><td>60"</td><td>5\'9" and above</td></tr></tbody></table>' ),
	'returns-exchanges'  => array( 'Returns & Exchanges', '<p>Exchanges are accepted within 7 days of delivery for unworn items with tags attached. Contact us on WhatsApp to arrange an exchange.</p>' ),
);
foreach ( $pages as $slug => $pg ) {
	$ex = get_page_by_path( $slug );
	$id = $ex ? $ex->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $pg[0], 'post_content' => $pg[1] ) );
	if ( 'home' === $slug ) { update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $id ); }
}

// Primary menu with Shop mega menu.
$menu = wp_get_nav_menu_object( 'Primary' );
$mid  = $menu ? $menu->term_id : wp_create_nav_menu( 'Primary' );
if ( ! $menu ) {
	$add = function ( $title, $url ) use ( $mid ) { return wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => $title, 'menu-item-url' => $url, 'menu-item-status' => 'publish' ) ); };
	$add( 'Shop', wc_get_page_permalink( 'shop' ) );
	$add( 'New In', add_query_arg( 'orderby', 'date', wc_get_page_permalink( 'shop' ) ) );
	foreach ( array( 'embellished-abayas' => 'Embellished', 'cape-butterfly' => 'Cape & Butterfly', 'belted-abayas' => 'Belted' ) as $s => $t ) { $add( $t, get_term_link( $s, 'product_cat' ) ); }
	$add( 'Wholesale', home_url( '/wholesale/' ) );
}
$loc = get_theme_mod( 'nav_menu_locations', array() );
$loc['primary'] = $mid;
set_theme_mod( 'nav_menu_locations', $loc );

flush_rewrite_rules();
return $log;
