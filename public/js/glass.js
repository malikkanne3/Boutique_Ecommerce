(()=>{const s=document.querySelector('aside.side');if(!s)return;const h=document.documentElement;
try{if(localStorage.getItem('side-mini')==='1')h.classList.add('side-mini')}catch(e){}
const b=document.createElement('button');b.type='button';b.className='gl-mini';b.setAttribute('aria-label','Réduire ou agrandir le menu');b.innerHTML='<i class="bi bi-layout-sidebar"></i>';
b.onclick=()=>{const m=h.classList.toggle('side-mini');try{localStorage.setItem('side-mini',m?'1':'0')}catch(e){}};s.append(b)})();
