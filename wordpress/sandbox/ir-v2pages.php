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
function irv_glass( $img, $t = '', $s = '' ) {
	if ( ! $img ) { return null; }
	return ir_c( [ 'gap' => 10, 'cls' => 'irv-proof', 'title' => 'Real proof' ], [ ir_img( irv_att( $img ), '45', [ 'cls' => 'irv-proof-img' ] ), $t ? ir_text( '<p><strong>' . $t . '</strong> ' . $s . '</p>', '#D3DCEF', 'irsmall' ) : null ] );
}
function irv_hero( $img, $pill, $h1, $sub, $b1, $b2 = null, $float = null, $pos = 'center center' ) {
	$left = ir_c( [ 'w' => 58, 'w_m' => 100, 'gap' => 22, 'cls' => 'irv-hero-copy' ], [
		ir_h( $h1, 'h1', 'irh1', 'irwhite' ),
		ir_text( '<p>' . $sub . '</p>', '#D3DCEF', 'irlead', [ 'maxw' => 560 ] ),
		ir_c( [ 'dir' => 'row', 'gap' => 10, 'cls' => 'irv-hero-btns' ], [ ir_btn( $b1[0], $b1[1], 'primary' ), $b2 ? ir_btn( $b2[0], $b2[1], 'white' ) : null ] ),
	] );
	$right = $float ? ir_c( [ 'w' => 34, 'align' => 'flex-end', 'cls' => 'irv-hero-side', 'hide_m' => 1 ], [ $float ] ) : null;
	return ir_section( [ 'title' => 'Hero', 'cls' => 'irv-hero', 'dir' => 'row', 'dir_t' => 'row', 'dir_m' => 'column', 'justify' => 'space-between', 'align' => 'flex-end', 'gap' => 32, 'gap_m' => 28, 'pad' => [ 150, 24, 88, 24 ], 'pad_m' => [ 72, 20, 64, 20 ], 'minh' => 700, 'set' => irv_bgimg( $img, $pos ) + [ 'min_height_mobile' => ir_px( 0 ), 'min_height_tablet' => ir_px( 560 ) ] ], [ $left, $right ] );
}
function irv_stats( $items ) {
	$cells = [];
	foreach ( $items as $it ) {
		[ $num, $label ] = $it; $pre = $it[2] ?? ''; $suf = $it[3] ?? '';
		$counter = ir_w( 'counter', [ 'starting_number' => 0, 'ending_number' => $num, 'prefix' => $pre, 'suffix' => $suf, 'duration' => 1800, 'thousand_separator' => 'yes', 'thousand_separator_char' => ',', 'title' => '', 'number_color' => '#D9590B' ], [ 'typography_number_typography' => ir_gt( 'irstat' ) ], [ 'cls' => 'irv-count' ] );
		$cells[] = ir_c( [ 'gap' => 6, 'pad' => [ 6, 24 ], 'pad_m' => [ 6, 14 ], 'cls' => 'irv-stat' ], [ $counter, ir_text( '<p>' . $label . '</p>', 'irmuted', 'irsmall' ) ] );
	}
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
	$rows = [];
	foreach ( $cards as $c ) {
		$rows[] = ir_c( [ 'dir' => 'row', 'dir_t' => 'row', 'dir_m' => 'row', 'gap' => 18, 'gap_m' => 14, 'align' => 'center', 'pad' => 14, 'radius' => 20, 'bg' => 'irsurface', 'border' => 'irborder', 'cls' => 'irv-row', 'link' => $c[3], 'title' => wp_strip_all_tags( $c[0] ) ], [
			ir_img( irv_att( $c[2] ), '11', [ 'cls' => 'irv-row-img' ] ),
			ir_c( [ 'gap' => 4, 'grow' => 1, 'cls' => 'irv-row-txt' ], [ ir_h( $c[0], 'h3', 'irh4', 'irtext' ), ir_text( '<p>' . $c[1] . '</p>', 'irmuted', 'irsmall' ) ] ),
		] );
	}
	$o = [ 'bg' => $bg, 'title' => 'Cards' ]; if ( $id ) { $o['id'] = $id; }
	return ir_section( $o, [
		ir_c( [ 'gap' => 14, 'w' => 66, 'w_t' => 100 ], [ ir_h( $h2, 'h2', 'irh2', 'irtext' ), $sub ? ir_text( '<p>' . $sub . '</p>', 'irmuted', 'irlead', [ 'maxw' => 620 ] ) : null ] ),
		ir_c( [ 'grid' => [ 2, 2, 1 ], 'gap' => 14, 'cls' => 'irv-rows' ], $rows ),
	] );
}
function irv_band( $h2, $p, $b1, $b2, $img ) {
	return null;
	$copy = ir_c( [ 'w' => 56, 'w_t' => 100, 'gap' => 20, 'pad' => [ 64, 56 ], 'pad_m' => [ 40, 24 ] ], [
		ir_h( $h2, 'h2', 'irh2', 'irwhite' ),
		ir_text( '<p>' . $p . '</p>', 'irbandmuted', 'irlead', [ 'maxw' => 520 ] ),
		ir_c( [ 'dir' => 'row', 'gap' => 12, 'wrap' => 1 ], [ ir_btn( $b1[0], $b1[1], 'primary' ), $b2 ? ir_btn( $b2[0], $b2[1], 'ghost-band' ) : null ] ),
	] );
	$media = ir_c( [ 'w' => 40, 'w_t' => 100, 'cls' => 'irv-band-media' ], [ ir_img( irv_att( $img ), '45', [ 'cls' => 'irv-band-img' ] ) ] );
	return ir_section( [ 'bg' => 'irbg', 'pad' => [ 40, 24, 96, 24 ], 'pad_m' => [ 24, 14, 64, 14 ], 'title' => 'Final CTA' ], [ ir_c( [ 'dir' => 'row', 'dir_t' => 'column', 'bg' => 'irband', 'radius' => 32, 'cls' => 'irv-band ir-on-band', 'align' => 'center', 'justify' => 'space-between' ], [ $copy, $media ] ) ] );
}

