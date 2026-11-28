<?php
/**
 * Plugin Name: IR Instagram Booking Audit
 * Description: Free lead magnet for estheticians at /instagram-audit/. A 2-minute quiz about their Instagram page gives a booking score, the problems costing them bookings, an estimate of bookings lost each month, and a tailored plan at /instagram-plan/?r=ID that leads to the social media packages. Leads go to the Leads table (source: ig-audit). Needs IR Website Audit (shared styles).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function ir_ig_q() {
	/* key => [ question, [ answer => points ], issue if weak: [ title, why, fix, service ] ] */
	return [
		'bio'   => [ 'Does your bio say what you do, where you are and who it is for?', [ 'Yes, all three' => 10, 'Partly' => 5, 'No' => 0 ], [ 'Your bio does not tell people why to book you', 'Visitors decide in about 3 seconds. If your bio does not say what you do, where you are and who it is for, they leave.', 'Rewrite your bio: treatment, city, who you help and one clear call to action.', 'profile' ] ],
		'link'  => [ 'Where does the link in your bio go?', [ 'Straight to my booking page' => 10, 'A Linktree with many links' => 5, 'WhatsApp only' => 5, 'There is no link' => 0 ], [ 'Your bio link does not take people straight to booking', 'Every extra tap loses clients. A link with no booking option, or too many choices, means fewer appointments.', 'Use one link that opens booking and WhatsApp, with your top treatments first.', 'booking' ] ],
		'freq'  => [ 'How often do you post?', [ 'Every day' => 10, '3 to 5 times a week' => 8, '1 to 2 times a week' => 4, 'Less than once a week' => 0 ], [ 'You are not posting often enough to stay seen', 'Instagram shows your page to new people when you post often. Long gaps mean nearby clients forget you.', 'Post at least 4 times a week with a simple monthly content plan.', 'content' ] ],
		'reels' => [ 'How many of your posts are Reels?', [ 'Most of them' => 10, 'About half' => 6, 'A few' => 3, 'None' => 0 ], [ 'You are missing out on Reels', 'Reels are how Instagram shows your work to people who do not follow you yet. Photos alone rarely reach new clients.', 'Turn treatments, results and tips into short Reels with a strong hook.', 'content' ] ],
		'ba'    => [ 'Do you post before-and-after results?', [ 'Every week' => 10, 'Sometimes' => 6, 'Rarely' => 3, 'Never' => 0 ], [ 'Clients cannot see your results', 'Before-and-after posts are the strongest proof an esthetician has. Without them, people do not trust the price.', 'Post client results every week, with permission, and save them in a Results highlight.', 'content' ] ],
		'hl'    => [ 'Do you have Story highlights for services, prices, results, reviews and booking?', [ 'Yes, all of them' => 10, 'Some of them' => 5, 'No highlights' => 0 ], [ 'Your highlights do not answer the questions clients ask', 'New visitors look at highlights to check prices, results and reviews. Missing highlights mean more DMs and fewer bookings.', 'Create branded highlights: Services, Prices, Results, Reviews and Book.', 'profile' ] ],
		'story' => [ 'How often do you post Stories?', [ 'Every day' => 10, 'A few times a week' => 6, 'Rarely' => 2 ], [ 'Your Stories are too quiet', 'Stories keep you in front of followers who are almost ready to book. Quiet Stories mean those clients go elsewhere.', 'Post daily Stories: offers, polls, behind the scenes and booking reminders.', 'content' ] ],
		'dm'    => [ 'How fast do you reply to DMs?', [ 'Within an hour' => 10, 'The same day' => 6, 'The next day or later' => 2, 'I often miss them' => 0 ], [ 'Slow DM replies are losing you bookings', 'People who ask about prices are ready to book now. A slow reply sends them to the next esthetician.', 'Reply within the hour, with quick replies and an automated first message.', 'dm' ] ],
		'auto'  => [ 'Do you use comment-to-DM automation (like "comment PRICE")?', [ 'Yes' => 10, 'No' => 0 ], [ 'You are not using comment-to-DM automation', 'When people comment on a Reel, ManyChat can send your prices and booking link instantly. Without it, warm leads go cold.', 'Set up ManyChat so a keyword comment sends prices and a booking link automatically.', 'dm' ] ],
		'price' => [ 'Do you show prices or a starting price?', [ 'Yes' => 10, 'Only on request' => 4, 'No' => 0 ], [ 'People cannot see your prices', 'Many people will not DM to ask a price. Hidden prices make them scroll on to someone who shows theirs.', 'Add a Prices highlight with your starting prices and best offers.', 'profile' ] ],
		'rev'   => [ 'Do you post client reviews?', [ 'Every week' => 10, 'Sometimes' => 6, 'Never' => 0 ], [ 'There is not enough social proof on your page', 'New clients trust other clients more than any post. Without reviews, they hesitate to book.', 'Share reviews and client messages every week and save them in a Reviews highlight.', 'trust' ] ],
		'brand' => [ 'Is your profile photo clear and your grid on-brand?', [ 'Yes' => 10, 'Kind of' => 5, 'No' => 0 ], [ 'Your page does not look premium yet', 'Clients judge your prices by how your page looks. A messy grid makes a premium service look cheap.', 'Use a clear logo or face, branded templates and a consistent colour style.', 'profile' ] ],
	];
}
function ir_ig_services() {
	return [
		'content' => [ 'Content that gets seen', 'A monthly plan, research, scripts and Reels edited for you, plus daily Stories.', 'Your page reaches people nearby who have never heard of you.' ],
		'booking' => [ 'Bookings in one tap', 'A link-in-bio booking page and a WhatsApp booking flow.', 'Visitors go from your profile to a booked slot in seconds.' ],
		'dm'      => [ 'No lead goes cold', 'ManyChat comment-to-DM automation plus fast, human DM replies.', 'Every "how much?" gets an answer and a booking link straight away.' ],
		'profile' => [ 'A profile that converts', 'Full page optimisation: bio, highlights with custom covers, pinned posts and grid.', 'New visitors understand you, trust you and tap Book.' ],
		'trust'   => [ 'Proof that sells', 'Reviews, results and client stories planned into your content every week.', 'People see why others book you, and stop comparing on price.' ],
	];
}
function ir_ig_plans() {
	return [
		'starter' => [ 'Starter Presence', '$500', '₦150,000', '16 posts and 12 Stories a month, research, scripts and editing, posting and a monthly report.' ],
		'booked'  => [ 'Booked-Out System', '$800', '₦250,000', '30 posts and 30 Stories, advanced editing, ManyChat automation, DM management and a booking funnel.' ],
		'dom'     => [ 'Clinic Domination', '$2,500', '₦600,000', '50 posts and 60 Stories, cinematic editing, full ManyChat setup, Meta ads and strategy calls every 2 weeks.' ],
	];
}
function ir_ig_get( $id ) { $id = preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $id ) ); return $id ? get_transient( 'ir_ig_r_' . $id ) : false; }
function ir_ig_plan_url( $id ) { return home_url( '/instagram-plan/?r=' . rawurlencode( $id ) ); }

