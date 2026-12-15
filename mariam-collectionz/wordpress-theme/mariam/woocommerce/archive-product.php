<?php defined('ABSPATH') || exit; get_header(); ?>
<?php mc_page_banner(); ?><main class="wrap">
<?php if (function_exists('mc_m_chips')) mc_m_chips(); ?><div class="shopbar" style="margin-top:1.6rem"><?php woocommerce_result_count(); ?><?php woocommerce_catalog_ordering(); ?></div>
<?php if (have_posts()) : ?><div class="grid"><?php while (have_posts()) { the_post(); echo mc_card(wc_get_product(get_the_ID())); } ?></div><?php woocommerce_pagination(); else : ?><p class="empty">No pieces found. <a class="ul" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">View all</a></p><?php endif; ?></main>
<?php get_footer(); ?>
