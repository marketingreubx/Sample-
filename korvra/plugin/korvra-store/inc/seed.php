<?php
/** One-time content import. Loaded only when called: korvra_seed(). Safe to run again; existing items are skipped. */
if (!defined('ABSPATH')) { exit; }

function korvra_seed_image($name, $alt) {
	$have = get_posts(['post_type' => 'attachment', 'post_status' => 'any', 'meta_key' => '_korvra_seed', 'meta_value' => $name, 'fields' => 'ids']);
	if ($have) { return $have[0]; }
	$src = str_contains($name, '/') ? get_theme_root() . '/korvra/assets/img/' . basename($name) . '.webp' : KORVRA_DIR . "seed-images/$name.webp";
	if (!is_file($src)) { return 0; }
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$up = wp_upload_bits('korvra-' . basename($name) . '.webp', null, file_get_contents($src));
	if ($up['error']) { return 0; }
	$id = wp_insert_attachment(['post_mime_type' => 'image/webp', 'post_title' => $alt, 'post_status' => 'inherit'], $up['file']);
	wp_update_attachment_metadata($id, wp_generate_attachment_metadata($id, $up['file']));
	update_post_meta($id, '_wp_attachment_image_alt', $alt); update_post_meta($id, '_korvra_seed', $name);
	return $id;
}

function korvra_seed_terms() {
	foreach (['Size' => 'size', 'Colour' => 'color'] as $n => $s) {
		if (!wc_attribute_taxonomy_id_by_name($s)) { wc_create_attribute(['name' => $n, 'slug' => $s, 'order_by' => 'menu_order']); }
		if (!taxonomy_exists("pa_$s")) { register_taxonomy("pa_$s", ['product'], []); }
	}
	foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL'] as $i => $s) { $t = term_exists(strtolower($s), 'pa_size') ?: wp_insert_term($s, 'pa_size', ['slug' => strtolower($s)]); update_term_meta($t['term_id'], 'order', $i); }
	foreach (['Ink' => '#1b1e21', 'Rosewood' => '#9a4a57', 'Sage' => '#8a8f78', 'Petal' => '#e6b7bf', 'Deep teal' => '#0f6f86', 'Garnet' => '#9c1f2b', 'Ember' => '#d9461c', 'Mauve' => '#7f5a7e', 'Scarlet' => '#c62839', 'White' => '#f4f4f5', 'Clay' => '#b5634a', 'Navy' => '#232c4d', 'Forest' => '#47785a', 'Violet' => '#7a5cc0'] as $n => $h) { $t = term_exists($n, 'pa_color') ?: wp_insert_term($n, 'pa_color'); update_term_meta($t['term_id'], 'hex', $h); }
	$ids = [];
	foreach (['Tops' => ['Sports bras', 'Tanks', 'Layers'], 'Bottoms' => ['Leggings', 'Shorts'], 'One-pieces' => [], 'Accessories' => []] as $p => $kids) {
		$t = term_exists($p, 'product_cat') ?: wp_insert_term($p, 'product_cat'); $ids[sanitize_title($p)] = (int) $t['term_id'];
		foreach ($kids as $k) { $c = term_exists($k, 'product_cat', $t['term_id']) ?: wp_insert_term($k, 'product_cat', ['parent' => $t['term_id']]); $ids[sanitize_title($k)] = (int) $c['term_id']; }
	}
	return $ids;
}