/** Remove section eyebrow labels, check-mark trust lines and decorative badge art from kept sections. */
function irv_clean( $els ) {
	$out = [];
	foreach ( (array) $els as $e ) {
		$w = $e['widgetType'] ?? ''; $st = $e['settings'] ?? [];
		if ( $w === 'heading' && ( $st['__globals__']['typography_typography'] ?? '' ) === 'globals/typography?id=accent' ) { continue; }
		if ( $w === 'text-editor' && strpos( wp_strip_all_tags( (string) ( $st['editor'] ?? '' ) ), "\u{2713}" ) === 0 ) { continue; }
		if ( $w === 'html' && preg_match( '/RISK|ir-badge|irb-seal|seal/i', (string) ( $st['html'] ?? '' ) ) && strlen( wp_strip_all_tags( (string) $st['html'] ) ) < 80 ) { continue; }
		if ( $w === 'heading' && isset( $e['settings']['title'] ) ) { $e['settings']['title'] = preg_replace( '#<span class="ir-accent">(.*?)</span>#s', '$1', $e['settings']['title'] ); }
		if ( ! empty( $e['elements'] ) ) { $e['elements'] = irv_clean( $e['elements'] ); }
		$out[] = $e;
	}
	return $out;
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
		$s['elements'] = irv_clean( $s['elements'] ?? [] );
		$kept[] = $s;
	}
	$els = array_merge( array_values( array_filter( $top ) ), $kept, array_values( array_filter( $bottom ) ) );
	$r = ir_save( $pid, $els );
	return [ 'pid' => $pid, 'saved' => $r === true, 'sections' => count( $els ), 'missing' => $missing ];
}

