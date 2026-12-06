<?php
/* Lizaffair v13 — About, Contact, Blog and article templates. */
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
function liz13_phero($ey, $h1, $lead, $img, $ctas = '', $pos = 'center') {
	echo '<section class="lp-hero"><div class="lp-hero-bg"><img src="' . esc_url($img) . '" alt="" fetchpriority="high" style="object-position:' . esc_attr($pos) . '"></div><div class="lp-hero-in">'
		. '<nav class="lp-crumb" aria-label="Breadcrumb"><a href="' . esc_url(home_url('/')) . '">Home</a><span>/</span>' . esc_html($ey) . '</nav><h1>' . $h1 . '</h1><p class="lp-lead">' . esc_html($lead) . '</p>'
		. ($ctas ? '<div class="lp-ctas">' . $ctas . '</div>' : '') . '</div></section>';
}
function liz13_cta_band() {
	$a = liz13_arrow();
	echo '<section class="lp-cta"><div class="lp-cta-in lh-glass"><div><p class="lh-ey">READY WHEN YOU ARE</p><h2 class="lh-h2">Book your next visit in under a minute</h2><p>Free times today in Jabi &amp; Gwarinpa. Pay online or at the spa.</p></div>'
		. '<div class="lh-ctas"><a class="lh-btn lh-btn-gold" href="' . esc_url(home_url('/book/')) . '">Book appointment ' . $a . '</a><a class="lh-btn lh-btn-glass" href="tel:+2348072326127">' . liz13_ic('phone') . ' +234 807 232 6127</a></div></div></section>';
}
function liz13_page_open() { get_header(); echo '<main class="lh-page lp-page">'; }
function liz13_page_close() { echo '</main>'; if (function_exists('liz13_footer')) liz13_footer(); echo '</div><!-- .liz-wrap -->'; wp_footer(); echo '</body></html>'; exit; }

