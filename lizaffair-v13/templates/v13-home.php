<?php
/* Lizaffair v13 homepage — conversion-first, mobile-first */
if (!defined('ABSPATH')) exit;
get_header();
$book = esc_url(home_url('/book/'));
$wa = 'https://wa.me/2348072326127?text=' . rawurlencode('Hi Lizaffair, I would like to book an appointment.');
$i = function ($n) { return liz12_ico($n); };
$min = [];
if (function_exists('lizb_services')) foreach (lizb_services() as $x) if (!empty($x['price']) && (!isset($min[$x['cat']]) || $x['price'] < $min[$x['cat']])) $min[$x['cat']] = (int) $x['price'];
$pr = function ($cat, $fb) use ($min) { return number_format(isset($min[$cat]) ? $min[$cat] : $fb); };
$svcs = [
	['Massages', 'Deep tissue, hot stone & signature', $pr('massages', 20000), 'svc-massage.jpg', '/massage-in-abuja/', 'Massage'],
	['Facials', 'Hydra, glow & deep-cleanse', $pr('facials', 10000), 'svc-facial.jpg', '/facial-in-abuja/', 'Facial'],
	['Spa packages', 'Silver, Gold & Platinum days', number_format(75000), 'spa-packages.jpg', '/spa-packages-in-abuja/', 'Package'],
	['Chemical peels', 'Acne, dark spots & glow', $pr('peels', 120000), 'menu-facial.jpg', '/chemical-peel-in-abuja/', 'Peel'],
	['Pedicure & manicure', 'Spa nails, gel & deluxe', $pr('nails', 3000), 'svc-pedicure.jpg', '/nail-salon-in-abuja/', 'Pedicure'],
	['Brows & lashes', 'Lamination, tint & extensions', $pr('brows', 4900), 'brows.jpg', '/lashes-and-brows-in-abuja/', 'Brow'],
	['Waxing', 'Smooth, gentle & precise', $pr('waxing', 5000), 'waxing.jpg', '/waxing-in-abuja/', 'Wax'],
	['IV therapy', 'Wellness drips & glow boosters', $pr('iv', 70000), 'poster-glow.jpeg', '/iv-drip-in-abuja/', 'IV'],
];
$more = [['Body scrubs & Hammam', $pr('scrubs', 50000), '/body-scrubs-in-abuja/'], ['Lip blush', $pr('lipblush', 45000), '/lip-blush-in-abuja/'], ['Teeth whitening', $pr('teeth', 40000), '/teeth-whitening-in-abuja/'], ['Botox & fillers', $pr('injectables', 270000), '/botox-and-fillers-in-abuja/'], ['Body sculpting', $pr('sculpting', 40000), '/body-contouring-in-abuja/']];
$why = ['Certified therapists' => 'Trained, professional hands for every treatment.', 'Premium products' => 'Trusted skincare lines, chosen for your skin.', 'Private suites' => 'Quiet rooms designed for total switch-off.', 'Flexible booking' => 'Book online in a minute, up to a month ahead.', 'Gift cards' => 'Share the experience with someone you love.', 'Couples packages' => 'Side-by-side massage and spa days for two.'];
$check = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.2 4.2L19 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$star = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4-4.7-4.4 6.4-.8z" fill="currentColor"/></svg>';
$stars = str_repeat($star, 5);
$arrow = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>
<main id="lh" class="lh-page">

<!-- HERO -->
<section class="lh-hero" aria-labelledby="lhH1">
	<picture class="lh-hero-bg">
		<source media="(max-width:767px)" srcset="<?php echo esc_url(liz13_u('2026/07/LIZAFFAIR-SPA-IN-ABUJA-2-1024x572.jpeg')); ?>">
		<img src="<?php echo esc_url(liz13_u('2026/07/LIZAFFAIR-SPA-IN-ABUJA-2-scaled.jpeg')); ?>" alt="Client relaxing after a facial at Lizaffair Beauty Spa, Abuja" width="1440" height="804" fetchpriority="high">
	</picture>
	<div class="lh-hero-in">
		<div class="lh-hero-copy">
			<a class="lh-rating lh-glass" href="#lhReviews"><span class="lh-stars"><?php echo $stars; ?></span><b>4.8</b><span>408 Google reviews</span></a>
			<h1 id="lhH1">Abuja’s luxury spa for <em>massage, facials</em> &amp; glowing skin</h1>
			<p class="lh-lead">Unwind in a private suite in Jabi or Gwarinpa. Expert therapists, premium products and results you can see after one visit.</p>
			<div class="lh-ctas">
				<a class="lh-btn lh-btn-gold" href="<?php echo $book; ?>">Book appointment <?php echo $arrow; ?></a>
				<a class="lh-btn lh-btn-glass" href="<?php echo esc_url($wa); ?>" target="_blank" rel="noopener"><?php echo $i('wa'); ?> WhatsApp us</a>
			</div>
			<div class="lh-proof"><span class="lh-faces"><img src="<?php echo esc_url(liz13_u('lizaffair-ig/DghPE4sIsa8.jpg')); ?>" alt="" width="40" height="40"><img src="<?php echo esc_url(liz13_u('lizaffair-ig/DgS3IQqAbwz.jpg')); ?>" alt="" width="40" height="40"><img src="<?php echo esc_url(liz13_u('lizaffair-ig/DPteNZDiCVT.jpg')); ?>" alt="" width="40" height="40"></span><span><b>9 in 10 guests</b> rebook within 60 days</span></div>
		</div>
		<aside class="lh-hero-cards" aria-label="Opening hours">
			<div class="lh-glass lh-hc"><span class="lh-dot"></span><div><b>Open today</b><span>Mon–Sat 9am–9pm · Sun 2pm–9pm</span></div></div>
			<div class="lh-glass lh-hc"><?php echo $i('ig'); ?><div><b>18.7K followers</b><span>See real results on Instagram</span></div></div>
		</aside>
	</div>
