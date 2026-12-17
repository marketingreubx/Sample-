(function(){
	var d=document;
	function rot(root,sel,ms){
		var items=root.querySelectorAll(sel),i=0,t;
		if(items.length<2)return function(){};
		function go(n){items[i].classList.remove('is-active');i=(i+n+items.length)%items.length;items[i].classList.add('is-active');}
		function start(){clearInterval(t);t=setInterval(function(){go(1);},ms);}
		start();
		return function(n){go(n);start();};
	}
	var an=d.querySelector('[data-awn-rotator]');
	if(an){var a=rot(an,'.awn-announce__msgs p',4500);an.addEventListener('click',function(e){var b=e.target.closest('[data-dir]');if(b)a(+b.dataset.dir);});}
	var hero=d.querySelector('[data-awn-hero]');
	if(hero){var h=rot(hero,'.awn-hero__img',5500);hero.addEventListener('click',function(e){var b=e.target.closest('[data-step]');if(b)h(+b.dataset.step);});}

	// Category chips filter the homepage grid.
	d.querySelectorAll('[data-awn-filter]').forEach(function(s){
		s.addEventListener('click',function(e){
			var b=e.target.closest('[data-f]');if(!b)return;
			s.querySelectorAll('[data-f]').forEach(function(x){x.classList.toggle('is-active',x===b);});
			var f=b.dataset.f;
			s.querySelectorAll('.awn-card').forEach(function(c){c.classList.toggle('is-hidden',f!=='*'&&(' '+c.dataset.cats+' ').indexOf(' '+f+' ')<0);});
		});
	});

	var header=d.getElementById('awn-header');
	if(header){addEventListener('scroll',function(){header.classList.toggle('is-stuck',scrollY>40);},{passive:true});}

	d.addEventListener('click',function(e){
		var t=e.target.closest('[data-awn-toggle]');
		if(t){
			var k=t.getAttribute('data-awn-toggle');
			if(k==='nav'){e.preventDefault();d.getElementById('awn-nav').classList.toggle('is-open');return;}
			if(k==='search'){e.preventDefault();var s=d.querySelector('.awn-search');s.classList.toggle('is-open');if(s.classList.contains('is-open'))s.querySelector('input[type=search]').focus();return;}
		}
		if(window.innerWidth<=900){
			var a=e.target.closest('.awn-nav li > a');
			if(a&&a.nextElementSibling&&!a.parentNode.classList.contains('is-open')){e.preventDefault();a.parentNode.classList.add('is-open');}
		}
		var nav=d.getElementById('awn-nav');
		if(nav&&nav.classList.contains('is-open')&&!e.target.closest('#awn-nav')&&!e.target.closest('.awn-burger'))nav.classList.remove('is-open');
	});
})();