/* ---------- ABOUT ---------- */
function liz13_about() {
	$a = liz13_arrow(); $u = 'liz13_u'; $m = 'liz13_m';
	liz13_page_open();
	liz13_phero('About us', 'Where Abuja comes to <em>unwind</em>', 'A premium spa for massage, facials, body treatments and authentic skincare, with two calm branches in Jabi and Gwarinpa.', $u('2026/07/0b7c7ddc-95ce-4623-8f83-e9d007cc1013.jpg'),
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

	<section class="lh lp-pillars"><div class="lh-in">
		<div class="lh-head" data-rv><div><p class="lh-ey">THE LIZAFFAIR WAY</p><h2 class="lh-h2">Three promises in every room</h2></div></div>
		<ol class="lp-steps">
		<?php foreach ([['Trained therapists', 'Every treatment is carried out by a trained therapist who talks you through what they are doing and why.'], ['Safe, private suites', 'Clean, private treatment rooms with robes, towels and disposable undergarments provided for your comfort.'], ['Tailored to you', 'From a thirty-minute manicure to a four-hour ritual, your session is built around you rather than a fixed script.']] as $i => $c)
			echo '<li data-rv style="--d:' . ($i * 90) . 'ms"><span class="lp-step-n">0' . ($i + 1) . '</span><h3>' . esc_html($c[0]) . '</h3><p>' . esc_html($c[1]) . '</p></li>'; ?>
		</ol>
	</div></section>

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
	echo liz13_faq_html(6);
	liz13_cta_band();
	liz13_page_close();
}

/* ---------- CONTACT ---------- */
function liz13_contact() {
	$a = liz13_arrow(); $book = esc_url(home_url('/book/'));
	liz13_page_open();
	liz13_phero('Contact', 'Let’s plan your <em>visit</em>', 'Bookings, gift vouchers, couples or group visits. Call, email or book online and our team takes it from there.', liz13_m('footer-bg.jpg'),
		'<a class="lh-btn lh-btn-gold" href="' . $book . '">Book appointment ' . $a . '</a><a class="lh-btn lh-btn-glass" href="tel:+2348072326127">' . liz13_ic('phone') . ' Call us</a>');
	$rows = [
		['tel:+2348072326127', 'phone', 'Call or text', '+234 807 232 6127'],
		[$book, 'spark', 'Book online', 'See free times today'],
		['mailto:contact@lizaffair.com', 'mail', 'Email', 'contact@lizaffair.com'],
		['', 'clock', 'Opening hours', 'Mon–Sat 9am–9pm<br>Sunday 2pm–9pm'],
	]; ?>
	<section class="lc-panel-wrap"><div class="lc-panel" data-rv>
		<?php foreach ($rows as $r) {
			$t = $r[0] ? 'a' : 'div';
			echo '<' . $t . ' class="lc-row"' . ($r[0] ? ' href="' . esc_url($r[0]) . '"' : '') . '><span class="lc-ic">' . liz13_ic($r[1]) . '</span><span class="lc-t"><small>' . esc_html($r[2]) . '</small><b>' . wp_kses($r[3], ["br" => []]) . '</b></span>' . ($r[0] ? '<span class="lc-go">' . $a . '</span>' : '') . '</' . $t . '>';
		} ?>
	</div></section>

	<section class="lh lp-branches" id="locations"><div class="lh-in">
		<div class="lh-head" data-rv><div><p class="lh-ey">OUR BRANCHES</p><h2 class="lh-h2">Two calm spaces in Abuja</h2></div><p class="lh-p">Same treatments, same therapists’ standards, same prices. Choose the branch closest to you.</p></div>
		<div class="lp-grid2">
		<?php foreach ([['jabi', 'Jabi', '26 Alex Ekwueme Way, Nera Hotel, Jabi, Abuja', 'Utako · Wuse · Mabushi · Kado · Jahi'], ['gwarinpa', 'Gwarinpa', '17, 4th Avenue, Gwarinpa, Abuja', 'Kubwa · Katampe · Dawaki · Life Camp']] as $b) {
			$q = rawurlencode('Lizaffair Beauty Spa ' . $b[2]); ?>
			<article class="lp-branch" data-rv>
				<div class="lp-map"><iframe title="Map of Lizaffair <?php echo esc_attr($b[1]); ?>" src="https://www.google.com/maps?q=<?php echo $q; ?>&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe><span class="lp-map-tag"><?php echo liz13_ic('pin') . esc_html($b[1]); ?></span></div>
				<div class="lp-branch-b">
					<h3><?php echo esc_html($b[2]); ?></h3>
					<p class="lp-near">Close to <?php echo esc_html($b[3]); ?></p>
					<div class="lp-chips"><span>Mon–Sat 9am–9pm</span><span>Sun 2pm–9pm</span></div>
					<div class="lp-ctas"><a class="lh-btn lh-btn-dark" data-branch="<?php echo $b[0]; ?>" href="<?php echo $book; ?>">Book in <?php echo esc_html($b[1]); ?></a><a class="lh-btn lh-btn-line" href="https://www.google.com/maps/dir/?api=1&amp;destination=<?php echo $q; ?>" target="_blank" rel="noopener">Directions</a></div>
				</div>
			</article>
		<?php } ?>
		</div>
	</div></section>

	<section class="lp-form"><div class="lh-in lp-form-in">
		<div class="lp-form-copy" data-rv>
			<p class="lh-ey">SEND A MESSAGE</p>
			<h2 class="lh-h2">Tell us what you need, we’ll handle the rest</h2>
			<p class="lh-p">Help choosing a treatment, planning a couples or group visit, or arranging a gift voucher. Leave a note and a member of the team will come back to you.</p>
			<ul class="lp-ticks"><li>Treatment advice from our therapists</li><li>Couples, group &amp; corporate bookings</li><li>Gift cards for any occasion</li></ul>
			<div class="lp-social">
				<?php foreach ([['https://www.instagram.com/lizaffairbeautyspa/', 'ig', 'Instagram'], ['https://www.tiktok.com/@lizaffairspa', 'tt', 'TikTok'], ['https://web.facebook.com/Lizaffairbeautyspa', 'fb', 'Facebook'], ['https://www.linkedin.com/company/lizaffairspa', 'in', 'LinkedIn']] as $s)
					echo '<a href="' . esc_url($s[0]) . '" target="_blank" rel="noopener" aria-label="' . $s[2] . '">' . (function_exists('liz12_ico') ? liz12_ico($s[1]) : $s[2]) . '</a>'; ?>
			</div>
		</div>
		<div class="lp-form-card" data-rv><?php echo do_shortcode('[wpforms id="283"]'); ?></div>
	</div></section>
	<?php
	liz13_page_close();
}

/* ---------- BLOG ---------- */
function liz13_blog() {
	$a = liz13_arrow();
	$q = new WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 24, 'ignore_sticky_posts' => true]);
	liz13_page_open();
	liz13_phero('Journal', 'Spa notes from <em>Abuja</em>', 'Skin advice, massage guides and self-care ideas from our therapists in Jabi and Gwarinpa.', liz13_u('2026/07/LLLizz-scaled-1.jpg'), '', 'center 30%');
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

