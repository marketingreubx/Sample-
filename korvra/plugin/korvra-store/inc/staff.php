<?php
if (!defined('ABSPATH')) { exit; }

function korvra_staff_url($a = []) { return add_query_arg($a, home_url('/staff/')); }
function korvra_is_staff_page() { return is_page('staff'); }

/** Staff sign in on the staff page and stay there. */
add_filter('login_redirect', fn($to, $req, $u) => ($u instanceof WP_User && in_array('korvra_staff', $u->roles, true)) ? korvra_staff_url() : $to, 10, 3);
add_filter('woocommerce_login_redirect', fn($to, $u) => user_can($u, 'korvra_staff') && str_contains((string) wp_get_referer(), '/staff') ? korvra_staff_url() : $to, 10, 2);
add_action('template_redirect', function () { if (korvra_is_staff_page()) { nocache_headers(); } }, 1);
add_filter('wp_robots', fn($r) => korvra_is_staff_page() ? ['noindex' => true, 'nofollow' => true] : $r);

const KORVRA_ORDER_MOVES = ['processing' => 'Processing', 'on-hold' => 'On hold', 'completed' => 'Shipped'];

/* ---------- Actions ---------- */
add_action('template_redirect', function () {
	$do = sanitize_key($_POST['korvra_staff'] ?? '');
	if (!$do) { return; }
	if (!current_user_can('korvra_staff')) { wp_die('You do not have access to this page.', 403); }
	check_admin_referer('korvra_staff_' . $do);
	$mgr = current_user_can('korvra_manage');
	$id = absint($_POST['id'] ?? 0); $msg = 'Saved.'; $who = wp_get_current_user()->display_name;
	$txt = fn($k) => sanitize_textarea_field(wp_unslash($_POST[$k] ?? ''));
	switch ($do) {
		case 'order':
			$o = wc_get_order($id); $to = sanitize_key($_POST['to'] ?? '');
			if (!$o instanceof WC_Order || !isset(KORVRA_ORDER_MOVES[$to]) || in_array($o->get_status(), ['refunded', 'cancelled', 'failed'], true)) { $msg = 'That order cannot be changed here.'; break; }
			$track = $txt('tracking');
			if ($track && $track !== $o->get_meta('_korvra_tracking')) {
				$o->update_meta_data('_korvra_tracking', $track); $o->save();
				$o->add_order_note('Your tracking number is ' . $track, 1, true);
			}
			if ($note = $txt('note')) { $o->add_order_note($note, 0, true); }
			if ($to !== $o->get_status()) { $o->update_status($to, "Changed by $who."); }
			$msg = 'Order #' . $o->get_order_number() . ' updated.';
			break;
		case 'stock':
			$n = 0;
			foreach ((array) ($_POST['stock'] ?? []) as $pid => $q) {
				$p = wc_get_product(absint($pid));
				if ($p && $p->managing_stock() && '' !== $q && (int) $q !== (int) $p->get_stock_quantity()) { wc_update_product_stock($p, max(0, (int) $q)); $n++; }
			}
			if ($mgr && $id && isset($_POST['price'])) {
				$p = wc_get_product($id);
				$reg = wc_format_decimal(wp_unslash($_POST['price'])); $sale = wc_format_decimal(wp_unslash($_POST['sale'] ?? ''));
				if ($p && $reg > 0 && ('' === $sale || (float) $sale < (float) $reg)) {
					foreach ($p->is_type('variable') ? array_map('wc_get_product', $p->get_children()) : [$p] as $v) { if ($v) { $v->set_regular_price($reg); $v->set_sale_price($sale); $v->save(); } }
					if ($p->is_type('variable')) { WC_Product_Variable::sync($p->get_id()); }
				} else { $msg = 'The sale price must be lower than the price.'; break; }
			}
			$msg = 'Product saved.' . ($n ? " $n stock level" . ($n > 1 ? 's' : '') . ' changed.' : '');
			break;
		case 'message':
			if ('korvra_message' !== get_post_type($id)) { break; }
			if ($body = $txt('reply')) {
				$sent = wp_mail(get_post_meta($id, '_k_email', true), 'Re: your message to ' . get_bloginfo('name'), $body . "\n\n" . $who . "\n" . get_bloginfo('name'));
				if (!$sent) { $msg = 'The email could not be sent, so the message is still open.'; break; }
				add_post_meta($id, '_k_reply', ['by' => $who, 't' => time(), 'text' => $body]);
			}
			update_post_meta($id, '_k_state', isset($_POST['reopen']) ? 'open' : 'closed');
			$msg = $body ? 'Reply sent.' : 'Message updated.';
			break;
		case 'return':
			$to = sanitize_key($_POST['to'] ?? '');
			if ('korvra_return' !== get_post_type($id) || !in_array($to, ['approved', 'declined', 'received', 'closed'], true)) { break; }
			update_post_meta($id, '_k_state', $to);
			$u = get_userdata((int) get_post_field('post_author', $id));
			if ($u) { wp_mail($u->user_email, 'Your return is ' . $to, get_the_title($id) . "\n\nStatus: " . ucfirst($to) . ($txt('note') ? "\n\n" . $txt('note') : '')); }
			$msg = 'Return marked ' . $to . ' and the customer has been emailed.';
			break;
		case 'team':
			if (!$mgr) { wp_die('Only managers can change the team.', 403); }
			if (isset($_POST['remove'])) {
				$u = get_userdata($id);
				if ($u && ['korvra_staff'] === array_values($u->roles)) { $u->set_role('customer'); $msg = $u->display_name . ' no longer has staff access.'; }
				break;
			}
			$email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
			if (!is_email($email)) { $msg = 'Enter a valid email address.'; break; }
			$u = get_user_by('email', $email);
			if ($u) {
				if (array_diff($u->roles, ['customer', 'subscriber'])) { $msg = 'That person already has a team role.'; break; }
				$u->set_role('korvra_staff');
			} else {
				$new = wp_insert_user(['user_login' => $email, 'user_email' => $email, 'display_name' => $txt('name') ?: $email, 'first_name' => $txt('name'), 'user_pass' => wp_generate_password(24), 'role' => 'korvra_staff']);
				if (is_wp_error($new)) { $msg = $new->get_error_message(); break; }
				wp_new_user_notification($new, null, 'user');
			}
			$msg = 'Staff access given to ' . $email . '.';
	}
	set_transient('korvra_flash_' . get_current_user_id(), $msg, 60);
	wp_safe_redirect(wp_get_raw_referer() ?: korvra_staff_url()); exit;
}, 5);

