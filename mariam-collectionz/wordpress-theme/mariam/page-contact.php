<?php get_header(); mc_page_banner(); $tel = '+234' . ltrim(MC_PHONE, '0'); ?>
<main class="wrap"><div class="ct"><div class="ct-info"><h2>Talk to us</h2><p>Ask about sizing, delivery, custom orders or an event outfit. We reply within one working day.</p>
<div class="ct-card"><small>Call or text</small><a href="tel:<?php echo $tel; ?>"><?php echo MC_PHONE; ?></a></div>
<div class="ct-card"><small>Email</small><a href="mailto:<?php echo esc_attr(MC_EMAIL); ?>"><?php echo esc_html(MC_EMAIL); ?></a></div>
<div class="ct-card"><small>Delivery</small><span>Nigeria, UK &amp; US · Free in Nigeria over <?php echo mc_free_txt(); ?></span></div>
</div>
<form class="ct-form" id="ctForm"><h2>Send an enquiry</h2><div class="fld"><div><label class="lab">Name *</label><input name="name" required></div><div><label class="lab">Phone</label><input name="phone" type="tel"></div><div class="full"><label class="lab">Email</label><input name="email" type="email"></div>
<div class="full"><label class="lab">What is it about?</label><select name="topic"><option>Choosing a size</option><option>Custom / made to measure</option><option>Event or wedding outfit</option><option>An existing order</option><option>Something else</option></select></div>
<div class="full"><label class="lab">Message *</label><textarea name="message" rows="5" required></textarea></div></div><div class="err" id="ctErr"></div><button class="btn block" style="height:54px">Send enquiry</button></form></div></main>
<?php get_footer(); ?>
