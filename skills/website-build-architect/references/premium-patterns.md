# Premium Build Patterns

Proven patterns from a live luxury spa build (WordPress, Elementor, custom theme layer). Each pattern solved a real complaint from a real client. Use them when building the site, not just specifying it.

## Contents
1. Design tokens
2. Solid header that beats theme overrides
3. Hero: dark overlay, slideshow, Ken Burns
4. Inner page hero component
5. Glass and card surfaces
6. Contact panel (one card, not four)
7. Before and after compare slider
8. Server rendered review marquee
9. Real faces in social proof
10. Editorial article template
11. Restyling Elementor pages without touching Elementor data
12. Mobile rules
13. Verify, deploy, roll back
14. Client feedback lessons

---

## 1. Design tokens

```css
:root{
  --ink:#15110c;           /* deep tone: text, dark sections, primary dark button */
  --cream:#f6f1e9;         /* page base, never pure white */
  --gold:#e2a94f;          /* accent */
  --gold-text:#a66d14;     /* accent that passes contrast on cream for small text */
  --muted:#6b6052;         /* body copy on cream, 4.5:1+ */
  --ease:cubic-bezier(.22,1,.36,1);
}
```
- Headings: a geometric display face (Sora 600, letter-spacing -.03em to -.045em). Body: a humanist sans (Albert Sans 16 to 17.5px, line-height 1.6 to 1.85).
- Eyebrows: 12px, 700, letter-spacing .16em, uppercase, accent colour.
- Gold gradient for highlighted words in headings: `background:linear-gradient(100deg,#f6dca5,#e9b96a 50%,#d79a3c);-webkit-background-clip:text;color:transparent`.
- Primary button: gold gradient pill, 50 to 54px tall, dark text, warm coloured shadow. Secondary: dark pill or glass pill. Never more than two buttons side by side.

## 2. Solid header that beats theme overrides

Old themes and plugins force transparent headers with `!important` rules scoped to `body.home`. Doubling the ID wins without touching their code:
```css
#siteHeader#siteHeader,
#siteHeader#siteHeader.scrolled,
body.home #siteHeader#siteHeader:not(.scrolled){background:#2e2e2e!important;backdrop-filter:none!important;box-shadow:none!important}
```
Then make nav links light and the hamburger lines white. One solid colour beats "clever" transparent states that clients read as broken.

## 3. Hero: dark overlay, slideshow, Ken Burns

The client's top complaint was text not being readable. Overlay strength that finally satisfied them:
```css
.hero{position:relative;min-height:min(92svh,780px);display:flex;align-items:flex-end;isolation:isolate;color:#fff}
.hero-bg{position:absolute;inset:0;z-index:-2}
.hero-bg img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;animation:slide 24s linear infinite}
.hero-bg img:nth-child(1){animation-delay:-1s}   /* first slide visible at load, counts for LCP */
.hero-bg img:nth-child(2){animation-delay:5s}
.hero-bg img:nth-child(3){animation-delay:11s}
.hero-bg img:nth-child(4){animation-delay:17s}
@keyframes slide{0%{opacity:0;transform:scale(1.08)}4%{opacity:1}25%{opacity:1}30%{opacity:0;transform:scale(1)}100%{opacity:0}}
@media (prefers-reduced-motion:reduce){.hero-bg img{animation:none}.hero-bg img:first-child{opacity:1}}
/* mobile: dark top for the header, lighter middle, near black bottom where the text sits */
.hero:before{content:"";position:absolute;inset:0;z-index:-1;background:linear-gradient(180deg,rgba(10,7,4,.78),rgba(10,7,4,.62) 35%,rgba(10,7,4,.78) 60%,rgba(10,7,4,.97))}
@media(min-width:900px){.hero:before{background:linear-gradient(90deg,rgba(10,7,4,.95),rgba(10,7,4,.85) 38%,rgba(10,7,4,.62) 68%,rgba(10,7,4,.5)),linear-gradient(0deg,rgba(10,7,4,.75),transparent 45%)}}
.hero h1,.hero p{text-shadow:0 2px 24px rgba(0,0,0,.45)}
```
- Mobile hero must be short (about 70 to 78svh), not a full screen tall image. Use the same image as desktop with `object-position` tuned to the face.
- Preload only the first slide with `fetchpriority="high"`.
- Remove floating rating chips from the hero. Clients find them cluttered; put proof under the CTA as faces plus one line instead.

