<?php
if (!defined('ABSPATH')) exit;
/* Style assistant: asks 3 questions, recommends pieces */
function mc_stylist_data() {
    $tags = [ // slug => [occasions, styles]
        'Lace Corset Gown' => [['wedding'], ['glam']],
        'Gilded Kaftan' => [['wedding','party'], ['glam','easy']],
        'Sunrise Set' => [['wedding','party'], ['glam','tailored']],
        'Kente Stripe Suit' => [['wedding','everyday'], ['tailored']],
        'Spiral Kaftan' => [['party','everyday'], ['easy','glam']],
        'Indigo Strap Set' => [['party','everyday'], ['tailored']],
        'Rose Fringe Tunic' => [['party','everyday'], ['easy']],
        'Petal Kaftan' => [['everyday','party'], ['easy']],
        'Cocoa Stripe Kaftan' => [['everyday'], ['easy','tailored']],
    ];
    $out = [];
    foreach (wc_get_products(['limit' => 30, 'status' => 'publish']) as $p) {
        if (!$p->is_in_stock()) continue;
        $t = $tags[str_replace("The ","",$p->get_name())] ?? [['everyday','party'], ['easy']];
        $out[] = ['n' => $p->get_name(), 'p' => (float) $p->get_price(), 'ps' => wp_strip_all_tags(wc_price($p->get_price())), 'u' => get_permalink($p->get_id()), 'i' => get_the_post_thumbnail_url($p->get_id(), 'thumbnail'), 's' => get_post_meta($p->get_id(), '_mc_subtitle', true), 'o' => $t[0], 'st' => $t[1]];
    }
    return $out;
}
add_action('wp_footer', function () {
    if (is_cart() || is_checkout() || is_account_page()) return;
    $data = wp_json_encode(['items' => mc_stylist_data(), 'phone' => MC_PHONE, 'size' => home_url('/size-guide/')]); ?>
<button class="sty-fab" id="styFab" aria-label="Help me choose"><span>&#10022;</span> Help me choose</button>
<div class="sty" id="sty" hidden><div class="sty-h"><div><b>Style assistant</b><small>Answer 3 quick questions</small></div><button id="styX" aria-label="Close">&times;</button></div><div class="sty-b" id="styB"></div></div>
<script>(()=>{const D=<?php echo $data; ?>,fab=document.getElementById('styFab'),box=document.getElementById('sty'),b=document.getElementById('styB');if(!fab)return;
const Q=[{k:'o',t:'What are you shopping for?',a:[['wedding','A wedding or big celebration'],['party','A party or night out'],['everyday','Church, work or everyday']]},
{k:'st',t:'What style feels like you?',a:[['easy','Easy, flowing and comfortable'],['tailored','Sharp and tailored'],['glam','Glam and eye-catching']]},
{k:'b',t:'What is your budget?',a:[['100000','Under ₦100,000'],['150000','Up to ₦150,000'],['200000','Up to ₦200,000'],['0','No limit']]}];
let ans={},step=0;
const msg=(who,h)=>{const d=document.createElement('div');d.className='sty-m '+who;d.innerHTML=h;b.appendChild(d);b.scrollTop=b.scrollHeight;return d};
function ask(){const q=Q[step];msg('bot',q.t);const w=document.createElement('div');w.className='sty-c';q.a.forEach(([v,l])=>{const c=document.createElement('button');c.textContent=l;c.onclick=()=>{w.remove();ans[q.k]=v;msg('me',l);step++;step<Q.length?setTimeout(ask,350):setTimeout(rec,450)};w.appendChild(c)});b.appendChild(w);b.scrollTop=b.scrollHeight}
function rec(){const bud=+ans.b;let r=D.items.map(x=>{let s=0;if(x.o.includes(ans.o))s+=3;if(x.st.includes(ans.st))s+=2;if(bud&&x.p>bud)s-=5;else if(bud)s+=1;return{...x,s}}).sort((a,b)=>b.s-a.s).slice(0,3);
 if(!r.length||r[0].s<=0&&bud){r=D.items.slice().sort((a,b)=>a.p-b.p).slice(0,3);msg('bot','Nothing matches that budget exactly, so here are our most accessible pieces:')}else msg('bot','Here is what I would pick for you:');
 r.forEach((x,i)=>msg('bot','<a class="sty-p" href="'+x.u+'"><img src="'+(x.i||'')+'" alt=""><span><b>'+(i==0?'★ Top pick · ':'')+x.n+'</b><em>'+x.s+'</em><strong>'+x.ps+'</strong></span></a>'));
 msg('bot','Not sure of your size? <a href="'+D.size+'">Check the size guide</a>, or call us on <a href="tel:+234'+D.phone.replace(/^0/,'')+'">'+D.phone+'</a> and we will help.');
 const w=document.createElement('div');w.className='sty-c';const c=document.createElement('button');c.textContent='Start again';c.onclick=()=>{b.innerHTML='';ans={};step=0;start()};w.appendChild(c);b.appendChild(w);b.scrollTop=b.scrollHeight}
function start(){msg('bot','Hi! Not sure what to pick? Tell me a little and I will recommend pieces for you.');ask()}
fab.onclick=()=>{box.hidden=false;fab.hidden=true;if(!b.children.length)start()};document.getElementById('styX').onclick=()=>{box.hidden=true;fab.hidden=false};
})();</script>
<?php });