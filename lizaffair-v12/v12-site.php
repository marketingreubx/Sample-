<?php
/* Lizaffair v12 — site polish, transformations slider, Instagram card, simple mobile footer */
if (!defined('ABSPATH')) exit;
define('LIZ12_VER', '12.1.0');

add_action('wp_enqueue_scripts', function () {
	wp_enqueue_style('liz12', LIZB_URL . 'assets/v12-site.css', [], LIZ12_VER);
	if (is_front_page()) wp_enqueue_script('liz12-tr', LIZB_URL . 'assets/v12-tr.js', [], LIZ12_VER, true);
}, 95);

add_action('template_redirect', function () {
	if (is_admin() || wp_doing_ajax() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST)) return;
	ob_start('liz12_ob');
}, 1);

function liz12_ob($h) {
	if (!is_string($h) || stripos($h, '<html') === false) return $h;
	if (strpos($h, 'class="footPanel"') !== false && strpos($h, 'class="lzMF"') === false) {
		$h = preg_replace_callback('#<div class="footPanel"[^>]*>#', function ($m) { return $m[0] . liz12_mfoot(); }, $h, 1);
	}
	if (is_front_page() && strpos($h, 'id="lzTr"') === false) {
		$p = strpos($h, '<div id="faq"');
		if ($p !== false) $h = substr_replace($h, liz12_tr(), $p, 0);
	}
	return $h;
}

function liz12_ico($n) {
	$p = [
		'ig' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/>',
		'fb' => '<path d="M15 3h-2.5A3.5 3.5 0 0 0 9 6.5V9H7v3.5h2V21h3.5v-8.5H15l.5-3.5h-3V7a1 1 0 0 1 1-1H15z"/>',
		'tt' => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 2.5 2.5 4.5 5 5"/>',
		'in' => '<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 10v7M8 7v.01M12 17v-4a2 2 0 0 1 4 0v4M12 10v7"/>',
		'play' => '<path d="M7 4v16l13-8z" fill="currentColor" stroke="none"/>',
		'cmp' => '<path d="M9 6l-6 6 6 6M15 6l6 6-6 6"/>',
	];
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[$n] . '</svg>';
}

function liz12_mfoot() {
	$u = function ($p) { return esc_url(home_url($p)); };
	return '<div class="lzMF"><img src="' . esc_url(content_url('uploads/lizaffair-grey-gold-logo.png')) . '" alt="Lizaffair Beauty Spa" width="150" height="46" loading="lazy">'
		. '<p>Luxury beauty spa in Jabi &amp; Gwarinpa, Abuja.</p>'
		. '<nav class="lzMF-l" aria-label="Footer"><a class="on" href="' . $u('/book/') . '">Book now</a><a href="' . $u('/gift-cards/') . '">Gift cards</a><a href="' . $u('/faqs/') . '">FAQs</a><a href="' . $u('/contact/') . '">Contact</a></nav>'
		. '<div class="lzMF-s"><a href="https://www.instagram.com/lizaffairbeautyspa/" target="_blank" rel="noopener" aria-label="Instagram">' . liz12_ico('ig') . '</a><a href="https://web.facebook.com/Lizaffairbeautyspa" target="_blank" rel="noopener" aria-label="Facebook">' . liz12_ico('fb') . '</a><a href="https://www.tiktok.com/@lizaffairspa" target="_blank" rel="noopener" aria-label="TikTok">' . liz12_ico('tt') . '</a><a href="https://www.linkedin.com/company/lizaffairspa" target="_blank" rel="noopener" aria-label="LinkedIn">' . liz12_ico('in') . '</a></div>'
		. '<a class="lzMF-p" href="tel:+2348072326127">+234 807 232 6127</a>'
		. '<small>&copy; ' . date('Y') . ' Lizaffair Beauty Spa &middot; Abuja</small></div>';
}

function liz12_tr() {
	$b = content_url('uploads/lizaffair-tr/');
	$items = [
		[1, 'Acne &amp; dark spots', 'After the first session'],
		[2, 'Acne marks &amp; uneven tone', 'Before and after treatment'],
		[3, 'Breakouts &amp; texture', 'Before and after treatment'],
	];
	$cards = '';
	foreach ($items as $it) {
		$cards .= '<figure class="lzTr-card"><div class="lzCmp" style="--p:50%"><img src="' . esc_url($b . 'tr' . $it[0] . '-after.webp') . '" alt="After: ' . esc_attr(wp_strip_all_tags(html_entity_decode($it[1]))) . '" width="420" height="461" loading="lazy" decoding="async">'
			. '<img class="b" src="' . esc_url($b . 'tr' . $it[0] . '-before.webp') . '" alt="Before" width="420" height="461" loading="lazy" decoding="async">'
			. '<span class="lzCmp-h"></span><button type="button" class="lzCmp-k" role="slider" aria-label="Compare before and after" aria-valuemin="0" aria-valuemax="100" aria-valuenow="50">' . liz12_ico('cmp') . '</button>'
			. '<span class="lzCmp-t l">BEFORE</span><span class="lzCmp-t r">AFTER</span></div>'
			. '<figcaption><b>' . $it[1] . '</b><span>' . $it[2] . ' &middot; drag to compare</span></figcaption></figure>';
	}
	$posts = [
		['https://www.instagram.com/reel/DPteNZDiCVT/', $b . 'tr1-after.webp', 'play'],
		['https://www.instagram.com/p/DUP9YyQDbxt/', $b . 'tr2-after.webp', ''],
		['https://www.instagram.com/reel/DC1zprRuIfa/', $b . 'tr3-after.webp', 'play'],
	];
	$tiles = '';
	foreach ($posts as $p) $tiles .= '<a href="' . esc_url($p[0]) . '" target="_blank" rel="noopener" style="background-image:url(' . esc_url($p[1]) . ')" aria-label="View on Instagram">' . ($p[2] ? '<i>' . liz12_ico('play') . '</i>' : '') . '</a>';
	$ig = 'https://www.instagram.com/lizaffairbeautyspa/';
	return '<section id="lzTr" class="lzTr" aria-labelledby="lzTrH"><div class="lzTr-in">'
		. '<p class="lzTr-ey">REAL CLIENTS &middot; REAL RESULTS</p><h2 id="lzTrH">Skin transformations</h2>'
		. '<p class="lzTr-sub">Drag the handle on each photo to see the difference our facials and peels make.</p>'
		. '<div class="lzTr-track">' . $cards . '</div>'
		. '<div class="lzTr-nav"><button type="button" data-tr-prev aria-label="Previous">&#8249;</button><div class="lzTr-dots"></div><button type="button" data-tr-next aria-label="Next">&#8250;</button></div>'
		. '<div class="lzIg"><div class="lzIg-h"><a class="lzIg-av" href="' . $ig . '" target="_blank" rel="noopener" aria-label="Instagram profile"><span><img src="' . esc_url(content_url('uploads/2026/07/Lizaffair-White-and-Gold-Logo.png')) . '" alt="" width="44" height="20" loading="lazy"></span></a>'
		. '<div class="lzIg-n"><b>lizaffairbeautyspa</b><span>Lizaffair Beauty Spa &middot; Abuja</span></div></div>'
		. '<a class="lzIg-btn" href="' . $ig . '" target="_blank" rel="noopener">' . liz12_ico('ig') . 'Follow on Instagram</a>'
		. '<div class="lzIg-g">' . $tiles . '</div></div>'
		. '</div></section>';
}
require __DIR__ . '/v12-staff.php';
