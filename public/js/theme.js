(()=>{const h=document.documentElement;
const paint=()=>document.querySelectorAll('[data-theme-toggle]').forEach(b=>{const n=h.dataset.theme!=='clair';b.innerHTML=`<i class="bi bi-${n?'arrow-counterclockwise':h.dataset.alt==='nuit'?'moon-stars':'palette'}"></i>`;b.title=n?'Thème par défaut':h.dataset.alt==='nuit'?'Thème nuit':'Autre thème';b.setAttribute('aria-label',b.title)});
document.addEventListener('click',e=>{if(!e.target.closest('[data-theme-toggle]'))return;h.dataset.theme=h.dataset.theme==='clair'?h.dataset.alt:'clair';h.dataset.bsTheme=(h.dataset.theme==='nuit'||(h.dataset.space==='admin'&&h.dataset.theme==='alt'))?'dark':'light';try{localStorage.setItem(h.dataset.key,h.dataset.theme)}catch(_){}paint()});
paint();
const s=[...document.querySelectorAll('.hm-slide')],d=[...document.querySelectorAll('.hm-dots button')];let i=0,t;
const go=n=>{i=n;s.forEach((x,k)=>x.classList.toggle('on',k===n));d.forEach((x,k)=>x.classList.toggle('on',k===n))};
const run=()=>{clearInterval(t);if(s.length>1&&!matchMedia('(prefers-reduced-motion:reduce)').matches)t=setInterval(()=>go((i+1)%s.length),4000)};
d.forEach((b,k)=>b.onclick=()=>{go(k);run()});run();
document.querySelectorAll('.hm-tabs button').forEach(b=>b.onclick=()=>{document.querySelectorAll('.hm-tabs button').forEach(x=>x.classList.toggle('on',x===b));document.querySelectorAll('[data-cat]').forEach(c=>c.hidden=b.dataset.f!==''&&c.dataset.cat!==b.dataset.f)});
})();
document.addEventListener('change',e=>{const d=e.target.closest('.seller-pick');if(!d)return;d.querySelector('summary span').innerHTML=e.target.nextElementSibling.innerHTML;d.open=false});
(()=>{const w=document.querySelector('.wachat');if(!w)return;document.body.classList.add('has-wachat');
const fit=()=>{window.scrollTo(0,0);const nav=document.querySelector('.bottom-nav'),h=window.visualViewport?visualViewport.height:innerHeight;w.style.setProperty('--wa-fit',Math.max(260,h-w.getBoundingClientRect().top-(nav?nav.offsetHeight:0)-8)+'px');const b=w.querySelector('.wa-body');if(b&&b.scrollHeight-b.scrollTop-b.clientHeight<300)b.scrollTop=b.scrollHeight};
fit();addEventListener('load',()=>{fit();const b=w.querySelector('.wa-body');if(b)b.scrollTop=b.scrollHeight});addEventListener('resize',fit);window.visualViewport&&visualViewport.addEventListener('resize',fit)})();
// les graphiques gardent les anciennes couleurs : on recharge après un changement de thème
document.addEventListener('click',e=>{if(e.target.closest('[data-theme-toggle]')&&document.querySelector('canvas'))setTimeout(()=>location.reload(),50)});