/* ---------- SINGLE ARTICLE ---------- */
function liz13_mins($id = null) { return max(2, (int) ceil(str_word_count(wp_strip_all_tags(get_post_field('post_content', $id))) / 220)); }
function liz13_post_body($id) {
	$c = str_replace('>Message us on WhatsApp<', '>Get a recommendation<', apply_filters('the_content', get_the_content()));
	$t = get_post_thumbnail_id($id);
	$f = $t ? pathinfo(get_attached_file($t), PATHINFO_FILENAME) : '';
	// Drop the first in-body figure when it repeats the cover image.
	if ($f && preg_match('#<figure\b.*?</figure>#s', $c, $m, PREG_OFFSET_CAPTURE) && strpos($m[0][0], preg_replace('#-scaled$#', '', $f)) !== false && $m[0][1] < 3000) $c = substr_replace($c, '', $m[0][1], strlen($m[0][0]));
	return $c;
}
function liz13_post() {
	the_post();
	$a = liz13_arrow(); $id = get_the_ID(); $book = esc_url(home_url('/book/'));
	$img = get_the_post_thumbnail_url($id, 'full') ?: liz13_m('ritual.jpg');
	$cat = get_the_category(); $cat = $cat ? $cat[0]->name : 'Spa life';
	liz13_page_open(); ?>
	<div class="la-progress" aria-hidden="true"></div>
	<article class="la">
		<header class="la-hero">
			<div class="la-hero-in">
				<nav class="lp-crumb" aria-label="Breadcrumb"><a href="<?php echo esc_url(home_url('/blog/')); ?>">Journal</a><span>/</span><?php echo esc_html($cat); ?></nav>
				<h1><?php the_title(); ?></h1>
				<div class="la-meta"><span class="la-by"><img src="<?php echo esc_url(liz13_m('founder-2.jpeg')); ?>" alt="" width="36" height="36">Lizaffair team</span><span><?php echo get_the_date('j M Y'); ?></span><span><?php echo liz13_mins($id); ?> min read</span></div>
			</div>
			<figure class="la-cover"><img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr(get_the_title()); ?>" fetchpriority="high"></figure>
		</header>
		<div class="la-wrap">
			<div class="la-body"><?php echo liz13_post_body($id); ?></div>
			<aside class="la-side">
				<div class="la-book">
					<p class="lh-ey">FEEL IT FOR YOURSELF</p>
					<h3>Book a treatment in Jabi or Gwarinpa</h3>
					<p>Free times today. Pay online or at the spa.</p>
					<a class="lh-btn lh-btn-gold" href="<?php echo $book; ?>">Book appointment <?php echo $a; ?></a>
					<a class="lh-btn lh-btn-glass" href="tel:+2348072326127"><?php echo liz13_ic('phone'); ?> +234 807 232 6127</a>
					<small class="la-rate"><b>4.8</b> ★★★★★ from 408 Google reviews</small>
				</div>
			</aside>
		</div>
	</article>
	<?php
	$rel = new WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 3, 'post__not_in' => [$id], 'ignore_sticky_posts' => true]);
	if ($rel->have_posts()) {
		echo '<section class="lh la-rel"><div class="lh-in"><div class="lh-head"><div><p class="lh-ey">KEEP READING</p><h2 class="lh-h2">More from the journal</h2></div><a class="lh-btn lh-btn-line" href="' . esc_url(home_url('/blog/')) . '">All articles</a></div><div class="lp-posts">';
		while ($rel->have_posts()) { $rel->the_post();
			$c = get_the_category(); $c = $c ? $c[0]->name : 'Spa life';
			echo '<a class="lp-post" href="' . esc_url(get_permalink()) . '"><span class="lp-post-img"><img src="' . esc_url(get_the_post_thumbnail_url(null, 'large') ?: liz13_m('ritual.jpg')) . '" alt="' . esc_attr(get_the_title()) . '" loading="lazy"></span><span class="lp-post-b"><small>' . esc_html($c) . ' · ' . liz13_mins() . ' min read</small><b>' . esc_html(get_the_title()) . '</b><span class="lh-link">Read article ' . $a . '</span></span></a>';
		}
		echo '</div></div></section>';
		wp_reset_postdata();
	}
	liz13_cta_band();
	liz13_page_close();
}

