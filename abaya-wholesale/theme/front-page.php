<?php
get_header();
$shop  = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/shop/' );
$p     = function ( $f ) { return awn_img( '../products/' . $f . '.jpg' ); };
$hero  = array( 'teal-taupe-gold-medallion', 'plum-blush-cape-duo', 'caramel-fuchsia-belted-crystal' );
$cats  = array(
	'embellished-abayas' => array( 'Embellished', 'sage-rose-crystal-vine' ),
	'cape-butterfly'     => array( 'Cape & Butterfly', 'plum-cape-leaf' ),
	'belted-abayas'      => array( 'Belted', 'black-olive-shimmer-stripe' ),
	'lace-sets'          => array( 'Lace & Sets', 'white-black-lace-overlay' ),
);
?>
<section class="awn-wrap">
	<div class="awn-hero" data-awn-hero>
		<div class="awn-hero__copy">
			<h1><span>Clothed</span><span class="is-soft">in Grace.</span></h1>
			<p class="awn-hero__lead"><?php echo awn_icon( 'arrow' ); // phpcs:ignore ?>Premium abayas in crepe, satin and chiffon, finished by hand with crystal, lace and 3D florals. Shop one piece, or stock your boutique at wholesale prices.</p>
			<div class="awn-cta">
				<a class="awn-pill" href="<?php echo esc_url( $shop ); ?>">Shop the collection</a>
				<a class="awn-pill-arrow" href="<?php echo esc_url( $shop ); ?>" aria-label="Shop the collection"><?php echo awn_icon( 'arrow' ); // phpcs:ignore ?></a>
			</div>
		</div>
		<div class="awn-hero__stage">
			<?php foreach ( $hero as $i => $f ) : ?>
				<img class="awn-hero__img<?php echo 0 === $i ? ' is-active' : ''; ?>" src="<?php echo esc_url( $p( $f ) ); ?>" alt="" <?php echo 0 === $i ? 'fetchpriority="high"' : 'loading="lazy"'; ?>>
			<?php endforeach; ?>
			<div class="awn-hero__nav">
				<button type="button" data-step="-1" aria-label="Previous"><?php echo awn_icon( 'left' ); // phpcs:ignore ?></button>
				<button type="button" data-step="1" aria-label="Next"><?php echo awn_icon( 'right' ); // phpcs:ignore ?></button>
			</div>
		</div>
		<div class="awn-hero__year"><span>2027</span><span class="is-soft">Collection</span></div>
	</div>
</section>

<section class="awn-wrap awn-intro">
	<h2>Modest fashion, modern grace.</h2>
	<p>New pieces land every month, from everyday crepe classics to statement cape abayas for Eid and weddings. Every abaya comes with a matching shayla and is checked by hand before it ships.</p>
</section>

<section class="awn-wrap awn-bento">
	<a class="awn-bento__big" href="<?php echo esc_url( home_url( '/product-category/embellished-abayas/' ) ); ?>">
		<span class="awn-bento__img"><img src="<?php echo esc_url( $p( 'navy-mocha-lace-butterfly' ) ); ?>" alt="Lace butterfly abayas in navy and mocha" loading="lazy"></span>
		<span class="awn-bento__cap"><em>Discover the timeless</em><small>Hand-set lace, crystal &amp; bead work</small></span>
	</a>
	<div class="awn-bento__side">
		<p class="awn-bento__title"><em>Hold on, the Eid drop is coming.</em></p>
		<p class="awn-muted">New cape and belted abayas, in limited quantities.</p>
		<a class="awn-stack" href="<?php echo esc_url( home_url( '/product-category/cape-butterfly/' ) ); ?>">
			<span class="awn-stack__card"><img src="<?php echo esc_url( $p( 'blush-cape-leaf' ) ); ?>" alt="Blush cape leaf abaya" loading="lazy"><span><b>2027</b><small>New Arrival<br>Cape Leaf Abaya</small></span></span>
		</a>
	</div>
</section>

<section class="awn-wrap awn-section">
	<header class="awn-head awn-head--row"><h2>Shop by style</h2><a class="awn-more" href="<?php echo esc_url( $shop ); ?>">View all <?php echo awn_icon( 'right' ); // phpcs:ignore ?></a></header>
	<div class="awn-tiles">
		<?php foreach ( $cats as $slug => $c ) : ?>
			<a class="awn-tile" href="<?php echo esc_url( home_url( '/product-category/' . $slug . '/' ) ); ?>">
				<img src="<?php echo esc_url( $p( $c[1] ) ); ?>" alt="<?php echo esc_attr( $c[0] ); ?>" loading="lazy">
				<span><?php echo esc_html( $c[0] ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>

<section class="awn-wrap awn-section" data-awn-filter>
	<header class="awn-head"><h2>Browse all you need.</h2></header>
	<div class="awn-chips" role="tablist">
		<button type="button" class="is-active" data-f="*">All</button>
		<?php foreach ( $cats as $slug => $c ) : ?><button type="button" data-f="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $c[0] ); ?></button><?php endforeach; ?>
	</div>
	<?php awn_grid( array( 'limit' => 12 ) ); ?>
	<div class="awn-center"><a class="awn-pill awn-pill--ghost" href="<?php echo esc_url( $shop ); ?>">View all abayas</a></div>
</section>

<section class="awn-wrap awn-section">
	<div class="awn-banner">
		<div class="awn-banner__copy">
			<p class="awn-kicker">Signature pieces</p>
			<h2>Made for Eid mornings<br>&amp; every grand entrance.</h2>
			<p>Double-layer chiffon capes, satin leaf appliqué and crystal vines, made to move with you.</p>
			<a class="awn-pill awn-pill--light" href="<?php echo esc_url( home_url( '/product-category/cape-butterfly/' ) ); ?>">Shop new arrivals <?php echo awn_icon( 'right' ); // phpcs:ignore ?></a>
		</div>
		<img src="<?php echo esc_url( $p( 'plum-cape-leaf' ) ); ?>" alt="Plum cape abaya with leaf embroidery" loading="lazy">
	</div>
</section>

<section class="awn-wrap awn-section">
	<div class="awn-wholesale">
		<div>
			<p class="awn-kicker">For boutiques &amp; resellers</p>
			<h2>Wholesale, made simple.</h2>
			<p class="awn-muted">Mix any styles, colours and lengths. Your discount is applied in the bag automatically.</p>
			<a class="awn-pill" href="<?php echo esc_url( home_url( '/wholesale/' ) ); ?>">Start a wholesale order</a>
		</div>
		<?php do_action( 'awn_wholesale_tiers' ); ?>
	</div>
</section>
<?php
get_footer();
