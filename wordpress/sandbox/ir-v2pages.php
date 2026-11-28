<?php
/**
 * v2 page redesign (all pages except Home). Run with IR_BUILD defined and ir-build.php loaded.
 * New sections: photo hero with glass proof card, stat row, split media with floating stat,
 * image service cards with one highlighted card, navy CTA band. Existing working sections
 * (pricing, forms, proof, work, FAQ) are kept and restyled by the irv2 CSS layer.
 */
if ( ! defined( 'ABSPATH' ) || ! defined( 'IR_BUILD' ) || function_exists( 'irv_rebuild' ) ) { return; }

function irv_att( $id ) {
	return [ 'id' => (int) $id, 'url' => (string) wp_get_attachment_image_url( (int) $id, 'large' ), 'alt' => (string) ( get_post_meta( (int) $id, '_wp_attachment_image_alt', true ) ?: get_the_title( (int) $id ) ) ];
}
function irv_bgimg( $id, $pos = 'center center' ) {
	return [ 'background_background' => 'classic', 'background_image' => [ 'id' => (int) $id, 'url' => (string) wp_get_attachment_image_url( (int) $id, 'full' ) ], 'background_position' => $pos, 'background_size' => 'cover', 'background_repeat' => 'no-repeat' ];
}
function irv_glass( $img, $t, $s ) {
	return ir_c( [ 'dir' => 'row', 'gap' => 14, 'align' => 'center', 'pad' => 14, 'cls' => 'irv-glass', 'title' => 'Proof card' ], [
		$img ? ir_img( irv_att( $img ), '11', [ 'cls' => 'irv-glass-img' ] ) : null,
		ir_c( [ 'gap' => 2 ], [ ir_h( $t, 'div', 'irh4', 'irwhite' ), ir_text( '<p>' . $s . '</p>', '#C9D3EA', 'irsmall' ) ] ),
	] );
}
function irv_hero( $img, $pill, $h1, $sub, $b1, $b2 = null, $float = null, $pos = 'center center' ) {
	$left = ir_c( [ 'w' => 60, 'w_t' => 100, 'gap' => 22, 'cls' => 'irv-hero-copy' ], [
		ir_h( $pill, 'div', 'irsmallb', '#FFC59B', [ 'cls' => 'irv-pill' ] ),
		ir_h( $h1, 'h1', 'irh1', 'irwhite' ),
		ir_text( '<p>' . $sub . '</p>', '#D3DCEF', 'irlead', [ 'maxw' => 580 ] ),
		ir_c( [ 'dir' => 'row', 'gap' => 12, 'wrap' => 1 ], [ ir_btn( $b1[0], $b1[1], 'primary' ), $b2 ? ir_btn( $b2[0], $b2[1], 'white' ) : null ] ),
	] );
	$right = $float ? ir_c( [ 'w' => 34, 'w_t' => 100, 'align' => 'flex-end', 'align_m' => 'flex-start', 'cls' => 'irv-hero-side' ], [ $float ] ) : null;
	$box = ir_c( [ 'dir' => 'row', 'dir_t' => 'column', 'justify' => 'space-between', 'align' => 'flex-end', 'align_m' => 'flex-start', 'gap' => 32, 'pad' => [ 72, 64 ], 'pad_t' => [ 56, 40 ], 'pad_m' => [ 120, 22, 32, 22 ], 'minh' => 620, 'radius' => 32, 'cls' => 'irv-hero', 'set' => irv_bgimg( $img, $pos ) ], [ $left, $right ] );
	return ir_section( [ 'bg' => 'irbg', 'pad' => [ 16, 16, 0, 16 ], 'pad_m' => [ 8, 8, 0, 8 ], 'boxed' => 1440, 'gap' => 0, 'title' => 'Hero' ], [ $box ] );
}
function irv_stats( $items ) {
	$cells = [];
	foreach ( $items as $it ) { $cells[] = ir_c( [ 'gap' => 6, 'pad' => [ 6, 24 ], 'pad_m' => [ 6, 14 ], 'cls' => 'irv-stat' ], [ ir_h( $it[0], 'div', 'irstat', '#D9590B' ), ir_text( '<p>' . $it[1] . '</p>', 'irmuted', 'irsmall' ) ] ); }
	return ir_section( [ 'bg' => 'irbg', 'pad' => [ 56, 24, 24, 24 ], 'pad_m' => [ 40, 16, 8, 16 ], 'gap' => 0, 'title' => 'Stats' ], [ ir_c( [ 'grid' => [ count( $items ), 2, 2 ], 'gap' => [ 0, 28 ], 'cls' => 'irv-stats' ], $cells ) ] );
}
function irv_split( $img, $fn, $fl, $h2, $p, $checks, $btn = null, $flip = false, $bg = 'irsurface' ) {
	$media = ir_c( [ 'w' => 46, 'w_t' => 100, 'cls' => 'irv-media' ], [
		ir_img( irv_att( $img ), '45', [ 'cls' => 'irv-media-img' ] ),
		ir_c( [ 'gap' => 2, 'pad' => [ 18, 22 ], 'cls' => 'irv-float', 'title' => 'Floating stat' ], [ ir_h( $fn, 'div', 'irh2', 'irtext' ), ir_text( '<p>' . $fl . '</p>', 'irmuted', 'irsmall' ) ] ),
	] );
	$copy = ir_c( [ 'w' => 48, 'w_t' => 100, 'gap' => 20 ], [
		ir_h( $h2, 'h2', 'irh2', 'irtext' ),
		ir_text( '<p>' . $p . '</p>', 'irmuted', 'irlead', [ 'maxw' => 560 ] ),
		ir_checks( $checks, 'irtext', [ 'cls' => 'irv-checks' ] ),
		$btn ? ir_btn( $btn[0], $btn[1], 'primary' ) : null,
	] );
	return ir_section( [ 'bg' => $bg, 'title' => 'Split' ], [ ir_c( [ 'dir' => 'row', 'dir_t' => 'column', 'gap' => 72, 'gap_m' => 40, 'align' => 'center', 'justify' => 'space-between' ], $flip ? [ $copy, $media ] : [ $media, $copy ] ) ] );
}
function irv_cards( $h2, $sub, $cards, $hl = 0, $bg = 'irbg', $id = '' ) {
	$cs = [];
	foreach ( $cards as $i => $c ) {
		$on = $i === $hl;
		$cs[] = ir_c( [ 'gap' => 10, 'pad' => [ 26, 24, 16, 24 ], 'radius' => 24, 'cls' => 'irv-card' . ( $on ? ' is-hl' : '' ), 'link' => $c[3], 'title' => wp_strip_all_tags( $c[0] ), 'bg' => $on ? 'iraccent' : 'irsurface', 'border' => $on ? 'iraccent' : 'irborder' ], [
			ir_h( $c[0], 'h3', 'irh3', $on ? 'irwhite' : 'irtext' ),
			ir_text( '<p>' . $c[1] . '</p>', $on ? '#DCE6FF' : 'irmuted', 'irsmall' ),
			ir_img( irv_att( $c[2] ), '43', [ 'cls' => 'irv-card-img' ] ),
		] );
	}
	$o = [ 'bg' => $bg, 'title' => 'Cards' ]; if ( $id ) { $o['id'] = $id; }
	return ir_section( $o, [
		ir_c( [ 'gap' => 14, 'w' => 66, 'w_t' => 100 ], [ ir_h( $h2, 'h2', 'irh2', 'irtext' ), $sub ? ir_text( '<p>' . $sub . '</p>', 'irmuted', 'irlead', [ 'maxw' => 620 ] ) : null ] ),
		ir_c( [ 'grid' => [ min( 4, count( $cards ) ), 2, 1 ], 'gap' => 18 ], $cs ),
	] );
}
function irv_band( $h2, $p, $b1, $b2, $img ) {
	$copy = ir_c( [ 'w' => 56, 'w_t' => 100, 'gap' => 20, 'pad' => [ 64, 56 ], 'pad_m' => [ 40, 24 ] ], [
		ir_h( $h2, 'h2', 'irh2', 'irwhite' ),
		ir_text( '<p>' . $p . '</p>', 'irbandmuted', 'irlead', [ 'maxw' => 520 ] ),
		ir_c( [ 'dir' => 'row', 'gap' => 12, 'wrap' => 1 ], [ ir_btn( $b1[0], $b1[1], 'primary' ), $b2 ? ir_btn( $b2[0], $b2[1], 'ghost-band' ) : null ] ),
	] );
	$media = ir_c( [ 'w' => 40, 'w_t' => 100, 'cls' => 'irv-band-media' ], [ ir_img( irv_att( $img ), '45', [ 'cls' => 'irv-band-img' ] ) ] );
	return ir_section( [ 'bg' => 'irbg', 'pad' => [ 40, 24, 96, 24 ], 'pad_m' => [ 24, 14, 64, 14 ], 'title' => 'Final CTA' ], [ ir_c( [ 'dir' => 'row', 'dir_t' => 'column', 'bg' => 'irband', 'radius' => 32, 'cls' => 'irv-band ir-on-band', 'align' => 'center', 'justify' => 'space-between' ], [ $copy, $media ] ) ] );
}

