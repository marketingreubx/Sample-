jQuery(function($){
	var $b=$('body'),url=function(e){return AWC.ajax.replace('%%endpoint%%',e);};
	function open(){ $b.removeClass('awc-modal-open'); $('#awc-modal').attr('aria-hidden','true'); $b.addClass('awc-drawer-open'); $('.awc-drawer').attr('aria-hidden','false'); }
	function close(){ $b.removeClass('awc-drawer-open awc-modal-open'); $('.awc-drawer,#awc-modal').attr('aria-hidden','true'); }
	function modal(html){ $('#awc-modal .awc-modal__body').html(html); $b.addClass('awc-modal-open'); $('#awc-modal').attr('aria-hidden','false'); }
	function apply(r){ if(r&&r.fragments){ $.each(r.fragments,function(k,v){$(k).replaceWith(v);}); $(document.body).trigger('wc_fragments_refreshed'); } }

	$(document).on('click','[data-awc-close]',function(e){e.preventDefault();close();});
	$(document).on('keyup',function(e){ if(e.key==='Escape')close(); });
	$(document).on('click','.awn-cart-link',function(e){ if(window.innerWidth>0){e.preventDefault();open();} });
	$(document.body).on('added_to_cart',open);

	// AJAX add to bag from single product form (simple + variable).
	$(document).on('submit','form.cart',function(e){
		var $f=$(this),$btn=$f.find('[type=submit]');
		if($f.closest('.product-type-external,.product-type-grouped').length)return;
		e.preventDefault();
		var d=$.grep($f.serializeArray(),function(x){return x.name!=='add-to-cart';});
		d.push({name:'awc_pid',value:$f.find('[name=add-to-cart]').val()||$btn.val()||$f.find('[name=product_id]').val()});
		$btn.addClass('loading').prop('disabled',true);
		$.post(url('awc_add'),$.param(d)).done(function(r){
			if(r&&r.success===false){alert(r.data&&r.data.message?r.data.message:'Please try again.');return;}
			apply(r);open();
		}).always(function(){$btn.removeClass('loading').prop('disabled',false);});
	});

	// Remove from drawer.
	$(document).on('click','.awc-rm',function(e){
		e.preventDefault();
		$('.awc-drawer__body').addClass('is-loading');
		$.get(this.href).always(function(){ $.post(url('awc_drawer')).done(apply).always(function(){$('.awc-drawer__body').removeClass('is-loading');}); });
	});

	// Currency dropdown.
	$(document).on('click','.awc-cur__btn',function(e){e.stopPropagation();$(this).parent().toggleClass('is-open');});
	$(document).on('click',function(){$('.awc-cur').removeClass('is-open');});

	// Quick view.
	$(document).on('click','[data-awc-qv]',function(e){
		e.preventDefault();e.stopPropagation();
		modal('<div class="awc-spin"></div>');
		$.get(url('awc_quickview'),{id:$(this).data('awc-qv')}).done(function(h){
			modal(h);
			var $f=$('#awc-modal .variations_form');
			if($f.length&&$.fn.wc_variation_form){$f.wc_variation_form();}
			swatches($('#awc-modal'));
		});
	});

	// Turn variation dropdowns into colour swatches and length buttons.
	function swatches($root){
		$root.find('table.variations select').each(function(){
			var $s=$(this);if($s.data('awc'))return;$s.data('awc',1);
			var isColour=/colou?r/i.test($s.attr('name')),$w=$('<div class="awc-sw'+(isColour?' awc-sw--colour':'')+'"/>');
			$s.find('option').each(function(){
				if(!this.value)return;
				var $b=$('<button type="button"/>').attr({'data-v':this.value,title:$(this).text(),'aria-label':$(this).text()});
				if(isColour){$b.append($('<i/>').css('background',(AWC.swatches||{})[this.value]||'#ccc'));}else{$b.text($(this).text());}
				$w.append($b);
			});
			$s.addClass('awc-hidden').after($w);
			var $label=$s.closest('tr').find('th label'),base=$label.text();
			function sync(){
				var v=$s.val();$w.find('button').each(function(){
					var o=$s.find('option[value="'+$(this).data('v')+'"]');
					$(this).toggleClass('is-on',$(this).data('v')==v).prop('disabled',!o.length||o.prop('disabled'));
				});
				if(isColour)$label.html(base+(v?' <span>· '+$s.find('option:selected').text()+'</span>':''));
			}
			$w.on('click','button',function(){var v=$(this).data('v');$s.val($s.val()==v?'':v).trigger('change');});
			$s.closest('form').on('woocommerce_update_variation_values reset_data',function(){setTimeout(sync,0);});
			$s.on('change',sync);sync();
		});
	}
	swatches($(document.body));

	// Size guide.
	$(document).on('click','[data-awc-open=size-guide]',function(){ modal($('#awc-size-guide').html()); });

	// Wishlist (stored in the browser).
	var key='awc_wish',get=function(){try{return JSON.parse(localStorage.getItem(key))||[];}catch(e){return [];}};
	function paint(){ var w=get(); $('.awn-wish-count').text(w.length); $('[data-awc-wish]').each(function(){ $(this).toggleClass('is-on',w.indexOf(+$(this).data('awc-wish'))>-1); }); }
	$(document).on('click','[data-awc-wish]',function(e){
		e.preventDefault();e.stopPropagation();
		var id=+$(this).data('awc-wish'),w=get(),i=w.indexOf(id);
		i>-1?w.splice(i,1):w.unshift(id); localStorage.setItem(key,JSON.stringify(w)); paint();
	});
	var $wl=$('[data-awc-wishlist]');
	if($wl.length&&get().length){ $.get(url('awc_wishlist'),{ids:get().join(',')}).done(function(h){$wl.html(h);paint();}); }
	paint();

	// Checkout add-on toggles totals refresh.
	$(document).on('change','input[name=awc_bump]',function(){ $(document.body).trigger('update_checkout'); });
});
