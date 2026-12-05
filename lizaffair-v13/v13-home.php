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
	echo '<link rel="preload" as="image" href="' . esc_url(liz13_u('2026/07/LIZAFFAIR-SPA-IN-ABUJA-2-scaled.jpeg')) . '" fetchpriority="high">' . "\n";
}, 2);

function liz13_faqs() {
	return json_decode('[["Where are your spa locations?", "We currently have two branches in Abuja: our Jabi Branch at 26 Alex Ekwueme Way, Nera Hotel, Jabi, and our Gwarinpa Branch at 17, 4th Avenue, Gwarinpa."], ["What are your operating hours?", "Monday to Saturday: 9:00 AM – 9:00 PM. Sunday: 2:00 PM – 9:00 PM."], ["How do I book an appointment?", "Booking with us is easy. You can book directly through our website, send us a message on Instagram or TikTok, or contact us via WhatsApp at 0807 232 6127. We recommend booking in advance to secure your preferred date and time."], ["Do you accept walk-in appointments?", "Yes, we welcome walk-in guests. However, appointments are given priority to ensure availability and allow us to prepare for your treatment."], ["Can I reschedule my appointment?", "Yes. Appointments may be rescheduled provided you notify us at least one hour before your scheduled appointment time."], ["What is your cancellation policy?", "If you need to cancel your appointment, please notify us at least two hours before your scheduled time. This helps us accommodate other clients and manage our schedule efficiently."], ["What payment methods do you accept?", "We currently accept debit card payments and bank transfers. Please note that we do not accept cash payments."], ["Can I book a spa session for someone else?", "Absolutely. You can purchase a spa experience for friends, family or loved ones by booking through our website, Instagram, TikTok or WhatsApp."], ["Can I book a couples or group spa session?", "Yes, we offer couples and group spa bookings for special occasions, celebrations, corporate wellness experiences, or simply a relaxing day with friends and family. We recommend booking in advance so we can reserve the appropriate space, therapists and treatment times."], ["How long are prepaid services valid?", "All prepaid services are valid for one month from the date of payment."], ["Can I request a refund for a booked service?", "Payments made for booked services are non-refundable. However, your booking remains valid for one month, and you may reschedule your appointment within this period, subject to availability."], ["What time should I arrive for my appointment?", "Please arrive at least 10 minutes before your scheduled appointment. This allows sufficient time for check-in and helps ensure your treatment begins on time."], ["What happens if I arrive late for my appointment?", "We understand that unexpected delays happen. If you arrive late, we will do our best to accommodate you, though your treatment time may need to be shortened to avoid delaying the next client. Clients who arrive significantly late may be required to reschedule, subject to availability."], ["What should I wear during my treatment?", "Please wear comfortable clothing when visiting the spa. For treatments such as massages and body therapies, we provide robes, towels, disposable undergarments and any other necessary attire to ensure your comfort and privacy."], ["Are children allowed at the spa?", "Yes, children are welcome. We also offer a 30% discount on eligible services for children under 15 years of age."], ["Do you sell gift cards or vouchers?", "Yes. Our gift cards and vouchers make the perfect gift for birthdays, anniversaries and special occasions. To purchase one, message us on WhatsApp at 0807 232 6127."], ["What if I have a medical condition, allergy, injury, or I’m pregnant?", "Your safety is our priority. Please inform your therapist before your treatment if you have any medical conditions, allergies or skin sensitivities, recent injuries or surgeries, pregnancy, or any other health concerns."], ["Will I be able to purchase the products that are used in my treatments?", "We carry a full array of professional spa products so you can duplicate the benefits at home. We also ship direct to you should you want to reorder upon returning home."], ["Can I choose to have a male or female therapist?", "If you have a gender preference, please advise the spa reservationist at the time of making your appointment."]]', true);
}

/* FAQ lives on the About page now */
add_filter('the_content', function ($c) {
	if (!liz13_on() || !is_page('about') || !in_the_loop() || !is_main_query()) return $c;
	return $c . liz13_faq_html();
}, 30);
function liz13_faq_html() {
	$h = '<section class="lh lh-faq" id="faq" aria-labelledby="lhFaqH"><div class="lh-in lh-faq-in"><div class="lh-faq-l"><p class="lh-ey">GOOD TO KNOW</p><h2 id="lhFaqH" class="lh-h2">Frequently asked questions</h2><p class="lh-p">Still unsure? Call or WhatsApp us on <a href="tel:+2348072326127">+234 807 232 6127</a>, we reply fast.</p><a class="lh-btn lh-btn-dark" href="' . esc_url(home_url('/book/')) . '">Book appointment</a></div><div class="lh-faq-list">';
	$ld = [];
	foreach (liz13_faqs() as $i => $f) {
		$h .= '<details class="lh-q"' . '' . '><summary>' . esc_html($f[0]) . '<i aria-hidden="true"></i></summary><div><p>' . esc_html($f[1]) . '</p></div></details>';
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
		. '</div><div class="lf-bar"><span>&copy; ' . date('Y') . ' Lizaffair Beauty Spa, Abuja</span><span><a href="' . $u('/privacy-policy/') . '">Privacy</a> · <a href="' . $u('/return-policy/') . '">Returns</a></span></div></div></footer>';
}