/* ---------- ACADEMY (v13.9) ---------- */
function liz13_academy_courses() {
	return [
		'Skin' => [
			['Manual Facial', 4, 300000, ['Introduction to facials', 'Skin types and conditions', 'Skin analysis and consultation', 'Facial massage techniques', 'Step by step facial procedure', 'Facial tools and products', 'Health, safety and hygiene']],
			['Micro-Needling &amp; Microdermabrasion', 3, 300000, ['Introduction to microdermabrasion', 'Skin anatomy and microdermabrasion', 'Equipment and tools', 'Health, safety and contraindications', 'Step by step microdermabrasion procedure', 'Introduction to micro-needling', 'Micro-needling device', 'Health, safety and contraindications', 'Post-treatment skin recovery and aftercare', 'Step by step process for micro-needling', 'Advanced technique on needling and microdermabrasion', 'Advanced needling']],
			['Chemical Peel', 2, 350000, ['Introduction to chemical peel', 'Skin anatomy and physiology', 'Types of peels and chemical agents used', 'Safety, contraindications and client consultation', 'Peel application, pre and post care guidelines']],
			['Facial Electrical Treatments', 2, 200000, ['Introduction to high frequency facials', 'High-frequency treatment and benefits', 'Microcurrent application and techniques', 'Introduction to LED light therapy', 'Health, safety and contraindications', 'Hands-on practice']],
			['Skin Tag Removal', 1, 150000, ['Introduction to skin tags', 'Skin anatomy and skin tags', 'Skin tag removal methods', 'Client consultation', 'Health and safety considerations', 'Aftercare and client management']],
			['Product Knowledge', 2, 200000, ['Introduction to skincare products', 'Understanding skin types and concerns', 'Skincare product ingredients 101', 'Tailoring skincare routines for clients', 'Ingredient safety and contraindications', 'Retailing skincare products']],
		],
		'Brows &amp; Lashes' => [
			['Microblading', 1, 150000, ['Introduction to microblading', 'Skin anatomy and hair growth cycle', 'Materials and tools used in microblading', 'Pigment selection and application techniques', 'Health, safety and sanitation', 'Microblading techniques and practice', 'Client aftercare']],
			['Lash Tech', 2, 200000, ['Introduction to lash extensions', 'Understanding natural lashes', 'Tools and products for lash extensions', 'Health, safety, client consultation and preparation', 'Lash lifting and tinting', 'Lash application and customising for different eye shapes', 'Client aftercare and retention tips']],
		],
		'Body' => [
			['Massage Therapy', 6, 350000, ['Introduction to massage therapy', 'Anatomy and physiology', 'Ethics and professional conduct', 'Massage techniques', 'Swedish massage techniques', 'Deep tissue massage techniques', 'Massage tools and products', 'Client consultation and tailored approaches', 'Step by step procedures', 'Health and safety: body mechanics, client comfort, hygiene']],
			['Waxing', 2, 200000, ['Introduction to waxing', 'Anatomy and physiology of skin and hair', 'Types of wax and wax products', 'Waxing techniques', 'Wax application on different body areas', 'Post-waxing care and aftercare advice', 'Hygiene and sanitation of equipment', 'Health and safety: temperature control, skin protection, allergic reactions', 'Professional ethics and conduct']],
			['Manicure &amp; Pedicure', 2, 150000, ['Introduction to nail care', 'Tools, equipment and product knowledge', 'Sanitation and safety procedures', 'Manicure and pedicure procedures and techniques', 'Specialised treatments', 'Hand and foot massage', 'Nail polish techniques and types']],
		],
		'Specialist' => [
			['Teeth Whitening', 1, 200000, ['Introduction to teeth whitening and anatomy of the teeth', 'Whitening product application and equipment use', 'Client consultation and assessment', 'Post-whitening care and sensitivity management', 'Results management and follow-up treatments', 'Health and safety: oral hygiene, product safety, handling of chemical agents']],
			['Spa Management', 2, 1000000, ['Introduction to spa management and operations', 'Spa business operations and efficiency', 'Leadership, team management and staff training', 'Customer service, client experience and retention', 'Health and safety: regulatory compliance, sanitation protocols']],
		],
	];
}

