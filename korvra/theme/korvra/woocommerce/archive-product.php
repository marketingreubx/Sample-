<?php
/** Shop and category pages. @version 8.6.0 */
if (!defined('ABSPATH')) { exit; }
get_header('shop');
$cur = is_product_category() ? get_queried_object() : null;
$get = fn($k) => sanitize_text_field(wp_unslash($_GET[$k] ?? '')); // phpcs:ignore
$sz = array_filter(explode(',', $get('filter_size'))); $co = array_filter(explode(',', $get('filter_color'))); $for = $get('for'); $n = count($sz) + count($co) + ($for ? 1 : 0) + ($get('sale') ? 1 : 0) + ($get('max_price') ? 1 : 0);
$title = $cur ? $cur->name : (is_search() ? 'Results for "' . get_search_query() . '"' : (korvra_activities()[$for] ?? ($get('sale') ? 'On sale' : 'Everything')));
$base = $cur ? get_term_link($cur) : (is_search() ? add_query_arg(['s' => get_search_query(), 'post_type' => 'product'], home_url('/')) : wc_get_page_permalink('shop')); ?>
<main id="main" class="wrap shop"><header class="shop__h"><h1 class="page__t"><?php echo esc_html($title); ?></h1>
<nav class="shop__c" aria-label="Categories"><?php foreach (['' => 'All', 'sports-bras' => 'Sports bras', 'tanks' => 'Tanks', 'leggings' => 'Leggings', 'shorts' => 'Shorts', 'one-pieces' => 'One-pieces', 'layers' => 'Layers', 'accessories' => 'Accessories'] as $s => $l) { printf('<a href="%s" %s>%s</a>', esc_url($s ? korvra_cat_url($s) : wc_get_page_permalink('shop')), ($cur ? $cur->slug === $s : !$s) ? 'aria-current="page"' : '', esc_html($l)); } ?></nav></header>
<div class="shop__g"><details class="filters" <?php echo wp_is_mobile() ? '' : 'open'; ?>><summary><?php echo korvra_icon('sliders'); // phpcs:ignore ?>Filter<?php echo $n ? ' (' . (int) $n . ')' : ''; ?></summary>
<form action="<?php echo esc_url(strtok($base, '?')); ?>" data-filter><?php if (is_search()) { echo '<input type="hidden" name="s" value="' . esc_attr(get_search_query()) . '"><input type="hidden" name="post_type" value="product">'; } ?>
<label class="f-s">Sort<select name="orderby"><?php foreach (['menu_order' => 'Featured', 'date' => 'Newest', 'price' => 'Price, low to high', 'price-desc' => 'Price, high to low'] as $k => $l) { printf('<option value="%s" %s>%s</option>', esc_attr($k), selected($get('orderby'), $k, false), esc_html($l)); } ?></select></label>
<fieldset><legend>Size</legend><div class="chips"><?php foreach (get_terms(['taxonomy' => 'pa_size', 'hide_empty' => true]) as $t) { printf('<label><input type="checkbox" data-list="filter_size" value="%s" %s><span>%s</span></label>', esc_attr($t->slug), checked(in_array($t->slug, $sz, true), true, false), esc_html($t->name)); } ?></div></fieldset>
<fieldset><legend>Colour</legend><div class="sw"><?php foreach (get_terms(['taxonomy' => 'pa_color', 'hide_empty' => true]) as $t) { printf('<label title="%1$s"><input type="checkbox" data-list="filter_color" value="%2$s" %3$s><i style="background:%4$s"></i><span class="sr">%1$s</span></label>', esc_attr($t->name), esc_attr($t->slug), checked(in_array($t->slug, $co, true), true, false), esc_attr(get_term_meta($t->term_id, 'hex', true))); } ?></div></fieldset>
<fieldset><legend>Train for</legend><?php foreach (korvra_activities() as $k => $l) { printf('<label class="f-r"><input type="radio" name="for" value="%s" %s>%s</label>', esc_attr($k), checked($for, $k, false), esc_html($l)); } ?></fieldset>
<fieldset><legend>Price</legend><label class="f-p">Up to <output><?php echo esc_html(wp_strip_all_tags(html_entity_decode(wc_price((float) ($get('max_price') ?: 100), ['decimals' => 0])))); ?></output><input type="range" data-price min="20" max="100" step="5" value="<?php echo esc_attr($get('max_price') ?: 100); ?>"></label></fieldset>
<label class="f-r"><input type="checkbox" name="sale" value="1" <?php checked((bool) $get('sale')); ?>>On sale only</label>
<input type="hidden" name="filter_size" value="<?php echo esc_attr(implode(',', $sz)); ?>"><input type="hidden" name="filter_color" value="<?php echo esc_attr(implode(',', $co)); ?>"><input type="hidden" name="query_type_size" value="or"><input type="hidden" name="query_type_color" value="or"><input type="hidden" name="max_price" value="<?php echo esc_attr($get('max_price')); ?>">
<noscript><button class="btn">Apply</button></noscript><?php if ($n) { echo '<a class="link" href="' . esc_url($base) . '">Clear filters</a>'; } ?></form></details>
<div data-results><?php if (woocommerce_product_loop()) {
	woocommerce_product_loop_start(); $i = 0; $promo = !$n && !is_search() && !is_paged();
	while (have_posts()) { the_post(); if ($promo && 5 === $i) { echo '<li class="card card--ad"><a href="' . esc_url(home_url('/build-a-set/')) . '"><img src="' . esc_url(get_theme_file_uri('assets/img/about.webp')) . '" alt="" loading="lazy"><span><b>Match it, pay less</b><small>15% off any top and bottom together</small></span></a></li>'; } $i++; wc_get_template_part('content', 'product'); }
	woocommerce_product_loop_end(); woocommerce_pagination();
} else { echo '<div class="k-blank"><h3>No matches</h3><p>Try fewer filters or a different size.</p><a class="btn" href="' . esc_url($base) . '">Clear filters</a></div>'; } ?></div></div></main><?php get_footer('shop');
