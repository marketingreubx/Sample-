<?php
if (!defined('ABSPATH')) { exit; }

/** Limits how often one visitor can submit a public form. */
function korvra_throttled($what, $max = 5) {
	$k = 'korvra_' . $what . '_' . md5(WC_Geolocation::get_ip_address());
	$n = (int) get_transient($k);
	set_transient($k, $n + 1, HOUR_IN_SECONDS);
	return $n >= $max;
}
function korvra_notify($subject, $body, $reply = '') {
	wp_mail(get_option('woocommerce_email_from_address') ?: get_option('admin_email'), $subject, $body, $reply ? ['Reply-To: ' . $reply] : []);
}

function korvra_rest_form($type, $r) {
	if ($r['website']) { return ['ok' => true, 'message' => 'Thank you.']; }
	if (korvra_throttled($type)) { return new WP_Error('slow', 'Too many attempts. Please try again in an hour.', ['status' => 429]); }
	$email = sanitize_email((string) $r['email']);
	if (!is_email($email)) { return new WP_Error('email', 'Enter an email address we can reply to.', ['status' => 400]); }
	if ('newsletter' === $type) {
		if (!get_posts(['post_type' => 'korvra_subscriber', 'title' => $email, 'post_status' => 'any', 'fields' => 'ids'])) {
			wp_insert_post(['post_type' => 'korvra_subscriber', 'post_title' => $email, 'post_status' => 'private']);
		}
		return ['ok' => true, 'message' => 'You are in. Use code WELCOME10 for 10% off your first order.'];
	}
	$name = sanitize_text_field((string) $r['name']); $msg = sanitize_textarea_field((string) $r['message']);
	$topic = sanitize_text_field((string) $r['topic']); $order = sanitize_text_field((string) $r['order']);
	if (!$name || strlen($msg) < 5) { return new WP_Error('msg', 'Add your name and a short message.', ['status' => 400]); }
	$id = wp_insert_post(['post_type' => 'korvra_message', 'post_status' => 'private', 'post_title' => wp_slash("$topic: $name"), 'post_content' => wp_slash($msg)]);
	foreach (['email' => $email, 'name' => $name, 'order' => $order, 'state' => 'open'] as $k => $v) { update_post_meta($id, "_k_$k", wp_slash($v)); }
	korvra_notify("New message: $topic", "$name ($email)\nOrder: " . ($order ?: 'none') . "\n\n$msg", $email);
	return ['ok' => true, 'message' => 'Thanks ' . $name . '. Your message is with the team and we will reply by email.'];
}
add_action('rest_api_init', function () {
	foreach (['contact', 'newsletter'] as $t) {
		register_rest_route('korvra/v1', "/$t", ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => fn($r) => korvra_rest_form($t, $r)]);
	}
	register_rest_route('korvra/v1', '/wishlist', ['methods' => 'POST', 'permission_callback' => 'is_user_logged_in', 'callback' => function ($r) {
		$id = absint($r['id']); $u = get_current_user_id();
		if ('product' !== get_post_type($id)) { return new WP_Error('id', 'Unknown product', ['status' => 400]); }
		$w = korvra_wishlist($u); $on = !in_array($id, $w, true);
		update_user_meta($u, '_korvra_wishlist', $on ? array_merge($w, [$id]) : array_values(array_diff($w, [$id])));
		return ['ok' => true, 'on' => $on];
	}]);
});
function korvra_wishlist($u = 0) { return array_map('intval', array_filter((array) (get_user_meta($u ?: get_current_user_id(), '_korvra_wishlist', true) ?: []))); }

add_shortcode('korvra_contact', function () {
	ob_start(); ?>
	<form class="k-form" data-rest="contact">
		<p><label for="kc-n">Name</label><input id="kc-n" name="name" required autocomplete="name"></p>
		<p><label for="kc-e">Email</label><input id="kc-e" name="email" type="email" required autocomplete="email"></p>
		<p><label for="kc-t">What is it about?</label><select id="kc-t" name="topic"><option>Sizing help</option><option>My order</option><option>Returns</option><option>Wholesale</option><option>Something else</option></select></p>
		<p><label for="kc-o">Order number (if you have one)</label><input id="kc-o" name="order"></p>
		<p class="wide"><label for="kc-m">Message</label><textarea id="kc-m" name="message" rows="6" required></textarea></p>
		<p class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></p>
		<p class="wide"><button class="btn">Send message</button></p><p class="wide k-form__msg" role="status"></p>
	</form>
	<?php return ob_get_clean();
});

/** Size finder: measurements in, size out. The table is also the published size chart. */
function korvra_size_table() {
	return ['XS' => [[76, 81], [61, 66], [86, 91]], 'S' => [[82, 87], [67, 72], [92, 97]], 'M' => [[88, 93], [73, 78], [98, 103]], 'L' => [[94, 100], [79, 85], [104, 110]], 'XL' => [[101, 108], [86, 93], [111, 118]], 'XXL' => [[109, 117], [94, 102], [119, 127]]];
}
add_shortcode('korvra_size_finder', function () {
	ob_start(); $t = korvra_size_table(); ?>
	<div class="k-finder" data-table='<?php echo esc_attr(wp_json_encode($t)); ?>'>
		<form><fieldset class="seg"><legend class="sr">Units</legend><label><input type="radio" name="unit" value="in" checked><span>Inches</span></label><label><input type="radio" name="unit" value="cm"><span>Centimetres</span></label></fieldset>
		<div class="k-finder__f"><label>Bust<input name="bust" type="number" step="0.5" min="20" inputmode="decimal"></label><label>Waist<input name="waist" type="number" step="0.5" min="18" inputmode="decimal"></label><label>Hips<input name="hips" type="number" step="0.5" min="25" inputmode="decimal"></label></div></form>
		<div class="k-finder__r" aria-live="polite"><p>Fill in your measurements to see your size.</p></div>
	</div>
	<div class="k-scroll"><table class="k-table"><thead><tr><th>Size</th><th>Bust</th><th>Waist</th><th>Hips</th></tr></thead><tbody>
	<?php foreach ($t as $s => $m) { echo '<tr><th>' . esc_html($s) . '</th>'; foreach ($m as $r) { printf('<td>%s to %s in <small>%d to %d cm</small></td>', esc_html(round($r[0] / 2.54 * 2) / 2), esc_html(round($r[1] / 2.54 * 2) / 2), (int) $r[0], (int) $r[1]); } echo '</tr>'; } ?>
	</tbody></table></div>
	<?php return ob_get_clean();
});
