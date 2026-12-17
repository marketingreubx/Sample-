<?php
get_header();
$shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$hero = get_option( 'awn_hero_images' );
if ( ! is_array( $hero ) || count( $hero ) < 3 ) {
	$hero = array( awn_img( 'hero-teal-taupe-gold-medallion.jpg' ), awn_img( 'hero-plum-cape-leaf.jpg' ), awn_img( 'hero-black-olive-shimmer-stripe.jpg' ) );
}
$cats = array(
	'embellished-abayas' => array( 'Embellished', 'Crystal & bead work' ),
	'cape-butterfly'     => array( 'Cape & Butterfly', 'Flowing silhouettes' ),
	'belted-abayas'      => array( 'Belted', 'Defined & elegant' ),
	'lace-sets'          => array( 'Lace & Sets', 'Layered two-piece' ),
);
?>
<section class="awn-hero">
	<div class="awn-hero__text">
		<p class="awn-eyebrow">The Ramadan &amp; Eid 2027 Edit</p>
		<h1>Clothed in <em>Grace.</em></h1>
		<p class="awn-hero__lead">Hand-finished abayas in rich crepe, satin and chiffon, with crystal, lace and 3D floral details. Buy one, or stock your boutique at wholesale prices.</p>
		<div class="awn-hero__cta">
			<a class="awn-btn awn-btn--gold" href="<?php echo esc_url( $shop ); ?>">Shop the Collection</a>
			<a class="awn-btn awn-btn--line" href="<?php echo esc_url( home_url( '/wholesale/' ) ); ?>">Buy Wholesale</a>
		</div>
		<ul class="awn-hero__facts">
			<li><b>5–7</b><span>day delivery</span></li>
			<li><b>6+</b><span>pieces = wholesale</span></li>
			<li><b>100%</b><span>quality checked</span></li>
		</ul>
	</div>
	<div class="awn-hero__arches" aria-hidden="true">
		<?php foreach ( array_slice( $hero, 0, 3 ) as $i => $src ) : ?>
			<figure class="awn-arch awn-arch--<?php echo (int) $i + 1; ?>"><img src="<?php echo esc_url( $src ); ?>" alt="" <?php echo 0 === $i ? 'fetchpriority="high"' : 'loading="lazy"'; ?>></figure>
		<?php endforeach; ?>
		<div class="awn-hero__badge"><span>New</span>Season<br>Drop</div>
	</div>
</section>

<div class="awn-marquee" aria-hidden="true"><div>
	<?php for ( $i = 0; $i < 2; $i++ ) : ?><span>Embellished Abayas</span><i>✦</i><span>Cape Abayas</span><i>✦</i><span>Belted Abayas</span><i>✦</i><span>Lace Sets</span><i>✦</i><span>Wholesale Packs</span><i>✦</i><?php endfor; ?>
</div></div>

<section class="awn-section awn-wrap">
	<header class="awn-head"><p class="awn-eyebrow">Shop by style</p><h2>Find your silhouette</h2></header>
	<div class="awn-cats">
		<?php foreach ( $cats as $slug => $c ) : $img = awn_cat_image( $slug ); ?>
			<a class="awn-cat" href="<?php echo esc_url( home_url( '/product-category/' . $slug . '/' ) ); ?>">
				<span class="awn-cat__img"><?php if ( $img ) : ?><img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $c[0] ); ?>" loading="lazy"><?php endif; ?></span>
				<strong><?php echo esc_html( $c[0] ); ?></strong><small><?php echo esc_html( $c[1] ); ?></small>
			</a>
		<?php endforeach; ?>
	</div>
</section>

<section class="awn-section awn-wrap">
	<header class="awn-head awn-head--row"><div><p class="awn-eyebrow">Just landed</p><h2>New Arrivals</h2></div><a class="awn-link" href="<?php echo esc_url( $shop ); ?>">View all</a></header>
	<?php awn_products( '', 8 ); ?>
</section>

<section class="awn-story">
	<div class="awn-story__img"><img src="<?php echo esc_url( $hero[1] ); ?>" alt="Cape abaya with leaf embroidery" loading="lazy"></div>
	<div class="awn-story__text">
		<p class="awn-eyebrow">Signature piece</p>
		<h2>The Cape Leaf Abaya</h2>
		<p>Two layers of soft chiffon, a cape that moves with you, and satin leaf appliqué traced in crystals across the shoulders. Made for Eid mornings, weddings and every grand entrance in between.</p>
		<a class="awn-btn awn-btn--gold" href="<?php echo esc_url( home_url( '/product-category/cape-butterfly/' ) ); ?>">Shop Cape Abayas</a>
	</div>
</section>

<section class="awn-section awn-wrap">
	<header class="awn-head awn-head--row"><div><p class="awn-eyebrow">Most loved</p><h2>Embellished Edit</h2></div><a class="awn-link" href="<?php echo esc_url( home_url( '/product-category/embellished-abayas/' ) ); ?>">View all</a></header>
	<?php awn_products( 'embellished-abayas', 4, 'popularity' ); ?>
</section>

<section class="awn-wholesale">
	<div class="awn-wrap awn-wholesale__inner">
		<div>
			<p class="awn-eyebrow">For boutiques &amp; resellers</p>
			<h2>Wholesale that grows your store</h2>
			<p>Mix any styles and colours. The discount is applied in your cart automatically.</p>
		</div>
		<?php do_action( 'awn_wholesale_tiers' ); ?>
		<a class="awn-btn awn-btn--gold" href="<?php echo esc_url( home_url( '/wholesale/' ) ); ?>">Start a Wholesale Order</a>
	</div>
</section>

<section class="awn-section awn-wrap">
	<header class="awn-head"><p class="awn-eyebrow">The difference</p><h2>Made to be worn, made to last</h2></header>
	<div class="awn-reviews">
		<blockquote><h3>Premium fabrics</h3><p>Soft crepe, fluid satin and double-layer chiffon that drape beautifully and hold their colour.</p></blockquote>
		<blockquote><h3>Hand-finished details</h3><p>Crystal, bead, lace and 3D floral work placed by hand and checked piece by piece before dispatch.</p></blockquote>
		<blockquote><h3>Matching shayla</h3><p>Every abaya pairs with a coordinating scarf, so your look is complete the day it arrives.</p></blockquote>
	</div>
</section>
<?php
get_footer();
