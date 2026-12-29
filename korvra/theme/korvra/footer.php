<?php if (!defined('ABSPATH')) { exit; }
if (is_page('staff')) { wp_footer(); echo '</body></html>'; return; }
$pay = is_checkout() && !is_wc_endpoint_url();
if (!$pay) { ?>
<footer class="foot"><div class="wrap"><div class="foot__t"><div class="foot__b"><a class="foot__logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="Korvra home"><?php echo korvra_logo(); // phpcs:ignore ?></a><p><?php echo esc_html(kv('foot_text')); ?></p></div>
<nav class="foot__n" aria-label="Footer"><div><h2>Menu</h2><?php korvra_menu('footer-menu', ['Home' => '/', 'Shop' => wc_get_page_permalink('shop'), 'Contact' => '/contact/', 'About' => '/about/']); ?></div>
<div><h2>Help</h2><?php korvra_menu('footer-help', ['Delivery' => '/shipping-returns/', 'Track an order' => '/track-order/', 'Fit guide' => '/fit-guide/', 'Questions' => '/faq/']); ?></div>
<div><h2>More</h2><?php korvra_menu('footer-shop', ['Build a set' => '/build-a-set/', 'Your account' => wc_get_page_permalink('myaccount'), 'Terms' => '/terms/', 'Privacy' => get_privacy_policy_url() ?: '/privacy-policy/']); ?></div></nav></div>
<p class="foot__l">&copy; <?php echo esc_html(wp_date('Y')); ?> Korvra. All rights reserved.</p></div></footer>
<?php } else { ?><footer class="foot foot--pay"><p class="foot__l">&copy; <?php echo esc_html(wp_date('Y')); ?> Korvra. All rights reserved.</p></footer><?php }
if (!$pay) { if (!is_cart() && !is_checkout() && !is_account_page()) { ?>
<div class="modal pop" id="club" role="dialog" aria-modal="true" aria-labelledby="club-h" data-auto inert><div><button type="button" class="ib" data-close aria-label="Close"><?php echo korvra_icon('x'); // phpcs:ignore ?></button><img data-src="<?php echo esc_url(get_theme_file_uri('assets/img/pop.webp')); ?>" alt="" width="900" height="1112">
<div class="pop__t"><h2 id="club-h"><?php echo wp_kses(preg_replace('/^(\d+% off)\s+/i', '<b>$1</b> ', esc_html(kv('club_title'))), ['b' => []]); ?></h2><div class="pop__a"><p><?php echo esc_html(kv('club_text')); ?></p>
<form data-rest="newsletter"><label class="sr" for="club-e">Email address</label><input id="club-e" name="email" type="email" required autocomplete="email" placeholder="Your email address"><span class="hp" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></span><button class="btn btn--full">Get my code</button><p class="k-form__msg" role="status"></p></form><button type="button" class="link" data-close>No thanks</button></div>
<div class="pop__d" hidden><p>Here is your code. Enter it at checkout.</p><button type="button" class="pop__c" data-copy="WELCOME10"><b>WELCOME10</b><span>Copy</span></button><a class="btn btn--full" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Start shopping</a></div></div></div></div>
<?php } ?>
<div class="shade" data-close></div>
<aside class="drawer" id="bag" role="dialog" aria-modal="true" aria-label="Your bag" inert><header><h2>Your bag</h2><button type="button" class="ib" data-close aria-label="Close"><?php echo korvra_icon('x'); // phpcs:ignore ?></button></header><p class="drawer__err" role="alert" hidden></p><div class="drawer__b" data-bag><div class="skel"></div><div class="skel"></div></div></aside>
<aside class="drawer drawer--l" id="menu" role="dialog" aria-modal="true" aria-label="Menu" inert><header><span class="logo"><?php echo korvra_logo(); // phpcs:ignore ?></span><button type="button" class="ib" data-close aria-label="Close"><?php echo korvra_icon('x'); // phpcs:ignore ?></button></header>
<nav class="mnav" aria-label="Main"><a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
<details><summary>Shop<?php echo korvra_icon('down'); // phpcs:ignore ?></summary><div class="mnav__g"><?php foreach (korvra_shop_groups() as $h => $g) { echo '<div><h3>' . esc_html($h) . '</h3>'; korvra_menu('x', $g); echo '</div>'; } ?></div></details>
<a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a><a href="<?php echo esc_url(home_url('/about/')); ?>">About</a></nav>
<a class="mnav__p" href="<?php echo esc_url(home_url('/build-a-set/')); ?>"><img data-src="<?php echo esc_url(get_theme_file_uri('assets/img/ab-trio-m.webp')); ?>" alt="" width="1100" height="873"><b>Build a set, keep 15%</b></a>
<div class="mnav__f"><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>"><?php echo korvra_icon('user'); // phpcs:ignore ?>Your account</a><?php echo function_exists('korvra_cur_switch') ? korvra_cur_switch() : ''; // phpcs:ignore ?></div></aside>
<div class="search" id="search" role="dialog" aria-modal="true" aria-label="Search" inert><form action="<?php echo esc_url(home_url('/')); ?>" role="search"><?php echo korvra_icon('search'); // phpcs:ignore ?><input type="search" name="s" placeholder="Search leggings, bras, colours" aria-label="Search" autocomplete="off"><input type="hidden" name="post_type" value="product"><button type="button" class="ib" data-close aria-label="Close"><?php echo korvra_icon('x'); // phpcs:ignore ?></button></form><div class="search__r" aria-live="polite"></div></div>
<?php } wp_footer(); ?></body></html>
