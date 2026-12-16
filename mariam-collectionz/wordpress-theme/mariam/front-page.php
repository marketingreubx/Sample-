<?php get_header(); $shop = wc_get_page_permalink('shop'); $cat = fn($s) => ($u = get_term_link($s, 'product_cat')) && !is_wp_error($u) ? $u : $shop;
$new = wc_get_products(['limit' => 8, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC']); ?>
<main class="stack">
<div class="pan p-hero" data-z="1"><section class="rw" id="rw" aria-label="Featured looks">
  <div class="rw-ghost" id="rwGhost" aria-hidden="true"></div><div class="rw-floor"></div>
  <div class="rw-row" id="rwRow"></div>
  <div class="rw-text"><h1><span class="h1a">Kaftans, sets<br>&amp; gowns</span><span class="h1b"><span class="tw" data-words="for owambe|for weddings|for Sallah|in aso-oke|for every day">for owambe</span><span class="tw-c" aria-hidden="true"></span></span></h1><p>Made in small batches, made to measure on request, and delivered across Nigeria and abroad.</p>
    <div class="rw-b"><a class="btn gold" href="<?php echo esc_url($shop); ?>">Shop new in</a><a class="rw-l" href="<?php echo esc_url(home_url('/shop-the-looks/')); ?>">See the looks →</a></div>
    <div class="rw-look" id="rwLook"></div></div>
  <div class="rw-nav"><button class="rw-ar" data-d="-1" aria-label="Previous look">←</button><div class="rw-th" id="rwTh"></div><button class="rw-ar" data-d="1" aria-label="Next look">→</button></div>
</section>
</div>
<div class="pan" data-z="2">
<?php mc_trust(); ?>
<section id="new"><div class="wrap"><div class="sh"><h2>New In</h2><a class="ul" href="<?php echo esc_url($shop); ?>">View all</a></div>
<div class="grid"><?php foreach ($new as $p) echo mc_card($p); ?></div></div></section>
</div>
<div class="pan pan-cream stk" data-z="3">
<section class="cat2"><div class="wrap"><div class="sh cat2-h"><div><small class="eyebrow">Shop by category</small><h2>Find your style</h2></div><a class="ul" href="<?php echo esc_url($shop); ?>">View all</a></div><div class="cat2-g">
<?php foreach ([['kaftans','Kaftans',148,'Flowing, beaded, easy to wear'],['sets','Sets',165,'Two pieces, made to match'],['occasion','Occasion',162,'Organza and lace for big days']] as $c) : $term = get_term_by('slug', $c[0], 'product_cat'); $u = $cat($c[0]); $n = $term ? (int) $term->count : 0; ?>
<a class="cat2-t" href="<?php echo esc_url($u); ?>"><div class="cat2-im"><?php echo wp_get_attachment_image(get_post_thumbnail_id($c[2]), 'large', false, ['loading'=>'lazy','alt'=>esc_attr($c[1])]); ?></div><div class="cat2-c"><div><b><?php echo esc_html($c[1]); ?></b><span><?php echo esc_html($c[3]); ?> · <?php echo $n; ?> pieces</span></div><i aria-hidden="true"></i></div></a>
<?php endforeach; ?>
</div></div></section>
<?php mc_promo('Made to order, made for you','Occasion wear and custom fits, ready to order online and delivered to your door.','Shop now',wc_get_page_permalink('shop'),'gown-close.jpg','stripe-kaftan.jpg',''); ?>
</div>
<div class="pan pan-cream" data-z="4">
<?php mc_bestsellers(); ?>
</div>
<div class="pan over" data-z="5">
<?php /* how it works */ ?>
<section class="mc-how"><div class="wrap"><div class="mc-how-h"><span class="eyebrow">From our studio to your door</span><h2>How ordering works</h2></div><ol class="mc-flow">
 <li><em>01</em><b>Choose your piece</b><span>Browse the collection or shop the looks. Pick your size.</span></li>
 <li><em>02</em><b>Pay securely</b><span>Pay by bank transfer. You’ll get an order confirmation straight away.</span></li>
 <li><em>03</em><b>We finish &amp; ship</b><span>Every piece is checked by hand, then sent anywhere in Nigeria, the UK or the US.</span></li>
 <li><em>04</em><b>Track it</b><span>Sign in to see your order status from paid to delivered.</span></li></ol></div></section>
<section class="about" id="about"><div class="wrap ab"><img class="p" loading="lazy" src="<?php echo esc_url(mc_img('agbada-2.jpg')); ?>" alt="Hand-beaded kaftan">
  <div class="rv"><span class="eyebrow">Our story</span><h2>Made by hand, since 2017</h2><p>Mariam Collectionzz is a women’s ready-to-wear label built on hand-woven aso-oke and strip-woven cloth.</p><p>Each piece is cut in small batches and finished by hand, with beading, appliqué and fringe, so no two are exactly alike. We make clothes that are generous in shape, easy to wear, and made to last.</p><a class="btn" href="<?php echo esc_url(home_url('/about/')); ?>">Read our story</a></div></div></section>
</div>
<div class="pan" data-z="6">
<section style="padding-bottom:0"><div class="wrap"><div class="svc"><div><b>Free delivery</b><span>On orders over <?php echo mc_free_txt(); ?></span></div><div><b>Occasion wear</b><span>Order online, delivered nationwide</span></div><div><b>Hand-finished</b><span>Small batches, made with care</span></div></div></div></section>
<section><div class="wrap"><div class="gx gx-nl" style="--im:url(<?php echo esc_url(mc_img('gold-kaftan-2.jpg')); ?>)"><div class="gp news"><h2>Join our list</h2><p>New drops and private sales, straight to your inbox.</p><form id="nl"><input type="email" required placeholder="Email address" aria-label="Email"><button>Subscribe</button></form><div class="ok" id="ok"></div></div></div></div></section>
</div>
</main>
<?php get_footer(); ?>
