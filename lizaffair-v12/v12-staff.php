<?php
/* Lizaffair v12 — staff availability editor + CSV import */
if (!defined('ABSPATH')) exit;

add_action('rest_api_init', function () {
	register_rest_route('liz/v1', '/staff/v12/availability', [
		['methods' => 'GET', 'callback' => 'liz12_avail_get', 'permission_callback' => 'lizb_can'],
		['methods' => 'POST', 'callback' => 'liz12_avail_save', 'permission_callback' => 'lizb_can'],
	]);
	register_rest_route('liz/v1', '/staff/v12/import', ['methods' => 'POST', 'callback' => 'liz12_import', 'permission_callback' => 'lizb_can']);
});

add_filter('script_loader_tag', function ($tag, $h, $src) {
	if (strpos($src, '/assets/v2-staff.js') === false) return $tag;
	return '<script src="' . esc_url(LIZB_URL . 'assets/v12-staff.js?ver=' . LIZ12_VER) . '"></script>' . "\n" . $tag;
}, 10, 3);

function liz12_days() { return ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday']; }

function liz12_avail_get() {
	$h = [];
	foreach (liz12_days() as $d => $n) $h[$d] = ['open' => false, 'from' => '09:00', 'to' => '21:00'];
	foreach (lizb_lines('hours') as $l) { $d = strtolower($l[0] ?? ''); if (isset($h[$d]) && !empty($l[1]) && !empty($l[2])) $h[$d] = ['open' => true, 'from' => $l[1], 'to' => $l[2]]; }
	$c = [];
	foreach (lizb_lines('closed_dates') as $l) $c[] = ['date' => $l[0], 'note' => $l[1] ?? ''];
	return ['hours' => $h, 'closed' => $c, 'step' => (int) lizb_opt('slot_step'), 'capacity' => (int) lizb_opt('capacity'), 'lead' => (int) lizb_opt('lead_minutes')];
}

function liz12_avail_save(WP_REST_Request $r) {
	$s = get_option('lizb_settings', []);
	if (!is_array($s)) $s = [];
	$tm = fn($t) => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $t);
	$hours = (array) $r['hours']; $lines = [];
	foreach (liz12_days() as $d => $n) {
		$x = (array) ($hours[$d] ?? []);
		if (!empty($x['open'])) {
			if (!$tm($x['from'] ?? '') || !$tm($x['to'] ?? '') || $x['from'] >= $x['to']) return lizb_err("$n: closing time must be after opening time.");
			$lines[] = "$d|{$x['from']}|{$x['to']}";
		}
	}
	$s['hours'] = implode("\n", $lines);
	$cl = [];
	foreach ((array) $r['closed'] as $c) {
		$c = (array) $c; $d = trim((string) ($c['date'] ?? ''));
		if (!preg_match('/^(\d{4}-)?\d{2}-\d{2}$/', $d)) continue;
		$note = trim(str_replace(['|', "\n", "\r"], ' ', sanitize_text_field((string) ($c['note'] ?? ''))));
		$cl[$d] = $d . ($note !== '' ? "|$note" : '');
	}
	$s['closed_dates'] = implode("\n", array_values($cl));
	foreach (['step' => 'slot_step', 'capacity' => 'capacity', 'lead' => 'lead_minutes'] as $in => $k) {
		if (isset($r[$in]) && is_numeric($r[$in])) $s[$k] = max($in === 'lead' ? 0 : 1, min(1440, (int) $r[$in]));
	}
	update_option('lizb_settings', $s);
	lizb_log('staff', wp_get_current_user()->display_name . ' updated availability');
	return ['ok' => true];
}