function liz13_academy() {
	$a = liz13_arrow(); $u = 'liz13_u'; $m = 'liz13_m';
	$courses = liz13_academy_courses();
	liz13_page_open();
	liz13_phero('Academy', 'Train with <em>Lizaffair</em> Beauty Academy', 'Thirteen hands-on courses in skin, brows, lashes, body and spa management, taught on real clients in our Gwarinpa treatment rooms.', $m('why-choose.jpeg'),
		'<a class="lh-btn lh-btn-gold" href="#courses">See all 13 courses ' . $a . '</a><a class="lh-btn lh-btn-glass" href="#enquire">Enquire</a>', 'center 25%');
	?>
	<section class="lp-nums"><div class="lh-in lp-nums-in">
		<?php foreach ([['13', 'Courses across skin, body and business'], ['1–6', 'Weeks per course, full-time and hands-on'], ['4', 'Study tracks: skin, lashes &amp; brows, body, specialist'], ['Real', 'Clients, real skin, supervised in our rooms']] as $n) echo '<div data-rv><b>' . $n[0] . '</b><span>' . $n[1] . '</span></div>'; ?>
	</div></section>

	<section class="lh lh-about"><div class="lh-in lh-about-in">
		<div class="lh-about-media" data-rv>
			<img class="lh-ab1" src="<?php echo esc_url($u('2026/07/0b7c7ddc-95ce-4623-8f83-e9d007cc1013.jpg')); ?>" alt="Hands-on treatment training at Lizaffair Beauty Academy, Abuja" loading="lazy" width="1440" height="960">
			<img class="lh-ab2" src="<?php echo esc_url($m('founder-2.jpeg')); ?>" alt="Alice Okefe, founder of the Lizaffair Beauty Academy" loading="lazy" width="1000" height="1465">
		</div>
		<div class="lh-about-copy" data-rv>
			<p class="lh-ey">TRAINING · ABUJA</p>
			<h2 class="lh-h2">Learn the craft from a working spa</h2>
			<p class="lh-p">Founded by Alice Okefe, the Lizaffair Beauty Academy trains aspiring and practising estheticians through practical, hands-on education, not only in technique but in how to build a beauty business that lasts.</p>
			<p class="lh-p">You are taught by the same team who see clients in our treatment rooms every day, so what you learn is what actually works on real skin.</p>
			<div class="lh-ctas"><a class="lh-btn lh-btn-dark" href="#courses">Browse courses <?php echo $a; ?></a><a class="lh-link" href="<?php echo esc_url(home_url('/alice-okefe/')); ?>">Meet Alice <?php echo $a; ?></a></div>
		</div>
	</div></section>

	<section class="lh lp-pillars ac-teach"><div class="lh-in">
		<div class="lh-head" data-rv><div><p class="lh-ey">WHAT WE TEACH</p><h2 class="lh-h2">More than technique</h2></div><p class="lh-p">Most training teaches the treatment and stops there. Ours covers everything around it, because skill alone does not build a practice.</p></div>
		<ol class="lp-steps ac-steps">
		<?php foreach ([['Technical competence', 'Hands-on training in treatment technique, on real skin under supervision rather than from a screen.'], ['Consultation skills', 'How to analyse skin, ask the right questions and recommend honestly, including when to decline.'], ['Treatment protocols', 'A safe, repeatable protocol for each treatment, and what to do when a client does not respond as expected.'], ['Business systems', 'Pricing, booking, records and the operational basics that separate a business from a hobby.'], ['Customer retention', 'Why clients return, what makes them leave, and how to build a book that sustains you.'], ['Operational excellence', 'Hygiene, standards, staff review and the daily discipline that protects a reputation.']] as $i => $c)
			echo '<li data-rv style="--d:' . ($i % 3 * 90) . 'ms"><span class="lp-step-n">0' . ($i + 1) . '</span><h3>' . esc_html($c[0]) . '</h3><p>' . esc_html($c[1]) . '</p></li>'; ?>
		</ol>
	</div></section>

	<section class="lh lh-founder ac-real"><div class="lh-in lh-founder-in">
		<div class="lh-founder-media" data-rv>
			<img src="<?php echo esc_url($u('2026/07/ritual-facial.jpg')); ?>" alt="Facial training in progress at Lizaffair Beauty Academy" loading="lazy" width="1200" height="800">
			<div class="lh-founder-tag lh-glass"><b>Gwarinpa campus</b><span>17, 4th Avenue, Gwarinpa</span></div>
		</div>
		<div data-rv>
			<p class="lh-ey">HOW YOU LEARN</p>
			<h2 class="lh-h2">On real skin, not a mannequin</h2>
			<p class="lh-p">Every course runs in our Gwarinpa treatment rooms, in small groups. Each module starts with theory, then your hands are on the work: supervised, corrected and repeated until the technique holds.</p>
			<ul class="lp-ticks"><li>Small groups, so every student gets corrected</li><li>Taught by working therapists, not lecturers</li><li>Theory first, then supervised practice on clients</li></ul>
		</div>
	</div></section>

	<section class="lh ac-courses" id="courses"><div class="lh-in">
		<div class="lh-head" data-rv><div><p class="lh-ey">COURSES &amp; TUITION</p><h2 class="lh-h2">Thirteen courses, one to six weeks</h2></div><p class="lh-p">All taught at our Gwarinpa branch, hands-on and in small groups. Tap a course to see every module.</p></div>
		<div class="ac-filter" role="tablist" data-rv><button class="on" data-f="all">All courses</button><?php foreach (array_keys($courses) as $g) echo '<button data-f="' . esc_attr(sanitize_title($g)) . '">' . $g . '</button>'; ?></div>
		<div class="ac-grid">
		<?php $k = 0; foreach ($courses as $g => $list) foreach ($list as $c) { $n = count($c[3]); ?>
			<article class="ac-card" data-g="<?php echo esc_attr(sanitize_title($g)); ?>" data-rv style="--d:<?php echo ($k++ % 3) * 70; ?>ms">
				<div class="ac-card-top"><span class="ac-tag"><?php echo $g; ?></span><span class="ac-fee">₦<?php echo number_format($c[2]); ?></span></div>
				<h3><?php echo $c[0]; ?></h3>
				<p class="ac-meta"><span><?php echo $c[1]; ?> week<?php echo $c[1] > 1 ? 's' : ''; ?></span><span><?php echo $n; ?> modules</span><span>Gwarinpa</span></p>
				<details><summary>What you will learn</summary><ol><?php foreach ($c[3] as $mod) echo '<li>' . esc_html($mod) . '</li>'; ?></ol></details>
				<a class="ac-cta" href="#enquire" data-course="<?php echo esc_attr(wp_strip_all_tags(html_entity_decode($c[0]))); ?>">Enquire about this course <?php echo $a; ?></a>
			</article>
		<?php } ?>
		</div>
	</div></section>

	<section class="lh ac-join"><div class="lh-in">
		<div class="lh-head" data-rv><div><p class="lh-ey">HOW TO JOIN</p><h2 class="lh-h2">From enquiry to your first class</h2></div></div>
		<ol class="lp-steps">
		<?php foreach ([['Send an enquiry', 'Tell us which course you are interested in, or ask us to recommend one for where you are now.'], ['Choose your intake', 'We call you back with the next start dates, group size and what to bring on day one.'], ['Train in Gwarinpa', 'Learn the theory, then practise on real clients under supervision until the technique holds.']] as $i => $c)
			echo '<li data-rv style="--d:' . ($i * 90) . 'ms"><span class="lp-step-n">0' . ($i + 1) . '</span><h3>' . esc_html($c[0]) . '</h3><p>' . esc_html($c[1]) . '</p></li>'; ?>
		</ol>
	</div></section>

	<section class="ac-gal" aria-label="Academy training rooms">
		<?php foreach ([['2026/08/lizaffair-svc-massage.jpg', 'Massage therapy training at Lizaffair Beauty Academy'], ['2026/07/LIZAFFAIR-SPA-IN-ABUJA-2-scaled.jpeg', 'Skincare training at Lizaffair Beauty Academy'], ['2026/07/Lizaffair-Beauty-Spa-Abuja-Body-Scrub.jpg', 'Body treatment training at Lizaffair Beauty Academy']] as $i) echo '<img src="' . esc_url($u($i[0])) . '" alt="' . esc_attr($i[1]) . '" loading="lazy" width="1200" height="800">'; ?>
	</section>

	<section class="lp-form" id="enquire"><div class="lh-in lp-form-in">
		<div class="lp-form-copy" data-rv>
			<p class="lh-ey">ENQUIRE ABOUT TRAINING</p>
			<h2 class="lh-h2">Start your beauty career with us</h2>
			<p class="lh-p">Leave your details and the course you are interested in. Our academy team will call you back with start dates and everything you need to know.</p>
			<ul class="lp-ticks"><li>Next intake dates and group sizes</li><li>Help choosing the right course</li><li>Visit the Gwarinpa training rooms</li></ul>
			<div class="lh-ctas"><a class="lh-btn lh-btn-glass" href="tel:+2348072326127"><?php echo liz13_ic('phone'); ?> 0807 232 6127</a></div>
		</div>
		<div class="lp-form-card" data-rv><?php echo do_shortcode('[wpforms id="283"]'); ?></div>
	</div></section>
	<script>(function(){var f=document.querySelector('.ac-filter');if(!f)return;f.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;f.querySelectorAll('button').forEach(function(x){x.classList.toggle('on',x===b)});var v=b.getAttribute('data-f');document.querySelectorAll('.ac-card').forEach(function(c){c.hidden=v!=='all'&&c.getAttribute('data-g')!==v})});document.addEventListener('click',function(e){var a=e.target.closest('.ac-cta');if(!a)return;var t=document.querySelector('#enquire textarea');if(t&&!t.value)t.value='I would like to know more about the '+a.getAttribute('data-course')+' course.'});})();</script>
	<?php
	liz13_page_close();
}

