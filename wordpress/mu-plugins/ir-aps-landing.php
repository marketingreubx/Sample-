<?php
/**
 * Plugin Name: IR AI Profit System landing pages
 * Description: Two sales pages for the AI Profit System. /get-ai-profit-system/ sells with Paystack inline checkout (live keys from the WooCommerce Paystack settings): the payment is verified on the server, an account is created or found for the buyer's email, access is granted and new buyers are logged straight into the dashboard. /ai-profit-system-for-freelancers/ uses a different angle and sends buyers to the Selar page.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

const IR_APS_SELAR = 'https://selar.com/aiprofitsystem';

function ir_aps_price() {
	$p = function_exists( 'wc_get_product' ) ? wc_get_product( 1643 ) : null;
	return [ (int) ( $p ? $p->get_price() : 15000 ), (int) ( $p ? $p->get_regular_price() : 35000 ) ];
}
function ir_aps_pk() {
	$s = (array) get_option( 'woocommerce_paystack_settings', [] );
	return ( ( $s['testmode'] ?? 'no' ) === 'yes' ) ? (string) ( $s['test_public_key'] ?? '' ) : (string) ( $s['live_public_key'] ?? '' );
}
function ir_aps_img( $id, $size = 'large' ) { return esc_url( (string) wp_get_attachment_image_url( $id, $size ) ); }

/* ------------------------------------------------------------ */
/* Payment: verify on the server, then grant access             */
/* ------------------------------------------------------------ */
foreach ( [ 'wp_ajax_ir_aps_paid', 'wp_ajax_nopriv_ir_aps_paid' ] as $hk ) {
	add_action( $hk, function () {
		$ref = preg_replace( '/[^A-Za-z0-9_.\-]/', '', (string) wp_unslash( $_POST['ref'] ?? '' ) );
		if ( $ref === '' || ! function_exists( 'ir_pb_ps_get' ) || ! function_exists( 'ir_pp_grant' ) ) { wp_send_json( [ 'ok' => false, 'err' => 'We could not confirm the payment. Message me on WhatsApp and I will sort it out.' ] ); }
		$used = (array) get_option( 'ir_aps_refs', [] );
		if ( isset( $used[ $ref ] ) ) { wp_send_json( [ 'ok' => true, 'go' => function_exists( 'ir_pp_url' ) ? ir_pp_url() : home_url( '/members/prompts/' ), 'msg' => 'Payment already confirmed. Check your email for your login link.' ] ); }
		$tx = ir_pb_ps_get( '/transaction/verify/' . rawurlencode( $ref ) );
		[ $price ] = ir_aps_price();
		$okmeta = false;
		foreach ( (array) ( $tx['metadata']['custom_fields'] ?? [] ) as $f ) { if ( ( $f['variable_name'] ?? '' ) === 'product' && stripos( (string) ( $f['value'] ?? '' ), 'profit system' ) !== false ) { $okmeta = true; } }
		if ( ! is_array( $tx ) || ( $tx['status'] ?? '' ) !== 'success' || ( $tx['currency'] ?? '' ) !== 'NGN' || (int) ( $tx['amount'] ?? 0 ) < $price * 100 || ! $okmeta ) {
			wp_send_json( [ 'ok' => false, 'err' => 'We could not confirm this payment yet. If you were charged, message me on WhatsApp with your email and I will give you access right away.' ] );
		}
		$c = (array) ( $tx['customer'] ?? [] );
		$name = '';
		foreach ( (array) ( $tx['metadata']['custom_fields'] ?? [] ) as $f ) { if ( ( $f['variable_name'] ?? '' ) === 'name' ) { $name = (string) ( $f['value'] ?? '' ); } }
		$parts = preg_split( '/\s+/', trim( $name ), 2 );
		[ $uid, $created ] = ir_pb_user_for_email( (string) ( $c['email'] ?? '' ), $parts[0] ?? '', $parts[1] ?? '' );
		if ( ! $uid ) { wp_send_json( [ 'ok' => false, 'err' => 'Payment confirmed, but we could not create your account. Message me on WhatsApp and I will finish it for you.' ] ); }
		$used[ $ref ] = $uid; update_option( 'ir_aps_refs', $used, false );
		ir_pp_grant( $uid, 'paystack:' . $ref, true, (bool) $created );
		if ( $created ) { wp_set_current_user( $uid ); wp_set_auth_cookie( $uid, true ); }
		wp_mail( get_option( 'admin_email' ), 'New sale: AI Profit System (' . ( $c['email'] ?? '' ) . ')', '<p>New AI Profit System sale through the landing page.</p><p>Email: ' . esc_html( $c['email'] ?? '' ) . '<br>Name: ' . esc_html( $name ) . '<br>Amount: &#8358;' . number_format( (int) ( $tx['amount'] ?? 0 ) / 100 ) . '<br>Reference: ' . esc_html( $ref ) . '</p>', [ 'Content-Type: text/html; charset=UTF-8' ] );
		wp_send_json( [ 'ok' => true, 'go' => $created ? ( function_exists( 'ir_pp_url' ) ? ir_pp_url() : home_url( '/members/prompts/' ) ) : wp_login_url( function_exists( 'ir_pp_url' ) ? ir_pp_url() : home_url( '/members/prompts/' ) ), 'msg' => $created ? 'Payment confirmed. Opening your dashboard now. Your login details are also in your email.' : 'Payment confirmed. Log in with ' . ( $c['email'] ?? 'your email' ) . ' to open your dashboard. Your access email is on its way.' ] );
	} );
}

/* ------------------------------------------------------------ */
/* Routing: the two pages render their own focused template     */
/* ------------------------------------------------------------ */
add_action( 'template_redirect', function () {
	$path = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );
	if ( $path === 'get-ai-profit-system' ) { do_action( 'litespeed_control_set_nocache', 'aps' ); status_header( 200 ); echo ir_aps_page( 'pay' ); exit; } // phpcs:ignore
	if ( $path === 'ai-profit-system-for-freelancers' ) { status_header( 200 ); echo ir_aps_page( 'selar' ); exit; } // phpcs:ignore
}, 1 );

function ir_aps_icon( $n ) {
	$p = [
		'check' => '<path d="M20 6 9 17l-5-5"/>',
		'x'     => '<path d="M18 6 6 18M6 6l12 12"/>',
		'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'lock'  => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
		'bolt'  => '<path d="M13 2 4 14h7l-1 8 9-12h-7z"/>',
		'user'  => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'search'=> '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
		'copy'  => '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
		'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'star'  => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
		'chat'  => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/>',
		'grid'  => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
		'video' => '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="m16 10 5-3v10l-5-3z"/>',
		'refresh' => '<path d="M20 11a8 8 0 0 0-14.9-4M4 4v4h4M4 13a8 8 0 0 0 14.9 4M20 20v-4h-4"/>',
		'plus'  => '<path d="M12 5v14M5 12h14"/>',
		'chev'  => '<path d="m6 9 6 6 6-6"/>',
	];
	$fill = $n === 'star' ? 'currentColor' : 'none';
	return '<svg class="i" viewBox="0 0 24 24" width="20" height="20" fill="' . $fill . '" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ( $p[ $n ] ?? '' ) . '</svg>';
}

function ir_aps_reviews() {
	return [
		[ 'Lola M.', 'I call you boss for a reason. You really outdid yourself with this one. This is beautiful and so easy to navigate. I love the "Open in ChatGPT" and the "Fill in the brackets"... everything screams intentionality.' ],
		[ 'Miss T', 'I used the prompt to create a calendar and my client loved it!!! She was so impressed.' ],
		[ 'Blessing', 'I used one of the prompts for a client, and he loved it. I tweaked it a bit so it would fit in perfectly. These prompts actually make things very easy if you know the results you are meant to get.' ],
		[ 'Precious', 'I like the fact that it gave me content ideas for 30 days on how to start and build my brand. I also don\'t have to start thinking of what content to create when I want to post on social media.' ],
		[ 'Adedayo', 'I\'ve been using your prompt hack effectively and I\'m seeing results really, to be honest. Even with my busy schedule, it\'s still helping me one way or the other.' ],
		[ 'Presh', 'I went through the AI prompt course briefly today and I must say you did a really good thing with the course. I can\'t even wait to start making use of them. You touched almost everything needed.' ],
		[ 'Ololade', 'Na wetin I dey use pass... and the comment writer.' ],
		[ 'Mav', 'Guyyy! Why are you not making noise about this on TikTok? If you can do so much with AI, this is the time you should be pushing it like your whole life depends on it!' ],
		[ 'Salaudeen', 'Already going through it. I can say you finished it all.' ],
		[ 'Ayomide', 'Fascinating. You too sabi these prompts of a thing oo.' ],
		[ 'A buyer', 'You really did a thing with those prompts, cuz the ideas I have gotten ehn. Thank you.' ],
		[ 'A buyer', 'Yes I have. I was looking through the pack, that\'s why I hadn\'t replied. It really does have everything I\'ll need.' ],
	];
}


