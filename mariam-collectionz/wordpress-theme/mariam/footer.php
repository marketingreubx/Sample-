<?php if (!defined('ABSPATH')) exit; $shop = wc_get_page_permalink('shop'); ?>
<footer><div class="wrap"><div class="fg">
 <div><img src="<?php echo esc_url(mc_img('logo.png')); ?>" alt="Mariam Collectionz"><p>Luxury ready-to-wear for women, hand-finished in small batches. Est. 2017.</p></div>
 <div><h4>Shop</h4><ul><li><a href="<?php echo esc_url($shop); ?>">New In</a></li><?php foreach (['kaftans' => 'Kaftans', 'sets' => 'Sets', 'occasion' => 'Occasion'] as $s => $l) { $u = get_term_link($s, 'product_cat'); if (!is_wp_error($u)) echo '<li><a href="' . esc_url($u) . '">' . $l . '</a></li>'; } ?></ul></div>
 <div><h4>Account</h4><ul><li><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Sign in</a></li><li><a href="<?php echo esc_url(wc_get_account_endpoint_url('orders')); ?>">My orders</a></li><li><a href="<?php echo esc_url(wc_get_account_endpoint_url('wishlist')); ?>">Wishlist</a></li></ul></div>
 <div><h4>Help</h4><ul><li><a href="<?php echo esc_url(home_url('/shipping-returns/')); ?>">Shipping &amp; returns</a></li><li><a href="<?php echo esc_url(home_url('/#about')); ?>">Our story</a></li><li><a href="<?php echo esc_url(admin_url()); ?>">Staff portal</a></li></ul></div>
 <div><h4>Contact</h4><ul><li><a href="tel:+234<?php echo ltrim(MC_PHONE, '0'); ?>"><?php echo MC_PHONE; ?></a></li><li><a href="mailto:hello@mariamcollectionz.com">hello@mariamcollectionz.com</a></li></ul></div>
</div><div class="copy"><span>© <?php echo date('Y'); ?> Mariam Collectionz</span><span>All rights reserved</span></div></div></footer>
<div class="toast" id="toast"></div>
<?php wp_footer(); ?>
</body></html>
