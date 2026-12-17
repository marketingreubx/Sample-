</main>
<footer class="awn-footer">
	<div class="awn-wrap awn-footer__grid">
		<div class="awn-footer__brand">
			<img src="<?php echo awn_img( 'logo-wordmark.png' ); // phpcs:ignore ?>" alt="Abaya Wholesale Nigeria" width="200" height="102" loading="lazy">
			<p>Modest fashion, clothed in grace.</p>
		</div>
		<div><h6>Shop</h6><ul>
			<li><a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>">All Abayas</a></li>
			<li><a href="<?php echo esc_url( home_url( '/product-category/embellished-abayas/' ) ); ?>">Embellished</a></li>
			<li><a href="<?php echo esc_url( home_url( '/product-category/cape-butterfly/' ) ); ?>">Cape &amp; Butterfly</a></li>
			<li><a href="<?php echo esc_url( home_url( '/product-category/belted-abayas/' ) ); ?>">Belted</a></li>
			<li><a href="<?php echo esc_url( home_url( '/wholesale/' ) ); ?>">Wholesale</a></li>
		</ul></div>
		<div><h6>Customer care</h6><ul>
			<li><a href="<?php echo esc_url( home_url( '/shipping-delivery/' ) ); ?>">Shipping &amp; Delivery</a></li>
			<li><a href="<?php echo esc_url( home_url( '/size-guide/' ) ); ?>">Size Guide</a></li>
			<li><a href="<?php echo esc_url( home_url( '/returns-exchanges/' ) ); ?>">Returns &amp; Exchanges</a></li>
			<li><a href="<?php echo esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : home_url( '/' ) ); ?>">Track Your Order</a></li>
		</ul></div>
		<div class="awn-footer__news"><h6>Join our newsletter</h6>
			<p>Be first to know about new drops, restocks and private offers.</p>
			<?php do_action( 'awn_footer_newsletter' ); ?>
		</div>
	</div>
	<div class="awn-wrap awn-footer__bar"><span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Abaya Wholesale Nigeria. All rights reserved.</span><span><a href="<?php echo esc_url( get_privacy_policy_url() ?: home_url( '/' ) ); ?>">Privacy Policy</a><a href="<?php echo esc_url( home_url( '/returns-exchanges/' ) ); ?>">Terms &amp; Conditions</a></span></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
