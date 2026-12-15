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

