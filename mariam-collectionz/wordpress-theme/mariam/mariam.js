(()=>{
const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
const post=(a,d)=>fetch(MC.ajax,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({action:a,n:MC.nonce,...d})}).then(r=>r.json());
const toast=m=>{const t=$('#toast');t.textContent=m;t.classList.add('on');clearTimeout(t._t);t._t=setTimeout(()=>t.classList.remove('on'),2600)};
const ov=$('#ov'),md=$('#mdrawer');
const closeM=()=>{md.classList.remove('on');ov.classList.remove('on');document.body.classList.remove('menu-open')};
$('#burger')?.addEventListener('click',()=>{md.classList.add('on');ov.classList.add('on');document.body.classList.add('menu-open')});
ov?.addEventListener('click',closeM);$$('[data-close]').forEach(b=>b.onclick=closeM);

// wishlist
document.addEventListener('click',e=>{const h=e.target.closest('[data-heart]');if(!h)return;e.preventDefault();
  post('mc_wish',{id:h.dataset.heart}).then(r=>{if(!r.success)return;$$('[data-heart="'+h.dataset.heart+'"]').forEach(x=>x.classList.toggle('on',r.data.on));
   const w=$('[data-wn]');if(w){w.textContent=r.data.count;w.dataset.n=r.data.count}toast(r.data.on?'Saved to wishlist':'Removed from wishlist');
   if(!r.data.on&&h.closest('.mc-wish'))h.closest('.card').remove();document.cookie='mc_wish='+r.data.ids.join(',')+';path=/;max-age=15552000'})});

// product thumbs + size check
$$('.gal .th button').forEach(b=>b.onclick=()=>{const i=$('#mainimg');i.removeAttribute('srcset');i.src=b.dataset.full;$$('.gal .th button').forEach(x=>x.classList.toggle('on',x===b))});
$('form.cart')?.addEventListener('submit',e=>{if(!$('input[name=mc_size]:checked')){e.preventDefault();$('#sizeerr').textContent='Please choose a size.'}});

// newsletter
$('#nl')?.addEventListener('submit',e=>{e.preventDefault();post('mc_subscribe',{email:$('input',e.target).value}).then(r=>{$('#ok').textContent=r.data;if(r.success)e.target.reset()})});

// contact form
$('#ctForm')?.addEventListener('submit',e=>{e.preventDefault();const f=new FormData(e.target);post('mc_contact',Object.fromEntries(f)).then(r=>{const m=$('#ctErr');m.style.color=r.success?'#2f6b2a':'';m.textContent=r.data;if(r.success)e.target.reset()})});
// reveal
const io='IntersectionObserver'in window?new IntersectionObserver(es=>es.forEach(x=>{if(x.isIntersecting){x.target.classList.add('in');io.unobserve(x.target)}}),{threshold:.15}):null;
$$('.rv').forEach(r=>io?io.observe(r):r.classList.add('in'));

// Shop the Looks
const stage=$('#slStage');if(!stage||!MC.looks||!MC.looks.length)return;
const LOOKS=(MC.best&&MC.best.length)?MC.best:MC.looks,fig=$('#slFig'),img=$('#slImg'),panel=$('#slPanel'),th=$('#slThumbs');
let cur=0,size='',hs=-1;
th.innerHTML=LOOKS.map((l,i)=>`<button role="tab" data-t="${i}"><img src="${l.img}" alt="" loading="lazy" decoding="async"><span>${l.tag}</span></button>`).join('');
function show(i){cur=(i+LOOKS.length)%LOOKS.length;const l=LOOKS[cur];size='';hs=-1;
 stage.style.setProperty('--bg',l.bg);$('#slGhost').textContent=l.word;$('#slCount').textContent=`Look ${cur+1} of ${LOOKS.length}`;
 img.src=l.img;img.alt=l.tag;$$('.sl-dot',fig).forEach(d=>d.remove());
 l.hs.forEach(([x,y,t],k)=>{if(x==null)return;const d=document.createElement('button');d.className='sl-dot';d.style.left=x*100+'%';d.style.top=y*100+'%';d.innerHTML=`${k+1}<span>${t}</span>`;d.setAttribute('aria-label',t);d.onclick=()=>pick(hs===k?-1:k);fig.appendChild(d)});
 $$('[data-t]',th).forEach((b,k)=>{b.classList.toggle('on',k===cur);b.setAttribute('aria-selected',k===cur)});
 panel.innerHTML=`<div class="sl-p-top"><small>${l.sub||''}</small><h3>${l.name}</h3><div class="pr">${l.price}</div></div>
 <div class="sl-p-sec"><div class="lbl">Details in this look</div>${l.hs.map(([,,t],k)=>`<button class="sl-d" data-h="${k}"><i>${k+1}</i>${t}</button>`).join('')}</div>
 <div class="sl-p-sec"><div class="lbl">Select size</div><div class="psizes">${l.sizes.map(s=>`<button data-s="${s}">${s}</button>`).join('')}</div><a class="ul" href="${MC.size}">Size guide</a></div>
 <div class="sl-p-foot"><div class="perr" id="slErr"></div><button class="btn block" data-add ${l.in?'':'disabled'}>${l.in?'Shop now · '+l.price:'Sold out'}</button><a class="btn line block" href="${l.url}">View full details</a></div>`;
 const t=$(`[data-t="${cur}"]`,th);if(t&&th.scrollTo&&innerWidth<1000)th.scrollTo({left:t.offsetLeft-20,behavior:'smooth'})}
function pick(k){hs=k;$$('.sl-dot',fig).forEach((d,n)=>d.classList.toggle('on',n===k));$$('.sl-d',panel).forEach((d,n)=>d.classList.toggle('on',n===k))}
document.addEventListener('click',e=>{
 if(!e.target.closest('.sl'))return;
 const t=e.target.closest('[data-t]'),d=e.target.closest('.sl-ar'),h=e.target.closest('[data-h]'),s=e.target.closest('.psizes [data-s]');
 if(t)return show(+t.dataset.t);if(d)return show(cur+ +d.dataset.d);if(h)return pick(hs===+h.dataset.h?-1:+h.dataset.h);
 if(s){size=s.dataset.s;$$('.psizes button',panel).forEach(b=>b.classList.toggle('on',b===s));$('#slErr').textContent='';return}
 if(e.target.closest('[data-add]')){const l=LOOKS[cur];if(!l.in)return;if(!size)return $('#slErr').textContent='Please choose a size first.';
  post('mc_add',{id:l.id,size}).then(r=>{if(!r.success)return $('#slErr').textContent=r.data||'Could not add.';$$('.mc-cart-n').forEach(b=>{b.textContent=r.data.count;b.dataset.n=r.data.count});toast('Taking you to checkout');location.href=r.data.checkout||r.data.cart})}
});
const q=+new URLSearchParams(location.search).get('look');show(q>=0&&q<LOOKS.length&&location.search.includes('look=')?q:(3<LOOKS.length?3:0));
})();
// stacking sections: each panel sticks until its bottom is visible, the next slides over it
(()=>{const pans=[...document.querySelectorAll('.stack>.pan.stk')];if(!pans.length)return;
const hd=document.getElementById('hd');
const set=()=>{const mob=innerWidth<=1000;pans.forEach((p,i)=>{if(mob){p.style.removeProperty('top');return}const top=hd?hd.offsetHeight:0;p.style.setProperty('top',Math.min(top,innerHeight-p.offsetHeight)+'px','important')})};
addEventListener('load',set);addEventListener('resize',set);setTimeout(set,400);setTimeout(set,1500);set()})();
document.getElementById('sbtn')?.addEventListener('click',()=>{const s=document.getElementById('sbar');s.classList.toggle('on');if(s.classList.contains('on'))s.querySelector('input').focus()});

