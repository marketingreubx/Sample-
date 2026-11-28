<?php
/**
 * Plugin Name: IR Website Audit
 * Description: Free website audit lead magnet. [ir_site_audit] on /website-audit/ checks any site for speed, mobile, SEO, broken links, security and booking/sales gaps; [ir_site_fix] on /website-fix/?r=ID turns the report into a tailored web design offer with WhatsApp buttons. Leads go to the Leads table (source: website-audit). Optional Google PageSpeed key: option ir_audit_psi_key.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const IR_SA_WA = '2348104699214';

function ir_sa_ua() { return 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36'; }
function ir_sa_fix_url( $id ) { return home_url( '/website-fix/?r=' . rawurlencode( $id ) ); }
function ir_sa_audit_url( $id = '' ) { return home_url( '/website-audit/' . ( $id ? '?r=' . rawurlencode( $id ) : '' ) ); }
function ir_sa_get( $id ) { $id = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $id ) ); return $id ? get_transient( 'ir_sa_r_' . $id ) : false; }

/* ------------------------------------------------------------------ */
/* Fixes I offer, keyed by service                                     */
/* ------------------------------------------------------------------ */
function ir_sa_services() {
	return [
		'speed'    => [ 'Make it fast', 'Speed rebuild: compressed WebP images, caching, lazy loading and clean code.', 'Loads in about 2 seconds on a phone, so visitors stay.' ],
		'booking'  => [ 'Bookings on autopilot', 'Online booking plus WhatsApp click-to-chat on every page.', 'Visitors book or message you in one tap, day or night.' ],
		'broken'   => [ 'Nothing broken', 'Every broken link, image and button found and fixed before launch.', 'Every click works, so no client gets stuck.' ],
		'seo'      => [ 'Get found on Google', 'Titles, descriptions, schema, sitemap and submission to Google Search Console.', 'Google understands your business and shows it to people searching.' ],
		'mobile'   => [ 'Perfect on every phone', 'Mobile-first design, tested on iPhone and Android.', 'Easy to read and tap, wherever your clients are.' ],
		'security' => [ 'Secure and trusted', 'Free SSL, secure redirects, security headers and safe hosting, all included.', 'The padlock shows, browsers trust you, and so do clients.' ],
		'payment'  => [ 'Get paid online', 'Paystack payments for deposits, packages or a full online store.', 'Money comes in before the appointment, with fewer no-shows.' ],
		'tracking' => [ 'Know what works', 'Google Analytics and Meta Pixel set up and tested.', 'See where clients come from and retarget visitors with ads.' ],
		'trust'    => [ 'Look premium', 'A fresh, modern design with reviews, proof and up-to-date details.', 'Clients see a brand worth paying for.' ],
		'content'  => [ 'Words that sell', 'Clear, persuasive copy written for every page.', 'Visitors understand your offer and take action.' ],
	];
}
function ir_sa_plans() {
	return [
		'launch'  => [ 'Launch', '$500', '₦200,000', 'A fast, professional site up to 5 pages, with 1 year of domain, hosting and maintenance.' ],
		'growth'  => [ 'Growth', '$800', '₦300,000', 'The full client-ready site up to 10 pages with booking, payments and copy, plus 2 years of domain, hosting and maintenance.' ],
		'premium' => [ 'Premium', '$2,500', '₦800,000', 'A large business site or full WooCommerce store, plus 3 years of domain, hosting and maintenance with priority support.' ],
	];
}

/* ------------------------------------------------------------------ */
/* Network helpers                                                     */
/* ------------------------------------------------------------------ */
function ir_sa_norm( $u ) {
	$u = trim( (string) $u );
	if ( $u === '' ) { return ''; }
	if ( ! preg_match( '#^https?://#i', $u ) ) { $u = 'https://' . ltrim( $u, '/' ); }
	$p = wp_parse_url( $u );
	$h = strtolower( (string) ( $p['host'] ?? '' ) );
	if ( ! $h || strpos( $h, '.' ) === false || ! ir_sa_host_ok( $h ) ) { return ''; }
	return strtolower( $p['scheme'] ?? 'https' ) . '://' . $h . ( isset( $p['port'] ) ? ':' . (int) $p['port'] : '' ) . ( $p['path'] ?? '/' ) . ( isset( $p['query'] ) ? '?' . $p['query'] : '' );
}
function ir_sa_host_ok( $h ) {
	static $c = [];
	$h = strtolower( (string) $h );
	if ( isset( $c[ $h ] ) ) { return $c[ $h ]; }
	if ( ! $h || filter_var( $h, FILTER_VALIDATE_IP ) || preg_match( '/(^|\.)(localhost|local|internal|lan|home|test|invalid)$/', $h ) ) { return $c[ $h ] = false; }
	$ip = function_exists( 'gethostbyname' ) ? gethostbyname( $h ) : $h;
	if ( $ip === $h ) { return $c[ $h ] = true; }
	return $c[ $h ] = (bool) filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
}
function ir_sa_abs( $base, $u ) {
	$u = trim( html_entity_decode( (string) $u, ENT_QUOTES ) );
	if ( $u === '' || preg_match( '#^(data:|blob:|javascript:|mailto:|tel:|sms:|whatsapp:|\#|about:)#i', $u ) ) { return ''; }
	$u = (string) strtok( $u, '#' );
	if ( $u === '' ) { return ''; }
	if ( strpos( $u, '//' ) === 0 ) { return 'https:' . $u; }
	if ( preg_match( '#^https?://#i', $u ) ) { return $u; }
	$p = wp_parse_url( $base );
	$root = ( $p['scheme'] ?? 'https' ) . '://' . ( $p['host'] ?? '' ) . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	if ( $u[0] === '/' ) { return $root . $u; }
	if ( $u[0] === '?' ) { return $root . ( $p['path'] ?? '/' ) . $u; }
	return $root . preg_replace( '#/[^/]*$#', '/', $p['path'] ?? '/' ) . $u;
}
/** Many small requests at once (HEAD, or a tiny ranged GET). */
function ir_sa_multi( $urls, $get = false ) {
	$out = [];
	$urls = array_slice( array_values( array_unique( array_filter( (array) $urls ) ) ), 0, 60 );
	if ( ! $urls ) { return $out; }
	if ( function_exists( '_wp_http_get_object' ) ) { _wp_http_get_object(); }
	$cls = class_exists( '\WpOrg\Requests\Requests' ) ? '\WpOrg\Requests\Requests' : ( class_exists( 'Requests' ) ? 'Requests' : '' );
	if ( ! $cls ) { return $out; }
	$reqs = [];
	foreach ( $urls as $u ) {
		if ( ! ir_sa_host_ok( (string) wp_parse_url( $u, PHP_URL_HOST ) ) ) { continue; }
		$hd = [ 'User-Agent' => ir_sa_ua(), 'Accept' => '*/*' ];
		if ( $get ) { $hd['Range'] = 'bytes=0-1023'; }
		$reqs[ $u ] = [ 'url' => $u, 'type' => $get ? 'GET' : 'HEAD', 'headers' => $hd, 'data' => [], 'options' => [ 'timeout' => 9, 'connect_timeout' => 6, 'follow_redirects' => true, 'redirects' => 5 ] ];
	}
	if ( ! $reqs ) { return $out; }
	try { $res = $cls::request_multiple( $reqs, [ 'timeout' => 9, 'connect_timeout' => 6 ] ); } catch ( Throwable $e ) { return $out; }
	foreach ( (array) $res as $u => $r ) {
		if ( is_object( $r ) && isset( $r->status_code ) ) {
			$len = isset( $r->headers['content-length'] ) ? (int) $r->headers['content-length'] : 0;
			if ( isset( $r->headers['content-range'] ) && preg_match( '#/(\d+)#', (string) $r->headers['content-range'], $m ) ) { $len = (int) $m[1]; }
			$out[ $u ] = [ 'code' => (int) $r->status_code, 'len' => $len, 'type' => strtolower( (string) ( $r->headers['content-type'] ?? '' ) ), 'cc' => strtolower( (string) ( $r->headers['cache-control'] ?? '' ) ), 'exp' => (string) ( $r->headers['expires'] ?? '' ) ];
		} else {
			$out[ $u ] = [ 'code' => 0, 'len' => 0, 'type' => '', 'cc' => '', 'exp' => '', 'err' => is_object( $r ) && method_exists( $r, 'getMessage' ) ? $r->getMessage() : 'failed' ];
		}
	}
	return $out;
}
/** One careful re-check, so a busy server is not reported as broken. -2 = the site does not exist. */
function ir_sa_confirm( $u ) {
	usleep( 250000 );
	$r = wp_safe_remote_get( $u, [ 'timeout' => 12, 'redirection' => 5, 'user-agent' => ir_sa_ua(), 'limit_response_size' => 8192 ] );
	if ( is_wp_error( $r ) ) { return preg_match( '/resolve|could not resolve host/i', $r->get_error_message() ) ? -2 : 0; }
	return (int) wp_remote_retrieve_response_code( $r );
}
function ir_sa_kb( $b ) { return $b >= 1048576 ? round( $b / 1048576, 1 ) . ' MB' : max( 1, round( $b / 1024 ) ) . ' KB'; }
function ir_sa_short( $u ) { $u = preg_replace( '#^https?://(www\.)?#', '', (string) $u ); return mb_strlen( $u ) > 70 ? mb_substr( $u, 0, 67 ) . '...' : $u; }

