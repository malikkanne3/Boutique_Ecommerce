(()=>{const me=document.currentScript,imgs=JSON.parse(me.dataset.imgs);
// listes « vendeurs » et « catégories » avec images
const enhance=()=>document.querySelectorAll('select[name=seller],select[name=category],select[name=category_id]').forEach(s=>{if(s.dataset.pic)return;s.dataset.pic=1;const map=imgs[s.name==='seller'?'seller':'category'];
const d=document.createElement('details');d.className='pick';const head=document.createElement('summary');head.className='form-select';const box=document.createElement('div');
const row=(el,o)=>{el.textContent='';const src=map[o.value];const i=document.createElement(src?'img':'i');if(src){i.src=src;i.alt=''}else i.className='bi bi-'+(s.name==='seller'?'shop':'tag');el.append(i,document.createTextNode(o.textContent.trim()))};
[...s.options].forEach(o=>{const b=document.createElement('button');b.type='button';row(b,o);b.onclick=()=>{s.value=o.value;row(head,o);d.open=false;s.dispatchEvent(new Event('change',{bubbles:true}))};box.append(b)});
row(head,s.options[s.selectedIndex]||s.options[0]);d.append(head,box);s.after(d);s.hidden=true;s.style.display='none'});
enhance();document.addEventListener('click',e=>document.querySelectorAll('details.pick[open]').forEach(d=>{if(!d.contains(e.target))d.open=false}));
// temps réel : on remplace le contenu seulement quand quelque chose a changé
const url=me.dataset.stamp;if(!url)return;let last=null,dirty=false;document.addEventListener('input',e=>{if(e.target.closest('main'))dirty=true});
const busy=m=>dirty||document.querySelector('dialog[open],.modal.show,details.pick[open]')||m.contains(document.activeElement)&&document.activeElement.matches('input,textarea,select')||m.querySelector('canvas,script,.wachat,#map,.leaflet-container,input[type=file],#grand-total');
const pill=()=>{if(document.querySelector('.live-pill'))return;const b=document.createElement('button');b.type='button';b.className='live-pill';b.textContent='Du nouveau : actualiser';b.onclick=()=>location.reload();document.body.append(b)};
const check=async()=>{if(document.hidden)return;try{const r=await fetch(url,{headers:{Accept:'application/json'}});if(!r.ok)return;const {stamp}=await r.json();if(last===null){last=stamp;return}if(stamp===last)return;last=stamp;
const m=document.querySelector('main');if(!m)return;if(busy(m))return pill();const h=await fetch(location.href);if(!h.ok)return;const n=new DOMParser().parseFromString(await h.text(),'text/html').querySelector('main');
if(n&&!n.querySelector('script')&&n.innerHTML!==m.innerHTML){m.innerHTML=n.innerHTML;enhance()}}catch(e){}};
setInterval(check,3000);check();document.addEventListener('visibilitychange',check);
})();
