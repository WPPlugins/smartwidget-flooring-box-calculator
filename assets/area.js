(function(){'use strict';
 document.querySelectorAll('.swaf').forEach(function(root){
  var d=JSON.parse(root.dataset.settings),form=root.closest('form.cart');if(!form)return;form.classList.add('swaf-form');
  var area=root.querySelector('#swaf-area'),waste=root.querySelector('#swaf-waste'),err=root.querySelector('#swaf-error'),qty=form.querySelector('[name="quantity"]'),button=form.querySelector('.single_add_to_cart_button'),last=null,committed=false;
  var lang=d.pt?'pt-BR':d.locale, money=new Intl.NumberFormat(lang,{style:'currency',currency:d.currency,minimumFractionDigits:d.decimals,maximumFractionDigits:d.decimals}),number=new Intl.NumberFormat(lang,{maximumFractionDigits:4});
  function t(en,pt){return d.pt?pt:en;}function fmt(n){return number.format(n);}function cash(n){return money.format(n);}function packs(a,p,c){return Math.ceil(a*(100+p)/(c*100));}
  function read(){var s=area.value.trim().replace(',','.');if(!/^[0-9]+([.][0-9]*)?$/.test(s)||(s.split('.')[1]||'').length>2)return null;var n=Number(s);return n>0&&n<=100000?Math.round(n*10000):null;}
  function line(title,detail,cost){var row=document.createElement('div');row.className='swaf-line';var name=document.createElement('span');name.textContent=title;var hint=document.createElement('small');hint.textContent=detail;name.append(hint);var value=document.createElement('strong');value.textContent=cash(cost);row.append(name,value);root.querySelector('#swaf-lines').append(row);}
  function render(){
   var a=read(),valid=a!==null&&d.coverage>0,hasWaste=waste.checked,percent=hasWaste?Number(root.querySelector('[name="swaf_waste"]:checked').value):0;
   root.querySelector('#swaf-percents').hidden=!hasWaste;var show=!valid&&committed;err.hidden=!show;err.textContent=show?t('Enter an area greater than zero, up to 100,000 m², with at most two decimals.','Informe uma área maior que zero, até 100.000 m², com até duas casas decimais.'):'';area.setAttribute('aria-invalid',String(show));root.querySelector('#swaf-lines').replaceChildren();
   if(!valid){last=null;button.disabled=true;root.querySelector('#swaf-total').textContent='—';root.querySelector('#swaf-explain').textContent=t('Enter the area to calculate whole boxes.','Informe a área para calcular caixas inteiras e materiais.');return;}
   var boxes=packs(a,percent,d.coverage),base=a/10000,floorPrice=boxes*d.boxPrice,coverage=boxes*d.coverage/10000;
   if(qty)qty.value=String(boxes);
   root.querySelector('#swaf-explain').textContent=fmt(base)+' m²'+(percent?' + '+percent+'% = '+fmt(base*(100+percent)/100)+' m². ':'. ')+fmt(boxes)+' '+t('boxes cover ','caixas cobrem ')+fmt(coverage)+' m².';
   line(fmt(boxes)+' '+t('boxes','caixas'),fmt(coverage)+' m² '+t('coverage','de cobertura'),floorPrice);
   
   root.querySelector('#swaf-total').textContent=cash(floorPrice);last={boxes:boxes};button.disabled=false;button.textContent=d.editing?t('Update project','Atualizar projeto'):t('Add project to cart','Adicionar projeto ao carrinho');
  }
  area.addEventListener('input',function(){committed=false;render();});area.addEventListener('blur',function(){var s=area.value.trim();if(/^[0-9]+[,.]$/.test(s))area.value=s.slice(0,-1);committed=true;render();});root.querySelectorAll('input[type="checkbox"],input[type="radio"]').forEach(function(e){e.addEventListener('change',render);});
  form.addEventListener('submit',function(e){committed=true;render();if(!last){e.preventDefault();area.focus();}});render();
 });
})();
