<?php defined('ABSPATH') || exit; get_header(); ?>
<main class="wrap"><?php woocommerce_breadcrumb(); ?>
<h1 class="page-h"><?php echo is_search() ? 'Results for “' . esc_html(get_search_query()) . '”' : (is_tax() ? single_term_title('', false) : 'New In'); ?></h1>
<div class="shopbar"><div class="pills"><a class="pill <?php echo is_shop() ? 'on' : ''; ?>" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">All</a>
<?php foreach (get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => [get_option('default_product_cat')]]) as $t) echo '<a class="pill ' . (is_tax('product_cat', $t->term_id) ? 'on' : '') . '" href="' . esc_url(get_term_link($t)) . '">' . esc_html($t->name) . '</a>'; ?></div>
<?php woocommerce_catalog_ordering(); ?></div>
<?php if (have_posts()) : ?><div class="grid"><?php while (have_posts()) { the_post(); echo mc_card(wc_get_product(get_the_ID())); } ?></div><?php woocommerce_pagination(); else : ?><p class="empty">No pieces found. <a class="ul" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">View all</a></p><?php endif; ?></main>
<?php get_footer(); ?>