// home hero runway
(()=>{const row=document.getElementById('rwRow');if(!row||!MC.looks||!MC.looks.length)return;
const L=MC.looks.filter(l=>!l.x),sec=document.getElementById('rw'),gh=document.getElementById('rwGhost'),lk=document.getElementById('rwLook'),th=document.getElementById('rwTh');
row.innerHTML=L.map((l,i)=>`<figure data-i="${i}"><img src="${l.hero}" alt="${l.tag}" ${i<4?'':'loading="lazy"'} draggable="false"></figure>`).join('');
th.innerHTML=L.map((l,i)=>`<button data-t="${i}" aria-label="${l.tag}"><img src="${l.hero}" alt=""></button>`).join('');
let cur=Math.min(3,L.length-1),timer,user=false;
const url=i=>MC.looksUrl+'?look='+i;
function center(){const f=row.children[cur];if(!f)return;const cx=sec.clientWidth>1000?sec.clientWidth*.69:sec.clientWidth<=700?sec.clientWidth/2:sec.clientWidth/2;row.style.transform=`translateX(${cx-(f.offsetLeft+f.offsetWidth/2)}px)`}
function go(i){cur=(i+L.length)%L.length;const l=L[cur];sec.style.setProperty('--bg',l.bg);gh.textContent=l.word;
 [...row.children].forEach((f,k)=>{const d=Math.abs(k-cur);f.className=d===0?'sel':d===1?'n1':d===2?'n2':'far'});
 [...th.children].forEach((b,k)=>b.classList.toggle('on',k===cur));
 lk.innerHTML=`<span>Look ${cur+1} of ${L.length}</span><b>${l.name}</b><i>${l.price}</i><a class="ul" href="${url(cur)}">Shop this look →</a>`;
 center();const t=th.children[cur];if(t&&th.scrollTo)th.scrollTo({left:t.offsetLeft-th.clientWidth/2+t.clientWidth/2,behavior:'smooth'})}
function auto(){clearInterval(timer);if(user||matchMedia('(prefers-reduced-motion:reduce)').matches)return;timer=setInterval(()=>go(cur+1),4200)}
sec.addEventListener('click',e=>{const f=e.target.closest('figure'),t=e.target.closest('[data-t]'),d=e.target.closest('.rw-ar');
 if(f){user=true;clearInterval(timer);return +f.dataset.i===cur?location.href=url(cur):go(+f.dataset.i)}
 if(t){user=true;clearInterval(timer);return go(+t.dataset.t)}if(d){user=true;clearInterval(timer);go(cur+ +d.dataset.d)}});
sec.addEventListener('mouseenter',()=>clearInterval(timer));sec.addEventListener('mouseleave',auto);
let sx=0;sec.addEventListener('touchstart',e=>{sx=e.touches[0].clientX},{passive:true});sec.addEventListener('touchend',e=>{const dx=e.changedTouches[0].clientX-sx;if(Math.abs(dx)>45){user=true;clearInterval(timer);go(cur+(dx<0?1:-1))}});
addEventListener('resize',center);row.querySelectorAll('img').forEach(i=>i.addEventListener('load',center));
go(cur);auto();addEventListener('load',()=>{center();setTimeout(center,300)})})();

