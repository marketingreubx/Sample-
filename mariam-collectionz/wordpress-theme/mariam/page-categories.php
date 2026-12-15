<?php get_header(); mc_page_banner();
$C = [['kaftans','Kaftans',148,'Flowing, beaded, easy to wear'],['sets','Sets',165,'Two pieces, made to match'],['occasion','Occasion',162,'Organza and lace for big days']]; ?>
<main class="catp">
<section class="cat2"><div class="wrap"><div class="cat2-g">
<?php foreach ($C as $c) : $term = get_term_by('slug', $c[0], 'product_cat'); if (!$term) continue; $u = get_term_link($term); $n = (int) $term->count; ?>
<a class="cat2-t" href="<?php echo esc_url($u); ?>"><div class="cat2-im"><?php echo wp_get_attachment_image(get_post_thumbnail_id($c[2]), 'large', false, ['alt' => esc_attr($c[1])]); ?></div><div class="cat2-c"><div><b><?php echo esc_html($c[1]); ?></b><span><?php echo esc_html($c[3]); ?> · <?php echo $n; ?> pieces</span></div><i aria-hidden="true"></i></div></a>
<?php endforeach; ?></div></div></section>
<?php foreach ($C as $c) : $term = get_term_by('slug', $c[0], 'product_cat'); if (!$term) continue; $ps = wc_get_products(['status' => 'publish', 'limit' => 4, 'category' => [$c[0]], 'orderby' => 'date', 'order' => 'DESC']); if (!$ps) continue; ?>
<section class="catp-row"><div class="wrap"><div class="sh"><h2><?php echo esc_html($c[1]); ?></h2><a class="ul" href="<?php echo esc_url(get_term_link($term)); ?>">View all <?php echo (int) $term->count; ?></a></div>
<div class="grid"><?php foreach ($ps as $p) echo mc_card($p); ?></div></div></section>
<?php endforeach; ?>
</main>
<?php get_footer();