/* ---------- Page ---------- */
function korvra_f($do, $id = 0) { return wp_nonce_field('korvra_staff_' . $do, '_wpnonce', true, false) . '<input type="hidden" name="korvra_staff" value="' . esc_attr($do) . '"><input type="hidden" name="id" value="' . (int) $id . '">'; }
function korvra_count($type, $state) { return count(get_posts(['post_type' => $type, 'post_status' => 'private', 'numberposts' => 200, 'fields' => 'ids', 'meta_key' => '_k_state', 'meta_value' => $state])); }
function korvra_pager($page, $pages) {
	if ($pages < 2) { return; }
	echo '<nav class="s-pager" aria-label="Pages">';
	if ($page > 1) { echo '<a href="' . esc_url(add_query_arg('pg', $page - 1)) . '">Newer</a>'; }
	echo '<span>' . (int) $page . ' of ' . (int) $pages . '</span>';
	if ($page < $pages) { echo '<a href="' . esc_url(add_query_arg('pg', $page + 1)) . '">Older</a>'; }
	echo '</nav>';
}

add_shortcode('korvra_staff', function () {
	if (!is_user_logged_in()) { ob_start(); echo '<div class="s-login"><h1>Staff sign in</h1>'; wc_print_notices(); woocommerce_login_form(['redirect' => korvra_staff_url()]); echo '</div>'; return ob_get_clean(); }
	if (!current_user_can('korvra_staff')) { return '<div class="s-login"><h1>Staff only</h1><p>Your account does not have staff access. Ask a manager to add you.</p><a class="btn" href="' . esc_url(home_url('/')) . '">Back to the shop</a></div>'; }
	$mgr = current_user_can('korvra_manage');
	$tabs = ['overview' => 'Overview', 'orders' => 'Orders', 'products' => 'Products', 'returns' => 'Returns', 'messages' => 'Messages', 'customers' => 'Customers'] + ($mgr ? ['team' => 'Team'] : []);
	$t = sanitize_key($_GET['tab'] ?? 'overview'); if (!isset($tabs[$t])) { $t = 'overview'; }
	$n = ['orders' => (int) wc_orders_count('processing'), 'returns' => korvra_count('korvra_return', 'requested'), 'messages' => korvra_count('korvra_message', 'open')];
	ob_start(); ?>
	<div class="staff"><aside class="s-side"><a class="s-logo" href="<?php echo esc_url(home_url('/')); ?>"><?php echo function_exists('korvra_logo') ? korvra_logo() : esc_html(get_bloginfo('name')); // phpcs:ignore ?></a>
		<nav aria-label="Staff"><?php foreach ($tabs as $k => $l) { printf('<a href="%s" %s>%s%s</a>', esc_url(korvra_staff_url(['tab' => $k])), $k === $t ? 'aria-current="page"' : '', esc_html($l), !empty($n[$k]) ? '<b>' . (int) $n[$k] . '</b>' : ''); } ?></nav>
		<div class="s-me"><span><?php echo esc_html(wp_get_current_user()->display_name); ?></span><a href="<?php echo esc_url(wp_logout_url(korvra_staff_url())); ?>">Sign out</a></div></aside>
	<div class="s-main"><header><h1><?php echo esc_html($tabs[$t]); ?></h1></header>
	<?php if ($m = get_transient('korvra_flash_' . get_current_user_id())) { delete_transient('korvra_flash_' . get_current_user_id()); echo '<p class="s-flash" role="status">' . esc_html($m) . '</p>'; }
	call_user_func('korvra_tab_' . $t, $mgr);
	echo '</div></div>';
	return ob_get_clean();
});

