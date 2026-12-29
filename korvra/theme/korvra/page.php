<?php if (!defined('ABSPATH')) { exit; } get_header(); the_post();
if (is_page('staff')) { echo '<main id="main">'; the_content(); echo '</main>'; get_footer(); return; }
$help = ['fit-guide' => 'Fit guide', 'shipping-returns' => 'Delivery and returns', 'track-order' => 'Track an order', 'faq' => 'Questions', 'contact' => 'Contact'];
$slug = get_post()->post_name; $wide = is_cart() || is_checkout() || is_account_page() || is_page('build-a-set'); ?>
<main id="main" class="<?php echo $wide ? 'wrap pg pg--wide' : ('about' === $slug ? 'wrap pg pg--about' : 'wrap pg pg--split'); ?>"><div class="pg__h"><h1 class="page__t"><?php the_title(); ?></h1><?php if (isset($help[$slug])) { echo '<nav class="pg__n" aria-label="Help"><ul>'; foreach ($help as $s => $l) { printf('<li><a href="%s"%s>%s</a></li>', esc_url(home_url("/$s/")), $s === $slug ? ' aria-current="page"' : '', esc_html($l)); } echo '</ul></nav>'; } ?></div><div class="prose"><?php the_content(); ?></div></main><?php get_footer();
