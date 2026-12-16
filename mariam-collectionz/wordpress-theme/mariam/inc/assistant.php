<?php
if (!defined('ABSPATH')) exit;

/* ---------- Mariam style assistant (built into the site, no outside service) ---------- */

function mc_ai_products() {
    $out = get_transient('mc_ai_products');
    if (is_array($out)) return $out;
    $out = [];
    $o = 0;
    foreach (wc_get_products(['limit' => -1, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC']) as $p) {
        if (!$p->is_in_stock()) continue;
        $cats = wp_get_post_terms($p->get_id(), 'product_cat', ['fields' => 'names']);
        if (is_wp_error($cats)) $cats = [];
        $out[] = [
            'n' => $p->get_name(),
            'p' => (float) $p->get_price(),
            'u' => get_permalink($p->get_id()),
            'i' => (string) wp_get_attachment_image_url($p->get_image_id(), 'woocommerce_thumbnail'),
            't' => strtolower($p->get_name() . ' ' . wp_strip_all_tags($p->get_short_description()) . ' ' . implode(' ', $cats)),
            's' => (int) get_post_meta($p->get_id(), 'total_sales', true),
            'o' => $o++,
        ];
    }
    set_transient('mc_ai_products', $out, HOUR_IN_SECONDS);
    return $out;
}
foreach (['save_post_product', 'woocommerce_product_set_stock', 'woocommerce_variation_set_stock'] as $h) {
    add_action($h, function () { delete_transient('mc_ai_products'); });
}

function mc_ai_money($v) { return '₦' . number_format((float) $v); }

function mc_ai_has($q, $words) {
    foreach ((array) $words as $w) {
        if (preg_match('/(^|[^a-z])' . preg_quote($w, '/') . '/u', $q)) return true;
    }
    return false;
}

function mc_ai_budget($q) {
    if (!preg_match_all('/(\d[\d,]*(?:\.\d+)?)\s*(k|m|million|thousand|naira)?/u', $q, $m, PREG_SET_ORDER)) return [0, 0];
    $vals = [];
    foreach ($m as $x) {
        $v = (float) str_replace(',', '', $x[1]);
        $u = $x[2] ?? '';
        if ($u === 'k' || $u === 'thousand') $v *= 1000;
        elseif ($u === 'm' || $u === 'million') $v *= 1000000;
        if ($v >= 5000) $vals[] = $v;
    }
    if (!$vals) return [0, 0];
    sort($vals);
    if (count($vals) >= 2) return [$vals[0], end($vals)];
    if (mc_ai_has($q, ['above', 'over', 'more than', 'at least', 'minimum'])) return [$vals[0], 0];
    return [0, $vals[0]];
}

function mc_ai_size($q) {
    $t = ['XS' => [34, 27, 37], 'S' => [36, 29, 39], 'M' => [38, 31, 41], 'L' => [41, 34, 44], 'XL' => [44, 37, 47], '2XL' => [47, 40, 50], '3XL' => [50, 43, 53]];
    $cm = mc_ai_has($q, ['cm', 'centimet']);
    $got = [];
    foreach (['chest' => 0, 'bust' => 0, 'waist' => 1, 'hip' => 2] as $k => $i) {
        if (preg_match('/' . $k . '[a-z]*[^0-9]{0,10}(\d{2,3}(?:\.\d)?)/u', $q, $m)) {
            $v = (float) $m[1];
            if ($cm || $v > 60) $v = $v / 2.54;
            $got[$i] = $v;
        }
    }
    if (!$got) return null;
    $keys = array_keys($t);
    $best = 0;
    foreach ($got as $i => $v) {
        $pos = count($keys);
        foreach ($keys as $j => $s) { if ($v <= $t[$s][$i]) { $pos = $j; break; } }
        $best = max($best, $pos);
    }
    return $best >= count($keys) ? 'custom' : $keys[$best];
}

function mc_ai_pick($q, $n = 3) {
    [$min, $max] = mc_ai_budget($q);
    $terms = [];
    $occ = [
        'occasion' => ['wedding', 'owambe', 'party', 'introduction', 'engagement', 'birthday', 'dinner', 'event', 'reception', 'celebration', 'gala', 'anniversary', 'naming'],
        'kaftan'   => ['sallah', 'eid', 'jummah', 'jumat', 'church', 'mosque', 'modest', 'comfortable', 'loose', 'relaxed', 'pregnan', 'maternity'],
        'set'      => ['office', 'work', 'casual', 'everyday', 'travel', 'brunch', 'outing', 'two piece', 'two-piece', 'matching'],
    ];
    foreach ($occ as $c => $ws) { if (mc_ai_has($q, $ws)) $terms[$c] = 3; }
    $syn = [
        'gown' => 'gown', 'dress' => 'dress', 'kaftan' => 'kaftan', 'caftan' => 'kaftan', 'boubou' => 'kaftan', 'bubu' => 'kaftan', 'abaya' => 'kaftan',
        'set' => 'set', 'suit' => 'suit', 'trouser' => 'trouser', 'pant' => 'trouser', 'skirt' => 'skirt', 'peplum' => 'peplum', 'tunic' => 'tunic',
        'cape' => 'cape', 'lace' => 'lace', 'organza' => 'organza', 'bead' => 'bead', 'fringe' => 'fringe', 'stripe' => 'stripe', 'corset' => 'corset',
        'palazzo' => 'palazzo', 'sleeve' => 'sleeve', 'kente' => 'kente',
        'pink' => 'pink', 'rose' => 'pink', 'blue' => 'blue', 'indigo' => 'indigo', 'navy' => 'blue', 'green' => 'green', 'teal' => 'teal',
        'gold' => 'gold', 'mustard' => 'mustard', 'yellow' => 'yellow', 'orange' => 'orange', 'red' => 'red', 'wine' => 'wine', 'burgundy' => 'wine',
        'purple' => 'purple', 'lilac' => 'lilac', 'black' => 'black', 'white' => 'white', 'cream' => 'cream', 'grey' => 'grey', 'gray' => 'grey',
        'brown' => 'brown', 'cocoa' => 'cocoa', 'silver' => 'silver',
    ];
    foreach ($syn as $w => $t) { if (mc_ai_has($q, [$w])) $terms[$t] = max($terms[$t] ?? 0, 2); }
    $L = [];
    foreach (mc_ai_products() as $p) {
        if ($max && $p['p'] > $max) continue;
        if ($min && $p['p'] < $min) continue;
        $sc = 0;
        foreach ($terms as $t => $w) { if (strpos($p['t'], $t) !== false) $sc += $w; }
        if ($terms && !$sc) continue;
        $p['sc'] = $sc;
        $L[] = $p;
    }
    $new = mc_ai_has($q, ['new', 'latest', 'recent', 'just in']);
    usort($L, fn($a, $b) => $new ? [$b['sc'], $a['o']] <=> [$a['sc'], $b['o']] : [$b['sc'], $b['s'], $a['o']] <=> [$a['sc'], $a['s'], $b['o']]);
    return ['p' => array_slice($L, 0, $n), 'terms' => $terms, 'min' => $min, 'max' => $max];
}

function mc_ai_answer($raw) {
    $q = strtolower(trim(wp_strip_all_tags((string) $raw)));
    $q = preg_replace('/\s+/', ' ', $q);
    $phone = defined('MC_PHONE') ? MC_PHONE : '';
    $tel = 'tel:+234' . ltrim($phone, '0');
    $shop = wc_get_page_permalink('shop');
    $chips = ['Find an owambe look', 'What size am I?', 'Delivery fees', 'How do I pay?', 'Track my order'];
    $R = ['t' => [], 'p' => [], 'l' => [], 'c' => []];

    if ($q === '' || preg_match('/^(hi|hello|hey|hiya|good (morning|afternoon|evening)|ekaro|bawo|start)( there)?[ !.]*$/u', $q)) {
        $R['t'][] = 'Hi, I’m the Mariam style assistant. Tell me the occasion, your budget, a colour or your measurements, and I’ll pick pieces for you.';
        $R['t'][] = 'I can also help with sizes, delivery, payment and your orders.';
        $R['c'] = $chips;
        return $R;
    }
    if (strlen($q) < 25 && mc_ai_has($q, ['thank', 'ok', 'great', 'cool', 'nice', 'alright'])) {
        $R['t'][] = 'You’re welcome. Ask me anything else about our pieces, or tap below.';
        $R['c'] = $chips;
        return $R;
    }

    // orders
    if (mc_ai_has($q, ['track', 'my order', 'order status', 'where is my', 'shipped', 'dispatched', 'order number'])) {
        if (is_user_logged_in()) {
            $o = wc_get_orders(['customer_id' => get_current_user_id(), 'limit' => 1, 'orderby' => 'date', 'order' => 'DESC']);
            if ($o) {
                $o = $o[0];
                $R['t'][] = sprintf('Your latest order, number %s from %s, is %s.', $o->get_order_number(), wc_format_datetime($o->get_date_created(), 'j M Y'), strtolower(wc_get_order_status_name($o->get_status())));
                $R['t'][] = 'Every update shows in My orders.';
            } else {
                $R['t'][] = 'I can’t see any orders on your account yet. Once you order, every update shows in My orders.';
            }
        } else {
            $R['t'][] = 'Sign in with the email you ordered with, and My orders shows your order from paid to delivered.';
        }
        $R['l'][] = ['My orders', wc_get_account_endpoint_url('orders')];
        $R['l'][] = ['Call ' . $phone, $tel];
        return $R;
    }

    // size from measurements
    $sz = mc_ai_size($q);
    if ($sz) {
        if ($sz === 'custom') {
            $R['t'][] = 'Your measurements are above our 3XL, so a made-to-measure piece will fit you best.';
            $R['t'][] = 'Call us on ' . $phone . ' and we’ll make any piece to your size.';
            $R['l'][] = ['Call ' . $phone, $tel];
        } else {
            $R['t'][] = 'Going by our size guide, I’d pick ' . (in_array($sz, ['2XL', '3XL'], true) ? 'a ' : 'an ') . $sz . '.';
            $R['t'][] = 'If you’re between two sizes, go for the bigger one. You can also have any piece made to measure.';
            $R['l'][] = ['Size guide', home_url('/size-guide/')];
            $R['c'] = ['Find an owambe look', 'Show me kaftans', 'Delivery fees'];
        }
        return $R;
    }

    // returns
    if (mc_ai_has($q, ['return', 'exchange', 'refund', 'swap', 'doesn’t fit', 'doesnt fit', 'does not fit', 'too big', 'too small'])) {
        $R['t'][] = 'Unworn pieces with their tags can be exchanged within 7 days of delivery. Custom and made-to-order pieces are final sale.';
        $R['t'][] = 'Call us on ' . $phone . ' to arrange an exchange.';
        $R['l'][] = ['Shipping & returns', home_url('/shipping-returns/')];
        $R['l'][] = ['Call ' . $phone, $tel];
        return $R;
    }

    // payment
    if (mc_ai_has($q, ['pay', 'transfer', 'bank', 'card', 'paystack', 'ussd', 'instal', 'deposit', 'how much do i'])) {
        $gw = WC()->payment_gateways() ? WC()->payment_gateways()->get_available_payment_gateways() : [];
        if (isset($gw['paystack'])) {
            $R['t'][] = 'At checkout you can pay by card, bank transfer or USSD through Paystack, or by direct bank transfer. Your order confirmation comes straight away.';
        } else {
            $R['t'][] = 'You pay by bank transfer at checkout. We confirm your payment and then get your order ready to ship.';
        }
        $R['t'][] = 'The currency menu shows prices in dollars, pounds or euros as a guide. You are charged in naira.';
        $R['l'][] = ['Go to my bag', wc_get_cart_url()];
        $R['l'][] = ['Call ' . $phone, $tel];
        return $R;
    }

    // delivery
    $states = WC()->countries->get_states('NG');
    $names = [];
    foreach ((array) $states as $code => $name) { $names[strtolower($name)] = $code; }
    $names += ['fct' => 'FC', 'port harcourt' => 'RI', 'ibadan' => 'OY', 'abeokuta' => 'OG', 'ikeja' => 'LA', 'lekki' => 'LA', 'benin' => 'ED', 'warri' => 'DE', 'asaba' => 'DE',
        'calabar' => 'CR', 'uyo' => 'AK', 'jos' => 'PL', 'ilorin' => 'KW', 'owerri' => 'IM', 'onitsha' => 'AN', 'awka' => 'AN', 'yenagoa' => 'BY', 'akure' => 'ON', 'osogbo' => 'OS', 'ado ekiti' => 'EK'];
    $st = null;
    foreach ($names as $nm => $code) { if (mc_ai_has($q, [$nm])) { $st = [$code, $nm]; break; } }
    $abroad = mc_ai_has($q, ['uk', 'united kingdom', 'england', 'london', 'scotland', 'usa', 'united states', 'america', 'abroad', 'international', 'outside nigeria', 'overseas']);
    if ($st || $abroad || mc_ai_has($q, ['deliver', 'shipping', 'ship ', 'ship?', 'send to', 'fee', 'pickup', 'pick up', 'pick-up', 'courier', 'how long', 'arrive'])) {
        if ($abroad) {
            $R['t'][] = 'We deliver to the UK and the US. The fee is worked out from the weight of your order and shown at checkout when you enter your address.';
        } elseif ($st && $st[0] === 'FC') {
            $R['t'][] = 'In Abuja you can pick up your order for free, or get home delivery for ₦4,000.';
        } elseif ($st) {
            $fee = in_array($st[0], ['AB', 'AN', 'EB', 'EN', 'IM', 'AK', 'BY', 'CR', 'DE', 'ED', 'RI'], true) ? 8000 : 5000;
            $R['t'][] = 'Delivery to ' . ucwords($st[1]) . ' is ' . mc_ai_money($fee) . '.';
        } else {
            $R['t'][] = 'Delivery is ₦5,000 to the South West, the North and the Middle Belt, and ₦8,000 to the South East and South South. In Abuja, pickup is free or home delivery is ₦4,000.';
            $R['t'][] = 'UK and US delivery is priced by weight at checkout.';
        }
        if (!$abroad) $R['t'][] = 'Delivery is free anywhere in Nigeria on orders over ' . mc_free_txt() . '.';
        if (mc_ai_has($q, ['how long', 'when', 'days', 'arrive', 'fast', 'urgent'])) $R['t'][] = 'For the delivery time to your area, call us on ' . $phone . '.';
        $R['l'][] = ['Shipping & returns', home_url('/shipping-returns/')];
        $R['c'] = ['How do I pay?', 'What size am I?', 'Show me best sellers'];
        return $R;
    }

    // made to measure, group orders
    if (mc_ai_has($q, ['custom', 'made to measure', 'made-to-measure', 'tailor', 'bespoke', 'alter', 'my own fabric', 'bulk', 'aso ebi', 'asoebi', 'aso-ebi', 'bridal party', 'bridesmaid', 'group order', 'wholesale', 'resell'])) {
        $R['t'][] = 'Yes, we make pieces to your measurements, and we take aso ebi, bridal party and group orders.';
        $R['t'][] = 'Call us on ' . $phone . ' or send the details on our contact page, and we’ll take it from there.';
        $R['l'][] = ['Call ' . $phone, $tel];
        $R['l'][] = ['Contact page', home_url('/contact/')];
        return $R;
    }

    // size help
    if (mc_ai_has($q, ['size', 'fit', 'measure', 'bust', 'waist', 'hip', 'plus', 'xl', 'xs'])) {
        $R['t'][] = 'We make sizes XS to 3XL. Tell me your bust, waist and hip in inches, like “bust 40, waist 33, hip 44”, and I’ll tell you your size.';
        $R['t'][] = 'Any piece can also be made to measure.';
        $R['l'][] = ['Size guide', home_url('/size-guide/')];
        return $R;
    }

    // contact
    if (mc_ai_has($q, ['call', 'phone', 'whatsapp', 'email', 'contact', 'speak', 'talk to', 'human', 'real person', 'customer care', 'store', 'address', 'location', 'visit'])) {
        $R['t'][] = 'You can call us on ' . $phone . ' or email ' . MC_EMAIL . '. We sell online and deliver across Nigeria, the UK and the US.';
        $R['l'][] = ['Call ' . $phone, $tel];
        $R['l'][] = ['Contact page', home_url('/contact/')];
        return $R;
    }

    // about
    if (mc_ai_has($q, ['who are', 'about you', 'about mariam', 'quality', 'material', 'fabric', 'handmade', 'hand made', 'original', 'since when'])) {
        $R['t'][] = 'Mariam Collectionzz is a women’s ready-to-wear label, making pieces since 2017 from hand-woven aso-oke and strip-woven cloth.';
        $R['t'][] = 'Each piece is cut in small batches and finished by hand with beading, appliqué and fringe, so no two are exactly alike.';
        $R['l'][] = ['Our story', home_url('/about/')];
        $R['c'] = ['Show me best sellers', 'Find an owambe look'];
        return $R;
    }

    // products
    $r = mc_ai_pick($q);
    $wants = mc_ai_has($q, ['recommend', 'suggest', 'show', 'looking for', 'need', 'want', 'find', 'best', 'popular', 'new', 'latest', 'buy', 'outfit', 'look', 'style', 'wear', 'something', 'cheap', 'afford', 'budget', 'price', 'cost', 'under', 'below']);
    if ($r['terms'] || $r['max'] || $r['min'] || $wants) {
        $budget = $r['max'] && $r['min'] ? ' between ' . mc_ai_money($r['min']) . ' and ' . mc_ai_money($r['max']) : ($r['max'] ? ' under ' . mc_ai_money($r['max']) : ($r['min'] ? ' over ' . mc_ai_money($r['min']) : ''));
        if ($r['p']) {
            $R['t'][] = ($r['terms'] ? 'Here are the pieces I’d pick for you' : 'Here are our most loved pieces') . $budget . '.';
            $R['p'] = $r['p'];
        } else {
            $alt = mc_ai_pick($r['max'] ? (string) ($r['max'] / 1000) . 'k' : 'best');
            $R['t'][] = 'I couldn’t find an exact match' . $budget . '. Here are some close picks.';
            $R['p'] = $alt['p'];
        }
        $R['t'][] = 'Open a piece to choose your size and add it to your bag.';
        $R['l'][] = ['See the full shop', $shop];
        $R['c'] = ['Show me more', 'What size am I?', 'Delivery fees'];
        return $R;
    }

    // search words
    $words = array_filter(preg_split('/[^a-z]+/', $q), fn($w) => strlen($w) > 3 && !in_array($w, ['what', 'have', 'with', 'your', 'this', 'that', 'there', 'they', 'them', 'from', 'about', 'does', 'please', 'would', 'could'], true));
    if ($words) {
        $hits = [];
        foreach (mc_ai_products() as $p) { foreach ($words as $w) { if (strpos($p['t'], $w) !== false) { $hits[] = $p; break; } } }
        if ($hits) {
            usort($hits, fn($a, $b) => $b['s'] <=> $a['s']);
            $R['t'][] = 'Here’s what I found.';
            $R['p'] = array_slice($hits, 0, 3);
            $R['l'][] = ['See the full shop', $shop];
            return $R;
        }
    }

    $R['t'][] = 'I’m not sure about that one. I can help you find a look, pick your size, and answer questions on delivery, payment and orders.';
    $R['t'][] = 'For anything else, call us on ' . $phone . '.';
    $R['l'][] = ['Call ' . $phone, $tel];
    $R['c'] = $chips;
    return $R;
}

function mc_ai_ajax() {
    if (!check_ajax_referer('mc', 'nonce', false)) wp_send_json_error(['t' => ['Please refresh the page and try again.']], 403);
    $m = isset($_POST['m']) ? mb_substr(sanitize_text_field(wp_unslash($_POST['m'])), 0, 300) : '';
    $seen = isset($_POST['seen']) ? array_slice(array_map('esc_url_raw', (array) wp_unslash($_POST['seen'])), 0, 60) : [];
    if (strtolower(trim($m)) === 'show me more' && $seen) {
        $r = ['t' => ['Here are a few more.'], 'p' => [], 'l' => [['See the full shop', wc_get_page_permalink('shop')]], 'c' => ['Show me more', 'What size am I?']];
        $L = mc_ai_products();
        usort($L, fn($a, $b) => $b['s'] <=> $a['s']);
        foreach ($L as $p) { if (!in_array($p['u'], $seen, true)) $r['p'][] = $p; if (count($r['p']) >= 3) break; }
    } else {
        $r = mc_ai_answer($m === 'Show me best sellers' ? 'best' : $m);
    }
    foreach ($r['p'] as &$p) { $p = ['n' => $p['n'], 'p' => mc_ai_money($p['p']), 'u' => $p['u'], 'i' => $p['i']]; }
    unset($p);
    wp_send_json_success($r);
}
add_action('wp_ajax_mc_ai', 'mc_ai_ajax');
add_action('wp_ajax_nopriv_mc_ai', 'mc_ai_ajax');

add_action('wp_enqueue_scripts', function () {
    $f = get_stylesheet_directory() . '/assistant.js';
    if (file_exists($f)) wp_enqueue_script('mc-ai', get_template_directory_uri() . '/assistant.js', ['mc-js'], filemtime($f), true);
}, 30);
