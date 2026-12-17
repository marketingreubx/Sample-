(function(){
	var d=document;
	d.addEventListener('click',function(e){
		var t=e.target.closest('[data-awn-toggle]');
		if(t){
			var k=t.getAttribute('data-awn-toggle');
			if(k==='nav'){e.preventDefault();d.getElementById('awn-nav').classList.toggle('is-open');return;}
			if(k==='search'){e.preventDefault();var s=d.querySelector('.awn-search');s.classList.toggle('is-open');if(s.classList.contains('is-open'))s.querySelector('input').focus();return;}
		}
		// mobile: tap a parent item to open its submenu
		if(window.innerWidth<=900){
			var a=e.target.closest('.awn-nav li > a');
			if(a&&a.nextElementSibling&&!a.parentNode.classList.contains('is-open')){e.preventDefault();a.parentNode.classList.add('is-open');}
		}
		var nav=d.getElementById('awn-nav');
		if(nav&&nav.classList.contains('is-open')&&!e.target.closest('#awn-nav')&&!e.target.closest('.awn-burger'))nav.classList.remove('is-open');
	});
})();
