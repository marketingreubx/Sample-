<?php $mc_dash = function_exists('mc_is_dash') && mc_is_dash(); if (!is_checkout() && !is_cart() && !$mc_dash) : ?><section class="prefoot"><div class="wrap"><div class="gx gx-rv" style="--im:url(<?php echo esc_url(mc_img('leaf-kaftan-2.jpg')); ?>)">
 <div class="rv-h"><small>Reviews</small><h2>What our clients say</h2></div>
 <?php $rv = mc_reviews(18); $rows = [array_slice($rv, 0, 9), array_slice($rv, 9, 9)]; ?>
 <div class="rv-m"><?php foreach ($rows as $ri => $row) : if (!$row) continue; ?><div class="rv-t<?php echo $ri ? ' rev' : ''; ?>"><?php foreach ([0, 1] as $dup) : foreach ($row as $r) : ?><figure class="gp rv"<?php echo $dup ? ' aria-hidden="true"' : ''; ?>><div class="st" aria-label="<?php echo (int) $r['r']; ?> out of 5 stars"><?php echo str_repeat('★', (int) $r['r']); ?></div><blockquote><?php echo esc_html($r['q']); ?></blockquote><figcaption><b><?php echo esc_html($r['n']); ?></b><span><?php echo esc_html($r['p']); ?></span></figcaption></figure><?php endforeach; endforeach; ?></div><?php endforeach; ?></div>
 <p class="rv-f"><a class="btn gold" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Shop the collection</a></p>
</div></div></section><?php endif; ?>
<?php if (!defined('ABSPATH')) exit; $shop = wc_get_page_permalink('shop'); ?>
<?php $tel = 'tel:+234' . ltrim(MC_PHONE, '0'); $mail = 'mailto:' . MC_EMAIL; ?>
<?php if (!$mc_dash) : ?><footer class="mft">
 <div class="wrap">
  <img class="mft-logo" src="<?php echo esc_url(mc_img('logo-white.png')); ?>" alt="Mariam Collectionzz">
  <p class="mft-tag">Luxury ready-to-wear for women, hand-finished in small batches since 2017. Kaftans, sets and occasion wear.</p>
  <div class="mft-soc">
   <a href="<?php echo esc_attr($tel); ?>" aria-label="Call <?php echo MC_PHONE; ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg></a>
   <a href="<?php echo esc_attr($mail); ?>" aria-label="Email us"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></a>
   <a href="<?php echo esc_url(home_url('/contact/')); ?>" aria-label="Contact page"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg></a>
   <?php foreach (['mc_ig' => ['Instagram', '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".6" fill="currentColor"/>'], 'mc_fb' => ['Facebook', '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/>'], 'mc_tt' => ['TikTok', '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5M14 3c.5 2.6 2.3 4.3 5 4.5"/>']] as $k => $sv) { $u = trim((string) get_option($k, '')); if ($u) echo '<a href="' . esc_url($u) . '" target="_blank" rel="noopener" aria-label="' . $sv[0] . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $sv[1] . '</svg></a>'; } ?>
  </div>
  <nav class="mft-cols" aria-label="Footer">
   <div><h4>Shop</h4><a href="<?php echo esc_url($shop); ?>">New In</a><?php foreach (['kaftans' => 'Kaftans', 'sets' => 'Sets', 'occasion' => 'Occasion'] as $s => $l) { $u = get_term_link($s, 'product_cat'); if (!is_wp_error($u)) echo '<a href="' . esc_url($u) . '">' . $l . '</a>'; } ?></div>
   <div><h4>Help</h4><a href="<?php echo esc_url(home_url('/shipping-returns/')); ?>">Shipping</a><a href="<?php echo esc_url(home_url('/size-guide/')); ?>">Size guide</a><a href="<?php echo esc_url(home_url('/contact/')); ?>">Contact</a><a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">My account</a></div>
   <div><h4>About</h4><a href="<?php echo esc_url(home_url('/about/')); ?>">Our story</a><a href="<?php echo esc_url(home_url('/shop-the-looks/')); ?>">The looks</a><a href="<?php echo esc_url(wc_get_account_endpoint_url('orders')); ?>">My orders</a><a href="<?php echo esc_url(wc_get_account_endpoint_url('wishlist')); ?>">Wishlist</a></div>
  </nav>
 </div>
 <div class="mft-copy"><p>© <?php echo date('Y'); ?> Mariam Collectionzz, Abuja</p></div>
</footer><?php endif; ?>
<a class="callfab" href="tel:+234<?php echo ltrim(MC_PHONE, '0'); ?>" aria-label="Call us"><svg viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg></a><div class="toast" id="toast"></div>
<?php wp_footer(); ?>
</body></html>
