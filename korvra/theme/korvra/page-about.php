<?php if (!defined('ABSPATH')) { exit; } get_header(); the_post();
$img = fn($n) => esc_url(get_theme_file_uri("assets/img/$n.webp")); $shop = wc_get_page_permalink('shop');
$o = ['pos' => '50% 30%']; if (has_post_thumbnail()) { $o['src'] = get_the_post_thumbnail_url(null, 'full'); } ?>
<main id="main" class="ab"><?php korvra_banner(get_the_title(), 'Gym wear for women, cut around the way you actually move.', 'about', $o); ?>

<section class="ab-in wrap"><h2 class="rv"><?php echo esc_html(kv('about_line')); ?></h2><div class="ab-in__t rv"><?php the_content(); ?><a class="btn" href="<?php echo esc_url($shop); ?>">Shop the range</a></div></section>

<section class="power power--trio"><picture><source media="(max-width:900px)" srcset="<?php echo $img('ab-trio-m'); // phpcs:ignore ?>"><img src="<?php echo $img('ab-trio'); // phpcs:ignore ?>" alt="Three women laughing on a studio floor after class" loading="lazy"></picture><div class="wrap"><h2 class="rv"><?php echo esc_html(kv('about_set_title')); ?></h2><p class="rv"><?php echo esc_html(kv('about_set_text')); ?></p><div class="cta"><a class="btn btn--white" href="<?php echo esc_url(home_url('/build-a-set/')); ?>">Build your set</a><a class="btn btn--ghost" href="<?php echo esc_url($shop); ?>">Shop everything</a></div></div></section>

<section class="ab-lv wrap"><h2 class="h rv">Three levels of hold</h2><ul><?php
foreach (['Light' => ['Yoga, stretching, walking', 'KV-LILACBRA'], 'Medium' => ['Lifting, cycling, classes', 'KV-ROSEBRA'], 'High' => ['Running, jumping, sprints', 'KV-ANCHOR']] as $l => [$d, $sku]) { $p = korvra_by_sku($sku); if (!$p) { continue; }
	echo '<li class="rv"><a href="' . esc_url($p->get_permalink()) . '"><b>' . esc_html($l) . '</b><span>' . esc_html($d) . '</span><em>' . esc_html($p->get_name()) . ', ' . wp_kses_post($p->get_price_html()) . '</em>' . $p->get_image('woocommerce_thumbnail', ['loading' => 'lazy', 'alt' => '']) . '</a></li>'; } // phpcs:ignore ?></ul></section>

<section class="ab-sp"><div class="ab-sp__p"><img src="<?php echo $img('ab-back'); // phpcs:ignore ?>" alt="Woman seen from behind in a black racerback bra" width="1500" height="1138" loading="lazy"></div><div class="ab-sp__t"><h2 class="rv"><?php echo esc_html(kv('about_fit_title')); ?></h2><p class="rv"><?php echo esc_html(kv('about_fit_text')); ?></p><a class="btn btn--white" href="<?php echo esc_url(home_url('/fit-guide/')); ?>">Find your size</a></div></section>

<?php korvra_faq(); ?>

<section class="power power--ab"><img data-drift src="<?php echo $img('ab-floor'); // phpcs:ignore ?>" alt="Two women holding a back extension on a studio floor" loading="lazy"><div class="wrap"><h2 class="rv"><?php echo esc_html(kv('about_end_title')); ?></h2><p class="rv"><?php echo esc_html(kv('about_end_text')); ?></p><a class="btn btn--white" href="<?php echo esc_url(home_url('/contact/')); ?>">Talk to us</a></div></section>
<?php korvra_reviews(); ?>
</main><?php get_footer();
