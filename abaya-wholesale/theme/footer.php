</main>
<section class="awn-trust">
	<div><strong>5–7 Day Delivery</strong><span>Tracked, to your door</span></div>
	<div><strong>Wholesale Pricing</strong><span>Tiered discounts from 6 pieces</span></div>
	<div><strong>Secure Payment</strong><span>Card, transfer &amp; USSD</span></div>
	<div><strong>Easy Exchanges</strong><span>Within 7 days of delivery</span></div>
</section>
<footer class="awn-footer">
	<div class="awn-footer__grid">
		<div class="awn-footer__brand">
			<img src="<?php echo awn_img( 'logo.jpg' ); ?>" alt="Abaya Wholesale Nigeria" width="190" height="122" loading="lazy">
			<p>Modest fashion, clothed in grace. Premium abayas for retail and wholesale, delivered across Nigeria and beyond.</p>
		</div>
		<div><h6>Shop</h6><ul>
			<li><a href="<?php echo esc_url( home_url( '/shop/' ) ); ?>">All Abayas</a></li>
			<li><a href="<?php echo esc_url( home_url( '/product-category/embellished-abayas/' ) ); ?>">Embellished</a></li>
			<li><a href="<?php echo esc_url( home_url( '/product-category/cape-butterfly/' ) ); ?>">Cape &amp; Butterfly</a></li>
			<li><a href="<?php echo esc_url( home_url( '/product-category/belted-abayas/' ) ); ?>">Belted</a></li>
		</ul></div>
		<div><h6>Help</h6><ul>
			<li><a href="<?php echo esc_url( home_url( '/shipping-delivery/' ) ); ?>">Shipping &amp; Delivery</a></li>
			<li><a href="<?php echo esc_url( home_url( '/size-guide/' ) ); ?>">Size Guide</a></li>
			<li><a href="<?php echo esc_url( home_url( '/returns-exchanges/' ) ); ?>">Returns &amp; Exchanges</a></li>
			<li><a href="<?php echo esc_url( home_url( '/wholesale/' ) ); ?>">Wholesale Enquiries</a></li>
		</ul></div>
		<div><h6>Join the circle</h6>
			<p>New drops and restocks before anyone else.</p>
			<?php do_action( 'awn_footer_newsletter' ); ?>
		</div>
	</div>
	<div class="awn-footer__bar">© <?php echo esc_html( gmdate( 'Y' ) ); ?> Abaya Wholesale Nigeria. All rights reserved.</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
