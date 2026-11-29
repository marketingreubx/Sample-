<?php
/**
 * Plugin Name: IR Instagram Booking Audit
 * Description: Free Instagram audit for estheticians at /instagram-audit/. Paste an Instagram link; the profile is read through Apify (token under Tools > Instagram audit), scored, and every problem is shown with its fix. "Fix this now" opens a personal plan at /instagram-plan/?r=ID that recommends a social media package in naira or dollars depending on where the profile is based. Needs IR Website Audit (shared styles).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function ir_ig_get( $id ) { $id = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $id ) ); return $id ? get_transient( 'ir_ig_r_' . $id ) : false; }
function ir_ig_plan_url( $id ) { return home_url( '/instagram-plan/?r=' . rawurlencode( $id ) ); }
function ir_ig_wa() { return defined( 'IR_SA_WA' ) ? IR_SA_WA : '2348104699214'; }

function ir_ig_services() {
	return [
		'profile' => [ 'A profile that converts', 'Full page optimisation: bio, name field, highlights with custom covers, pinned posts and grid.', 'New visitors understand what you do, trust you and tap Book.' ],
		'booking' => [ 'Bookings in one tap', 'A link-in-bio booking page and a WhatsApp booking flow.', 'Visitors go from your profile to a booked slot in seconds.' ],
		'content' => [ 'Content that gets seen', 'A monthly plan, research, scripts and Reels edited for you, posted on a steady schedule.', 'Your page reaches people nearby who have never heard of you.' ],
		'dm'      => [ 'No lead goes cold', 'ManyChat comment-to-DM automation plus fast, human replies.', 'Every "how much?" gets an answer and a booking link straight away.' ],
		'trust'   => [ 'Proof that sells', 'Before-and-afters, reviews and client stories planned into your content every week.', 'People see why others book you and stop comparing on price.' ],
	];
}
function ir_ig_plans( $cur ) {
	$p = [
		'starter' => [ 'Starter Presence', 500, 150000, '16 posts and 12 Stories a month, research, scripts, editing, posting and a monthly report.' ],
		'booked'  => [ 'Booked-Out System', 800, 250000, '30 posts and 30 Stories, advanced editing, ManyChat automation, DM management and a booking funnel.' ],
		'dom'     => [ 'Clinic Domination', 2500, 600000, '50 posts and 60 Stories, cinematic editing, full ManyChat setup, Meta ads and strategy calls every 2 weeks.' ],
	];
	foreach ( $p as $k => $v ) { $p[ $k ] = [ $v[0], $cur === 'NGN' ? '₦' . number_format( $v[2] ) : '$' . number_format( $v[1] ), $v[3] ]; }
	return $p;
}

/** Read a public profile through Apify (cached 12 hours per handle). */
function ir_ig_fetch( $h ) {
	$ck = 'ir_ig_p_' . md5( $h ); $c = get_transient( $ck );
	if ( is_array( $c ) ) { return $c; }
	$tok = (string) get_option( 'ir_apify_token', '' );
	if ( $tok === '' ) { return new WP_Error( 'cfg', 'The Instagram reader is not connected yet. Please try again later.' ); }
	@set_time_limit( 150 );
	$r = wp_remote_post( 'https://api.apify.com/v2/acts/apify~instagram-profile-scraper/run-sync-get-dataset-items?timeout=110&token=' . rawurlencode( $tok ), [ 'timeout' => 120, 'headers' => [ 'Content-Type' => 'application/json' ], 'body' => wp_json_encode( [ 'usernames' => [ $h ] ] ) ] );
	if ( is_wp_error( $r ) ) { return new WP_Error( 'net', 'Instagram took too long to answer. Please try again in a minute.' ); }
	$j = json_decode( (string) wp_remote_retrieve_body( $r ), true );
	$p = is_array( $j ) && isset( $j[0] ) ? $j[0] : null;
	if ( ! $p || ! empty( $p['error'] ) || empty( $p['username'] ) ) { return new WP_Error( 'nf', 'We could not find that Instagram account. Check the link or handle and try again.' ); }
	set_transient( $ck, $p, 12 * HOUR_IN_SECONDS );
	return $p;
}

/** Nigeria or abroad, from what the profile says about itself. */
function ir_ig_currency( $p ) {
	$t = strtolower( implode( ' ', [ $p['biography'] ?? '', $p['fullName'] ?? '', $p['externalUrl'] ?? '', wp_json_encode( $p['businessAddress'] ?? [] ), wp_json_encode( $p['externalUrls'] ?? [] ) ] ) );
	if ( preg_match( '/nigeria|naija|lagos|abuja|lekki|ikeja|ikoyi|victoria island|\bv\.?i\b|ajah|yaba|surulere|gbagada|magodo|port ?harcourt|\bph\b|ibadan|enugu|benin city|warri|asaba|owerri|uyo|calabar|kano|kaduna|jos\b|ilorin|abeokuta|onitsha|akure|osogbo|wuse|maitama|garki|gwarinpa|\+?234|wa\.me\/234|\.ng\b|\.com\.ng|naira|₦|\b0(70|80|81|90|91)\d{8}\b/', $t ) ) { return 'NGN'; }
	return 'USD';
}