</section>

<!-- QUICK BOOK -->
<section class="lh-qb-wrap" aria-label="Quick booking">
	<form class="lh-qb lh-glass-light" data-qb>
		<div class="lh-qb-t"><b>Book in 60 seconds</b><span>Pick a treatment and branch, then choose a free time.</span></div>
		<label class="lh-qb-f"><span>Treatment</span><select name="q" aria-label="Treatment">
			<?php foreach ($svcs as $s) echo '<option value="' . esc_attr($s[5]) . '">' . esc_html($s[0]) . '</option>'; ?>
		</select></label>
		<div class="lh-qb-f lh-qb-br" role="radiogroup" aria-label="Branch"><span>Branch</span><div><label><input type="radio" name="b" value="jabi" checked><i>Jabi</i></label><label><input type="radio" name="b" value="gwarinpa"><i>Gwarinpa</i></label></div></div>
		<button class="lh-btn lh-btn-dark" type="submit">See free times <?php echo $arrow; ?></button>
	</form>
</section>

<!-- TRUST STRIP -->
<section class="lh-trust" aria-label="Why guests choose us">
	<div class="lh-trust-track">
		<?php foreach (['Certified therapists', 'Premium products', 'Private suites', 'Jabi & Gwarinpa', 'Open 7 days', 'Gift cards'] as $t) echo '<span>' . $check . esc_html($t) . '</span>'; ?>
		<?php foreach (['Certified therapists', 'Premium products', 'Private suites', 'Jabi & Gwarinpa', 'Open 7 days', 'Gift cards'] as $t) echo '<span aria-hidden="true">' . $check . esc_html($t) . '</span>'; ?>
	</div>
</section>

<!-- TREATMENTS -->
<section class="lh lh-svc" id="treatments" aria-labelledby="lhSvcH">
	<div class="lh-in">
		<div class="lh-head" data-rv>
			<div><p class="lh-ey">TREATMENTS &amp; PRICES</p><h2 id="lhSvcH" class="lh-h2">Treatments Abuja books again and again</h2></div>
			<p class="lh-p">Transparent prices, private suites and therapists who listen. Tap a treatment to see the full menu, or book straight away.</p>
		</div>
		<div class="lh-svc-grid">
			<?php foreach ($svcs as $n => $s) : ?>
			<a class="lh-card" href="<?php echo esc_url(home_url($s[4])); ?>" data-rv style="--d:<?php echo ($n % 4) * 70; ?>ms">
				<img src="<?php echo esc_url(liz13_m($s[3])); ?>" alt="<?php echo esc_attr($s[0] . ' at Lizaffair Beauty Spa Abuja'); ?>" loading="lazy" decoding="async" width="400" height="500">
				<span class="lh-card-price lh-glass">from ₦<?php echo $s[2]; ?></span>
				<span class="lh-card-b"><b><?php echo esc_html($s[0]); ?></b><small><?php echo esc_html($s[1]); ?></small></span>
				<span class="lh-card-go"><?php echo $arrow; ?></span>
			</a>
			<?php endforeach; ?>
		</div>
		<div class="lh-more" data-rv>
			<?php foreach ($more as $m) echo '<a href="' . esc_url(home_url($m[2])) . '">' . esc_html($m[0]) . ($m[1] ? ' <span>from ₦' . $m[1] . '</span>' : '') . '</a>'; ?>
			<a class="lh-more-all" href="<?php echo esc_url(home_url('/services/')); ?>">Full menu <?php echo $arrow; ?></a>
		</div>
	</div>
</section>

