jQuery(function($){
 let points=[],selected='',address='',busy=false;
 function destination(){const prefix=$('#ship-to-different-address-checkbox').is(':checked')?'shipping_':'billing_';return {country:$('#'+prefix+'country').val()||'',postcode:($('#'+prefix+'postcode').val()||'').trim()};}
 function key(d){return d.country+'|'+d.postcode.toUpperCase();}
 function render(){const d=destination();if(key(d)!==address){points=[];selected='';}const select=$('#hh-relay-point');select.empty().append($('<option>').val('').text('Sélectionnez un point relais'));points.forEach(p=>select.append($('<option>').val(p.id).text([p.name,p.address,p.postcode,p.city].join(' — '))));select.val(selected);}
 $(document.body).on('updated_checkout',render);
 $(document).on('change','#hh-relay-point',function(){selected=this.value;});
 $(document).on('change','#billing_email,#billing_phone',function(){$(document.body).trigger('update_checkout');});
 $(document).on('click','#hh-find-relay',function(){
  if(busy)return;busy=true;const d=destination(),requested=key(d);$('#hh-relay-message').text('Recherche en cours…');
  $.post(hhCheckout.ajax,{action:'hh_relay_points',nonce:hhCheckout.nonce,...d}).done(function(result){
   if(requested!==key(destination()))return;
   if(result.success){points=result.data.points;address=requested;selected='';render();$('#hh-relay-message').text('Sélectionnez votre point relais dans la liste.');}
   else $('#hh-relay-message').text(result.data?.message||'Recherche indisponible.');
  }).fail(function(xhr){points=[];selected='';render();$('#hh-relay-message').text(xhr.responseJSON?.data?.message||'Recherche indisponible. Réessayez.');}).always(function(){busy=false;});
 });
});
