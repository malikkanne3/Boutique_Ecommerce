(()=>{if(!('IntersectionObserver' in window)||matchMedia('(prefers-reduced-motion:reduce)').matches)return;
const io=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;const n=e.target;io.unobserve(n);n.classList.add('fx-show');n.classList.remove('fx-hide');setTimeout(()=>n.classList.remove('fx-show'),700)}),{threshold:.08});
document.querySelectorAll('.section-head,.fx-mosaic a,.hm-steps li,.pcard,.fx-quick a').forEach(n=>{if(n.getBoundingClientRect().top>innerHeight){n.classList.add('fx-hide');io.observe(n)}});
})();
document.querySelectorAll('[data-rail]').forEach(b=>b.onclick=()=>{const r=b.closest('.section-head').nextElementSibling;r.scrollBy({left:b.dataset.rail*r.clientWidth*.8,behavior:'smooth'})});
document.querySelectorAll('.pg').forEach(g=>{const t=g.querySelector('.pg-track'),imgs=[...t.children],th=[...(g.parentElement.querySelectorAll('.thumbs img'))],c=g.querySelector('.pg-count');
const idx=()=>Math.round(t.scrollLeft/t.clientWidth),go=i=>t.scrollTo({left:((i+imgs.length)%imgs.length)*t.clientWidth,behavior:'smooth'});
t.onscroll=()=>{const i=idx();th.forEach((x,k)=>x.classList.toggle('on',k===i));if(c)c.textContent=`${i+1} / ${imgs.length}`};
th.forEach((x,k)=>x.onclick=()=>go(k));g.querySelectorAll('.pg-btn').forEach(b=>b.onclick=()=>go(idx()+(b.classList.contains('next')?1:-1)))});
// compteurs et défilement automatique des affiches
if(!matchMedia('(prefers-reduced-motion:reduce)').matches){
document.querySelectorAll('[data-count]').forEach(n=>{const max=+n.dataset.count;new IntersectionObserver((e,o)=>{if(!e[0].isIntersecting)return;o.disconnect();let t0;const step=t=>{t0=t0||t;const p=Math.min(1,(t-t0)/1200);n.textContent=Math.round(max*p);if(p<1)requestAnimationFrame(step)};requestAnimationFrame(step)}).observe(n)});
const row=document.querySelector('.af-row');if(row){let touched=false;row.addEventListener('touchstart',()=>touched=true,{passive:true});setInterval(()=>{if(touched||row.scrollWidth<=row.clientWidth+5)return;const end=row.scrollLeft+row.clientWidth>=row.scrollWidth-20;row.scrollTo({left:end?0:row.scrollLeft+row.firstElementChild.offsetWidth+16,behavior:'smooth'})},3500)}}