/** Keep chosen existing sections (in the given order), drop the rest, add the new ones. */
function irv_rebuild( $pid, $top, $keep, $bottom = [], $ids = [] ) {
	$raw = get_post_meta( $pid, '_elementor_data', true );
	if ( ! get_post_meta( $pid, '_elementor_data_bak_v2', true ) ) { update_post_meta( $pid, '_elementor_data_bak_v2', wp_slash( $raw ) ); }
	$old = json_decode( $raw, true ); $by = [];
	foreach ( (array) $old as $s ) { $by[ $s['settings']['_title'] ?? '' ] = $s; }
	$kept = []; $missing = [];
	foreach ( $keep as $t ) {
		if ( ! isset( $by[ $t ] ) ) { $missing[] = $t; continue; }
		$s = $by[ $t ];
		if ( ! empty( $ids[ $t ] ) && empty( $s['settings']['_element_id'] ) ) { $s['settings']['_element_id'] = $ids[ $t ]; }
		$s['settings']['css_classes'] = trim( ( $s['settings']['css_classes'] ?? '' ) . ' irv-kept' );
		$kept[] = $s;
	}
	$els = array_merge( array_values( array_filter( $top ) ), $kept, array_values( array_filter( $bottom ) ) );
	$r = ir_save( $pid, $els );
	return [ 'pid' => $pid, 'saved' => $r === true, 'sections' => count( $els ), 'missing' => $missing ];
}

