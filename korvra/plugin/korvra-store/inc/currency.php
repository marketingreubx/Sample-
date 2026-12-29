<?php
if (!defined('ABSPATH')) { exit; }
/**
 * Currency switcher. Shoppers browse in their own currency; the store keeps, checks and charges
 * everything in its base currency, so discounts, gifts, points and reports are never affected.
 * Rates: European Central Bank daily reference rates, or a fixed rate typed in Korvra settings.
 */

/** Currencies offered, from Korvra settings: "GBP, EUR" or "NGN=1500" for a fixed rate. Returns code => fixed rate or 0. */
function korvra_cur_offered() {
	$out = [];
	foreach (preg_split('/[\s,]+/', strtoupper((string) get_option('korvra_currencies', 'GBP, EUR, CAD, AUD')), -1, PREG_SPLIT_NO_EMPTY) as $x) {
		if (preg_match('/^([A-Z]{3})(?:=(\d+(?:\.\d+)?))?$/', $x, $m)) { $out[$m[1]] = (float) ($m[2] ?? 0); }
	}
	return $out;
}

/** Code => units per 1 of the base currency. A currency without a known rate is left out, never guessed. */
function korvra_cur_rates() {
	static $r = null; if (null !== $r) { return $r; }
	$base = get_option('woocommerce_currency', 'USD'); $ecb = (array) (get_option('korvra_rates')['rates'] ?? []); $r = [$base => 1.0];
	foreach (korvra_cur_offered() as $c => $fixed) {
		if ($c === $base) { continue; }
		if ($fixed > 0) { $r[$c] = $fixed; } elseif (!empty($ecb[$c]) && !empty($ecb[$base])) { $r[$c] = $ecb[$c] / $ecb[$base]; }
	}
	return $r;
}

/** Fetch today's reference rates. Keeps the last good ones if the bank cannot be reached. */
function korvra_cur_fetch() {
	$res = wp_remote_get('https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml', ['timeout' => 12, 'user-agent' => 'Mozilla/5.0 (compatible; currency-rates)']);
	if (is_wp_error($res) || 200 !== wp_remote_retrieve_response_code($res)) { return false; }
	$b = wp_remote_retrieve_body($res); $r = ['EUR' => 1.0];
	if (preg_match_all('/currency=[\'"]([A-Z]{3})[\'"]\s+rate=[\'"]([\d.]+)[\'"]/', $b, $m, PREG_SET_ORDER)) { foreach ($m as $x) { if ((float) $x[2] > 0) { $r[$x[1]] = (float) $x[2]; } } }
	if (count($r) < 5) { return false; }
	preg_match('/time=[\'"]([\d-]+)[\'"]/', $b, $d);
	return update_option('korvra_rates', ['date' => $d[1] ?? '', 'checked' => time(), 'rates' => $r]);
}
add_action('korvra_rates_daily', 'korvra_cur_fetch');
add_action('init', function () { if (!wp_next_scheduled('korvra_rates_daily')) { wp_schedule_event(time() + 60, 'daily', 'korvra_rates_daily'); } });

/** The shopper's chosen currency. */
function korvra_cur() {
	$c = sanitize_text_field(wp_unslash($_COOKIE['korvra_cur'] ?? '')); $r = korvra_cur_rates();
	return isset($r[$c]) ? $c : (string) array_key_first($r);
}
function korvra_cur_symbol($c) {
	return ['USD' => '$', 'CAD' => 'CA$', 'AUD' => 'A$', 'NZD' => 'NZ$'][$c] ?? html_entity_decode(get_woocommerce_currency_symbol($c));
}
/** Convert and format, e.g. 72 => "£56.90". Whole-number amounts are rounded up so a threshold is never understated. */
function korvra_cur_text($usd, $dec = 2, $c = null) {
	$c = $c ?: korvra_cur(); $v = (float) $usd * korvra_cur_rates()[$c];
	if (!$dec) { $v = ceil(round($v, 2)); }
	return korvra_cur_symbol($c) . number_format($v, $dec, '.', ',');
}

