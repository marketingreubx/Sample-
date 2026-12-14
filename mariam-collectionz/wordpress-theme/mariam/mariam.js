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
const LOOKS=MC.looks,fig=$('#slFig'),img=$('#slImg'),panel=$('#slPanel'),th=$('#slThumbs');
let cur=0,size='',hs=-1;
th.innerHTML=LOOKS.map((l,i)=>`<button role="tab" data-t="${i}"><img src="${l.img}" alt=""><span>${l.tag}</span></button>`).join('');
function show(i){cur=(i+LOOKS.length)%LOOKS.length;const l=LOOKS[cur];size='';hs=-1;
 stage.style.setProperty('--bg',l.bg);$('#slGhost').textContent=l.word;$('#slCount').textContent=`Look ${cur+1} of ${LOOKS.length}`;
 img.src=l.img;img.alt=l.tag;$$('.sl-dot',fig).forEach(d=>d.remove());
 l.hs.forEach(([x,y,t],k)=>{const d=document.createElement('button');d.className='sl-dot';d.style.left=x*100+'%';d.style.top=y*100+'%';d.innerHTML=`${k+1}<span>${t}</span>`;d.setAttribute('aria-label',t);d.onclick=()=>pick(hs===k?-1:k);fig.appendChild(d)});
 $$('[data-t]',th).forEach((b,k)=>{b.classList.toggle('on',k===cur);b.setAttribute('aria-selected',k===cur)});
 panel.innerHTML=`<div class="sl-p-top"><small>${l.sub||''}</small><h3>${l.name}</h3><div class="pr">${l.price}</div></div>
 <div class="sl-p-sec"><div class="lbl">Details in this look</div>${l.hs.map(([,,t],k)=>`<button class="sl-d" data-h="${k}"><i>${k+1}</i>${t}</button>`).join('')}</div>
 <div class="sl-p-sec"><div class="lbl">Select size</div><div class="psizes">${l.sizes.map(s=>`<button data-s="${s}">${s}</button>`).join('')}</div><a class="ul" href="${MC.size}">Size guide</a></div>
 <div class="sl-p-foot"><div class="perr" id="slErr"></div><button class="btn block" data-add ${l.in?'':'disabled'}>${l.in?'Add to bag · '+l.price:'Sold out'}</button><a class="btn line block" href="${l.url}">View full details</a></div>`;
 const t=$(`[data-t="${cur}"]`,th);if(t&&th.scrollTo&&innerWidth<1000)th.scrollTo({left:t.offsetLeft-20,behavior:'smooth'})}
function pick(k){hs=k;$$('.sl-dot',fig).forEach((d,n)=>d.classList.toggle('on',n===k));$$('.sl-d',panel).forEach((d,n)=>d.classList.toggle('on',n===k))}
document.addEventListener('click',e=>{
 if(!e.target.closest('.sl'))return;
 const t=e.target.closest('[data-t]'),d=e.target.closest('.sl-ar'),h=e.target.closest('[data-h]'),s=e.target.closest('.psizes [data-s]');
 if(t)return show(+t.dataset.t);if(d)return show(cur+ +d.dataset.d);if(h)return pick(hs===+h.dataset.h?-1:+h.dataset.h);
 if(s){size=s.dataset.s;$$('.psizes button',panel).forEach(b=>b.classList.toggle('on',b===s));$('#slErr').textContent='';return}
 if(e.target.closest('[data-add]')){const l=LOOKS[cur];if(!l.in)return;if(!size)return $('#slErr').textContent='Please choose a size first.';
  post('mc_add',{id:l.id,size}).then(r=>{if(!r.success)return $('#slErr').textContent=r.data||'Could not add.';$$('.mc-cart-n').forEach(b=>{b.textContent=r.data.count;b.dataset.n=r.data.count});toast('Added to your bag');$('#slErr').innerHTML='<a class="ul" href="'+r.data.cart+'">View bag &amp; checkout →</a>';$('#slErr').style.color='#2f6b2a'})}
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
const L=MC.looks,sec=document.getElementById('rw'),gh=document.getElementById('rwGhost'),lk=document.getElementById('rwLook'),th=document.getElementById('rwTh');
row.innerHTML=L.map((l,i)=>`<figure data-i="${i}"><img src="${l.hero}" alt="${l.tag}" ${i<4?'':'loading="lazy"'} draggable="false"></figure>`).join('');
th.innerHTML=L.map((l,i)=>`<button data-t="${i}" aria-label="${l.tag}"><img src="${l.hero}" alt=""></button>`).join('');
let cur=Math.min(3,L.length-1),timer,user=false;
const url=i=>MC.looksUrl+'?look='+i;
function center(){const f=row.children[cur];if(!f)return;const cx=sec.clientWidth>1000?sec.clientWidth*.6:sec.clientWidth/2;row.style.transform=`translateX(${cx-(f.offsetLeft+f.offsetWidth/2)}px)`}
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
