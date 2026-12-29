<?php
if (!defined('ABSPATH')) { exit; }

add_action('after_setup_theme', function () {
	add_theme_support('title-tag'); add_theme_support('post-thumbnails'); add_theme_support('woocommerce');
	add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
	add_theme_support('align-wide'); add_theme_support('responsive-embeds');
	register_nav_menus(['primary' => 'Header', 'footer-shop' => 'Footer: shop', 'footer-help' => 'Footer: help']);
});

add_filter('woocommerce_enqueue_styles', '__return_empty_array');
add_action('wp_enqueue_scripts', function () {
	$v = fn($f) => (string) @filemtime(get_theme_file_path($f));
	wp_enqueue_style('korvra', get_theme_file_uri('assets/app.css'), [], $v('assets/app.css'));
	if (is_page('staff')) { wp_enqueue_style('korvra-staff', get_theme_file_uri('assets/staff.css'), ['korvra'], $v('assets/staff.css')); }
	wp_enqueue_script('korvra', get_theme_file_uri('assets/app.js'), [], $v('assets/app.js'), ['strategy' => 'defer', 'in_footer' => true]);
	wp_add_inline_script('korvra', 'window.KV=' . wp_json_encode([
		'ajax' => class_exists('WC_AJAX') ? WC_AJAX::get_endpoint('%%e%%') : '', 'rest' => esc_url_raw(rest_url()), 'home' => home_url('/'),
		'nonce' => is_user_logged_in() ? wp_create_nonce('wp_rest') : '', 'account' => class_exists('WooCommerce') ? wc_get_page_permalink('myaccount') : '',
		'cur' => function_exists('korvra_cur') ? korvra_cur_symbol(korvra_cur()) : '$', 'code' => function_exists('korvra_cur') ? korvra_cur() : 'USD', 'rate' => function_exists('korvra_cur') ? korvra_cur_rates()[korvra_cur()] : 1,
	]) . ';', 'before');
});
add_action('wp_head', function () {
	echo '<link rel="preload" href="' . esc_url(get_theme_file_uri('assets/fonts/archivo.woff2')) . '" as="font" type="font/woff2" crossorigin>';
	if (!has_site_icon()) { echo '<link rel="icon" type="image/svg+xml" href="' . esc_url(get_theme_file_uri('assets/img/korvra-icon.svg')) . '">'; }
	echo '<script>document.documentElement.classList.add("js")</script>';
}, 1);

/* ---------- Editable home page content: Appearance > Customize > Korvra ---------- */
function korvra_fields() {
	return [
		'bar' => ['Announcements (one per line)', "Free delivery on orders of \$100 or more\nAny top and bottom together: 15% off both\nSpend \$160 and a steel bottle is on us", 'textarea'],
		'hero_title' => ['Hero heading', "Held in.\nNot held back.", 'textarea'],
		'hero_text' => ['Hero text', 'Gym wear for women, cut around the way you actually move.', 'textarea'],
		'hero_vid' => ['Hero video, wide (MP4)', '', 'video'], 'hero_vid_m' => ['Hero video, phone (MP4)', '', 'video'],
		'hero_img' => ['Hero still, wide (shown while the video loads)', '', 'image'], 'hero_img_m' => ['Hero still, phone', '', 'image'],
		'set_title' => ['Set banner heading', 'Better as a pair. Cheaper too.', 'text'],
		'set_text' => ['Set banner text', 'Tops and bottoms are dyed to match. Take both and each one drops 15%.', 'textarea'],
		'set_top' => ['Set banner: top SKU', 'KV-ROSEBRA', 'text'], 'set_bottom' => ['Set banner: bottom SKU', 'KV-ROSELEG', 'text'],
		'set_img' => ['Set banner image', '', 'image'],
		'power_title' => ['Dark banner heading', 'Add ten pounds. Change nothing else.', 'text'],
		'power_text' => ['Dark banner text', 'The Power Legging uses our firmest knit, so the only thing you think about is the bar.', 'textarea'],
		'power_link' => ['Dark banner link', '/product/power-legging/', 'text'], 'power_img' => ['Dark banner image', '', 'image'],
		'club_title' => ['Popup heading', '10% off your first order', 'text'],
		'club_text' => ['Popup text', 'New drops, restocks and training notes. No daily emails.', 'textarea'],
	];
}
function kv($k) { $f = korvra_fields()[$k]; $v = get_theme_mod("korvra_$k", $f[1]); return '' === $v ? $f[1] : $v; }
function kv_vid($k, $file) { return get_theme_mod("korvra_$k") ?: get_theme_file_uri("assets/img/$file.mp4"); }
function kv_img($k, $file) { return get_theme_mod("korvra_$k") ?: get_theme_file_uri("assets/img/$file.webp"); }
add_action('customize_register', function ($c) {
	$c->add_section('korvra', ['title' => 'Korvra home page', 'priority' => 20]);
	foreach (korvra_fields() as $k => [$l, $d, $t]) {
		$c->add_setting("korvra_$k", ['default' => $d, 'sanitize_callback' => in_array($t, ['image', 'video'], true) ? 'esc_url_raw' : ('textarea' === $t ? 'sanitize_textarea_field' : 'sanitize_text_field')]);
		if ('image' === $t) { $c->add_control(new WP_Customize_Image_Control($c, "korvra_$k", ['label' => $l, 'section' => 'korvra'])); }
		elseif ('video' === $t) { $c->add_control(new WP_Customize_Upload_Control($c, "korvra_$k", ['label' => $l, 'section' => 'korvra', 'mime_type' => 'video'])); }
		else { $c->add_control("korvra_$k", ['label' => $l, 'section' => 'korvra', 'type' => $t]); }
	}
});