function ir_ig_score( $handle, $answers, $followers, $price, $cur ) {
	$q = ir_ig_q(); $pts = 0; $max = 0; $issues = []; $pass = [];
	foreach ( $q as $k => $d ) {
		$opts = $d[1]; $top = max( $opts ); $max += $top;
		$a = isset( $answers[ $k ] ) && isset( $opts[ $answers[ $k ] ] ) ? $answers[ $k ] : array_key_last( $opts );
		$p = $opts[ $a ]; $pts += $p;
		if ( $p < $top * 0.7 ) { $issues[] = [ 'sev' => $p <= $top * 0.25 ? 'high' : 'medium', 'title' => $d[2][0], 'why' => $d[2][1], 'fix' => $d[2][2], 'svc' => $d[2][3], 'answer' => $a ]; }
		else { $pass[] = $d[0] . ' ' . $a . '.'; }
	}
	usort( $issues, function ( $x, $y ) { return ( $x['sev'] === 'high' ? 0 : 1 ) <=> ( $y['sev'] === 'high' ? 0 : 1 ); } );
	$score = (int) round( 100 * $pts / max( 1, $max ) );
	$fmid = [ 'under1k' => 600, '1k5k' => 3000, '5k20k' => 10000, '20k' => 30000 ][ $followers ] ?? 3000;
	$potential = max( 8, (int) round( $fmid * 0.006 ) );
	$lost = max( 2, (int) round( $potential * ( 1 - $score / 100 ) ) );
	$price = max( 0, (int) $price );
	$svc = array_column( $issues, 'svc' );
	$plan = $followers === '20k' ? 'dom' : ( ( in_array( 'dm', $svc, true ) || in_array( 'booking', $svc, true ) || $score < 60 ) ? 'booked' : 'starter' );
	$id = strtolower( wp_generate_password( 10, false ) );
	$rep = [ 'id' => $id, 'handle' => $handle, 'score' => $score, 'issues' => $issues, 'passed' => $pass, 'followers' => $followers, 'lost' => $lost, 'potential' => $potential, 'price' => $price, 'cur' => $cur === 'USD' ? 'USD' : 'NGN', 'revenue' => $lost * $price, 'plan' => $plan, 'plan_url' => ir_ig_plan_url( $id ), 'time' => time() ];
	set_transient( 'ir_ig_r_' . $id, $rep, 60 * DAY_IN_SECONDS );
	return $rep;
}
function ir_ig_money( $n, $cur ) { return ( $cur === 'USD' ? '$' : '₦' ) . number_format( (int) $n ); }

