<?php
/**
 * Footer — glass, full width. Markup comes from the Lizaffair booking plugin (v13).
 *
 * @package lizaffair-spa
 */
if ( function_exists( 'liz13_on' ) && ! liz13_on() ) {
	include __DIR__ . '/footer-legacy.php';
	return;
}
if ( function_exists( 'liz13_footer' ) ) {
	liz13_footer();
} else {
	echo '<footer style="padding:40px 20px;text-align:center;background:#15110c;color:#efe6d8">&copy; ' . esc_html( date( 'Y' ) ) . ' Lizaffair Beauty Spa, Abuja</footer>';
}
?>
</div><!-- .liz-wrap -->
<?php wp_footer(); ?>
</body>
</html>