/* ---------- SKIN for Elementor-built pages (Services, Academy, Gift cards, Locations) ---------- */
add_action('template_redirect', function () {
	if (!function_exists('liz13_on') || !liz13_on() || isset($_GET['legacy']) || is_admin()) return;
	$a = liz13_arrow(); $book = '<a class="lh-btn lh-btn-gold" href="' . esc_url(home_url('/book/')) . '">Book appointment ' . $a . '</a>';
	$call = '<a class="lh-btn lh-btn-glass" href="tel:+2348072326127">' . liz13_ic('phone') . ' Call us</a>';
	$map = [
		'services' => ['Services', 'Treatments &amp; <em>prices</em>', 'Massages, facials, peels, waxing, nails, brows and spa packages, with every 2026 price in one place.', liz13_u('2026/07/ritual-facial.jpg'), $book . '<a class="lh-btn lh-btn-glass" href="#packages">Spa packages</a>', '60% 40%'],
		'academy' => ['Academy', 'Train with <em>Lizaffair</em> Beauty Academy', 'Hands-on courses in facials, peels, lashes, brows, massage and spa management, taught on real clients in our Gwarinpa treatment rooms.', liz13_m('why-choose.jpeg'), '<a class="lh-btn lh-btn-gold" href="#courses">See all courses ' . $a . '</a><a class="lh-btn lh-btn-glass" href="' . esc_url(home_url('/contact/')) . '">Enquire</a>', 'center 25%'],
		'gift-cards' => ['Gift cards', 'Give the gift of <em>calm</em>', 'Spa gift cards for birthdays, anniversaries and Christmas, redeemable at both Jabi and Gwarinpa branches.', liz13_u('2026/07/LLLizz-scaled-1.jpg'), $book . $call, 'center 30%'],
		'locations' => ['Locations', 'Two calm spaces in <em>Abuja</em>', 'Visit us in Jabi or Gwarinpa, open seven days a week. Same treatments, same standards, same prices.', liz13_m('footer-bg.jpg'), $book . $call, 'center'],
	];
	foreach ($map as $slug => $h) {
		if (!is_page($slug)) continue;
		ob_start(); liz13_phero($h[0], $h[1], $h[2], $h[3], $h[4], $h[5]); $hero = ob_get_clean();
		add_filter('body_class', function ($c) { $c[] = 'lp-skin'; return $c; });
		ob_start(function ($html) use ($hero) { $i = strpos($html, '<div data-elementor-type="wp-page"'); return $i === false ? $html : substr_replace($html, $hero, $i, 0); });
		break;
	}
}, 2);

/* Route: run before the old blog/Elementor renderers. */
add_action('template_redirect', function () {
	if (!function_exists('liz13_on') || !liz13_on() || isset($_GET['legacy']) || is_admin()) return;
	if (is_page('about')) liz13_about();
	elseif (is_page('contact')) liz13_contact();
	elseif (is_page('academy')) liz13_academy();
	elseif (is_page('blog')) liz13_blog();
	elseif (is_singular('post')) liz13_post();
	elseif (is_404()) liz13_404();
}, 1);

