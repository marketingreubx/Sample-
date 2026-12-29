<?php
if (!defined('ABSPATH')) { exit; }

/** Size picker used wherever a piece can be added without opening its page. */
function korvra_size_select($p, $label = 'Size') {
	$h = '<select data-size aria-label="' . esc_attr($label . ' for ' . $p->get_name()) . '"><option value="">Size</option>';
	foreach (korvra_sizes($p) as $s) { $h .= sprintf('<option value="%d" data-l="%s" %s>%s%s</option>', $s['id'], esc_attr($s['label']), $s['stock'] ? '' : 'disabled', esc_html($s['label']), $s['stock'] ? '' : ' (sold out)'); }
	return $h . '</select>';
}

/** Two pieces with the set price worked out, added together. */
function korvra_pair_box($a, $b, $title = 'Complete the set') {
	$pa = (float) wc_get_price_to_display($a); $pb = (float) wc_get_price_to_display($b); $pct = (int) korvra_opt('pair_pct'); ?>
	<form class="k-pair" data-pair>
		<h3><?php echo esc_html($title); ?></h3>
		<?php foreach ([$a, $b] as $n => $p) { ?>
			<div class="k-pair__i" data-piece="<?php echo (int) $n; ?>"><a href="<?php echo esc_url($p->get_permalink()); ?>"><?php echo $p->get_image('woocommerce_gallery_thumbnail'); // phpcs:ignore ?></a>
			<div><a href="<?php echo esc_url($p->get_permalink()); ?>"><?php echo esc_html($p->get_name()); ?></a><span><?php echo wp_kses_post($p->get_price_html()); ?></span></div><?php echo korvra_size_select($p); // phpcs:ignore ?></div>
		<?php } ?>
		<div class="k-pair__t"><p><del><?php echo wp_kses_post(wc_price($pa + $pb)); ?></del> <strong><?php echo wp_kses_post(wc_price(($pa + $pb) * (1 - $pct / 100))); ?></strong><small>You keep <?php echo wp_kses_post(wc_price(($pa + $pb) * $pct / 100)); ?></small></p><button class="btn">Shop the set</button></div>
		<p class="k-form__msg" role="status"></p>
	</form>
<?php }

add_shortcode('korvra_set_builder', function () {
	$sets = ['top' => ['Pick a top', ['sports-bras', 'tanks']], 'bottom' => ['Pick a bottom', ['leggings', 'shorts']]];
	ob_start(); ?>
	<div class="k-build" data-build data-pct="<?php echo (int) korvra_opt('pair_pct'); ?>">
		<p class="k-build__lead">Choose any top and any bottom. We take <?php echo (int) korvra_opt('pair_pct'); ?>% off both, every time.</p>
		<?php foreach ($sets as $k => [$t, $cats]) { ?>
		<section><h2><?php echo esc_html($t); ?></h2><div class="k-build__row" role="radiogroup" aria-label="<?php echo esc_attr($t); ?>">
		<?php foreach (wc_get_products(['category' => $cats, 'limit' => 24, 'status' => 'publish', 'stock_status' => 'instock', 'orderby' => 'menu_order', 'order' => 'ASC']) as $p) { ?>
			<label class="k-opt"><input type="radio" name="b-<?php echo esc_attr($k); ?>" value="<?php echo (int) $p->get_id(); ?>" data-price="<?php echo esc_attr(wc_get_price_to_display($p)); ?>" data-name="<?php echo esc_attr($p->get_name()); ?>" data-img="<?php echo esc_url(wp_get_attachment_image_url($p->get_image_id(), 'woocommerce_thumbnail')); ?>" data-sizes='<?php echo esc_attr(wp_json_encode(korvra_sizes($p))); ?>'>
			<?php echo $p->get_image('woocommerce_thumbnail'); // phpcs:ignore ?><b><?php echo esc_html($p->get_name()); ?></b><span><?php echo wp_kses_post($p->get_price_html()); ?></span></label>
		<?php } ?></div></section>
		<?php } ?>
		<form class="k-build__bar"><div class="k-build__pic" data-pic="top"></div><div class="k-build__pic" data-pic="bottom"></div>
		<select data-for="top" aria-label="Top size" disabled><option value="">Top size</option></select><select data-for="bottom" aria-label="Bottom size" disabled><option value="">Bottom size</option></select>
		<p class="k-build__sum" aria-live="polite">Choose a top and a bottom</p><button class="btn" disabled>Shop the set</button></form>
	</div>
	<?php return ob_get_clean();
});