foreach ( [ 'wp_ajax_ir_ig_score', 'wp_ajax_nopriv_ir_ig_score' ] as $h ) {
	add_action( $h, function () {
		$handle = strtolower( trim( sanitize_text_field( wp_unslash( $_POST['handle'] ?? '' ) ), "@/ \t" ) );
		$handle = preg_replace( '#^(https?://)?(www\.)?instagram\.com/#', '', $handle ); $handle = trim( strtok( $handle, '/?' ), '@' );
		if ( ! preg_match( '/^[a-z0-9._]{2,30}$/', $handle ) ) { wp_send_json( [ 'ok' => false, 'err' => 'Please enter your Instagram handle, like @yourclinic' ] ); }
		$ans = []; foreach ( array_keys( ir_ig_q() ) as $k ) { $ans[ $k ] = sanitize_text_field( wp_unslash( $_POST[ 'q_' . $k ] ?? '' ) ); }
		$k = 'ir_ig_ip_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); $n = (int) get_transient( $k );
		if ( $n >= 20 && ! current_user_can( 'manage_options' ) ) { wp_send_json( [ 'ok' => false, 'err' => 'Too many audits this hour. Please try again later.' ] ); }
		set_transient( $k, $n + 1, HOUR_IN_SECONDS );
		wp_send_json( [ 'ok' => true, 'report' => ir_ig_score( $handle, $ans, sanitize_key( $_POST['followers'] ?? '' ), (int) ( $_POST['price'] ?? 0 ), sanitize_text_field( wp_unslash( $_POST['cur'] ?? 'NGN' ) ) ) ] );
	} );
}
foreach ( [ 'wp_ajax_ir_ig_lead', 'wp_ajax_nopriv_ir_ig_lead' ] as $h ) {
	add_action( $h, function () {
		$rep = ir_ig_get( $_POST['id'] ?? '' );
		$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ); $email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ); $wa = sanitize_text_field( wp_unslash( $_POST['wa'] ?? '' ) );
		if ( ! $rep ) { wp_send_json( [ 'ok' => false, 'err' => 'This result has expired. Please take the audit again.' ] ); }
		if ( ! is_email( $email ) ) { wp_send_json( [ 'ok' => false, 'err' => 'Please enter a valid email address.' ] ); }
		$k = 'ir_ig_lead_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); $n = (int) get_transient( $k );
		if ( $n >= 8 ) { wp_send_json( [ 'ok' => false, 'err' => 'Too many tries. Please message me on WhatsApp instead.' ] ); }
		set_transient( $k, $n + 1, HOUR_IN_SECONDS );
		if ( function_exists( 'ir_leads_save' ) ) { ir_leads_save( [ 'name' => $name, 'email' => $email, 'whatsapp' => $wa, 'instagram' => $rep['handle'], 'services' => 'Instagram audit: ' . $rep['score'] . '/100, about ' . $rep['lost'] . ' bookings lost a month', 'other' => $rep['plan_url'] . ' | ' . implode( '; ', array_slice( array_column( $rep['issues'], 'title' ), 0, 5 ) ), 'source' => 'ig-audit' ] ); }
		$li = ''; foreach ( $rep['issues'] as $i ) { $li .= '<li style="margin:0 0 8px">' . esc_html( $i['title'] ) . '</li>'; }
		$inner = '<p style="margin:0 0 14px">Your Instagram page <b>@' . esc_html( $rep['handle'] ) . '</b> scored <b>' . (int) $rep['score'] . '/100</b> for bookings. By my estimate you are missing about <b>' . (int) $rep['lost'] . ' bookings a month</b>' . ( $rep['revenue'] ? ' (about <b>' . esc_html( ir_ig_money( $rep['revenue'], $rep['cur'] ) ) . '</b>)' : '' ) . '.</p><p style="margin:0 0 8px">What is holding your page back:</p><ol style="margin:0 0 18px;padding-left:20px">' . $li . '</ol><p style="margin:0 0 12px"><a href="' . esc_url( $rep['plan_url'] ) . '" style="display:inline-block;background:#1660E8;color:#fff;text-decoration:none;font-weight:700;padding:14px 26px;border-radius:999px">See my plan for your page</a></p><p style="margin:0">Or reply on WhatsApp: <a href="https://wa.me/' . IR_SA_WA . '" style="color:#1660E8;font-weight:700">+234 810 469 9214</a></p>';
		$subj = 'Your Instagram booking audit: ' . (int) $rep['score'] . '/100';
		$sent = function_exists( 'ir_pb_mail' ) ? ir_pb_mail( $email, $subj, $inner, [ 'name' => $name ? strtok( $name, ' ' ) : '', 'title' => 'Your Instagram audit', 'kicker' => 'Free Instagram booking audit' ] ) : wp_mail( $email, $subj, $inner, [ 'Content-Type: text/html; charset=UTF-8' ] );
		$wa_d = preg_replace( '/\D/', '', $wa ); if ( strpos( $wa_d, '0' ) === 0 ) { $wa_d = '234' . substr( $wa_d, 1 ); }
		wp_mail( get_option( 'admin_email' ), 'IG audit lead: ' . ( $name ?: $email ) . ' @' . $rep['handle'] . ' (' . (int) $rep['score'] . '/100)', '<p><b>New Instagram audit lead</b></p><p>Name: ' . esc_html( $name ) . '<br>Email: ' . esc_html( $email ) . '<br>WhatsApp: ' . esc_html( $wa ) . ( $wa_d ? ' (<a href="https://wa.me/' . $wa_d . '">chat now</a>)' : '' ) . '<br>Instagram: <a href="https://instagram.com/' . esc_attr( $rep['handle'] ) . '">@' . esc_html( $rep['handle'] ) . '</a><br>Score: <b>' . (int) $rep['score'] . '/100</b> · about ' . (int) $rep['lost'] . ' bookings lost a month · Suggested: ' . esc_html( ir_ig_plans()[ $rep['plan'] ][0] ) . '</p><ol>' . $li . '</ol><p><a href="' . esc_url( $rep['plan_url'] ) . '">Their plan page</a></p>', [ 'Content-Type: text/html; charset=UTF-8', 'Reply-To: ' . $email ] );
		wp_send_json( [ 'ok' => true, 'sent' => (bool) $sent ] );
	} );
}