function korvra_order_rows($orders) {
	if (!$orders) { echo '<p class="s-none">No orders here.</p>'; return; }
	echo '<div class="k-scroll"><table class="s-table"><thead><tr><th>Order</th><th>Customer</th><th>Placed</th><th>Items</th><th>Total</th><th>Status</th></tr></thead><tbody>';
	foreach ($orders as $o) {
		printf('<tr><td><a href="%s">#%s</a></td><td>%s</td><td>%s</td><td>%d</td><td>%s</td><td><b class="k-st k-st--%s">%s</b></td></tr>', esc_url(korvra_staff_url(['tab' => 'orders', 'oid' => $o->get_id()])), esc_html($o->get_order_number()), esc_html(trim($o->get_formatted_billing_full_name()) ?: 'Guest'), esc_html($o->get_date_created() ? $o->get_date_created()->date_i18n('j M, H:i') : ''), (int) $o->get_item_count(), wp_kses_post($o->get_formatted_order_total()), esc_attr($o->get_status()), esc_html(KORVRA_ORDER_MOVES[$o->get_status()] ?? wc_get_order_status_name($o->get_status())));
	}
	echo '</tbody></table></div>';
}

function korvra_tab_overview($mgr) {
	$days = 30; $day = []; $now = current_datetime();
	for ($i = $days - 1; $i >= 0; $i--) { $day[$now->modify("-$i days")->format('Y-m-d')] = 0; }
	$rev = 0; $cnt = 0; $sets = 0;
	$page = 1;
	do {
		$batch = wc_get_orders(['status' => ['processing', 'completed', 'on-hold'], 'type' => 'shop_order', 'date_created' => '>=' . $now->modify('-' . ($days - 1) . ' days')->setTime(0, 0)->getTimestamp(), 'limit' => 200, 'page' => $page++]);
		foreach ($batch as $o) {
			$v = (float) $o->get_total() - (float) $o->get_total_refunded(); $d = $o->get_date_created()->date('Y-m-d');
			$rev += $v; $cnt++; if (isset($day[$d])) { $day[$d] += $v; }
			foreach ($o->get_fees() as $f) { if ($f->get_total() < 0) { $sets++; break; } }
		}
	} while (count($batch) === 200 && $page < 50);
	$low = wc_get_products(['type' => ['simple', 'variation'], 'stock_status' => ['instock', 'outofstock'], 'manage_stock' => true, 'limit' => -1]);
	$low = array_filter($low, fn($p) => $p->managing_stock() && $p->get_stock_quantity() <= 3);
	usort($low, fn($a, $b) => $a->get_stock_quantity() <=> $b->get_stock_quantity());
	echo '<div class="s-kpis">';
	if ($mgr) { printf('<div><span>Sales, last 30 days</span><strong>%s</strong></div><div><span>Average order</span><strong>%s</strong></div>', wp_kses_post(wc_price($rev)), wp_kses_post(wc_price($cnt ? $rev / $cnt : 0))); }
	printf('<div><span>Orders, last 30 days</span><strong>%d</strong></div><div><span>Orders with a set</span><strong>%d%%</strong></div><div><span>Waiting to ship</span><strong>%d</strong></div></div>', (int) $cnt, $cnt ? (int) round($sets / $cnt * 100) : 0, (int) wc_orders_count('processing'));
	if ($mgr) {
		$max = max(1, max($day));
		echo '<section class="s-card"><h2>Sales by day</h2>';
		if ($rev > 0) {
			echo '<div class="s-bars" role="img" aria-label="Sales for each of the last 30 days">';
			foreach ($day as $d => $v) { printf('<i style="--h:%s" title="%s: %s"></i>', esc_attr(round($v / $max, 3)), esc_attr(wp_date('j M', strtotime($d . ' 12:00'))), esc_attr(html_entity_decode(wp_strip_all_tags(wc_price($v))))); }
			$k = array_keys($day); printf('</div><div class="s-axis"><span>%s</span><span>Best day %s</span><span>Today</span></div>', esc_html(wp_date('j M', strtotime($k[0] . ' 12:00'))), wp_kses_post(wc_price($max)));
		} else { echo '<p class="s-none">Sales will chart here after the first order.</p>'; }
		echo '</section>';
	}
	echo '<div class="s-two"><section class="s-card"><h2>Ship next</h2>'; korvra_order_rows(wc_get_orders(['status' => 'processing', 'limit' => 6, 'orderby' => 'date', 'order' => 'ASC']));
	echo '</section><section class="s-card"><h2>Running low</h2>';
	if (!$low) { echo '<p class="s-none">Every size has more than three left.</p>'; }
	else { echo '<ul class="k-list">'; foreach (array_slice($low, 0, 8) as $p) { printf('<li><a href="%s">%s</a><span>%s</span><b class="%s">%d left</b></li>', esc_url(korvra_staff_url(['tab' => 'products', 'item' => $p->get_parent_id() ?: $p->get_id()])), esc_html(get_the_title($p->get_parent_id() ?: $p->get_id())), esc_html(strtoupper($p->get_attribute('pa_size'))), $p->get_stock_quantity() < 1 ? 's-bad' : '', (int) $p->get_stock_quantity()); } echo '</ul>'; }
	echo '</section></div>';
}

