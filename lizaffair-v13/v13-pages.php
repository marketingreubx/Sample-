<?php
/* Lizaffair v13 — About, Contact and Blog page templates. */
if (!defined('ABSPATH')) exit;

function liz13_arrow() { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>'; }
function liz13_ic($k) {
	$p = [
		'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'wa' => '<path d="M3.5 20.5l1.3-4.2A8.5 8.5 0 1 1 8 19.4z"/><path d="M9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.6-2-1-1 1c-1-.5-2.4-1.9-2.9-2.9l1-1-1-2z" fill="currentColor" stroke="none"/>',
		'mail' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3.5 7l8.5 6 8.5-6"/>',
		'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'pin' => '<path d="M12 21s-7-6.3-7-11a7 7 0 0 1 14 0c0 4.7-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
		'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
		'spark' => '<path d="M12 3l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/>',
	];
	return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$k] ?? '') . '</svg>';
}
function liz13_phero($ey, $h1, $lead, $img, $ctas = '') {
	echo '<section class="lp-hero"><div class="lp-hero-bg"><img src="' . esc_url($img) . '" alt="" fetchpriority="high"></div><div class="lp-hero-in">'
		. '<p class="lh-ey">' . esc_html($ey) . '</p><h1>' . $h1 . '</h1><p class="lp-lead">' . esc_html($lead) . '</p>'
		. ($ctas ? '<div class="lh-ctas">' . $ctas . '</div>' : '') . '</div></section>';
}
function liz13_cta_band() {
	$a = liz13_arrow();
	echo '<section class="lp-cta"><div class="lp-cta-in lh-glass"><div><p class="lh-ey">READY WHEN YOU ARE</p><h2 class="lh-h2">Book your next visit in under a minute</h2><p>Free times today in Jabi &amp; Gwarinpa. Pay online or at the spa.</p></div>'
		. '<div class="lh-ctas"><a class="lh-btn lh-btn-gold" href="' . esc_url(home_url('/book/')) . '">Book appointment ' . $a . '</a><a class="lh-btn lh-btn-glass" href="https://wa.me/2348072326127" target="_blank" rel="noopener">' . liz13_ic('wa') . ' WhatsApp us</a></div></div></section>';
}
function liz13_page_open() { get_header(); echo '<main class="lh-page lp-page">'; }
function liz13_page_close() { echo '</main>'; if (function_exists('liz13_footer')) liz13_footer(); echo '</div><!-- .liz-wrap -->'; wp_footer(); echo '</body></html>'; exit; }

