<?php if (!is_checkout() && !is_cart()) : ?><section class="prefoot"><div class="wrap"><div class="gx gx-rv" style="--im:url(<?php echo esc_url(mc_img('leaf-kaftan-2.jpg')); ?>)">
 <div class="rv-h"><small>Reviews</small><h2>What our clients say</h2></div>
 <?php $rv = mc_reviews(12); $rows = [array_slice($rv, 0, 6), array_slice($rv, 6, 6)]; ?>
 <div class="rv-m"><?php foreach ($rows as $ri => $row) : if (!$row) continue; ?><div class="rv-t<?php echo $ri ? ' rev' : ''; ?>"><?php foreach ([0, 1] as $dup) : foreach ($row as $r) : ?><figure class="gp rv"<?php echo $dup ? ' aria-hidden="true"' : ''; ?>><div class="st" aria-label="<?php echo (int) $r['r']; ?> out of 5 stars"><?php echo str_repeat('★', (int) $r['r']); ?></div><blockquote><?php echo esc_html($r['q']); ?></blockquote><figcaption><b><?php echo esc_html($r['n']); ?></b><span><?php echo esc_html($r['p']); ?></span></figcaption></figure><?php endforeach; endforeach; ?></div><?php endforeach; ?></div>
 <p class="rv-f"><a class="btn gold" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Shop the collection</a></p>
</div></div></section><?php endif; ?>
<?php if (!defined('ABSPATH')) exit; $shop = wc_get_page_permalink('shop'); ?>
<?php $tel = 'tel:+234' . ltrim(MC_PHONE, '0'); $mail = 'mailto:hello@mariamcollectionz.com'; ?>
<footer class="mft">
 <div class="wrap">
  <div class="mft-top">
   <div class="mft-brand"><img src="<?php echo esc_url(mc_img('logo-white.png')); ?>" alt="Mariam Collectionzz"><p>Luxury ready-to-wear for women, hand-finished in small batches since 2017.</p></div>
   <div class="mft-cta"><small>Need help choosing?</small><b>Talk to us about sizing, delivery or a custom piece.</b><div class="fbtn"><a href="<?php echo esc_attr($tel); ?>">Call <?php echo MC_PHONE; ?></a><a href="<?php echo esc_attr($mail); ?>">Email us</a></div></div>
  </div>
  <nav class="mft-links" aria-label="Footer">
   <div><h4>Shop</h4><ul><li><a href="<?php echo esc_url($shop); ?>">New In</a></li><?php foreach (['kaftans' => 'Kaftans', 'sets' => 'Sets', 'occasion' => 'Occasion'] as $s => $l) { $u = get_term_link($s, 'product_cat'); if (!is_wp_error($u)) echo '<li><a href="' . esc_url($u) . '">' . $l . '</a></li>'; } ?><li><a href="<?php echo esc_url(home_url('/shop-the-looks/')); ?>">Shop the Looks</a></li></ul></div>
   <div><h4>Help</h4><ul><li><a href="<?php echo esc_url(home_url('/shipping-returns/')); ?>">Shipping &amp; returns</a></li><li><a href="<?php echo esc_url(home_url('/size-guide/')); ?>">Size guide</a></li><li><a href="<?php echo esc_url(home_url('/about/')); ?>">About us</a></li><li><a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a></li></ul></div>
   <div><h4>Account</h4><ul><li><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">Sign in</a></li><li><a href="<?php echo esc_url(wc_get_account_endpoint_url('orders')); ?>">My orders</a></li><li><a href="<?php echo esc_url(wc_get_account_endpoint_url('wishlist')); ?>">Wishlist</a></li></ul></div>
   <div><h4>Contact</h4><ul><li><a href="<?php echo esc_attr($tel); ?>"><?php echo MC_PHONE; ?></a></li><li><a href="<?php echo esc_attr($mail); ?>">hello@mariamcollectionz.com</a></li><li><span>Ships from Lagos</span></li></ul></div>
  </nav>
  <div class="mft-meta"><span>Delivery across Nigeria, the UK &amp; the US</span><span>Free delivery in Nigeria over ₦300,000</span><span>Secure bank transfer</span></div>
 </div>
 <div class="mft-wm" aria-hidden="true">Mariam</div>
 <div class="wrap mft-copy"><span>© <?php echo date('Y'); ?> Mariam Collectionzz</span><span>All rights reserved</span></div>
</footer>
<a class="callfab" href="tel:+234<?php echo ltrim(MC_PHONE, '0'); ?>" aria-label="Call us"><svg viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg></a><div class="toast" id="toast"></div>
<?php wp_footer(); ?>
</body></html>