function ir_ig_css() {
	return <<<'CSS'
.irig-q{background:#fff;border:1px solid var(--line);border-radius:24px;padding:28px;max-width:760px;margin:0 auto;box-shadow:0 24px 60px -34px rgba(11,21,48,.35)}
.irig-step{display:none}.irig-step.on{display:block}
.irig-prog{height:6px;background:#EEF2F8;border-radius:9px;overflow:hidden;margin:0 0 22px}.irig-prog i{display:block;height:100%;width:0;background:var(--b);transition:width .3s}
.irig-n{font-size:13px;font-weight:700;color:var(--m);margin:0 0 6px}
.irig-q h3{font-size:clamp(20px,2.6vw,26px);line-height:1.25;margin:0 0 18px}
.irig-opts{display:grid;gap:10px}.irig-opts button{text-align:left;background:var(--soft);border:1.5px solid transparent;border-radius:16px;padding:15px 18px;font:600 16px inherit;color:var(--t);cursor:pointer;transition:border-color .15s,background .15s}.irig-opts button:hover{border-color:var(--b);background:#fff}
.irig-q input,.irig-q select{width:100%;border:1.5px solid var(--line);border-radius:14px;padding:14px 16px;font:500 16px inherit;outline:0;background:#fff;color:var(--t)}.irig-q input:focus,.irig-q select:focus{border-color:var(--b)}
.irig-row{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:0 0 12px}.irig-q label{display:block;font-size:14px;font-weight:700;margin:0 0 6px}
.irig-back{background:none;border:0;color:var(--m);font:600 14px inherit;cursor:pointer;margin-top:14px;padding:0}
.irig-lost{background:var(--n);color:#fff;border-radius:20px;padding:20px 22px;margin:20px 0 0}.irig-lost b{font-size:34px;letter-spacing:-.02em;display:block;line-height:1.1}.irig-lost span{color:#C9D3EA;font-size:14.5px}
.irig-flyers{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;padding-bottom:8px}.irig-flyers img{flex:0 0 220px;width:220px;aspect-ratio:4/5;object-fit:cover;border-radius:18px;scroll-snap-align:start;border:1px solid var(--line)}
@media(max-width:560px){.irig-q{padding:20px}.irig-row{grid-template-columns:1fr}.irig-flyers img{flex-basis:170px;width:170px}}
CSS;
}

add_shortcode( 'ir_ig_audit', function () {
	if ( ! function_exists( 'ir_sa_css' ) ) { return ''; }
	do_action( 'litespeed_control_set_nocache', 'ir ig audit' );
	$q = ir_ig_q();
	$img = function ( $id, $s = 'large' ) { return esc_url( (string) wp_get_attachment_image_url( $id, $s ) ); };
	ob_start();
	?>
<style><?php echo ir_sa_css() . ir_ig_css(); // phpcs:ignore ?></style>
<div class="irsa" id="irig">
	<section class="irsa-hero irsa-hero--img" style="--irsa-img:url('<?php echo $img( 2713, 'full' ); ?>')"><div class="irsa-wrap irsa-hero-grid">
		<div class="irsa-hero-copy">
			<h1>How many bookings is your Instagram <em>losing you</em> every month?</h1>
			<p class="irsa-sub">A free 2-minute audit for estheticians, skin clinics and med spas. Answer 12 quick questions about your page and get your booking score, what to fix first and a plan to fill your calendar.</p>
			<div class="irsa-acts"><a class="irsa-btn o" href="#irigStart">Start my free audit</a></div>
			<div class="irsa-chips"><span>Free</span><span>2 minutes</span><span>Built for estheticians</span></div>
		</div>
		<div class="irsa-hero-vis" aria-hidden="true"><img class="irsa-shot a" src="<?php echo $img( 2638 ); ?>" alt=""><img class="irsa-shot b" src="<?php echo $img( 2640 ); ?>" alt=""></div>
	</div></section>

	<section class="irsa-sec irsa-soft" id="irigStart"><div class="irsa-wrap">
		<form class="irig-q" id="irigForm" novalidate>
			<div class="irig-prog"><i id="irigBar"></i></div>
			<div class="irig-step on" data-s="0">
				<p class="irig-n">Your page</p><h3>Tell me about your Instagram</h3>
				<div style="margin:0 0 12px"><label for="irigH">Instagram handle</label><input id="irigH" name="handle" placeholder="@yourclinic" autocomplete="off"></div>
				<div class="irig-row">
					<div><label for="irigF">Followers</label><select id="irigF" name="followers"><option value="under1k">Under 1,000</option><option value="1k5k" selected>1,000 to 5,000</option><option value="5k20k">5,000 to 20,000</option><option value="20k">Over 20,000</option></select></div>
					<div><label for="irigP">Average treatment price</label><div style="display:flex;gap:8px"><select name="cur" style="width:96px"><option value="NGN">₦</option><option value="USD">$</option></select><input id="irigP" name="price" type="number" min="0" inputmode="numeric" placeholder="25000"></div></div>
				</div>
				<button class="irsa-btn o" type="button" data-next>Start the questions</button>
				<div class="irsa-err" id="irigErr" hidden></div>
			</div>
			<?php $i = 0; foreach ( $q as $k => $d ) : $i++; ?>
			<div class="irig-step" data-s="<?php echo (int) $i; ?>">
				<p class="irig-n">Question <?php echo (int) $i; ?> of <?php echo count( $q ); ?></p>
				<h3><?php echo esc_html( $d[0] ); ?></h3>
				<div class="irig-opts"><?php foreach ( array_keys( $d[1] ) as $a ) { echo '<button type="button" data-k="' . esc_attr( $k ) . '" data-v="' . esc_attr( $a ) . '">' . esc_html( $a ) . '</button>'; } ?></div>
				<button class="irig-back" type="button" data-back>&larr; Back</button>
			</div>
			<?php endforeach; ?>
			<div class="irig-step" data-s="<?php echo count( $q ) + 1; ?>"><p class="irig-n">Working it out</p><h3>Scoring your page...</h3></div>
		</form>
	</div></section>

	<div id="irigOut"></div>

	<div id="irigMore">
	<section class="irsa-sec"><div class="irsa-wrap irsa-split">
		<img class="irsa-split-img" src="<?php echo $img( 2588 ); ?>" alt="Instagram open on a phone" loading="lazy">
		<div>
			<h2 class="irsa-h2">What the audit looks at</h2>
			<p class="irsa-lead">The same things I fix first when I take on a new esthetician's page.</p>
			<div class="irsa-list">
				<div><b>Your profile</b><span>Bio, booking link, highlights, prices and how premium the page looks.</span></div>
				<div><b>Your content</b><span>How often you post, Reels, Stories and before-and-after results.</span></div>
				<div><b>Your DMs</b><span>Reply speed and comment-to-DM automation.</span></div>
				<div><b>Your proof</b><span>Reviews and client stories that make people trust you.</span></div>
			</div>
		</div>
	</div></section>
	<section class="irsa-sec irsa-soft"><div class="irsa-wrap">
		<h2 class="irsa-h2">Content I make for skin brands</h2><p class="irsa-lead">Flyers and posts for real clinics and beauty brands.</p>
		<div class="irig-flyers"><?php foreach ( array_slice( (array) get_option( 'ir_flyer_map', [] ), 0, 8 ) as $fid ) { echo '<img src="' . $img( (int) $fid ) . '" alt="Social media flyer" loading="lazy">'; } ?></div>
	</div></section>
	</div>
</div>
<script>window.IRIG=<?php echo wp_json_encode( [ 'ajax' => admin_url( 'admin-ajax.php' ), 'wa' => IR_SA_WA, 'n' => count( $q ), 'plans' => ir_ig_plans(), 'apply' => home_url( '/social-media-management/#apply' ) ] ); ?>;</script>
<script><?php echo ir_ig_js(); // phpcs:ignore ?></script>
	<?php
	return ob_get_clean();
} );

function ir_ig_js() {
	return <<<'JS'
(function(){var C=window.IRIG,f=document.getElementById('irigForm'),bar=document.getElementById('irigBar'),out=document.getElementById('irigOut'),more=document.getElementById('irigMore'),A={},cur=0,total=C.n+1;
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
function post(a,d){var x=new FormData();x.append('action',a);for(var k in d){x.append(k,d[k])}return fetch(C.ajax,{method:'POST',body:x,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){if(!j||!j.ok){throw new Error((j&&j.err)||'Something went wrong. Please try again.')}return j})}
function go(n){cur=n;f.querySelectorAll('.irig-step').forEach(function(s){s.classList.toggle('on',+s.getAttribute('data-s')===n)});bar.style.width=Math.round(100*n/total)+'%'}
function wa(t){return 'https://wa.me/'+C.wa+'?text='+encodeURIComponent(t)}
function money(n,c){return (c==='USD'?'$':'₦')+Number(n).toLocaleString()}
function col(s){return s>=75?'#12B76A':s>=50?'#F79009':'#F04438'}
f.querySelector('[data-next]').addEventListener('click',function(){var h=f.handle.value.trim(),e=document.getElementById('irigErr');if(h.replace(/[@\s]/g,'').length<2){e.textContent='Please enter your Instagram handle.';e.hidden=false;return}e.hidden=true;go(1)});
f.querySelectorAll('[data-back]').forEach(function(b){b.addEventListener('click',function(){go(Math.max(0,cur-1))})});
f.querySelectorAll('.irig-opts button').forEach(function(b){b.addEventListener('click',function(){A[b.getAttribute('data-k')]=b.getAttribute('data-v');if(cur<C.n){go(cur+1)}else{go(C.n+1);submit()}})});
function submit(){var d={handle:f.handle.value,followers:f.followers.value,price:f.price.value||0,cur:f.cur.value};for(var k in A){d['q_'+k]=A[k]}
 post('ir_ig_score',d).then(function(j){render(j.report)}).catch(function(e){go(0);var er=document.getElementById('irigErr');er.textContent=e.message;er.hidden=false})}
function issue(i,n){var hi=i.sev==='high';return '<div class="irsa-iss" style="border-left-color:'+(hi?'#D92D20':'#B54708')+'"><span class="irsa-tag" style="color:'+(hi?'#D92D20':'#B54708')+';background:'+(hi?'#FEE4E2':'#FEF0C7')+'">'+(hi?'High':'Medium')+'</span><h4>'+(n+1)+'. '+esc(i.title)+'</h4><p>'+esc(i.why)+'</p><p class="fx"><b>How to fix:</b> '+esc(i.fix)+'</p><a class="fixme" href="'+esc(R.plan_url)+'">Fix this for me &rarr;</a></div>'}
var R=null;
function render(r){R=r;var s=r.score,c=col(s),n=r.issues.length,circ=2*Math.PI*86,pl=C.plans[r.plan],unl=false;try{unl=localStorage.getItem('irig_u_'+r.id)==='1'}catch(e){}
 var msg='Hi Reuben, I just did your Instagram audit for @'+r.handle+'. Score: '+s+'/100, about '+r.lost+' bookings lost a month. I want help fixing my page. My plan: '+r.plan_url;
 var h='<section class="irsa-sec"><div class="irsa-wrap"><div class="irsa-top"><div class="irsa-ring"><svg width="200" height="200" viewBox="0 0 200 200"><circle cx="100" cy="100" r="86" fill="none" stroke="#EEF2F8" stroke-width="16"/><circle id="irigArc" cx="100" cy="100" r="86" fill="none" stroke="'+c+'" stroke-width="16" stroke-linecap="round" stroke-dasharray="'+circ+'" stroke-dashoffset="'+circ+'" style="transition:stroke-dashoffset 1.4s ease"/></svg><b style="color:'+c+'">'+s+'<small>booking score</small></b></div>'
 +'<div><p class="irsa-site">@'+esc(r.handle)+'</p><h2 class="irsa-verdict">'+(s<50?'Your page is losing you bookings every week.':s<75?'Good page, but bookings are slipping through.':'Strong page, with a few quick wins.')+'</h2><p style="margin:0;color:#3B4763;font-size:16.5px;line-height:1.6">We found <b>'+n+' thing'+(n===1?'':'s')+'</b> holding your page back.</p>'
 +'<div class="irig-lost"><b>About '+r.lost+' bookings a month</b><span>'+(r.revenue?'Roughly '+money(r.revenue,r.cur)+' a month you could be earning. ':'')+'This is an estimate based on your followers and answers.</span></div>'
 +'<div class="irsa-acts" style="margin-top:18px"><a class="irsa-btn o" href="'+esc(r.plan_url)+'">See my plan to fix it</a><a class="irsa-btn wa" href="'+wa(msg)+'" target="_blank" rel="noopener">Talk to me on WhatsApp</a></div></div></div></div></section>';
 if(n){var free=r.issues.slice(0,2),rest=r.issues.slice(2);h+='<section class="irsa-sec irsa-soft"><div class="irsa-wrap"><h2 class="irsa-h2">What is costing you bookings</h2><p class="irsa-lead">Fix these in order. The first ones make the biggest difference.</p>'+free.map(issue).join('');
  if(rest.length){var rh=rest.map(function(i,k){return issue(i,k+2)}).join('');h+=unl?rh:'<div class="irsa-lock" id="irigLock"><div class="irsa-blur">'+rh+'</div><form class="irsa-gate" id="irigGate"><h3>See all '+n+' fixes</h3><p>Unlock the full list and get your audit sent to your email.</p><input name="name" placeholder="Your name" autocomplete="name"><input name="email" type="email" placeholder="Your email" autocomplete="email" required><input name="wa" type="tel" placeholder="WhatsApp number (optional)" autocomplete="tel"><button class="irsa-btn o" type="submit">Show all my fixes</button><small>No spam. Just your audit and one follow-up from me.</small><div class="irsa-err" hidden></div></form></div>'}
  h+='</div></section>'}
 h+='<section class="irsa-sec"><div class="irsa-wrap"><div class="irsa-cta"><h2>Want a page that books clients for you?</h2><p>I plan, script, edit and post your content, answer your DMs and set up booking, so your calendar fills while you work. Recommended for you: <b style="color:#fff">'+esc(pl[0])+'</b> from '+esc(pl[1])+' / '+esc(pl[2])+' a month.</p><div class="irsa-acts"><a class="irsa-btn o" href="'+esc(r.plan_url)+'">See my plan</a><a class="irsa-btn wa" href="'+wa('Hi Reuben, I just did your Instagram audit for @'+r.handle+' ('+s+'/100). Can we book a quick call? My plan: '+r.plan_url)+'" target="_blank" rel="noopener">Book a call on WhatsApp</a></div></div></div></section>';
 out.innerHTML=h;document.getElementById('irigStart').hidden=true;more.hidden=true;
 setTimeout(function(){var a=document.getElementById('irigArc');if(a)a.style.strokeDashoffset=circ*(1-s/100)},60);
 var g=document.getElementById('irigGate');if(g){g.addEventListener('submit',function(e){e.preventDefault();var b=g.querySelector('button'),er=g.querySelector('.irsa-err');er.hidden=true;b.disabled=true;b.textContent='Unlocking...';
  post('ir_ig_lead',{id:r.id,name:g.name.value,email:g.email.value,wa:g.wa.value}).then(function(){try{localStorage.setItem('irig_u_'+r.id,'1')}catch(x){}document.getElementById('irigLock').outerHTML=r.issues.slice(2).map(function(i,k){return issue(i,k+2)}).join('')+'<p style="background:#ECFDF3;color:#067647;border-radius:14px;padding:14px 16px;font-weight:600">Done. Your audit is on its way to '+esc(g.email.value)+'.</p>'})
  .catch(function(x){er.textContent=x.message;er.hidden=false;b.disabled=false;b.textContent='Show all my fixes'})})}
 out.scrollIntoView({behavior:'smooth',block:'start'})}
})();
JS;
}

add_shortcode( 'ir_ig_plan', function () {
	if ( ! function_exists( 'ir_sa_css' ) ) { return ''; }
	do_action( 'litespeed_control_set_nocache', 'ir ig plan' );
	$rep = ir_ig_get( $_GET['r'] ?? '' );
	$wa = function ( $t ) { return 'https://wa.me/' . IR_SA_WA . '?text=' . rawurlencode( $t ); };
	$img = function ( $id, $s = 'large' ) { return esc_url( (string) wp_get_attachment_image_url( $id, $s ) ); };
	$css = '<style>' . ir_sa_css() . ir_ig_css() . '.irsa-fix-g{display:grid;grid-template-columns:repeat(2,1fr);gap:16px}.irsa-fx{background:#fff;border:1px solid var(--line);border-radius:22px;padding:24px}.irsa-fx h3{margin:0 0 12px;font-size:20px}.irsa-fx .lb{font-size:12px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;margin:0 0 6px}.irsa-fx ul{margin:0 0 14px;padding-left:18px;color:#3B4763;font-size:15px;line-height:1.55}.irsa-fx p{margin:0 0 10px;font-size:15.5px;line-height:1.55;color:#3B4763}.irsa-fx .res{background:#ECFDF3;color:#067647;border-radius:12px;padding:10px 12px;font-weight:600;font-size:14.5px;margin:0}.irsa-plans{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;align-items:start}.irsa-plan{background:#fff;border:1px solid var(--line);border-radius:24px;padding:26px}.irsa-plan.rec{background:var(--n);color:#fff;border-color:var(--n)}.irsa-plan .rb{display:inline-block;background:var(--o);color:#fff;font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;padding:5px 10px;border-radius:999px;margin-bottom:10px}.irsa-plan h3{margin:0 0 6px;font-size:22px}.irsa-plan .pr{font-size:34px;font-weight:800;margin:8px 0 2px}.irsa-plan .pn{font-size:15px;opacity:.75;margin:0 0 12px}.irsa-plan p{font-size:15px;line-height:1.55;margin:0 0 16px;opacity:.9}.irsa-plan .irsa-btn{width:100%}@media(max-width:820px){.irsa-fix-g{grid-template-columns:1fr}.irsa-plans{display:flex;overflow-x:auto;scroll-snap-type:x mandatory}.irsa-plan{flex:0 0 82%;scroll-snap-align:start}}</style>';
	if ( ! $rep ) {
		return $css . '<div class="irsa"><section class="irsa-hero irsa-hero--img" style="--irsa-img:url(\'' . $img( 2713, 'full' ) . '\')"><div class="irsa-wrap"><h1>Take the free audit to get <em>your plan</em></h1><p class="irsa-sub">Your plan is built from your Instagram audit. It takes 2 minutes.</p><div class="irsa-acts"><a class="irsa-btn o" href="' . esc_url( home_url( '/instagram-audit/' ) ) . '">Start my free audit</a></div></div></section></div>';
	}
	$svcs = ir_ig_services(); $plans = ir_ig_plans(); $pk = $rep['plan']; $pl = $plans[ $pk ]; $n = count( $rep['issues'] ); $s = (int) $rep['score'];
	$groups = []; foreach ( $rep['issues'] as $i ) { $groups[ $i['svc'] ][] = $i['title']; }
	$msg = 'Hi Reuben, I did your Instagram audit for @' . $rep['handle'] . ' (' . $s . '/100, about ' . $rep['lost'] . ' bookings lost a month). I want the ' . $pl[0] . ' plan. My plan: ' . $rep['plan_url'];
	$call = 'Hi Reuben, I did your Instagram audit for @' . $rep['handle'] . ' (' . $s . '/100). Can we book a quick call? My plan: ' . $rep['plan_url'];
	ob_start();
	echo $css; // phpcs:ignore
	?>
<div class="irsa">
	<section class="irsa-hero irsa-hero--img" style="--irsa-img:url('<?php echo $img( 2713, 'full' ); ?>')"><div class="irsa-wrap">
		<h1>@<?php echo esc_html( $rep['handle'] ); ?> could book about <em><?php echo (int) $rep['lost']; ?> more clients</em> a month. Here is the plan.</h1>
		<p class="irsa-sub">Your booking score today is <b><?php echo $s; ?>/100</b><?php echo $rep['revenue'] ? ', which is roughly <b>' . esc_html( ir_ig_money( $rep['revenue'], $rep['cur'] ) ) . '</b> a month left on the table' : ''; ?>. Below is exactly what I would fix, and how.</p>
		<div class="irsa-acts"><a class="irsa-btn o" href="<?php echo esc_url( $wa( $msg ) ); ?>" target="_blank" rel="noopener">Fix my page now</a><a class="irsa-btn wa" href="<?php echo esc_url( $wa( $call ) ); ?>" target="_blank" rel="noopener">Book a call on WhatsApp</a></div>
	</div></section>

	<section class="irsa-sec irsa-soft"><div class="irsa-wrap">
		<h2 class="irsa-h2">Your plan, problem by problem</h2><p class="irsa-lead">Every gap from your audit, and what I do about it.</p>
		<div class="irsa-fix-g">
		<?php foreach ( $groups as $k => $titles ) : $sv = $svcs[ $k ]; ?>
			<div class="irsa-fx"><h3><?php echo esc_html( $sv[0] ); ?></h3><p class="lb" style="color:#D92D20">What is holding you back</p><ul><?php foreach ( $titles as $t ) { echo '<li>' . esc_html( $t ) . '</li>'; } ?></ul><p class="lb" style="color:#1660E8">What I do</p><p><?php echo esc_html( $sv[1] ); ?></p><p class="res"><?php echo esc_html( $sv[2] ); ?></p></div>
		<?php endforeach; ?>
		<?php if ( ! $groups ) : ?><div class="irsa-fx"><h3>Your page is in great shape</h3><p>Let's turn it into a steady stream of bookings with more content and automation.</p></div><?php endif; ?>
		</div>
	</div></section>

	<section class="irsa-sec"><div class="irsa-wrap">
		<h2 class="irsa-h2">The package I recommend for you</h2><p class="irsa-lead">Every package includes free highlight cover design and a full page optimisation and audit.</p>
		<div class="irsa-plans">
		<?php foreach ( $plans as $k => $p ) : $rec = $k === $pk; ?>
			<div class="irsa-plan<?php echo $rec ? ' rec' : ''; ?>"><?php if ( $rec ) : ?><span class="rb">Recommended for you</span><?php endif; ?><h3><?php echo esc_html( $p[0] ); ?></h3><div class="pr"><?php echo esc_html( $p[1] ); ?></div><div class="pn"><?php echo esc_html( $p[2] ); ?> a month</div><p><?php echo esc_html( $p[3] ); ?></p><a class="irsa-btn <?php echo $rec ? 'o' : 'gh'; ?>" href="<?php echo esc_url( $wa( 'Hi Reuben, I did your Instagram audit for @' . $rep['handle'] . ' (' . $s . '/100). I want the ' . $p[0] . ' package. My plan: ' . $rep['plan_url'] ) ); ?>" target="_blank" rel="noopener">Choose <?php echo esc_html( $p[0] ); ?></a></div>
		<?php endforeach; ?>
		</div>
		<p style="text-align:center;margin:18px 0 0"><a href="<?php echo esc_url( home_url( '/social-media-management/' ) ); ?>" style="color:#1660E8;font-weight:700">See everything in each package &rarr;</a></p>
	</div></section>

	<section class="irsa-sec irsa-soft"><div class="irsa-wrap">
		<h2 class="irsa-h2">Results from pages I manage</h2><p class="irsa-lead">Straight from Instagram Insights.</p>
		<div class="irig-flyers"><?php foreach ( [ 2638, 2640, 2642, 2643, 2639 ] as $pid ) { echo '<img src="' . $img( $pid ) . '" alt="Instagram insights result" loading="lazy">'; } ?></div>
	</div></section>

	<section class="irsa-sec"><div class="irsa-wrap"><div class="irsa-cta">
		<h2>Let's fill your calendar.</h2><p>Send me a message and I will reply within 24 hours. Your audit comes with you, so there is nothing to explain.</p>
		<div class="irsa-acts"><a class="irsa-btn o" href="<?php echo esc_url( $wa( $msg ) ); ?>" target="_blank" rel="noopener">Fix my page now</a><a class="irsa-btn gh" href="<?php echo esc_url( home_url( '/social-media-management/#apply' ) ); ?>">Apply for a spot</a></div>
	</div></div></section>
</div>
	<?php
	return ob_get_clean();
} );

add_filter( 'wp_robots', function ( $r ) { if ( is_page( 'instagram-plan' ) ) { $r['noindex'] = true; $r['nofollow'] = true; } return $r; } );

/* The old content calendar lead magnet now points to the Instagram audit. */
add_action( 'template_redirect', function () { if ( is_page( 'calendar' ) ) { wp_safe_redirect( home_url( '/instagram-audit/' ), 301 ); exit; } } );