## 4. Inner page hero component

One PHP helper renders every inner page hero, so About, Contact, Blog, Services and Academy all match:
```php
function phero($crumb,$h1,$lead,$img,$ctas='',$pos='center'){
  echo '<section class="lp-hero"><div class="lp-hero-bg"><img src="'.esc_url($img).'" alt="" fetchpriority="high" style="object-position:'.esc_attr($pos).'"></div><div class="lp-hero-in">'
     .'<nav class="lp-crumb"><a href="/">Home</a><span>/</span>'.esc_html($crumb).'</nav><h1>'.$h1.'</h1><p class="lp-lead">'.esc_html($lead).'</p>'
     .($ctas?'<div class="lp-ctas">'.$ctas.'</div>':'').'</div></section>';
}
```
- Headline pattern: short claim with one highlighted word ("Let's plan your <em>visit</em>", "Where Abuja comes to <em>unwind</em>").
- Content bottom-aligned, breadcrumb above the H1, CTAs side by side on mobile (`flex:1 1 0`), never stacked full width.
- Choose a photo per page that shows the actual place or treatment. A cropped arm in a glove is not a hero.

## 5. Glass and card surfaces

```css
.glass{background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.35);-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px)}
.card{background:#fff;border:1px solid rgba(21,17,12,.06);border-radius:24px;box-shadow:0 18px 44px -30px rgba(40,25,10,.5)}
.footer{background:#3b2414 url(bg.jpg) center/cover}
.footer:before{background:linear-gradient(180deg,rgba(110,66,34,.72),rgba(52,31,16,.92))} /* warm brown glass footer */
```
Use glass only over imagery or dark sections. On cream use white cards with soft, low, warm shadows.

## 6. Contact panel (one card, not four)

Four tall icon cards stacked on mobile look templated. Replace with one white panel of rows that overlaps the hero by 28 to 52px:
```html
<div class="panel">
  <a class="row" href="tel:+234..."><span class="ic">[phone svg]</span><span><small>Call or text</small><b>+234 ...</b></span><span class="go">↗</span></a>
  ...
</div>
```
Rows divided by hairlines on mobile, a 4 column bar with vertical hairlines on desktop. Icons in a thin outlined circle, not gradient squares (gradient icon squares read as AI generated).

## 7. Before and after compare slider

Lessons: dragging must move the divider, never the card or the page. Drag anywhere on the photo.
```js
function cmp(el){
  var drag=false;
  function set(p){p=Math.max(0,Math.min(100,p));el.style.setProperty('--p',p+'%')}
  function at(e){var r=el.getBoundingClientRect();set((e.clientX-r.left)/r.width*100)}
  el.addEventListener('pointerdown',function(e){drag=true;try{el.setPointerCapture(e.pointerId)}catch(x){}at(e)});
  el.addEventListener('pointermove',function(e){if(drag){at(e);e.preventDefault()}});
  ['pointerup','pointercancel','lostpointercapture'].forEach(function(t){el.addEventListener(t,function(){drag=false})});
  el.addEventListener('touchmove',function(e){if(drag&&e.cancelable)e.preventDefault()},{passive:false});
  el.addEventListener('dragstart',function(e){e.preventDefault()});
}
```
```css
.cmp{position:relative;touch-action:pan-y;cursor:ew-resize;user-select:none;-webkit-touch-callout:none}
.cmp img{pointer-events:none}
.cmp img.b{position:absolute;inset:0;clip-path:inset(0 calc(100% - var(--p)) 0 0)}
```
- Prepare pairs with identical crop and size (e.g. 630x692 WebP, centre crop) so faces line up. Match pairs by face side and person, and ask the client to confirm.
- Never show the same person twice. Clients notice duplicates immediately.
- Put the strongest transformation first.

## 8. Server rendered review marquee

Third party review widgets often render nothing because their JS fails or is deferred. Parse the plugin's HTML on the server (DOMDocument plus XPath), cache in a transient, and output plain cards:
```css
.rv-track{display:flex;gap:16px;width:max-content;animation:rv 90s linear infinite}
.rv:hover .rv-track,.rv:active .rv-track{animation-play-state:paused}
@keyframes rv{to{transform:translateX(calc(-50% - 8px))}}
```
Duplicate the cards once (second set `aria-hidden="true"`) for a seamless loop. Keep only 4 star and up reviews that have text.