// home hero v6
(()=>{const m=document.getElementById('hxM');if(!m||!MC.looks||!MC.looks.length)return;const L=MC.looks.filter(l=>!l.x),sec=document.getElementById('hx'),lk=document.getElementById('hxLook'),c=document.getElementById('hxC'),u=i=>MC.looksUrl+'?look='+i,pad=n=>String(n).padStart(2,'0');
m.innerHTML=L.map((l,i)=>`<figure><a href="${u(i)}" tabindex="-1"><img src="${l.img}" alt="${l.name}" ${i?'loading="lazy"':''} draggable="false"></a></figure>`).join('');
let cur=0,timer;function go(i){cur=(i+L.length)%L.length;const l=L[cur];[...m.children].forEach((f,k)=>f.classList.toggle('on',k===cur));lk.innerHTML=`<b>${l.name}</b><span>${l.price}</span><a class="ul" href="${u(cur)}">Shop this look</a>`;c.textContent=pad(cur+1)+' / '+pad(L.length)}
function auto(){clearInterval(timer);if(matchMedia('(prefers-reduced-motion:reduce)').matches)return;timer=setInterval(()=>go(cur+1),6000)}
sec.querySelectorAll('[data-d]').forEach(b=>b.addEventListener('click',()=>{go(cur+ +b.dataset.d);auto()}));
let sx=0;m.addEventListener('touchstart',e=>{sx=e.touches[0].clientX},{passive:true});m.addEventListener('touchend',e=>{const dx=e.changedTouches[0].clientX-sx;if(Math.abs(dx)>45){go(cur+(dx<0?1:-1));auto()}});
go(0);auto()})();

