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
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type='attachment' AND post_mime_type LIKE 'image/%' AND post_title LIKE 'aps-review%' ORDER BY post_title+0, post_title" );
	return array_map( 'intval', (array) $ids );
}

function ir_aps_css( $theme ) {
	$dark = $theme === 'dark';
	$v = $dark
		? '--bg:#0A1230;--bg2:#0F1A40;--card:#13214D;--line:#22346A;--ink:#F4F7FF;--muted:#B9C5E0;--acc:#FF7A1A;--btn:#FF7A1A;--btnh:#E8650E;--btnt:#0A1230;--soft:rgba(255,122,26,.14);--bar:#060C22;'
		: '--bg:#FFFFFF;--bg2:#F4F7FC;--card:#FFFFFF;--line:#E2E8F2;--ink:#0B1530;--muted:#4A5772;--acc:#1660E8;--btn:#0FA968;--btnh:#0B8E57;--btnt:#FFFFFF;--soft:#EEF3FF;--bar:#0B1530;';
	return ':root{' . $v . '}
*{box-sizing:border-box}html,body{overflow-x:hidden}html{-webkit-text-size-adjust:100%;scroll-behavior:smooth}body{margin:0;background:var(--bg);color:var(--ink);font-family:"Host Grotesk",-apple-system,"Segoe UI",Roboto,sans-serif;font-size:19px;line-height:1.65;-webkit-font-smoothing:antialiased}
img{max-width:100%;display:block}a{color:inherit}b,strong{font-weight:700}
.w{max-width:1120px;margin:0 auto;padding:0 22px}.wn{max-width:780px;margin:0 auto;padding:0 22px}
.top{background:var(--bar);color:#DCE4F7;font-size:16px;text-align:center;padding:12px 16px;line-height:1.4}.top b{color:#fff}.top .tm{display:inline-block;font-variant-numeric:tabular-nums;font-weight:800;color:' . ( $dark ? '#FF9A52' : '#FFB020' ) . ';margin-left:6px}
h1,h2,h3{line-height:1.08;letter-spacing:-.025em;margin:0}
h1{font-size:clamp(40px,5.6vw,64px);font-weight:800}h2{font-size:clamp(32px,4.2vw,48px);font-weight:800;margin-bottom:18px}h3{font-size:23px;font-weight:700;letter-spacing:-.01em;line-height:1.25}
h1 em,h2 em{font-style:normal;color:var(--acc)}
.lead{font-size:clamp(19px,2.1vw,22px);color:var(--muted);line-height:1.6;margin:0 0 16px}.lead b{color:var(--ink)}
.sec{padding:96px 0}.alt{background:var(--bg2)}.c{text-align:center}.c .lead{margin-left:auto;margin-right:auto;max-width:680px}
.kick{display:inline-block;font-size:15px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--acc);margin:0 0 14px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;background:var(--btn);color:var(--btnt);text-decoration:none;font-family:inherit;font-weight:700;font-size:19px;line-height:1.2;padding:21px 32px;border-radius:14px;border:0;cursor:pointer;box-shadow:0 16px 32px -16px var(--btn);transition:transform .15s,background .15s;text-align:center}.btn:hover{background:var(--btnh);transform:translateY(-1px)}.btn .i{width:21px;height:21px;flex:none}
.btn.full{width:100%}.small{font-size:15.5px;color:var(--muted)}
.hero{padding:60px 0 76px}.hgrid{display:grid;grid-template-columns:1.1fr .9fr;gap:52px;align-items:center}.hgrid>*{min-width:0}
.who{display:inline-flex;align-items:center;gap:12px;font-size:16px;font-weight:600;color:var(--muted);margin:0 0 20px}.who img{width:42px;height:42px;border-radius:50%;object-fit:cover}
.stars{display:inline-flex;gap:2px;color:#F5A524}.stars .i{width:19px;height:19px}
.proofline{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:20px 0 0;font-size:16px;color:var(--muted)}
.heroimg{border-radius:22px;box-shadow:0 40px 80px -40px rgba(11,21,48,.55);border:1px solid var(--line)}.heroimg.cover{max-width:440px;justify-self:center}
.stats{display:grid;grid-template-columns:repeat(4,1fr);border:1px solid var(--line);border-radius:18px;background:var(--card);margin-top:48px}.stats div{padding:22px 20px}.stats div+div{border-left:1px solid var(--line)}.stats b{display:block;font-size:34px;font-weight:800;letter-spacing:-.02em;color:var(--acc)}.stats span{font-size:16px;color:var(--muted)}
.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:38px}.card{background:var(--card);border:1px solid var(--line);border-radius:20px;padding:28px}.card .ic{width:50px;height:50px;border-radius:14px;display:grid;place-items:center;background:var(--soft);color:var(--acc);margin-bottom:16px}.card .ic .i{width:24px;height:24px}.card p{margin:10px 0 0;color:var(--muted);font-size:17.5px;line-height:1.6}
.pains{display:grid;gap:14px;margin-top:28px}.pain{display:flex;gap:16px;align-items:flex-start;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:20px 22px;font-size:18.5px}.pain .i{flex:none;color:#E5484D;margin-top:4px;width:22px;height:22px}.pain p{margin:0}
.vs{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:34px}.vs>div{border-radius:20px;padding:30px;border:1px solid var(--line);background:var(--card)}.vs .good{border-color:var(--acc);box-shadow:0 0 0 1px var(--acc) inset}.vs h3{margin-bottom:16px}
.li{display:flex;gap:12px;align-items:flex-start;margin:0 0 14px;font-size:18px;line-height:1.5}.li .i{flex:none;margin-top:3px;width:21px;height:21px}.li.y .i{color:#0FA968}.li.n .i{color:#E5484D}
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:34px}.step{padding:28px;border-radius:20px;background:var(--card);border:1px solid var(--line)}.step .n{width:40px;height:40px;border-radius:50%;background:var(--acc);color:' . ( $dark ? '#0A1230' : '#fff' ) . ';display:grid;place-items:center;font-weight:800;font-size:18px;margin-bottom:16px}.step p{margin:10px 0 0;color:var(--muted);font-size:17.5px}
.days{margin-top:34px;display:grid;gap:14px}.day{display:grid;grid-template-columns:120px 1fr;gap:22px;align-items:start;background:var(--card);border:1px solid var(--line);border-radius:18px;padding:22px 24px}.day b{font-size:15px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--acc);padding-top:3px}.day h3{font-size:21px}.day p{margin:6px 0 0;color:var(--muted);font-size:17.5px}
.feat{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:36px;align-items:start}
.wall{columns:3;column-gap:16px;margin-top:36px}.wall a{display:block;break-inside:avoid;margin:0 0 16px;border-radius:16px;overflow:hidden;border:1px solid var(--line);background:#0b141a;cursor:zoom-in}.wall img,.feat img{width:100%;height:auto}.feat a{display:block;border-radius:16px;overflow:hidden;border:1px solid var(--line);cursor:zoom-in;box-shadow:0 30px 60px -40px rgba(11,21,48,.6)}
.revs{columns:3;column-gap:16px;margin-top:34px}.rev{break-inside:avoid;background:var(--card);border:1px solid var(--line);border-radius:18px;padding:24px;margin:0 0 16px}.rev p{margin:12px 0 14px;font-size:18px;line-height:1.6}.rev b{font-size:16px}.rev .src{font-size:14.5px;color:var(--muted)}
.quote{max-width:820px;margin:0 auto;text-align:center}.quote p{font-size:clamp(24px,3vw,32px);font-weight:600;line-height:1.35;letter-spacing:-.015em;margin:14px 0 16px}.quote span{font-size:16px;color:var(--muted)}
.fit{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:30px}.fit>div{background:var(--card);border:1px solid var(--line);border-radius:20px;padding:30px}
.maths{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:34px}.maths div{background:var(--card);border:1px solid var(--line);border-radius:20px;padding:28px}.maths b{display:block;font-size:36px;font-weight:800;letter-spacing:-.02em;margin-bottom:6px}.maths p{margin:0;color:var(--muted);font-size:17.5px}
.offer{max-width:660px;margin:34px auto 0;background:var(--card);border:2px solid var(--acc);border-radius:26px;padding:34px;box-shadow:0 40px 80px -50px rgba(11,21,48,.6)}.offer .price{display:flex;align-items:baseline;gap:14px;margin:6px 0 4px;flex-wrap:wrap}.offer .price b{font-size:56px;font-weight:800;letter-spacing:-.03em}.offer .price s{font-size:24px;color:var(--muted)}.offer ul{list-style:none;padding:0;margin:20px 0 24px}
.cd{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:18px 0 22px}.cd div{background:var(--bg2);border:1px solid var(--line);border-radius:14px;padding:12px 6px;text-align:center}.cd b{display:block;font-size:30px;font-weight:800;font-variant-numeric:tabular-nums;line-height:1.1}.cd span{font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:.06em;color:var(--muted)}.cdl{font-size:16px;font-weight:700;margin:0;color:var(--ink)}
.trust{display:flex;justify-content:center;gap:20px;flex-wrap:wrap;margin-top:16px;font-size:15px;color:var(--muted)}.trust span{display:inline-flex;align-items:center;gap:6px}.trust .i{width:17px;height:17px}
.faq details{border-bottom:1px solid var(--line);padding:20px 0}.faq summary{cursor:pointer;font-weight:700;font-size:19.5px;list-style:none;display:flex;justify-content:space-between;gap:14px}.faq summary::-webkit-details-marker{display:none}.faq summary .i{flex:none;transition:transform .2s;color:var(--acc)}.faq details[open] summary .i{transform:rotate(45deg)}.faq p{margin:12px 0 0;color:var(--muted);font-size:18px}
.me{display:grid;grid-template-columns:300px 1fr;gap:44px;align-items:center}.me img{border-radius:22px;aspect-ratio:4/5;object-fit:cover;width:100%}
.ps{background:var(--card);border:1px solid var(--line);border-radius:22px;padding:34px;margin-top:10px}.ps p{font-size:19px;margin:0 0 14px}
.foot{padding:36px 0 120px;text-align:center;font-size:15px;color:var(--muted);border-top:1px solid var(--line)}.foot a{color:var(--muted)}
.sticky{position:fixed;left:0;right:0;bottom:0;z-index:50;background:' . ( $dark ? 'rgba(10,18,48,.97)' : 'rgba(255,255,255,.98)' ) . ';border-top:1px solid var(--line);padding:10px 16px;display:none;align-items:center;gap:12px;backdrop-filter:blur(10px)}.sticky .t{flex:1;font-size:14px;line-height:1.3;color:var(--muted)}.sticky .t b{display:block;font-size:19px;color:var(--ink)}.sticky .btn{padding:15px 20px;font-size:16.5px}
.modal{position:fixed;inset:0;z-index:60;background:rgba(6,12,34,.65);display:none;align-items:center;justify-content:center;padding:16px}.modal.on{display:flex}.mbox{background:#fff;color:#0B1530;border-radius:22px;width:100%;max-width:460px;padding:30px;position:relative}.mbox h3{font-size:24px;margin-bottom:8px}.mbox p{margin:0 0 18px;color:#4A5772;font-size:16.5px}.mbox label{display:block;font-size:15.5px;font-weight:700;margin:0 0 6px}.mbox input{width:100%;border:1.5px solid #E2E8F2;border-radius:12px;padding:15px;font-family:inherit;font-size:17px;margin:0 0 16px;outline:0}.mbox input:focus{border-color:#1660E8}.mbox .btn{background:#0FA968;color:#fff}.mx{position:absolute;top:12px;right:12px;background:none;border:0;cursor:pointer;color:#4A5772;padding:6px}.merr{color:#B42318;font-size:15.5px;margin:10px 0 0}.mok{background:#ECFDF3;color:#067647;border-radius:12px;padding:14px 16px;font-size:16.5px;font-weight:600}
.lb{position:fixed;inset:0;z-index:70;background:rgba(0,0,0,.88);display:none;align-items:center;justify-content:center;padding:18px;cursor:zoom-out}.lb.on{display:flex}.lb img{max-height:92vh;width:auto;max-width:100%;border-radius:12px}
@media(max-width:860px){body{font-size:18px}.hgrid,.vs,.fit,.me,.feat,.maths{grid-template-columns:1fr}.hgrid{gap:30px}.cards,.steps{grid-template-columns:1fr}.revs{columns:1}.wall{columns:2;column-gap:10px}.wall a{margin-bottom:10px;border-radius:12px}.stats{grid-template-columns:1fr 1fr}.stats div:nth-child(3){border-left:0}.stats div:nth-child(n+3){border-top:1px solid var(--line)}.sec{padding:68px 0}.hero{padding:38px 0 56px}.sticky{display:flex}.me img{max-width:300px}.heroimg.cover{max-width:320px}.day{grid-template-columns:1fr;gap:6px}.offer{padding:26px 22px}.offer .price b{font-size:48px}.cd b{font-size:26px}.btn{width:100%}.sticky .btn{width:auto}.ps{padding:26px 22px}}
';
}

function ir_aps_head( $title, $desc ) {
	return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $title ) . '</title><meta name="description" content="' . esc_attr( $desc ) . '"><meta property="og:title" content="' . esc_attr( $title ) . '"><meta property="og:description" content="' . esc_attr( $desc ) . '"><meta property="og:image" content="' . ir_aps_img( 2942, 'full' ) . '"><link rel="icon" href="' . esc_url( get_site_icon_url( 64 ) ) . '"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@400;500;600;700;800&display=swap">';
}

/* Shared blocks */
function ir_aps_cd( $label ) {
	return '<p class="cdl">' . esc_html( $label ) . '</p><div class="cd" data-cd><div><b data-d>0</b><span>Days</span></div><div><b data-h>00</b><span>Hours</span></div><div><b data-m>00</b><span>Mins</span></div><div><b data-s>00</b><span>Secs</span></div></div>';
}
function ir_aps_feat( $shots ) {
	if ( count( $shots ) >= 3 ) {
		$o = '<div class="feat">';
		foreach ( array_slice( $shots, 0, 3 ) as $s ) { $o .= '<a href="' . ir_aps_img( $s, 'full' ) . '" data-lb><img src="' . ir_aps_img( $s, 'large' ) . '" alt="WhatsApp message from a buyer" loading="lazy"></a>'; }
		return $o . '</div>';
	}
	$I = 'ir_aps_icon'; $r = ir_aps_reviews(); $o = '<div class="revs" style="columns:3">';
	foreach ( [ $r[0], $r[2], $r[1] ] as $q ) { $o .= '<div class="rev"><span class="stars">' . str_repeat( $I( 'star' ), 5 ) . '</span><p>' . esc_html( $q[1] ) . '</p><b>' . esc_html( $q[0] ) . '</b> <span class="src">via WhatsApp</span></div>'; }
	return $o . '</div>';
}
function ir_aps_wall( $shots ) {
	$I = 'ir_aps_icon';
	if ( count( $shots ) > 3 ) {
		$o = '<div class="wall">';
		foreach ( array_slice( $shots, 3 ) as $s ) { $o .= '<a href="' . ir_aps_img( $s, 'full' ) . '" data-lb><img src="' . ir_aps_img( $s, 'large' ) . '" alt="WhatsApp message from a buyer" loading="lazy"></a>'; }
		return $o . '</div><p class="small c" style="margin-top:8px">Tap any message to read it in full.</p>';
	}
	$o = '<div class="revs">';
	foreach ( array_slice( ir_aps_reviews(), 3 ) as $q ) { $o .= '<div class="rev"><span class="stars">' . str_repeat( $I( 'star' ), 5 ) . '</span><p>' . esc_html( $q[1] ) . '</p><b>' . esc_html( $q[0] ) . '</b> <span class="src">via WhatsApp</span></div>'; }
	return $o . '</div>';
}
function ir_aps_quote( $t, $who ) {
	return '<section class="sec" style="padding:64px 0"><div class="w quote"><span class="stars">' . str_repeat( ir_aps_icon( 'star' ), 5 ) . '</span><p>&ldquo;' . esc_html( $t ) . '&rdquo;</p><span>' . esc_html( $who ) . ', via WhatsApp</span></div></section>';
}
function ir_aps_js( $extra = '' ) {
	return '<div class="lb" id="apsLb"><img alt=""></div><script>(function(){var end=' . ( ir_aps_deadline() * 1000 ) . ';function p(n){return n<10?"0"+n:n}function t(){var s=Math.max(0,Math.floor((end-Date.now())/1000)),d=Math.floor(s/86400),h=Math.floor(s%86400/3600),m=Math.floor(s%3600/60),x=s%60;document.querySelectorAll("[data-cd]").forEach(function(c){c.querySelector("[data-d]").textContent=d;c.querySelector("[data-h]").textContent=p(h);c.querySelector("[data-m]").textContent=p(m);c.querySelector("[data-s]").textContent=p(x)});document.querySelectorAll("[data-tm]").forEach(function(e){e.textContent=d+"d "+p(h)+"h "+p(m)+"m "+p(x)+"s"})}t();setInterval(t,1000);var lb=document.getElementById("apsLb");document.querySelectorAll("[data-lb]").forEach(function(a){a.addEventListener("click",function(e){e.preventDefault();lb.querySelector("img").src=a.href;lb.classList.add("on")})});lb.addEventListener("click",function(){lb.classList.remove("on")})})();</script>' . $extra;
}

function ir_aps_page( $v ) {
	[ $price, $was ] = ir_aps_price();
	$n = '&#8358;' . number_format( $price ); $w = '&#8358;' . number_format( $was );
	$I = 'ir_aps_icon';
	$shots = ir_aps_shots();
	$end = wp_date( 'l, j F', ir_aps_deadline(), new DateTimeZone( 'Africa/Lagos' ) );
	$arrow = $I( 'arrow' );
	$inside = [
		[ 'grid', '3,000+ ready prompts', 'Social media, content, sales, offers, ads, emails, client work and running your business. Over 50 categories, all searchable.' ],
		[ 'user', 'Fill in your details once', 'Add your business, audience and offer one time. Every prompt fills itself in, so the answers sound like you and not like a robot.' ],
		[ 'copy', 'Open in ChatGPT, Claude or Gemini', 'One tap copies the prompt and opens your AI app with it ready. No retyping, no guessing what to say.' ],
		[ 'video', 'Content Cloner', 'Paste any viral Reel or TikTok. See why it worked, get topics for your niche and a script in your own words.' ],
		[ 'chat', 'Comment Writer', 'Thoughtful comments for any post, so your engagement and outreach never sound copied.' ],
		[ 'bolt', '100+ Claude Skills and more tools', 'Mega Prompt Generator, Content Downloader, Reel Editor, Flyer Designer and ready-made Claude Skills.' ],
	];
	$faq = [
		[ 'How do I get access after paying?', $v === 'pay' ? 'Straight away. Pay with your email and your account is created and opened for you on this page. Your login details also land in your email inbox.' : 'Straight away. After you pay on Selar, your access link shows on the download page and in your email.' ],
		[ 'Which AI app do I need?', 'Any of them. The prompts work with ChatGPT, Claude, Gemini and Meta AI, including the free versions.' ],
		[ 'Is it a one-time payment?', 'Yes. You pay once and keep your access. New prompts and tools are added regularly at no extra cost.' ],
		[ 'I am not good with AI. Will this work for me?', 'That is exactly who it was built for. You do not write prompts. You fill in your details once, pick the task and copy.' ],
		[ 'Can I use it for client work?', 'Yes. Buyers use it to plan content calendars and write captions, scripts, proposals and ads for their clients.' ],
		[ 'Can I use it on my phone?', 'Yes. The dashboard works on any phone or laptop, and the copy buttons open your AI app directly.' ],
		[ 'What happens when the timer runs out?', 'This price is for this week only. When the countdown ends, I can raise it without notice, so lock it in while it is ' . html_entity_decode( $n ) . '.' ],
		[ 'I have a question before I pay.', 'Message me on WhatsApp on +234 810 469 9214 and I will answer you myself.' ],
	];
	$days = [
		[ 'Day 1', 'Set up in 10 minutes', 'Log in, add your business details once, and copy your first prompt. You will see the difference in the very first answer.' ],
		[ 'Day 2', 'Plan your next 30 days', 'Use the content calendar prompts to map out a full month of posts, hooks and formats. No more "what do I post today".' ],
		[ 'Day 3', 'Write a week of captions', 'Captions, carousels and Reel scripts for the week, done in one sitting and written in your voice.' ],
		[ 'Day 4', 'Clone what is working', 'Paste a viral video from your niche into the Content Cloner and get your own version to record.' ],
		[ 'Day 5', 'Fix your sales message', 'Rewrite your bio, your offer and your DMs with the sales prompts, so people understand what you sell and why.' ],
		[ 'Day 7', 'Work like you have a team', 'By the end of the week, the jobs that ate your evenings take minutes. That time goes back into getting clients.' ],
	];

	ob_start();
	if ( $v === 'pay' ) :
		echo ir_aps_head( 'AI Profit System: 3,000+ prompts that do the work for you', 'Stop guessing what to type into ChatGPT. 3,000+ ready prompts, AI tools and 100+ Claude Skills in one dashboard. One payment, instant access.' ) . '<style>' . ir_aps_css( 'light' ) . '</style></head><body>'; // phpcs:ignore ?>
<div class="top">This week's price is <b><?php echo $n; // phpcs:ignore ?></b> (normally <?php echo $w; // phpcs:ignore ?>). Ends in<span class="tm" data-tm></span></div>
<header class="hero"><div class="w hgrid">
	<div>
		<p class="who"><img src="<?php echo ir_aps_img( 2635, 'thumbnail' ); ?>" alt="">By Igho Reuben, social media manager and trainer</p>
		<h1>You are not bad at AI. You just don't know <em>what to type.</em></h1>
		<p class="lead" style="margin:22px 0 30px">The AI Profit System gives you 3,000+ ready prompts that already know what to say. Fill in your details once, pick the task, copy, and get work you would be proud to post or send to a client.</p>
		<a class="btn" href="#buy" data-buy>Get instant access for <?php echo $n; // phpcs:ignore ?> <?php echo $arrow; // phpcs:ignore ?></a>
		<div class="proofline"><span class="stars"><?php echo str_repeat( $I( 'star' ), 5 ); // phpcs:ignore ?></span>Used by freelancers, social media managers and business owners</div>
	</div>
	<img class="heroimg" src="<?php echo ir_aps_img( 2942, 'full' ); ?>" alt="The AI Profit System dashboard" width="864" height="576">
</div>
<div class="w"><div class="stats"><div><b>3,000+</b><span>ready prompts</span></div><div><b>50+</b><span>categories</span></div><div><b>100+</b><span>Claude Skills</span></div><div><b>Free</b><span>updates for life</span></div></div></div>
</header>

<section class="sec alt"><div class="w c">
	<p class="kick">Real messages</p>
	<h2>Here is what buyers are sending me</h2>
	<p class="lead">No paid reviews. These came straight into my WhatsApp after people started using it.</p>
	<?php echo ir_aps_feat( $shots ); // phpcs:ignore ?>
</div></section>

<section class="sec"><div class="wn">
	<p class="kick">Sound familiar?</p>
	<h2>Here is what usually happens.</h2>
	<p class="lead">You open ChatGPT with a clear idea of what you want. Then this:</p>
	<div class="pains">
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You type something short like "write me a caption for my skincare brand" and get the same flat answer everyone else gets.</p></div>
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You spend 30 minutes going back and forth, rewording, and still end up rewriting most of it yourself.</p></div>
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You sit in front of a blank screen every day, wondering what to post, while your page goes quiet.</p></div>
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You watch people online get amazing results from the same app and wonder what they know that you don't.</p></div>
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You have saved dozens of "best ChatGPT prompts" posts, and you have used none of them.</p></div>
	</div>
	<p class="lead" style="margin-top:30px">Here is the truth: <b>it is not your fault.</b> The answer you get is only as good as what you ask, and most people were never shown how to ask. The people getting great results are not smarter. They are using better prompts.</p>
	<p class="lead"><b>So I wrote the prompts for you.</b></p>
</div></section>

<section class="sec alt"><div class="w me">
	<img src="<?php echo ir_aps_img( 2637, 'large' ); ?>" alt="Igho Reuben" loading="lazy">
	<div>
		<p class="kick">Why I built this</p>
		<h2>I used to be the bottleneck in my own business</h2>
		<p class="lead">I'm Reuben. I manage social media for skincare brands and clinics, and I teach social media managers. Every calendar, caption and script used to come from me, and there were never enough hours.</p>
		<p class="lead">AI changed that, but only after I learnt what to ask it. I saved every prompt that worked on real client accounts, organised them by task and built tools around them.</p>
		<p class="lead"><b>That library is the AI Profit System.</b> It is the same one I use every week, and now you can use it too.</p>
	</div>
</div></section>

<section class="sec"><div class="w">
	<p class="kick">What you get</p>
	<h2>What is inside the AI Profit System</h2>
	<p class="lead" style="max-width:680px">Everything sits in one private dashboard you can open on your phone or laptop.</p>
	<div class="cards"><?php foreach ( $inside as $c ) { echo '<div class="card"><div class="ic">' . $I( $c[0] ) . '</div><h3>' . esc_html( $c[1] ) . '</h3><p>' . esc_html( $c[2] ) . '</p></div>'; } // phpcs:ignore ?></div>
	<div class="c" style="margin-top:40px"><a class="btn" href="#buy" data-buy>Get instant access for <?php echo $n; // phpcs:ignore ?> <?php echo $arrow; // phpcs:ignore ?></a></div>
</div></section>

<?php echo ir_aps_quote( 'I used the prompt to create a calendar and my client loved it!!! She was so impressed.', 'Miss T' ); // phpcs:ignore ?>

<section class="sec alt"><div class="w">
	<p class="kick">Simple to use</p>
	<h2>How it works</h2>
	<div class="steps">
		<div class="step"><div class="n">1</div><h3>Add your details</h3><p>Your name, business, audience and offer. It takes two minutes and you only do it once.</p></div>
		<div class="step"><div class="n">2</div><h3>Search any task</h3><p>Captions, a 30-day content plan, a sales page, a cold DM, a proposal. Type it and pick a prompt.</p></div>
		<div class="step"><div class="n">3</div><h3>Copy and paste</h3><p>Tap Open in ChatGPT. Your prompt is already filled in with your details. Get the result in seconds.</p></div>
	</div>
</div></section>

<section class="sec"><div class="wn">
	<p class="kick">Your first week</p>
	<h2>What your first 7 days look like</h2>
	<div class="days"><?php foreach ( $days as $d ) { echo '<div class="day"><b>' . esc_html( $d[0] ) . '</b><div><h3>' . esc_html( $d[1] ) . '</h3><p>' . esc_html( $d[2] ) . '</p></div></div>'; } // phpcs:ignore ?></div>
</div></section>

<section class="sec alt"><div class="w c">
	<p class="kick">More messages</p>
	<h2>Still not sure? Read what they said</h2>
	<?php echo ir_aps_wall( $shots ); // phpcs:ignore ?>
</div></section>

<section class="sec"><div class="w">
	<h2>Same AI app. Very different results.</h2>
	<div class="vs">
		<div><h3>Without the system</h3>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Generic answers that sound like everyone else</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Half an hour of rewording for one caption</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Starting from a blank screen every day</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Guessing what to post this week</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Paying someone else for work you could do</div>
		</div>
		<div class="good"><h3>With the AI Profit System</h3>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>Answers written for your business and your audience</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A full caption, script or email in under a minute</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A ready prompt for almost any task you can think of</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>30 days of content ideas whenever you need them</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>One payment that keeps working for you</div>
		</div>
	</div>
</div></section>

<section class="sec alt"><div class="w c">
	<p class="kick">Do the maths</p>
	<h2><?php echo $n; // phpcs:ignore ?> is less than you think</h2>
	<div class="maths" style="text-align:left">
		<div><b>1 hour</b><p>saved a day on captions and ideas is over 30 hours back every month.</p></div>
		<div><b>1 client</b><p>won with a better proposal or content plan covers this many times over.</p></div>
		<div><b>1 payment</b><p>and you keep it. No monthly fee, and new prompts are added free.</p></div>
	</div>
</div></section>

<section class="sec"><div class="w">
	<h2>Is this for you?</h2>
	<div class="fit">
		<div><h3 style="margin-bottom:16px">Yes, if you are</h3>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A social media manager or freelancer who wants to deliver faster</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A business owner who handles your own content and marketing</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A creator who is tired of not knowing what to post</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>Someone who tried ChatGPT and felt let down by the answers</div>
		</div>
		<div><h3 style="margin-bottom:16px">Not for you, if</h3>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>You want results without ever opening the dashboard</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>You enjoy writing every prompt from scratch</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>You are looking for a get-rich-quick scheme</div>
		</div>
	</div>
</div></section>

<section class="sec alt" id="buy"><div class="w">
	<h2 class="c">Lock in <?php echo $n; // phpcs:ignore ?> before the timer ends</h2>
	<div class="offer">
		<?php echo ir_aps_cd( 'This price ends ' . $end . ':' ); // phpcs:ignore ?>
		<p class="small" style="margin:0">One-time payment</p>
		<div class="price"><b><?php echo $n; // phpcs:ignore ?></b><s><?php echo $w; // phpcs:ignore ?></s></div>
		<ul>
			<li class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>3,000+ ready prompts in 50+ categories</li>
			<li class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>Fill-in-once personal details and Open in ChatGPT</li>
			<li class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>Content Cloner, Comment Writer and Content Downloader</li>
			<li class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>Mega Prompt Generator, Reel Editor and Flyer Designer</li>
			<li class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>100+ ready-made Claude Skills</li>
			<li class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>New prompts and tools added at no extra cost</li>
		</ul>
		<button class="btn full" type="button" data-buy>Get instant access for <?php echo $n; // phpcs:ignore ?> <?php echo $arrow; // phpcs:ignore ?></button>
		<div class="trust"><span><?php echo $I( 'lock' ); // phpcs:ignore ?>Secure payment by Paystack</span><span><?php echo $I( 'bolt' ); // phpcs:ignore ?>Instant access</span><span><?php echo $I( 'refresh' ); // phpcs:ignore ?>Free updates</span></div>
	</div>
</div></section>

<section class="sec"><div class="wn faq">
	<h2>Questions</h2>
	<?php foreach ( $faq as $f ) { echo '<details><summary>' . esc_html( $f[0] ) . $I( 'plus' ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>'; } // phpcs:ignore ?>
</div></section>

<section class="sec alt"><div class="wn">
	<h2>You have two choices</h2>
	<div class="ps">
		<p>You can close this page and keep doing what you have been doing: typing short questions into ChatGPT, rewriting the answers, and starting from scratch every time you need to post.</p>
		<p>Or you can spend <?php echo $n; // phpcs:ignore ?> today and have 3,000+ prompts that already know what to say, in a dashboard you can open from your phone in the next two minutes.</p>
		<p style="margin-bottom:24px"><b>The price goes back up when the timer ends.</b> If you have read this far, you already know which one you want.</p>
		<a class="btn full" href="#buy" data-buy>Yes, give me access for <?php echo $n; // phpcs:ignore ?> <?php echo $arrow; // phpcs:ignore ?></a>
		<p class="small c" style="margin:14px 0 0">Questions first? <a href="https://wa.me/2348104699214?text=<?php echo rawurlencode( 'Hi Reuben, I have a question about the AI Profit System.' ); ?>" target="_blank" rel="noopener">Chat with me on WhatsApp</a></p>
	</div>
</div></section>

<footer class="foot"><div class="w">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Igho Reuben · <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy</a> · <a href="<?php echo esc_url( home_url( '/terms-of-service/' ) ); ?>">Terms</a></div></footer>
<div class="sticky"><div class="t"><b><?php echo $n; // phpcs:ignore ?></b>Ends in <span data-tm></span></div><button class="btn" type="button" data-buy>Get access</button></div>

<div class="modal" id="apsM" role="dialog" aria-modal="true" aria-labelledby="apsMt"><div class="mbox">
	<button class="mx" type="button" data-close aria-label="Close"><?php echo $I( 'x' ); // phpcs:ignore ?></button>
	<h3 id="apsMt">Where should we send your access?</h3>
	<p>Use an email you check. Your dashboard login goes there.</p>
	<form id="apsF" novalidate>
		<label for="apsN">Your name</label><input id="apsN" name="name" autocomplete="name" placeholder="Your full name">
		<label for="apsE">Email</label><input id="apsE" name="email" type="email" autocomplete="email" placeholder="you@email.com" required>
		<button class="btn full" type="submit">Pay <?php echo $n; // phpcs:ignore ?> securely</button>
		<div class="merr" id="apsErr" hidden></div>
	</form>
	<p class="small" style="text-align:center;margin:14px 0 0">Card, bank transfer and USSD accepted.</p>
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
	else :
		$S = esc_url( IR_APS_SELAR );
		echo ir_aps_head( 'AI Profit System for freelancers and social media managers', 'Deliver a week of client work in one evening. 3,000+ prompts, AI tools and 100+ Claude Skills built for freelancers and social media managers.' ) . '<style>' . ir_aps_css( 'dark' ) . '</style></head><body>'; // phpcs:ignore ?>
<div class="top">Freelancer price this week: <b><?php echo $n; // phpcs:ignore ?></b> (normally <?php echo $w; // phpcs:ignore ?>). Ends in<span class="tm" data-tm></span></div>
<header class="hero"><div class="w hgrid">
	<div>
		<p class="kick">For freelancers and social media managers</p>
		<h1>Your clients pay for results, <em>not hours.</em> Deliver a week of work in one evening.</h1>
		<p class="lead" style="margin:22px 0 30px">Content calendars, captions, scripts, proposals and ads, done properly in minutes. 3,000+ ready prompts and AI tools that turn ChatGPT into the assistant you never had.</p>
		<a class="btn" href="<?php echo $S; ?>" target="_blank" rel="noopener">Get it for <?php echo $n; // phpcs:ignore ?> <?php echo $arrow; // phpcs:ignore ?></a>
		<div class="proofline"><span class="stars"><?php echo str_repeat( $I( 'star' ), 5 ); // phpcs:ignore ?></span>"I used the prompt to create a calendar and my client loved it." Miss T</div>
	</div>
	<img class="heroimg cover" src="<?php echo ir_aps_img( 2932, 'large' ); ?>" alt="The AI Profit System" width="720" height="900">
</div>
<div class="w"><div class="stats"><div><b>3,000+</b><span>ready prompts</span></div><div><b>100+</b><span>Claude Skills</span></div><div><b>7</b><span>AI tools</span></div><div><b>1</b><span>payment, yours to keep</span></div></div></div>
</header>

<section class="sec alt"><div class="w c">
	<p class="kick">Proof</p>
	<h2>Freelancers are already using it on client work</h2>
	<p class="lead">Messages from buyers, sent straight to my WhatsApp.</p>
	<?php echo ir_aps_feat( $shots ); // phpcs:ignore ?>
</div></section>

<section class="sec"><div class="wn">
	<p class="kick">The real problem</p>
	<h2>You are not short of skill. You are short of time.</h2>
	<p class="lead">Every new client means another calendar, another 30 captions, more scripts, more reports. So you hit a ceiling:</p>
	<div class="pains">
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You turn down clients, or undercharge, because you cannot handle more work.</p></div>
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>Your evenings and weekends disappear into content planning.</p></div>
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You tried AI, but the answers were so generic you rewrote them anyway.</p></div>
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You know you should be pitching new clients, but there is never time left to do it.</p></div>
	</div>
	<p class="lead" style="margin-top:30px">The freelancers who break through this are not working longer. <b>They have a system that does the first 80% of every job for them.</b> This is that system.</p>
</div></section>

<section class="sec alt"><div class="w">
	<p class="kick">What it does for you</p>
	<h2>What you can hand a client by tonight</h2>
	<p class="lead" style="max-width:680px">Each of these used to take a full day. With the right prompt, they take minutes.</p>
	<div class="cards">
		<div class="card"><div class="ic"><?php echo $I( 'grid' ); // phpcs:ignore ?></div><h3>A 30-day content calendar</h3><p>Ideas, hooks, formats and captions for the whole month, built around your client's brand.</p></div>
		<div class="card"><div class="ic"><?php echo $I( 'video' ); // phpcs:ignore ?></div><h3>Reel scripts that hold attention</h3><p>Clone what is already working in their niche and turn it into original scripts.</p></div>
		<div class="card"><div class="ic"><?php echo $I( 'chat' ); // phpcs:ignore ?></div><h3>Captions and comments</h3><p>On-brand captions and real comments that grow engagement without sounding robotic.</p></div>
		<div class="card"><div class="ic"><?php echo $I( 'copy' ); // phpcs:ignore ?></div><h3>Proposals and pitches</h3><p>Proposals, cold DMs and follow-ups that help you win the next client.</p></div>
		<div class="card"><div class="ic"><?php echo $I( 'bolt' ); // phpcs:ignore ?></div><h3>Ads and sales copy</h3><p>Ad copy, landing page copy and offers for the brands you manage.</p></div>
		<div class="card"><div class="ic"><?php echo $I( 'clock' ); // phpcs:ignore ?></div><h3>Monthly reports</h3><p>Turn numbers into a clear report your client actually reads and understands.</p></div>
	</div>
	<div class="c" style="margin-top:40px"><a class="btn" href="<?php echo $S; ?>" target="_blank" rel="noopener">Get it for <?php echo $n; // phpcs:ignore ?> <?php echo $arrow; // phpcs:ignore ?></a></div>
</div></section>

<?php echo ir_aps_quote( 'I used one of the prompts for a client, and he loved it. These prompts actually make things very easy if you know the results you are meant to get.', 'Blessing' ); // phpcs:ignore ?>

<section class="sec alt"><div class="w me">
	<img src="<?php echo ir_aps_img( 2637, 'large' ); ?>" alt="Igho Reuben" loading="lazy">
	<div>
		<p class="kick">Who made this</p>
		<h2>Built on real client accounts</h2>
		<p class="lead">I'm Reuben. I manage social media for skincare brands and clinics, and I train social media managers. For a long time I was the bottleneck: every calendar, caption and script came from me.</p>
		<p class="lead">AI changed that, but only once I learnt what to ask. I saved every prompt that worked for real clients, organised them by task and built tools around them.</p>
		<p class="lead"><b>These are not prompts copied from the internet.</b> They are the ones I use every week to deliver for paying clients.</p>
	</div>
</div></section>

<section class="sec"><div class="wn">
	<p class="kick">Your first week</p>
	<h2>What changes in your first 7 days</h2>
	<div class="days"><?php foreach ( $days as $d ) { echo '<div class="day"><b>' . esc_html( $d[0] ) . '</b><div><h3>' . esc_html( $d[1] ) . '</h3><p>' . esc_html( $d[2] ) . '</p></div></div>'; } // phpcs:ignore ?></div>
</div></section>

<section class="sec alt"><div class="w c">
	<p class="kick">More messages</p>
	<h2>What buyers are saying</h2>
	<?php echo ir_aps_wall( $shots ); // phpcs:ignore ?>
</div></section>

<section class="sec"><div class="w">
	<h2>Doing it the old way vs. with the system</h2>
	<div class="vs">
		<div><h3>The old way</h3>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>A day to plan one client's month</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Taking fewer clients because there is no time</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Writer's block on every caption</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Generic AI answers you have to rewrite</div>
		</div>
		<div class="good"><h3>With the AI Profit System</h3>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A month planned in one sitting</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>Room to take on more clients</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A ready prompt for every task</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>Answers that already sound like your client</div>
		</div>
	</div>
</div></section>

<section class="sec alt"><div class="w c">
	<p class="kick">Do the maths</p>
	<h2>It pays for itself with one client</h2>
	<div class="maths" style="text-align:left">
		<div><b><?php echo $n; // phpcs:ignore ?></b><p>once. Less than what most clients pay you for a handful of posts.</p></div>
		<div><b>10+ hours</b><p>back every week when the first draft of every job is done for you.</p></div>
		<div><b>1 more client</b><p>is what that time is worth. Use it to pitch, deliver and grow.</p></div>
	</div>
</div></section>

<section class="sec" id="buy"><div class="w">
	<h2 class="c">Get the freelancer price before it ends</h2>
	<div class="offer">
		<?php echo ir_aps_cd( 'This price ends ' . $end . ':' ); // phpcs:ignore ?>
		<p class="small" style="margin:0">One-time payment</p>
		<div class="price"><b><?php echo $n; // phpcs:ignore ?></b><s><?php echo $w; // phpcs:ignore ?></s></div>
		<ul>
			<?php foreach ( $inside as $c ) { echo '<li class="li y">' . $I( 'check' ) . '<span><b>' . esc_html( $c[1] ) . '.</b> ' . esc_html( $c[2] ) . '</span></li>'; } // phpcs:ignore ?>
		</ul>
		<a class="btn full" href="<?php echo $S; ?>" target="_blank" rel="noopener">Get instant access for <?php echo $n; // phpcs:ignore ?> <?php echo $arrow; // phpcs:ignore ?></a>
		<div class="trust"><span><?php echo $I( 'lock' ); // phpcs:ignore ?>Secure checkout on Selar</span><span><?php echo $I( 'bolt' ); // phpcs:ignore ?>Instant access</span><span><?php echo $I( 'refresh' ); // phpcs:ignore ?>Free updates</span></div>
	</div>
</div></section>

<section class="sec alt"><div class="wn faq">
	<h2>Questions</h2>
	<?php foreach ( $faq as $f ) { echo '<details><summary>' . esc_html( $f[0] ) . $I( 'plus' ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>'; } // phpcs:ignore ?>
</div></section>

<section class="sec"><div class="wn">
	<h2>One last thing</h2>
	<div class="ps">
		<p>Next month will look exactly like this one unless something changes. Same number of clients, same late nights, same blank screen.</p>
		<p>For <?php echo $n; // phpcs:ignore ?>, you get the system I use to deliver for my own clients, and you can start using it tonight.</p>
		<p style="margin-bottom:24px"><b>This price ends when the timer hits zero.</b></p>
		<a class="btn full" href="<?php echo $S; ?>" target="_blank" rel="noopener">Yes, I want the AI Profit System <?php echo $arrow; // phpcs:ignore ?></a>
	</div>
</div></section>

<footer class="foot"><div class="w">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Igho Reuben · <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy</a> · <a href="<?php echo esc_url( home_url( '/terms-of-service/' ) ); ?>">Terms</a></div></footer>
<div class="sticky"><div class="t"><b><?php echo $n; // phpcs:ignore ?></b>Ends in <span data-tm></span></div><a class="btn" href="<?php echo $S; ?>" target="_blank" rel="noopener">Get access</a></div>
<?php echo ir_aps_js(); // phpcs:ignore ?>
</body></html>
	<?php
	endif;
	return ob_get_clean();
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
