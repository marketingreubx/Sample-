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

function ir_aps_css( $theme ) {
	$dark = $theme === 'dark';
	$v = $dark
		? '--bg:#0A1230;--bg2:#0F1A40;--card:#13214D;--line:#22346A;--ink:#F4F7FF;--muted:#AEBBDA;--acc:#FF7A1A;--acc2:#FF9A52;--btn:#FF7A1A;--btnh:#E8650E;--btnt:#0A1230;'
		: '--bg:#FFFFFF;--bg2:#F5F7FC;--card:#FFFFFF;--line:#E4E9F2;--ink:#0B1530;--muted:#55627D;--acc:#1660E8;--acc2:#1660E8;--btn:#0FA968;--btnh:#0B8E57;--btnt:#FFFFFF;';
	return ':root{' . $v . '}
*{box-sizing:border-box}html,body{overflow-x:hidden}.hgrid>*{min-width:0}html{-webkit-text-size-adjust:100%}body{margin:0;background:var(--bg);color:var(--ink);font:400 17px/1.65 "Host Grotesk",-apple-system,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased}
img{max-width:100%;display:block}a{color:inherit}
.w{max-width:1080px;margin:0 auto;padding:0 20px}.wn{max-width:760px;margin:0 auto;padding:0 20px}
.top{background:' . ( $dark ? '#060C22' : '#0B1530' ) . ';color:#DCE4F7;font-size:14px;text-align:center;padding:10px 16px}.top b{color:#fff}
h1,h2,h3{line-height:1.08;letter-spacing:-.025em;margin:0}
h1{font-size:clamp(34px,5.4vw,58px);font-weight:800}h2{font-size:clamp(28px,3.8vw,42px);font-weight:800;margin-bottom:14px}h3{font-size:20px;font-weight:700;letter-spacing:-.01em;line-height:1.25}
h1 em,h2 em{font-style:normal;color:var(--acc)}
.lead{font-size:clamp(17px,2vw,20px);color:var(--muted);line-height:1.6}
.sec{padding:84px 0}.alt{background:var(--bg2)}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;background:var(--btn);color:var(--btnt);text-decoration:none;font-family:inherit;font-weight:700;font-size:17px;line-height:1;padding:19px 30px;border-radius:14px;border:0;cursor:pointer;box-shadow:0 14px 30px -14px var(--btn);transition:transform .15s,background .15s}.btn:hover{background:var(--btnh);transform:translateY(-1px)}.btn .i{width:19px;height:19px}
.btn.full{width:100%}.small{font-size:14px;color:var(--muted)}
.hero{padding:56px 0 72px}.hgrid{display:grid;grid-template-columns:1.1fr .9fr;gap:48px;align-items:center}
.who{display:inline-flex;align-items:center;gap:10px;font-size:14.5px;font-weight:600;color:var(--muted);margin:0 0 18px}.who img{width:36px;height:36px;border-radius:50%;object-fit:cover}
.stars{display:inline-flex;gap:2px;color:#F5A524}.stars .i{width:17px;height:17px}
.proofline{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:18px 0 0;font-size:14.5px;color:var(--muted)}
.heroimg{border-radius:22px;box-shadow:0 40px 80px -40px rgba(11,21,48,.55);border:1px solid var(--line)}
.stats{display:grid;grid-template-columns:repeat(4,1fr);border:1px solid var(--line);border-radius:18px;background:var(--card);margin-top:44px}.stats div{padding:20px 18px}.stats div+div{border-left:1px solid var(--line)}.stats b{display:block;font-size:30px;font-weight:800;letter-spacing:-.02em;color:var(--acc)}.stats span{font-size:14px;color:var(--muted)}
.cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:34px}.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:24px}.card .ic{width:44px;height:44px;border-radius:12px;display:grid;place-items:center;background:' . ( $dark ? 'rgba(255,122,26,.14)' : '#EEF3FF' ) . ';color:var(--acc);margin-bottom:14px}.card p{margin:8px 0 0;color:var(--muted);font-size:15.5px;line-height:1.6}
.pains{display:grid;gap:12px;margin-top:26px}.pain{display:flex;gap:14px;align-items:flex-start;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:18px 20px}.pain .i{flex:none;color:#E5484D;margin-top:3px}.pain p{margin:0}
.vs{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:30px}.vs>div{border-radius:20px;padding:26px;border:1px solid var(--line);background:var(--card)}.vs .good{border-color:var(--acc);box-shadow:0 0 0 1px var(--acc) inset}.vs h3{margin-bottom:14px}.li{display:flex;gap:12px;align-items:flex-start;margin:0 0 12px;font-size:16px}.li .i{flex:none;margin-top:3px}.li.y .i{color:#0FA968}.li.n .i{color:#E5484D}
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:30px}.step{padding:24px;border-radius:18px;background:var(--card);border:1px solid var(--line)}.step .n{width:34px;height:34px;border-radius:50%;background:var(--acc);color:' . ( $dark ? '#0A1230' : '#fff' ) . ';display:grid;place-items:center;font-weight:800;margin-bottom:14px}.step p{margin:8px 0 0;color:var(--muted);font-size:15.5px}
.revs{columns:3;column-gap:16px;margin-top:30px}.rev{break-inside:avoid;background:var(--card);border:1px solid var(--line);border-radius:18px;padding:20px;margin:0 0 16px}.rev p{margin:10px 0 12px;font-size:15.5px;line-height:1.6}.rev b{font-size:14.5px}.rev .src{font-size:13px;color:var(--muted)}
.shots{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;padding:6px 2px 12px;margin-top:22px}.shots img{flex:0 0 250px;width:250px;border-radius:14px;border:1px solid var(--line);scroll-snap-align:start;height:auto;background:#fff}
.fit{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:28px}.fit>div{background:var(--card);border:1px solid var(--line);border-radius:20px;padding:26px}
.offer{max-width:620px;margin:30px auto 0;background:var(--card);border:2px solid var(--acc);border-radius:24px;padding:30px;box-shadow:0 40px 80px -50px rgba(11,21,48,.6)}.offer .price{display:flex;align-items:baseline;gap:12px;margin:6px 0 4px}.offer .price b{font-size:48px;font-weight:800;letter-spacing:-.03em}.offer .price s{font-size:22px;color:var(--muted)}.offer ul{list-style:none;padding:0;margin:18px 0 22px}.trust{display:flex;justify-content:center;gap:18px;flex-wrap:wrap;margin-top:14px;font-size:13.5px;color:var(--muted)}.trust span{display:inline-flex;align-items:center;gap:6px}.trust .i{width:15px;height:15px}
.faq details{border-bottom:1px solid var(--line);padding:18px 0}.faq summary{cursor:pointer;font-weight:700;font-size:17.5px;list-style:none;display:flex;justify-content:space-between;gap:14px}.faq summary::-webkit-details-marker{display:none}.faq summary .i{flex:none;transition:transform .2s;color:var(--acc)}.faq details[open] summary .i{transform:rotate(45deg)}.faq p{margin:10px 0 0;color:var(--muted)}
.me{display:grid;grid-template-columns:260px 1fr;gap:36px;align-items:center}.me img{border-radius:22px;aspect-ratio:4/5;object-fit:cover}
.foot{padding:34px 0 110px;text-align:center;font-size:13.5px;color:var(--muted);border-top:1px solid var(--line)}.foot a{color:var(--muted)}
.sticky{position:fixed;left:0;right:0;bottom:0;z-index:50;background:' . ( $dark ? 'rgba(10,18,48,.96)' : 'rgba(255,255,255,.97)' ) . ';border-top:1px solid var(--line);padding:10px 16px;display:none;align-items:center;gap:12px;backdrop-filter:blur(10px)}.sticky .t{flex:1;font-size:14px;line-height:1.3}.sticky .t b{display:block;font-size:17px}.sticky .btn{padding:14px 18px;font-size:15px}
.modal{position:fixed;inset:0;z-index:60;background:rgba(6,12,34,.6);display:none;align-items:center;justify-content:center;padding:16px}.modal.on{display:flex}.mbox{background:#fff;color:#0B1530;border-radius:22px;width:100%;max-width:440px;padding:28px;position:relative}.mbox h3{font-size:22px;margin-bottom:6px}.mbox p{margin:0 0 16px;color:#55627D;font-size:15px}.mbox label{display:block;font-size:14px;font-weight:700;margin:0 0 6px}.mbox input{width:100%;border:1.5px solid #E4E9F2;border-radius:12px;padding:14px;font-family:inherit;font-weight:500;font-size:16px;margin:0 0 14px;outline:0}.mbox input:focus{border-color:#1660E8}.mx{position:absolute;top:12px;right:12px;background:none;border:0;cursor:pointer;color:#55627D;padding:6px}.merr{color:#B42318;font-size:14px;margin:10px 0 0}.mok{background:#ECFDF3;color:#067647;border-radius:12px;padding:12px 14px;font-size:15px;font-weight:600}
@media(max-width:860px){.hgrid,.vs,.fit,.me{grid-template-columns:1fr}.hgrid{gap:28px}.cards,.steps{grid-template-columns:1fr}.revs{columns:1}.stats{grid-template-columns:1fr 1fr}.stats div:nth-child(3){border-left:0}.stats div:nth-child(n+3){border-top:1px solid var(--line)}.sec{padding:60px 0}.hero{padding:34px 0 52px}.sticky{display:flex}.me img{max-width:260px}.heroimg.cover{max-width:300px!important;margin:0 auto}}
';
}

function ir_aps_head( $title, $desc ) {
	return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $title ) . '</title><meta name="description" content="' . esc_attr( $desc ) . '"><meta property="og:title" content="' . esc_attr( $title ) . '"><meta property="og:description" content="' . esc_attr( $desc ) . '"><meta property="og:image" content="' . ir_aps_img( 2942, 'full' ) . '"><link rel="icon" href="' . esc_url( get_site_icon_url( 64 ) ) . '"><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Host+Grotesk:wght@400;500;600;700;800&display=swap">';
}

function ir_aps_page( $v ) {
	[ $price, $was ] = ir_aps_price();
	$n = '&#8358;' . number_format( $price ); $w = '&#8358;' . number_format( $was );
	$I = 'ir_aps_icon';
	$reviews = ir_aps_reviews();
	$shots = [ 2962, 2969, 2972, 2973, 2966, 2964, 2965, 2961, 2963, 2970 ];
	$inside = [
		[ 'grid', '3,000+ ready prompts', 'For social media, content, sales, offers, ads, emails, client work and running your business. Over 50 categories.' ],
		[ 'user', 'Fill in your details once', 'Add your business, audience and offer one time. Every prompt fills itself in, so the answers sound like you.' ],
		[ 'copy', 'Open in ChatGPT, Claude or Gemini', 'One tap copies the prompt and opens your AI app. No retyping, no guessing what to say.' ],
		[ 'video', 'Content Cloner', 'Paste any viral Reel or TikTok. Get why it worked, topics for your niche and your own script.' ],
		[ 'chat', 'Comment Writer', 'Thoughtful comments for any post, so your engagement and outreach never sound like a bot.' ],
		[ 'bolt', '100+ Claude Skills and more tools', 'Mega prompt generator, content downloader, reel editor, flyer designer and ready-made Claude Skills.' ],
	];
	$faq = [
		[ 'How do I get access after paying?', $v === 'pay' ? 'Straight away. Pay with your email, and your account is created and opened for you on this page. Your login details also land in your email.' : 'Straight away. After you pay on Selar, you get your access link by email and on the Selar download page.' ],
		[ 'Which AI app do I need?', 'Any of them. The prompts work with ChatGPT, Claude, Gemini and Meta AI, including the free versions.' ],
		[ 'Is it a one-time payment?', 'Yes. You pay once and keep access. New prompts and tools are added regularly at no extra cost.' ],
		[ 'I am not good with AI. Will this work for me?', 'That is exactly who it was built for. You do not write prompts. You fill in your details once, pick the task and copy.' ],
		[ 'Can I use it for client work?', 'Yes. Many buyers use it to plan content calendars, write captions, proposals and ads for their clients.' ],
		[ 'Can I use it on my phone?', 'Yes. The dashboard works on any phone or laptop, and the copy buttons open your AI app directly.' ],
	];

	ob_start();
	if ( $v === 'pay' ) :
		echo ir_aps_head( 'AI Profit System: 3,000+ prompts that do the work for you', 'Stop guessing what to type into ChatGPT. 3,000+ ready prompts, AI tools and 100+ Claude Skills in one dashboard. One payment, instant access.' ) . '<style>' . ir_aps_css( 'light' ) . '</style></head><body>'; // phpcs:ignore ?>
<div class="top">One payment. <b>Instant access</b> the moment you pay.</div>
<header class="hero"><div class="w hgrid">
	<div>
		<p class="who"><img src="<?php echo ir_aps_img( 2635, 'thumbnail' ); ?>" alt="">By Igho Reuben, social media manager and trainer</p>
		<h1>You are not bad at AI. You just don't know <em>what to type.</em></h1>
		<p class="lead" style="margin:20px 0 28px">The AI Profit System gives you 3,000+ ready prompts that already know what to say. Fill in your details once, pick the task, copy, and get work you would be proud to post or send to a client.</p>
		<a class="btn" href="#buy" data-buy>Get instant access for <?php echo $n; // phpcs:ignore ?> <?php echo $I( 'arrow' ); // phpcs:ignore ?></a>
		<div class="proofline"><span class="stars"><?php echo str_repeat( $I( 'star' ), 5 ); // phpcs:ignore ?></span>Loved by freelancers, social media managers and business owners</div>
	</div>
	<img class="heroimg" src="<?php echo ir_aps_img( 2942, 'full' ); ?>" alt="The AI Profit System dashboard" width="864" height="576">
</div>
<div class="w"><div class="stats"><div><b>3,000+</b><span>ready prompts</span></div><div><b>50+</b><span>categories</span></div><div><b>100+</b><span>Claude Skills</span></div><div><b>Free</b><span>updates for life</span></div></div></div>
</header>

<section class="sec alt"><div class="wn">
	<h2>Here is what usually happens.</h2>
	<p class="lead">You open ChatGPT with a clear idea of what you want. Then this:</p>
	<div class="pains">
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You type something short like "write me a caption for my skincare brand" and get the same flat answer everyone else gets.</p></div>
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You spend 30 minutes going back and forth, rewording, and still end up rewriting most of it yourself.</p></div>
		<div class="pain"><?php echo $I( 'x' ); // phpcs:ignore ?><p>You watch people online get amazing results and wonder what they know that you don't.</p></div>
	</div>
	<p class="lead" style="margin-top:26px">What they know is the prompt. The answer is only as good as what you ask, and most people were never shown how to ask. <b style="color:var(--ink)">So I wrote the prompts for you.</b></p>
</div></section>

<section class="sec"><div class="w">
	<h2>What is inside the AI Profit System</h2>
	<p class="lead" style="max-width:640px">Everything sits in one private dashboard you can open on your phone or laptop.</p>
	<div class="cards"><?php foreach ( $inside as $c ) { echo '<div class="card"><div class="ic">' . $I( $c[0] ) . '</div><h3>' . esc_html( $c[1] ) . '</h3><p>' . esc_html( $c[2] ) . '</p></div>'; } // phpcs:ignore ?></div>
</div></section>

<section class="sec alt"><div class="w">
	<h2>How it works</h2>
	<div class="steps">
		<div class="step"><div class="n">1</div><h3>Add your details</h3><p>Your name, business, audience and offer. It takes two minutes and you only do it once.</p></div>
		<div class="step"><div class="n">2</div><h3>Search any task</h3><p>Captions, a 30-day content plan, a sales page, a cold DM, a proposal. Type it and pick a prompt.</p></div>
		<div class="step"><div class="n">3</div><h3>Copy and paste</h3><p>Tap Open in ChatGPT. Your prompt is already filled in with your details. Get the result in seconds.</p></div>
	</div>
</div></section>

<section class="sec"><div class="w">
	<h2>What buyers are saying</h2>
	<p class="lead">Messages sent to me on WhatsApp. Shared with permission.</p>
	<div class="revs"><?php foreach ( $reviews as $r ) { echo '<div class="rev"><span class="stars">' . str_repeat( $I( 'star' ), 5 ) . '</span><p>' . esc_html( $r[1] ) . '</p><b>' . esc_html( $r[0] ) . '</b> <span class="src">via WhatsApp</span></div>'; } // phpcs:ignore ?></div>
</div></section>

<section class="sec alt"><div class="w">
	<h2>Same AI app. Very different results.</h2>
	<div class="vs">
		<div><h3>Without the system</h3>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Generic answers that sound like everyone else</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Half an hour of rewording for one caption</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Starting from a blank screen every day</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>Guessing what to post this week</div>
		</div>
		<div class="good"><h3>With the AI Profit System</h3>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>Answers written for your business and your audience</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A full caption, script or email in under a minute</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A ready prompt for almost any task you can think of</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>30 days of content ideas whenever you need them</div>
		</div>
	</div>
</div></section>

<section class="sec"><div class="w">
	<h2>Is this for you?</h2>
	<div class="fit">
		<div><h3 style="margin-bottom:14px">Yes, if you are</h3>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A social media manager or freelancer who wants to deliver faster</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A business owner who handles your own content and marketing</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>A creator who is tired of not knowing what to post</div>
			<div class="li y"><?php echo $I( 'check' ); // phpcs:ignore ?>Someone who tried ChatGPT and felt let down by the answers</div>
		</div>
		<div><h3 style="margin-bottom:14px">Not for you, if</h3>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>You want results without ever opening the dashboard</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>You enjoy writing every prompt from scratch</div>
			<div class="li n"><?php echo $I( 'x' ); // phpcs:ignore ?>You are looking for a get-rich-quick scheme</div>
		</div>
	</div>
</div></section>

<section class="sec alt" id="buy"><div class="w">
	<h2 style="text-align:center">Get the AI Profit System today</h2>
	<div class="offer">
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
		<button class="btn full" type="button" data-buy>Get instant access for <?php echo $n; // phpcs:ignore ?> <?php echo $I( 'arrow' ); // phpcs:ignore ?></button>
		<div class="trust"><span><?php echo $I( 'lock' ); // phpcs:ignore ?>Secure payment by Paystack</span><span><?php echo $I( 'bolt' ); // phpcs:ignore ?>Instant access</span><span><?php echo $I( 'refresh' ); // phpcs:ignore ?>Free updates</span></div>
	</div>
</div></section>

<section class="sec"><div class="wn faq">
	<h2>Questions</h2>
	<?php foreach ( $faq as $f ) { echo '<details><summary>' . esc_html( $f[0] ) . $I( 'plus' ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>'; } // phpcs:ignore ?>
	<div style="text-align:center;margin-top:40px"><a class="btn" href="#buy" data-buy>Get instant access for <?php echo $n; // phpcs:ignore ?> <?php echo $I( 'arrow' ); // phpcs:ignore ?></a><p class="small" style="margin-top:12px">Questions first? <a href="https://wa.me/2348104699214?text=<?php echo rawurlencode( 'Hi Reuben, I have a question about the AI Profit System.' ); ?>" target="_blank" rel="noopener">Chat with me on WhatsApp</a></p></div>
</div></section>

<footer class="foot"><div class="w">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Igho Reuben · <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy</a> · <a href="<?php echo esc_url( home_url( '/terms-of-service/' ) ); ?>">Terms</a></div></footer>
<div class="sticky"><div class="t"><b><?php echo $n; // phpcs:ignore ?></b>One payment, instant access</div><button class="btn" type="button" data-buy>Get access</button></div>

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
		echo ir_aps_head( 'AI Profit System for freelancers and social media managers', 'Deliver a week of client work in one evening. 3,000+ prompts, AI tools and 100+ Claude Skills built for freelancers and social media managers.' ) . '<style>' . ir_aps_css( 'dark' ) . '</style></head><body>'; // phpcs:ignore ?>
<div class="top">Built for <b>freelancers and social media managers</b> who want to deliver more in less time.</div>
<header class="hero"><div class="w hgrid">
	<div>
		<h1>Your clients pay for results, <em>not hours.</em> Deliver a week of work in one evening.</h1>
		<p class="lead" style="margin:20px 0 28px">Content calendars, captions, scripts, proposals and ads, done properly in minutes. 3,000+ ready prompts and AI tools that turn ChatGPT into the assistant you never had.</p>
		<a class="btn" href="<?php echo esc_url( IR_APS_SELAR ); ?>" target="_blank" rel="noopener">Get it for <?php echo $n; // phpcs:ignore ?> <?php echo $I( 'arrow' ); // phpcs:ignore ?></a>
		<div class="proofline"><span class="stars"><?php echo str_repeat( $I( 'star' ), 5 ); // phpcs:ignore ?></span>"I used the prompt to create a calendar and my client loved it." Miss T</div>
	</div>
	<img class="heroimg cover" src="<?php echo ir_aps_img( 2932, 'large' ); ?>" alt="The AI Profit System" width="720" height="900" style="max-width:420px;justify-self:center">
</div>
<div class="w"><div class="stats"><div><b>3,000+</b><span>ready prompts</span></div><div><b>100+</b><span>Claude Skills</span></div><div><b>7</b><span>AI tools</span></div><div><b>1</b><span>payment, yours to keep</span></div></div></div>
</header>

<section class="sec alt"><div class="w">
	<h2>What you can hand a client by tonight</h2>
	<p class="lead" style="max-width:640px">Each of these used to take a full day. With the right prompt, they take minutes.</p>
	<div class="cards">
		<div class="card"><div class="ic"><?php echo $I( 'grid' ); // phpcs:ignore ?></div><h3>A 30-day content calendar</h3><p>Ideas, hooks, formats and captions for the whole month, built around your client's brand.</p></div>
		<div class="card"><div class="ic"><?php echo $I( 'video' ); // phpcs:ignore ?></div><h3>Reel scripts that hold attention</h3><p>Clone what is already working in their niche and turn it into original scripts.</p></div>
		<div class="card"><div class="ic"><?php echo $I( 'chat' ); // phpcs:ignore ?></div><h3>Captions and comments</h3><p>On-brand captions and real comments that grow engagement without sounding robotic.</p></div>
		<div class="card"><div class="ic"><?php echo $I( 'copy' ); // phpcs:ignore ?></div><h3>Proposals and pitches</h3><p>Proposals, cold DMs and follow-ups that help you win the next client.</p></div>
		<div class="card"><div class="ic"><?php echo $I( 'bolt' ); // phpcs:ignore ?></div><h3>Ads and sales copy</h3><p>Ad copy, landing page copy and offers for the brands you manage.</p></div>
		<div class="card"><div class="ic"><?php echo $I( 'clock' ); // phpcs:ignore ?></div><h3>Monthly reports</h3><p>Turn numbers into a clear report your client actually reads and understands.</p></div>
	</div>
</div></section>

<section class="sec"><div class="w me">
	<img src="<?php echo ir_aps_img( 2637, 'large' ); ?>" alt="Igho Reuben" loading="lazy">
	<div>
		<h2>Why I built this</h2>
		<p class="lead">I'm Reuben. I manage social media for skincare brands and clinics, and I train social media managers. For a long time I was the bottleneck: every calendar, caption and script came from me.</p>
		<p class="lead">AI changed that, but only once I learnt what to ask. I saved every prompt that worked for real clients, organised them by task and built tools around them. That library is the AI Profit System, and it is the same one I use every week.</p>
	</div>
</div></section>

<section class="sec alt"><div class="w">
	<h2>Freelancers are already using it on client work</h2>
	<div class="revs"><?php foreach ( array_merge( array_slice( $reviews, 1, 2 ), array_slice( $reviews, 3 ), array_slice( $reviews, 0, 1 ) ) as $r ) { echo '<div class="rev"><span class="stars">' . str_repeat( $I( 'star' ), 5 ) . '</span><p>' . esc_html( $r[1] ) . '</p><b>' . esc_html( $r[0] ) . '</b> <span class="src">via WhatsApp</span></div>'; } // phpcs:ignore ?></div>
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

<section class="sec alt"><div class="w">
	<h2 style="text-align:center">Everything you get</h2>
	<div class="offer">
		<p class="small" style="margin:0">One-time payment</p>
		<div class="price"><b><?php echo $n; // phpcs:ignore ?></b><s><?php echo $w; // phpcs:ignore ?></s></div>
		<ul>
			<?php foreach ( $inside as $c ) { echo '<li class="li y">' . $I( 'check' ) . '<span><b>' . esc_html( $c[1] ) . '.</b> ' . esc_html( $c[2] ) . '</span></li>'; } // phpcs:ignore ?>
		</ul>
		<a class="btn full" href="<?php echo esc_url( IR_APS_SELAR ); ?>" target="_blank" rel="noopener">Get instant access for <?php echo $n; // phpcs:ignore ?> <?php echo $I( 'arrow' ); // phpcs:ignore ?></a>
		<div class="trust"><span><?php echo $I( 'lock' ); // phpcs:ignore ?>Secure checkout on Selar</span><span><?php echo $I( 'bolt' ); // phpcs:ignore ?>Instant access</span><span><?php echo $I( 'refresh' ); // phpcs:ignore ?>Free updates</span></div>
	</div>
</div></section>

<section class="sec"><div class="wn faq">
	<h2>Questions</h2>
	<?php foreach ( $faq as $f ) { echo '<details><summary>' . esc_html( $f[0] ) . $I( 'plus' ) . '</summary><p>' . esc_html( $f[1] ) . '</p></details>'; } // phpcs:ignore ?>
	<div style="text-align:center;margin-top:40px"><a class="btn" href="<?php echo esc_url( IR_APS_SELAR ); ?>" target="_blank" rel="noopener">Get it for <?php echo $n; // phpcs:ignore ?> <?php echo $I( 'arrow' ); // phpcs:ignore ?></a></div>
</div></section>

<footer class="foot"><div class="w">&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> Igho Reuben · <a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy</a> · <a href="<?php echo esc_url( home_url( '/terms-of-service/' ) ); ?>">Terms</a></div></footer>
<div class="sticky"><div class="t"><b><?php echo $n; // phpcs:ignore ?></b>One payment, instant access</div><a class="btn" href="<?php echo esc_url( IR_APS_SELAR ); ?>" target="_blank" rel="noopener">Get access</a></div>
</body></html>
	<?php
	endif;
	return ob_get_clean();
}