function korvra_seed_products() {
	$c = korvra_seed_terms();
	$fab = ['bra' => 'Double-layer front, bonded underband and wide straps that spread the load across your shoulders. Removable cups.', 'leg' => 'A wide double waistband, flat seams and a phone pocket on the thigh. Matte finish, four-way stretch.'];
	// key, name, category, price, sale, colour, support (1 low to 3 high), activities, short text, long text, partner keys
	$rows = [
		['anchor', 'Anchor Racerback Bra', 'sports-bras', 52, 0, 'Ink', 3, 'lift run', 'High support for running, jumping and heavy days.', $fab['bra'], ['inkleg', 'tealleg', 'garnetleg']],
		['rosebra', 'Contour Bra', 'sports-bras', 48, 0, 'Rosewood', 2, 'lift class', 'Medium support with a panelled front that shapes without squeezing.', $fab['bra'], ['roseleg', 'inkleg', 'short']],
		['sagebra', 'Studio Longline Bra', 'sports-bras', 46, 0, 'Sage', 1, 'stretch', 'Light support and a longer body for slow sessions.', $fab['bra'], ['sageleg', 'mauveleg', 'mat']],
		['lilacbra', 'Scoop Bra', 'sports-bras', 44, 0, 'Petal', 1, 'stretch class', 'Light support with a low scoop back.', $fab['bra'], ['mauveleg', 'sageleg', 'mat']],
		['crossback', 'Crossback Strap Bra', 'sports-bras', 49, 0, 'Ink', 2, 'lift class', 'Medium support with crossed straps that stay put overhead.', $fab['bra'], ['inkleg', 'short', 'garnetleg']],
		['redbra', 'Plunge Bra', 'sports-bras', 46, 36, 'Scarlet', 2, 'class', 'Medium support with a V front for classes and circuits.', $fab['bra'], ['inkleg', 'short', 'band']],
		['tank', 'Hold Tank', 'tanks', 42, 0, 'Ink', 1, 'lift run', 'A close-cut tank that stays tucked through every rep.', 'Soft ribbed knit with a longer back hem. Cut to sit over a bra without bunching.', ['inkleg', 'garnetleg', 'short']],
		['crew', 'Off-Duty Crew', 'layers', 68, 0, 'White', 0, 'rest', 'Heavy brushed fleece for the way there and the way home.', 'Dropped shoulder, ribbed hem and cuffs. Pre-washed so the fit you try is the fit you keep.', ['roseleg', 'inkleg', 'pack']],
		['jacket', 'Clay Track Jacket', 'layers', 98, 0, 'Clay', 0, 'run rest', 'A light shell for cold starts and windy routes.', 'Water-resistant shell, two-way zip and side pockets. Packs into its own sleeve pocket.', ['tealleg', 'anchor', 'pack']],
		['roseleg', 'Contour High-Rise Legging', 'leggings', 72, 0, 'Rosewood', 0, 'lift class', 'High rise, firm hold. Made to match the Contour Bra.', $fab['leg'], ['rosebra', 'anchor', 'crew']],
		['tealleg', 'Pace Legging', 'leggings', 74, 0, 'Deep teal', 0, 'run', 'A light, quick-drying legging for miles outside.', $fab['leg'], ['anchor', 'tank', 'jacket']],
		['sageleg', 'Studio Legging', 'leggings', 72, 0, 'Sage', 0, 'stretch', 'Soft brushed knit that moves with every bend.', $fab['leg'], ['sagebra', 'lilacbra', 'mat']],
		['garnetleg', 'Power Legging', 'leggings', 76, 58, 'Garnet', 0, 'lift', 'Our firmest knit, made for squats and deadlifts.', $fab['leg'], ['anchor', 'crossback', 'tank']],
		['emberleg', 'Circuit 7/8 Legging', 'leggings', 70, 0, 'Ember', 0, 'class run', 'Cropped above the ankle for floor work and fast changes.', $fab['leg'], ['redbra', 'crossback', 'band']],
		['inkleg', 'Everyday Legging', 'leggings', 72, 0, 'Ink', 0, 'lift run class', 'The one you reach for first. Medium hold, full length.', $fab['leg'], ['anchor', 'crossback', 'rosebra']],
		['mauveleg', 'Balance 7/8 Legging', 'leggings', 70, 0, 'Mauve', 0, 'stretch', 'A soft, light hold for mat work.', $fab['leg'], ['lilacbra', 'sagebra', 'mat']],
		['short', 'Rep Short', 'shorts', 44, 0, 'Ink', 0, 'lift class', 'Four-inch inseam with grip tape inside the hem.', 'The same double waistband as our leggings, cut short. The hem stays where you put it.', ['crossback', 'rosebra', 'tank']],
		['unitard', 'The Unitard', 'one-pieces', 96, 0, 'Ink', 2, 'stretch class', 'One piece, no waistband, nothing to adjust.', 'Built-in medium support, a deep scoop back and full-length legs in our softest knit.', ['crew', 'jacket', 'mat']],
		['bottle', 'Steel Bottle', 'accessories', 28, 0, 'Forest', 0, 'lift run class', 'Double-walled steel, 500 ml.', 'Keeps cold drinks cold through a long session. Screw cap, wide mouth, fits standard cup holders.', ['band', 'mat']],
		['mat', 'Training Mat', 'accessories', 58, 0, 'Forest', 0, 'stretch class', 'Dense 5 mm rubber that does not slide.', 'Grippy on both sides and heavy enough to lie flat from the first unroll. Wipe clean.', ['band', 'bottle']],
		['pack', 'Day Pack', 'accessories', 84, 0, 'Navy', 0, 'run rest', 'One bag for work and training.', 'Padded laptop sleeve, separate shoe compartment and a wipe-clean lining.', ['bottle', 'band']],
		['band', 'Long Resistance Band', 'accessories', 18, 0, 'Violet', 0, 'lift class stretch', 'Warm up shoulders and hips anywhere.', 'A two-metre band in medium resistance. Folds small enough for a jacket pocket.', ['mat', 'bottle']],
	];
	$id = []; $n = 0;
	foreach ($rows as $x => [$key, $name, $cat, $price, $sale, $col, $sup, $act, $short, $long, $rel]) {
		if ($have = wc_get_product_id_by_sku('KV-' . strtoupper($key))) { $id[$key] = $have; continue; }
		if ($n >= 6) { return 'more'; } // keep each run short
		$n++;
		$wear = 'accessories' !== $cat;
		$p = $wear ? new WC_Product_Variable() : new WC_Product_Simple();
		$p->set_name($name); $p->set_sku('KV-' . strtoupper($key)); $p->set_short_description($short); $p->set_description($long);
		$parent = ['sports-bras' => 'tops', 'tanks' => 'tops', 'layers' => 'tops', 'leggings' => 'bottoms', 'shorts' => 'bottoms'][$cat] ?? null;
		$p->set_category_ids(array_values(array_filter([$c[$cat], $parent ? $c[$parent] : 0])));
		$imgs = array_values(array_filter([korvra_seed_image("$key-1", "$name in $col"), korvra_seed_image("$key-2", "$name in $col, wider view")]));
		if ($imgs) { $p->set_image_id($imgs[0]); $p->set_gallery_image_ids(array_slice($imgs, 1)); }
		$at = []; $mk = function ($tax, $opts, $var) { $a = new WC_Product_Attribute(); $a->set_id(wc_attribute_taxonomy_id_by_name($tax)); $a->set_name("pa_$tax"); $a->set_options($opts); $a->set_visible(true); $a->set_variation($var); return $a; };
		$at[] = $mk('color', [(int) get_term_by('name', $col, 'pa_color')->term_id], false);
		$sizes = ['xs', 's', 'm', 'l', 'xl', 'xxl'];
		if ($wear) { $at[] = $mk('size', array_map(fn($s) => (int) get_term_by('slug', $s, 'pa_size')->term_id, $sizes), true); }
		$p->set_attributes($at); $p->set_reviews_allowed(true); $p->set_menu_order($x);
		if (!$wear) { $p->set_regular_price($price); $p->set_manage_stock(true); $p->set_stock_quantity(40); }
		$pid = $p->save(); $id[$key] = $pid;
		update_post_meta($pid, '_korvra_support', $sup);
		wp_set_object_terms($pid, explode(' ', $act), 'product_tag');
		if ($wear) {
			foreach ($sizes as $i => $s) {
				$v = new WC_Product_Variation(); $v->set_parent_id($pid); $v->set_attributes(['pa_size' => $s]); $v->set_sku('KV-' . strtoupper("$key-$s"));
				$v->set_regular_price($price); if ($sale) { $v->set_sale_price($sale); }
				$v->set_manage_stock(true); $v->set_stock_quantity([8, 18, 22, 16, 9, 5 === $i && $x % 3 === 0 ? 0 : 6][$i]); $v->save();
			}
			WC_Product_Variable::sync($pid);
		}
	}
	foreach ($rows as $r) { $p = wc_get_product($id[$r[0]]); $rel = array_map(fn($k) => $id[$k], $r[10]); $p->set_upsell_ids($rel); $p->set_cross_sell_ids($rel); $p->save(); }
	$o = (array) get_option('korvra_rules', []);
	update_option('korvra_rules', $o + ['gift_id' => $id['bottle'], 'bump_id' => $id['band']]);
	return 'done';
}