/* ---------- Page banners ----------
   A page's featured image, when set, replaces the built-in picture. */
function korvra_banner($title, $text = '', $pic = 'shop', $o = []) {
	$src = $o['src'] ?? get_theme_file_uri("assets/img/b-$pic.webp"); $tag = $o['tag'] ?? 'h1'; ?>
<div class="ban<?php echo empty($o['slim']) ? '' : ' ban--s'; ?>"><picture data-drift><img src="<?php echo esc_url($src); ?>" alt="" width="1920" height="800" fetchpriority="high"<?php echo isset($o['pos']) ? ' style="object-position:' . esc_attr($o['pos']) . '"' : ''; ?>></picture>
<div class="wrap ban__t"><?php echo $o['over'] ?? ''; // phpcs:ignore ?><<?php echo $tag; // phpcs:ignore ?> class="ban__h"><?php echo esc_html($title); ?></<?php echo $tag; // phpcs:ignore ?>><?php if ($text) { echo '<p>' . esc_html($text) . '</p>'; } ?></div></div>
<?php }
function korvra_cats() {
	return ['sports-bras' => ['Sports bras', 'bras', 'Light, medium and high support.'], 'leggings' => ['Leggings', 'leggings', 'High waists that stay where you put them.'], 'tanks' => ['Tanks', 'tanks', 'Room to move, nothing to tug at.'], 'shorts' => ['Shorts', 'shorts', 'For hot rooms and heavy days.'],
		'one-pieces' => ['One-pieces', 'onepieces', 'One layer, start to finish.'], 'layers' => ['Layers', 'layers', 'For the walk there and the walk home.'], 'accessories' => ['Accessories', 'accessories', 'Bottles, mats, bands and bags.'], 'tops' => ['Tops', 'tops', 'Bras, tanks and layers.'], 'bottoms' => ['Bottoms', 'bottoms', 'Leggings and shorts.']];
}
function korvra_cat_img($slug, $file) { $t = get_term_by('slug', $slug, 'product_cat'); $m = $t ? (int) get_term_meta($t->term_id, 'thumbnail_id', true) : 0; return ($m ? wp_get_attachment_image_url($m, 'large') : '') ?: get_theme_file_uri("assets/img/c-$file.webp"); }

