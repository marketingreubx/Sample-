<?php
/* Mobile layer: bottom tab bar, category sheet, sticky buy bar, shop category chips. */
defined('ABSPATH') || exit;

add_action('wp_enqueue_scripts', function () {
    $d = get_template_directory();
    wp_enqueue_style('mc-mobile', get_template_directory_uri() . '/mobile.css', ['mc-style'], filemtime($d . '/mobile.css'));
    wp_enqueue_script('mc-mobile', get_template_directory_uri() . '/mobile.js', ['mc-js'], filemtime($d . '/mobile.js'), true);
}, 30);

function mc_m_cats() {
    $t = get_terms(['taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => [get_option('default_product_cat')]]);
    return is_wp_error($t) ? [] : $t;
}
function mc_m_svg($p) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $p . '</svg>'; }

add_action('wp_footer', function () {
    if (is_admin() || (function_exists('is_checkout') && is_checkout())) return;
    $n = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    $shop = wc_get_page_permalink('shop');
    $on = fn($c) => $c ? ' class="on" aria-current="page"' : '';
    $tel = 'tel:' . preg_replace('/\D/', '', MC_PHONE);
    ?>
<nav class="mtab" aria-label="Quick navigation">
  <a href="<?php echo esc_url(home_url('/')); ?>"<?php echo $on(is_front_page()); ?>><?php echo mc_m_svg('<path d="M4 10.5 12 4l8 6.5V20h-5v-6H9v6H4z"/>'); ?><span>Home</span></a>
  <a href="<?php echo esc_url($shop); ?>"<?php echo $on(is_shop() || is_product()); ?>><?php echo mc_m_svg('<path d="M9 4 6 6 3 9l3 2v9h12v-9l3-2-3-3-3-2c0 1.7-1.3 3-3 3S9 5.7 9 4z"/>'); ?><span>Shop</span></a>
  <button type="button" id="mtabCat"<?php echo is_product_category() ? ' class="on"' : ''; ?> aria-controls="msheet" aria-expanded="false"><?php echo mc_m_svg('<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>'); ?><span>Categories</span></button>
  <a href="<?php echo esc_attr($tel); ?>"><?php echo mc_m_svg('<path d="M6.5 3.5h3l1.5 4-2 1.3a11 11 0 0 0 6.2 6.2l1.3-2 4 1.5v3a2 2 0 0 1-2 2A16 16 0 0 1 4.5 5.5a2 2 0 0 1 2-2z"/>'); ?><span>Call us</span></a>
  <a href="<?php echo esc_url(wc_get_cart_url()); ?>"<?php echo $on(is_cart()); ?>><i><?php echo mc_m_svg('<path d="M5 8h14l-1 12H6L5 8zM9 8V6a3 3 0 0 1 6 0v2"/>'); ?><b class="mc-cart-n" data-n="<?php echo (int) $n; ?>"><?php echo (int) $n; ?></b></i><span>Bag</span></a>
</nav>
<div class="msheet-ov" id="msheetOv" hidden></div>
<section class="msheet" id="msheet" role="dialog" aria-label="Categories" aria-hidden="true">
  <div class="msheet-h"><span class="msheet-grab"></span><b>Shop by category</b><button type="button" class="msheet-x" aria-label="Close">&times;</button></div>
  <a class="msheet-all" href="<?php echo esc_url($shop); ?>"><span>All pieces</span><em>New in first</em><i>&rarr;</i></a>
  <div class="msheet-g">
  <?php foreach (mc_m_cats() as $c) {
      $tid = get_term_meta($c->term_id, 'thumbnail_id', true);
      $img = $tid ? wp_get_attachment_image_url($tid, 'medium') : '';
      if (!$img) { $q = wc_get_products(['category' => [$c->slug], 'limit' => 1, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'return' => 'ids']); $img = $q ? get_the_post_thumbnail_url($q[0], 'mc-card') : ''; }
      echo '<a href="' . esc_url(get_term_link($c)) . '">' . ($img ? '<img loading="lazy" src="' . esc_url($img) . '" alt="">' : '<span class="ph"></span>') . '<span>' . esc_html($c->name) . '<small>' . (int) $c->count . ' pieces</small></span></a>';
  } ?>
  </div>
  <div class="msheet-l"><a href="<?php echo esc_url(home_url('/shop-the-looks/')); ?>">Shop the Looks</a><a href="<?php echo esc_url(home_url('/size-guide/')); ?>">Size guide</a><a href="<?php echo esc_url(home_url('/contact/')); ?>">Custom order</a></div>
</section>
    <?php
    if (is_product()) {
        global $product;
        $p = $product instanceof WC_Product ? $product : wc_get_product(get_the_ID());
        if ($p && $p->is_purchasable() && $p->is_in_stock()) {
            echo '<div class="mbuy" id="mbuy" aria-hidden="true">' . get_the_post_thumbnail($p->get_id(), 'thumbnail', ['alt' => '']) . '<div class="mbuy-t"><b>' . esc_html($p->get_name()) . '</b><span>' . wp_kses_post($p->get_price_html()) . '</span><small id="mbuySz">Choose your size</small></div><button type="button" id="mbuyBtn">Add to bag</button></div>';
        }
    }
}, 5);

/* category chips above the grid on phones */
function mc_m_chips() {
    $cur = is_product_category() ? get_queried_object_id() : 0;
    echo '<nav class="mchips" aria-label="Categories"><a href="' . esc_url(wc_get_page_permalink('shop')) . '"' . ($cur ? '' : ' class="on"') . '>All</a>';
    foreach (mc_m_cats() as $c) echo '<a href="' . esc_url(get_term_link($c)) . '"' . ($cur === $c->term_id ? ' class="on"' : '') . '>' . esc_html($c->name) . '</a>';
    echo '</nav>';
}

