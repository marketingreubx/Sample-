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

// reveal
const io='IntersectionObserver'in window?new IntersectionObserver(es=>es.forEach(x=>{if(x.isIntersecting){x.target.classList.add('in');io.unobserve(x.target)}}),{threshold:.15}):null;
$$('.rv').forEach(r=>io?io.observe(r):r.classList.add('in'));

// Shop the Looks
const stage=$('#stage');if(!stage||!MC.looks||!MC.looks.length)return;
const LOOKS=MC.looks;
let cur=Math.min(3,LOOKS.length-1),detail=false,size='',hsOn=-1;
const row=$('#row'),zoom=$('#zoom'),zi=$('#zi'),zimg=$('#zimg'),panel=$('#rpanel');
row.innerHTML=LOOKS.map((l,i)=>`<figure data-i="${i}"><img src="${l.img}" alt="${l.tag}" loading="lazy"><span class="tag">${l.tag}</span></figure>`).join('');
$('#thumbs').innerHTML='<button class="ar" data-d="-1" aria-label="Previous">←</button>'+LOOKS.map((l,i)=>`<button data-t="${i}" aria-label="${l.tag}"><img src="${l.img}" alt=""></button>`).join('')+'<button class="ar" data-d="1" aria-label="Next">→</button>';
function center(){const f=row.children[cur];if(!f)return;row.style.transform=`translateX(${stage.clientWidth/2-(f.offsetLeft+f.offsetWidth/2)}px)`}
function select(i){cur=(i+LOOKS.length)%LOOKS.length;const l=LOOKS[cur];stage.style.setProperty('--bg',l.bg);$('#ghost').textContent=l.word;
  [...row.children].forEach((f,k)=>{f.classList.toggle('sel',k===cur);f.classList.toggle('near',Math.abs(k-cur)===1)});
  $$('[data-t]',$('#thumbs')).forEach((b,k)=>b.classList.toggle('on',k===cur));center()}
function base(){const zw=zoom.clientWidth,zh=zoom.clientHeight,r=zimg.naturalWidth/zimg.naturalHeight||.42,H=zh*1.1,W=H*r;zi.style.width=W+'px';zi.style.height=H+'px';zi._b={zw,zh,W,H};zi.style.transform=`translate(${(zw-W)/2}px,${-zh*.05}px) scale(1)`;zi.style.setProperty('--inv',1)}
function focus(k){const b=zi._b,l=LOOKS[cur];hsOn=k;$$('.hs',zi).forEach((h,n)=>h.classList.toggle('on',n===k));$$('.dl button',panel).forEach((h,n)=>h.classList.toggle('on',n===k));
  if(k<0||!b)return base();const s=1.9,[x,y]=l.hs[k];zi.style.transform=`translate(${b.zw/2-x*b.W*s}px,${b.zh*.48-y*b.H*s}px) scale(${s})`;zi.style.setProperty('--inv',1/s)}
function render(){const l=LOOKS[cur];size='';zimg.onload=base;zimg.src=l.img;if(zimg.complete)base();
  $$('.hs',zi).forEach(h=>h.remove());
  l.hs.forEach(([x,y,t],k)=>{const h=document.createElement('button');h.className='hs';h.style.left=x*100+'%';h.style.top=y*100+'%';h.innerHTML=(k+1)+`<span>${t}</span>`;h.onclick=()=>focus(hsOn===k?-1:k);zi.appendChild(h)});
  panel.innerHTML=`<div class="top"><h3>In this look <small>${l.hs.length} details</small></h3><button class="x" data-x aria-label="Close">&times;</button></div>
  <div class="body"><div class="pitem"><img src="${l.thumb||''}" alt=""><div><small>${l.sub||''}</small><b>${l.name}</b><div class="pr">${l.price}</div></div></div>
  <div class="psz">Select size</div><div class="psizes">${l.sizes.map(s=>`<button data-s="${s}">${s}</button>`).join('')}</div>
  <div class="dl"><div class="psz">Details</div>${l.hs.map(([,,t],k)=>`<button data-h="${k}"><i>${k+1}</i>${t}</button>`).join('')}<a class="ul" style="margin-top:1rem" href="${l.url}">View full details</a></div></div>
  <div class="pfoot"><div class="perr" id="perr2"></div><button class="pbtn" data-add><span>${l.in?'Add to bag':'Sold out'}</span><span>${l.price}</span></button></div>`;focus(-1)}
function open(i){select(i);detail=true;scrollTo({top:stage.getBoundingClientRect().top+scrollY-(innerWidth>1000?84:68),behavior:'smooth'});stage.classList.add('detail');render();requestAnimationFrame(base)}
function close(){detail=false;stage.classList.remove('detail')}
stage.addEventListener('click',e=>{
  const f=e.target.closest('figure[data-i]'),t=e.target.closest('[data-t]'),d=e.target.closest('[data-d]'),h=e.target.closest('[data-h]'),s=e.target.closest('.psizes [data-s]');
  if(f&&!detail)return open(+f.dataset.i);
  if(t)return detail?open(+t.dataset.t):select(+t.dataset.t);
  if(d)return detail?open(cur+ +d.dataset.d):select(cur+ +d.dataset.d);
  if(e.target.closest('[data-x]'))return close();
  if(h)return focus(hsOn===+h.dataset.h?-1:+h.dataset.h);
  if(s){size=s.dataset.s;$$('.psizes button',panel).forEach(b=>b.classList.toggle('on',b===s));$('#perr2').textContent='';return}
  if(e.target.closest('[data-add]')){const l=LOOKS[cur];if(!l.in)return;if(!size)return $('#perr2').textContent='Please choose a size.';
    post('mc_add',{id:l.id,size}).then(r=>{if(!r.success)return $('#perr2').textContent=r.data||'Could not add.';$$('.mc-cart-n').forEach(b=>{b.textContent=r.data.count;b.dataset.n=r.data.count});toast('Added to bag');close()})}
});
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&detail)close()});
addEventListener('resize',()=>{center();if(detail)base()});$$('img',row).forEach(i=>i.addEventListener('load',center));
select(cur);
})();