/* ---------- ABOUT ---------- */
function liz13_about() {
	$a = liz13_arrow(); $u = 'liz13_u'; $m = 'liz13_m';
	liz13_page_open();
	liz13_phero('PREMIUM SPA IN ABUJA', 'About <em>Lizaffair</em> Beauty Spa', 'A leading premium spa in Abuja for massage therapy, rejuvenating facials, body treatments and authentic skincare, with branches in Jabi and Gwarinpa.', $u('2026/07/ritual-facial.jpg'),
		'<a class="lh-btn lh-btn-gold" href="' . esc_url(home_url('/book/')) . '">Book appointment ' . $a . '</a><a class="lh-btn lh-btn-glass" href="' . esc_url(home_url('/services/')) . '">Our treatments</a>');
	?>
	<section class="lh lh-about"><div class="lh-in lh-about-in">
		<div class="lh-about-media" data-rv>
			<img class="lh-ab1" src="<?php echo esc_url($u('2026/07/Lizaffair-Beauty-Spa-Abuja-Body-Scrub.jpg')); ?>" alt="Body scrub treatment at Lizaffair Beauty Spa Abuja" loading="lazy" width="1440" height="960">
			<img class="lh-ab2" src="<?php echo esc_url($m('founder-1.jpeg')); ?>" alt="Therapist treating a guest at Lizaffair" loading="lazy" width="1000" height="1366">
			<div class="lh-ab-badge lh-glass-light"><b>4.8</b><span class="lh-stars"><?php echo str_repeat('<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4-4.7-4.4 6.4-.8z" fill="currentColor"/></svg>', 5); ?></span><small>408 Google reviews</small></div>
		</div>
		<div class="lh-about-copy" data-rv>
			<p class="lh-ey">WELCOME TO LIZAFFAIR</p>
			<h2 class="lh-h2">A holistic approach to beauty and wellness</h2>
			<p class="lh-p">Lizaffair Beauty Spa is a leading premium spa in Abuja offering luxury wellness experiences, professional massage therapy, rejuvenating facials, body treatments and authentic skincare products. With branches in Jabi and Gwarinpa, we are one of the top destinations for relaxation, beauty and self-care in Nigeria’s capital.</p>
			<p class="lh-p">Your wellbeing is the priority in every room. Treatments are matched to what your skin and body actually need that day, delivered unhurried by therapists who explain the work as they go.</p>
			<div class="lh-ctas"><a class="lh-btn lh-btn-dark" href="<?php echo esc_url(home_url('/book/')); ?>">Book your visit <?php echo $a; ?></a></div>
		</div>
	</div></section>

	<section class="lh lp-pillars"><div class="lh-in"><div class="lp-grid3">
		<?php foreach ([['user', 'Trained therapists', 'Every treatment is carried out by a trained therapist who talks you through what they are doing and why.'], ['shield', 'Safe, private suites', 'Clean, private treatment rooms with robes, towels and disposable undergarments provided for your comfort.'], ['spark', 'Tailored treatments', 'From a thirty-minute manicure to a four-hour ritual, your session is built around you rather than a fixed script.']] as $i => $c)
			echo '<div class="lp-card" data-rv style="--d:' . ($i * 80) . 'ms"><span class="lp-ic">' . liz13_ic($c[0]) . '</span><h3>' . esc_html($c[1]) . '</h3><p>' . esc_html($c[2]) . '</p></div>'; ?>
	</div></div></section>

	<section class="lp-nums"><div class="lh-in lp-nums-in">
		<?php foreach ([['2', 'Branches across Abuja, Jabi and Gwarinpa'], ['100+', 'Individual treatments on our menu'], ['7', 'Days open every week'], ['50%', 'Loyalty card savings on selected services']] as $n) echo '<div data-rv><b>' . esc_html($n[0]) . '</b><span>' . esc_html($n[1]) . '</span></div>'; ?>
	</div></section>

	<section class="lh lh-founder"><div class="lh-in lh-founder-in">
		<div class="lh-founder-media" data-rv>
			<img src="<?php echo esc_url($m('founder-2.jpeg')); ?>" alt="Alice Okefe, founder of Lizaffair Beauty Spa" loading="lazy" width="1000" height="1465">
			<div class="lh-founder-tag lh-glass"><b>Alice Okefe</b><span>Founder &amp; CEO</span></div>
		</div>
		<div data-rv>
			<p class="lh-ey">MEET OUR FOUNDER</p>
			<h2 class="lh-h2">Self-care in Abuja should feel personal, unhurried and world-class</h2>
			<p class="lh-p">Alice Okefe is a wellness devotee who has dedicated her professional life to helping clients feel rested, smooth and quietly radiant.</p>
			<p class="lh-p">Under her care the spa has grown into the capital’s trusted address for massage, facials and body wellness, pairing trusted aesthetic technology with warm, human hands.</p>
			<blockquote class="lh-quote">“Expect VIP treatment on every visit, whatever you come to resolve.”</blockquote>
			<a class="lh-link" href="<?php echo esc_url(home_url('/alice-okefe/')); ?>">Read Alice’s story <?php echo $a; ?></a>
		</div>
	</div></section>

	<section class="lh lh-stats"><div class="lh-in">
		<div class="lh-head" data-rv><div><p class="lh-ey">THE LIZAFFAIR WELLNESS INDEX · ABUJA 2026</p><h2 class="lh-h2">What Abuja told us about self-care</h2></div>
		<p class="lh-p">Each year we survey spa clients and residents from Maitama and Wuse 2 to Gwarinpa. The 2026 index gathered over 1,200 responses: Abuja is a hardworking city that under-rests, and guests who make spa care a habit sleep better, their skin settles and their focus steadies.</p></div>
		<div class="lh-stat-grid">
			<?php foreach ([['82', '%', 'of Abuja professionals carry weekly neck and shoulder tension, yet only 1 in 5 booked a massage last quarter.'], ['68', '%', 'of first-time guests book to manage work stress, not to celebrate an occasion.'], ['9', ' in 10', 'Lizaffair guests rebook within 60 days of their first treatment.'], ['2.4', '×', 'year-on-year growth in facial and Hammam bookings.']] as $i => $s)
				echo '<div class="lh-stat" data-rv style="--d:' . ($i * 80) . 'ms"><b><span data-count="' . $s[0] . '">' . $s[0] . '</span>' . $s[1] . '</b><p>' . esc_html($s[2]) . '</p></div>'; ?>
		</div>
	</div></section>

	<section class="lh lh-reviews" id="lhReviews"><div class="lh-in">
		<div class="lh-head lh-head-c" data-rv><p class="lh-ey">REVIEWS</p><h2 class="lh-h2">Rated 4.8 by 408 guests on Google</h2></div>
		<div class="lh-grw"><?php echo liz13_reviews(); ?></div>
	</div></section>
	<?php
	echo liz13_faq_html();
	liz13_cta_band();
	liz13_page_close();
}