<!-- ABOUT / WHY -->
<section class="lh lh-about" id="about" aria-labelledby="lhAbH">
	<div class="lh-in lh-about-in">
		<div class="lh-about-media" data-rv>
			<img class="lh-ab1" src="<?php echo esc_url(liz13_u('2026/07/LLLizz-scaled-1.jpg')); ?>" alt="Glowing skin after a Lizaffair facial" loading="lazy" width="1200" height="800">
			<img class="lh-ab2" src="<?php echo esc_url(liz13_u('2026/07/0b7c7ddc-95ce-4623-8f83-e9d007cc1013.jpg')); ?>" alt="Guest relaxing in a private suite at Lizaffair" loading="lazy" width="880" height="1024">
			<div class="lh-ab-badge lh-glass-light"><b>4.8</b><span class="lh-stars"><?php echo $stars; ?></span><small>408 Google reviews</small></div>
		</div>
		<div class="lh-about-copy" data-rv>
			<p class="lh-ey">WHERE ABUJA COMES TO EXHALE</p>
			<h2 id="lhAbH" class="lh-h2">A sanctuary of stillness in the heart of the capital</h2>
			<p class="lh-p">Lizaffair is the spa Abuja trusts for signature massages, advanced facials, IV therapy and flawless finishing. Every visit is tailored, unhurried and quietly luxurious. Walk in tense. Float out glowing.</p>
			<ul class="lh-checks">
				<?php foreach ($why as $k => $v) echo '<li><span>' . $check . '</span><div><b>' . esc_html($k) . '</b><small>' . esc_html($v) . '</small></div></li>'; ?>
			</ul>
			<div class="lh-ctas"><a class="lh-btn lh-btn-dark" href="<?php echo $book; ?>">Book your visit <?php echo $arrow; ?></a><a class="lh-link" href="<?php echo esc_url(home_url('/about/')); ?>">Our story</a></div>
		</div>
	</div>
</section>

<!-- RITUAL -->
<section class="lh-ritual" style="--bg:url(<?php echo esc_url(liz13_m('ritual.jpg')); ?>)" aria-labelledby="lhRiH">
	<div class="lh-in">
		<div class="lh-ritual-card lh-glass" data-rv>
			<p class="lh-ey">THE LIZAFFAIR RITUAL</p>
			<h2 id="lhRiH" class="lh-h2">Every visit begins with stillness</h2>
			<p>Warm towels, soft light and skilled hands guide you from the noise of the city into a slower rhythm, one treatment at a time. We pace every session with quiet awareness, leaving skin renewed and shoulders lower than when you arrived.</p>
			<div class="lh-ritual-tags"><span>Medspa</span><span>Facials</span><span>Transformation</span></div>
		</div>
	</div>
</section>

<!-- WELLNESS INDEX -->
<section class="lh lh-stats" aria-labelledby="lhStH">
	<div class="lh-in">
		<div class="lh-head" data-rv>
			<div><p class="lh-ey">THE LIZAFFAIR WELLNESS INDEX · ABUJA 2026</p><h2 id="lhStH" class="lh-h2">What Abuja told us about self-care</h2></div>
			<p class="lh-p">We surveyed over 1,200 spa clients and residents from Maitama and Wuse 2 to Gwarinpa. The findings shape every treatment on our menu.</p>
		</div>
		<div class="lh-stat-grid">
			<?php foreach ([['82', '%', 'of Abuja professionals carry weekly neck and shoulder tension.'], ['68', '%', 'of first-time guests book to manage work stress.'], ['9', ' in 10', 'Lizaffair guests rebook within 60 days.'], ['2.4', '×', 'growth in facial and Hammam bookings this year.']] as $n => $st) : ?>
			<div class="lh-stat" data-rv style="--d:<?php echo $n * 80; ?>ms"><b><span data-count="<?php echo $st[0]; ?>"><?php echo $st[0]; ?></span><?php echo $st[1]; ?></b><p><?php echo esc_html($st[2]); ?></p></div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- TRANSFORMATIONS + INSTAGRAM -->
<?php echo liz12_tr(); ?>

<!-- FOUNDER -->
<section class="lh lh-founder" aria-labelledby="lhFoH">
	<div class="lh-in lh-founder-in">
		<div class="lh-founder-media" data-rv>
			<img src="<?php echo esc_url(liz13_m('founder-1.jpeg')); ?>" alt="Alice Okefe, founder of Lizaffair Beauty Spa, treating a client" loading="lazy" width="1000" height="1366">
			<div class="lh-founder-tag lh-glass"><b>Alice Okefe</b><span>Founder &amp; CEO</span></div>
		</div>
		<div data-rv>
			<p class="lh-ey">MEET OUR FOUNDER</p>
			<h2 id="lhFoH" class="lh-h2">Self-care in Abuja should feel personal, unhurried and world-class</h2>
			<p class="lh-p">Alice Okefe has dedicated her professional life to helping clients feel rested, smooth and quietly radiant. Under her care Lizaffair has grown into the capital’s trusted address for massage, facials and body wellness, pairing trusted aesthetic technology with warm, human hands.</p>
			<blockquote class="lh-quote">“Expect VIP treatment on every visit, whatever you come to resolve.”</blockquote>
			<a class="lh-link" href="<?php echo esc_url(home_url('/alice-okefe/')); ?>">Read Alice’s story <?php echo $arrow; ?></a>
		</div>
	</div>