function korvra_tab_orders() {
	if ($id = absint($_GET['oid'] ?? 0)) {
		$o = wc_get_order($id);
		if (!$o instanceof WC_Order) { echo '<p class="s-none">Order not found.</p>'; return; } ?>
		<p><a class="link" href="<?php echo esc_url(korvra_staff_url(['tab' => 'orders'])); ?>">Back to orders</a></p>
		<div class="s-two s-two--wide"><section class="s-card"><h2>Order #<?php echo esc_html($o->get_order_number()); ?></h2>
		<ul class="s-items"><?php foreach ($o->get_items() as $it) { $p = $it->get_product(); echo '<li>' . ($p ? $p->get_image('woocommerce_gallery_thumbnail') : '') . '<div><b>' . esc_html($it->get_name()) . '</b><small>' . esc_html($p ? $p->get_sku() : '') . '</small></div><span>&times; ' . (int) $it->get_quantity() . '</span><span>' . wp_kses_post(wc_price($it->get_total())) . '</span></li>'; } // phpcs:ignore ?></ul>
		<?php foreach ($o->get_order_item_totals() as $r) { printf('<p class="k-row"><span>%s</span><span>%s</span></p>', esc_html(rtrim($r['label'], ':')), wp_kses_post($r['value'])); } ?>
		<h2>Notes</h2><ul class="s-notes"><?php foreach (wc_get_order_notes(['order_id' => $id, 'limit' => 12]) as $n) { printf('<li><p>%s</p><small>%s%s</small></li>', wp_kses_post($n->content), esc_html($n->date_created->date_i18n('j M, H:i')), $n->customer_note ? ', sent to customer' : ''); } ?></ul></section>
		<div><section class="s-card"><h2>Deliver to</h2><address><?php echo wp_kses_post($o->get_formatted_shipping_address() ?: $o->get_formatted_billing_address()); ?></address><p><?php echo esc_html($o->get_billing_email()); ?><br><?php echo esc_html($o->get_billing_phone()); ?></p><?php if ($o->get_customer_note()) { echo '<p><b>Customer note:</b> ' . esc_html($o->get_customer_note()) . '</p>'; } ?></section>
		<section class="s-card"><h2>Update</h2><form method="post" class="s-form"><?php echo korvra_f('order', $id); // phpcs:ignore ?>
		<label>Status<select name="to"><?php foreach (KORVRA_ORDER_MOVES as $k => $l) { printf('<option value="%s" %s>%s</option>', esc_attr($k), selected($o->get_status(), $k, false), esc_html($l)); } ?></select></label>
		<label>Tracking number (emailed to the customer)<input name="tracking" value="<?php echo esc_attr($o->get_meta('_korvra_tracking')); ?>"></label>
		<label>Private note<textarea name="note" rows="3"></textarea></label><button class="btn">Update order</button></form></section></div></div>
		<?php return;
	}
	$st = sanitize_key($_GET['status'] ?? ''); $q = sanitize_text_field(wp_unslash($_GET['q'] ?? '')); $pg = max(1, absint($_GET['pg'] ?? 1));
	echo '<form class="s-filter" method="get"><input type="hidden" name="tab" value="orders"><select name="status" aria-label="Status"><option value="">All orders</option>';
	foreach (wc_get_order_statuses() as $k => $l) { $k = substr($k, 3); printf('<option value="%s" %s>%s</option>', esc_attr($k), selected($st, $k, false), esc_html(KORVRA_ORDER_MOVES[$k] ?? $l)); }
	echo '</select><input name="q" type="search" placeholder="Order number, name or email" aria-label="Search orders" value="' . esc_attr($q) . '"><button class="btn btn--line">Search</button></form>';
	$a = ['type' => 'shop_order', 'limit' => 20, 'page' => $pg, 'paginate' => true, 'status' => $st ? [$st] : array_map(fn($s) => substr($s, 3), array_keys(wc_get_order_statuses()))];
	if ($q) { $ids = wc_order_search($q); $a['post__in'] = $ids ?: [0]; }
	$r = wc_get_orders($a);
	echo '<section class="s-card">'; korvra_order_rows($r->orders); echo '</section>'; korvra_pager($pg, $r->max_num_pages);
}