/** Choosing a currency: ?currency=GBP saves it and returns to the same page. */
add_action('template_redirect', function () {
	if (isset($_GET['currency'])) { // phpcs:ignore
		$c = strtoupper(sanitize_text_field(wp_unslash($_GET['currency']))); // phpcs:ignore
		if (isset(korvra_cur_rates()[$c])) { setcookie('korvra_cur', $c, ['expires' => time() + YEAR_IN_SECONDS, 'path' => '/', 'secure' => is_ssl(), 'samesite' => 'Lax']); }
		nocache_headers(); wp_safe_redirect(remove_query_arg('currency')); exit;
	}
	if (korvra_cur_on()) { if (!defined('DONOTCACHEPAGE')) { define('DONOTCACHEPAGE', true); } nocache_headers(); }
}, 1);

/** Convert here? Not for staff, checkout, emails, admin or anything that belongs to a placed order. */
function korvra_cur_on() {
	if (is_admin() || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST) || (defined('WP_CLI') && WP_CLI)) { return false; }
	if (!did_action('wp') && !wp_doing_ajax()) { return false; }
	if (is_checkout() || is_page('staff')) { return false; }
	return korvra_cur() !== get_option('woocommerce_currency', 'USD');
}

add_filter('wc_price', function ($html, $price, $args, $raw) {
	if (!empty($args['currency']) || !korvra_cur_on()) { return $html; } // orders pass their own currency
	$v = (float) $raw;
	return '<span class="woocommerce-Price-amount amount"><bdi>' . ($v < 0 ? '-' : '') . esc_html(korvra_cur_text(abs($v), (int) $args['decimals'])) . '</bdi></span>';
}, 10, 4);

/** "$100" written in announcements and help pages follows the shopper's currency too. */
function korvra_cur_in_text($t) {
	return korvra_cur_on() ? preg_replace_callback('/(?<![\w])\$(\d+(?:\.\d{1,2})?)(?![\d])/', fn($m) => korvra_cur_text((float) $m[1], strpos($m[1], '.') ? 2 : 0), $t) : $t;
}
add_filter('the_content', fn($c) => is_page(['faq', 'shipping-returns']) ? korvra_cur_in_text($c) : $c, 20);

/** Say plainly what will be charged. */
function korvra_cur_note() {
	return korvra_cur_on() ? '<p class="k-cur-note">Prices in ' . esc_html(korvra_cur()) . ' are a guide. You pay in ' . esc_html(get_woocommerce_currency()) . ' at checkout.</p>' : '';
}
add_action('woocommerce_proceed_to_checkout', function () { echo korvra_cur_note(); }, 5); // phpcs:ignore
add_action('woocommerce_review_order_after_order_total', function () {
	$c = korvra_cur(); $base = get_woocommerce_currency(); if ($c === $base) { return; }
	printf('<tr class="k-cur-row"><td colspan="2">You pay in %s. That is about %s.</td></tr>', esc_html($base), esc_html(korvra_cur_text(WC()->cart->get_total('edit'), 2, $c)));
});

/** The switcher. Works without JavaScript. */
function korvra_cur_switch() {
	$r = korvra_cur_rates(); if (count($r) < 2) { return ''; }
	$on = korvra_cur(); $names = ['USD' => 'US dollar'] + get_woocommerce_currencies(); $h = '';
	foreach ($r as $c => $x) { $h .= sprintf('<li><a rel="nofollow" href="%s"%s><b>%s</b> %s</a></li>', esc_url(add_query_arg('currency', $c)), $c === $on ? ' aria-current="true"' : '', esc_html($c), esc_html(html_entity_decode($names[$c] ?? $c))); }
	return '<details class="cur"><summary aria-label="Currency: ' . esc_attr($on) . '">' . esc_html($on) . (function_exists('korvra_icon') ? korvra_icon('down') : '') . '</summary><ul>' . $h . '</ul></details>';
}
