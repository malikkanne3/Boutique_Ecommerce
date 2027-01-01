(()=>{const grid=document.getElementById('sk-grid');if(!grid)return;
const views=document.querySelectorAll('[data-view]');
const setView=v=>{grid.classList.toggle('list',v==='list');views.forEach(b=>b.classList.toggle('on',b.dataset.view===v));try{localStorage.setItem('shop-view',v)}catch(e){}};
views.forEach(b=>b.onclick=()=>setView(b.dataset.view));let v='grid';try{v=localStorage.getItem('shop-view')||v}catch(e){}setView(v);
// aperçu rapide
const d=document.querySelector('.sk-quick');
const decorate=root=>root.querySelectorAll('.pcard-media').forEach(m=>{if(m.querySelector('.sk-eye'))return;const b=document.createElement('button');b.type='button';b.className='sk-eye';b.innerHTML='<i class="bi bi-eye"></i> Aperçu';
b.onclick=()=>{const c=m.closest('.pcard');d.querySelector('img').src=c.querySelector('.pcard-img img').src;d.querySelector('h3').textContent=c.querySelector('.pcard-name').textContent;d.querySelector('b').textContent=c.querySelector('.pcard-price').firstChild.textContent;d.querySelector('a').href=c.querySelector('.pcard-name').href;d.showModal()};m.append(b)});
decorate(grid);d.querySelector('.x').onclick=()=>d.close();d.onclick=e=>{if(e.target===d)d.close()};
// bouton « Voir plus »
const pager=document.querySelector('.sk-pager');let next=pager&&pager.querySelector('a[rel=next]');
if(next){const more=document.createElement('button');more.type='button';more.className='sk-more';more.textContent='Voir plus d’articles';pager.before(more);pager.hidden=true;
more.onclick=async()=>{more.disabled=true;more.textContent='Chargement…';try{const r=await fetch(next.href);if(!r.ok)throw 0;const doc=new DOMParser().parseFromString(await r.text(),'text/html');
doc.querySelectorAll('#sk-grid > div').forEach(n=>{n.classList.add('sk-in');grid.append(n)});decorate(grid);next=doc.querySelector('.sk-pager a[rel=next]');
if(!next)more.remove();else{more.disabled=false;more.textContent='Voir plus d’articles'}}catch(e){pager.hidden=false;more.remove()}}}
})();
