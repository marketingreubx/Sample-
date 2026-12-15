<?php
/* Home: Best Sellers rail. Real sales first, then hand-picked badges, featured, then signature looks. */
defined('ABSPATH') || exit;

function mc_bestseller_ids($n = 8) {
    $ids = [];
    $add = function ($list) use (&$ids, $n) { foreach ($list as $id) { $id = (int) $id; if ($id && !in_array($id, $ids, true) && count($ids) < $n) $ids[] = $id; } };
    $base = ['status' => 'publish', 'stock_status' => 'instock', 'return' => 'ids', 'limit' => $n];
    $add(wc_get_products($base + ['orderby' => 'meta_value_num', 'meta_key' => 'total_sales', 'order' => 'DESC', 'meta_query' => [['key' => 'total_sales', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC']]]));
    $add(wc_get_products($base + ['meta_query' => [['key' => '_mc_badge', 'value' => ['Bestseller', 'Signature', 'Evening'], 'compare' => 'IN']]]));
    $add(wc_get_products($base + ['featured' => true]));
    if (function_exists('mc_looks')) $add(array_column(mc_looks(), 'id'));
    return $ids;
}

function mc_bestsellers() {
    $ids = mc_bestseller_ids(8); if (!$ids) return;
    $shop = add_query_arg('orderby', 'popularity', wc_get_page_permalink('shop')); ?>
<section class="bs"><div class="wrap">
 <div class="bs-h"><div><small class="eyebrow">Most loved</small><h2>Best Sellers</h2><p>The pieces our clients come back for, again and again.</p></div>
  <div class="bs-nav"><button type="button" class="bs-ar" data-d="-1" aria-label="Previous">&larr;</button><button type="button" class="bs-ar" data-d="1" aria-label="Next">&rarr;</button><a class="ul" href="<?php echo esc_url($shop); ?>">Shop all</a></div></div>
 <div class="bs-rail" id="bsRail">
 <?php foreach ($ids as $i => $id) { $p = wc_get_product($id); if (!$p) continue;
     echo '<div class="bs-i"><span class="bs-n">No. ' . str_pad($i + 1, 2, '0', STR_PAD_LEFT) . '</span>' . mc_card($p) . '</div>'; } ?>
 </div>
</div></section>
<?php }
