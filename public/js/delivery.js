(()=>{const sel=document.getElementById('delivery_zone_id'),total=document.getElementById('grand-total'),line=document.getElementById('fee-line'),btn=document.getElementById('place-order-total'),lat=document.getElementById('lat'),lng=document.querySelector('[name=delivery_lng]');
if(!total||!line)return;const url=document.currentScript.dataset.url,fmt=n=>Math.round(n).toLocaleString('fr-FR')+' FCFA';let last='';
const exact=()=>document.querySelector('[name=delivery_mode]:checked')?.value==='position';
const mode=()=>{if(!sel)return;sel.disabled=exact();const l=document.querySelector('label[for=delivery_zone_id]');sel.hidden=exact();if(l)l.hidden=exact()};
const run=async force=>{const q=new URLSearchParams();if(!exact()&&sel&&sel.value)q.set('zone',sel.value);if(exact()&&lat&&lat.value&&lng&&lng.value){q.set('lat',lat.value);q.set('lng',lng.value)}
const key=q.toString();if(key===last&&!force)return;last=key;if(!key)return;
try{const r=await fetch(url+'?'+key,{headers:{Accept:'application/json'}});if(!r.ok||key!==last)return;const d=await r.json();if(!d.ready)return;const all=parseInt(total.dataset.base,10)+d.fee;
line.textContent=d.fee?fmt(d.fee):'Gratuite';total.textContent=fmt(all);if(btn)btn.textContent=fmt(all)}catch(e){last=''}};
sel&&sel.addEventListener('change',()=>run(true));document.querySelectorAll('[name=delivery_mode]').forEach(r=>r.onchange=()=>{mode();last='';line.textContent=exact()&&!lat.value?'Partagez votre position':'…';run(true)});mode();run();setInterval(run,1000);})();
