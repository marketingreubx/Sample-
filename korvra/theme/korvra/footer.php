<?php if (!defined('ABSPATH')) { exit; }
if (is_page('staff')) { wp_footer(); echo '</body></html>'; return; }
$pay = is_checkout() && !is_wc_endpoint_url();
if (!$pay) { ?>
<section class="club"><div class="wrap"><div><h2><?php echo esc_html(kv('club_title')); ?></h2><p><?php echo esc_html(kv('club_text')); ?></p></div>
<form class="club__f" data-rest="newsletter"><label class="sr" for="club-e">Email address</label><input id="club-e" name="email" type="email" required placeholder="Email address" autocomplete="email"><span class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></span><button class="btn btn--white">Get the code</button><p class="k-form__msg" role="status"></p></form></div></section>
<?php } ?>
<footer class="foot"><div class="wrap">
<?php if (!$pay) { ?><div class="foot__c"><div><h4>Shop</h4><?php korvra_menu('footer-shop', ['Sports bras' => korvra_cat_url('sports-bras'), 'Leggings' => korvra_cat_url('leggings'), 'Layers' => korvra_cat_url('layers'), 'Accessories' => korvra_cat_url('accessories'), 'Build a set' => '/build-a-set/']); ?></div>
<div><h4>Help</h4><?php korvra_menu('footer-help', ['Fit guide' => '/fit-guide/', 'Delivery and returns' => '/shipping-returns/', 'Track an order' => '/track-order/', 'Questions' => '/faq/', 'Contact' => '/contact/']); ?></div>
<div><h4>Korvra</h4><?php korvra_menu('x', ['About' => '/about/', 'Journal' => '/journal/', 'Rewards' => wc_get_account_endpoint_url('rewards'), 'Staff sign in' => '/staff/']); ?></div></div>
<a class="foot__logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Korvra home"><?php echo korvra_logo(); // phpcs:ignore ?></a><?php } ?>
<p class="foot__l"><span>&copy; <?php echo esc_html(wp_date('Y')); ?> Korvra</span><a href="<?php echo esc_url(home_url('/terms/')); ?>">Terms</a><?php if (get_privacy_policy_url()) { echo '<a href="' . esc_url(get_privacy_policy_url()) . '">Privacy</a>'; } ?></p></div></footer>
<?php if (!$pay) { ?>
<div class="shade" data-close></div>
<aside class="drawer" id="bag" role="dialog" aria-modal="true" aria-label="Your bag" inert><header><h2>Your bag</h2><button type="button" class="ib" data-close aria-label="Close"><?php echo korvra_icon('x'); // phpcs:ignore ?></button></header><p class="drawer__err" role="alert" hidden></p><div class="drawer__b" data-bag><div class="skel"></div><div class="skel"></div></div></aside>
<aside class="drawer drawer--l" id="menu" role="dialog" aria-modal="true" aria-label="Menu" inert><header><span class="logo"><?php echo korvra_logo(); // phpcs:ignore ?></span><button type="button" class="ib" data-close aria-label="Close"><?php echo korvra_icon('x'); // phpcs:ignore ?></button></header>
<nav class="mnav" aria-label="Main"><?php foreach (['Home' => home_url('/'), 'Shop' => wc_get_page_permalink('shop'), 'Contact' => home_url('/contact/'), 'About' => home_url('/about/')] as $l => $u) { echo '<a href="' . esc_url($u) . '">' . esc_html($l) . '</a>'; } ?></nav>
<nav class="mnav mnav--s" aria-label="Shop by type"><?php foreach (['Sports bras' => korvra_cat_url('sports-bras'), 'Leggings' => korvra_cat_url('leggings'), 'Tanks' => korvra_cat_url('tanks'), 'Shorts' => korvra_cat_url('shorts'), 'Layers' => korvra_cat_url('layers'), 'Accessories' => korvra_cat_url('accessories'), 'Build a set' => home_url('/build-a-set/'), 'Your account' => wc_get_page_permalink('myaccount')] as $l => $u) { echo '<a href="' . esc_url($u) . '">' . esc_html($l) . '</a>'; } ?></nav>
<?php echo function_exists('korvra_cur_switch') ? korvra_cur_switch() : ''; // phpcs:ignore ?></aside>
<div class="search" id="search" role="dialog" aria-modal="true" aria-label="Search" inert><form action="<?php echo esc_url(home_url('/')); ?>" role="search"><?php echo korvra_icon('search'); // phpcs:ignore ?><input type="search" name="s" placeholder="Search leggings, bras, colours" aria-label="Search" autocomplete="off"><input type="hidden" name="post_type" value="product"><button type="button" class="ib" data-close aria-label="Close"><?php echo korvra_icon('x'); // phpcs:ignore ?></button></form><div class="search__r" aria-live="polite"></div></div>
<?php } wp_footer(); ?></body></html>
