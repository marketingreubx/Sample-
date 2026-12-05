<?php
/* Lizaffair v13 — premium homepage, site footer, About FAQ, booking polish */
if (!defined('ABSPATH')) exit;
define('LIZ13_VER', '13.0.0');

function liz13_on() { return (bool) get_option('liz13_live') || isset($_GET['v13']); }
function liz13_m($f) { return get_template_directory_uri() . '/assets/media/' . $f; }
function liz13_u($f) { return content_url('uploads/' . $f); }

add_action('wp_enqueue_scripts', function () {
	if (!liz13_on()) return;
	wp_enqueue_style('liz13', LIZB_URL . 'assets/v13.css', [], LIZ13_VER);
	wp_enqueue_script('liz13', LIZB_URL . 'assets/v13.js', [], LIZ13_VER, true);
	if (is_front_page()) wp_enqueue_script('liz12-tr', LIZB_URL . 'assets/v12-tr.js', [], LIZ13_VER, true);
}, 99);

add_filter('template_include', function ($t) {
	if (is_front_page() && liz13_on() && !isset($_GET['legacy'])) return LIZB_DIR . 'templates/v13-home.php';
	return $t;
}, 999);

add_action('wp_head', function () {
	if (!is_front_page() || !liz13_on()) return;
	echo '<link rel="preload" as="image" href="' . esc_url(liz13_u('2026/07/LIZAFFAIR-SPA-IN-ABUJA-2-1024x572.jpeg')) . '" media="(max-width:767px)">' . "\n";
	echo '<link rel="preload" as="image" href="' . esc_url(liz13_u('2026/07/LIZAFFAIR-SPA-IN-ABUJA-2-scaled.jpeg')) . '" media="(min-width:768px)">' . "\n";
}, 2);

function liz13_faqs() {
	return [
		["When should I make my spa reservations?", "To ensure you receive all the spa treatments you want, when you want, not only is advance booking suggested, it is highly recommended. Guests may book up to one month in advance of their arrival. Some treatments may not be available every day. Call our reservation agents at +234 807 232 6127 or directly to the spa to reserve your appointments for spa, health and fitness."],
		["What if I arrive late to my appointment?", "Arriving late will simply limit the time for your treatment, thus lessening the effectiveness and your pleasure. You will still be charged the full fee for the appointment."],
		["Will I be able to purchase the products that are used in my treatments?", "We carry a full array of professional spa products so you can duplicate the benefits at home. We also ship direct to you should you want to reorder upon returning home."],
		["What is the Cancellation Policy?", "Twenty-four hour (24) notification is required for all canceled or changed spa and salon appointments to avoid a 50% cancellation fee. Missed appointments will be charged 100% of service fee."],
		["What if I have some physical ailment, disability or allergies?", "Please notify the spa receptionist at the time you are making your appointments and your therapist at the beginning of your treatment. You will be informed if treatments are not recommended."],
		["Can I choose to have a male or female therapist?", "If you have a gender preference, please advise the spa reservationist at the time of making your appointment."]
	];
}

/* FAQ lives on the About page now */
add_filter('the_content', function ($c) {
	if (!liz13_on() || !is_page('about') || !in_the_loop() || !is_main_query()) return $c;
	return $c . liz13_faq_html();
}, 30);
function liz13_faq_html() {
	$h = '<section class="lh lh-faq" id="faq" aria-labelledby="lhFaqH"><div class="lh-in lh-faq-in"><div class="lh-faq-l"><p class="lh-ey">GOOD TO KNOW</p><h2 id="lhFaqH" class="lh-h2">Frequently asked questions</h2><p class="lh-p">Still unsure? Call or WhatsApp us on <a href="tel:+2348072326127">+234 807 232 6127</a>, we reply fast.</p><a class="lh-btn" href="' . esc_url(home_url('/book/')) . '">Book appointment</a></div><div class="lh-faq-list">';
	$ld = [];
	foreach (liz13_faqs() as $i => $f) {
		$h .= '<details class="lh-q"' . ($i === 0 ? ' open' : '') . '><summary>' . esc_html($f[0]) . '<i aria-hidden="true"></i></summary><div><p>' . esc_html($f[1]) . '</p></div></details>';
		$ld[] = ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]];
	}
	$h .= '</div></div></section>';
	$h .= '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $ld]) . '</script>';
	return $h;
}

/* Site footer (used by theme footer.php) */
function liz13_footer() {
	$u = function ($p) { return esc_url(home_url($p)); };
	$cols = ['Spa' => [['Book now', '/book/'], ['Treatments', '/services/'], ['Spa packages', '/spa-packages-in-abuja/'], ['Gift cards', '/gift-cards/']],
		'Help' => [['FAQs', '/about/#faq'], ['Contact', '/contact/'], ['My account', '/my-account/'], ['Return policy', '/return-policy/']],
		'About' => [['Our story', '/about/'], ['Our founder', '/alice-okefe/'], ['Locations', '/locations/'], ['Blog', '/blog/']]];
	$c = '';
	foreach ($cols as $h => $ls) { $c .= '<div><h4>' . $h . '</h4>'; foreach ($ls as $l) $c .= '<a href="' . $u($l[1]) . '">' . $l[0] . '</a>'; $c .= '</div>'; }
	$s = '<a href="https://www.instagram.com/lizaffairbeautyspa/" target="_blank" rel="noopener" aria-label="Instagram">' . liz12_ico('ig') . '</a><a href="https://wa.me/2348072326127" target="_blank" rel="noopener" aria-label="WhatsApp">' . liz12_ico('wa') . '</a><a href="https://www.tiktok.com/@lizaffairspa" target="_blank" rel="noopener" aria-label="TikTok">' . liz12_ico('tt') . '</a><a href="https://web.facebook.com/Lizaffairbeautyspa" target="_blank" rel="noopener" aria-label="Facebook">' . liz12_ico('fb') . '</a><a href="https://www.linkedin.com/company/lizaffairspa" target="_blank" rel="noopener" aria-label="LinkedIn">' . liz12_ico('in') . '</a>';
	echo '<footer class="lf" id="contact" style="--lf-bg:url(' . esc_url(liz13_m('footer-bg.jpg')) . ')"><div class="lf-glass"><div class="lf-in">'
		. '<div class="lf-brand"><a href="' . $u('/') . '" aria-label="Lizaffair Beauty Spa home"><img src="' . esc_url(liz13_u('lizaffair-grey-gold-logo.png')) . '" alt="Lizaffair Beauty Spa" width="170" height="52" loading="lazy"></a>'
		. '<p>Luxury beauty spa in Jabi &amp; Gwarinpa, Abuja. Massage, facials, skin, nails and body wellness.</p><div class="lf-s">' . $s . '</div></div>'
		. '<nav class="lf-c" aria-label="Footer">' . $c . '</nav>'
		. '<div class="lf-v"><h4>Visit</h4><p><b>Jabi</b>Alex Ekwueme Way, Nera Hotel</p><p><b>Gwarinpa</b>17, 4th Avenue</p><p><b>Hours</b>Mon–Sat 9am–9pm · Sun 2pm–9pm</p><a class="lf-tel" href="tel:+2348072326127">+234 807 232 6127</a></div>'
		. '</div><div class="lf-bar"><span>&copy; ' . date('Y') . ' Lizaffair Beauty Spa, Abuja</span><span><a href="' . $u('/privacy-policy/') . '">Privacy</a> · <a href="' . $u('/return-policy/') . '">Returns</a></span></div></div></footer>';
}