function korvra_tab_products($mgr) {
	if ($id = absint($_GET['item'] ?? 0)) {
		$p = wc_get_product($id); if (!$p) { echo '<p class="s-none">Product not found.</p>'; return; }
		$rows = $p->is_type('variable') ? array_filter(array_map('wc_get_product', $p->get_children())) : [$p]; $f = $rows ? reset($rows) : $p; ?>
		<p><a class="link" href="<?php echo esc_url(korvra_staff_url(['tab' => 'products'])); ?>">Back to products</a></p>
		<div class="s-two"><section class="s-card s-prod"><?php echo $p->get_image('woocommerce_single'); // phpcs:ignore ?></section><section class="s-card"><h2><?php echo esc_html($p->get_name()); ?></h2>
		<form method="post" class="s-form"><?php echo korvra_f('stock', $id); // phpcs:ignore ?>
		<?php if ($mgr) { ?><div class="s-pair"><label>Price ($)<input name="price" type="number" step="0.01" min="0" value="<?php echo esc_attr($f->get_regular_price()); ?>"></label><label>Sale price ($)<input name="sale" type="number" step="0.01" min="0" value="<?php echo esc_attr($f->get_sale_price()); ?>"></label></div><?php } ?>
		<fieldset class="s-stock"><legend>In stock</legend><?php foreach ($rows as $v) { if ($v->managing_stock()) { printf('<label>%s<input type="number" min="0" name="stock[%d]" value="%d"></label>', esc_html(strtoupper($v->get_attribute('pa_size')) ?: 'Quantity'), (int) $v->get_id(), (int) $v->get_stock_quantity()); } } ?></fieldset>
		<button class="btn">Save product</button> <?php if ($mgr) { echo '<a class="link" href="' . esc_url(get_edit_post_link($id)) . '">Edit photos and text</a>'; } ?></form></section></div>
		<?php return;
	}
	$q = sanitize_text_field(wp_unslash($_GET['q'] ?? '')); $pg = max(1, absint($_GET['pg'] ?? 1));
	echo '<form class="s-filter" method="get"><input type="hidden" name="tab" value="products"><input name="q" type="search" placeholder="Product name" aria-label="Search products" value="' . esc_attr($q) . '"><button class="btn btn--line">Search</button>' . ($mgr ? '<a class="btn" href="' . esc_url(admin_url('post-new.php?post_type=product')) . '">Add product</a>' : '') . '</form>';
	$r = wc_get_products(['limit' => 20, 'page' => $pg, 'paginate' => true, 'status' => 'publish', 's' => $q, 'orderby' => 'title', 'order' => 'ASC']);
	echo '<section class="s-card"><div class="k-scroll"><table class="s-table"><thead><tr><th></th><th>Product</th><th>Price</th><th>In stock</th><th>Sold</th></tr></thead><tbody>';
	foreach ($r->products as $p) {
		$s = $p->is_type('variable') ? array_sum(array_map(fn($c) => (int) get_post_meta($c, '_stock', true), $p->get_children())) : (int) $p->get_stock_quantity();
		printf('<tr><td class="s-th">%s</td><td><a href="%s">%s</a></td><td>%s</td><td>%d</td><td>%d</td></tr>', $p->get_image('woocommerce_gallery_thumbnail'), esc_url(korvra_staff_url(['tab' => 'products', 'item' => $p->get_id()])), esc_html($p->get_name()), wp_kses_post($p->get_price_html()), $s, (int) $p->get_total_sales()); // phpcs:ignore
	}
	echo '</tbody></table></div></section>'; korvra_pager($pg, $r->max_num_pages);
}