function irv_css_layer() {
	$css = <<<'CSS'
.irv-hero{position:relative;overflow:hidden;isolation:isolate}
.irv-hero:before{content:"";position:absolute;inset:0;z-index:0;background:linear-gradient(90deg,rgba(7,18,51,.94) 0%,rgba(7,18,51,.82) 42%,rgba(7,18,51,.28) 100%)}
.irv-hero>.e-con-inner>*,.irv-hero>*{position:relative;z-index:1}
.irv-hero h1{letter-spacing:-.02em;line-height:1.06!important;max-width:720px}
.irv-pill .elementor-heading-title{display:inline-block;padding:8px 14px;border-radius:999px;border:1px solid rgba(255,154,82,.4);background:rgba(255,122,26,.12);letter-spacing:.06em;text-transform:uppercase;font-size:12.5px!important}
.irv-glass{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.24);border-radius:22px;-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);max-width:340px}
.irv-glass-img{width:68px!important;flex:none}.irv-glass-img img{border-radius:14px;aspect-ratio:1;object-fit:cover;object-position:top}
.irv-stats .irv-stat+.irv-stat{border-left:1px solid var(--e-global-color-irborder)}
.irv-stat .elementor-heading-title{letter-spacing:-.03em;line-height:1!important}
.irv-media{position:relative}
.irv-media-img img{border-radius:28px;width:100%;object-fit:cover}
.irv-float{position:absolute!important;right:-28px;bottom:-28px;background:#fff;border:1px solid var(--e-global-color-irborder);border-radius:20px;box-shadow:0 24px 48px -24px rgba(10,22,51,.28);width:auto!important;max-width:220px}
.irv-float .elementor-heading-title{line-height:1!important}
.irv-checks .elementor-icon-list-items{display:grid!important;grid-template-columns:1fr 1fr;gap:12px 24px}
.irv-checks .elementor-icon-list-item{margin:0!important;padding:0!important}
.irv-card{position:relative;transition:transform .2s ease,box-shadow .2s ease;text-decoration:none}
.irv-card:hover{transform:translateY(-4px);box-shadow:0 24px 48px -28px rgba(10,22,51,.35)}
.irv-card:after{content:"↗";position:absolute;top:22px;right:22px;width:40px;height:40px;border-radius:50%;display:grid;place-items:center;font-size:17px;border:1px solid var(--e-global-color-irborder);color:var(--e-global-color-irtext);background:#fff}
.irv-card.is-hl:after{border-color:transparent;color:var(--e-global-color-iraccent)}
.irv-card h3{padding-right:48px}
.irv-card-img{margin-top:auto}.irv-card-img img{border-radius:18px;aspect-ratio:4/3;object-fit:cover;object-position:center 30%;width:100%}
.irv-band{overflow:visible}
.irv-band-media{align-self:stretch}
.irv-band-img img{border-radius:24px;width:100%;height:100%;min-height:340px;object-fit:cover;margin:-32px 0 -32px;box-shadow:0 30px 60px -30px rgba(0,0,0,.6)}
.irv-kept .ir-card,.irv-kept .ir-tier{border-radius:24px}
@media(max-width:1024px){.irv-float{right:16px;bottom:-22px}.irv-band-img img{margin:0;min-height:260px}.irv-band-media{padding:0 24px 24px}}
@media(max-width:767px){.irv-hero{min-height:0!important}.irv-hero:before{background:linear-gradient(180deg,rgba(7,18,51,.55) 0%,rgba(7,18,51,.92) 55%,rgba(7,18,51,.96) 100%)}.irv-glass{max-width:100%}.irv-stats .irv-stat+.irv-stat{border-left:0}.irv-stats .irv-stat:nth-child(even){border-left:1px solid var(--e-global-color-irborder)}.irv-checks .elementor-icon-list-items{grid-template-columns:1fr}.irv-float{position:relative!important;right:auto;bottom:auto;margin:-36px 16px 0}.irv-hero h1 .elementor-heading-title,.irv-hero h1.elementor-heading-title{font-size:36px!important;line-height:1.08!important}.irv-hero .elementor-widget-text-editor p{font-size:16.5px;line-height:1.55}.irv-pill .elementor-heading-title{font-size:11px!important;padding:6px 11px}.irv-stat .elementor-heading-title{font-size:34px!important}}
CSS;
	$kit = (int) get_option( 'elementor_active_kit' );
	$st  = get_post_meta( $kit, '_elementor_page_settings', true );
	$cc  = (string) ( $st['custom_css'] ?? '' );
	$cc  = preg_replace( '#\n?/\* irv2 start \*/.*?/\* irv2 end \*/#s', '', $cc );
	$st['custom_css'] = $cc . "\n/* irv2 start */\n" . $css . "\n/* irv2 end */";
	update_post_meta( $kit, '_elementor_page_settings', $st );
}

function irv_build_all() {
	irv_css_layer();
	$wa = 'https://wa.me/2348104699214';
	$out = [];

	/* Social Media Management */
	$out[] = irv_rebuild( 2561, [
		irv_hero( 2714, 'Social media management for estheticians', 'Get 20+ new bookings a month from Instagram.', 'You film for 20 minutes. I plan, script, edit, post and answer your DMs, so your page books clients while you work.', [ 'See packages', '#pricing' ], [ 'Apply for a spot', '#apply' ], irv_glass( 2638, '2.6M views', 'on one Reel I edited and posted' ) ),
		irv_stats( [ [ '2.6M', 'Views on one Reel' ], [ '852K', 'Views in 30 days, all from non-followers' ], [ '62K', 'Shares on one Reel' ], [ '4', 'New clinics I take each quarter' ] ] ),
		irv_split( 2592, '20 min', 'of filming a month from you', 'You film. I do everything else.', 'Every month you get a plan, scripts and edited Reels that show off your results, plus Stories and DM replies that turn viewers into bookings.', [ 'Content strategy and calendar', 'Content research and scripts', 'Reels edited for you', 'Stories built to sell', 'ManyChat comment-to-DM', 'Booking funnel and WhatsApp flow' ], [ 'Apply for a spot', '#apply' ] ),
		irv_cards( 'What changes when we work together', 'Content is only half of it. The other half is turning views into booked appointments.', [
			[ 'A fully booked calendar', '20+ booking enquiries a month from people near you.', 2590, '#pricing' ],
			[ 'Content that gets seen', 'Reels built on what is already working in your niche.', 2676, '#results' ],
			[ 'DMs that become bookings', 'ManyChat and real replies, so no lead goes cold.', 2588, '#pricing' ],
			[ 'Proof every month', 'A clear report and a strategy call on what to do next.', 2589, '#pricing' ],
		], 0 ),
	], [ 'Pricing', 'Guarantee + scarcity', 'Flyer designs', 'Results wall', 'Application form', 'FAQ' ], [
		irv_band( 'Your calendar won\'t fill itself.', 'Apply now. I reply on WhatsApp within 24 hours with the plan that fits your clinic.', [ 'Apply for a spot', '#apply' ], [ 'Chat on WhatsApp', $wa ], 2713 ),
	], [ 'Pricing' => 'pricing', 'Results wall' => 'results', 'Application form' => 'apply' ] );

	/* Web Design */
	$out[] = irv_rebuild( 2573, [
		irv_hero( 2677, 'Web design for service brands and online stores', 'Hire a web designer who builds sites that book and sell.', 'Fast, mobile-first WordPress sites and WooCommerce stores. Domain, hosting, SEO and free maintenance included. Live in 3 days.', [ 'See pricing', '#pricing' ], [ 'Free website audit', home_url( '/website-audit/' ) ], irv_glass( 3014, 'EssenceCare', 'Online store, live and taking payments' ) ),
		irv_stats( [ [ '3 days', 'From content form to live site' ], [ '8', 'Websites live for real brands' ], [ '1 to 3 yrs', 'Domain and hosting included' ], [ '$500', 'Starting price, one-time' ] ] ),
		irv_split( 2591, 'Free', 'maintenance on every plan', 'Built to turn visitors into paying clients.', 'Most sites are digital brochures. Yours will load fast, show up on Google and let people book, pay or message you in one tap.', [ 'Custom mobile-first design', 'Booking and WhatsApp built in', 'Paystack and WooCommerce', 'SEO and Google Search Console', 'Domain, hosting and SSL', 'Free maintenance' ], [ 'Claim a build slot', '#apply' ] ),
		irv_cards( 'What I build', 'Pick the site your business needs. Every build includes hosting, SEO and maintenance.', [
			[ 'Business websites', 'Up to 20 pages for clinics, service brands and companies.', 2698, '#pricing' ],
			[ 'WooCommerce stores', 'Full online stores with Paystack checkout and delivery.', 3014, '#pricing' ],
			[ 'Booking and payments', 'Online booking, WhatsApp booking and deposits.', 3015, '#pricing' ],
			[ 'SEO and Google setup', 'Found on Google from the day you launch.', 3017, home_url( '/website-audit/' ) ],
		], 1 ),
	], [ 'Pricing', 'Bonuses', 'Live work: web', 'Guarantee + scarcity', 'Results wall', 'Application form', 'FAQ' ], [
		irv_band( 'Your next client is Googling you right now.', 'I build 3 websites a month so every site gets my full focus. Claim a slot or run a free audit of your current site.', [ 'Claim a build slot', '#apply' ], [ 'Run a free audit', home_url( '/website-audit/' ) ], 2661 ),
	], [ 'Pricing' => 'pricing', 'Application form' => 'apply' ] );

	/* Funnel Design */
	$out[] = irv_rebuild( 2580, [
		irv_hero( 2678, 'Sales funnels and landing pages', 'A funnel that turns ad clicks into cash, every day.', 'Landing pages with checkout, order bumps, Meta Pixel and follow-up, built to sell your product or service on autopilot.', [ 'See pricing', '#pricing' ], [ 'See live funnels', '#work' ], irv_glass( 2904, 'Cold DM System funnel', 'Live and selling with Paystack checkout' ) ),
		irv_split( 2679, '1 step', 'clear next action on every page', 'Every click has a next step.', 'Ads bring the traffic. The funnel captures the lead, makes the sale, adds an order bump and follows up until they buy.', [ 'High-converting landing page', 'Paystack checkout and order bump', 'Meta Pixel and tracking', 'Email and WhatsApp follow-up', 'Upsell and thank-you pages', 'Copy written for you' ], [ 'Tell me what you sell', '#apply' ] ),
		irv_cards( 'What I build', 'Funnels for digital products, services and high-ticket offers.', [
			[ 'Lead magnet funnels', 'Grow your list with a free offer that leads to a sale.', 2703, '#pricing' ],
			[ 'Product sales pages', 'Long-form pages that sell digital products.', 2903, '#pricing' ],
			[ 'Video sales funnels', 'Video-led funnels for high-ticket offers.', 2918, '#pricing' ],
			[ 'Booking funnels', 'Turn ad clicks into booked calls and deposits.', 2904, '#pricing' ],
		], 1 ),
	], [ 'Pricing', 'Bonuses', 'Live work: funnel', 'Guarantee + scarcity', 'Results wall', 'Application form', 'FAQ' ], [
		irv_band( 'Stop paying for clicks that never buy.', 'Tell me what you sell and I will map the funnel that turns your traffic into sales.', [ 'Tell me what you sell', '#apply' ], [ 'Chat on WhatsApp', $wa ], 2593 ),
	], [ 'Pricing' => 'pricing', 'Application form' => 'apply', 'Live work: funnel' => 'work' ] );

	/* Services */
	$out[] = irv_rebuild( 2551, [
		irv_hero( 2679, 'Social media, websites and funnels', 'Pick the problem. I\'ll fix it.', 'Done-for-you social media, websites and sales funnels for service brands, so more people find you, trust you and pay you.', [ 'Book a free call', home_url( '/contact/#book' ) ], [ 'Free website audit', home_url( '/website-audit/' ) ], irv_glass( 2638, '2.6M views', 'on one client Reel' ) ),
		irv_stats( [ [ '2.6M', 'Views on one client Reel' ], [ '8', 'Websites live' ], [ '3 days', 'Website launch time' ], [ '3', 'Sales funnels selling now' ] ] ),
		irv_cards( 'Services', 'Start with one, or combine them into one system that brings clients in every month.', [
			[ 'Social media management', 'Content, Reels, DMs and bookings. From $500/mo.', 2588, home_url( '/social-media-management/' ) ],
			[ 'Web design', 'Websites and WooCommerce stores. From $500, live in 3 days.', 2677, home_url( '/web-design/' ) ],
			[ 'Funnel design', 'Landing pages and funnels that sell on autopilot.', 2678, home_url( '/funnel-design/' ) ],
			[ 'Academy', 'Courses and AI tools to learn it yourself.', 2637, home_url( '/academy/' ) ],
		], 0, 'irsurface' ),
	], [ 'How it works', 'Compare', 'Live work: all', 'Flyer designs', 'Results wall', 'FAQ' ], [
		irv_band( 'Not sure where to start?', 'Book a free 30-minute call. I will look at your page and site and tell you what will bring clients fastest.', [ 'Book a free call', home_url( '/contact/#book' ) ], [ 'Chat on WhatsApp', $wa ], 2595 ),
	] );

	/* About */
	$out[] = irv_rebuild( 2548, [
		irv_hero( 2636, 'About Igho Reuben', 'I build the systems that get service brands paid.', 'Social media manager, web designer and founder of Esthetics Biz Genius and Social Reubx. I turn attention into paying clients.', [ 'Work with me', home_url( '/services/' ) ], [ 'Learn with me', home_url( '/academy/' ) ], irv_glass( 2638, '2.6M views', 'on one Reel I made' ), 'center 20%' ),
	], [ 'My story', 'What I believe', 'Brands I run', 'Stats + testimonial', 'Results wall' ], [
		irv_band( 'Let\'s build your system.', 'Social media, a website that books, or a funnel that sells. Tell me where you are and I will tell you the fastest way forward.', [ 'See services', home_url( '/services/' ) ], [ 'Chat on WhatsApp', $wa ], 2635 ),
	] );

	/* Academy */
	$out[] = irv_rebuild( 2618, [
		irv_hero( 2680, 'Igho Reuben Academy', 'Learn the exact systems I use to land and keep clients.', 'Courses, AI tools and templates for social media managers and freelancers, with instant access in your dashboard.', [ 'See courses', '#courses' ], [ 'Student login', home_url( '/members/' ) ], irv_glass( 2932, 'AI Profit System', '3,000+ prompts and AI tools' ), 'center 30%' ),
		irv_stats( [ [ '5', 'Courses and toolkits' ], [ '3,000+', 'Ready-to-use AI prompts' ], [ '8 weeks', 'SMM Workshop programme' ], [ '13', 'Student reviews on this page' ] ] ),
	], [ 'Courses (Tutor LMS)', 'Digital products', 'Featured course', 'Student results', 'FAQ', 'Login strip' ], [], [ 'Courses (Tutor LMS)' => 'courses' ] );

	/* Contact */
	$out[] = irv_rebuild( 812, [
		irv_hero( 2595, 'Contact', 'Let\'s talk about your growth.', 'Message me on WhatsApp, send the form or book a free 30-minute call. I reply within 24 hours.', [ 'Chat on WhatsApp', $wa ], [ 'Book a call', '#book' ] ),
	], [ 'Contact details + form', 'Book a call', 'Quick answers' ], [], [ 'Book a call' => 'book' ] );

	\Elementor\Plugin::$instance->files_manager->clear_cache();
	do_action( 'litespeed_purge_all' );
	return $out;
}
