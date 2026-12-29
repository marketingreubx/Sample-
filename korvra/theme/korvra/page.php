<?php if (!defined('ABSPATH')) { exit; } get_header(); the_post();
if (is_page('staff')) { echo '<main id="main">'; the_content(); echo '</main>'; get_footer(); return; }
$help = ['fit-guide' => 'Fit guide', 'shipping-returns' => 'Delivery and returns', 'track-order' => 'Track an order', 'faq' => 'Questions', 'contact' => 'Contact'];
$slug = get_post()->post_name; $title = get_the_title(); $wide = is_cart() || is_checkout() || is_account_page() || is_page('build-a-set');
$ban = ['contact' => ['contact', 'Sizing, an order, or anything else. A person reads every message.', '50% 30%'], 'fit-guide' => ['fit', 'Two measurements and you are done.', '50% 30%'], 'faq' => ['faq', 'Short answers to what people ask most.'],
	'shipping-returns' => ['returns', 'What it costs, how long it takes, and how to send things back.'], 'track-order' => ['track', 'Your order number and email are all you need.'], 'build-a-set' => ['sets', 'Pick a top and a bottom. We take 15% off both.', '50% 28%'], 'terms' => ['terms'], 'privacy-policy' => ['privacy']];
$b = $ban[$slug] ?? (is_cart() ? ['bras', '', '50% 32%'] : (is_checkout() ? ['pay', '', '50% 30%'] : (is_account_page() ? ['account', '', '50% 25%'] : ['privacy'])));
if (is_wc_endpoint_url('order-received')) { $title = 'Thank you'; } elseif (is_account_page() && !is_user_logged_in()) { $title = 'Sign in'; }
$o = ['slim' => is_cart() || is_checkout() || is_account_page()]; if (!empty($b[2])) { $o['pos'] = $b[2]; } if (has_post_thumbnail()) { $o['src'] = get_the_post_thumbnail_url(null, 'full'); } ?>
<main id="main"><?php korvra_banner($title, $b[1] ?? '', $b[0], $o); ?>
<div class="wrap pg <?php echo $wide ? 'pg--wide' : (isset($help[$slug]) ? 'pg--split' : 'pg--text'); ?>"><?php if (isset($help[$slug])) { echo '<nav class="pg__n" aria-label="Help"><ul>'; foreach ($help as $s => $l) { printf('<li><a href="%s"%s>%s</a></li>', esc_url(home_url("/$s/")), $s === $slug ? ' aria-current="page"' : '', esc_html($l)); } echo '</ul></nav>'; } ?><div class="prose"><?php the_content(); ?></div></div></main><?php get_footer();