/* ---------- CONTACT ---------- */
function liz13_contact() {
	$a = liz13_arrow(); $u = 'liz13_u';
	liz13_page_open();
	liz13_phero('CONTACT US', 'Contact <em>Lizaffair</em> Beauty Spa', 'Bookings, gift vouchers, couples or group visits: reach us the way that suits you. We reply fast.', $u('2026/07/Lizaffair-Beauty-Spa-Best-Spa-in-Abuja-Nigeria0130.jpg'),
		'<a class="lh-btn lh-btn-gold" href="https://wa.me/2348072326127" target="_blank" rel="noopener">' . liz13_ic('wa') . ' Chat on WhatsApp</a><a class="lh-btn lh-btn-glass" href="tel:+2348072326127">' . liz13_ic('phone') . ' Call us</a>');
	?>
	<section class="lh lp-quick"><div class="lh-in"><div class="lp-grid4">
		<a class="lp-card lp-qc" href="tel:+2348072326127" data-rv><span class="lp-ic"><?php echo liz13_ic('phone'); ?></span><small>Call us</small><b>+234 807 232 6127</b></a>
		<a class="lp-card lp-qc" href="https://wa.me/2348072326127" target="_blank" rel="noopener" data-rv style="--d:80ms"><span class="lp-ic"><?php echo liz13_ic('wa'); ?></span><small>WhatsApp</small><b>Chat with the team</b></a>
		<a class="lp-card lp-qc" href="mailto:contact@lizaffair.com" data-rv style="--d:160ms"><span class="lp-ic"><?php echo liz13_ic('mail'); ?></span><small>Email</small><b>contact@lizaffair.com</b></a>
		<div class="lp-card lp-qc" data-rv style="--d:240ms"><span class="lp-ic"><?php echo liz13_ic('clock'); ?></span><small>Opening hours</small><b>Mon–Sat 9am–9pm<br>Sun 2pm–9pm</b></div>
	</div></div></section>

	<section class="lh lp-branches" id="locations"><div class="lh-in">
		<div class="lh-head lh-head-c" data-rv><p class="lh-ey">OUR BRANCHES</p><h2 class="lh-h2">Two calm spaces in Abuja</h2></div>
		<div class="lp-grid2">
		<?php foreach ([['jabi', 'Jabi', '26 Alex Ekwueme Way, Nera Hotel, Jabi, Abuja', 'Near Utako, Wuse, Mabushi, Kado and Jahi'], ['gwarinpa', 'Gwarinpa', '17, 4th Avenue, Gwarinpa, Abuja', 'Near Kubwa, Katampe, Dawaki and Life Camp']] as $b) {
			$q = rawurlencode('Lizaffair Beauty Spa ' . $b[2]); ?>
			<article class="lp-branch" data-rv>
				<iframe title="Map of Lizaffair <?php echo esc_attr($b[1]); ?>" src="https://www.google.com/maps?q=<?php echo $q; ?>&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
				<div class="lp-branch-b">
					<p class="lh-ey"><?php echo esc_html($b[1]); ?> branch</p>
					<h3><?php echo esc_html($b[2]); ?></h3>
					<p><?php echo esc_html($b[3]); ?> · Mon–Sat 9am–9pm, Sun 2pm–9pm</p>
					<div class="lh-ctas"><a class="lh-btn lh-btn-gold" data-branch="<?php echo $b[0]; ?>" href="<?php echo esc_url(home_url('/book/')); ?>">Book in <?php echo esc_html($b[1]); ?></a><a class="lh-btn lh-btn-line" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?php echo $q; ?>" target="_blank" rel="noopener"><?php echo liz13_ic('pin'); ?> Directions</a></div>
				</div>
			</article>
		<?php } ?>
		</div>
	</div></section>

	<section class="lh lp-form"><div class="lh-in lp-form-in">
		<div data-rv>
			<p class="lh-ey">SEND A MESSAGE</p>
			<h2 class="lh-h2">Get in touch for enquiries &amp; bookings</h2>
			<p class="lh-p">Need help choosing a treatment, planning a couples or group visit, or arranging a gift voucher? Send us a note and a member of the team will come back to you.</p>
			<div class="lp-social">
				<?php foreach ([['https://www.instagram.com/lizaffairbeautyspa/', 'ig', 'Instagram'], ['https://www.tiktok.com/@lizaffairspa', 'tt', 'TikTok'], ['https://web.facebook.com/Lizaffairbeautyspa', 'fb', 'Facebook'], ['https://www.linkedin.com/company/lizaffairspa', 'in', 'LinkedIn']] as $s)
					echo '<a href="' . esc_url($s[0]) . '" target="_blank" rel="noopener" aria-label="' . $s[2] . '">' . (function_exists('liz12_ico') ? liz12_ico($s[1]) : $s[2]) . '</a>'; ?>
			</div>
		</div>
		<div class="lp-form-card" data-rv><?php echo do_shortcode('[wpforms id="283"]'); ?></div>
	</div></section>
	<?php
	liz13_cta_band();
	liz13_page_close();
}