/* ---------- Import ---------- */
function liz12_import(WP_REST_Request $r) {
	$rows = (array) $r['rows'];
	if (count($rows) > 200) return lizb_err('Send at most 200 rows at a time.');
	$type = $r['type'] === 'bookings' ? 'bookings' : 'clients';
	$res = ['added' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
	foreach ($rows as $i => $row) {
		$row = array_map(fn($v) => is_scalar($v) ? trim((string) $v) : '', (array) $row);
		try { $res[$type === 'bookings' ? liz12_imp_booking($row) : liz12_imp_client($row)]++; }
		catch (Exception $e) { $res['skipped']++; if (count($res['errors']) < 25) $res['errors'][] = 'Row ' . ((int) $r['offset'] + $i + 2) . ': ' . $e->getMessage(); }
	}
	if ($res['added'] || $res['updated']) lizb_log('staff', wp_get_current_user()->display_name . " imported $type: {$res['added']} added, {$res['updated']} updated");
	return $res;
}
function liz12_pn($p) { $d = preg_replace('/\D/', '', (string) $p); if (strlen($d) === 11 && $d[0] === '0') $d = '234' . substr($d, 1); return $d; }
function liz12_name($x) { $n = $x['name'] ?? ''; if ($n === '') $n = trim(($x['first'] ?? '') . ' ' . ($x['last'] ?? '')); return sanitize_text_field($n); }
function liz12_date($s) {
	$s = trim((string) $s); if ($s === '') return '';
	if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/', $s, $m)) return checkdate($m[2], $m[3], $m[1]) ? sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) : '';
	if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{2,4})/', $s, $m)) {
		$y = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3]; [$d, $mo] = (int) $m[2] > 12 ? [$m[2], $m[1]] : [$m[1], $m[2]];
		return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : '';
	}
	$t = strtotime($s); return $t ? date('Y-m-d', $t) : '';
}
function liz12_time($s) {
	if (!preg_match('/(\d{1,2})[:.](\d{2})\s*([ap]\.?m\.?)?|(\d{1,2})\s*([ap]\.?m\.?)/i', (string) $s, $m)) return '';
	$h = (int) ($m[1] !== '' ? $m[1] : $m[4]); $i = $m[1] !== '' ? (int) $m[2] : 0; $ap = strtolower(str_replace('.', '', ($m[3] ?? '') ?: ($m[5] ?? '')));
	if ($ap === 'pm' && $h < 12) $h += 12; if ($ap === 'am' && $h === 12) $h = 0;
	return $h < 24 && $i < 60 ? sprintf('%02d:%02d', $h, $i) : '';
}
function liz12_money($s) { $d = preg_replace('/[^\d.]/', '', (string) $s); return $d === '' ? null : (int) round((float) $d); }
function liz12_mins($s) { $s = strtolower((string) $s); if ($s === '') return 0; $h = preg_match('/(\d+(?:\.\d+)?)\s*h/', $s, $a) ? (float) $a[1] : 0; $m = preg_match('/(\d+)\s*m/', $s, $b) ? (int) $b[1] : 0; return ($h || $m) ? (int) round($h * 60 + $m) : (int) $s; }

function liz12_client($name, $email, $phone) {
	$email = sanitize_email($email); $phone = sanitize_text_field($phone); $pn = liz12_pn($phone);
	if (!is_email($email)) {
		if (strlen($pn) < 7) return [0, false];
		foreach (['liz_phone_n' => $pn, 'liz_phone' => $phone] as $k => $v) { $u = get_users(['meta_key' => $k, 'meta_value' => $v, 'number' => 1, 'fields' => 'ID']); if ($u) return [(int) $u[0], false]; }
		$email = 'p' . $pn . '@noemail.invalid';
	}
	[$uid, $new] = lizb_get_or_create_client($email, $name, $phone);
	if ($uid) {
		if ($pn) update_user_meta($uid, 'liz_phone_n', $pn);
		if ($new) { update_user_meta($uid, 'liz_import', time()); if (strpos($email, '@noemail.invalid')) update_user_meta($uid, 'liz_noemail', 1); }
	}
	return [$uid, $new];
}

function liz12_imp_client($x) {
	$name = liz12_name($x);
	if (mb_strlen($name) < 2) throw new Exception('No name');
	[$uid, $new] = liz12_client($name, $x['email'] ?? '', $x['phone'] ?? '');
	if (!$uid) throw new Exception('Needs an email or phone number');
	$bd = liz12_date($x['birthday'] ?? '');
	if ($bd && !get_user_meta($uid, 'liz_birthday', true)) update_user_meta($uid, 'liz_birthday', $bd);
	$note = sanitize_textarea_field($x['note'] ?? '');
	if ($note !== '') { $old = (string) get_user_meta($uid, 'liz_staff_note', true); if (strpos($old, $note) === false) update_user_meta($uid, 'liz_staff_note', trim($old . "\n" . $note)); }
	return $new ? 'added' : 'updated';
}