function ir_ig_analyse( $p ) {
	$I = []; $pass = [];
	$add = function ( $sev, $title, $why, $fix, $svc ) use ( &$I ) { $I[] = compact( 'sev', 'title', 'why', 'fix', 'svc' ); };
	$bio = (string) ( $p['biography'] ?? '' ); $bl = strtolower( $bio ); $name = strtolower( (string) ( $p['fullName'] ?? '' ) );
	$f = (int) ( $p['followersCount'] ?? 0 ); $posts = (array) ( $p['latestPosts'] ?? [] ); $n = count( $posts );
	$svcre = '/facial|skin|esthetic|aesthetic|peel|lash|brow|wax|spa|clinic|derma|acne|glow|beauty|laser|botox|filler|microneedl|hydrafacial|massage|body|contour/';
	if ( ! empty( $p['private'] ) ) { $add( 'critical', 'Your account is private', 'New clients cannot see your work, prices or results, so they cannot decide to book.', 'Switch to a public professional account.', 'profile' ); }
	if ( empty( $p['isBusinessAccount'] ) ) { $add( 'high', 'You are not using a business account', 'Without a business or creator account you have no Call, Email or Book buttons and no insights to see what works.', 'Switch to a professional account and add your contact and booking buttons.', 'profile' ); } else { $pass[] = 'Professional account'; }
	if ( mb_strlen( trim( $bio ) ) < 40 ) { $add( 'high', 'Your bio is too thin to make anyone book', 'Visitors decide in about 3 seconds. A short or empty bio does not tell them what you do, where you are or why to pick you.', 'Write a 3-line bio: treatment, city, who you help, and one clear call to action.', 'profile' ); }
	else {
		if ( ! preg_match( $svcre, $bl . ' ' . $name ) ) { $add( 'medium', 'Your bio does not say what treatments you offer', 'People skimming your profile cannot tell what you do, so they leave without booking.', 'Name your main treatments in the first line of your bio.', 'profile' ); }
		if ( ! preg_match( '/book|dm|whatsapp|call|tap|click|link|appointment|order|shop/', $bl ) ) { $add( 'medium', 'Your bio has no call to action', 'Without a clear next step like "Tap the link to book", visitors do not act.', 'End your bio with one instruction: book, DM a keyword or tap the link.', 'booking' ); }
		if ( ! preg_match( '/[a-z]+,? ?(nigeria|uk|usa|canada)|lagos|abuja|london|toronto|houston|atlanta|new york|dallas|los angeles|miami|chicago|📍|located|based in|city|street|road|avenue/', $bl ) && empty( $p['businessAddress']['city_name'] ) ) { $add( 'medium', 'Your location is missing', 'Clients book nearby. If they cannot see your city or area, they assume you are not close enough.', 'Add your city or area with a pin emoji, and your address in contact options.', 'profile' ); }
	}
	if ( ! preg_match( $svcre, $name ) ) { $add( 'medium', 'Your name field is not searchable', 'Instagram search uses your name field. "Ada" is hard to find; "Ada | Facials & Peels Lekki" shows up when people search.', 'Add your main service and city to the name field.', 'profile' ); } else { $pass[] = 'Searchable name field'; }
	$link = strtolower( (string) ( $p['externalUrl'] ?? '' ) );
	if ( $link === '' && empty( $p['externalUrls'] ) ) { $add( 'high', 'There is no link in your bio', 'Interested people have nowhere to book, so they DM and wait, or go to a competitor.', 'Add one link that opens booking and WhatsApp.', 'booking' ); }
	elseif ( preg_match( '/linktr\.ee|beacons|linkin\.bio|lnk\.bio|taplink|campsite|bio\.link|msha\.ke/', $link ) ) { $add( 'medium', 'Your bio link is a list of many links', 'Every extra tap loses clients. A page of links makes people choose instead of book.', 'Use one link that goes straight to booking, with your top treatments first.', 'booking' ); }
	else { $pass[] = 'Bio link in place'; }
	$hl = isset( $p['highlightReelCount'] ) ? (int) $p['highlightReelCount'] : -1;
	if ( $hl === -1 ) { /* not reported by Instagram for this profile: skip */ }
	elseif ( $hl === 0 ) { $add( 'high', 'You have no Story highlights', 'New visitors check highlights for prices, results and reviews. With none, they have to DM and many never do.', 'Create branded highlights: Services, Prices, Results, Reviews and Book.', 'profile' ); }
	elseif ( $hl < 4 ) { $add( 'medium', 'You only have ' . $hl . ' highlight' . ( $hl > 1 ? 's' : '' ), 'Clients look for prices, results, reviews and how to book. Missing ones mean more questions and fewer bookings.', 'Add highlights for Services, Prices, Results, Reviews and Book, with matching covers.', 'profile' ); }
	else { $pass[] = $hl . ' highlights'; }
	if ( (int) ( $p['postsCount'] ?? 0 ) < 20 ) { $add( 'medium', 'Your page has very few posts', 'A thin grid looks new or inactive, so visitors do not trust you with their skin yet.', 'Build up your grid with results, treatments and tips.', 'content' ); }
	if ( $n ) {
		$ts = array_values( array_filter( array_map( function ( $x ) { return strtotime( (string) ( $x['timestamp'] ?? '' ) ); }, $posts ) ) );
		rsort( $ts );
		if ( $ts ) {
			$age = (int) floor( ( time() - $ts[0] ) / DAY_IN_SECONDS );
			if ( $age > 14 ) { $add( 'high', 'You have not posted in ' . $age . ' days', 'Instagram stops showing quiet accounts, and visitors think you are closed.', 'Post at least 4 times a week with a simple monthly plan.', 'content' ); }
			if ( count( $ts ) >= 4 ) {
				$gap = ( $ts[0] - end( $ts ) ) / DAY_IN_SECONDS / ( count( $ts ) - 1 );
				if ( $gap > 5 ) { $add( 'medium', 'You post about once every ' . round( $gap ) . ' days', 'Long gaps mean nearby clients forget you between posts.', 'Post 4 or more times a week. Batch your content once a month.', 'content' ); } elseif ( $age <= 14 ) { $pass[] = 'Posting regularly'; }
			}
		}
		$vids = count( array_filter( $posts, function ( $x ) { return in_array( strtolower( (string) ( $x['type'] ?? '' ) ), [ 'video', 'reel', 'clips' ], true ) || ! empty( $x['videoViewCount'] ) || ! empty( $x['videoPlayCount'] ); } ) );
		$share = $vids / $n;
		if ( $share < 0.2 ) { $add( 'high', 'You are barely using Reels', 'Reels are how Instagram shows your work to people who do not follow you yet. Photos alone rarely reach new clients.', 'Turn treatments, results and tips into short Reels with a strong hook.', 'content' ); }
		elseif ( $share < 0.5 ) { $add( 'medium', 'Less than half your posts are Reels', 'You are leaving reach on the table. Reels bring in new local clients.', 'Make Reels at least half of what you post.', 'content' ); }
		else { $pass[] = 'Good use of Reels'; }
		if ( $f > 500 ) {
			$eng = array_sum( array_map( function ( $x ) { return (int) ( $x['likesCount'] ?? 0 ) + (int) ( $x['commentsCount'] ?? 0 ); }, $posts ) ) / $n / max( 1, $f );
			if ( $eng < 0.005 ) { $add( 'high', 'Very low engagement (' . round( $eng * 100, 2 ) . '%)', 'Your followers are not reacting to your posts, so Instagram shows them to fewer people.', 'Post content your audience cares about: results, tips, behind the scenes, with a question in every caption.', 'content' ); }
			elseif ( $eng < 0.015 ) { $add( 'medium', 'Engagement could be higher (' . round( $eng * 100, 2 ) . '%)', 'More likes and comments means Instagram shows you to more nearby people.', 'Use stronger hooks and end captions with a question or keyword prompt.', 'content' ); }
			else { $pass[] = 'Healthy engagement (' . round( $eng * 100, 1 ) . '%)'; }
		}
		$caps = strtolower( implode( ' ', array_map( function ( $x ) { return (string) ( $x['caption'] ?? '' ); }, $posts ) ) );
		$avg = mb_strlen( $caps ) / $n;
		if ( $avg < 60 ) { $add( 'medium', 'Your captions are too short to sell', 'Captions are where you explain the treatment and tell people to book. Short captions leave money on the table.', 'Write captions that explain the result, answer one question and end with a call to action.', 'content' ); }
		if ( ! preg_match( '/book|dm|link in (my )?bio|whatsapp|call|appointment|slot|comment/', $caps ) ) { $add( 'medium', 'Your posts never ask people to book', 'People need to be told what to do next. Without a call to action, they like and scroll on.', 'End every post with a clear step: book through the link, DM a keyword or comment.', 'dm' ); }
		if ( ! preg_match( '/before|after|result|transformation|week [0-9]|session/', $caps ) ) { $add( 'medium', 'No before-and-after results in your recent posts', 'Results are the strongest proof an esthetician has. Without them, people do not trust the price.', 'Post client results every week, with permission, and save them in a Results highlight.', 'trust' ); } else { $pass[] = 'Results in your content'; }
		if ( ! preg_match( '/review|testimonial|client said|feedback|5 star|five star|thank you for trusting/', $caps ) ) { $add( 'low', 'No client reviews in your recent posts', 'New clients trust other clients more than any post.', 'Share reviews and client messages every week.', 'trust' ); }
		if ( ! preg_match( '/comment\s+["\'“]?[a-z]+|dm (me )?["\'“]?[a-z]+["\'”]? (for|to)/', $caps ) ) { $add( 'medium', 'You are not turning comments into DMs', 'Comment-to-DM automation sends prices and your booking link instantly when people comment a keyword. Without it, warm leads go cold.', 'Use ManyChat with a keyword like PRICE on your Reels.', 'dm' ); }
	} else { $add( 'high', 'We could not see any recent posts', 'Visitors need to see your work before they book.', 'Post your results, treatments and tips regularly.', 'content' ); }
	if ( $f < 1000 ) { $add( 'low', 'Your audience is still small (' . number_format( $f ) . ' followers)', 'Fewer followers means fewer people seeing your offers each week.', 'Use Reels, collaborations and local hashtags to reach new people nearby.', 'content' ); }
	$pen = [ 'critical' => 25, 'high' => 12, 'medium' => 6, 'low' => 2 ]; $score = 100;
	foreach ( $I as $i ) { $score -= $pen[ $i['sev'] ]; }
	$ord = [ 'critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3 ];
	usort( $I, function ( $a, $b ) use ( $ord ) { return $ord[ $a['sev'] ] <=> $ord[ $b['sev'] ]; } );
	return [ max( 5, min( 100, $score ) ), $I, $pass ];
}

foreach ( [ 'wp_ajax_ir_ig_scan', 'wp_ajax_nopriv_ir_ig_scan' ] as $hk ) {
	add_action( $hk, function () {
		$in = strtolower( trim( sanitize_text_field( wp_unslash( $_POST['ig'] ?? '' ) ) ) );
		$in = preg_replace( '#^(https?://)?(www\.|m\.)?instagram\.com/#', '', $in );
		$h = trim( (string) strtok( $in, '/?#' ), "@ \t" );
		if ( ! preg_match( '/^[a-z0-9._]{2,30}$/', $h ) ) { wp_send_json( [ 'ok' => false, 'err' => 'Paste your Instagram link or handle, like instagram.com/yourclinic' ] ); }
		$k = 'ir_ig_ip_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); $c = (int) get_transient( $k );
		if ( $c >= 10 && ! current_user_can( 'manage_options' ) ) { wp_send_json( [ 'ok' => false, 'err' => 'You have run a lot of audits this hour. Please try again later.' ] ); }
		set_transient( $k, $c + 1, HOUR_IN_SECONDS );
		$p = ir_ig_fetch( $h );
		if ( is_wp_error( $p ) ) { wp_send_json( [ 'ok' => false, 'err' => $p->get_error_message() ] ); }
		[ $score, $issues, $pass ] = ir_ig_analyse( $p );
		$cur = ir_ig_currency( $p ); $f = (int) ( $p['followersCount'] ?? 0 ); $svc = array_column( $issues, 'svc' );
		$plan = $f >= 20000 ? 'dom' : ( ( in_array( 'dm', $svc, true ) || in_array( 'booking', $svc, true ) || $score < 60 ) ? 'booked' : 'starter' );
		$lost = max( 2, (int) round( max( 8, $f * 0.006 ) * ( 1 - $score / 100 ) ) );
		$id = strtolower( wp_generate_password( 10, false ) );
		$rep = [ 'id' => $id, 'handle' => $p['username'], 'name' => (string) ( $p['fullName'] ?? '' ), 'pic' => (string) ( $p['profilePicUrlHD'] ?? $p['profilePicUrl'] ?? '' ), 'followers' => $f, 'posts' => (int) ( $p['postsCount'] ?? 0 ), 'score' => $score, 'issues' => $issues, 'passed' => $pass, 'cur' => $cur, 'plan' => $plan, 'lost' => $lost, 'plan_url' => ir_ig_plan_url( $id ), 'time' => time() ];
		set_transient( 'ir_ig_r_' . $id, $rep, 60 * DAY_IN_SECONDS );
		$log = (array) get_option( 'ir_ig_log', [] ); array_unshift( $log, [ $id, $rep['handle'], $score, $cur, time() ] ); update_option( 'ir_ig_log', array_slice( $log, 0, 300 ), false );
		$li = ''; foreach ( $issues as $i ) { $li .= '<li>' . esc_html( $i['title'] ) . '</li>'; }
		wp_mail( get_option( 'admin_email' ), 'Instagram audit: @' . $rep['handle'] . ' scored ' . $score . '/100', '<p>Someone just audited <a href="https://instagram.com/' . esc_attr( $rep['handle'] ) . '">@' . esc_html( $rep['handle'] ) . '</a> (' . number_format( $f ) . ' followers, ' . ( $cur === 'NGN' ? 'Nigeria' : 'outside Nigeria' ) . ').</p><p>Score: <b>' . $score . '/100</b></p><ol>' . $li . '</ol><p><a href="' . esc_url( $rep['plan_url'] ) . '">Their plan page</a></p>', [ 'Content-Type: text/html; charset=UTF-8' ] );
		wp_send_json( [ 'ok' => true, 'report' => $rep ] );
	} );
}

add_shortcode( 'ir_ig_audit', function () {
	if ( ! function_exists( 'ir_sa_css' ) ) { return ''; }
	do_action( 'litespeed_control_set_nocache', 'ir ig audit' );
	$bg = esc_url( (string) wp_get_attachment_image_url( 2713, 'full' ) );
	ob_start();
	?>
<style><?php echo ir_sa_css(); // phpcs:ignore ?>.irig-prof{display:flex;align-items:center;gap:14px;margin:0 0 10px}.irig-prof img{width:64px;height:64px;border-radius:50%;object-fit:cover;border:2px solid var(--line)}.irig-prof b{display:block;font-size:17px}.irig-prof span{color:var(--m);font-size:14px}</style>
<div class="irsa" id="irig">
	<section class="irsa-hero irsa-hero--img" style="--irsa-img:url('<?php echo $bg; ?>')"><div class="irsa-wrap">
		<h1>Is your Instagram <em>losing you bookings?</em></h1>
		<p class="irsa-sub">Free audit for estheticians, skin clinics and med spas. Paste your Instagram link and see exactly what is stopping people from booking, and how to fix it.</p>
		<form class="irsa-form" id="irigForm" novalidate><input id="irigIn" type="text" autocomplete="off" placeholder="instagram.com/yourclinic" aria-label="Your Instagram link or handle"><button class="irsa-btn o" type="submit">Audit my Instagram</button></form>
		<div class="irsa-err" id="irigErr" hidden></div>
		<div class="irsa-chips"><span>Free</span><span>Results in about a minute</span><span>Public accounts</span></div>
	</div></section>
	<section class="irsa-sec irsa-soft" id="irigRun" hidden><div class="irsa-wrap"><div class="irsa-run">
		<h3>Auditing your Instagram...</h3><p id="irigRunH">This takes about a minute.</p>
		<div class="irsa-step"><i></i>Opening your profile</div><div class="irsa-step"><i></i>Reading your bio, link and highlights</div><div class="irsa-step"><i></i>Checking your recent posts and Reels</div><div class="irsa-step"><i></i>Measuring engagement and posting rhythm</div><div class="irsa-step"><i></i>Writing your fixes</div>
	</div></div></section>
	<div id="irigOut"></div>
</div>
<script>window.IRIG=<?php echo wp_json_encode( [ 'ajax' => admin_url( 'admin-ajax.php' ) ] ); ?>;</script>
<script><?php echo ir_ig_js(); // phpcs:ignore ?></script>
	<?php
	return ob_get_clean();
} );

function ir_ig_js() {
	return <<<'JS'
(function(){var C=window.IRIG,$=function(s){return document.querySelector(s)},f=$('#irigForm'),inp=$('#irigIn'),err=$('#irigErr'),run=$('#irigRun'),out=$('#irigOut'),tick=null;
var SEV={critical:['Critical','#D92D20'],high:['High','#C4320A'],medium:['Medium','#B54708'],low:['Low','#475467']};
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function col(s){return s>=75?'#12B76A':s>=50?'#F79009':'#F04438'}
function steps(){var s=document.querySelectorAll('#irigRun .irsa-step'),i=0;s.forEach(function(x){x.className='irsa-step'});s[0].className='irsa-step on';clearInterval(tick);tick=setInterval(function(){if(i<s.length-1){s[i].className='irsa-step done';i++;s[i].className='irsa-step on'}},9000)}
function render(r){clearInterval(tick);run.hidden=true;var s=r.score,c=col(s),n=r.issues.length,circ=2*Math.PI*86;
 var h='<section class="irsa-sec irsa-soft"><div class="irsa-wrap"><div class="irsa-top"><div class="irsa-ring"><svg width="200" height="200" viewBox="0 0 200 200"><circle cx="100" cy="100" r="86" fill="none" stroke="#EEF2F8" stroke-width="16"/><circle id="irigArc" cx="100" cy="100" r="86" fill="none" stroke="'+c+'" stroke-width="16" stroke-linecap="round" stroke-dasharray="'+circ+'" stroke-dashoffset="'+circ+'" style="transition:stroke-dashoffset 1.4s ease"/></svg><b style="color:'+c+'">'+s+'<small>booking score</small></b></div><div>'
 +'<div class="irig-prof">'+(r.pic?'<img src="'+esc(r.pic)+'" alt="" referrerpolicy="no-referrer">':'')+'<div><b>@'+esc(r.handle)+'</b><span>'+Number(r.followers).toLocaleString()+' followers · '+Number(r.posts).toLocaleString()+' posts</span></div></div>'
 +'<h2 class="irsa-verdict">'+(n===0?'Your page is in great shape.':s<50?'Your page is losing you bookings every week.':s<75?'Good page, but bookings are slipping through.':'Strong page, with a few quick wins.')+'</h2>'
 +'<p style="margin:0 0 18px;color:#3B4763;font-size:16.5px;line-height:1.6">We found <b>'+n+' thing'+(n===1?'':'s')+'</b> holding your page back.</p>'
 +(n?'<a class="irsa-btn o" href="'+esc(r.plan_url)+'">Fix this now</a>':'')+'</div></div></div></section>';
 if(n){h+='<section class="irsa-sec"><div class="irsa-wrap"><h2 class="irsa-h2">What is stopping people from booking</h2><p class="irsa-lead">Fix these in order. The first ones make the biggest difference.</p>'
  +r.issues.map(function(i,k){var v=SEV[i.sev]||SEV.low;return '<div class="irsa-iss"><span class="irsa-tag" style="color:'+v[1]+'">'+v[0]+'</span><h4>'+(k+1)+'. '+esc(i.title)+'</h4><p>'+esc(i.why)+'</p><p class="fx"><b>How to fix:</b> '+esc(i.fix)+'</p></div>'}).join('')
  +'<div style="margin-top:22px"><a class="irsa-btn o" href="'+esc(r.plan_url)+'">Fix this now</a></div></div></section>'}
 if(r.passed&&r.passed.length){h+='<section class="irsa-sec irsa-soft"><div class="irsa-wrap"><h2 class="irsa-h2">What is already working</h2><ul class="irsa-pass">'+r.passed.map(function(p){return '<li>'+esc(p)+'</li>'}).join('')+'</ul></div></section>'}
 out.innerHTML=h;setTimeout(function(){var a=document.getElementById('irigArc');if(a)a.style.strokeDashoffset=circ*(1-s/100)},60);out.scrollIntoView({behavior:'smooth',block:'start'})}
f.addEventListener('submit',function(e){e.preventDefault();var v=inp.value.trim();if(v.replace(/[@\s]/g,'').length<2){err.textContent='Paste your Instagram link or handle.';err.hidden=false;return}err.hidden=true;out.innerHTML='';run.hidden=false;$('#irigRunH').textContent='Checking '+v.replace(/^https?:\/\/(www\.)?instagram\.com\//,'@').replace(/\/.*$/,'')+'. This takes about a minute.';steps();run.scrollIntoView({behavior:'smooth',block:'center'});
 var x=new FormData();x.append('action','ir_ig_scan');x.append('ig',v);fetch(C.ajax,{method:'POST',body:x,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){if(!j||!j.ok)throw new Error((j&&j.err)||'Something went wrong. Please try again.');render(j.report)}).catch(function(e2){clearInterval(tick);run.hidden=true;err.textContent=e2.message;err.hidden=false;window.scrollTo({top:0,behavior:'smooth'})})});
})();
JS;
}

add_shortcode( 'ir_ig_plan', function () {
	if ( ! function_exists( 'ir_sa_css' ) ) { return ''; }
	do_action( 'litespeed_control_set_nocache', 'ir ig plan' );
	$rep = ir_ig_get( $_GET['r'] ?? '' );
	$wa = function ( $t ) { return 'https://wa.me/' . ir_ig_wa() . '?text=' . rawurlencode( $t ); };
	$img = function ( $id, $s = 'large' ) { return esc_url( (string) wp_get_attachment_image_url( $id, $s ) ); };
	$css = '<style>' . ir_sa_css() . '.irsa-fix-g{display:grid;grid-template-columns:repeat(2,1fr);gap:16px}.irsa-fx{background:#fff;border:1px solid var(--line);border-radius:22px;padding:24px}.irsa-fx h3{margin:0 0 12px;font-size:20px}.irsa-fx .lb{font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;margin:0 0 6px}.irsa-fx ul{margin:0 0 14px;padding-left:18px;color:#3B4763;font-size:15px;line-height:1.55}.irsa-fx p{margin:0 0 10px;font-size:15.5px;line-height:1.55;color:#3B4763}.irsa-fx .res{background:#ECFDF3;color:#067647;border-radius:12px;padding:10px 12px;font-weight:600;font-size:14.5px;margin:0}.irsa-plans{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;align-items:start}.irsa-plan{background:#fff;border:1px solid var(--line);border-radius:24px;padding:26px}.irsa-plan.rec{background:var(--n);color:#fff;border-color:var(--n)}.irsa-plan .rb{display:inline-block;background:var(--o);color:#fff;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;padding:5px 10px;border-radius:999px;margin-bottom:10px}.irsa-plan h3{margin:0 0 6px;font-size:22px}.irsa-plan .pr{font-size:34px;font-weight:800;margin:8px 0 2px}.irsa-plan .pn{font-size:15px;opacity:.75;margin:0 0 12px}.irsa-plan p{font-size:15px;line-height:1.55;margin:0 0 16px;opacity:.9}.irsa-plan .irsa-btn{width:100%}.irig-res{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:8px}.irig-res img{flex:0 0 220px;width:220px;aspect-ratio:4/5;object-fit:cover;object-position:top;border-radius:18px;scroll-snap-align:start;border:1px solid var(--line)}@media(max-width:820px){.irsa-fix-g{grid-template-columns:1fr}.irsa-plans{display:flex;overflow-x:auto;scroll-snap-type:x mandatory}.irsa-plan{flex:0 0 82%;scroll-snap-align:start}.irig-res img{flex-basis:170px;width:170px}}</style>';
	if ( ! $rep ) {
		return $css . '<div class="irsa"><section class="irsa-hero irsa-hero--img" style="--irsa-img:url(\'' . $img( 2713, 'full' ) . '\')"><div class="irsa-wrap"><h1>Run the free audit to get <em>your plan</em></h1><p class="irsa-sub">Your plan is built from your Instagram audit. It takes about a minute.</p><div class="irsa-acts"><a class="irsa-btn o" href="' . esc_url( home_url( '/instagram-audit/' ) ) . '">Audit my Instagram</a></div></div></section></div>';
	}
	$svcs = ir_ig_services(); $plans = ir_ig_plans( $rep['cur'] ); $pk = $rep['plan']; $pl = $plans[ $pk ]; $n = count( $rep['issues'] ); $s = (int) $rep['score'];
	$groups = []; foreach ( $rep['issues'] as $i ) { $groups[ $i['svc'] ][] = $i['title']; }
	$msg = 'Hi Reuben, I did your Instagram audit for @' . $rep['handle'] . ' (' . $s . '/100). I want the ' . $pl[0] . ' package to fix my page. My plan: ' . $rep['plan_url'];
	$call = 'Hi Reuben, I did your Instagram audit for @' . $rep['handle'] . ' (' . $s . '/100). Can we book a quick call? My plan: ' . $rep['plan_url'];
	ob_start();
	echo $css; // phpcs:ignore
	?>
<div class="irsa">
	<section class="irsa-hero irsa-hero--img" style="--irsa-img:url('<?php echo $img( 2713, 'full' ); ?>')"><div class="irsa-wrap">
		<h1>Here is how I fix <em>@<?php echo esc_html( $rep['handle'] ); ?></em> and fill your calendar.</h1>
		<p class="irsa-sub">Your booking score is <b><?php echo $s; ?>/100</b>, with <?php echo (int) $n; ?> problems holding you back. By my estimate, that is about <b><?php echo (int) $rep['lost']; ?> bookings a month</b> slipping away. Here is exactly what I would do.</p>
		<div class="irsa-acts"><a class="irsa-btn o" href="<?php echo esc_url( $wa( $msg ) ); ?>" target="_blank" rel="noopener">Fix my page now</a><a class="irsa-btn wa" href="<?php echo esc_url( $wa( $call ) ); ?>" target="_blank" rel="noopener">Book a call on WhatsApp</a></div>
	</div></section>
	<section class="irsa-sec irsa-soft"><div class="irsa-wrap">
		<h2 class="irsa-h2">Your plan, problem by problem</h2><p class="irsa-lead">Every gap from your audit, and what I do about it.</p>
		<div class="irsa-fix-g">
		<?php foreach ( $groups as $k => $titles ) : $sv = $svcs[ $k ] ?? $svcs['content']; ?>
			<div class="irsa-fx"><h3><?php echo esc_html( $sv[0] ); ?></h3><p class="lb" style="color:#D92D20">What is holding you back</p><ul><?php foreach ( $titles as $t ) { echo '<li>' . esc_html( $t ) . '</li>'; } ?></ul><p class="lb" style="color:#1660E8">What I do</p><p><?php echo esc_html( $sv[1] ); ?></p><p class="res"><?php echo esc_html( $sv[2] ); ?></p></div>
		<?php endforeach; ?>
		</div>
	</div></section>
	<section class="irsa-sec"><div class="irsa-wrap">
		<h2 class="irsa-h2">The package I recommend for you</h2><p class="irsa-lead">Every package includes free highlight cover design and a full page optimisation and audit.</p>
		<div class="irsa-plans">
		<?php foreach ( $plans as $k => $p ) : $rec = $k === $pk; ?>
			<div class="irsa-plan<?php echo $rec ? ' rec' : ''; ?>"><?php if ( $rec ) : ?><span class="rb">Recommended for you</span><?php endif; ?><h3><?php echo esc_html( $p[0] ); ?></h3><div class="pr"><?php echo esc_html( $p[1] ); ?></div><div class="pn">a month</div><p><?php echo esc_html( $p[2] ); ?></p><a class="irsa-btn <?php echo $rec ? 'o' : 'gh'; ?>" href="<?php echo esc_url( $wa( 'Hi Reuben, I did your Instagram audit for @' . $rep['handle'] . ' (' . $s . '/100). I want the ' . $p[0] . ' package. My plan: ' . $rep['plan_url'] ) ); ?>" target="_blank" rel="noopener">Choose <?php echo esc_html( $p[0] ); ?></a></div>
		<?php endforeach; ?>
		</div>
	</div></section>
	<section class="irsa-sec irsa-soft"><div class="irsa-wrap">
		<h2 class="irsa-h2">Results from pages I manage</h2><p class="irsa-lead">Straight from Instagram Insights.</p>
		<div class="irig-res"><?php foreach ( [ 2638, 2640, 2642, 2643, 2639 ] as $pid ) { echo '<img src="' . $img( $pid ) . '" alt="Instagram insights result" loading="lazy">'; } ?></div>
	</div></section>
	<section class="irsa-sec"><div class="irsa-wrap"><div class="irsa-cta">
		<h2>Let's fill your calendar.</h2><p>Send me a message and I will reply within 24 hours. Your audit comes with you, so there is nothing to explain.</p>
		<div class="irsa-acts"><a class="irsa-btn o" href="<?php echo esc_url( $wa( $msg ) ); ?>" target="_blank" rel="noopener">Fix my page now</a><a class="irsa-btn gh" href="<?php echo esc_url( home_url( '/social-media-management/#apply' ) ); ?>">Apply for a spot</a></div>
	</div></div></section>
</div>
	<?php
	return ob_get_clean();
} );

/* Settings: Apify token for the Instagram reader. */
add_action( 'admin_menu', function () {
	add_management_page( 'Instagram audit', 'Instagram audit', 'manage_options', 'ir-ig-audit', function () {
		if ( isset( $_POST['ir_apify_token'] ) && check_admin_referer( 'ir_ig_tok' ) ) { update_option( 'ir_apify_token', sanitize_text_field( wp_unslash( $_POST['ir_apify_token'] ) ), false ); echo '<div class="updated"><p>Saved.</p></div>'; }
		$t = (string) get_option( 'ir_apify_token', '' );
		echo '<div class="wrap"><h1>Instagram audit</h1><p>The audit reads public Instagram profiles through Apify (Instagram Profile Scraper, about $0.003 per audit). Paste your Apify API token from apify.com, Settings, API &amp; Integrations.</p><form method="post">';
		wp_nonce_field( 'ir_ig_tok' );
		echo '<p><input type="password" name="ir_apify_token" class="regular-text" value="' . esc_attr( $t ) . '" placeholder="apify_api_..."></p><p>' . ( $t ? 'Status: connected.' : 'Status: not connected.' ) . '</p>';
		submit_button( 'Save token' );
		echo '</form><h2>Recent audits</h2><table class="widefat"><tr><th>Handle</th><th>Score</th><th>Where</th><th>When</th></tr>';
		foreach ( array_slice( (array) get_option( 'ir_ig_log', [] ), 0, 50 ) as $l ) { echo '<tr><td><a href="' . esc_url( ir_ig_plan_url( $l[0] ) ) . '" target="_blank">@' . esc_html( $l[1] ) . '</a></td><td>' . (int) $l[2] . '</td><td>' . ( $l[3] === 'NGN' ? 'Nigeria' : 'Abroad' ) . '</td><td>' . esc_html( wp_date( 'j M, g:i a', (int) $l[4] ) ) . '</td></tr>'; }
		echo '</table></div>';
	} );
} );

add_filter( 'wp_robots', function ( $r ) { if ( is_page( 'instagram-plan' ) ) { $r['noindex'] = true; $r['nofollow'] = true; } return $r; } );

/* The old content calendar lead magnet now points to the Instagram audit. */
add_action( 'template_redirect', function () { if ( is_page( 'calendar' ) ) { wp_safe_redirect( home_url( '/instagram-audit/' ), 301 ); exit; } } );