</section>

<!-- REVIEWS -->
<section class="lh lh-reviews" id="lhReviews" aria-labelledby="lhRvH">
	<div class="lh-in">
		<div class="lh-head lh-head-c" data-rv>
			<p class="lh-ey">REVIEWS</p>
			<h2 id="lhRvH" class="lh-h2">Rated 4.8 by 408 guests on Google</h2>
			<div class="lh-rv-sum"><span class="lh-stars"><?php echo $stars; ?></span><a href="https://search.google.com/local/writereview?placeid=ChIJ7cUjA8HfTRARH4lc2tMNgi4" target="_blank" rel="noopener">Leave a review</a></div>
		</div>
		<div class="lh-grw" data-rv><?php echo do_shortcode('[grw id=634]'); ?></div>
	</div>
</section>

<!-- SHOP -->
<section class="lh lh-shop" aria-labelledby="lhShH">
	<div class="lh-in">
		<div class="lh-head" data-rv>
			<div><p class="lh-ey">SHOP OUR SKINCARE</p><h2 id="lhShH" class="lh-h2">Glow you can take home</h2></div>
			<a class="lh-btn lh-btn-dark" href="https://shop.lizaffair.com/" target="_blank" rel="noopener">Visit the shop <?php echo $arrow; ?></a>
		</div>
		<div class="lh-shop-grid">
			<?php foreach ([['TIAM Vita B3 Source, 40ml', 'Niacinamide serum that evens tone for a lit-from-within glow.', 'product-tiam-cut.png'], ['OLLY Glowing Skin', 'Daily supplement support for radiant, hydrated skin.', 'product-olly.webp'], ['Olay Moisture Wash', 'Gentle daily cleanser that keeps skin soft and calm.', 'product-olay-cut.png']] as $p) : ?>
			<a class="lh-prod" href="https://shop.lizaffair.com/" target="_blank" rel="noopener" data-rv><span><img src="<?php echo esc_url(liz13_m($p[2])); ?>" alt="<?php echo esc_attr($p[0]); ?>" loading="lazy" width="300" height="300"></span><b><?php echo esc_html($p[0]); ?></b><small><?php echo esc_html($p[1]); ?></small><em>Buy on the shop <?php echo $arrow; ?></em></a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<!-- VISIT -->
<section class="lh-visit" style="--bg:url(<?php echo esc_url(liz13_m('research.jpg')); ?>)" aria-labelledby="lhViH">
	<div class="lh-in">
		<div class="lh-head lh-head-c" data-rv><p class="lh-ey">TWO BRANCHES IN ABUJA</p><h2 id="lhViH" class="lh-h2">Choose the spa closest to you</h2></div>
		<div class="lh-visit-grid">
			<?php foreach ([['jabi', 'Jabi', 'Alex Ekwueme Way, Nera Hotel, Jabi, Abuja', 'Near Utako, Wuse, Mabushi, Kado and Jahi'], ['gwarinpa', 'Gwarinpa', '17, 4th Avenue, Gwarinpa, Abuja', 'Near Kubwa, Katampe, Dawaki and Life Camp']] as $b) : ?>
			<div class="lh-branch lh-glass" data-rv>
				<p class="lh-ey"><?php echo esc_html($b[1]); ?> branch</p>
				<h3><?php echo esc_html($b[2]); ?></h3>
				<p><?php echo esc_html($b[3]); ?> · Mon–Sat 9am–9pm, Sun 2pm–9pm</p>
				<div class="lh-ctas"><a class="lh-btn lh-btn-gold" href="<?php echo $book; ?>" data-branch="<?php echo $b[0]; ?>">Book in <?php echo esc_html($b[1]); ?></a><a class="lh-btn lh-btn-glass" href="https://www.google.com/maps/search/?api=1&amp;query=<?php echo rawurlencode('Lizaffair Beauty Spa ' . $b[2]); ?>" target="_blank" rel="noopener">Directions</a></div>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

</main>
<a class="lh-sticky" href="<?php echo $book; ?>" aria-label="Book appointment"><span><b>Book appointment</b><small>Free times today in Jabi &amp; Gwarinpa</small></span><i><?php echo $arrow; ?></i></a>
<?php liz13_footer(); ?>
</div><!-- .liz-wrap -->
<?php wp_footer(); ?>
</body>
</html>