/* ------------------------------------------------------------------ */
/* The audit                                                           */
/* ------------------------------------------------------------------ */
function ir_sa_scan( $url ) {
	@set_time_limit( 120 );
	$issues = []; $pass = [];
	$add = function ( $cat, $sev, $title, $why, $fix, $svc, $detail = [] ) use ( &$issues ) {
		$issues[] = [ 'cat' => $cat, 'sev' => $sev, 'title' => $title, 'why' => $why, 'fix' => $fix, 'svc' => $svc, 'detail' => array_values( array_slice( (array) $detail, 0, 8 ) ) ];
	};
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$rep  = [ 'id' => strtolower( wp_generate_password( 10, false ) ), 'url' => $url, 'host' => preg_replace( '/^www\./', '', $host ), 'time' => time(), 'platform' => 'Custom', 'ecom' => false, 'metrics' => [], 'psi' => null ];

	$args = [ 'timeout' => 25, 'redirection' => 6, 'user-agent' => ir_sa_ua(), 'limit_response_size' => 4 * MB_IN_BYTES, 'headers' => [ 'Accept' => 'text/html,application/xhtml+xml', 'Accept-Language' => 'en-US,en;q=0.9' ] ];
	$t0 = microtime( true );
	$r  = wp_safe_remote_get( $url, $args );
	$ms = (int) round( ( microtime( true ) - $t0 ) * 1000 );
	$ssl_bad = false;
	if ( is_wp_error( $r ) && preg_match( '/ssl|certificate|tls/i', $r->get_error_message() ) ) {
		$r2 = wp_safe_remote_get( $url, $args + [ 'sslverify' => false ] );
		if ( ! is_wp_error( $r2 ) ) { $r = $r2; $ssl_bad = true; }
	}
	if ( is_wp_error( $r ) && strpos( $url, 'https://' ) === 0 ) {
		$alt = 'http://' . substr( $url, 8 );
		$r2  = wp_safe_remote_get( $alt, $args );
		if ( ! is_wp_error( $r2 ) ) { $r = $r2; $url = $alt; }
	}
	$code = is_wp_error( $r ) ? 0 : (int) wp_remote_retrieve_response_code( $r );
	if ( is_wp_error( $r ) || $code >= 400 || trim( (string) wp_remote_retrieve_body( $r ) ) === '' ) {
		$add( 'health', 'critical', 'Your website did not open', 'When we tried to visit your site ' . ( $code ? 'it answered with error ' . $code : 'it did not respond' ) . '. Anyone who clicks your link right now sees an error, so every visitor is lost.', 'Check your hosting and domain renewal first. If the site is old or keeps going down, a rebuild on reliable hosting fixes it for good.', 'broken' );
		$rep['metrics'] = [ 'load' => $ms, 'weight' => 0, 'requests' => 0, 'broken' => 1, 'links' => 0, 'imgs' => 0 ];
		$rep['down'] = true;
		return ir_sa_finish( $rep, $issues, [] );
	}
	$resp = $r['http_response'] ?? null;
	if ( is_object( $resp ) && method_exists( $resp, 'get_response_object' ) && ! empty( $resp->get_response_object()->url ) ) { $url = (string) $resp->get_response_object()->url; }
	$rep['url'] = $url;
	$html  = (string) wp_remote_retrieve_body( $r );
	$low   = strtolower( $html );
	$hdr   = wp_remote_retrieve_headers( $r );
	$https = strpos( $url, 'https://' ) === 0;

	/* Platform and shop */
	foreach ( [ 'WordPress' => '/wp-content|wp-includes/', 'Shopify' => '/cdn\.shopify|shopify\.com/', 'Wix' => '/wixstatic|wix\.com|_wix/', 'Squarespace' => '/squarespace/', 'Webflow' => '/webflow/', 'GoDaddy Builder' => '/img1\.wsimg\.com/', 'Framer' => '/framer(usercontent)?\.com/', 'Blogger' => '/blogger\.com|blogspot/' ] as $pl => $re ) { if ( preg_match( $re, $low ) ) { $rep['platform'] = $pl; break; } }
	$rep['ecom'] = (bool) preg_match( '/cdn\.shopify|add[-_]to[-_]cart|data-product_id|woocommerce-loop-product|wc-block-grid__product|class="[^"]*\bproducts\b[^"]*columns|"@type"\s*:\s*"product"/', $low );

	/* DOM */
	libxml_use_internal_errors( true );
	$dom = new DOMDocument();
	$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR );
	libxml_clear_errors();
	$xp = new DOMXPath( $dom );
	$q  = function ( $path ) use ( $xp ) { $n = $xp->query( $path ); return $n ? $n : []; };
	$attr = function ( $path ) use ( $xp ) { $n = $xp->query( $path ); return ( $n && $n->length ) ? trim( (string) $n->item( 0 )->nodeValue ) : ''; };
	$lc = "translate(@%s,'ABCDEFGHIJKLMNOPQRSTUVWXYZ','abcdefghijklmnopqrstuvwxyz')";
	$meta = function ( $key, $by = 'name' ) use ( $attr, $lc ) { return $attr( '//meta[' . sprintf( $lc, $by ) . "='" . $key . "']/@content" ); };
	$title = trim( preg_replace( '/\s+/', ' ', $attr( '//title' ) ) );
	$desc  = $meta( 'description' );
	$vp    = $meta( 'viewport' );
	$robots = strtolower( $meta( 'robots' ) . ' ' . (string) ( $hdr['x-robots-tag'] ?? '' ) );
	$gen   = $meta( 'generator' );
	$ogt   = $meta( 'og:title', 'property' ); $ogi = $meta( 'og:image', 'property' );
	$canon = $attr( "//link[translate(@rel,'CANONICAL','canonical')='canonical']/@href" );
	$lang  = $attr( '//html/@lang' );
	$fav   = $attr( "//link[contains(translate(@rel,'ICON','icon'),'icon')]/@href" );
	$h1s   = []; foreach ( $q( '//h1' ) as $n ) { $t = trim( preg_replace( '/\s+/', ' ', $n->textContent ) ); if ( $t !== '' ) { $h1s[] = $t; } }
	$jsonld = $q( "//script[@type='application/ld+json']" )->length ?? 0;
	$body = $q( '//body' ); $btext = ( $body && $body->length ) ? $body->item( 0 )->textContent : '';
	foreach ( $q( '//script|//style|//noscript' ) as $n ) { $btext = str_replace( $n->textContent, ' ', $btext ); }
	$btext = trim( preg_replace( '/\s+/', ' ', $btext ) );
	$words = str_word_count( $btext );

	$imgs = []; $img_noalt = 0; $img_lazy = 0; $img_nosize = 0;
	foreach ( $q( '//img' ) as $n ) {
		$src = '';
		foreach ( [ 'data-src', 'data-lazy-src', 'data-original', 'src' ] as $a ) { $v = trim( $n->getAttribute( $a ) ); if ( $v !== '' && strpos( $v, 'data:' ) !== 0 ) { $src = $v; break; } }
		if ( $src === '' && $n->getAttribute( 'srcset' ) ) { $src = trim( explode( ' ', trim( explode( ',', $n->getAttribute( 'srcset' ) )[0] ) )[0] ); }
		$abs = ir_sa_abs( $url, $src );
		if ( $abs ) { $imgs[] = $abs; }
		if ( ! $n->hasAttribute( 'alt' ) || trim( $n->getAttribute( 'alt' ) ) === '' ) { $img_noalt++; }
		if ( strtolower( $n->getAttribute( 'loading' ) ) === 'lazy' || $n->getAttribute( 'data-src' ) || stripos( $n->getAttribute( 'class' ), 'lazy' ) !== false ) { $img_lazy++; }
		if ( ! $n->getAttribute( 'width' ) || ! $n->getAttribute( 'height' ) ) { $img_nosize++; }
	}
	$imgs = array_values( array_unique( $imgs ) ); $img_count = $q( '//img' )->length ?? 0;
	$css = []; foreach ( $q( "//link[contains(translate(@rel,'STYLESHEET','stylesheet'),'stylesheet')]/@href" ) as $n ) { $a = ir_sa_abs( $url, $n->nodeValue ); if ( $a ) { $css[] = $a; } }
	$js = []; $block = 0;
	foreach ( $q( '//script[@src]' ) as $n ) { $a = ir_sa_abs( $url, $n->getAttribute( 'src' ) ); if ( $a ) { $js[] = $a; } }
	foreach ( $q( '//head/script[@src]' ) as $n ) { if ( ! $n->hasAttribute( 'async' ) && ! $n->hasAttribute( 'defer' ) && strtolower( $n->getAttribute( 'type' ) ) !== 'module' ) { $block++; } }
	$css = array_values( array_unique( $css ) ); $js = array_values( array_unique( $js ) );
	$links = []; $dead = 0; $ctas = 0;
	foreach ( $q( '//a' ) as $n ) {
		$h = trim( $n->getAttribute( 'href' ) );
		$t = strtolower( trim( $n->textContent ) );
		if ( preg_match( '/\b(book|buy|shop|order|get started|contact|call|whatsapp|enquire|inquire|schedule|appointment|quote|hire|start)\b/', $t ) ) { $ctas++; }
		if ( $h === '#' || stripos( $h, 'javascript:' ) === 0 ) { $dead++; continue; }
		$a = ir_sa_abs( $url, $h ); if ( $a ) { $links[] = $a; }
	}
	foreach ( $q( '//button' ) as $n ) { if ( preg_match( '/\b(book|buy|shop|order|get started|contact|call|whatsapp|enquire|schedule|appointment|quote)\b/', strtolower( $n->textContent ) ) ) { $ctas++; } }
	$links = array_values( array_unique( $links ) );
	$social = '/(facebook|instagram|linkedin|twitter|x\.com|tiktok|youtube|youtu\.be|wa\.me|whatsapp|t\.me|pinterest|snapchat|threads\.net|google\.com\/maps|goo\.gl|maps\.app)/i';
	$int = []; $ext = [];
	foreach ( $links as $l ) {
		$lh = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( $l, PHP_URL_HOST ) ) );
		if ( $lh === $rep['host'] ) { if ( ! preg_match( '/\.(jpg|jpeg|png|gif|webp|pdf|zip|mp4)(\?|$)|wp-login|\/feed\/?$|add-to-cart|\?s=|logout/i', $l ) ) { $int[] = $l; } }
		elseif ( ! preg_match( $social, $l ) ) { $ext[] = $l; }
	}
	$int = array_slice( $int, 0, 30 ); $ext = array_slice( $ext, 0, 10 );

	/* Side requests, all at once */
	$p = wp_parse_url( $url ); $root = $p['scheme'] . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	$asset_heads = ir_sa_multi( array_merge( array_slice( $css, 0, 12 ), array_slice( $js, 0, 15 ), array_slice( $imgs, 0, 25 ), $int, $ext, [ $root . '/favicon.ico', $root . '/sitemap.xml', $root . '/sitemap_index.xml', $root . '/wp-sitemap.xml' ] ) );
	$retry = [];
	foreach ( array_merge( $int, $ext, array_slice( $imgs, 0, 25 ) ) as $l ) { $c = $asset_heads[ $l ]['code'] ?? -1; if ( in_array( $c, [ 0, 400, 403, 405, 406, 429, 501 ], true ) ) { $retry[] = $l; } }
	if ( $retry ) { foreach ( ir_sa_multi( $retry, true ) as $u => $v ) { $asset_heads[ $u ] = $v; } }
	$robots_txt = wp_safe_remote_get( $root . '/robots.txt', [ 'timeout' => 8, 'user-agent' => ir_sa_ua(), 'limit_response_size' => 200000 ] );
	$robots_body = ( ! is_wp_error( $robots_txt ) && (int) wp_remote_retrieve_response_code( $robots_txt ) === 200 ) ? (string) wp_remote_retrieve_body( $robots_txt ) : '';
	$redir_ok = true;
	if ( $https ) {
		$hr = wp_safe_remote_get( 'http://' . $p['host'] . '/', [ 'timeout' => 8, 'redirection' => 0, 'user-agent' => ir_sa_ua(), 'limit_response_size' => 20000 ] );
		if ( ! is_wp_error( $hr ) ) { $hc = (int) wp_remote_retrieve_response_code( $hr ); $loc = (string) wp_remote_retrieve_header( $hr, 'location' ); $redir_ok = ! ( $hc === 200 || ( $hc >= 300 && $hc < 400 && stripos( $loc, 'https://' ) !== 0 ) ); }
	}
	$enc = strtolower( (string) ( $hdr['content-encoding'] ?? '' ) );
	if ( $enc === '' ) {
		$cr = wp_safe_remote_get( $url, [ 'timeout' => 12, 'decompress' => false, 'user-agent' => ir_sa_ua(), 'headers' => [ 'Accept-Encoding' => 'gzip, deflate, br' ], 'limit_response_size' => 60000 ] );
		if ( ! is_wp_error( $cr ) ) { $enc = strtolower( (string) wp_remote_retrieve_header( $cr, 'content-encoding' ) ); }
	}

	/* Weights */
	$w_css = 0; $w_js = 0; $w_img = 0; $heavy = []; $old_fmt = 0; $modern = 0; $nocache = 0; $cache_seen = 0; $broken_img = [];
	foreach ( array_slice( $css, 0, 12 ) as $u ) { $w_css += $asset_heads[ $u ]['len'] ?? 0; }
	foreach ( array_slice( $js, 0, 15 ) as $u ) { $w_js += $asset_heads[ $u ]['len'] ?? 0; }
	foreach ( array_merge( array_slice( $css, 0, 12 ), array_slice( $js, 0, 15 ), array_slice( $imgs, 0, 25 ) ) as $u ) {
		$h = $asset_heads[ $u ] ?? null; if ( ! $h || $h['code'] < 200 || $h['code'] >= 400 ) { continue; }
		$cache_seen++; if ( strpos( $h['cc'], 'max-age' ) === false && strpos( $h['cc'], 'immutable' ) === false && $h['exp'] === '' ) { $nocache++; }
	}
	foreach ( array_slice( $imgs, 0, 25 ) as $u ) {
		$h = $asset_heads[ $u ] ?? null; if ( ! $h ) { continue; }
		if ( $h['code'] === 404 || $h['code'] === 410 || $h['code'] >= 500 ) { $broken_img[] = $u; continue; }
		$w_img += $h['len'];
		$isnew = preg_match( '/webp|avif/', $h['type'] . ' ' . $u );
		if ( $isnew ) { $modern++; } elseif ( $h['len'] > 150000 ) { $old_fmt++; }
		if ( $h['len'] > 300000 ) { $heavy[] = [ $h['len'], ir_sa_short( $u ) ]; }
	}
	usort( $heavy, function ( $a, $b ) { return $b[0] <=> $a[0]; } );
	$w_html = strlen( $html );
	$weight = $w_html + $w_css + $w_js + $w_img;
	$requests = 1 + count( $css ) + count( $js ) + $img_count;

	/* ---------------- Speed ---------------- */
	$speed_note = ' (measured from our test server; real phones on mobile data are usually slower)';
	if ( $ms > 4000 ) { $add( 'speed', 'critical', 'Your website is very slow to load: ' . round( $ms / 1000, 1 ) . ' seconds', 'Google found that more than half of mobile visitors leave a page that takes longer than 3 seconds to load. You are paying for traffic that never sees your offer' . $speed_note . '.', 'Compress images, add caching, remove heavy plugins and move to faster hosting.', 'speed' ); }
	elseif ( $ms > 2500 ) { $add( 'speed', 'high', 'Your website loads slowly: ' . round( $ms / 1000, 1 ) . ' seconds', 'Every extra second costs you visitors and bookings. Most people on mobile data will not wait' . $speed_note . '.', 'Compress images, add caching and trim scripts so the page opens in under 2 seconds.', 'speed' ); }
	elseif ( $ms > 1500 ) { $add( 'speed', 'medium', 'Load time could be faster: ' . round( $ms / 1000, 1 ) . ' seconds', 'Fast sites rank higher on Google and convert better. You are close, but not there yet' . $speed_note . '.', 'Optimise images and caching to get under 1.5 seconds.', 'speed' ); }
	else { $pass[] = 'Page responded quickly (' . round( $ms / 1000, 1 ) . 's)'; }
	if ( $weight > 4194304 ) { $add( 'speed', 'critical', 'Your page is huge: about ' . ir_sa_kb( $weight ), 'A page this heavy eats your visitors\' data and takes ages to show on a phone. Many will leave before it appears.', 'Shrink images to WebP, remove unused scripts and lazy-load everything below the first screen.', 'speed' ); }
	elseif ( $weight > 2621440 ) { $add( 'speed', 'high', 'Your page is heavy: about ' . ir_sa_kb( $weight ), 'Heavy pages load slowly on mobile data, especially in places with weak network.', 'Compress images and remove what the page does not need. Aim for under 1.5 MB.', 'speed' ); }
	elseif ( $weight > 1572864 ) { $add( 'speed', 'medium', 'Page size is above ideal: about ' . ir_sa_kb( $weight ), 'Lighter pages open faster and rank better on Google.', 'Compress the biggest images and scripts.', 'speed' ); }
	elseif ( $weight > 0 ) { $pass[] = 'Page size is light (' . ir_sa_kb( $weight ) . ')'; }
	if ( $heavy ) {
		$big = $heavy[0][0] > 1048576;
		$add( 'speed', $big ? 'critical' : 'high', count( $heavy ) . ' oversized image' . ( count( $heavy ) > 1 ? 's' : '' ) . ' slowing your site down', 'These pictures are far bigger than a phone screen needs, so your page crawls while they download.', 'Resize and convert them to WebP. Most can drop by 80% with no visible difference.', 'speed', array_map( function ( $x ) { return ir_sa_kb( $x[0] ) . ' · ' . $x[1]; }, array_slice( $heavy, 0, 6 ) ) );
	} elseif ( $imgs ) { $pass[] = 'No oversized images found'; }
	if ( $old_fmt >= 3 && $modern === 0 ) { $add( 'speed', 'medium', 'Images are not in modern formats', 'Your images use old JPG/PNG formats. Modern WebP images are about 30% smaller with the same quality.', 'Convert images to WebP or AVIF.', 'speed' ); }
	if ( $img_count > 6 && $img_lazy < 2 ) { $add( 'speed', 'medium', 'All images load at once', 'Your site downloads every picture before the visitor even scrolls, which slows down the first screen.', 'Turn on lazy loading so images below the fold load only when needed.', 'speed' ); }
	if ( $block >= 4 ) { $add( 'speed', 'high', $block . ' scripts block your page from showing', 'The browser must download these scripts before it can show anything, so visitors stare at a blank screen.', 'Defer or remove non-essential scripts in the page head.', 'speed' ); }
	elseif ( $block >= 2 ) { $add( 'speed', 'medium', $block . ' scripts delay your page from showing', 'Scripts in the head hold back the first paint of your page.', 'Add defer to these scripts or load them later.', 'speed' ); }
	if ( $requests > 90 ) { $add( 'speed', 'high', 'Too many files: ' . $requests . ' requests to load one page', 'Each file is another trip to the server. This many files makes mobile loading slow.', 'Combine files, remove unused plugins and lazy-load images.', 'speed' ); }
	elseif ( $requests > 60 ) { $add( 'speed', 'medium', 'Lots of files: ' . $requests . ' requests to load one page', 'Fewer files means a faster site.', 'Remove unused plugins and combine CSS and JavaScript.', 'speed' ); }
	if ( $enc === '' ) { $add( 'speed', 'high', 'Your server does not compress your pages', 'Compression (GZIP or Brotli) makes pages 70% smaller to download. Without it, everything takes longer.', 'Turn on GZIP or Brotli compression on your hosting.', 'speed' ); } else { $pass[] = 'Pages are compressed (' . strtoupper( $enc ) . ')'; }
	if ( $cache_seen >= 5 && $nocache / $cache_seen > 0.5 ) { $add( 'speed', 'medium', 'Browser caching is missing', 'Returning visitors download your whole site again instead of loading it instantly from their phone.', 'Set caching rules for images, CSS and JavaScript.', 'speed' ); }
	if ( $w_html > 256000 ) { $add( 'speed', 'medium', 'The page code itself is bloated (' . ir_sa_kb( $w_html ) . ')', 'Page builders and plugins often add lots of hidden code that slows the site.', 'Clean up the page code and remove unused sections and plugins.', 'speed' ); }

	/* ---------------- Mobile ---------------- */
	if ( $vp === '' ) { $add( 'mobile', 'critical', 'Your site is not set up for phones', 'Without a mobile viewport, phones show a tiny desktop version that people must pinch and zoom. Most of your visitors are on phones.', 'Add a responsive design with a proper mobile viewport.', 'mobile' ); }
	else {
		if ( preg_match( '/width\s*=\s*\d+/', $vp ) ) { $add( 'mobile', 'high', 'Your site has a fixed width on phones', 'The page is locked to a fixed width, so it does not fit phone screens properly.', 'Use a fully responsive, mobile-first layout.', 'mobile' ); }
		elseif ( preg_match( '/user-scalable\s*=\s*(no|0)|maximum-scale\s*=\s*1(\.0)?\b/', $vp ) ) { $add( 'mobile', 'low', 'Visitors cannot zoom in', 'Blocking zoom makes small text hard to read for many people.', 'Allow pinch-to-zoom in the viewport settings.', 'mobile' ); }
		else { $pass[] = 'Mobile viewport is set up'; }
	}
	if ( $img_count > 5 && $img_nosize / max( 1, $img_count ) > 0.6 ) { $add( 'mobile', 'low', 'Content jumps around while loading', 'Images without set sizes make text move as the page loads, so visitors tap the wrong thing.', 'Give images width and height so the layout stays stable.', 'mobile' ); }

	/* ---------------- SEO ---------------- */
	if ( preg_match( '/noindex/', $robots ) ) { $add( 'seo', 'critical', 'Your site is hidden from Google', 'Your page tells Google not to show it in search results. Nobody can find you by searching.', 'Remove the noindex setting (in WordPress: Settings, Reading, untick "Discourage search engines").', 'seo' ); }
	if ( $robots_body !== '' && preg_match( '/user-agent:\s*\*\s*(?:\r?\n(?!user-agent).*)*\r?\n\s*disallow:\s*\/\s*(\r?\n|$)/i', $robots_body ) ) { $add( 'seo', 'critical', 'Your robots.txt blocks Google', 'Your robots.txt file tells search engines to stay away from your whole site.', 'Fix robots.txt so it only blocks private areas.', 'seo' ); }
	if ( $title === '' ) { $add( 'seo', 'critical', 'Your homepage has no title', 'The title is the blue headline people see on Google. Without it, you look broken in search results.', 'Write a clear title with your service and location, under 60 characters.', 'seo' ); }
	elseif ( mb_strlen( $title ) < 20 ) { $add( 'seo', 'medium', 'Your Google title is too short: "' . $title . '"', 'A short title wastes your best chance to tell Google and searchers what you do and where.', 'Use 50 to 60 characters: service, location and brand.', 'seo' ); }
	elseif ( mb_strlen( $title ) > 65 ) { $add( 'seo', 'low', 'Your Google title gets cut off', 'Titles over about 60 characters are cut off in search results.', 'Shorten it to 50 to 60 characters.', 'seo' ); }
	else { $pass[] = 'Good page title'; }
	if ( $desc === '' ) { $add( 'seo', 'high', 'No description for Google', 'Google makes up its own snippet from random text on your page, which rarely makes people click.', 'Write a 140 to 160 character description that sells your service.', 'seo' ); }
	elseif ( mb_strlen( $desc ) < 70 || mb_strlen( $desc ) > 170 ) { $add( 'seo', 'low', 'Your Google description is the wrong length', 'Descriptions that are too short or too long lose clicks in search results.', 'Aim for 140 to 160 characters with a clear call to action.', 'seo' ); }
	else { $pass[] = 'Good meta description'; }
	if ( ! $h1s ) { $add( 'seo', 'high', 'No main headline (H1) on the page', 'Google uses the main headline to understand what the page is about. Yours is missing.', 'Add one clear H1 that says what you do and for whom.', 'seo' ); }
	elseif ( count( $h1s ) > 1 ) { $add( 'seo', 'low', count( $h1s ) . ' main headlines (H1) on one page', 'Several H1 headlines confuse Google about your main topic.', 'Keep one H1 and turn the others into H2s.', 'seo' ); }
	else { $pass[] = 'One clear main headline'; }
	$has_sitemap = ( $robots_body !== '' && stripos( $robots_body, 'sitemap:' ) !== false );
	foreach ( [ '/sitemap.xml', '/sitemap_index.xml', '/wp-sitemap.xml' ] as $sm ) { $c = $asset_heads[ $root . $sm ]['code'] ?? 0; if ( $c >= 200 && $c < 400 ) { $has_sitemap = true; } }
	if ( ! $has_sitemap ) { $add( 'seo', 'medium', 'No sitemap for Google', 'A sitemap is the map Google uses to find all your pages. Without it, some pages may never show up in search.', 'Create an XML sitemap and submit it in Google Search Console.', 'seo' ); } else { $pass[] = 'Sitemap found'; }
	if ( $ogt === '' || $ogi === '' ) { $add( 'seo', 'medium', 'Your link looks plain when shared', 'When someone shares your site on WhatsApp, Instagram or Facebook, it shows no picture or a bad title, so fewer people tap it.', 'Add social sharing tags (Open Graph) with a strong image and title.', 'seo' ); } else { $pass[] = 'Social sharing preview set up'; }
	if ( ! $jsonld ) { $add( 'seo', 'medium', 'Google cannot read your business details', 'Structured data tells Google your business name, location, hours and reviews, so it can show rich results.', 'Add LocalBusiness schema markup.', 'seo' ); } else { $pass[] = 'Structured data found'; }
	if ( $img_count >= 3 && $img_noalt / max( 1, $img_count ) >= 0.3 ) { $add( 'seo', 'medium', $img_noalt . ' of ' . $img_count . ' images have no description (alt text)', 'Google cannot see pictures. Alt text helps your images show up in Google Images and helps blind visitors.', 'Describe each image in a few words with your service and location.', 'seo' ); }
	if ( $words < 250 ) { $add( 'seo', 'medium', 'Very little text on your homepage (' . $words . ' words)', 'Google ranks pages that clearly explain what you offer. Thin pages rarely rank.', 'Add clear sections on your services, results, location and FAQs.', 'content' ); }
	if ( $canon === '' ) { $add( 'seo', 'low', 'No canonical tag', 'Without it, Google may treat versions of your page as duplicates.', 'Add a canonical link to every page.', 'seo' ); }
	if ( $lang === '' ) { $add( 'seo', 'low', 'Page language is not set', 'Setting the language helps Google show your site to the right audience.', 'Add a lang attribute to the page.', 'seo' ); }
	$fav_ok = $fav !== '' || ( ( $asset_heads[ $root . '/favicon.ico' ]['code'] ?? 0 ) === 200 );
	if ( ! $fav_ok ) { $add( 'seo', 'low', 'No site icon (favicon)', 'Browser tabs and Google results show a blank icon, which looks unfinished.', 'Add your logo as the site icon.', 'trust' ); }

	/* ---------------- Security and trust ---------------- */
	if ( ! $https ) { $add( 'security', 'critical', 'Your site is marked "Not secure"', 'Browsers warn visitors that your site is not secure. Many will leave, and Google ranks it lower.', 'Install a free SSL certificate and force HTTPS.', 'security' ); }
	elseif ( $ssl_bad ) { $add( 'security', 'critical', 'Your SSL certificate is broken or expired', 'Visitors may see a scary "Your connection is not private" warning instead of your site.', 'Renew or reinstall the SSL certificate.', 'security' ); }
	else { $pass[] = 'Secure HTTPS connection'; }
	if ( $https && ! $redir_ok ) { $add( 'security', 'high', 'The insecure version of your site still opens', 'People who type your address without https land on an unsecured page.', 'Redirect all http traffic to https.', 'security' ); }
	if ( $https ) {
		$mixed = [];
		if ( preg_match_all( '#<(?:script|img|link|iframe|source|video|audio)\b[^>]*?(?:src|href)=["\'](http://[^"\']+)#i', $html, $mm ) ) { foreach ( array_unique( $mm[1] ) as $m ) { if ( stripos( $m, 'http://schemas' ) === false && stripos( $m, 'http://www.w3.org' ) === false && stripos( $m, 'gmpg.org' ) === false ) { $mixed[] = ir_sa_short( $m ); } } }
		if ( $mixed ) { $add( 'security', 'high', count( $mixed ) . ' insecure file' . ( count( $mixed ) > 1 ? 's' : '' ) . ' on a secure page', 'Loading files over http on an https page breaks the padlock and some browsers block those files, so parts of your site disappear.', 'Switch every file link to https.', 'security', $mixed ); }
	}
	if ( empty( $hdr['strict-transport-security'] ) && empty( $hdr['x-frame-options'] ) && empty( $hdr['content-security-policy'] ) ) { $add( 'security', 'low', 'Basic security protections are missing', 'Security headers protect your visitors from common attacks like clickjacking.', 'Add HSTS and X-Frame-Options headers on your server.', 'security' ); }
	if ( preg_match( '/wordpress\s+[\d.]+/i', $gen ) ) { $add( 'security', 'low', 'Your WordPress version is visible to hackers', 'Showing your exact version makes it easy for bots to find known weaknesses.', 'Hide the version number and keep WordPress updated.', 'security' ); }
	$yr = (int) wp_date( 'Y' ); $cy = 0;
	if ( preg_match_all( '/(?:©|&copy;|&#169;|copyright)\s*(?:\d{4}\s*(?:-|–|&ndash;|to)\s*)?((?:19|20)\d{2})/iu', $html, $mm ) ) { $cy = max( array_map( 'intval', $mm[1] ) ); }
	if ( $cy && $cy < $yr - 1 ) { $add( 'security', 'medium', 'Your footer still says ' . $cy, 'An old copyright year makes visitors think the business is closed or the site is abandoned.', 'Update the footer and make the year automatic.', 'trust' ); }
	if ( ! preg_match( '/privacy/i', $low ) ) { $add( 'security', 'low', 'No privacy policy', 'A privacy policy builds trust and is required for Google and Meta ads.', 'Add a privacy policy page and link it in the footer.', 'trust' ); }

	/* ---------------- Broken parts ---------------- */
	$b_int = []; $b_ext = [];
	$checks = 0;
	foreach ( $int as $l ) { $c = $asset_heads[ $l ]['code'] ?? -1; if ( $c === 404 || $c === 410 || $c >= 500 || ( $c === 0 && ! empty( $asset_heads[ $l ]['err'] ) && ! preg_match( '/timed? ?out/i', $asset_heads[ $l ]['err'] ) ) ) { if ( $checks++ < 12 ) { $c = ir_sa_confirm( $l ); } if ( $c === 404 || $c === 410 || $c >= 500 ) { $b_int[] = $c . ' · ' . ir_sa_short( $l ); } } }
	foreach ( $ext as $l ) { $c = $asset_heads[ $l ]['code'] ?? -1; if ( $c === 404 || $c === 410 || ( $c === 0 && ! empty( $asset_heads[ $l ]['err'] ) && preg_match( '/resolve|host/i', $asset_heads[ $l ]['err'] ) ) ) { if ( $checks++ < 16 ) { $c = ir_sa_confirm( $l ); } if ( $c === 404 || $c === 410 || $c === -2 ) { $b_ext[] = ( $c === -2 ? 'dead site' : $c ) . ' · ' . ir_sa_short( $l ); } } }
	$bi = []; foreach ( $broken_img as $u ) { if ( $checks++ < 22 ) { $c = ir_sa_confirm( $u ); if ( $c === 404 || $c === 410 || $c >= 500 ) { $bi[] = ir_sa_short( $u ); } } } $broken_img = $bi;
	if ( $b_int ) { $add( 'health', count( $b_int ) >= 5 ? 'critical' : 'high', count( $b_int ) . ' broken link' . ( count( $b_int ) > 1 ? 's' : '' ) . ' on your site', 'Visitors who click these hit an error page. It looks unprofessional and Google lowers your ranking for it.', 'Fix or remove each broken link.', 'broken', $b_int ); }
	if ( $b_ext ) { $add( 'health', 'medium', count( $b_ext ) . ' link' . ( count( $b_ext ) > 1 ? 's' : '' ) . ' to other sites are dead', 'Links to pages that no longer exist make your site look neglected.', 'Update or remove these links.', 'broken', $b_ext ); }
	if ( $broken_img ) { $add( 'health', 'high', count( $broken_img ) . ' broken image' . ( count( $broken_img ) > 1 ? 's' : '' ), 'Visitors see empty boxes or broken picture icons where your images should be.', 'Re-upload or replace the missing images.', 'broken', $broken_img ); }
	if ( ! $b_int && ! $broken_img && ( $int || $imgs ) ) { $pass[] = 'No broken links or images found in ' . ( count( $int ) + min( 25, count( $imgs ) ) ) . ' checked'; }
	if ( $dead >= 3 ) { $add( 'health', 'low', $dead . ' buttons or links that go nowhere', 'Links set to "#" do nothing when tapped, so visitors think your site is broken.', 'Point every button to a real page, form or WhatsApp chat.', 'broken' ); }
	if ( preg_match( '/lorem ipsum|dolor sit amet/i', $btext ) ) { $add( 'health', 'high', 'Placeholder "Lorem ipsum" text is still on your site', 'Dummy text tells visitors the site was never finished.', 'Replace all placeholder text with real copy.', 'content' ); }
	if ( preg_match( '/coming soon|under construction|site is under maintenance/i', $btext ) && $words < 400 ) { $add( 'health', 'high', 'Your site says "coming soon"', 'Visitors cannot book or buy from a page that is not finished.', 'Launch the full website.', 'content' ); }
	if ( preg_match( '/just another wordpress site|hello world!|sample page/i', $btext . ' ' . $title ) ) { $add( 'health', 'medium', 'Default WordPress text is still showing', 'Leftover demo text like "Just another WordPress site" makes the business look careless.', 'Remove demo content and set your real tagline.', 'content' ); }

	/* ---------------- Bookings and sales ---------------- */
	$has_wa   = (bool) preg_match( '/wa\.me|wa\.link|whatsapp|joinchat|ht[-_]ctc|qlwapp|wpsc-whatsapp|click-to-chat|clicktochat|wati\.io|getbutton\.io|elfsight.*whatsapp/', $low );
	$has_tel  = (bool) preg_match( '/tel:\+?[\d(]|callto:/', $low );
	$has_book = (bool) preg_match( '/calendly|tidycal|fresha|booksy|vagaro|acuityscheduling|squareup\.com\/appointments|setmore|simplybook|zenoti|glossgenius|mindbody|bookingpress|amelia|bookly|latepoint|booknetic|appointment|book now|book a|book your|booking|reserve|schedule (an? )?(appointment|consultation|call)/', $low );
	$has_form = false;
	foreach ( $q( '//form' ) as $f ) { $fh = strtolower( $dom->saveHTML( $f ) ); if ( preg_match( '/type=["\'](email|tel)|<textarea|name=["\'][^"\']*(email|phone|message)/', $fh ) && strpos( $fh, 'role="search"' ) === false ) { $has_form = true; break; } }
	if ( ! $has_form && preg_match( '/wpcf7|wpforms|elementor-form|gform_|ninja-forms|fluentform|frm_form|hsforms|hbspt|typeform|jotform|tally\.so|formspree|mailchimp|mc4wp|klaviyo-form|calendly|tidycal/', $low ) ) { $has_form = true; }
	$has_pay  = (bool) preg_match( '/paystack|flutterwave|stripe|paypal|woocommerce|squareup|monnify|interswitch|remita|selar|cdn\.shopify|checkout/', $low );
	$has_ana  = (bool) preg_match( '/googletagmanager|gtag|google-analytics|analytics\.js|fbq|fbevents|connect\.facebook\.net|facebook-pixel|pixelyoursite|clarity\.ms|hotjar|plausible|matomo|static\.klaviyo|tiktok\.com\/i18n\/pixel|analytics\.tiktok|sitekit|monsterinsights|wp-statistics|umami|fathom|segment\.com|shopify-analytics/', $low );
	$has_rev  = (bool) preg_match( '/testimonial|review|what (our )?(clients|customers) say|★|⭐|&#9733;|5-star|five star|trustpilot|trustindex|elfsight|judge\.me|loox|yotpo|stamped|rating/', $low );
	if ( ! $has_wa && ! $has_tel ) { $add( 'leads', 'high', 'No quick way to call or WhatsApp you', 'Most clients want to ask a quick question before they book. With no tap-to-call or WhatsApp button, they go to a competitor.', 'Add a WhatsApp button and tap-to-call on every page.', 'booking' ); } else { $pass[] = 'Visitors can call or WhatsApp you'; }
	if ( ! $has_book && ! $rep['ecom'] ) { $add( 'leads', 'high', 'Visitors cannot book online', 'People decide fast. If they cannot pick a time and book on the spot, many never come back.', 'Add online booking (Calendly, TidyCal or WhatsApp booking) with a clear "Book now" button.', 'booking' ); } elseif ( $has_book ) { $pass[] = 'Online booking found'; }
	if ( ! $has_form && ! $has_wa && ! $has_book ) { $add( 'leads', 'medium', 'No enquiry form', 'Visitors who are not ready to call have no way to leave their details, so you lose warm leads.', 'Add a short enquiry form that sends straight to your email and WhatsApp.', 'booking' ); }
	if ( ! $has_pay && ! $rep['ecom'] ) { $add( 'leads', 'medium', 'You cannot take payments or deposits online', 'Without online deposits you get more no-shows and miss impulse buyers.', 'Add Paystack so clients pay deposits or buy packages on your site.', 'payment' ); } elseif ( $has_pay ) { $pass[] = 'Online payments found'; }
	if ( $ctas === 0 ) { $add( 'leads', 'medium', 'No clear call to action', 'There is no obvious "Book now", "Shop" or "Contact" button, so visitors are not told what to do next.', 'Add one strong, repeated call-to-action button.', 'content' ); } else { $pass[] = 'Call-to-action buttons found'; }
	if ( ! $has_ana ) { $add( 'leads', 'medium', 'You cannot see who visits your site', 'No Google Analytics or Meta Pixel means you do not know where clients come from, and you cannot retarget visitors with ads.', 'Install Google Analytics and the Meta Pixel.', 'tracking' ); } else { $pass[] = 'Visitor tracking installed'; }
	if ( ! $has_rev ) { $add( 'leads', 'low', 'No reviews or testimonials on the page', '9 in 10 people read reviews before buying. Without proof, new visitors do not trust you yet.', 'Add client reviews, ratings and before-and-after results.', 'trust' ); } else { $pass[] = 'Reviews or testimonials found'; }

	$rep['metrics'] = [ 'load' => $ms, 'weight' => $weight, 'requests' => $requests, 'broken' => count( $b_int ) + count( $broken_img ), 'links' => count( $int ) + count( $ext ), 'imgs' => $img_count, 'img_weight' => $w_img ];
	return ir_sa_finish( $rep, $issues, $pass );
}