function korvra_seed_pages() {
	$p = fn($t) => "<!-- wp:paragraph -->\n<p>$t</p>\n<!-- /wp:paragraph -->\n\n";
	$h = fn($t, $l = 2) => '<!-- wp:heading' . (2 === $l ? '' : " {\"level\":$l}") . " -->\n<h$l class=\"wp-block-heading\">$t</h$l>\n<!-- /wp:heading -->\n\n";
	$s = fn($t) => "<!-- wp:shortcode -->\n$t\n<!-- /wp:shortcode -->\n\n";
	$d = fn($q, $a) => "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>$q</summary><!-- wp:paragraph -->\n<p>$a</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->\n\n";
	$img = function ($n, $alt) { $i = korvra_seed_image("t/$n", $alt); $u = wp_get_attachment_image_url($i, 'full'); return "<!-- wp:image {\"id\":$i,\"sizeSlug\":\"full\",\"linkDestination\":\"none\",\"align\":\"wide\"} -->\n<figure class=\"wp-block-image alignwide size-full\"><img src=\"$u\" alt=\"" . esc_attr($alt) . "\" class=\"wp-image-$i\"/></figure>\n<!-- /wp:image -->\n\n"; };
	$pages = [
		'home' => ['Home', ''],
		'journal' => ['Journal', ''],
		'about' => ['About Korvra', $p('Korvra makes gym wear for women who train on purpose. We started with one problem, a bra that holds and still lets you breathe, and built the rest of the range around it.') . $img('about', 'Three women laughing on a studio floor after class') . $h('Fit comes first') . $p('Every piece starts with a body in motion. We look at what happens at the bottom of a squat, ten minutes into a run and halfway through a stretch, then cut for that moment and not for the mirror.') . $h('Made to be worn together') . $p('Tops and bottoms are dyed to match, so a set looks like a set. That is why we price them that way too: put a top and a bottom in the same bag and both cost less.') . $h('Fewer things, kept longer') . $p('We keep the range small and bring back what works. If a piece fails you, tell us. We would rather fix it than sell you another one.')],
		'fit-guide' => ['Fit guide', $p('Measure over bare skin or a thin bra, with the tape level and snug. If you land between two sizes, size up for comfort or down for a firmer hold.') . $s('[korvra_size_finder]') . $h('How to measure') . $p('<strong>Bust:</strong> around the fullest part, arms relaxed at your sides. <strong>Waist:</strong> the narrowest part, usually just above the navel. <strong>Hips:</strong> the widest part, feet together.') . $h('Check the support') . $p('Jump twice in your bra. If the band rides up, go down a band size. If the straps dig in, loosen them before you change size.')],
		'build-a-set' => ['Build a set', $s('[korvra_set_builder]')],
		'faq' => ['Questions', $h('Orders and delivery') . $d('How much is delivery?', 'Standard delivery in the US is $6.95. It is free on orders of $100 or more.') . $d('When will my order arrive?', 'Your confirmation email shows the delivery estimate for your address. We email a tracking number as soon as the parcel leaves us.') . $d('Can I change my order?', 'Message us quickly with your order number. We can change it until it has been packed.') . $h('Sets, gifts and points') . $d('How does the set price work?', 'Add any sports bra or tank and any leggings or shorts. The bag takes 15% off both pieces on its own. There is no code to enter.') . $d('How do I get the free bottle?', 'Spend $160 or more on goods and the steel bottle is added to your bag at no cost, while stock lasts.') . $d('What are points worth?', 'You earn one point per US$1 spent when you shop signed in. 100 points turns into a $5 code in your account.') . $h('Returns') . $d('What if it does not fit?', 'Send it back within 30 days of delivery, unworn and with tags. Start the return in your account under Returns.') . $d('Can I return a set?', 'Yes. If you keep one piece, the refund is for the discounted price you paid for the other.')],
		'contact' => ['Contact', $p('Ask us about sizing, an order or anything else. We answer every message by email.') . $s('[korvra_contact]')],
		'shipping-returns' => ['Delivery and returns', $h('Delivery') . $p('US standard delivery costs $6.95 and is free on orders of $100 or more. Delivery outside the US is $18.') . $h('Returns') . $p('You have 30 days from delivery to return unworn items with their tags on. Sign in, open Returns and choose the item. We will email you the next step.') . $h('Exchanges') . $p('Choose "Exchange for another size" and tell us the size you want. We hold it for you while your parcel is on its way back.') . $h('Faulty items') . $p('If something is wrong with a piece, contact us at any time with a photo and your order number.')],
		'track-order' => ['Track an order', $p('Enter your order number and the email you used at checkout.') . $s('[woocommerce_order_tracking]')],
		'terms' => ['Terms of sale', $p('These terms cover orders placed on this website. Have them reviewed for your business before launch.') . $h('Orders') . $p('An order is accepted when we email you to say it has shipped. If we cannot supply an item we will tell you and refund it.') . $h('Prices') . $p('Prices are in US dollars. Delivery and any tax are shown before you pay. Set savings, gifts and codes cannot be exchanged for cash.') . $h('Returns') . $p('Our return window and conditions are on the Delivery and returns page.')],
		'staff' => ['Staff', $s('[korvra_staff]')],
	];
	// Remove WordPress's untouched sample post and page.
	foreach ([['hello-world', 'post'], ['sample-page', 'page']] as [$sl, $ty]) { $x = get_page_by_path($sl, OBJECT, $ty); if ($x && in_array($x->post_title, ['Hello world!', 'Sample Page'], true)) { wp_trash_post($x->ID); } }
	$ids = [];
	foreach ($pages as $slug => [$t, $c]) {
		$e = get_page_by_path($slug);
		$ids[$slug] = $e ? $e->ID : wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $t, 'post_content' => wp_slash($c), 'comment_status' => 'closed']);
	}
	update_option('show_on_front', 'page'); update_option('page_on_front', $ids['home']); update_option('page_for_posts', $ids['journal']);
	wp_update_post(['ID' => wc_get_page_id('cart'), 'post_content' => $s('[woocommerce_cart]'), 'post_title' => 'Your bag']);
	wp_update_post(['ID' => wc_get_page_id('checkout'), 'post_content' => $s('[woocommerce_checkout]')]);
	wp_update_post(['ID' => wc_get_page_id('myaccount'), 'post_content' => $s('[woocommerce_my_account]'), 'post_title' => 'Your account']);
	update_option('woocommerce_terms_page_id', $ids['terms']);
	$pv = (int) get_option('wp_page_for_privacy_policy');
	if ($pv && 'draft' === get_post_status($pv)) { wp_update_post(['ID' => $pv, 'post_status' => 'publish', 'post_title' => 'Privacy', 'post_content' => wp_slash($p('This page explains what we collect and why. Have it reviewed for your business before launch.') . $h('What we collect') . $p('When you order we keep your name, address, email, phone number and what you bought. If you make an account we also keep your saved items, sizes and points. If you message us we keep the message.') . $h('Why') . $p('To deliver your order, answer you, handle returns and meet tax rules. We email news only if you sign up for it.') . $h('Who sees it') . $p('Our team, plus the companies that take payments and deliver parcels. We do not sell your details.') . $h('Your choices') . $p('You can ask for a copy of your data or ask us to delete it through the Contact page.'))]); }
	$posts = [
		['how-a-sports-bra-should-fit', 'How a sports bra should fit', 'journal1', 'Four checks you can do in front of a mirror in under a minute.', $p('Most discomfort in training comes from a band that is too loose, not cups that are too small. The band does most of the holding, so start there.') . $h('Check the band') . $p('Slide two fingers under the band at the back. They should fit, but only just. Raise both arms. If the band climbs, try a smaller band.') . $h('Check the straps') . $p('Straps steady the bra. They should not carry it. If they leave deep marks, loosen them and let the band do its job.') . $h('Check the front') . $p('Lean forward, then stand up. Nothing should spill at the sides or gap at the top.') . $h('Then move') . $p('Jog on the spot for twenty seconds. That tells you more than any size label.')],
		['a-first-strength-session', 'Your first strength session, without the guesswork', 'journal3', 'Five movements, three rounds, and how heavy to go.', $p('You do not need a complicated plan to start. You need a few movements that cover the whole body and a weight you can control.') . $h('The five') . $p('Squat, push, hinge, pull, carry. Do eight to ten reps of each, rest as long as you need, and repeat for three rounds.') . $h('How heavy?') . $p('Stop each set when you feel you could do two more good reps. If you could do five more, add weight next round.') . $h('How often?') . $p('Two sessions a week is plenty at first. Leave a day between them. If you have an injury or a health condition, speak to a professional before you begin.')],
		['wash-your-kit', 'Wash your kit so it lasts', 'journal2', 'Heat and softener ruin stretch. Here is what to do instead.', $p('Stretch fabric loses its hold when the fibres are heated or coated. Two habits prevent most of it.') . $h('Skip the softener') . $p('Fabric softener leaves a film that traps sweat and smell. Use a small amount of plain detergent.') . $h('Keep it cool') . $p('Wash cold, inside out, and hang to dry in the shade. The dryer is the fastest way to a baggy knee.')],
	];
	foreach ($posts as $i => [$slug, $t, $im, $ex, $c]) {
		if (get_page_by_path($slug, OBJECT, 'post')) { continue; }
		$pid = wp_insert_post(['post_status' => 'publish', 'post_name' => $slug, 'post_title' => $t, 'post_excerpt' => $ex, 'post_content' => wp_slash($c), 'comment_status' => 'closed', 'post_date' => gmdate('Y-m-d H:i:s', time() - (3 + $i * 6) * DAY_IN_SECONDS)]);
		set_post_thumbnail($pid, korvra_seed_image("t/$im", $t));
	}
	return $ids;
}

