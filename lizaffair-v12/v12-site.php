<?php
/* Lizaffair v12 — site polish, transformations slider, Instagram card, simple mobile footer */
if (!defined('ABSPATH')) exit;
define('LIZ12_VER', '12.3.0');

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
		'reel' => '<rect x="3" y="3" width="18" height="18" rx="5"/><path d="M3 8h18M8 3l3 5M14 3l3 5"/><path d="M10 11.5v5l4.5-2.5z" fill="currentColor"/>',
		'multi' => '<rect x="7" y="7" width="14" height="14" rx="3" fill="currentColor" stroke="none"/><path d="M4 16V6a2 2 0 0 1 2-2h10"/>',
		'wa' => '<path d="M3.5 20.5l1.3-4.2A8.5 8.5 0 1 1 8 19.4z"/><path d="M9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.6-2-1-1 1c-1-.5-2.4-1.9-2.9-2.9l1-1-1-2z" fill="currentColor" stroke="none"/>',
		'cmp' => '<path d="M9 6l-6 6 6 6M15 6l6 6-6 6"/>',
	];
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[$n] . '</svg>';
}

function liz12_iglogo() {
	return '<svg class="lzIg-logo" viewBox="0 0 24 24" aria-hidden="true"><defs><radialGradient id="lzIgG" cx="30%" cy="107%" r="150%"><stop offset="0" stop-color="#fdf497"/><stop offset=".05" stop-color="#fdf497"/><stop offset=".45" stop-color="#fd5949"/><stop offset=".6" stop-color="#d6249f"/><stop offset=".9" stop-color="#285AEB"/></radialGradient></defs><rect width="24" height="24" rx="6.5" fill="url(#lzIgG)"/><rect x="5" y="5" width="14" height="14" rx="4.2" fill="none" stroke="#fff" stroke-width="1.8"/><circle cx="12" cy="12" r="3.3" fill="none" stroke="#fff" stroke-width="1.8"/><circle cx="16.3" cy="7.7" r="1.05" fill="#fff"/></svg>';
}

function liz12_mfoot() {
	$u = function ($p) { return esc_url(home_url($p)); };
	$cols = ['Spa' => [['Book now', '/book/'], ['Treatments', '/services/'], ['Gift cards', '/gift-cards/']], 'Help' => [['FAQs', '/faqs/'], ['Contact', '/contact/'], ['My account', '/my-account/']], 'About' => [['Our story', '/about/'], ['Locations', '/locations/'], ['Blog', '/blog/']]];
	$c = '';
	foreach ($cols as $h => $ls) { $c .= '<div><h4>' . $h . '</h4>'; foreach ($ls as $l) $c .= '<a href="' . $u($l[1]) . '">' . $l[0] . '</a>'; $c .= '</div>'; }
	return '<div class="lzMF"><img class="lzMF-logo" src="' . esc_url(content_url('uploads/lizaffair-grey-gold-logo.png')) . '" alt="Lizaffair Beauty Spa" width="170" height="52" loading="lazy">'
		. '<div class="lzMF-s"><a href="https://www.instagram.com/lizaffairbeautyspa/" target="_blank" rel="noopener" aria-label="Instagram">' . liz12_ico('ig') . '</a><a href="https://wa.me/2348072326127" target="_blank" rel="noopener" aria-label="WhatsApp">' . liz12_ico('wa') . '</a><a href="https://www.tiktok.com/@lizaffairspa" target="_blank" rel="noopener" aria-label="TikTok">' . liz12_ico('tt') . '</a><a href="https://web.facebook.com/Lizaffairbeautyspa" target="_blank" rel="noopener" aria-label="Facebook">' . liz12_ico('fb') . '</a></div>'
		. '<nav class="lzMF-c" aria-label="Footer">' . $c . '</nav>'
		. '<small>&copy; ' . date('Y') . ' Lizaffair Beauty Spa</small></div>';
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
	$ig = 'https://www.instagram.com/lizaffairbeautyspa/';
	$g = content_url('uploads/lizaffair-ig/');
	$posts = [['DPteNZDiCVT', 'reel', 1], ['DghPE4sIsa8', 'p', 1], ['DgZkjE9gB6M', 'p', 2], ['DC1zprRuIfa', 'reel', 1], ['DgcAlv5ghtN', 'p', 1], ['DgS3IQqAbwz', 'p', 1]];
	$tiles = '';
	foreach ($posts as $p) $tiles .= '<a href="https://www.instagram.com/' . $p[1] . '/' . $p[0] . '/" target="_blank" rel="noopener" aria-label="View post on Instagram"><img src="' . esc_url($g . $p[0] . '.jpg') . '" alt="" loading="lazy" decoding="async" width="300" height="300">' . ($p[2] === 1 ? '<i>' . liz12_ico('reel') . '</i>' : '<i>' . liz12_ico('multi') . '</i>') . '</a>';
	return '<section id="lzTr" class="lzTr" aria-labelledby="lzTrH"><div class="lzTr-in">'
		. '<p class="lzTr-ey">REAL CLIENTS &middot; REAL RESULTS</p><h2 id="lzTrH">Skin transformations</h2>'
		. '<p class="lzTr-sub">Drag the round handle on each photo to see the difference our facials and peels make.</p>'
		. '<div class="lzTr-track">' . $cards . '</div>'
		. '<div class="lzTr-nav"><button type="button" data-tr-prev aria-label="Previous">&#8249;</button><div class="lzTr-dots"></div><button type="button" data-tr-next aria-label="Next">&#8250;</button></div>'
		. '<div class="lzIg"><div class="lzIg-h"><a class="lzIg-av" href="' . $ig . '" target="_blank" rel="noopener" aria-label="Instagram profile"><span><img src="' . esc_url($g . 'avatar.jpg') . '" alt="Lizaffair Beauty Spa on Instagram" width="64" height="64" loading="lazy"></span></a>'
		. '<div class="lzIg-n"><b>lizaffairbeautyspa</b><span>Professional Beauty Spa, Abuja</span><div class="lzIg-st"><span><b>773</b> posts</span><span><b>18.7K</b> followers</span></div></div>' . liz12_iglogo() . '</div>'
		. '<a class="lzIg-btn" href="' . $ig . '" target="_blank" rel="noopener">Follow</a>'
		. '<div class="lzIg-g">' . $tiles . '</div></div>'
		. '</div></section>';
}
require __DIR__ . '/v12-staff.php';