/* Countdown: a fixed date set in option ir_aps_deadline wins, otherwise the offer resets every Sunday 23:59 Lagos time. */
function ir_aps_deadline() {
	$opt = (int) get_option( 'ir_aps_deadline', 0 );
	if ( $opt > time() ) { return $opt; }
	return ( new DateTimeImmutable( 'sunday this week 23:59:59', new DateTimeZone( 'Africa/Lagos' ) ) )->getTimestamp();
}

/* Review screenshots: any media file whose title starts with "aps-review", in title order. */
function ir_aps_shots() {
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type='attachment' AND post_mime_type LIKE 'image/%' AND post_title LIKE 'aps-review%' ORDER BY CAST(SUBSTRING_INDEX(post_title,'-',-1) AS UNSIGNED), post_title" );
	return array_map( 'intval', (array) $ids );
}


function ir_aps_head( $title, $desc, $fonts ) {
	return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $title ) . '</title><meta name="description" content="' . esc_attr( $desc ) . '"><meta property="og:title" content="' . esc_attr( $title ) . '"><meta property="og:description" content="' . esc_attr( $desc ) . '"><meta property="og:image" content="' . ir_aps_img( 2942, 'full' ) . '"><link rel="icon" href="' . esc_url( get_site_icon_url( 64 ) ) . '"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?' . $fonts . '&display=swap">';
}

/* Countdown boxes. $style: dark (navy + yellow), red (red + white), light (white on red section) */
function ir_aps_cd( $style ) {
	$o = '<div class="cd cd-' . $style . '" data-cd>';
	foreach ( [ 'd' => 'Days', 'h' => 'Hrs', 'm' => 'Min', 's' => 'Sec' ] as $k => $l ) { $o .= '<div><b data-' . $k . '>00</b><span>' . $l . '</span></div>'; }
	return $o . '</div>';
}

/* Review screenshots, or typed review cards until screenshots are uploaded. */
function ir_aps_shotlist( $ids, $cls = 'shot' ) {
	$o = '';
	foreach ( $ids as $s ) { $o .= '<a class="' . $cls . '" href="' . ir_aps_img( $s, 'full' ) . '" data-lb><img src="' . ir_aps_img( $s, 'large' ) . '" alt="Review from an AI Profit System buyer" loading="lazy"></a>'; }
	return $o;
}
function ir_aps_textrevs( $list, $cls = 'shot tr' ) {
	$o = '';
	foreach ( $list as $q ) { $o .= '<div class="' . $cls . '"><div class="trh"><span class="tav">' . esc_html( mb_substr( $q[0], 0, 1 ) ) . '</span><b>' . esc_html( $q[0] ) . '</b></div><p>' . esc_html( $q[1] ) . '</p></div>'; }
	return $o;
}

function ir_aps_js() {
	return '<div class="lb" id="apsLb"><img alt=""></div><script>(function(){var end=' . ( ir_aps_deadline() * 1000 ) . ';function p(n){return n<10?"0"+n:""+n}function t(){var s=Math.max(0,Math.floor((end-Date.now())/1000)),v={d:p(Math.floor(s/86400)),h:p(Math.floor(s%86400/3600)),m:p(Math.floor(s%3600/60)),s:p(s%60)};document.querySelectorAll("[data-cd]").forEach(function(c){for(var k in v){var e=c.querySelector("[data-"+k+"]");if(e)e.textContent=v[k]}})}t();setInterval(t,1000);var lb=document.getElementById("apsLb");document.querySelectorAll("[data-lb]").forEach(function(a){a.addEventListener("click",function(e){e.preventDefault();lb.querySelector("img").src=a.href;lb.classList.add("on")})});lb.addEventListener("click",function(){lb.classList.remove("on")});document.querySelectorAll("[data-more]").forEach(function(b){b.addEventListener("click",function(){document.querySelectorAll(".more").forEach(function(x){x.classList.remove("more")});b.remove()})})})();</script>';
}

function ir_aps_page( $v ) {
	[ $price, $was ] = ir_aps_price();
	$ctx = [
		'n'     => '&#8358;' . number_format( $price ),
		'w'     => '&#8358;' . number_format( $was ),
		'nk'    => '&#8358;' . round( $price / 1000 ) . 'k',
		'price' => $price,
		'shots' => ir_aps_shots(),
		'end'   => wp_date( 'l', ir_aps_deadline(), new DateTimeZone( 'Africa/Lagos' ) ),
		'revs'  => ir_aps_reviews(),
	];
	ob_start();
	if ( $v === 'pay' ) { ir_aps_page_pay( $ctx ); } else { ir_aps_page_selar( $ctx ); }
	return ob_get_clean();
}