function ir_sa_finish( $rep, $issues, $pass ) {
	$pen = [ 'critical' => 30, 'high' => 15, 'medium' => 8, 'low' => 3 ];
	$ord = [ 'critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3 ];
	$cats = [ 'speed' => [ 'Speed', 0.25 ], 'leads' => [ 'Bookings & sales', 0.2 ], 'seo' => [ 'Google & SEO', 0.2 ], 'security' => [ 'Security & trust', 0.15 ], 'health' => [ 'Broken parts', 0.1 ], 'mobile' => [ 'Mobile', 0.1 ] ];
	$sc = array_fill_keys( array_keys( $cats ), 100 );
	foreach ( $issues as $i ) { $sc[ $i['cat'] ] = max( 0, $sc[ $i['cat'] ] - $pen[ $i['sev'] ] ); }
	if ( ! empty( $rep['psi']['perf'] ) ) { $sc['speed'] = (int) round( ( $sc['speed'] + $rep['psi']['perf'] ) / 2 ); }
	$total = 0; foreach ( $cats as $k => $c ) { $total += $sc[ $k ] * $c[1]; }
	$crit = count( array_filter( $issues, function ( $i ) { return $i['sev'] === 'critical'; } ) );
	$total = (int) round( $total ); if ( $crit ) { $total = min( $total, 69 - 5 * min( 5, $crit - 1 ) ); }
	usort( $issues, function ( $a, $b ) use ( $ord ) { return $ord[ $a['sev'] ] <=> $ord[ $b['sev'] ]; } );
	$rep['issues'] = $issues; $rep['passed'] = array_values( $pass ); $rep['cats'] = $sc; $rep['catnames'] = array_map( function ( $c ) { return $c[0]; }, $cats ); $rep['score'] = max( 3, $total );
	if ( ! empty( $rep['down'] ) ) { $rep['score'] = 5; $rep['cats'] = array_fill_keys( array_keys( $cats ), 0 ); }
	$rep['counts'] = [ 'critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0 ];
	foreach ( $issues as $i ) { $rep['counts'][ $i['sev'] ]++; }
	$rep['plan'] = ir_sa_pick_plan( $rep );
	$rep['fix'] = ir_sa_fix_url( $rep['id'] );
	set_transient( 'ir_sa_r_' . $rep['id'], $rep, 60 * DAY_IN_SECONDS );
	$log = (array) get_option( 'ir_sa_log', [] ); array_unshift( $log, [ $rep['id'], $rep['host'], $rep['score'], count( $issues ), time() ] ); update_option( 'ir_sa_log', array_slice( $log, 0, 300 ), false );
	return $rep;
}
function ir_sa_pick_plan( $rep ) {
	if ( ! empty( $rep['down'] ) ) { return 'growth'; }
	if ( ! empty( $rep['ecom'] ) ) { return 'premium'; }
	$svc = array_column( (array) $rep['issues'], 'svc' );
	if ( in_array( 'booking', $svc, true ) || in_array( 'payment', $svc, true ) || $rep['score'] < 60 || ( $rep['cats']['leads'] ?? 100 ) < 70 ) { return 'growth'; }
	return 'launch';
}

/** Optional: real Google PageSpeed (mobile) when a key is saved in option ir_audit_psi_key. */
function ir_sa_psi( $rep ) {
	$key = (string) get_option( 'ir_audit_psi_key', '' );
	if ( $key === '' ) { return $rep; }
	$r = wp_remote_get( 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?strategy=mobile&category=performance&url=' . rawurlencode( $rep['url'] ) . '&key=' . rawurlencode( $key ), [ 'timeout' => 75 ] );
	if ( is_wp_error( $r ) || (int) wp_remote_retrieve_response_code( $r ) !== 200 ) { return $rep; }
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	$a = (array) ( $j['lighthouseResult']['audits'] ?? [] );
	$perf = (int) round( 100 * (float) ( $j['lighthouseResult']['categories']['performance']['score'] ?? 0 ) );
	if ( ! $perf ) { return $rep; }
	$lcp = (float) ( $a['largest-contentful-paint']['numericValue'] ?? 0 ) / 1000; $cls = (float) ( $a['cumulative-layout-shift']['numericValue'] ?? 0 ); $tbt = (float) ( $a['total-blocking-time']['numericValue'] ?? 0 );
	$rep['psi'] = [ 'perf' => $perf, 'lcp' => round( $lcp, 1 ), 'cls' => round( $cls, 2 ), 'tbt' => (int) $tbt ];
	$extra = [];
	if ( $lcp > 4 ) { $extra[] = [ 'speed', 'critical', 'Google rates your mobile speed ' . $perf . '/100', 'On a real phone your main content takes ' . round( $lcp, 1 ) . ' seconds to appear. Google recommends under 2.5 seconds, and uses this to rank you.', 'Optimise images, fonts and scripts, and use faster hosting.', 'speed' ]; }
	elseif ( $perf < 70 ) { $extra[] = [ 'speed', 'high', 'Google rates your mobile speed ' . $perf . '/100', 'Google measures your site as slow on phones, which lowers your ranking and loses visitors.', 'Optimise images, fonts and scripts.', 'speed' ]; }
	if ( $cls > 0.25 ) { $extra[] = [ 'mobile', 'high', 'Your page jumps around while loading', 'Google measured a layout shift of ' . round( $cls, 2 ) . ' (good is under 0.1). Visitors tap the wrong buttons.', 'Set image sizes and reserve space for banners.', 'mobile' ]; }
	$issues = $rep['issues'];
	foreach ( $extra as $e ) { $issues[] = [ 'cat' => $e[0], 'sev' => $e[1], 'title' => $e[2], 'why' => $e[3], 'fix' => $e[4], 'svc' => $e[5], 'detail' => [] ]; }
	return ir_sa_finish( $rep, $issues, $rep['passed'] );
}

/* ------------------------------------------------------------------ */
/* AJAX                                                                */
/* ------------------------------------------------------------------ */
function ir_sa_ip() { return md5( (string) ( $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '' ) ); }
function ir_sa_public( $rep ) { unset( $rep['lead'] ); return $rep; }

foreach ( [ 'wp_ajax_ir_sa_scan', 'wp_ajax_nopriv_ir_sa_scan' ] as $h ) {
	add_action( $h, function () {
		$url = ir_sa_norm( wp_unslash( $_POST['url'] ?? '' ) );
		if ( ! $url ) { wp_send_json( [ 'ok' => false, 'err' => 'Please enter a valid website address, like yourbusiness.com' ] ); }
		$ck = 'ir_sa_u_' . md5( $url ); $id = get_transient( $ck );
		if ( $id && ( $rep = ir_sa_get( $id ) ) ) { wp_send_json( [ 'ok' => true, 'report' => ir_sa_public( $rep ), 'cached' => 1 ] ); }
		if ( ! current_user_can( 'manage_options' ) ) {
			$k = 'ir_sa_ip_' . ir_sa_ip(); $n = (int) get_transient( $k );
			if ( $n >= 12 ) { wp_send_json( [ 'ok' => false, 'err' => 'You have run a lot of audits in the last hour. Please try again a bit later, or message me on WhatsApp.' ] ); }
			set_transient( $k, $n + 1, HOUR_IN_SECONDS );
		}
		$rep = ir_sa_scan( $url );
		set_transient( $ck, $rep['id'], 30 * MINUTE_IN_SECONDS );
		wp_send_json( [ 'ok' => true, 'report' => ir_sa_public( $rep ), 'psi' => get_option( 'ir_audit_psi_key' ) ? 1 : 0 ] );
	} );
}
foreach ( [ 'wp_ajax_ir_sa_psi', 'wp_ajax_nopriv_ir_sa_psi' ] as $h ) {
	add_action( $h, function () {
		$rep = ir_sa_get( $_POST['id'] ?? '' );
		if ( ! $rep ) { wp_send_json( [ 'ok' => false ] ); }
		if ( empty( $rep['psi'] ) ) { $rep = ir_sa_psi( $rep ); }
		wp_send_json( [ 'ok' => true, 'report' => ir_sa_public( $rep ) ] );
	} );
}
foreach ( [ 'wp_ajax_ir_sa_get', 'wp_ajax_nopriv_ir_sa_get' ] as $h ) {
	add_action( $h, function () {
		$rep = ir_sa_get( $_POST['id'] ?? '' );
		wp_send_json( $rep ? [ 'ok' => true, 'report' => ir_sa_public( $rep ) ] : [ 'ok' => false, 'err' => 'This report has expired. Run a new audit.' ] );
	} );
}
foreach ( [ 'wp_ajax_ir_sa_lead', 'wp_ajax_nopriv_ir_sa_lead' ] as $h ) {
	add_action( $h, function () {
		$rep   = ir_sa_get( $_POST['id'] ?? '' );
		$name  = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
		$email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
		$wa    = sanitize_text_field( wp_unslash( $_POST['wa'] ?? '' ) );
		if ( ! $rep ) { wp_send_json( [ 'ok' => false, 'err' => 'This report has expired. Run the audit again.' ] ); }
		if ( ! is_email( $email ) ) { wp_send_json( [ 'ok' => false, 'err' => 'Please enter a valid email address.' ] ); }
		$k = 'ir_sa_lead_' . ir_sa_ip(); $n = (int) get_transient( $k );
		if ( $n >= 8 ) { wp_send_json( [ 'ok' => false, 'err' => 'Too many tries. Please message me on WhatsApp instead.' ] ); }
		set_transient( $k, $n + 1, HOUR_IN_SECONDS );
		$top = implode( '; ', array_slice( array_column( $rep['issues'], 'title' ), 0, 5 ) );
		if ( function_exists( 'ir_leads_save' ) ) { ir_leads_save( [ 'name' => $name, 'email' => $email, 'whatsapp' => $wa, 'services' => 'Website audit: ' . $rep['host'] . ' (' . $rep['score'] . '/100)', 'other' => $rep['fix'] . ' | ' . $top, 'source' => 'website-audit' ] ); }
		$rep['lead'] = [ 'name' => $name, 'email' => $email, 'wa' => $wa, 'at' => time() ];
		set_transient( 'ir_sa_r_' . $rep['id'], $rep, 60 * DAY_IN_SECONDS );
		/* The report, to them */
		$first = $name ? strtok( $name, ' ' ) : '';
		$li = ''; foreach ( $rep['issues'] as $i ) { $li .= '<li style="margin:0 0 8px"><b>' . esc_html( ucfirst( $i['sev'] ) ) . ':</b> ' . esc_html( $i['title'] ) . '</li>'; }
		$inner = '<p style="margin:0 0 14px">Your website <b>' . esc_html( $rep['host'] ) . '</b> scored <b>' . (int) $rep['score'] . '/100</b>. We found <b>' . count( $rep['issues'] ) . ' issues</b> that cost you visitors, Google ranking and bookings:</p><ol style="margin:0 0 18px;padding-left:20px">' . $li . '</ol>'
			. '<p style="margin:0 0 18px">I put together a plan that fixes every one of them, with prices and a 3-day timeline.</p>'
			. '<p style="margin:0 0 12px"><a href="' . esc_url( $rep['fix'] ) . '" style="display:inline-block;background:#1660E8;color:#fff;text-decoration:none;font-weight:700;padding:14px 26px;border-radius:999px">See my fix plan</a></p>'
			. '<p style="margin:0">Or reply on WhatsApp: <a href="https://wa.me/' . IR_SA_WA . '" style="color:#1660E8;font-weight:700">+234 810 469 9214</a></p>';
		$subj = 'Your website audit: ' . $rep['host'] . ' scored ' . (int) $rep['score'] . '/100';
		$sent = function_exists( 'ir_pb_mail' ) ? ir_pb_mail( $email, $subj, $inner, [ 'name' => $first, 'title' => 'Your website audit', 'kicker' => 'Free website audit' ] ) : wp_mail( $email, $subj, $inner, [ 'Content-Type: text/html; charset=UTF-8' ] );
		/* Alert to me */
		$wa_d = preg_replace( '/\D/', '', $wa ); if ( strpos( $wa_d, '0' ) === 0 ) { $wa_d = '234' . substr( $wa_d, 1 ); }
		$msg = '<p><b>New website audit lead</b></p><p>Name: ' . esc_html( $name ) . '<br>Email: ' . esc_html( $email ) . '<br>WhatsApp: ' . esc_html( $wa ) . ( $wa_d ? ' (<a href="https://wa.me/' . $wa_d . '">chat now</a>)' : '' ) . '<br>Website: <a href="' . esc_url( $rep['url'] ) . '">' . esc_html( $rep['host'] ) . '</a> · ' . $rep['platform'] . '<br>Score: <b>' . (int) $rep['score'] . '/100</b> · ' . count( $rep['issues'] ) . ' issues · Suggested plan: ' . ucfirst( $rep['plan'] ) . '</p><p>Top issues:</p><ol>' . $li . '</ol><p><a href="' . esc_url( $rep['fix'] ) . '">Their fix plan page</a></p>';
		wp_mail( get_option( 'admin_email' ), 'Audit lead: ' . ( $name ?: $email ) . ' · ' . $rep['host'] . ' (' . (int) $rep['score'] . '/100)', $msg, [ 'Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . $email ] );
		wp_send_json( [ 'ok' => true, 'sent' => (bool) $sent ] );
	} );
}

/* ------------------------------------------------------------------ */
/* Front end: the audit tool                                           */
/* ------------------------------------------------------------------ */
function ir_sa_css() {
	return <<<'CSS'
.ast-container:has(.irsa),.site-content .ast-container:has(.irsa){max-width:none!important;padding-left:0!important;padding-right:0!important}.entry-content:has(.irsa),.ast-article-single:has(.irsa){margin:0!important;padding:0!important}
.irsa{overflow-x:hidden;--n:#0B1530;--b:#1660E8;--o:#FF7A1A;--g:#12B76A;--t:#0B1530;--m:#55627D;--line:#E4E9F2;--soft:#F4F7FC;font-family:'Host Grotesk',-apple-system,'Segoe UI',Roboto,sans-serif;color:var(--t);background:#fff;-webkit-font-smoothing:antialiased}
.irsa *{box-sizing:border-box}.irsa a{text-decoration:none}
.irsa-wrap{max-width:1080px;margin:0 auto;padding:0 20px}
.irsa-hero{background:radial-gradient(1200px 500px at 80% -10%,#1d3a8a 0,transparent 60%),var(--n);color:#fff;padding:72px 0 64px;text-align:center}
.irsa-eb{display:inline-block;font-size:12.5px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;color:#FFB27A;background:rgba(255,122,26,.12);border:1px solid rgba(255,122,26,.3);padding:7px 14px;border-radius:999px;margin-bottom:18px}
.irsa h1{font-size:clamp(30px,5vw,52px);line-height:1.08;letter-spacing:-.02em;margin:0 auto 16px;max-width:820px;color:#fff;font-weight:800}
.irsa h1 em{font-style:normal;color:#FFB27A}
.irsa-sub{font-size:clamp(16px,2vw,19px);line-height:1.6;color:#C9D3EA;max-width:640px;margin:0 auto 28px}
.irsa-form{display:flex;gap:10px;max-width:640px;margin:0 auto;background:#fff;padding:8px;border-radius:999px;box-shadow:0 20px 50px -20px rgba(0,0,0,.6)}
.irsa-form input{flex:1;min-width:0;border:0;outline:0;font:500 17px/1.2 inherit;padding:14px 18px;color:var(--t);background:transparent}
.irsa-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;border:0;cursor:pointer;background:var(--b);color:#fff !important;font:700 16px/1 inherit;padding:16px 26px;border-radius:999px;white-space:nowrap;transition:transform .15s,background .15s}
.irsa-btn:hover{background:#0f4fc4;transform:translateY(-1px)}.irsa-btn.o{background:var(--o)}.irsa-btn.o:hover{background:#e8650e}
.irsa-btn.gh{background:#fff;color:var(--n) !important;border:1.5px solid var(--line)}.irsa-btn.wa{background:#25D366}.irsa-btn.wa:hover{background:#1eb558}
.irsa-chips{display:flex;flex-wrap:wrap;justify-content:center;gap:10px 22px;margin-top:22px;font-size:14px;color:#AFC0E3}.irsa-chips span:before{content:"✓ ";color:#5BE49B;font-weight:800}
.irsa-err{max-width:640px;margin:14px auto 0;background:#FEF3F2;color:#B42318;border-radius:12px;padding:12px 16px;font-size:15px}
.irsa-sec{padding:56px 0}.irsa-soft{background:var(--soft)}
.irsa-run{max-width:560px;margin:0 auto;background:#fff;border:1px solid var(--line);border-radius:22px;padding:28px;box-shadow:0 24px 60px -30px rgba(11,21,48,.35)}
.irsa-run h3{margin:0 0 4px;font-size:22px}.irsa-run p{margin:0 0 18px;color:var(--m)}
.irsa-step{display:flex;align-items:center;gap:12px;padding:10px 0;font-size:16px;color:#98A2B3}.irsa-step i{width:22px;height:22px;border-radius:50%;border:2px solid #D0D5DD;flex:none;position:relative}
.irsa-step.on{color:var(--t);font-weight:600}.irsa-step.on i{border-color:var(--b);border-top-color:transparent;animation:irsaspin .8s linear infinite}
.irsa-step.done{color:var(--t)}.irsa-step.done i{background:var(--g);border-color:var(--g)}.irsa-step.done i:after{content:"";position:absolute;left:6px;top:2px;width:5px;height:10px;border:solid #fff;border-width:0 2px 2px 0;transform:rotate(45deg)}
@keyframes irsaspin{to{transform:rotate(360deg)}}
.irsa-top{display:grid;grid-template-columns:240px 1fr;gap:32px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:26px;padding:30px;box-shadow:0 24px 60px -34px rgba(11,21,48,.4)}
.irsa-ring{position:relative;width:200px;height:200px;margin:0 auto}.irsa-ring svg{transform:rotate(-90deg)}.irsa-ring b{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;font-size:56px;font-weight:800;letter-spacing:-.03em}.irsa-ring b small{font-size:14px;font-weight:600;color:var(--m);letter-spacing:0}
.irsa-site{font-size:14px;color:var(--m);margin:0 0 6px;word-break:break-all}.irsa-verdict{font-size:clamp(24px,3vw,32px);line-height:1.15;margin:0 0 10px;font-weight:800;letter-spacing:-.02em}
.irsa-pills{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0 18px}.irsa-pill{font-size:13.5px;font-weight:700;padding:7px 12px;border-radius:999px;background:var(--soft);border:1px solid var(--line)}
.irsa-stats{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin:22px 0 0}.irsa-stat{background:var(--soft);border-radius:16px;padding:14px}.irsa-stat b{display:block;font-size:22px;font-weight:800}.irsa-stat span{font-size:13px;color:var(--m)}
.irsa-acts{display:flex;flex-wrap:wrap;gap:10px}
.irsa-cats{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:26px 0 0}.irsa-cat{background:#fff;border:1px solid var(--line);border-radius:18px;padding:16px}.irsa-cat div{display:flex;justify-content:space-between;font-weight:700;font-size:15px;margin-bottom:10px}.irsa-bar{height:8px;background:#EEF2F8;border-radius:9px;overflow:hidden}.irsa-bar i{display:block;height:100%;border-radius:9px}
.irsa-h2{font-size:clamp(24px,3.2vw,36px);line-height:1.15;letter-spacing:-.02em;margin:0 0 8px;font-weight:800}.irsa-lead{color:var(--m);font-size:17px;margin:0 0 24px;line-height:1.6}
.irsa-iss{background:#fff;border:1px solid var(--line);border-radius:18px;padding:20px 22px;margin:0 0 14px}
.irsa-iss h4{font-size:18px;line-height:1.35;margin:8px 0 8px}.irsa-iss p{margin:0 0 8px;color:#3B4763;font-size:15.5px;line-height:1.6}.irsa-iss .fx{color:var(--t)}.irsa-iss .fx b{color:var(--b)}
.irsa-tag{display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;margin-right:10px}.irsa-tag:before{content:"";width:8px;height:8px;border-radius:50%;background:currentColor}.irsa-cat-t{font-size:12.5px;color:var(--m);font-weight:600}
.irsa-iss ul{margin:6px 0 10px;padding-left:18px;font-size:13.5px;color:var(--m);word-break:break-all}
.irsa-iss .fixme{display:inline-block;margin-top:4px;font-weight:700;font-size:14.5px;color:var(--b)}
.irsa-lock{position:relative}.irsa-lock .irsa-blur{filter:blur(6px);pointer-events:none;user-select:none;max-height:520px;overflow:hidden}
.irsa-gate{position:absolute;left:0;right:0;top:40px;margin:0 auto;max-width:520px;background:#fff;border:1px solid var(--line);border-radius:22px;padding:26px;box-shadow:0 30px 70px -30px rgba(11,21,48,.5);text-align:center}
.irsa-gate h3{margin:0 0 6px;font-size:22px}.irsa-gate p{margin:0 0 16px;color:var(--m)}.irsa-gate input{width:100%;border:1.5px solid var(--line);border-radius:14px;padding:13px 15px;font:500 16px inherit;margin:0 0 10px;outline:0}.irsa-gate input:focus{border-color:var(--b)}.irsa-gate .irsa-btn{width:100%}
.irsa-gate small{display:block;margin-top:10px;color:var(--m);font-size:12.5px}
.irsa-pass{display:grid;grid-template-columns:repeat(2,1fr);gap:8px 20px;margin:0;padding:0;list-style:none}.irsa-pass li{font-size:15px;color:#3B4763}.irsa-pass li:before{content:"✓ ";color:var(--g);font-weight:800}
.irsa-cta{background:var(--n);color:#fff;border-radius:28px;padding:40px;text-align:center}.irsa-cta h2{color:#fff;margin:0 0 10px;font-size:clamp(26px,3.6vw,40px);letter-spacing:-.02em;line-height:1.1}.irsa-cta p{color:#C9D3EA;margin:0 auto 22px;max-width:600px;font-size:17px;line-height:1.6}.irsa-cta .irsa-acts{justify-content:center}
.irsa-sticky{position:fixed;left:12px;right:12px;bottom:12px;z-index:9990;display:none;align-items:center;gap:12px;background:var(--n);color:#fff;border-radius:18px;padding:10px 10px 10px 16px;box-shadow:0 20px 40px -14px rgba(0,0,0,.5)}.irsa-sticky b{font-size:15px;flex:1}.irsa-sticky .irsa-btn{padding:12px 18px;font-size:14.5px}
.irsa-how{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}.irsa-how div{background:#fff;border:1px solid var(--line);border-radius:20px;padding:22px}.irsa-how b{display:block;font-size:13px;color:var(--o);letter-spacing:.1em;margin-bottom:6px}.irsa-how h4{margin:0 0 6px;font-size:18px}.irsa-how p{margin:0;color:var(--m);font-size:15px;line-height:1.55}
.irsa-hero--img{background:linear-gradient(90deg,rgba(7,18,51,.96) 0%,rgba(7,18,51,.88) 50%,rgba(7,18,51,.6) 100%),var(--irsa-img) center/cover no-repeat;text-align:left;padding:130px 0 100px}
.irsa-hero-grid{display:grid;grid-template-columns:1.2fr .8fr;gap:48px;align-items:center}
.irsa-hero--img h1,.irsa-hero--img .irsa-sub{margin-left:0;margin-right:0}.irsa-hero--img .irsa-form{margin:0}.irsa-hero--img .irsa-chips{justify-content:flex-start}.irsa-hero--img .irsa-err{margin-left:0}.irsa-hero--img .irsa-acts{justify-content:flex-start!important}.irsa-hero--img .irsa-inc{justify-content:flex-start}
.irsa-hero-vis{position:relative;height:440px}.irsa-shot{position:absolute;width:80%;aspect-ratio:4/3;object-fit:cover;object-position:top;border-radius:14px;border:6px solid #fff;box-shadow:0 30px 60px -24px rgba(0,0,0,.7)}.irsa-shot.a{right:0;top:0;transform:rotate(3deg)}.irsa-shot.b{left:0;bottom:0;transform:rotate(-4deg)}
.irsa-split{display:grid;grid-template-columns:1fr 1.1fr;gap:56px;align-items:center}.irsa-split-img{width:100%;border-radius:28px;aspect-ratio:4/5;object-fit:cover}
.irsa-list{display:grid;grid-template-columns:1fr 1fr;gap:0 28px;border-top:1px solid var(--line)}.irsa-list div{padding:16px 0;border-bottom:1px solid var(--line)}.irsa-list b{display:block;font-size:16.5px;margin-bottom:4px}.irsa-list span{color:var(--m);font-size:15px;line-height:1.55}
.irsa-work{display:grid;grid-template-columns:repeat(4,1fr);gap:16px}.irsa-work a{display:block;background:#fff;border:1px solid var(--line);border-radius:20px;overflow:hidden;color:var(--t)}.irsa-work img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover;object-position:top}.irsa-work span{display:block;padding:12px 14px;font-weight:700}
@media(max-width:820px){.irsa-hero--img{padding:56px 0 52px}.irsa-hero-grid{grid-template-columns:1fr;gap:0}.irsa-hero-vis{display:none}.irsa-hero--img h1{font-size:34px}.irsa-split{grid-template-columns:1fr;gap:28px}.irsa-split-img{aspect-ratio:16/10}.irsa-list{grid-template-columns:1fr}.irsa-work{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;gap:12px}.irsa-work a{flex:0 0 72%;scroll-snap-align:start}}
@media(max-width:820px){.irsa-top{grid-template-columns:1fr;text-align:center;padding:24px}.irsa-acts{justify-content:center}.irsa-pills{justify-content:center}.irsa-stats{grid-template-columns:repeat(2,1fr)}.irsa-cats{grid-template-columns:repeat(2,1fr)}.irsa-how{grid-template-columns:1fr}.irsa-pass{grid-template-columns:1fr}.irsa-sticky.on{display:flex}}
@media(max-width:560px){.irsa-hero{padding:52px 0 46px}.irsa-form{flex-direction:column;border-radius:22px}.irsa-form .irsa-btn{width:100%}.irsa-cats{grid-template-columns:1fr}.irsa-cta{padding:30px 20px}.irsa-gate{padding:20px}}
CSS;
}

add_shortcode( 'ir_site_audit', function () {
	do_action( 'litespeed_control_set_nocache', 'ir site audit' );
	$cfg = [ 'ajax' => admin_url( 'admin-ajax.php' ), 'wa' => IR_SA_WA, 'plans' => ir_sa_plans(), 'svc' => ir_sa_services() ];
	ob_start();
	?>
<style><?php echo ir_sa_css(); // phpcs:ignore ?></style>
<div class="irsa" id="irsa">
	<section class="irsa-hero irsa-hero--img" style="--irsa-img:url('<?php echo esc_url( (string) wp_get_attachment_image_url( 2677, 'full' ) ); ?>')"><div class="irsa-wrap irsa-hero-grid">
		<div class="irsa-hero-copy">
		<h1>Is your website <em>losing you clients?</em> Find out in 60 seconds.</h1>
		<p class="irsa-sub">Paste your link. I check 40+ things that cost you bookings and sales: speed, mobile, Google, broken links, security and how easy it is to book or buy.</p>
		<form class="irsa-form" id="irsaForm" novalidate><input id="irsaUrl" type="text" inputmode="url" autocomplete="url" placeholder="yourbusiness.com" aria-label="Your website address"><button class="irsa-btn o" type="submit">Audit my website</button></form>
		<div class="irsa-err" id="irsaErr" hidden></div>
		<div class="irsa-chips"><span>100% free</span><span>Score in 60 seconds</span><span>WordPress, Wix, Shopify and more</span></div>
		</div>
		<div class="irsa-hero-vis" aria-hidden="true"><img class="irsa-shot a" src="<?php echo esc_url( (string) wp_get_attachment_image_url( 3014, 'large' ) ); ?>" alt=""><img class="irsa-shot b" src="<?php echo esc_url( (string) wp_get_attachment_image_url( 2699, 'large' ) ); ?>" alt=""></div>
	</div></section>
	<section class="irsa-sec irsa-soft" id="irsaRun" hidden><div class="irsa-wrap"><div class="irsa-run">
		<h3>Auditing your website...</h3><p id="irsaRunHost">This takes about 30 to 60 seconds.</p>
		<div class="irsa-step"><i></i>Opening your website</div><div class="irsa-step"><i></i>Measuring speed and page size</div><div class="irsa-step"><i></i>Checking every link and image</div><div class="irsa-step"><i></i>Reviewing Google and SEO setup</div><div class="irsa-step"><i></i>Checking mobile and security</div><div class="irsa-step"><i></i>Looking at how visitors book or buy</div>
	</div></div></section>
	<div id="irsaOut"></div>
	<div id="irsaHow">
	<section class="irsa-sec"><div class="irsa-wrap irsa-split">
		<img class="irsa-split-img" src="<?php echo esc_url( (string) wp_get_attachment_image_url( 2591, 'large' ) ); ?>" alt="Checking a website on a laptop" loading="lazy">
		<div>
			<h2 class="irsa-h2">The same checks I run before every website I build</h2>
			<p class="irsa-lead">You get a score, the problems ranked by how much they cost you, and a plain-English fix for each one.</p>
			<div class="irsa-list">
				<div><b>Speed and size</b><span>Load time, page weight, oversized images, compression and caching.</span></div>
				<div><b>Google and SEO</b><span>Titles, descriptions, sitemap, schema and anything hiding you from Google.</span></div>
				<div><b>Broken parts</b><span>Broken links and images, dead buttons and leftover placeholder text.</span></div>
				<div><b>Mobile</b><span>Whether your site fits phones, where most of your visitors are.</span></div>
				<div><b>Security and trust</b><span>The padlock, secure redirects, privacy policy and reviews.</span></div>
				<div><b>Bookings and sales</b><span>WhatsApp and call buttons, online booking, payments and tracking.</span></div>
			</div>
		</div>
	</div></section>
	<section class="irsa-sec irsa-soft"><div class="irsa-wrap">
		<h2 class="irsa-h2">Websites I have built</h2><p class="irsa-lead">Fast, mobile-first and built to book or sell. Tap any of them.</p>
		<div class="irsa-work"><a href="https://essencecare.ng/" target="_blank" rel="noopener"><img src="<?php echo esc_url( (string) wp_get_attachment_image_url( 3014, 'large' ) ); ?>" alt="EssenceCare website" loading="lazy"><span>EssenceCare &rarr;</span></a><a href="https://zagsbeauty.com/" target="_blank" rel="noopener"><img src="<?php echo esc_url( (string) wp_get_attachment_image_url( 2699, 'large' ) ); ?>" alt="Zags Beauty website" loading="lazy"><span>Zags Beauty &rarr;</span></a><a href="https://snow-alligator-863694.hostingersite.com/" target="_blank" rel="noopener"><img src="<?php echo esc_url( (string) wp_get_attachment_image_url( 3015, 'large' ) ); ?>" alt="Iranda Aesthetics website" loading="lazy"><span>Iranda Aesthetics &rarr;</span></a><a href="https://red-dugong-373912.hostingersite.com/" target="_blank" rel="noopener"><img src="<?php echo esc_url( (string) wp_get_attachment_image_url( 3017, 'large' ) ); ?>" alt="99 Medspa website" loading="lazy"><span>99 Medspa &rarr;</span></a></div>
	</div></section>
	</div>
	<div class="irsa-sticky" id="irsaSticky"><b id="irsaStickyT"></b><a class="irsa-btn o" id="irsaStickyA" href="#">Fix it now</a></div>
</div>
<script>window.IRSA=<?php echo wp_json_encode( $cfg ); ?>;</script>
<script><?php echo ir_sa_js(); // phpcs:ignore ?></script>
	<?php
	return ob_get_clean();
} );

function ir_sa_js() {
	return <<<'JS'
(function(){var C=window.IRSA,$=function(s){return document.querySelector(s)},form=$('#irsaForm'),inp=$('#irsaUrl'),err=$('#irsaErr'),run=$('#irsaRun'),out=$('#irsaOut'),how=$('#irsaHow'),tick=null,R=null;
var SEV={critical:['Critical','#D92D20','#FEE4E2'],high:['High','#C4320A','#FFEAD5'],medium:['Medium','#B54708','#FEF0C7'],low:['Low','#475467','#EAECF0']};
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function post(a,d){var f=new FormData();f.append('action',a);for(var k in d){f.append(k,d[k])}return fetch(C.ajax,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){if(!j||!j.ok){throw new Error((j&&j.err)||'Something went wrong. Please try again.')}return j})}
function col(s){return s>=85?'#12B76A':s>=60?'#F79009':'#F04438'}
function wa(t){return 'https://wa.me/'+C.wa+'?text='+encodeURIComponent(t)}
function steps(){var s=document.querySelectorAll('.irsa-step'),i=0;s.forEach(function(x){x.className='irsa-step'});s[0].className='irsa-step on';clearInterval(tick);tick=setInterval(function(){if(i<s.length-1){s[i].className='irsa-step done';i++;s[i].className='irsa-step on'}},5500)}
function stepsDone(){clearInterval(tick);document.querySelectorAll('.irsa-step').forEach(function(x){x.className='irsa-step done'})}
function unlocked(id){try{return localStorage.getItem('irsa_u_'+id)==='1'}catch(e){return false}}
function issue(i,n){var s=SEV[i.sev]||SEV.low,d='';if(i.detail&&i.detail.length){d='<ul>'+i.detail.map(function(x){return '<li>'+esc(x)+'</li>'}).join('')+'</ul>'}
 return '<div class="irsa-iss"><span class="irsa-tag" style="color:'+s[1]+'">'+s[0]+'</span><span class="irsa-cat-t">'+esc(R.catnames[i.cat]||'')+'</span><h4>'+(n+1)+'. '+esc(i.title)+'</h4><p>'+esc(i.why)+'</p>'+d+'<p class="fx"><b>How to fix:</b> '+esc(i.fix)+'</p><a class="fixme" href="'+esc(R.fix)+'#svc-'+esc(i.svc)+'">Fix this for me &rarr;</a></div>'}
function verdict(s,n){if(n===0)return 'Your website is in great shape.';if(s<45)return 'Your website is losing you clients every day.';if(s<60)return 'Your website is costing you bookings.';if(s<85)return 'Good, but you are leaving money on the table.';return 'Strong website, with a few quick wins.'}
function render(rep){R=rep;var s=rep.score,c=col(s),n=rep.issues.length,m=rep.metrics||{},circ=2*Math.PI*86,off=circ*(1-s/100),cn=rep.counts;
 var pl=C.plans[rep.plan],top=rep.issues.slice(0,3).map(function(i){return i.title}).join('; ');
 var fixMsg='Hi Reuben, I just audited '+rep.host+' with your free tool. Score: '+s+'/100 with '+n+' issues ('+top+'). I want you to fix it. My report: '+rep.fix;
 var h='<section class="irsa-sec irsa-soft"><div class="irsa-wrap"><div class="irsa-top"><div class="irsa-ring"><svg width="200" height="200" viewBox="0 0 200 200"><circle cx="100" cy="100" r="86" fill="none" stroke="#EEF2F8" stroke-width="16"/><circle cx="100" cy="100" r="86" fill="none" stroke="'+c+'" stroke-width="16" stroke-linecap="round" stroke-dasharray="'+circ+'" stroke-dashoffset="'+circ+'" id="irsaArc" style="transition:stroke-dashoffset 1.4s ease"/></svg><b style="color:'+c+'">'+s+'<small>out of 100</small></b></div>'
 +'<div><p class="irsa-site">'+esc(rep.url)+(rep.platform?' · Built with '+esc(rep.platform):'')+'</p><h2 class="irsa-verdict">'+verdict(s,n)+'</h2><p style="margin:0;color:#3B4763;font-size:16.5px;line-height:1.6">We found <b>'+n+' issue'+(n===1?'':'s')+'</b> on your homepage'+(n?' that affect your speed, Google ranking and bookings.':'.')+'</p>'
 +'<div class="irsa-pills">'+['critical','high','medium','low'].filter(function(k){return cn[k]}).map(function(k){return '<span class="irsa-pill" style="color:'+SEV[k][1]+'">'+cn[k]+' '+SEV[k][0].toLowerCase()+'</span>'}).join('')+'</div>'
 +'<div class="irsa-acts"><a class="irsa-btn o" href="'+esc(rep.fix)+'">Fix these issues now</a><a class="irsa-btn wa" href="'+wa(fixMsg)+'" target="_blank" rel="noopener">Talk to me on WhatsApp</a></div></div></div>'
 +'<div class="irsa-stats"><div class="irsa-stat"><b>'+(m.load?(m.load/1000).toFixed(1)+'s':'n/a')+'</b><span>Load time</span></div><div class="irsa-stat"><b>'+(m.weight?(m.weight>1048576?(m.weight/1048576).toFixed(1)+' MB':Math.round(m.weight/1024)+' KB'):'n/a')+'</b><span>Page size</span></div><div class="irsa-stat"><b>'+(m.requests||0)+'</b><span>Files loaded</span></div><div class="irsa-stat"><b>'+(m.broken||0)+'</b><span>Broken links and images</span></div></div>'
 +(rep.psi?'<p style="margin:14px 0 0;color:#55627D;font-size:14px">Google PageSpeed (mobile): <b>'+rep.psi.perf+'/100</b> · Main content shows in '+rep.psi.lcp+'s</p>':'')
 +'<div class="irsa-cats">'+Object.keys(rep.catnames).map(function(k){var v=rep.cats[k];return '<div class="irsa-cat"><div><span>'+esc(rep.catnames[k])+'</span><span style="color:'+col(v)+'">'+v+'</span></div><div class="irsa-bar"><i style="width:'+v+'%;background:'+col(v)+'"></i></div></div>'}).join('')+'</div></div></section>';
 if(n){var free=rep.issues.slice(0,3),rest=rep.issues.slice(3),u=unlocked(rep.id);
  h+='<section class="irsa-sec"><div class="irsa-wrap"><h2 class="irsa-h2">What is costing you clients</h2><p class="irsa-lead">Ranked by how much each problem hurts your bookings and sales.</p>'+free.map(issue).join('');
  if(rest.length){var rh=rest.map(function(i,k){return issue(i,k+3)}).join('');
   h+=u?rh:'<div class="irsa-lock" id="irsaLock"><div class="irsa-blur">'+rh+'</div><form class="irsa-gate" id="irsaGate"><h3>See all '+n+' issues</h3><p>Unlock the full list now and get the complete report sent to your email.</p><input name="name" placeholder="Your name" autocomplete="name"><input name="email" type="email" placeholder="Your email" autocomplete="email" required><input name="wa" type="tel" placeholder="WhatsApp number (optional)" autocomplete="tel"><button class="irsa-btn o" type="submit">Show my full report</button><small>No spam. Just your report and one follow-up from me.</small><div class="irsa-err" hidden></div></form></div>'}
  h+='</div></section>'}
 if(rep.passed&&rep.passed.length){h+='<section class="irsa-sec irsa-soft"><div class="irsa-wrap"><h2 class="irsa-h2">What is already working</h2><p class="irsa-lead">Credit where it is due.</p><ul class="irsa-pass">'+rep.passed.map(function(p){return '<li>'+esc(p)+'</li>'}).join('')+'</ul></div></section>'}
 h+='<section class="irsa-sec"><div class="irsa-wrap"><div class="irsa-cta"><span class="irsa-eb">Done for you in 3 days</span><h2>'+(n?'Want all '+n+' issues fixed in 3 days?':'Ready for an even better website?')+'</h2><p>I rebuild your site fast, mobile-first and ready for Google, with booking and payments. Domain, hosting, SEO and free maintenance included. Recommended for you: <b style="color:#fff">'+esc(pl[0])+'</b> from '+esc(pl[1])+' / '+esc(pl[2])+'.</p><div class="irsa-acts"><a class="irsa-btn o" href="'+esc(rep.fix)+'">See my fix plan</a><a class="irsa-btn wa" href="'+wa('Hi Reuben, I just audited '+rep.host+' ('+s+'/100). Can we book a quick call about fixing it? My report: '+rep.fix)+'" target="_blank" rel="noopener">Book a call on WhatsApp</a></div></div></div></section>';
 out.innerHTML=h;run.hidden=true;how.hidden=true;
 setTimeout(function(){var a=document.getElementById('irsaArc');if(a)a.style.strokeDashoffset=off},60);
 var st=$('#irsaSticky');$('#irsaStickyT').textContent=rep.host+': '+s+'/100 · '+n+' issues';$('#irsaStickyA').href=rep.fix;st.classList.add('on');
 var g=document.getElementById('irsaGate');if(g){g.addEventListener('submit',function(e){e.preventDefault();var b=g.querySelector('button'),er=g.querySelector('.irsa-err');er.hidden=true;b.disabled=true;b.textContent='Unlocking...';
  post('ir_sa_lead',{id:rep.id,name:g.name.value,email:g.email.value,wa:g.wa.value}).then(function(){try{localStorage.setItem('irsa_u_'+rep.id,'1')}catch(x){}var L=document.getElementById('irsaLock');L.outerHTML=rep.issues.slice(3).map(function(i,k){return issue(i,k+3)}).join('')+'<p style="background:#ECFDF3;color:#067647;border-radius:14px;padding:14px 16px;font-weight:600">Done. Your full report is on its way to '+esc(g.email.value)+'.</p>'})
  .catch(function(x){er.textContent=x.message;er.hidden=false;b.disabled=false;b.textContent='Show my full report'})})}
 try{history.replaceState(null,'',location.pathname+'?r='+rep.id)}catch(e){}
 out.scrollIntoView({behavior:'smooth',block:'start'})}
function start(url){err.hidden=true;out.innerHTML='';run.hidden=false;how.hidden=true;$('#irsaRunHost').textContent='Checking '+url.replace(/^https?:\/\//,'')+'. This takes about 30 to 60 seconds.';steps();run.scrollIntoView({behavior:'smooth',block:'center'});
 post('ir_sa_scan',{url:url}).then(function(j){stepsDone();setTimeout(function(){render(j.report)},400);if(j.psi){post('ir_sa_psi',{id:j.report.id}).then(function(p){if(p.report&&p.report.psi)render(p.report)}).catch(function(){})}})
 .catch(function(e){clearInterval(tick);run.hidden=true;how.hidden=false;err.textContent=e.message;err.hidden=false;window.scrollTo({top:0,behavior:'smooth'})})}
form.addEventListener('submit',function(e){e.preventDefault();var v=inp.value.trim();if(!v||v.indexOf('.')<0){err.textContent='Please enter your website address, like yourbusiness.com';err.hidden=false;return}start(v)});
var qs=new URLSearchParams(location.search);if(qs.get('r')){post('ir_sa_get',{id:qs.get('r')}).then(function(j){render(j.report)}).catch(function(){})}else if(qs.get('url')){inp.value=qs.get('url');start(qs.get('url'))}
})();
JS;
}

/* ------------------------------------------------------------------ */
/* Front end: the tailored fix plan                                    */
/* ------------------------------------------------------------------ */
add_shortcode( 'ir_site_fix', function () {
	do_action( 'litespeed_control_set_nocache', 'ir site fix' );
	$rep = ir_sa_get( $_GET['r'] ?? '' );
	$css = '<style>' . ir_sa_css() . '.irsa-fix-g{display:grid;grid-template-columns:repeat(2,1fr);gap:16px}.irsa-fx{background:#fff;border:1px solid var(--line);border-radius:22px;padding:24px;scroll-margin-top:90px}.irsa-fx h3{margin:0 0 12px;font-size:20px}.irsa-fx .lb{font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;margin:0 0 6px}.irsa-fx ul{margin:0 0 14px;padding-left:18px;color:#3B4763;font-size:15px;line-height:1.55}.irsa-fx p{margin:0 0 10px;font-size:15.5px;line-height:1.55;color:#3B4763}.irsa-fx .res{background:#ECFDF3;color:#067647;border-radius:12px;padding:10px 12px;font-weight:600;font-size:14.5px;margin:0}.irsa-plans{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;align-items:start}.irsa-plan{background:#fff;border:1px solid var(--line);border-radius:24px;padding:26px}.irsa-plan.rec{background:var(--n);color:#fff;border-color:var(--n);box-shadow:0 30px 60px -30px rgba(11,21,48,.6)}.irsa-plan .rb{display:inline-block;background:var(--o);color:#fff;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;padding:5px 10px;border-radius:999px;margin-bottom:10px}.irsa-plan h3{margin:0 0 6px;font-size:22px}.irsa-plan .pr{font-size:34px;font-weight:800;letter-spacing:-.02em;margin:8px 0 2px}.irsa-plan .pn{font-size:15px;opacity:.75;margin:0 0 12px}.irsa-plan p{font-size:15px;line-height:1.55;margin:0 0 16px;opacity:.9}.irsa-plan .irsa-btn{width:100%}.irsa-work{display:grid;grid-template-columns:repeat(3,1fr);gap:16px}.irsa-work a{display:block;background:#fff;border:1px solid var(--line);border-radius:20px;overflow:hidden;color:var(--t)}.irsa-work img{display:block;width:100%;aspect-ratio:4/3;object-fit:cover;object-position:top}.irsa-work span{display:block;padding:12px 14px;font-weight:700}.irsa-inc{display:flex;flex-wrap:wrap;gap:10px 22px;justify-content:center;margin:18px 0 0;color:#C9D3EA;font-size:15px}.irsa-inc span:before{content:"✓ ";color:#5BE49B;font-weight:800}.irsa-faq details{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px 18px;margin:0 0 10px}.irsa-faq summary{font-weight:700;cursor:pointer;font-size:16.5px}.irsa-faq p{margin:10px 0 0;color:#3B4763;line-height:1.6}@media(max-width:820px){.irsa-fix-g,.irsa-plans,.irsa-work{grid-template-columns:1fr}}</style>';
	$wa = function ( $t ) { return 'https://wa.me/' . IR_SA_WA . '?text=' . rawurlencode( $t ); };
	if ( ! $rep ) {
		return $css . '<div class="irsa"><section class="irsa-hero"><div class="irsa-wrap"><span class="irsa-eb">Website fix plan</span><h1>Run a free audit to get <em>your fix plan</em></h1><p class="irsa-sub">This plan is built from your website audit. Run the audit first, it takes 60 seconds.</p><div class="irsa-acts" style="justify-content:center"><a class="irsa-btn o" href="' . esc_url( ir_sa_audit_url() ) . '">Audit my website free</a><a class="irsa-btn wa" href="' . esc_url( $wa( 'Hi Reuben, I would like help with my website.' ) ) . '" target="_blank" rel="noopener">Chat on WhatsApp</a></div></div></section></div>';
	}
	$svcs = ir_sa_services(); $plans = ir_sa_plans(); $pk = $rep['plan']; $pl = $plans[ $pk ];
	$n = count( $rep['issues'] ); $s = (int) $rep['score']; $host = $rep['host'];
	$groups = [];
	foreach ( $rep['issues'] as $i ) { $groups[ $i['svc'] ][] = $i['title']; }
	$top = implode( '; ', array_slice( array_column( $rep['issues'], 'title' ), 0, 3 ) );
	$fixmsg = 'Hi Reuben, I just audited ' . $host . ' (' . $s . '/100, ' . $n . ' issues: ' . $top . '). I want you to fix it with the ' . $pl[0] . ' plan. My report: ' . $rep['fix'];
	$callmsg = 'Hi Reuben, I just audited ' . $host . ' (' . $s . '/100). Can we book a quick call about fixing it? My report: ' . $rep['fix'];
	$col = $s >= 85 ? '#12B76A' : ( $s >= 60 ? '#F79009' : '#F04438' );
	ob_start();
	echo $css; // phpcs:ignore
	?>
<div class="irsa">
	<section class="irsa-hero irsa-hero--img" style="--irsa-img:url('<?php echo esc_url( (string) wp_get_attachment_image_url( 2677, 'full' ) ); ?>')"><div class="irsa-wrap">
		<h1><?php echo esc_html( $host ); ?> has <em><?php echo (int) $n; ?> problem<?php echo $n === 1 ? '' : 's'; ?></em> costing you clients. Here is how I fix every one in 3 days.</h1>
		<p class="irsa-sub">Your score today is <b style="color:<?php echo esc_attr( $col ); ?>"><?php echo $s; ?>/100</b>. The sites I build score 90+, load fast on phones, show up on Google and turn visitors into bookings.</p>
		<div class="irsa-acts" style="justify-content:center"><a class="irsa-btn o" href="<?php echo esc_url( $wa( $fixmsg ) ); ?>" target="_blank" rel="noopener">Fix my website now</a><a class="irsa-btn wa" href="<?php echo esc_url( $wa( $callmsg ) ); ?>" target="_blank" rel="noopener">Book a call on WhatsApp</a></div>
		<div class="irsa-inc"><span>Live in 3 days</span><span>Domain + hosting included</span><span>Free maintenance</span><span>SEO + Google setup</span></div>
	</div></section>

	<section class="irsa-sec irsa-soft"><div class="irsa-wrap">
		<h2 class="irsa-h2">Your fix plan, problem by problem</h2>
		<p class="irsa-lead">Every issue from your audit, and exactly what I do about it.</p>
		<div class="irsa-fix-g">
		<?php foreach ( $groups as $k => $titles ) : $sv = $svcs[ $k ] ?? $svcs['content']; ?>
			<div class="irsa-fx" id="svc-<?php echo esc_attr( $k ); ?>">
				<h3><?php echo esc_html( $sv[0] ); ?></h3>
				<p class="lb" style="color:#D92D20">What is wrong now</p>
				<ul><?php foreach ( array_slice( $titles, 0, 6 ) as $t ) { echo '<li>' . esc_html( $t ) . '</li>'; } ?></ul>
				<p class="lb" style="color:#1660E8">What I do</p>
				<p><?php echo esc_html( $sv[1] ); ?></p>
				<p class="res"><?php echo esc_html( $sv[2] ); ?></p>
			</div>
		<?php endforeach; ?>
		<?php if ( ! $groups ) : ?><div class="irsa-fx"><h3>Your site is in good shape</h3><p>No serious problems found. If you want a site that books and sells even better, let's talk.</p></div><?php endif; ?>
		</div>
	</div></section>

	<section class="irsa-sec"><div class="irsa-wrap">
		<h2 class="irsa-h2">The plan I recommend for <?php echo esc_html( $host ); ?></h2>
		<p class="irsa-lead">Picked from your audit<?php echo ! empty( $rep['ecom'] ) ? ': you sell products, so you need a proper online store.' : ( $pk === 'growth' ? ': you need booking, payments and a full rebuild to stop losing clients.' : ': a fast, clean rebuild fixes everything we found.' ); ?> Every plan includes domain, hosting, SSL, SEO and Google setup, and free maintenance.</p>
		<div class="irsa-plans">
		<?php foreach ( $plans as $k => $p ) : $rec = $k === $pk; ?>
			<div class="irsa-plan<?php echo $rec ? ' rec' : ''; ?>">
				<?php if ( $rec ) : ?><span class="rb">Recommended for you</span><?php endif; ?>
				<h3><?php echo esc_html( $p[0] ); ?></h3>
				<div class="pr"><?php echo esc_html( $p[1] ); ?></div><div class="pn"><?php echo esc_html( $p[2] ); ?> · one-time</div>
				<p><?php echo esc_html( $p[3] ); ?></p>
				<a class="irsa-btn <?php echo $rec ? 'o' : 'gh'; ?>" href="<?php echo esc_url( $wa( 'Hi Reuben, I just audited ' . $host . ' (' . $s . '/100). I want the ' . $p[0] . ' plan to fix it. My report: ' . $rep['fix'] ) ); ?>" target="_blank" rel="noopener">Choose <?php echo esc_html( $p[0] ); ?></a>
			</div>
		<?php endforeach; ?>
		</div>
		<p style="text-align:center;margin:18px 0 0"><a href="<?php echo esc_url( home_url( '/web-design/' ) ); ?>" style="color:#1660E8;font-weight:700">See everything included in each plan &rarr;</a></p>
	</div></section>

	<?php
	$map = (array) get_option( 'ir_work_map', [] );
	$work = [ 'zags' => [ 'Zags Beauty', 'https://zagsbeauty.com/' ], 'essence' => [ 'EssenceCare', 'https://essencecare.ng/' ], 'iranda' => [ 'Iranda Aesthetics & Wellness', 'https://snow-alligator-863694.hostingersite.com/' ], 'ushine' => [ 'UShine Beauty Empire', 'https://ushinebeautyempire.com/' ], 'medspa99' => [ '99 Medspa & Aesthetics', 'https://red-dugong-373912.hostingersite.com/' ], 'georgia' => [ 'Georgia Atlantic Power', 'https://georgiaatlanticpower.com.ng/' ] ];
	$cards = '';
	foreach ( $work as $k => $w ) { if ( empty( $map[ $k ] ) ) { continue; } $img = wp_get_attachment_image_url( (int) $map[ $k ], 'large' ); if ( ! $img ) { continue; } $cards .= '<a href="' . esc_url( $w[1] ) . '" target="_blank" rel="noopener"><img src="' . esc_url( $img ) . '" alt="' . esc_attr( $w[0] ) . ' website" loading="lazy"><span>' . esc_html( $w[0] ) . ' &rarr;</span></a>'; }
	if ( $cards ) : ?>
	<section class="irsa-sec irsa-soft"><div class="irsa-wrap">
		<h2 class="irsa-h2">Websites I have built</h2><p class="irsa-lead">Real brands, live right now. Tap any of them.</p>
		<div class="irsa-work"><?php echo $cards; // phpcs:ignore ?></div>
	</div></section>
	<?php endif; ?>

	<section class="irsa-sec"><div class="irsa-wrap">
		<h2 class="irsa-h2">Questions</h2>
		<div class="irsa-faq">
			<details><summary>Can you fix my current site instead of rebuilding?</summary><p>Sometimes, yes. Send me your report on WhatsApp and I will tell you honestly. When a site has many speed, mobile and booking problems, a rebuild is usually faster, cheaper and lasts longer than patching it.</p></details>
			<details><summary>My site is on Wix, Shopify or another builder. Can you still help?</summary><p>Yes. I can rebuild it on WordPress (which you fully own, with no monthly builder fees) and move your content across, or advise on fixes in your current builder.</p></details>
			<details><summary>Is 3 days really enough?</summary><p>Yes. Your site is built and ready in 3 days from the day your content form is in. That is the 3-Day Launch Guarantee.</p></details>
			<details><summary>How do I pay?</summary><p>50% deposit to book your slot, the rest at launch. Paystack, bank transfer, NGN and USD are all accepted.</p></details>
		</div>
	</div></section>

	<section class="irsa-sec" style="padding-top:0"><div class="irsa-wrap"><div class="irsa-cta">
		<span class="irsa-eb">I build 3 websites a month</span>
		<h2>Let's fix <?php echo esc_html( $host ); ?> this week.</h2>
		<p>Send me a message and I will reply within 24 hours with your timeline. Your audit report comes with you, so there is nothing to explain.</p>
		<div class="irsa-acts"><a class="irsa-btn o" href="<?php echo esc_url( $wa( $fixmsg ) ); ?>" target="_blank" rel="noopener">Fix my website now</a><a class="irsa-btn wa" href="<?php echo esc_url( $wa( $callmsg ) ); ?>" target="_blank" rel="noopener">Book a call on WhatsApp</a></div>
		<p style="margin:16px 0 0;font-size:14px"><a href="<?php echo esc_url( ir_sa_audit_url( $rep['id'] ) ); ?>" style="color:#AFC0E3">View the full audit report</a></p>
	</div></div></section>
	<div class="irsa-sticky on" style="display:none" id="irsaFixSticky"><b><?php echo esc_html( $host . ': ' . $s . '/100' ); ?></b><a class="irsa-btn o" href="<?php echo esc_url( $wa( $fixmsg ) ); ?>" target="_blank" rel="noopener">Fix it now</a></div>
</div>
<script>(function(){var s=document.getElementById('irsaFixSticky');if(!s||innerWidth>820)return;addEventListener('scroll',function(){s.style.display=scrollY>500?'flex':'none'},{passive:true})})();</script>
	<?php
	return ob_get_clean();
} );

/* Fix plans are personal: keep them out of Google. */
add_filter( 'wp_robots', function ( $r ) {
	if ( is_page( 'website-fix' ) ) { $r['noindex'] = true; $r['nofollow'] = true; }
	return $r;
} );