function korvra_inbox($type, $open, $draw, $empty) {
	$all = isset($_GET['all']); $k = 'korvra_message' === $type ? 'messages' : 'returns';
	printf('<p class="s-switch"><a href="%s" %s>Open</a><a href="%s" %s>All</a></p>', esc_url(korvra_staff_url(['tab' => $k])), $all ? '' : 'aria-current="true"', esc_url(korvra_staff_url(['tab' => $k, 'all' => 1])), $all ? 'aria-current="true"' : '');
	$a = ['post_type' => $type, 'post_status' => 'private', 'numberposts' => 60];
	if (!$all) { $a['meta_query'] = [['key' => '_k_state', 'value' => $open, 'compare' => 'IN']]; }
	$ps = get_posts($a);
	if (!$ps) { echo '<p class="s-none">' . esc_html($empty) . '</p>'; }
	foreach ($ps as $p) { echo '<section class="s-card s-msg">'; $draw($p); echo '</section>'; }
}
function korvra_tab_messages() {
	korvra_inbox('korvra_message', ['open'], function ($p) {
		$st = $p->_k_state; printf('<header><h2>%s</h2><b class="k-st k-st--%s">%s</b></header><p><small>%s, %s%s</small></p><p>%s</p>', esc_html($p->post_title), esc_attr($st), esc_html(ucfirst($st)), esc_html($p->_k_email), esc_html(get_the_date('j M, H:i', $p)), $p->_k_order ? ', order ' . esc_html($p->_k_order) : '', nl2br(esc_html($p->post_content)));
		foreach (get_post_meta($p->ID, '_k_reply') as $r) { printf('<blockquote><p>%s</p><small>%s, %s</small></blockquote>', nl2br(esc_html($r['text'])), esc_html($r['by']), esc_html(wp_date('j M, H:i', $r['t']))); }
		echo '<form method="post" class="s-form">' . korvra_f('message', $p->ID); // phpcs:ignore
		if ('open' === $st) { echo '<label>Reply by email<textarea name="reply" rows="3"></textarea></label><button class="btn">Send reply and close</button> <button class="link" onclick="this.form.reply.value=\'\'">Close without replying</button>'; } else { echo '<button class="link" name="reopen" value="1">Reopen</button>'; }
		echo '</form>';
	}, 'No open messages.');
}
function korvra_tab_returns() {
	korvra_inbox('korvra_return', ['requested', 'approved', 'received'], function ($p) {
		$st = $p->_k_state; $next = ['requested' => ['approved' => 'Approve', 'declined' => 'Decline'], 'approved' => ['received' => 'Mark received'], 'received' => ['closed' => 'Close, all settled']][$st] ?? [];
		$u = get_userdata($p->post_author);
		printf('<header><h2>%s</h2><b class="k-st k-st--%s">%s</b></header><p><small>%s, %s</small></p><p>%s. Reason: %s.</p><p>%s</p><p><a class="link" href="%s">Open order</a></p>', esc_html($p->post_title), esc_attr($st), esc_html(ucfirst($st)), esc_html($u ? $u->user_email : 'Deleted account'), esc_html(get_the_date('j M, H:i', $p)), esc_html($p->_k_want), esc_html($p->_k_reason), nl2br(esc_html($p->post_content)), esc_url(korvra_staff_url(['tab' => 'orders', 'oid' => $p->_k_order])));
		if ($next) { echo '<form method="post" class="s-form">' . korvra_f('return', $p->ID) . '<label>Note to the customer<textarea name="note" rows="2"></textarea></label>'; foreach ($next as $k => $l) { printf('<button class="btn %s" name="to" value="%s">%s</button> ', 'declined' === $k ? 'btn--line' : '', esc_attr($k), esc_html($l)); } echo '</form>'; } // phpcs:ignore
	}, 'No returns waiting.');
}
function korvra_tab_customers($mgr) {
	$q = sanitize_text_field(wp_unslash($_GET['q'] ?? '')); $pg = max(1, absint($_GET['pg'] ?? 1));
	echo '<form class="s-filter" method="get"><input type="hidden" name="tab" value="customers"><input name="q" type="search" placeholder="Name or email" aria-label="Search customers" value="' . esc_attr($q) . '"><button class="btn btn--line">Search</button></form>';
	$r = new WP_User_Query(['role' => 'customer', 'number' => 20, 'paged' => $pg, 'search' => $q ? "*$q*" : '', 'search_columns' => ['user_email', 'display_name'], 'orderby' => 'registered', 'order' => 'DESC']);
	if (!$r->get_results()) { echo '<p class="s-none">No customers found.</p>'; return; }
	echo '<section class="s-card"><div class="k-scroll"><table class="s-table"><thead><tr><th>Customer</th><th>Email</th><th>Joined</th><th>Orders</th>' . ($mgr ? '<th>Spent</th>' : '') . '<th>Points</th><th>Sizes</th></tr></thead><tbody>';
	foreach ($r->get_results() as $u) { printf('<tr><td>%s</td><td>%s</td><td>%s</td><td>%d</td>%s<td>%d</td><td>%s</td></tr>', esc_html($u->display_name), esc_html($u->user_email), esc_html(wp_date('j M Y', strtotime($u->user_registered))), (int) wc_get_customer_order_count($u->ID), $mgr ? '<td>' . wp_kses_post(wc_price(wc_get_customer_total_spent($u->ID))) . '</td>' : '', (int) korvra_points($u->ID), esc_html(implode(' / ', array_filter([get_user_meta($u->ID, '_korvra_size_top', true), get_user_meta($u->ID, '_korvra_size_bottom', true)])) ?: 'Not set')); }
	echo '</tbody></table></div></section>'; korvra_pager($pg, (int) ceil($r->get_total() / 20));
}
function korvra_tab_team($mgr) {
	if (!$mgr) { return; }
	echo '<section class="s-card"><h2>Add someone</h2><p>Staff can ship orders, change stock, answer messages and handle returns. They cannot see sales totals, change prices or manage the team.</p><form method="post" class="s-form s-form--row">' . korvra_f('team') . '<label>Name<input name="name" required></label><label>Email<input name="email" type="email" required></label><button class="btn">Send invite</button></form></section><section class="s-card"><h2>People</h2><ul class="k-list">'; // phpcs:ignore
	foreach (get_users(['role__in' => ['administrator', 'shop_manager', 'korvra_staff']]) as $u) {
		$staff = ['korvra_staff'] === array_values($u->roles);
		printf('<li><b>%s</b><span>%s</span><span>%s</span>%s</li>', esc_html($u->display_name), esc_html($u->user_email), $staff ? 'Staff' : 'Manager', $staff ? '<form method="post">' . korvra_f('team', $u->ID) . '<button class="link" name="remove" value="1">Remove access</button></form>' : ''); // phpcs:ignore
	}
	echo '</ul></section>';
}