/* v13.8: staff/admin who book for themselves see their confirmation on My Account. */
add_filter('do_shortcode_tag', function ($out, $tag) {
	if ($tag !== 'liz_dashboard' || empty($_GET['booked']) || !is_user_logged_in() || !function_exists('lizb_can') || !lizb_can()) return $out;
	$ref = sanitize_text_field(wp_unslash($_GET['booked']));
	$ids = function_exists('lizb_q') ? lizb_q(['_ref' => $ref]) : [];
	if (!$ids) return $out;
	$b = lizb_booking($ids[0]);
	if ((int) $b['user'] !== get_current_user_id() && !current_user_can('manage_options')) return $out;
	$svc = implode(' + ', array_map(fn($s) => $s['name'], (array) $b['services']));
	$card = '<div class="lz-staffbk"><p class="k">Booking confirmed</p><h2>' . esc_html($svc) . '</h2><p>' . esc_html(lizb_fmt_when($b)) . '</p><p>Ref <b>' . esc_html($b['ref']) . '</b> · ' . esc_html(lizb_naira($b['total'])) . ' · ' . ($b['pay_method'] === 'spa' ? 'Pay at the spa' : 'Awaiting online payment') . '</p><p>You are signed in with a staff account, so this booking is managed from the staff portal.</p></div>';
	return $card . $out;
}, 10, 2);

/* Slider test page: https://lizaffair.com/?slidertest=1
   Three before/after builds side by side on a bare page (no theme scripts), each with a live readout
   of what the phone sent, so the right one can be picked on a real iPhone. */
