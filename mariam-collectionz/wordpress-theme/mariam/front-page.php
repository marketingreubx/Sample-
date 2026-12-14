<?php get_header(); $shop = wc_get_page_permalink('shop'); $cat = fn($s) => ($u = get_term_link($s, 'product_cat')) && !is_wp_error($u) ? $u : $shop;
$new = wc_get_products(['limit' => 8, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC']); ?>
<main class="stack">
<div class="pan p-hero stk" data-z="1"><div class="wrap"><div class="hbanner">
  <div class="hb-t"><small>Ready-to-wear · Est. 2017</small><h1>Hand-woven.<br><em>Hand-finished.</em></h1><p>Luxury aso-oke and beaded kaftans, sets and gowns, made in small batches and delivered across Nigeria.</p><div class="hb-b"><a class="btn gold" href="<?php echo esc_url($shop); ?>">Shop new in</a><a class="btn ghostw" href="<?php echo esc_url(home_url('/shop-the-looks/')); ?>">Shop the looks</a></div></div>
  <div class="hb-i"><img src="<?php echo esc_url(mc_img('leaf-kaftan.jpg')); ?>" alt="Petal kaftan"><img src="<?php echo esc_url(mc_img('striped-set.jpg')); ?>" alt="Kente stripe suit"><img src="<?php echo esc_url(mc_img('gown.jpg')); ?>" alt="Lace gown"></div>
</div></div>
<div class="wrap"><div class="hero">
  <a href="<?php echo esc_url($cat('kaftans')); ?>"><img src="<?php echo esc_url(mc_img('leaf-kaftan-2.jpg')); ?>" alt="The kaftan edit"><div class="cap"><small>New season</small><b>The Kaftan Edit</b><span>Shop kaftans</span></div></a>
  <a href="<?php echo esc_url($cat('sets')); ?>"><img src="<?php echo esc_url(mc_img('blue-overall.jpg')); ?>" alt="Sets"><div class="cap"><small>New season</small><b>Sets &amp; Suiting</b><span>Shop sets</span></div></a>
</div></div>
</div>
<div class="pan over" data-z="2">
<?php mc_trust(); ?>
<section id="new"><div class="wrap"><div class="sh"><h2>New In</h2><a class="ul" href="<?php echo esc_url($shop); ?>">View all</a></div>
<div class="grid"><?php foreach ($new as $p) echo mc_card($p); ?></div></div></section>
</div>
<div class="pan pan-cream" data-z="3">
<section style="padding-top:2rem"><div class="wrap"><div class="sh"><h2>Shop by category</h2></div><div class="cats">
  <a href="<?php echo esc_url($cat('kaftans')); ?>"><div class="im"><img loading="lazy" src="<?php echo esc_url(mc_img('leaf-kaftan.jpg')); ?>" alt=""></div><span>Kaftans →</span></a>
  <a href="<?php echo esc_url($cat('sets')); ?>"><div class="im"><img loading="lazy" src="<?php echo esc_url(mc_img('blue-overall.jpg')); ?>" alt=""></div><span>Sets →</span></a>
  <a href="<?php echo esc_url($cat('occasion')); ?>"><div class="im"><img loading="lazy" src="<?php echo esc_url(mc_img('gown.jpg')); ?>" alt=""></div><span>Occasion →</span></a>
</div></div></section>
<?php mc_promo('Made to order, made for you','Custom fittings and occasion wear. Call or text '.MC_PHONE.' to book yours.','Call now','tel:+234'.ltrim(MC_PHONE,'0'),'gown-close.jpg'); ?>
</div>
<div class="pan pan-cream stk" data-z="4">
<?php mc_looks_section(); ?>
</div>
<div class="pan over" data-z="5">
<?php /* how it works */ ?>
<section class="how"><div class="wrap"><div class="sh"><h2>How ordering works</h2></div><div class="steps">
 <div><i>1</i><b>Choose your piece</b><span>Browse the collection or shop the looks. Pick your size.</span></div>
 <div><i>2</i><b>Pay securely</b><span>Pay by card or bank transfer. You’ll get an order confirmation straight away.</span></div>
 <div><i>3</i><b>We finish &amp; ship</b><span>Every piece is checked by hand. Lagos 1–3 days, nationwide 3–7 days.</span></div>
 <div><i>4</i><b>Track it</b><span>Sign in to see your order status from paid to delivered.</span></div></div></div></section>
<section class="about" id="about"><div class="wrap ab"><img class="p" loading="lazy" src="<?php echo esc_url(mc_img('agbada-2.jpg')); ?>" alt="Hand-beaded kaftan">
  <div class="rv"><span class="eyebrow">Our story</span><h2>Made by hand, since 2017</h2><p>Mariam Collectionz is a women’s ready-to-wear label built on hand-woven aso-oke and strip-woven cloth.</p><p>Each piece is cut in small batches and finished by hand, with beading, appliqué and fringe, so no two are exactly alike. We make clothes that are generous in shape, easy to wear, and made to last.</p><a class="btn" href="<?php echo esc_url(home_url('/about/')); ?>">Read our story</a></div></div></section>
</div>
<div class="pan" data-z="6">
<section style="padding-bottom:0"><div class="wrap"><div class="svc"><div><b>Free delivery</b><span>On orders over ₦300,000</span></div><div><b>Custom &amp; occasion wear</b><span>Call <?php echo MC_PHONE; ?> to book</span></div><div><b>Hand-finished</b><span>Small batches, made with care</span></div></div></div></section>
<section><div class="wrap"><div class="news"><h2>Join our list</h2><p>New drops and private sales, straight to your inbox.</p><form id="nl"><input type="email" required placeholder="Email address" aria-label="Email"><button>Subscribe</button></form><div class="ok" id="ok"></div></div></div></section>
</div>
</main>
<?php get_footer(); ?>
