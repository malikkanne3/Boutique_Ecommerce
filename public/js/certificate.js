(()=>{const c=document.getElementById('cert');if(!c)return;const x=c.getContext('2d'),d=c.dataset;
const draw=logo=>{const t=(s,y,f,col)=>{x.font=f;x.fillStyle=col;x.textAlign='center';x.fillText(s,800,y,1300)};
x.fillStyle='#fffdf8';x.fillRect(0,0,1600,1130);x.strokeStyle='#0369a1';x.lineWidth=26;x.strokeRect(30,30,1540,1070);x.strokeStyle='#c9a227';x.lineWidth=5;x.strokeRect(66,66,1468,998);
t('E-SHOP SN',160,'700 38px Georgia','#0369a1');t('Certificat de boutique vérifiée',260,'700 70px Georgia','#1d1437');
x.save();x.beginPath();x.arc(800,420,105,0,7);x.clip();x.fillStyle='#0369a1';x.fillRect(695,315,210,210);if(logo)x.drawImage(logo,695,315,210,210);else t(d.shop[0].toUpperCase(),455,'700 100px Georgia','#fff');x.restore();
t('Ce certificat est décerné à',605,'34px Georgia','#6b6585');t(d.shop,695,'italic 700 80px Georgia','#0369a1');
t('dont la boutique a été examinée et validée par l’administration d’E-Shop SN.',780,'32px Georgia','#1d1437');
x.fillStyle='#c9a227';x.beginPath();x.arc(800,915,70,0,7);x.fill();t('✓',942,'700 80px Georgia','#fff');
t((d.date?'Délivré le '+d.date+'   ·   ':'')+'Référence '+d.ref,1035,'28px Georgia','#6b6585')};
draw();if(d.logo){const i=new Image();i.onload=()=>draw(i);i.src=d.logo}
document.querySelectorAll('[data-cert]').forEach(b=>b.onclick=()=>{const url=c.toDataURL('image/png');if(b.dataset.cert==='png'){const a=document.createElement('a');a.href=url;a.download='certificat-'+d.ref+'.png';a.click()}else if(window.jspdf){const p=new jspdf.jsPDF({orientation:'landscape',unit:'mm',format:'a4'});p.addImage(url,'PNG',0,0,297,210);p.save('certificat-'+d.ref+'.pdf')}})})();