/* ================================================================== */
/* Version A: Paystack. Long-form letter with phases, honest check,    */
/* stacked reviews, curriculum band, ticket box.                       */
/* ================================================================== */
function ir_aps_page_pay( $c ) {
	extract( $c ); // phpcs:ignore
	$I = 'ir_aps_icon';
	$cta = function ( $label = 'Get instant access now', $sub = 'Click here to get the system before the price goes up.' ) use ( $I ) {
		return '<a class="cta" href="#ticket" data-buy>' . esc_html( $label ) . ' ' . $I( 'arrow' ) . '<small>' . esc_html( $sub ) . '</small></a>';
	};
	$top = array_slice( $shots, 0, 4 ); $mid = array_slice( $shots, 4, 4 ); $rest = array_slice( $shots, 8 );
	echo ir_aps_head( 'AI Profit System: stop guessing what to type into ChatGPT', '3,000+ ready prompts, AI tools and 100+ Claude Skills in one dashboard. Pay once, get access in two minutes.', 'family=Archivo:wght@700;800;900&family=Inter:wght@400;500;600;700;800&family=Source+Serif+4:ital,wght@0,400;0,600;1,400' ); // phpcs:ignore
	?>
<style>
*{box-sizing:border-box}html{-webkit-text-size-adjust:100%;scroll-behavior:smooth}body{margin:0;background:#fff;color:#111827;font:400 18px/1.6 Inter,-apple-system,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased;overflow-x:hidden}img{max-width:100%;display:block}a{color:inherit}
.col{max-width:700px;margin:0 auto;padding:0 20px}.c{text-align:center}
.hd{font-family:Archivo,Inter,sans-serif;font-weight:900;letter-spacing:-.01em;line-height:1.12;margin:0}
.serif p,.serif li{font-family:"Source Serif 4",Georgia,serif;font-size:19.5px;line-height:1.72;color:#374151}.serif p{margin:0 0 22px}.serif b{color:#111827;font-weight:600}
.badge{display:inline-flex;align-items:center;gap:8px;border:2px solid #DC2626;color:#DC2626;font-weight:800;font-size:13.5px;letter-spacing:.06em;text-transform:uppercase;padding:8px 14px;margin:26px 0 22px}.badge i{width:10px;height:10px;border-radius:50%;background:#DC2626;animation:pl 1.4s infinite}@keyframes pl{50%{opacity:.25}}
.av{width:104px;height:104px;border-radius:50%;object-fit:cover;margin:0 auto 14px;box-shadow:0 10px 30px -10px rgba(0,0,0,.35)}.nm{font-family:Archivo;font-weight:800;font-size:15px;letter-spacing:.16em;text-transform:uppercase;margin:0}.role{font-family:"Source Serif 4",serif;color:#6B7280;font-size:16px;margin:4px 0 26px}
h1.hd{font-size:clamp(34px,7.4vw,54px)}h1 .u{color:#1D4ED8;text-decoration:underline;text-decoration-color:#FACC15;text-decoration-thickness:5px;text-underline-offset:7px}
.ba{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:30px 0 0}.ba>div{position:relative;border:1px solid #E5E7EB;border-radius:12px;padding:40px 16px 16px;background:#F9FAFB;text-align:left}.ba .tag{position:absolute;top:10px;left:10px;font-size:11.5px;font-weight:800;letter-spacing:.06em;color:#fff;padding:4px 8px;border-radius:4px}.ba .bf .tag{background:#DC2626}.ba .af .tag{background:#16A34A}.ba .q{font-family:"Source Serif 4",serif;font-size:16.5px;line-height:1.5;margin:0 0 10px}.ba .r{font-size:14.5px;color:#6B7280;margin:0}.ba .af{background:#F0FDF4;border-color:#BBF7D0}
.cap{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:12px 0 0;font-size:14.5px;color:#6B7280;text-align:center}.cap b{display:block;color:#111827;font-size:15.5px}
.bar{background:#0F172A;color:#fff;border-radius:12px;padding:18px;text-align:center;font-weight:700;font-size:18px;margin:18px 0 0}.bar em{font-style:normal;color:#FACC15}
.intro{font-size:22px;line-height:1.5;text-align:center;margin:34px 0 30px;font-weight:500}
.cta{display:block;text-align:center;text-decoration:none;background:linear-gradient(180deg,#F59E0B,#EA580C);color:#fff;border:2px solid #9A3412;border-radius:8px;box-shadow:0 6px 0 #9A3412,0 18px 30px -12px rgba(234,88,12,.6);padding:20px 18px 16px;font-family:Archivo;font-weight:900;font-size:clamp(19px,4.6vw,23px);letter-spacing:.05em;text-transform:uppercase;cursor:pointer;transition:transform .12s}.cta:active{transform:translateY(4px);box-shadow:0 2px 0 #9A3412}.cta .i{width:22px;height:22px;display:inline;vertical-align:-3px}.cta small{display:block;font-family:Inter;font-weight:500;font-size:15px;letter-spacing:0;text-transform:none;opacity:.95;margin-top:6px}
.cdl{color:#DC2626;font-weight:700;font-size:17px;margin:34px 0 12px;text-align:center}.cd{display:flex;justify-content:center;gap:10px}.cd div{width:76px;border-radius:10px;padding:10px 0 8px;text-align:center}.cd b{display:block;font-family:Archivo;font-weight:900;font-size:34px;line-height:1.05;font-variant-numeric:tabular-nums}.cd span{font-size:11.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase}.cd-dark div{background:#0F172A;box-shadow:0 6px 0 #334155}.cd-dark b{color:#FACC15}.cd-dark span{color:#94A3B8}.cds{text-align:center;font-size:15.5px;font-weight:600;margin:14px 0 0}
.att{background:#FEF9C3;border-left:6px solid #F59E0B;padding:20px 22px;font-weight:600;font-size:17.5px;line-height:1.55;margin:30px 0 0}.att b{color:#DC2626}
.sec{padding:64px 0}.grey{background:#F9FAFB}
.stars{display:flex;justify-content:center;gap:4px;color:#F59E0B;margin:0 0 10px}.stars .i{width:24px;height:24px}
h2.hd{font-size:clamp(28px,6vw,40px);margin:0 0 18px}h2 .r{color:#DC2626}h2 .ul{text-decoration:underline;text-decoration-color:#DC2626;text-decoration-thickness:3px;text-underline-offset:5px}
.shot{display:block;border:1px solid #E5E7EB;border-radius:14px;overflow:hidden;margin:0 0 16px;background:#0b141a;box-shadow:0 14px 30px -18px rgba(0,0,0,.4);cursor:zoom-in}.shot img{width:100%;height:auto}
.tr{background:#fff;padding:20px 22px;cursor:default;text-align:left}.trh{display:flex;align-items:center;gap:12px;margin:0 0 10px}.tav{width:40px;height:40px;border-radius:50%;background:#DCF8C6;color:#075E54;display:grid;place-items:center;font-weight:800}.tr p{margin:0;font-size:18px;line-height:1.6}
.tap{text-align:center;font-size:15.5px;font-weight:600;margin:6px 0 0}.tap a{color:#1D4ED8}
.phase,.serif p.phase{font-family:Archivo;font-weight:800;font-size:14px;letter-spacing:.18em;text-transform:uppercase;color:#9CA3AF;margin:0 0 14px}
.bl{border-left:4px solid #111827;padding:4px 0 4px 20px;margin:0 0 26px}.bl p{margin:0 0 4px}
.hl{background:#FDE68A;padding:1px 5px;font-weight:700;color:#111827}
.ast{text-align:center;color:#D1D5DB;letter-spacing:.6em;font-size:24px;margin:40px 0}
.honest{border:2px dashed #9CA3AF;box-shadow:10px 10px 0 #111827;padding:26px 24px;margin:10px 10px 34px 0;background:#fff}.honest h3{font-family:Archivo;font-weight:800;font-size:21px;margin:0 0 12px;display:flex;align-items:center;gap:10px}.honest h3 .i{width:24px;height:24px;color:#DC2626}.honest ul{list-style:none;padding:0;margin:0 0 26px}.honest ul:last-child{margin:0}.honest li{position:relative;padding-left:28px;margin:0 0 12px;font-size:17.5px;line-height:1.55;color:#374151}.honest li .i{position:absolute;left:0;top:3px;width:19px;height:19px;color:#DC2626}
.cmp{border-radius:4px;padding:24px;margin:0 0 20px}.cmp h3{font-family:Archivo;font-weight:800;font-size:21px;margin:0 0 16px}.cmp ul{list-style:none;padding:0;margin:0}.cmp li{position:relative;padding-left:32px;margin:0 0 14px;font-size:17.5px;line-height:1.5}.cmp li .i{position:absolute;left:0;top:3px;width:20px;height:20px}.cmp.bad{background:#F9FAFB;border-top:4px solid #DC2626}.cmp.bad .i{color:#DC2626}.cmp.bad li{color:#4B5563}.cmp.good{background:#EFF6FF;border:2px solid #1D4ED8}.cmp.good h3{color:#1D4ED8}.cmp.good .i{color:#16A34A}.cmp.good li{font-weight:700;color:#1E3A8A}
.note{border-left:3px solid #D1D5DB;padding:4px 0 4px 18px;font-family:"Source Serif 4",serif;font-style:italic;font-size:17px;color:#4B5563;margin:30px 0}.note b{font-style:normal;color:#111827}
.dark{background:#0F172A;color:#fff;padding:64px 0}.dark .phase{color:#FACC15}.dark h2{color:#fff}.dark .sub{color:#CBD5E1;font-size:19px;margin:0 0 30px}
.part{border-left:4px solid #FACC15;padding:4px 0 4px 20px;margin:0 0 34px}.part .pl{font-family:Archivo;font-weight:800;font-size:14px;letter-spacing:.14em;color:#FACC15;margin:0 0 6px}.part h3{font-family:Archivo;font-weight:800;font-size:23px;line-height:1.25;margin:0 0 14px;padding-bottom:14px;border-bottom:1px solid #1E293B}.part p{font-family:"Source Serif 4",serif;font-size:18px;line-height:1.7;color:#CBD5E1;margin:0 0 12px}.part .tags{font-size:12.5px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#64748B}
.part.hi{background:#fff;color:#111827;border:0;border-top:4px solid #16A34A;padding:24px}.part.hi .pl{color:#16A34A}.part.hi h3{border-color:#E5E7EB}.part.hi p{color:#374151}.part.hi .red{display:inline-block;background:#DC2626;color:#fff;font-size:11px;letter-spacing:.08em;padding:3px 8px;border-radius:3px;margin-left:8px;vertical-align:2px}
.part.gold{background:#FACC15;color:#111827;border:0;padding:24px;margin:0}.part.gold h3{border:0;padding:0;margin:0 0 10px}.part.gold p{color:#1F2937}
.del{margin:30px 0 0}.del>div{margin:0 0 26px}.del h3{font-family:Archivo;font-weight:800;font-size:21px;margin:0 0 6px;display:flex;gap:12px;align-items:center}.del h3 .i{width:24px;height:24px;color:#1D4ED8;flex:none}.del p{margin:0;color:#4B5563;font-size:17.5px}
.fit{border:1px solid #E5E7EB;background:#F9FAFB;padding:24px;margin:0 0 20px}.fit h3{font-family:Archivo;font-weight:800;font-size:21px;margin:0 0 16px;padding-bottom:14px;border-bottom:1px solid #E5E7EB;display:flex;gap:8px;align-items:center}.fit ul{list-style:none;padding:0;margin:0}.fit li{position:relative;padding-left:34px;margin:0 0 16px;font-size:17.5px;line-height:1.5}.fit li .i{position:absolute;left:0;top:3px;width:20px;height:20px}.fit.y h3,.fit.y .i{color:#16A34A}.fit.n h3,.fit.n .i{color:#DC2626}
.kick{font-family:Archivo;font-weight:800;font-size:14px;letter-spacing:.18em;text-transform:uppercase;color:#9CA3AF;margin:0 0 8px}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:26px 0 0}.grid2 .shot{margin:0}.grid2 .tr{padding:16px}.grid2 .tr p{font-size:16px}.more{display:none!important}
.navy{display:inline-block;background:#0F172A;color:#fff;border:0;border-radius:8px;padding:16px 26px;font:700 17px Inter;cursor:pointer;margin:22px 0 0}
.ticket{border:2px dashed #9CA3AF;box-shadow:10px 10px 0 #111827;background:#fff;padding:26px 22px;margin:0 10px 0 0}.ticket .dt{color:#DC2626;font-weight:700;font-size:14px;letter-spacing:.08em;text-transform:uppercase;text-align:center;margin:0 0 18px}.ticket h2{color:#DC2626;text-align:center}.price{border:1px solid #E5E7EB;padding:22px 16px;text-align:center;margin:24px 0}.price .pl{font-weight:800;font-size:14px;letter-spacing:.1em;text-transform:uppercase;margin:0}.price .big{font-family:Archivo;font-weight:900;font-size:58px;line-height:1.1;margin:6px 0}.price .rs{color:#DC2626;font-weight:700;font-size:16px;margin:0 0 10px}.price .inc{color:#16A34A;font-weight:800;font-size:14.5px;letter-spacing:.06em;text-transform:uppercase;margin:0}
.ready{background:#0F172A;color:#fff;border-top:5px solid #16A34A;padding:26px 20px;text-align:center}.ready h3{font-family:Archivo;font-weight:900;font-size:22px;letter-spacing:.06em;color:#FACC15;margin:0 0 10px}.ready p{color:#CBD5E1;font-size:16.5px;margin:0 0 20px}.ready .sm{font-size:14px;color:#94A3B8;margin:16px 0 0}
.faq details{border-bottom:1px solid #E5E7EB;padding:20px 0}.faq summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;gap:14px;font-family:Archivo;font-weight:800;font-size:19px;line-height:1.35}.faq summary::-webkit-details-marker{display:none}.faq summary .i{flex:none;color:#6B7280;transition:transform .2s}.faq details[open] summary .i{transform:rotate(180deg)}.faq p{margin:12px 0 0;color:#4B5563;font-size:17.5px}
.close{background:#F3F4F6;border-top:4px solid #0F172A;padding:30px 22px}.close .pre{font-weight:700;text-align:center;font-size:17px;margin:0 0 18px;padding-bottom:18px;border-bottom:1px solid #D1D5DB}.close h2{font-size:clamp(30px,7vw,42px);text-transform:uppercase;text-align:center}.close .txt{text-align:center;color:#4B5563;font-size:18px;margin:0 0 26px}.close .caps{text-align:center;font-size:13px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#16A34A;margin:16px 0 30px}
.quote{background:#fff;border-left:4px solid #1D4ED8;padding:26px 24px}.quote p{font-family:"Source Serif 4",serif;font-style:italic;font-size:19px;line-height:1.6;margin:0 0 14px}.quote b{font-family:Archivo;font-size:14px;letter-spacing:.14em;text-transform:uppercase}
.foot{text-align:center;padding:30px 20px 40px;font-size:13.5px;letter-spacing:.06em;text-transform:uppercase;color:#9CA3AF}.foot a{color:#6B7280}
.modal{position:fixed;inset:0;z-index:60;background:rgba(15,23,42,.7);display:none;align-items:center;justify-content:center;padding:16px}.modal.on{display:flex}.mbox{background:#fff;border-radius:16px;width:100%;max-width:460px;padding:30px;position:relative}.mbox h3{font-family:Archivo;font-weight:900;font-size:24px;margin:0 0 8px}.mbox p{margin:0 0 18px;color:#4B5563;font-size:16.5px}.mbox label{display:block;font-size:15.5px;font-weight:700;margin:0 0 6px}.mbox input{width:100%;border:2px solid #E5E7EB;border-radius:10px;padding:15px;font:500 17px Inter;margin:0 0 16px;outline:0}.mbox input:focus{border-color:#1D4ED8}.mx{position:absolute;top:12px;right:12px;background:none;border:0;cursor:pointer;color:#6B7280;padding:6px}.merr{color:#B91C1C;font-size:15.5px;margin:10px 0 0}.mok{background:#ECFDF3;color:#067647;border-radius:10px;padding:14px 16px;font-size:16.5px;font-weight:600}.mbox .cta{width:100%;font-size:19px}
.lb{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.9);display:none;align-items:center;justify-content:center;padding:16px;cursor:zoom-out}.lb.on{display:flex}.lb img{max-height:92vh;width:auto;border-radius:10px}
@media(max-width:520px){.ba .q{font-size:15px}.cd div{width:70px}.cd b{font-size:30px}.grid2{gap:8px}}
</style></head><body>

<div class="col c">
	<div class="badge"><i></i>This week only · <?php echo $n; // phpcs:ignore ?> · Instant access</div>
	<img class="av" src="<?php echo ir_aps_img( 2635, 'medium' ); ?>" alt="Igho Reuben">
	<p class="nm">Igho Reuben</p>
	<p class="role">Social media manager · Creator of the AI Profit System</p>
	<h1 class="hd">I Stopped Writing Prompts From Scratch. <span class="u">Now 3,000+ Ready Prompts Do My Content, Captions and Client Work In Minutes.</span></h1>

	<div class="ba">
		<div class="bf"><span class="tag">BEFORE</span><p class="q">"Write a caption for my skincare brand."</p><p class="r">Flat, generic answer. 30 minutes of rewording.</p></div>
		<div class="af"><span class="tag">AFTER</span><p class="q">One tap. A prompt already filled with my brand, my audience and my offer.</p><p class="r">A caption I can post, in seconds.</p></div>
	</div>
	<div class="cap"><div>What I used to type.<b>Generic answers</b></div><div>What I use now.<b>Work I can post</b></div></div>
	<div class="bar">That is the difference between <em>guessing</em> and having a system.</div>

	<p class="intro">Now I'm giving you the exact prompts I use for my own clients, so you can get the same results from ChatGPT starting today.</p>
	<?php echo $cta(); // phpcs:ignore ?>
	<p class="cdl">This price ends <?php echo esc_html( $end ); ?> at 11:59 PM</p>
	<?php echo ir_aps_cd( 'dark' ); // phpcs:ignore ?>
	<p class="cds">One payment · Access in 2 minutes · Free updates</p>
	<div class="att" style="text-align:left"><b>ATTENTION:</b> The AI Profit System is <?php echo $n; // phpcs:ignore ?> this week only. The normal price is <?php echo $w; // phpcs:ignore ?>, and it goes back up when the timer hits zero. Pay once and keep it for life.</div>
</div>

<section class="sec"><div class="col">
	<div class="stars"><?php echo str_repeat( $I( 'star' ), 5 ); // phpcs:ignore ?></div>
	<h2 class="hd c">See what buyers are saying</h2>
	<?php echo $top ? ir_aps_shotlist( $top ) : ir_aps_textrevs( array_slice( $revs, 0, 4 ) ); // phpcs:ignore ?>
	<p class="tap">Tap any review to read it in full · <a href="#more">see many more buyer reviews ↓</a></p>
</div></section>

<section class="sec grey"><div class="col serif">
	<p class="phase">Phase 1: The problem</p>
	<h2 class="hd">Everyone is using ChatGPT.<br><span class="r">Almost nobody is getting good answers.</span></h2>
	<p>Here's what's actually happening out there...</p>
	<div class="bl"><p><b>They type one short line and hope for the best.</b></p><p>"Write me a caption." "Give me content ideas." Then they wonder why the answer sounds like everyone else's.</p></div>
	<div class="bl"><p><b>They save prompt lists they never use.</b></p><p>Hundreds of "best ChatGPT prompts" posts, screenshotted and forgotten in the gallery.</p></div>
	<div class="bl"><p><b>They spend longer fixing the answer than writing it themselves.</b></p><p>Thirty minutes of rewording later, they give up and go back to doing it manually.</p></div>
	<div class="bl"><p><b>They decide AI "doesn't work" for their business.</b></p><p>Meanwhile other people in the same niche are posting daily, replying faster and landing clients with the same free app.</p></div>
	<p style="font-family:Inter;font-size:20px;color:#111827;font-weight:700">The real problem? They're <span class="hl">ASKING</span> AI. Not <span class="hl">INSTRUCTING</span> it.</p>
	<p>That difference is everything. A question gets you a guess. A proper prompt, with your business, your audience and the exact result you want, gets you work you can use.</p>
	<div class="ast">* * *</div>
	<p class="phase">Phase 2: The story</p>
	<h2 class="hd">What happened when I stopped guessing</h2>
	<p>I manage social media for skincare brands and clinics, and I train social media managers. For years, every calendar, caption and script came from me. There were never enough hours.</p>
	<p>When I started using AI properly, I didn't just save time. I started saving every prompt that gave me a great result on a real client account. Captions. Content calendars. Reel scripts. Proposals. DMs.</p>
	<p>Then something started happening. The people I trained saw my results and kept asking the same question: <i>"Reuben, what exactly are you typing? Can I have it?"</i></p>
	<p><b>That's what built the AI Profit System.</b></p>
	<div class="ast">* * *</div>
	<p class="phase">The honest check</p>
	<h2 class="hd">How to know you <span class="ul">actually</span> need this</h2>
	<p>Forget the hype for a minute. Read these slowly and count how many sound like your normal week.</p>
	<div class="honest">
		<h3><?php echo $I( 'clock' ); // phpcs:ignore ?>Your time is draining</h3>
		<ul><li><?php echo $I( 'check' ); // phpcs:ignore ?>You sit down to post and spend an hour deciding what to post.</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>One caption takes you longer than it should, every single time.</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>Content planning eats your evenings and weekends.</li></ul>
		<h3><?php echo $I( 'search' ); // phpcs:ignore ?>Your content is invisible</h3>
		<ul><li><?php echo $I( 'check' ); // phpcs:ignore ?>You post, and it sounds like everyone else in your niche.</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>You go quiet for days because you ran out of ideas.</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>Your hooks don't stop the scroll, so your best work gets no views.</li></ul>
		<h3><?php echo $I( 'bolt' ); // phpcs:ignore ?>You are leaving money on the table</h3>
		<ul><li><?php echo $I( 'check' ); // phpcs:ignore ?>People view your page but don't understand what you sell.</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>Your DMs and proposals are written on the spot, so they don't convert.</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>You turn down work, or undercharge, because you have no time.</li></ul>
		<h3><?php echo $I( 'user' ); // phpcs:ignore ?>You are the bottleneck</h3>
		<ul><li><?php echo $I( 'check' ); // phpcs:ignore ?>Nothing gets written unless you personally sit down and write it. Every task waits for you.</li></ul>
	</div>
	<p style="font-family:Inter;font-weight:700;color:#111827;font-size:20px">If you counted two or more, hear this: you don't need to "work harder" or buy another course. You need prompts that already know what to say. That is exactly what this is.</p>
	<div class="ast">* * *</div>
	<p class="phase">The core difference</p>
	<h2 class="hd">Using ChatGPT vs. having a prompt system.<br>These are <span class="ul">not</span> the same thing.</h2>
	<div class="cmp bad"><h3>What most people are doing</h3><ul>
		<li><?php echo $I( 'x' ); // phpcs:ignore ?>Typing one-line questions into ChatGPT</li><li><?php echo $I( 'x' ); // phpcs:ignore ?>Copying random prompts from Twitter threads</li><li><?php echo $I( 'x' ); // phpcs:ignore ?>Explaining their business again in every chat</li><li><?php echo $I( 'x' ); // phpcs:ignore ?>Getting generic outputs that sound like everyone else</li><li><?php echo $I( 'x' ); // phpcs:ignore ?>Spending hours "fixing" AI work</li><li><?php echo $I( 'x' ); // phpcs:ignore ?>Closing the laptop with nothing posted</li></ul></div>
	<div class="cmp good"><h3>What you'll be doing with the AI Profit System</h3><ul>
		<li><?php echo $I( 'check' ); // phpcs:ignore ?>Picking a ready prompt for the exact task in front of you</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>Having your business details filled in automatically</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>Opening it in ChatGPT, Claude or Gemini with one tap</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>Getting outputs so specific they need little or no editing</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>Planning a full month of content in one sitting</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>Delivering client work faster and taking on more of it</li></ul></div>
	<div class="note"><b>A quick note:</b> Most prompt packs online are written by people who don't run social media for real businesses. Every prompt in this system was tested on real client accounts. That's a completely different kind of prompt.</div>
</div></section>

<section class="dark"><div class="col">
	<p class="phase">What's inside</p>
	<h2 class="hd">The AI Profit System</h2>
	<p class="sub">One private dashboard. Everything you need to get great work out of AI, on your phone or laptop.</p>
	<div class="part"><p class="pl">PART 01</p><h3>3,000+ Ready Prompts in 50+ Categories</h3><p>Social media, content ideas, captions, hooks, Reel scripts, sales pages, offers, ads, emails, proposals, DMs and running your business. Search any task and the right prompt is there.</p><p class="tags">Tags: Content · Sales · Client work · Business</p></div>
	<div class="part"><p class="pl">PART 02</p><h3>Fill In Once, Use Everywhere</h3><p>Add your name, business, audience and offer one time. Every prompt fills itself in with your details, so every answer sounds like you. Then tap Open in ChatGPT, Claude or Gemini and the prompt is ready to go.</p><p class="tags">Tags: Personal details · One-tap copy · Works on phone</p></div>
	<div class="part hi"><p class="pl">PART 03 <span class="red">MOST USED</span></p><h3>The AI Tools: Content Cloner, Comment Writer and More</h3><p>Paste any viral Reel or TikTok into the Content Cloner and get why it worked plus your own script. Write real comments with the Comment Writer. Download content, edit Reels, design flyers and build mega prompts in seconds.</p><p class="tags">Tags: Content Cloner · Comment Writer · Downloader · Reel Editor · Flyer Designer</p></div>
	<div class="part"><p class="pl">PART 04</p><h3>100+ Ready-Made Claude Skills</h3><p>Install a skill once and Claude knows exactly how to do that job for you every time, from content calendars to sales copy.</p><p class="tags">Tags: Claude · Skills · Automation</p></div>
	<div class="part gold"><h3><?php echo $I( 'bolt' ); // phpcs:ignore ?> And then: how to turn this into money</h3><p>Once you have the system, you have options. Use it in your own business to post daily and sell more. Or use it to deliver content for clients as a freelancer or social media manager. Businesses everywhere need content every day, and most of them have nobody who can produce it fast. <b>That gap is your opportunity.</b></p></div>
</div></section>

<section class="sec"><div class="col">
	<p class="kick c">The deliverables</p>
	<h2 class="hd c">After 10 minutes inside, you will have...</h2>
	<div class="del">
		<div><h3><?php echo $I( 'user' ); // phpcs:ignore ?>Your business set up once</h3><p>Every prompt now writes for your brand, your audience and your offer.</p></div>
		<div><h3><?php echo $I( 'grid' ); // phpcs:ignore ?>A 30-day content plan</h3><p>Ideas, hooks and formats for the next month, so you never ask "what do I post?" again.</p></div>
		<div><h3><?php echo $I( 'copy' ); // phpcs:ignore ?>A week of captions</h3><p>Written in your voice, ready to schedule.</p></div>
		<div><h3><?php echo $I( 'video' ); // phpcs:ignore ?>Your first cloned Reel script</h3><p>Built from a video that is already working in your niche.</p></div>
		<div><h3><?php echo $I( 'chat' ); // phpcs:ignore ?>Better DMs and proposals</h3><p>Sales messages that explain what you sell and why people should buy.</p></div>
		<div><h3><?php echo $I( 'clock' ); // phpcs:ignore ?>Your evenings back</h3><p>The jobs that used to take hours now take minutes.</p></div>
	</div>
	<div class="ast">* * *</div>
	<h2 class="hd c" style="font-size:26px">And buyers are already using it</h2>
	<p class="c" style="color:#6B7280;margin:0 0 24px">Real results, days after getting access.</p>
	<?php echo $mid ? ir_aps_shotlist( $mid ) : ir_aps_textrevs( array_slice( $revs, 4, 3 ) ); // phpcs:ignore ?>
	<div style="margin-top:30px"><?php echo $cta(); // phpcs:ignore ?></div>
</div></section>

<section class="sec grey"><div class="col">
	<h2 class="hd c">Read this before you buy.</h2>
	<div class="fit y"><h3><?php echo $I( 'check' ); // phpcs:ignore ?>This IS for you if...</h3><ul>
		<li><?php echo $I( 'check' ); // phpcs:ignore ?>You run a business and handle your own content</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>You're a social media manager or freelancer who wants to deliver faster</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>You've tried ChatGPT and felt let down by the answers</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>You're not technical, but you're serious about using AI properly</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>You want to post consistently without burning out</li><li><?php echo $I( 'check' ); // phpcs:ignore ?>You want a system, not another list of tips</li></ul></div>
	<div class="fit n"><h3><?php echo $I( 'x' ); // phpcs:ignore ?>This is NOT for you if...</h3><ul>
		<li><?php echo $I( 'x' ); // phpcs:ignore ?>You're looking for a magic button that does everything</li><li><?php echo $I( 'x' ); // phpcs:ignore ?>You won't open the dashboard and use it</li><li><?php echo $I( 'x' ); // phpcs:ignore ?>You enjoy writing every prompt from scratch</li><li><?php echo $I( 'x' ); // phpcs:ignore ?>You're expecting overnight income with zero effort</li></ul></div>

	<p class="kick c" style="margin-top:50px" id="more">Real people. Real results.</p>
	<h2 class="hd c" style="font-size:28px;margin-bottom:6px">What buyers are saying</h2>
	<p class="c" style="color:#6B7280;margin:0">Unedited reviews from real buyers. Tap any review to zoom in.</p>
	<div class="grid2"><?php
	if ( $rest ) { $i = 0; foreach ( $rest as $s ) { echo ir_aps_shotlist( [ $s ], 'shot' . ( ++$i > 4 ? ' more' : '' ) ); } } // phpcs:ignore
	else { $i = 0; foreach ( array_slice( $revs, 7 ) as $q ) { echo ir_aps_textrevs( [ $q ], 'shot tr' . ( ++$i > 4 ? ' more' : '' ) ); } } // phpcs:ignore
	?></div>
	<?php if ( max( count( $rest ), $rest ? 0 : count( $revs ) - 7 ) > 4 ) : ?><div class="c"><button class="navy" type="button" data-more>See all <?php echo $shots ? count( $shots ) : count( $revs ); ?> buyer reviews</button></div><?php endif; ?>
</div></section>

<section class="sec" id="ticket"><div class="col">
	<div class="ticket">
		<p class="dt"><?php echo $I( 'clock' ); // phpcs:ignore ?> This week only · Ends <?php echo esc_html( $end ); ?> 11:59 PM</p>
		<h2 class="hd">Your Access To The AI Profit System. Lock In <?php echo $n; // phpcs:ignore ?> Before The Price Rises.</h2>
		<div class="serif"><p style="text-align:center">The AI Profit System is a one-time payment. Right now it's just <?php echo $n; // phpcs:ignore ?>. When the timer ends, it goes back to <?php echo $w; // phpcs:ignore ?>. <span class="hl">The only question is whether you get it at this price, or pay more for the same thing later.</span></p></div>
		<div class="price">
			<p class="pl">One-time payment · Instant access</p>
			<p class="big"><?php echo $n; // phpcs:ignore ?></p>
			<p class="rs">Goes back to <?php echo $w; // phpcs:ignore ?> when the timer ends</p>
			<p class="inc">3,000+ prompts · 7 AI tools · 100+ Claude Skills</p>
			<p class="cdl" style="margin-top:22px">Price ends in</p>
			<?php echo ir_aps_cd( 'dark' ); // phpcs:ignore ?>
			<p class="cds" style="font-weight:500;color:#6B7280">Access is created automatically the moment you pay.</p>
		</div>
		<div class="ready">
			<h3>READY TO GET ACCESS?</h3>
			<p>Click below, enter your name and email, then pay <?php echo $n; // phpcs:ignore ?>. Your account is created and opened for you automatically.</p>
			<?php echo $cta( 'Get instant access: ' . html_entity_decode( $n ), 'Card, bank transfer or USSD.' ); // phpcs:ignore ?>
			<p class="sm"><?php echo $I( 'lock' ); // phpcs:ignore ?> Secured by Paystack. Your login details are emailed to you.</p>
		</div>
	</div>
</div></section>

<section class="sec" style="padding-top:20px"><div class="col faq">
	<h2 class="hd c">Frequently Asked Questions</h2>
	<?php foreach ( ir_aps_faq( 'pay', $n, $w ) as $f ) { echo '<details><summary>' . esc_html( $f[0] ) . ir_aps_icon( 'chev' ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>'; } // phpcs:ignore ?>
</div></section>

<section class="sec" style="padding-top:20px"><div class="col">
	<div class="close">
		<p class="pre">Before you decide, here's what happens after you pay:</p>
		<p class="txt" style="margin-bottom:22px">Two minutes from now you could be inside the dashboard, with your details filled in and your first prompt copied. Or you could close this page and keep typing one-line questions into ChatGPT.</p>
		<h2 class="hd">Lock in your access.<br>Before the price rises.<br><span class="r">Before the timer ends.</span></h2>
		<p class="txt">Same prompts. Same tools. Same dashboard. The only thing that changes is whether you pay <?php echo $n; // phpcs:ignore ?> now, or <?php echo $w; // phpcs:ignore ?> after <?php echo esc_html( $end ); ?>.</p>
		<?php echo $cta( 'Get instant access: ' . html_entity_decode( $n ), 'One payment. Yours to keep.' ); // phpcs:ignore ?>
		<p class="caps"><?php echo $n; // phpcs:ignore ?> now · <?php echo $w; // phpcs:ignore ?> after the timer · Instant access · Free updates</p>
		<div class="quote"><p>"I built this from the prompts I use for my own clients every week. If it saves you one hour a day, it has paid for itself many times over. I want you to have the same results I get."</p><b>Igho Reuben</b></div>
	</div>
</div></section>

<footer class="foot">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Igho Reuben · AI Profit System<br><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy Policy</a> · <a href="<?php echo esc_url( home_url( '/terms-of-service/' ) ); ?>">Terms</a> · <a href="https://wa.me/2348104699214" target="_blank" rel="noopener">WhatsApp</a></footer>

<div class="modal" id="apsM" role="dialog" aria-modal="true" aria-labelledby="apsMt"><div class="mbox">
	<button class="mx" type="button" data-close aria-label="Close"><?php echo $I( 'x' ); // phpcs:ignore ?></button>
	<h3 id="apsMt">Where should we send your access?</h3>
	<p>Use an email you check. Your dashboard login goes there.</p>
	<form id="apsF" novalidate>
		<label for="apsN">Your name</label><input id="apsN" name="name" autocomplete="name" placeholder="Your full name">
		<label for="apsE">Email</label><input id="apsE" name="email" type="email" autocomplete="email" placeholder="you@email.com" required>
		<button class="cta" type="submit">Pay <?php echo $n; // phpcs:ignore ?> securely</button>
		<div class="merr" id="apsErr" hidden></div>
	</form>
	<p style="text-align:center;margin:14px 0 0;font-size:14.5px">Card, bank transfer and USSD accepted.</p>
</div></div>
<script src="https://js.paystack.co/v2/inline.js"></script>
<?php echo ir_aps_js(); // phpcs:ignore ?>
<script>(function(){var C=<?php echo wp_json_encode( [ 'pk' => ir_aps_pk(), 'amount' => $price * 100, 'ajax' => admin_url( 'admin-ajax.php' ) ] ); ?>,m=document.getElementById('apsM'),f=document.getElementById('apsF'),er=document.getElementById('apsErr');
document.querySelectorAll('[data-buy]').forEach(function(b){b.addEventListener('click',function(e){e.preventDefault();m.classList.add('on');setTimeout(function(){document.getElementById('apsE').focus()},50)})});
m.addEventListener('click',function(e){if(e.target===m||e.target.closest('[data-close]'))m.classList.remove('on')});
function done(ref){f.innerHTML='<div class="mok">Confirming your payment...</div>';var x=new FormData();x.append('action','ir_aps_paid');x.append('ref',ref);fetch(C.ajax,{method:'POST',body:x,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){f.innerHTML='<div class="mok">'+(j.msg||j.err)+'</div>';if(j.ok&&j.go)setTimeout(function(){location.href=j.go},1800)}).catch(function(){f.innerHTML='<div class="mok">Payment received. Check your email for your access link.</div>'})}
f.addEventListener('submit',function(e){e.preventDefault();var em=f.email.value.trim(),nm=f.name.value.trim();er.hidden=true;if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(em)){er.textContent='Please enter a valid email address.';er.hidden=false;return}
 if(!window.PaystackPop){er.textContent='The payment window did not load. Refresh the page and try again.';er.hidden=false;return}
 var p=new PaystackPop();p.newTransaction({key:C.pk,email:em,amount:C.amount,currency:'NGN',metadata:{custom_fields:[{display_name:'Product',variable_name:'product',value:'AI Profit System'},{display_name:'Name',variable_name:'name',value:nm}]},onSuccess:function(t){done(t.reference)},onCancel:function(){er.textContent='Payment was not completed. You can try again.';er.hidden=false}})});
})();</script>
</body></html>
	<?php
}

function ir_aps_faq( $v, $n, $w ) {
	$n = html_entity_decode( $n ); $w = html_entity_decode( $w );
	return [
		[ 'How do I get access after paying?', $v === 'pay' ? 'Immediately. Pay with your email and your account is created and opened for you on this page. Your login details also land in your inbox.' : 'Immediately. After you pay on Selar, your access link shows on the download page and in your email.' ],
		[ 'Which AI app do I need?', 'Any of them. The prompts work with ChatGPT, Claude, Gemini and Meta AI, including the free versions.' ],
		[ 'Is it a one-time payment?', 'Yes. You pay once and keep your access. New prompts and tools are added regularly at no extra cost.' ],
		[ "I'm not good with AI. Will this work for me?", 'That is exactly who it was built for. You don\'t write prompts. You fill in your details once, pick the task and copy.' ],
		[ 'Why does the price go up? Is the timer real?', 'Yes. ' . $n . ' is this week\'s price. When the timer ends, the price can go back to ' . $w . ' without notice.' ],
		[ 'Can I use it for client work?', 'Yes. Buyers use it to plan content calendars and write captions, scripts, proposals and ads for their clients.' ],
		[ 'Can I use it on my phone?', 'Yes. The dashboard works on any phone or laptop, and the copy buttons open your AI app directly.' ],
		[ 'I have a question before I pay.', 'Message me on WhatsApp on +234 810 469 9214 and I will answer you myself.' ],
	];
}

/* ================================================================== */
/* Version B: Selar. Short-sales-letter style on cream with red CTAs,  */
/* sticky countdown, stat boxes, stacked reviews, red closing band.    */
/* ================================================================== */
function ir_aps_page_selar( $c ) {
	extract( $c ); // phpcs:ignore
	$I = 'ir_aps_icon'; $S = esc_url( IR_APS_SELAR );
	$btn = function ( $t = 'Yes! Give Me Access Now' ) use ( $S ) { return '<a class="btn" href="' . $S . '" target="_blank" rel="noopener">' . esc_html( $t ) . ' &rarr;</a>'; };
	echo ir_aps_head( 'AI Profit System for freelancers and social media managers', 'How freelancers deliver a week of client content in one evening. 3,000+ prompts, AI tools and 100+ Claude Skills. One payment.', 'family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800' ); // phpcs:ignore
	?>
<style>
*{box-sizing:border-box}html{-webkit-text-size-adjust:100%;scroll-behavior:smooth}body{margin:0;background:#FFFDF9;color:#1F1A17;font:400 18px/1.65 "Plus Jakarta Sans",-apple-system,"Segoe UI",sans-serif;-webkit-font-smoothing:antialiased;overflow-x:hidden}img{max-width:100%;display:block}a{color:inherit}
.col{max-width:640px;margin:0 auto;padding:0 20px}.c{text-align:center}
.sbar{position:sticky;top:0;z-index:40;background:#FBF3EA;border-bottom:1px solid #EFDCCB;padding:10px 14px;display:flex;align-items:center;justify-content:center;gap:12px}.sbar .cd div{width:44px;padding:5px 0;border-radius:8px}.sbar .cd b{font-size:19px}.sbar .cd span{font-size:9px}.sbar a{background:linear-gradient(180deg,#E53935,#B71C1C);color:#fff;text-decoration:none;font-weight:800;font-size:14px;letter-spacing:.04em;text-transform:uppercase;padding:12px 16px;border-radius:10px;white-space:nowrap}
.cd{display:flex;justify-content:center;gap:8px}.cd div{width:72px;text-align:center;border-radius:12px;padding:10px 0 8px}.cd b{display:block;font-weight:800;font-size:32px;line-height:1.05;font-variant-numeric:tabular-nums}.cd span{font-size:11px;font-weight:700;letter-spacing:.1em;text-transform:uppercase}.cd-red div{background:#B71C1C;color:#fff}.cd-red span{color:#FFD9D6}.cd-light{gap:4px}.cd-light div{background:transparent;color:#fff;width:auto;padding:0 6px}.cd-light b{font-size:clamp(34px,10vw,46px)}.cd-light span{color:#FFC9A8}
.tagp{display:inline-block;border:1.5px solid #F3B7B0;background:#FFF1EF;color:#B71C1C;border-radius:999px;padding:9px 18px;font-size:15px;font-weight:600;margin:28px 0 22px;line-height:1.35}
h1{font-size:clamp(32px,7.4vw,48px);line-height:1.18;letter-spacing:-.02em;font-weight:300;margin:0 0 22px}h1 .r{color:#B71C1C;font-weight:800;text-decoration:underline;text-decoration-color:#E99C01;text-decoration-thickness:3px;text-underline-offset:6px}h1 b{font-weight:800}
.lead1{font-weight:600;font-size:19.5px;margin:0 0 12px}.lead1 em{font-style:normal;color:#B71C1C;font-weight:800}
.lead2{color:#5E544D;font-size:18px;margin:0 0 28px}
.btn{display:block;text-align:center;text-decoration:none;background:linear-gradient(180deg,#EF5350,#C62828 60%,#B71C1C);color:#fff;font-weight:800;font-size:clamp(19px,4.6vw,22px);padding:21px 18px;border-radius:14px;box-shadow:0 14px 30px -12px rgba(183,28,28,.7),inset 0 1px 0 rgba(255,255,255,.25);transition:transform .12s}.btn:hover{transform:translateY(-1px)}
.btnnote{font-size:15px;color:#8A7F77;margin:12px 0 0;text-align:center}
.stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:30px 0 0}.stats div{background:#fff;border:1.5px solid #EFDCCB;border-radius:14px;padding:16px 8px;text-align:center}.stats b{display:block;color:#B71C1C;font-weight:800;font-size:clamp(22px,5.6vw,28px);line-height:1.1}.stats span{font-size:14.5px;color:#5E544D;line-height:1.3;display:block;margin-top:4px}
.sec{padding:60px 0}.cream{background:#FBF3EA}
h2{font-size:clamp(30px,6.4vw,42px);line-height:1.15;letter-spacing:-.02em;font-weight:800;margin:0 0 16px}h2 .g{color:#E99C01}h2 .r{color:#B71C1C}
.p{font-size:18.5px;color:#4A413B;margin:0 0 18px}
.shot{display:block;border:1.5px solid #EFDCCB;border-radius:18px;overflow:hidden;margin:0 0 16px;background:#0b141a;box-shadow:0 18px 40px -26px rgba(60,20,10,.5);cursor:zoom-in}.shot img{width:100%;height:auto}
.tr{background:#fff;padding:20px 22px;cursor:default}.trh{display:flex;align-items:center;gap:12px;margin:0 0 10px}.tav{width:40px;height:40px;border-radius:50%;background:#FFE3DF;color:#B71C1C;display:grid;place-items:center;font-weight:800}.tr p{margin:0;font-size:18px}
.capn{font-size:14.5px;color:#8A7F77;text-align:center;margin:4px 0 0}
.me{display:flex;gap:16px;align-items:center;margin:0 0 18px}.me img{width:84px;height:84px;border-radius:50%;object-fit:cover;flex:none;border:3px solid #fff;box-shadow:0 8px 20px -8px rgba(0,0,0,.35)}.me h3{font-size:28px;font-weight:800;margin:0;letter-spacing:-.02em}.me span{font-size:15.5px;color:#5E544D}
.card{background:#fff;border:1.5px solid #EFDCCB;border-radius:20px;padding:28px 24px;margin:30px 0}.card h3{color:#B71C1C;font-size:22px;font-weight:800;margin:0 0 18px;line-height:1.3}.card ul{list-style:none;padding:0;margin:0}.card li{position:relative;padding-left:34px;margin:0 0 18px;font-size:18px;line-height:1.55;color:#4A413B}.card li:last-child{margin:0}.card li .i{position:absolute;left:0;top:3px;width:22px;height:22px;color:#B71C1C}.card li b{color:#1F1A17}
.steps{counter-reset:s;margin:26px 0 0}.steps div{position:relative;padding:0 0 22px 58px}.steps div:before{counter-increment:s;content:counter(s);position:absolute;left:0;top:0;width:40px;height:40px;border-radius:50%;background:#B71C1C;color:#fff;font-weight:800;display:grid;place-items:center}.steps b{display:block;font-size:19.5px}.steps span{color:#5E544D;font-size:17.5px}
.faq details{border-bottom:1.5px solid #EFDCCB;padding:18px 0}.faq summary{list-style:none;cursor:pointer;display:flex;justify-content:space-between;gap:14px;font-weight:700;font-size:18.5px}.faq summary::-webkit-details-marker{display:none}.faq summary .i{flex:none;color:#B71C1C;transition:transform .2s}.faq details[open] summary .i{transform:rotate(180deg)}.faq p{margin:10px 0 0;color:#5E544D;font-size:17.5px}
.red{background:linear-gradient(180deg,#A50F0F,#7A0606);color:#fff;padding:64px 0;text-align:center}.red h2{color:#fff}.red .p{color:#FFE1DC}.red .lbl{font-weight:700;margin:26px 0 10px;font-size:17px}.red .colon{font-size:34px;font-weight:300;color:#FFC9A8;align-self:flex-start;line-height:1.05}.red .wbtn{display:block;background:#fff;color:#B71C1C;text-decoration:none;font-weight:800;font-size:20px;padding:20px;border-radius:14px;margin:30px 0 0;box-shadow:0 14px 30px -14px rgba(0,0,0,.5)}.red .disc{font-size:14px;color:#FFC9C2;margin:30px 0 0;line-height:1.6}
.foot{text-align:center;padding:28px 20px;font-size:14px;color:#8A7F77;background:#FFFDF9}.foot a{color:#8A7F77}
.lb{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.9);display:none;align-items:center;justify-content:center;padding:16px;cursor:zoom-out}.lb.on{display:flex}.lb img{max-height:92vh;width:auto;border-radius:10px}
</style></head><body>

<div class="sbar"><?php echo ir_aps_cd( 'red' ); // phpcs:ignore ?><a href="<?php echo $S; ?>" target="_blank" rel="noopener">Get access</a></div>

<div class="col c">
	<span class="tagp">For freelancers and social media managers who want AI to do the heavy lifting</span>
	<h1>How Freelancers Are Delivering <span class="r">A Week Of Client Content</span> In One Evening, <b>While AI Does Most Of The Writing</b></h1>
	<p class="lead1">I put every prompt I use for my own clients into one system. <em>3,000+ prompts, 7 tools, <?php echo $n; // phpcs:ignore ?> one time.</em></p>
	<p class="lead2">Content calendars, captions, Reel scripts, proposals and ads, done properly in minutes. You don't need to be good with AI. You fill in your details once and copy.</p>
	<?php echo $btn(); // phpcs:ignore ?>
	<p class="btnnote">Takes 30 seconds · use it from your phone or laptop</p>
	<div class="stats"><div><b>3,000+</b><span>ready prompts</span></div><div><b>100+</b><span>Claude Skills</span></div><div><b><?php echo $nk; // phpcs:ignore ?></b><span>one-time, not monthly</span></div></div>
</div>

<section class="sec cream" style="margin-top:56px"><div class="col">
	<h2 class="c">Real Buyers. Real Results.</h2>
	<p class="p c">I'm not going to tell you stories. These are real reviews from people using the AI Profit System for their own brands and for their clients.</p>
	<?php echo $shots ? ir_aps_shotlist( array_slice( $shots, 0, 6 ) ) : ir_aps_textrevs( array_slice( $revs, 0, 6 ) ); // phpcs:ignore ?>
	<p class="p" style="margin-top:26px"><b>And it's not just captions.</b> Buyers are using it to plan full content calendars for clients, write proposals, clone viral videos and reply to comments, all from the same dashboard.</p>
	<?php echo $shots ? ir_aps_shotlist( array_slice( $shots, 6 ) ) : ir_aps_textrevs( array_slice( $revs, 6 ) ); // phpcs:ignore ?>
	<p class="capn">Real reviews from buyers. Shared with permission.</p>
</div></section>

<section class="sec"><div class="col">
	<div class="me"><img src="<?php echo ir_aps_img( 2637, 'medium' ); ?>" alt="Igho Reuben"><div><h3>I'm Reuben.</h3><span>Igho Reuben · Founder, socialreubx and Esthetics Biz Genius</span></div></div>
	<p class="p">I've managed social media for skincare brands and clinics for years, first the hard way, writing every caption and calendar myself, and now with AI. I run an agency that handles content for estheticians, and I've trained social media managers across Nigeria and beyond.</p>
	<p class="p">Every prompt in this system is one I use for my own clients. Not copied from the internet. Tested on real accounts that pay me every month.</p>

	<div class="card">
		<h3>Here's what you get inside the AI Profit System:</h3>
		<ul>
			<li><?php echo $I( 'check' ); // phpcs:ignore ?><b>3,000+ ready prompts in 50+ categories:</b> content, captions, hooks, scripts, sales, ads, emails, proposals and client work.</li>
			<li><?php echo $I( 'check' ); // phpcs:ignore ?><b>Fill-in-once personal details:</b> add your business one time and every prompt writes for you, not for "a business".</li>
			<li><?php echo $I( 'check' ); // phpcs:ignore ?><b>One-tap Open in ChatGPT, Claude or Gemini:</b> no retyping, no copying long text on your phone.</li>
			<li><?php echo $I( 'check' ); // phpcs:ignore ?><b>Content Cloner:</b> paste any viral Reel or TikTok and get why it worked plus your own script.</li>
			<li><?php echo $I( 'check' ); // phpcs:ignore ?><b>Comment Writer, Downloader, Reel Editor and Flyer Designer:</b> the daily jobs of a social media manager, done faster.</li>
			<li><?php echo $I( 'check' ); // phpcs:ignore ?><b>100+ ready-made Claude Skills:</b> install once and Claude does that task your way every time.</li>
		</ul>
	</div>
	<?php echo $btn(); // phpcs:ignore ?>
	<p class="btnnote">One payment · instant access · free updates</p>
</div></section>

<section class="sec cream"><div class="col">
	<h2 class="c">What Happens After You Pay</h2>
	<div class="steps">
		<div><b>You get instant access</b><span>Your login link shows on the Selar page and lands in your email.</span></div>
		<div><b>You add your details once</b><span>Your business, audience and offer. It takes two minutes.</span></div>
		<div><b>You plan your first month</b><span>Use the calendar prompts to map 30 days of content in one sitting.</span></div>
		<div><b>You deliver faster</b><span>Captions, scripts and proposals for you or your clients, in minutes instead of hours.</span></div>
	</div>
</div></section>

<section class="sec"><div class="col faq">
	<h2 class="c">Questions</h2>
	<?php foreach ( ir_aps_faq( 'selar', $n, $w ) as $f ) { echo '<details><summary>' . esc_html( $f[0] ) . ir_aps_icon( 'chev' ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>'; } // phpcs:ignore ?>
	<div style="margin-top:34px"><?php echo $btn(); // phpcs:ignore ?></div>
</div></section>

<section class="red"><div class="col">
	<h2>Clients Need Content Every Day. <span class="g">Let AI Write It. You Get Paid For It.</span></h2>
	<p class="p">Click the button below to get the AI Profit System for <?php echo $n; // phpcs:ignore ?>. You get access in seconds and you can start using it from your phone tonight.</p>
	<p class="lbl">This price ends in</p>
	<div class="cd cd-light" data-cd><div><b data-d>00</b><span>Days</span></div><span class="colon">:</span><div><b data-h>00</b><span>Hours</span></div><span class="colon">:</span><div><b data-m>00</b><span>Min</span></div><span class="colon">:</span><div><b data-s>00</b><span>Sec</span></div></div>
	<a class="wbtn" href="<?php echo $S; ?>" target="_blank" rel="noopener">Yes! Give Me Access Now &rarr;</a>
	<p class="disc">The AI Profit System is a tool for creating content and client work faster. Results vary with your effort, skill, niche and clients. The reviews shown are from real buyers and are not a guarantee of results.</p>
</div></section>

<footer class="foot">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Igho Reuben · <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy</a> · <a href="<?php echo esc_url( home_url( '/terms-of-service/' ) ); ?>">Terms</a></footer>
<?php echo ir_aps_js(); // phpcs:ignore ?>
</body></html>
	<?php
}
/* Tools > AI Profit reviews: upload WhatsApp screenshots for the landing pages. */
add_action( 'admin_menu', function () {
	add_management_page( 'AI Profit reviews', 'AI Profit reviews', 'upload_files', 'ir-aps-reviews', function () {
		$msg = '';
		if ( ! empty( $_FILES['shots'] ) && check_admin_referer( 'ir_aps_up' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
			$f = $_FILES['shots']; $n = count( ir_aps_shots() ); $ok = 0; // phpcs:ignore
			foreach ( (array) $f['name'] as $i => $name ) {
				if ( empty( $name ) || $f['error'][ $i ] ) { continue; }
				$_FILES['one'] = [ 'name' => $name, 'type' => $f['type'][ $i ], 'tmp_name' => $f['tmp_name'][ $i ], 'error' => 0, 'size' => $f['size'][ $i ] ];
				$id = media_handle_upload( 'one', 0, [ 'post_title' => 'aps-review-' . ( ++$n ) ] );
				if ( ! is_wp_error( $id ) ) { $ok++; }
			}
			do_action( 'litespeed_purge_all' );
			$msg = $ok . ' screenshot(s) added.';
		}
		if ( isset( $_GET['del'] ) && check_admin_referer( 'ir_aps_del' ) ) { wp_delete_attachment( (int) $_GET['del'], true ); do_action( 'litespeed_purge_all' ); $msg = 'Removed.'; }
		echo '<div class="wrap"><h1>AI Profit reviews</h1><p>These WhatsApp screenshots show on the two AI Profit System landing pages. The first 3 are shown large at the top, the rest in the wall.</p>';
		if ( $msg ) { echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>'; }
		echo '<form method="post" enctype="multipart/form-data">' . wp_nonce_field( 'ir_aps_up', '_wpnonce', true, false ) . '<input type="file" name="shots[]" accept="image/*" multiple required> <button class="button button-primary">Upload</button></form><div style="display:flex;flex-wrap:wrap;gap:12px;margin-top:20px">';
		foreach ( ir_aps_shots() as $id ) { echo '<div style="width:150px"><img src="' . esc_url( (string) wp_get_attachment_image_url( $id, 'medium' ) ) . '" style="width:150px;border-radius:8px"><br><a href="' . esc_url( wp_nonce_url( admin_url( 'tools.php?page=ir-aps-reviews&del=' . $id ), 'ir_aps_del' ) ) . '">Remove</a></div>'; }
		echo '</div><p>Pages: <a href="' . esc_url( home_url( '/get-ai-profit-system/' ) ) . '" target="_blank">Paystack version</a> · <a href="' . esc_url( home_url( '/ai-profit-system-for-freelancers/' ) ) . '" target="_blank">Selar version</a></p></div>';
	} );
} );