function korvra_seed_settings() {
	update_option('blogname', 'Korvra'); update_option('blogdescription', 'Gym wear for women');
	foreach (['woocommerce_enable_myaccount_registration' => 'yes', 'woocommerce_enable_signup_and_login_from_checkout' => 'yes', 'woocommerce_enable_checkout_login_reminder' => 'yes', 'woocommerce_registration_generate_password' => 'no', 'woocommerce_registration_generate_username' => 'yes', 'woocommerce_enable_coupons' => 'yes', 'woocommerce_cart_redirect_after_add' => 'no', 'woocommerce_catalog_columns' => 4, 'woocommerce_catalog_rows' => 4, 'woocommerce_thumbnail_cropping' => 'custom', 'woocommerce_thumbnail_cropping_custom_width' => 4, 'woocommerce_thumbnail_cropping_custom_height' => 5, 'woocommerce_thumbnail_image_width' => 600, 'woocommerce_single_image_width' => 1120, 'woocommerce_email_from_name' => 'Korvra', 'woocommerce_email_base_color' => '#15181a', 'woocommerce_enable_review_rating' => 'yes', 'woocommerce_review_rating_verification_required' => 'yes', 'woocommerce_ship_to_countries' => '', 'woocommerce_notify_low_stock_amount' => 3] as $k => $v) { update_option($k, $v); }
	if (!WC_Shipping_Zones::get_zones()) {
		$z = new WC_Shipping_Zone(); $z->set_zone_name('United States'); $z->add_location('US', 'country'); $z->save();
		$set = function ($zone, $type, $o) { $i = $zone->add_shipping_method($type); update_option("woocommerce_{$type}_{$i}_settings", $o); };
		$set($z, 'flat_rate', ['title' => 'Standard delivery', 'tax_status' => 'none', 'cost' => '6.95']);
		$set($z, 'free_shipping', ['title' => 'Free delivery', 'requires' => 'min_amount', 'min_amount' => '100', 'ignore_discounts' => 'no']);
		$set(new WC_Shipping_Zone(0), 'flat_rate', ['title' => 'International delivery', 'tax_status' => 'none', 'cost' => '18']);
	}
	if (!wc_get_coupon_id_by_code('welcome10')) { $c = new WC_Coupon(); $c->set_code('welcome10'); $c->set_discount_type('percent'); $c->set_amount(10); $c->set_usage_limit_per_user(1); $c->set_individual_use(true); $c->set_description('Newsletter welcome code'); $c->save(); }
}