/* ---------- Short checkout ---------- */
add_filter('woocommerce_enable_order_notes_field', '__return_false');
add_filter('woocommerce_checkout_fields', function ($f) {
	foreach (['billing', 'shipping'] as $g) {
		unset($f[$g]["{$g}_company"], $f[$g]["{$g}_address_2"]);
		foreach (['city', 'state', 'postcode'] as $k) { if (isset($f[$g]["{$g}_$k"])) { $f[$g]["{$g}_$k"]['class'] = array_merge(array_diff((array) $f[$g]["{$g}_$k"]['class'], ['form-row-wide']), ['k-third']); } }
	}
	if (isset($f['billing']['billing_email'])) { $f['billing']['billing_email']['priority'] = 5; }
	if (isset($f['billing']['billing_phone'])) { $f['billing']['billing_phone']['required'] = false; }
	return $f;
});
add_filter('woocommerce_default_address_fields', function ($f) { $f['address_1']['placeholder'] = 'House number, street and apartment'; return $f; });
add_action('init', function () { remove_action('woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10); });
add_action('woocommerce_checkout_order_review', function () { if (wc_coupons_enabled()) { echo '<details class="k-code"><summary>Add a discount code</summary><div><label class="sr" for="k-code">Discount code</label><input id="k-code" type="text" autocomplete="off" placeholder="Discount code"><button type="button" class="btn btn--line" data-code="' . esc_attr(wp_create_nonce('apply-coupon')) . '">Apply</button></div><p role="status"></p></details>'; } }, 15);
add_filter('gettext', fn($t, $s, $d) => 'woocommerce' === $d && isset(($m = ['Billing details' => 'Where should we send it?', 'Your order' => 'Your bag'])[$s]) && function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url() ? $m[$s] : $t, 10, 3);

/* ---------- Small helpers ---------- */
function korvra_logo() { return preg_replace('/<path fill="[^"]+"/', '<path fill="currentColor"', (string) file_get_contents(get_theme_file_path('assets/img/korvra-wordmark.svg'))); }
function korvra_icon($n) {
	$p = [
		'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 5 5"/>', 'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 21c.6-4 3.6-6.5 7.500-6.500s6.900 2.500 7.500 6.500"/>',
		'bag' => '<path d="M5 8h14l1 13H4L5 8Z"/><path d="M8.500 10.500V7a3.500 3.500 0 0 1 7 0v3.500"/>', 'heart' => '<path d="M12 20.500S3.500 15.600 3.500 9.400A4.600 4.600 0 0 1 12 6.900a4.600 4.600 0 0 1 8.500 2.500c0 6.200-8.500 11.100-8.500 11.100Z"/>',
		'menu' => '<path d="M3 7h18M3 13h18M3 19h12"/>', 'x' => '<path d="m5 5 14 14M19 5 5 19"/>', 'down' => '<path d="m5 9 7 7 7-7"/>', 'left' => '<path d="m15 5-7 7 7 7"/>', 'right' => '<path d="m9 5 7 7-7 7"/>', 'sliders' => '<path d="M3 7h10M19 7h2M3 17h3M12 17h9"/><circle cx="16" cy="7" r="2.500"/><circle cx="9" cy="17" r="2.500"/>',
	];
	return '<svg class="i" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}
function korvra_url($path) { return str_starts_with($path, 'http') ? $path : home_url($path); }
function korvra_cat_url($slug) { $l = get_term_link($slug, 'product_cat'); return is_wp_error($l) ? wc_get_page_permalink('shop') : $l; }
function korvra_by_sku($sku) { $id = wc_get_product_id_by_sku($sku); $p = $id ? wc_get_product($id) : null; return $p && $p->is_visible() ? $p : null; }
function korvra_color($p) {
	$t = wc_get_product_terms($p->get_id(), 'pa_color'); if (!$t) { return ''; }
	return '<span class="c-color"><i style="background:' . esc_attr(sanitize_hex_color(get_term_meta($t[0]->term_id, 'hex', true)) ?: '#ccc') . '"></i>' . esc_html($t[0]->name) . '</span>';
}
/** Badges come from real data only: price, launch date and units sold. */
function korvra_badges($p) {
	$b = [];
	if (!$p->is_in_stock()) { $b[] = ['Sold out', 'mute']; }
	elseif ($p->is_on_sale()) { $r = (float) ($p->is_type('variable') ? $p->get_variation_regular_price('max') : $p->get_regular_price()); $b[] = ['Save ' . wp_strip_all_tags(wc_price($r - (float) $p->get_price(), ['decimals' => 0])), 'hot']; }
	if ($p->get_total_sales() >= 25) { $b[] = ['Best seller', 'ink']; }
	$h = ''; foreach ($b as [$t, $c]) { $h .= '<span class="badge badge--' . $c . '">' . esc_html($t) . '</span>'; }
	return $h ? '<div class="badges">' . $h . '</div>' : '';
}
function korvra_heart($id) {
	$on = is_user_logged_in() && function_exists('korvra_wishlist') && in_array($id, korvra_wishlist(), true);
	return '<button type="button" class="heart" data-wish="' . (int) $id . '" aria-pressed="' . ($on ? 'true' : 'false') . '" aria-label="Save ' . esc_attr(get_the_title($id)) . '">' . korvra_icon('heart') . '</button>';
}
function korvra_loop($products, $class = 'products') {
	global $post, $product; $keep = [$post, $product];
	echo '<ul class="' . esc_attr($class) . '">';
	foreach ($products as $p) { $post = get_post($p->get_id()); setup_postdata($post); $product = $p; wc_get_template_part('content', 'product'); }
	echo '</ul>'; [$post, $product] = $keep; if ($post) { setup_postdata($post); }
}
add_filter('woocommerce_product_loop_start', fn() => '<ul class="products">');

/* ---------- WooCommerce wiring ---------- */
add_filter('loop_shop_per_page', fn() => 24);
add_filter('woocommerce_show_page_title', '__return_false');
remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
remove_action('woocommerce_cart_collaterals', 'woocommerce_cross_sell_display');
remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
add_action('woocommerce_before_cart', function () { if (function_exists('korvra_progress_html')) { echo korvra_progress_html(); } }, 20); // phpcs:ignore
add_action('woocommerce_after_cart', function () {
	if (!function_exists('korvra_suggestions')) { return; }
	$s = korvra_suggestions(4); if ($s) { echo '<section class="cart-more"><h2>Goes with your bag</h2>'; korvra_loop($s); echo '</section>'; }
});
add_filter('woocommerce_catalog_orderby', fn($o) => array_intersect_key(['menu_order' => 'Featured', 'date' => 'Newest', 'price' => 'Price, low to high', 'price-desc' => 'Price, high to low'], $o + ['menu_order' => 1]));
add_filter('body_class', function ($c) { $c = array_diff($c, ['search']); /* .search is the search panel */ if (is_front_page()) { $c[] = 'is-home'; } if (function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url()) { $c[] = 'is-pay'; } return $c; });
add_filter('woocommerce_get_price_html', fn($h, $p) => $p->is_type('variable') && !$p->is_on_sale() && $p->get_variation_price('min') === $p->get_variation_price('max') ? wc_price(wc_get_price_to_display($p, ['price' => $p->get_variation_price('min')])) : ($p->is_type('variable') && $p->is_on_sale() ? wc_format_sale_price(wc_price($p->get_variation_regular_price('max')), wc_price($p->get_variation_price('min'))) : $h), 10, 2);
add_filter('excerpt_length', fn() => 22);
/** Shop filters offered beside the ones WooCommerce reads from the address itself. */
add_action('woocommerce_product_query', function ($q) {
	$t = sanitize_title(wp_unslash($_GET['for'] ?? '')); // phpcs:ignore
	if ($t) { $x = (array) $q->get('tax_query'); $x[] = ['taxonomy' => 'product_tag', 'field' => 'slug', 'terms' => $t]; $q->set('tax_query', $x); }
	$sz = array_filter(array_map('sanitize_title', explode(',', wp_unslash($_GET['filter_size'] ?? '')))); // phpcs:ignore
	$only = null;
	if ($sz) { // Show a product only if one of the chosen sizes is actually in stock.
		global $wpdb; $in = implode(',', array_fill(0, count($sz), '%s'));
		$only = array_map('intval', $wpdb->get_col($wpdb->prepare("SELECT DISTINCT p.post_parent FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} s ON s.post_id=p.ID AND s.meta_key='attribute_pa_size' AND s.meta_value IN ($in) JOIN {$wpdb->postmeta} t ON t.post_id=p.ID AND t.meta_key='_stock_status' AND t.meta_value<>'outofstock' WHERE p.post_type='product_variation' AND p.post_status='publish'", $sz))); // phpcs:ignore
	}
	if (!empty($_GET['sale'])) { $only = null === $only ? wc_get_product_ids_on_sale() : array_intersect($only, wc_get_product_ids_on_sale()); } // phpcs:ignore
	if (null !== $only) { $q->set('post__in', array_merge([0], $only)); }
});
function korvra_activities() { return ['lift' => 'Lifting', 'run' => 'Running', 'class' => 'Classes', 'stretch' => 'Yoga and stretch']; }
function korvra_menu($loc, $items) {
	if (has_nav_menu($loc)) { wp_nav_menu(['theme_location' => $loc, 'container' => false, 'depth' => 1, 'items_wrap' => '<ul>%3$s</ul>']); return; }
	echo '<ul>'; foreach ($items as $l => $u) { echo '<li><a href="' . esc_url(korvra_url($u)) . '">' . esc_html($l) . '</a></li>'; } echo '</ul>';
}