/* ---------- BLOG ---------- */
function liz13_blog() {
	$a = liz13_arrow();
	$q = new WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 24, 'ignore_sticky_posts' => true]);
	liz13_page_open();
	liz13_phero('THE LIZAFFAIR JOURNAL', 'Spa life in <em>Abuja</em>', 'Skin advice, massage guides and self-care ideas from our therapists in Jabi and Gwarinpa.', liz13_u('2026/07/Lizaffair-Beauty-Spa-Abuja-Body-Scrub-1.jpg'));
	echo '<section class="lh lp-blog"><div class="lh-in">';
	$i = 0;
	if ($q->have_posts()) {
		echo '<div class="lp-posts">';
		while ($q->have_posts()) { $q->the_post();
			$img = get_the_post_thumbnail_url(null, $i ? 'large' : 'full') ?: liz13_m('ritual.jpg');
			$cat = get_the_category(); $cat = $cat ? $cat[0]->name : 'Spa life';
			$mins = max(2, (int) ceil(str_word_count(wp_strip_all_tags(get_the_content())) / 220));
			echo '<a class="lp-post' . ($i === 0 ? ' lp-post-lead' : '') . '" href="' . esc_url(get_permalink()) . '" data-rv>'
				. '<span class="lp-post-img"><img src="' . esc_url($img) . '" alt="' . esc_attr(get_the_title()) . '" loading="' . ($i ? 'lazy' : 'eager') . '"></span>'
				. '<span class="lp-post-b"><small>' . esc_html($cat) . ' · ' . get_the_date('j M Y') . ' · ' . $mins . ' min read</small><b>' . esc_html(get_the_title()) . '</b>'
				. '<span class="lp-post-x">' . esc_html(wp_trim_words(get_the_excerpt(), $i ? 20 : 34)) . '</span><span class="lh-link">Read article ' . $a . '</span></span></a>';
			$i++;
		}
		echo '</div>';
		wp_reset_postdata();
	} else {
		echo '<p class="lh-p">New articles are on the way.</p>';
	}
	echo '</div></section>';
	liz13_cta_band();
	liz13_page_close();
}

/* Route: run before the old blog/Elementor renderers. */
add_action('template_redirect', function () {
	if (!function_exists('liz13_on') || !liz13_on() || isset($_GET['legacy']) || is_admin()) return;
	if (is_page('about')) liz13_about();
	elseif (is_page('contact')) liz13_contact();
	elseif (is_page('blog')) liz13_blog();
}, 1);