add_action('template_redirect', function () {
	if (empty($_GET['slidertest'])) return;
	do_action('litespeed_control_set_nocache');
	nocache_headers();
	header('X-Robots-Tag: noindex');
	$img = content_url('uploads/lizaffair-tr/');
	$a = esc_url($img . 'tr4-after.webp'); $b = esc_url($img . 'tr4-before.webp');
	$ico = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m9 7-5 5 5 5M15 7l5 5-5 5"/></svg>';
	$inner = '<img src="' . $a . '" alt=""><img class="b" src="' . $b . '" alt=""><span class="lzCmp-h"></span><button type="button" class="lzCmp-k">' . $ico . '</button><span class="lzCmp-t l">BEFORE</span><span class="lzCmp-t r">AFTER</span>';
	?><!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Slider test</title>
<link rel="stylesheet" href="<?php echo esc_url(LIZB_URL . 'assets/v12-site.css?t=' . time()); ?>">
<link rel="stylesheet" href="<?php echo esc_url(LIZB_URL . 'assets/v13.css?t=' . time()); ?>">
<style>
body{margin:0;background:#f6f1e8;font:15px/1.5 -apple-system,system-ui,sans-serif;color:#1d1812}
.st{padding:22px 0 30px;border-bottom:1px solid #e4dccd}.st h2{margin:0 20px 4px;font-size:22px}.st p{margin:0 20px 12px;color:#6b5f50}
.st-row{display:grid;grid-auto-flow:column;grid-auto-columns:78%;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory;padding:0 20px;scrollbar-width:none;overscroll-behavior-x:contain}
.st-row>*{scroll-snap-align:center}.st-dbg{margin:10px 20px 0;font:12px/1.4 ui-monospace,monospace;color:#8a7a64;min-height:34px}
.zz{position:relative;aspect-ratio:420/461;border-radius:20px;overflow:hidden;touch-action:pan-y;user-select:none;-webkit-user-select:none;--p:50%;background:#ddd}
.zz img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;pointer-events:none}.zz .b{clip-path:inset(0 calc(100% - var(--p)) 0 0)}
.zz .lzCmp-h{position:absolute;top:0;bottom:0;left:var(--p);width:2px;margin-left:-1px;background:#fff;pointer-events:none}
.zz .lzCmp-k{position:absolute;top:50%;left:var(--p);width:48px;height:48px;margin:-24px 0 0 -24px;border-radius:50%;border:0;display:grid;place-items:center;background:rgba(255,255,255,.92);pointer-events:none}
.zz .lzCmp-t{position:absolute;bottom:14px;padding:7px 12px;border-radius:10px;font:700 11px/1 sans-serif;letter-spacing:.14em;background:rgba(255,255,255,.88);pointer-events:none}.zz .l{left:14px}.zz .r{right:14px}
.zz input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;z-index:4;-webkit-appearance:none;appearance:none}
.cc{cursor:ew-resize}
</style></head><body>
<div class="st"><h2>A. Native slider (zagsbeauty build)</h2><p>Touch the photo and drag.</p><div class="st-row"><?php for ($i = 0; $i < 2; $i++) echo '<div class="zz" data-t>' . $inner . '<input type="range" min="0" max="100" value="50" aria-label="Compare"></div>'; ?></div><div class="st-dbg" id="dA">–</div></div>
<div class="st"><h2>B. Fast slider (live on homepage now)</h2><p>Line moves 2.5 to 5 times your finger.</p><div class="st-row lzTr-track" style="overflow-x:hidden"><?php for ($i = 0; $i < 2; $i++) echo '<div class="lzCmp" data-t style="--p:50%">' . $inner . '</div>'; ?></div><div class="st-dbg" id="dB">–</div></div>
<div class="st"><h2>C. Follow-finger slider</h2><p>The line stays exactly under your finger.</p><div class="st-row"><?php for ($i = 0; $i < 2; $i++) echo '<div class="zz cc" data-t>' . $inner . '</div>'; ?></div><div class="st-dbg" id="dC">–</div></div>
<p style="padding:16px 20px;color:#6b5f50">Tell me which letter feels right (A, B or C). If none do, send a screenshot of this page after dragging: the grey lines show what your phone sent.</p>
<script>
document.querySelectorAll('.zz input').forEach(function(r){var c=r.parentNode;r.addEventListener('input',function(){c.style.setProperty('--p',r.value+'%')})});
document.querySelectorAll('.cc').forEach(function(el){var on=0,ax='',sx=0,sy=0;
 function to(x){var b=el.getBoundingClientRect();el.style.setProperty('--p',Math.max(0,Math.min(100,(x-b.left)/b.width*100))+'%')}
 el.addEventListener('touchstart',function(e){on=1;ax='';sx=e.touches[0].clientX;sy=e.touches[0].clientY;to(sx)},{passive:true});
 el.addEventListener('touchmove',function(e){if(!on)return;var t=e.touches[0],dx=t.clientX-sx,dy=t.clientY-sy;if(!ax){if(Math.abs(dx)<4&&Math.abs(dy)<4)return;ax=Math.abs(dx)>=Math.abs(dy)*.7?'x':'y'}if(ax==='y'){on=0;return}if(e.cancelable)e.preventDefault();to(t.clientX)},{passive:false});
 el.addEventListener('touchend',function(){on=0},{passive:true});});
[['dA','.zz:not(.cc)'],['dB','.lzCmp'],['dC','.cc']].forEach(function(x){var out=document.getElementById(x[0]);document.querySelectorAll(x[1]).forEach(function(el){var n=0,c=0,x0=0,x1=0,t0=0,can=0;
 function line(){var k=el.querySelector('.lzCmp-k').getBoundingClientRect(),r=el.getBoundingClientRect();return Math.round((k.left+k.width/2-r.left)/r.width*100)}
 el.addEventListener('touchstart',function(e){n=0;c=0;can=0;x0=x1=e.touches[0].clientX;t0=performance.now();el._l0=line()},{passive:true,capture:true});
 el.addEventListener('touchmove',function(e){n++;if(e.cancelable)c++;x1=e.touches[0].clientX},{passive:true,capture:true});
 el.addEventListener('touchcancel',function(){can=1},{passive:true,capture:true});
 function show(){setTimeout(function(){out.textContent='finger moved '+Math.round(x1-x0)+'px in '+Math.round(performance.now()-t0)+'ms · moves '+n+' (cancelable '+c+')'+(can?' · CANCELLED by phone':'')+' · line '+el._l0+'% → '+line()+'%'},260)}
 el.addEventListener('touchend',show,{passive:true,capture:true});el.addEventListener('touchcancel',show,{passive:true,capture:true});});});
</script>
<script src="<?php echo esc_url(LIZB_URL . 'assets/v12-tr.js?t=' . time()); ?>"></script>
</body></html><?php
	exit;
}, 0);

/* ---------- 404 ---------- */
function liz13_404() {
	$a = liz13_arrow();
	liz13_page_open();
	liz13_phero('Page not found', 'This page has <em>moved on</em>', 'The link may be old or mistyped. Everything you came for is one tap away.', liz13_m('ritual.jpg'),
		'<a class="lh-btn lh-btn-gold" href="' . esc_url(home_url('/book/')) . '">Book appointment ' . $a . '</a><a class="lh-btn lh-btn-glass" href="' . esc_url(home_url('/services/')) . '">Treatments &amp; prices</a>');
	$links = ['Massage' => '/massage-in-abuja/', 'Facials' => '/facial-in-abuja/', 'Acne treatment' => '/acne-treatment-in-abuja/', 'Spa packages' => '/spa-packages-in-abuja/', 'Gift cards' => '/gift-cards/', 'Locations' => '/locations/', 'Academy' => '/academy/', 'Contact' => '/contact/', 'Blog' => '/blog/'];
	echo '<section class="lp-404"><div class="lp-404-in"><p class="lh-ey">POPULAR PAGES</p><h2 class="lh-h2">Where would you like to go?</h2><div class="lp-404-links">';
	foreach ($links as $t => $u) echo '<a href="' . esc_url(home_url($u)) . '">' . esc_html($t) . '</a>';
	echo '</div></div></section>';
	liz13_cta_band();
	liz13_page_close();
}

/* Legacy Elementor banners on these pages are hidden behind the new hero; keep their titles out of the h1 outline */
add_filter('elementor/frontend/the_content', function ($c) {
	if (!is_page(['services', 'locations', 'gift-cards'])) return $c;
	return preg_replace('#<h1 class="(svcBannerTitle|gfBannerTitle)"([^>]*)>(.*?)</h1>#s', '<p class="$1"$2>$3</p>', $c);
});