/* v10 typing headline */
(function(){var el=document.querySelector('.rw-text .tw');if(!el)return;var w=(el.getAttribute('data-words')||'').split('|');if(w.length<2||window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;var i=0,n=w[0].length,del=false;
function tick(){var s=w[i];if(!del){n++;el.textContent=s.slice(0,n);if(n>=s.length){del=true;return setTimeout(tick,2200);}return setTimeout(tick,70);}n--;el.textContent=s.slice(0,n);if(n<=0){del=false;i=(i+1)%w.length;return setTimeout(tick,350);}setTimeout(tick,35);}
setTimeout(function(){del=true;tick();},2600);})();
/* v13: inner page banners - models move through all the looks */
(function(){var m=document.querySelector('.pb2-m[data-looks]');if(!m||window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;var L;try{L=JSON.parse(m.getAttribute('data-looks'))}catch(e){return}var n=L.length,i=+m.getAttribute('data-i')||0,im=m.querySelectorAll('img');if(im.length<3||n<3)return;L.forEach(function(u){var p=new Image();p.src=u});function set(){im[0].src=L[(i+n-1)%n];im[1].src=L[i];im[2].src=L[(i+1)%n]}setInterval(function(){if(document.hidden)return;m.classList.add('go');setTimeout(function(){i=(i+1)%n;set();m.classList.remove('go');m.classList.add('come');void m.offsetWidth;m.classList.remove('come')},520)},3400)})();
// v14 inner banner runway
(()=>{const m=document.querySelector('.pb2-run');if(!m)return;const row=m.querySelector('.pb2-row'),F=[...row.children],n=F.length;let cur=+m.dataset.i||0,timer;
function center(){const f=F[cur];if(f)row.style.transform=`translateX(${m.clientWidth/2-(f.offsetLeft+f.offsetWidth/2)}px)`}
function go(i){cur=(i+n)%n;F.forEach((f,k)=>{const d=Math.abs(k-cur);f.className=d===0?'sel':d===1?'n1':d===2?'n2':'far'});center()}
function auto(){clearInterval(timer);if(matchMedia('(prefers-reduced-motion:reduce)').matches)return;timer=setInterval(()=>{if(!document.hidden)go(cur+1)},4200)}
row.addEventListener('click',e=>{const f=e.target.closest('figure');if(f){go(F.indexOf(f));auto()}});
m.addEventListener('mouseenter',()=>clearInterval(timer));m.addEventListener('mouseleave',auto);
let sx=0;m.addEventListener('touchstart',e=>{sx=e.touches[0].clientX},{passive:true});m.addEventListener('touchend',e=>{const dx=e.changedTouches[0].clientX-sx;if(Math.abs(dx)>45){go(cur+(dx<0?1:-1));auto()}});
m.querySelectorAll('img').forEach(im=>im.complete||im.addEventListener('load',center));
addEventListener('resize',center);addEventListener('load',center);go(cur);auto()})();

// v17 currency switcher (display only; checkout is paid in naira)
(()=>{const R=(window.MCFX&&MCFX.rates)||{},S={NGN:'₦',USD:'$',GBP:'£',EUR:'€'},B=document.body.classList;
const geo=()=>{let z='';try{z=Intl.DateTimeFormat().resolvedOptions().timeZone||''}catch(e){}if(z==='Africa/Lagos')return'NGN';if(/^Europe\/(London|Belfast)|^Europe\/(Jersey|Guernsey|Isle_of_Man)/.test(z))return'GBP';if(/^Europe\//.test(z))return'EUR';return'USD'};
let cur=localStorage.getItem('mc_cur')||geo();if(!S[cur]||(cur!=='NGN'&&!R[cur]))cur='NGN';
const pay=B.contains('woocommerce-checkout')||B.contains('woocommerce-order-received')||B.contains('woocommerce-account');
const fmt=(n,c)=>c==='NGN'?'₦'+Math.round(n).toLocaleString('en-NG'):S[c]+(n*R[c]).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
const val=el=>{if(el.dataset.ngn===undefined)el.dataset.ngn=(el.textContent.replace(/[^0-9.]/g,'')||'0');return +el.dataset.ngn};
function conv(){if(!pay)document.querySelectorAll('.woocommerce-Price-amount').forEach(el=>{const b=el.querySelector('bdi')||el,t=fmt(val(el),cur);if(b.textContent!==t)b.textContent=t});
 const n=document.querySelector('[data-fxnote]');if(n){const tot=document.querySelector('.order-total .woocommerce-Price-amount');if(cur!=='NGN'&&tot){const t='You pay in naira. Your total is about '+fmt(val(tot),cur)+'.';if(n.textContent!==t)n.textContent=t;n.hidden=false}else n.hidden=true}}
document.querySelectorAll('[data-cur]').forEach(s=>{s.value=cur;s.addEventListener('change',()=>{cur=s.value;localStorage.setItem('mc_cur',cur);document.querySelectorAll('[data-cur]').forEach(x=>x.value=cur);conv()})});
let q;new MutationObserver(()=>{clearTimeout(q);q=setTimeout(conv,60)}).observe(document.body,{childList:true,subtree:true});conv()})();
/* v23 Category menu: click or tap to open, click outside or Esc to close */
(function(){document.querySelectorAll('.dd').forEach(function(dd){var b=dd.querySelector('.ddb');if(!b)return;b.setAttribute('aria-expanded','false');b.addEventListener('click',function(e){if(window.matchMedia('(hover:hover)').matches)return;if(dd.classList.contains('open'))return;e.preventDefault();var o=dd.classList.toggle('open');b.setAttribute('aria-expanded',o?'true':'false');});});document.addEventListener('click',function(e){document.querySelectorAll('.dd.open').forEach(function(dd){if(!dd.contains(e.target)){dd.classList.remove('open');var b=dd.querySelector('.ddb');if(b)b.setAttribute('aria-expanded','false');}});});document.addEventListener('keydown',function(e){if(e.key==='Escape')document.querySelectorAll('.dd.open').forEach(function(dd){dd.classList.remove('open');});});})();

/* v31 checkout: recalculate delivery as soon as country or state changes, even before street and city are typed */
(function(){if(!window.jQuery)return;jQuery(function($){if(!$('form.woocommerce-checkout').length)return;$(document.body).on('change','#billing_state,#billing_country,#shipping_state,#shipping_country',function(){setTimeout(function(){$(document.body).trigger('update_checkout');},50);});});})();
/* v32 bag count in header updates when items are removed or changed on the bag page */
(function(){if(!window.jQuery)return;jQuery(function($){function sync(){var n=0;if(!$('.cart-empty').length){$('form.woocommerce-cart-form input.qty').each(function(){n+=parseInt(this.value,10)||0;});}$('b.mc-cart-n').attr('data-n',n).text(n);}$(document.body).on('updated_wc_div updated_cart_totals removed_from_cart',sync);});})();
/* v41 menu: burger toggles, Escape closes */
(function(){var b=document.getElementById('burger'),m=document.getElementById('mdrawer'),o=document.getElementById('ov');if(!b||!m)return;function c(){m.classList.remove('on');o&&o.classList.remove('on');document.body.classList.remove('menu-open')}b.addEventListener('click',function(e){if(m.classList.contains('on')){c();e.stopImmediatePropagation()}},true);document.addEventListener('keydown',function(e){if(e.key==='Escape'&&m.classList.contains('on'))c()})})();