function liz12_svc($all, $p) {
	$k = fn($s) => preg_replace('/[^a-z0-9]/', '', strtolower($s)); $n = $k($p);
	if ($n === '') return null;
	foreach ($all as $id => $s) if ($k($s['name']) === $n) return $id;
	foreach ($all as $id => $s) { $sn = $k($s['name']); if ($sn && (strpos($n, $sn) !== false || strpos($sn, $n) !== false)) return $id; }
	return null;
}

function liz12_imp_booking($x) {
	$date = liz12_date($x['date'] ?? '');
	if (!$date) throw new Exception('Date not recognised');
	$time = liz12_time($x['time'] ?? '') ?: liz12_time(preg_replace('/^\S+\s*/', '', $x['date'] ?? '')) ?: '09:00';
	$name = liz12_name($x);
	if (mb_strlen($name) < 2) throw new Exception('No client name');
	$svcTxt = sanitize_text_field($x['service'] ?? '');
	$key = md5(strtolower("$date|$time|$name|$svcTxt"));
	if (get_posts(['post_type' => 'liz_booking', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_import_key', 'meta_value' => $key])) return 'skipped';
	[$uid] = liz12_client($name, $x['email'] ?? '', $x['phone'] ?? '');
	$all = lizb_services(); $svc = []; $dur = 0;
	foreach (array_filter(array_map('trim', preg_split('/\s*[,;+|]\s*/', $svcTxt))) as $p) {
		$m = liz12_svc($all, $p);
		if ($m !== null) { $s = $all[$m]; $svc[] = ['id' => $m, 'name' => $s['name'], 'price' => $s['price'], 'cat' => $s['cat']]; $dur += (int) $s['duration']; }
		else { $svc[] = ['id' => 0, 'name' => $p, 'price' => 0, 'cat' => '']; $dur += 60; }
	}
	if (!$svc) { $svc[] = ['id' => 0, 'name' => 'Appointment', 'price' => 0, 'cat' => '']; $dur = 60; }
	$md = liz12_mins($x['duration'] ?? ''); if ($md > 0 && $md < 720) $dur = $md;
	$price = liz12_money($x['price'] ?? ''); $total = $price !== null ? $price : array_sum(array_column($svc, 'price'));
	$branch = array_key_first(lizb_branches());
	foreach (lizb_branches() as $bk => $bn) if (!empty($x['branch']) && stripos($x['branch'], $bn) !== false) $branch = $bk;
	$tz = lizb_tz(); $ts = (new DateTimeImmutable("$date $time", $tz))->getTimestamp(); $past = $ts < time();
	$st = strtolower($x['status'] ?? '');
	$status = strpos($st, 'cancel') !== false ? 'cancelled' : (preg_match('/no.?show|missed/', $st) ? 'no_show' : ($past ? 'completed' : (strpos($st, 'pend') !== false ? 'pending' : 'confirmed')));
	$ps = strtolower($x['paid'] ?? '');
	$paid = $ps !== '' ? (strpos($ps, 'unpaid') === false && preg_match('/paid|yes|true|1|complete/', $ps)) : $status === 'completed';
	$ref = 'LZ' . strtoupper(wp_generate_password(8, false));
	$id = wp_insert_post(['post_type' => 'liz_booking', 'post_status' => 'publish', 'post_title' => "$name · " . implode(' + ', array_column($svc, 'name')) . " · $date $time"]);
	if (!$id || is_wp_error($id)) throw new Exception('Could not save');
	$meta = ['_ref' => $ref, '_status' => $status, '_pay_status' => $paid ? 'paid' : 'unpaid', '_pay_method' => 'spa', '_services' => $svc, '_products' => [],
		'_date' => $date, '_time' => $time, '_duration' => $dur, '_branch' => $branch, '_start_ts' => $ts, '_total' => $total, '_paid' => $paid ? $total : 0,
		'_user' => (int) $uid, '_name' => $name, '_email' => sanitize_email($x['email'] ?? ''), '_phone' => sanitize_text_field($x['phone'] ?? ''), '_notes' => '',
		'_staff_note' => sanitize_textarea_field($x['note'] ?? ''), '_created_ts' => time(), '_source' => 'import', '_import_key' => $key,
		'_cats' => implode(',', array_unique(array_filter(array_column($svc, 'cat')))), '_sent_confirm' => time()];
	if ($past) $meta += ['_sent_reminder' => time(), '_sent_followup' => time(), '_sent_rebook' => time()];
	foreach ($meta as $k => $v) update_post_meta($id, $k, $v);
	return 'added';
}
