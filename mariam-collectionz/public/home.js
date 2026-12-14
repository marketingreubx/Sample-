const draw=()=>{$('#grid').innerHTML=products.slice(0,8).map(cardHTML).join('')||'<p style="grid-column:1/-1;text-align:center">Collection coming soon.</p>'};
document.addEventListener('products',draw);if(products.length)draw();
$('#nl').onsubmit=e=>{e.preventDefault();$('#ok').textContent='Thank you. You’re on the list.';e.target.reset()};