function irv_css_layer() {
	$css = <<<'CSS'
.irv-hero{position:relative;overflow:hidden;isolation:isolate}
.irv-hero:before{content:"";position:absolute;inset:0;z-index:0;background:linear-gradient(90deg,rgba(7,18,51,.95) 0%,rgba(7,18,51,.84) 45%,rgba(7,18,51,.35) 100%)}
.irv-hero:after{content:"";position:absolute;left:0;right:0;bottom:0;height:120px;z-index:0;background:linear-gradient(0deg,rgba(7,18,51,.55),transparent)}
.irv-hero>.e-con-inner{position:relative;z-index:1}
.irv-hero h1 .elementor-heading-title,.irv-hero h1.elementor-heading-title{letter-spacing:-.025em;line-height:1.04!important;max-width:700px}
.irv-proof{max-width:300px}
.irv-proof-img img{border-radius:16px;border:6px solid #fff;box-shadow:0 30px 60px -24px rgba(0,0,0,.7);transform:rotate(-3deg);width:100%;aspect-ratio:4/5;object-fit:cover;object-position:top}
.irv-proof p{margin:6px 0 0;text-align:right}.irv-proof strong{color:#fff}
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
.irv-row{position:relative;text-decoration:none;transition:border-color .2s,box-shadow .2s}.irv-row:hover{border-color:var(--e-global-color-iraccent)!important;box-shadow:0 18px 36px -26px rgba(10,22,51,.4)}
.irv-row:after{content:"↗";flex:none;width:38px;height:38px;border-radius:50%;display:grid;place-items:center;font-size:16px;border:1px solid var(--e-global-color-irborder);color:var(--e-global-color-irtext);margin-left:auto}
.irv-row-img{width:112px!important;flex:none}.irv-row-img img{width:112px;height:112px;border-radius:14px;object-fit:cover}
.irv-count .elementor-counter-number-wrapper{justify-content:flex-start;line-height:1!important}.irv-count .elementor-counter{align-items:flex-start!important;text-align:left}.irv-count .elementor-counter-number-wrapper{white-space:nowrap;flex-wrap:nowrap!important}.irv-row{flex-wrap:nowrap!important;flex-direction:row!important}.irv-row-txt{min-width:0;flex:1 1 auto!important;width:auto!important}.irv-count .elementor-counter-title{display:none}
.irv-band{overflow:visible}
.irv-band-media{align-self:stretch}
.irv-band-img img{border-radius:24px;width:100%;height:100%;min-height:340px;object-fit:cover;margin:-32px 0 -32px;box-shadow:0 30px 60px -30px rgba(0,0,0,.6)}
.irv-kept .ir-card,.irv-kept .ir-tier{border-radius:24px}
@media(max-width:1024px){.irv-float{right:16px;bottom:-22px}.irv-band-img img{margin:0;min-height:260px}.irv-band-media{padding:0 24px 24px}}
@media(max-width:767px){.irv-hero{min-height:460px!important;height:auto!important;padding:48px 22px!important;background-position:center center!important;display:flex!important;flex-direction:column!important;justify-content:center!important}.irv-hero>.e-con-inner{padding:0!important;min-height:0!important;height:auto!important;flex:0 0 auto!important;margin-top:auto!important;margin-bottom:auto!important}.irv-kept{padding-top:56px!important;padding-bottom:56px!important}.irv-kept .elementor-widget-html .elementor-widget-container{overflow-x:auto;-webkit-overflow-scrolling:touch}.irv-kept table{min-width:560px;word-break:normal!important;hyphens:none}.irv-kept table th,.irv-kept table td{word-break:normal!important;overflow-wrap:normal!important;white-space:normal}.irv-hero-btns{flex-wrap:nowrap!important}.irv-hero-btns .elementor-button{padding:13px 18px!important;font-size:14px!important;white-space:nowrap}.irv-row-img{width:84px!important}.irv-row-img img{width:84px;height:84px}.irv-row:after{width:32px;height:32px;font-size:14px}.irv-hero:before{background:linear-gradient(90deg,rgba(7,18,51,.82) 0%,rgba(7,18,51,.62) 60%,rgba(7,18,51,.45) 100%)}.irv-hero:after{display:none}.irv-hero h1 .elementor-heading-title,.irv-hero h1.elementor-heading-title{font-size:40px!important}.irv-hero .elementor-widget-text-editor p{font-size:17px;line-height:1.55}.irv-hero-side{align-items:flex-start!important}.irv-proof{max-width:170px!important;width:170px!important}.irv-proof p{text-align:left}.irv-stat .elementor-heading-title{font-size:34px!important}.irv-count .elementor-counter-number-wrapper{font-size:30px!important}.irv-stats .irv-stat+.irv-stat{border-left:0}.irv-stats .irv-stat:nth-child(even){border-left:1px solid var(--e-global-color-irborder)}.irv-checks .elementor-icon-list-items{grid-template-columns:1fr}.irv-float{position:relative!important;right:auto;bottom:auto;margin:-36px 16px 0}.irv-cardrow{display:flex!important;overflow-x:auto;scroll-snap-type:x mandatory;gap:14px!important;padding-bottom:8px;margin-right:-20px}.irv-cardrow>.irv-card{flex:0 0 78%;scroll-snap-align:start}}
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
		irv_hero( 2588, 'Social media management for estheticians', 'Get 20+ new bookings a month from Instagram.', 'You film for 20 minutes. I plan, script, edit, post and answer your DMs, so your page books clients while you work.', [ 'See packages', '#pricing' ], [ 'Apply for a spot', '#apply' ], irv_glass( 2638, '2.6M views', 'on one Reel I edited and posted' ) ),
		irv_stats( [ [ 2.6, 'Views on one Reel', '', 'M' ], [ 852, 'Views in 30 days, all from non-followers', '', 'K' ], [ 62, 'Shares on one Reel', '', 'K' ], [ 4, 'New clinics I take each quarter' ] ] ),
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
		irv_stats( [ [ 3, 'Days from content form to live site', '', ' days' ], [ 8, 'Websites live for real brands' ], [ 3, 'Years of domain and hosting, on Premium', '', ' yrs' ], [ 500, 'Starting price, one-time', '$' ] ] ),
		irv_split( 2593, 'Free', 'maintenance on every plan', 'Built to turn visitors into paying clients.', 'Most sites are digital brochures. Yours will load fast, show up on Google and let people book, pay or message you in one tap.', [ 'Custom mobile-first design', 'Booking and WhatsApp built in', 'Paystack and WooCommerce', 'SEO and Google Search Console', 'Domain, hosting and SSL', 'Free maintenance' ], [ 'Claim a build slot', '#apply' ] ),
		irv_cards( 'What I build', 'Pick the site your business needs. Every build includes hosting, SEO and maintenance.', [
			[ 'Business websites', 'Up to 20 pages for clinics, service brands and companies.', 2679, '#pricing' ],
			[ 'WooCommerce stores', 'Full online stores with Paystack checkout and delivery.', 2592, '#pricing' ],
			[ 'Booking and payments', 'Online booking, WhatsApp booking and deposits.', 2590, '#pricing' ],
			[ 'SEO and Google setup', 'Found on Google from the day you launch.', 2589, home_url( '/website-audit/' ) ],
		], 1 ),
	], [ 'Pricing', 'Bonuses', 'Live work: web', 'Guarantee + scarcity', 'Results wall', 'Application form', 'FAQ' ], [
		irv_band( 'Your next client is Googling you right now.', 'I build 3 websites a month so every site gets my full focus. Claim a slot or run a free audit of your current site.', [ 'Claim a build slot', '#apply' ], [ 'Run a free audit', home_url( '/website-audit/' ) ], 2661 ),
	], [ 'Pricing' => 'pricing', 'Application form' => 'apply' ] );

	/* Funnel Design */
	$out[] = irv_rebuild( 2580, [
		irv_hero( 2678, 'Sales funnels and landing pages', 'A funnel that turns ad clicks into cash, every day.', 'Landing pages with checkout, order bumps, Meta Pixel and follow-up, built to sell your product or service on autopilot.', [ 'See pricing', '#pricing' ], [ 'See live funnels', '#work' ], irv_glass( 2904, 'Cold DM System funnel', 'Live and selling with Paystack checkout' ) ),
		irv_split( 2679, '1 step', 'clear next action on every page', 'Every click has a next step.', 'Ads bring the traffic. The funnel captures the lead, makes the sale, adds an order bump and follows up until they buy.', [ 'High-converting landing page', 'Paystack checkout and order bump', 'Meta Pixel and tracking', 'Email and WhatsApp follow-up', 'Upsell and thank-you pages', 'Copy written for you' ], [ 'Tell me what you sell', '#apply' ] ),
		irv_cards( 'What I build', 'Funnels for digital products, services and high-ticket offers.', [
			[ 'Lead magnet funnels', 'Grow your list with a free offer that leads to a sale.', 2676, '#pricing' ],
			[ 'Product sales pages', 'Long-form pages that sell digital products.', 2593, '#pricing' ],
			[ 'Video sales funnels', 'Video-led funnels for high-ticket offers.', 2594, '#pricing' ],
			[ 'Booking funnels', 'Turn ad clicks into booked calls and deposits.', 2590, '#pricing' ],
		], 1 ),
	], [ 'Pricing', 'Bonuses', 'Live work: funnel', 'Guarantee + scarcity', 'Results wall', 'Application form', 'FAQ' ], [
		irv_band( 'Stop paying for clicks that never buy.', 'Tell me what you sell and I will map the funnel that turns your traffic into sales.', [ 'Tell me what you sell', '#apply' ], [ 'Chat on WhatsApp', $wa ], 2593 ),
	], [ 'Pricing' => 'pricing', 'Application form' => 'apply', 'Live work: funnel' => 'work' ] );

	/* Services */
	$out[] = irv_rebuild( 2551, [
		irv_hero( 2679, 'Social media, websites and funnels', 'Pick the problem. I\'ll fix it.', 'Done-for-you social media, websites and sales funnels for service brands, so more people find you, trust you and pay you.', [ 'Book a free call', home_url( '/contact/#book' ) ], [ 'Free website audit', home_url( '/website-audit/' ) ], irv_glass( 2699, 'Zags Beauty', 'store, live and selling' ) ),
		irv_stats( [ [ 2.6, 'Views on one client Reel', '', 'M' ], [ 8, 'Websites live' ], [ 3, 'Days to launch a website', '', ' days' ], [ 3, 'Sales funnels selling now' ] ] ),
		irv_cards( 'Services', 'Start with one, or combine them into one system that brings clients in every month.', [
			[ 'Social media management', 'Content, Reels, DMs and bookings. From $500/mo.', 2588, home_url( '/social-media-management/' ) ],
			[ 'Web design', 'Websites and WooCommerce stores. From $500, live in 3 days.', 2677, home_url( '/web-design/' ) ],
			[ 'Funnel design', 'Landing pages and funnels that sell on autopilot.', 2678, home_url( '/funnel-design/' ) ],
			[ 'Academy', 'Courses and AI tools to learn it yourself.', 2593, home_url( '/academy/' ) ],
		], 0, 'irsurface' ),
	], [ 'How it works', 'Compare', 'Live work: all', 'Flyer designs', 'Results wall', 'FAQ' ], [
		irv_band( 'Not sure where to start?', 'Book a free 30-minute call. I will look at your page and site and tell you what will bring clients fastest.', [ 'Book a free call', home_url( '/contact/#book' ) ], [ 'Chat on WhatsApp', $wa ], 2595 ),
	] );

	/* About */
	$out[] = irv_rebuild( 2548, [
		irv_hero( 2661, 'About Igho Reuben', 'I build the systems that get service brands paid.', 'Social media manager, web designer and founder of Esthetics Biz Genius and Social Reubx. I turn attention into paying clients.', [ 'Work with me', home_url( '/services/' ) ], [ 'Learn with me', home_url( '/academy/' ) ], irv_glass( 2640, '852K views', 'in 30 days on a client page' ) ),
	], [ 'My story', 'What I believe', 'Brands I run', 'Stats + testimonial', 'Results wall' ], [
		irv_band( 'Let\'s build your system.', 'Social media, a website that books, or a funnel that sells. Tell me where you are and I will tell you the fastest way forward.', [ 'See services', home_url( '/services/' ) ], [ 'Chat on WhatsApp', $wa ], 2589 ),
	] );

	/* Academy */
	$out[] = irv_rebuild( 2618, [
		irv_hero( 2591, 'Igho Reuben Academy', 'Learn the exact systems I use to land and keep clients.', 'Courses, AI tools and templates for social media managers and freelancers, with instant access in your dashboard.', [ 'See courses', '#courses' ], [ 'Student login', home_url( '/members/' ) ], irv_glass( 2942, 'AI Profit System', '3,000+ prompts and AI tools' ) ),
		irv_stats( [ [ 5, 'Courses and toolkits' ], [ 3000, 'Ready-to-use AI prompts', '', '+' ], [ 8, 'Weeks in the SMM Workshop', '', ' weeks' ], [ 13, 'Student reviews on this page' ] ] ),
	], [ 'Courses (Tutor LMS)', 'Digital products', 'Featured course', 'Student results', 'FAQ', 'Login strip' ], [], [ 'Courses (Tutor LMS)' => 'courses' ] );

	/* Contact */
	$out[] = irv_rebuild( 812, [
		irv_hero( 2595, 'Contact', 'Let\'s talk about your growth.', 'Message me on WhatsApp, send the form or book a free 30-minute call. I reply within 24 hours.', [ 'Chat on WhatsApp', $wa ], [ 'Book a call', '#book' ] ),
	], [ 'Contact details + form', 'Book a call', 'Quick answers' ], [], [ 'Book a call' => 'book' ] );

	\Elementor\Plugin::$instance->files_manager->clear_cache();
	do_action( 'litespeed_purge_all' );
	return $out;
}