## 9. Real faces in social proof

Use real reviewer photos for the "9 in 10 guests rebook" avatars. Filter out letter avatars automatically: downscale to 24x24 and keep only images with 80+ distinct colours. Style: 40px circles, `object-fit:cover; object-position:center 30%`, overlapping by 10px.

## 10. Editorial article template

Replaces default blog layouts that look dated:
- Dark header band with breadcrumb, H1 (clamp 32 to 56px), author avatar, date, reading time (`words / 220`).
- Rounded cover image that overlaps from the dark band into the cream body (aspect 16/10 mobile, 21/9 desktop).
- Body column max 720px, 17.5px / 1.85, first paragraph 20px, H2 in the display face, gold dot bullets, numbered circles for ordered lists, styled tables with a dark header row.
- Sticky dark booking card in a 330px sidebar on desktop; it falls after the article on mobile.
- Reading progress bar with no JS: `animation:grow linear both; animation-timeline:scroll(root)`.
- Related posts as a swipe row on mobile (`scroll-snap-type:x mandatory`, cards 82% wide).
- Remove the first in-body image if it repeats the cover image.
- Restyle legacy in-content CTA boxes so headings are never dark on dark.

## 11. Restyling Elementor pages without touching Elementor data

When pages are built from custom Elementor HTML widgets, do not rebuild them. Wrap them:
```php
add_action('template_redirect', function(){
  if(!is_page('services')) return;
  add_filter('body_class', function($c){ $c[]='skin'; return $c; });
  ob_start(); phero(/* page values */); $hero = ob_get_clean();
  ob_start(function($html) use($hero){
    $i = strpos($html, '<div data-elementor-type="wp-page"');
    return $i === false ? $html : substr_replace($html, $hero, $i, 0);
  });
}, 2);
```
Then, under `.skin`, hide the old banner, switch headings to the display face (target `.elementor-heading-title` inside the widget class), turn category links into a sticky, horizontally scrolling chip bar, put prices in the accent colour, and round every card. Hide duplicated intro headings by their Elementor element ID.

## 12. Mobile rules

- Test at 390px (iPhone 13/14) and 360px. No horizontal scroll: check `document.documentElement.scrollWidth === innerWidth`.
- Section padding 56 to 72px on mobile, 96 to 120px desktop. Container side padding 20px.
- H1 never below 32px, body never below 16px, inputs 16px (stops iOS zoom).
- Tap targets 44px minimum; primary buttons 50px.
- Two CTAs sit side by side at equal width; long button labels get shortened, not wrapped.
- Grids of 3+ cards become horizontal scroll-snap rows on mobile instead of a tall stack.
- Long lists (FAQs) show 6 items on inner pages, not 19.
- Floating chat or WhatsApp bubbles must not cover CTAs or form fields; keep a bottom safe area (`env(safe-area-inset-bottom)`).
- Hide desktop-only decoration (floating chips, side cards) below 900px rather than shrinking it.
- Sticky elements under a fixed header need `top:<header height>`.

## 13. Verify, deploy, roll back

- Never report "done" from code alone. Render the live page in a headless browser (Playwright, iPhone 13 profile and a 1366px desktop), look at the screenshot, then report.
- Deploy pattern for a live WordPress site: back up each file, write the new version, `opcache_reset()`, request each key page and check for 200, no "Fatal error", and the footer marker; on any failure restore every backup automatically; only then purge the page cache.
- Bump the asset version string on every CSS change so returning visitors do not see the old stylesheet.
- Watch for output filters in old plugins (for example one stripping every wa.me link) before adding CTAs that depend on them.

## 14. Client feedback lessons

- "Premium" to clients means: dark readable heroes, real photos of their space and their clients, fewer elements per screen, consistent buttons, and no empty or broken looking areas.
- Every removed component (a footer card, a chip) can leave an empty grid column. Recheck the layout after removals.
- Duplicate content anywhere (two FAQ blocks, repeated titles, the same face twice) is read as carelessness.
- Show the result, state what changed in plain language, and name anything that could not be done and why.
