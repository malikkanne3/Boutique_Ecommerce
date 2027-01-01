/* E-Shop SN — petites améliorations d'ergonomie (aucune dépendance) */
(function () {
  'use strict';

  // Copier un lien : <button data-copy="#champ">
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-copy]'); if (!b) return;
    var src = document.querySelector(b.getAttribute('data-copy')); if (!src) return;
    var text = src.value || src.textContent, done = function () { var old = b.textContent; b.textContent = 'Copié ✓'; setTimeout(function () { b.textContent = old; }, 1800); };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(text).then(done); }
    else { src.select && src.select(); try { document.execCommand('copy'); done(); } catch (err) { window.prompt('Copiez ce lien :', text); } }
  });

  // Menu latéral mobile
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-sidebar-toggle]')) { document.body.classList.toggle('sidebar-open'); }
    else if (e.target.closest('.side-backdrop')) { document.body.classList.remove('sidebar-open'); }
  });

  // Confirmation avant action sensible : <form data-confirm="Message">
  document.addEventListener('submit', function (e) {
    var form = e.target;
    var msg = form.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) { e.preventDefault(); return; }
    // Bouton en chargement + protection contre le double clic
    var btn = form.querySelector('button:not([type=button]):not([data-no-loading])');
    if (btn && !form.hasAttribute('data-no-loading')) {
      setTimeout(function () { btn.classList.add('is-loading'); }, 0);
    }
  });

  // Soumission automatique d'un filtre : <select data-autosubmit>
  document.addEventListener('change', function (e) {
    if (e.target.matches('[data-autosubmit]')) { e.target.form.submit(); }
    // Aperçu d'image : <input type=file data-preview="#id">
    if (e.target.matches('input[type=file][data-preview]')) {
      var img = document.querySelector(e.target.getAttribute('data-preview'));
      var file = e.target.files && e.target.files[0];
      if (img && file) { img.src = URL.createObjectURL(file); img.classList.remove('d-none'); }
    }
  });

  // Sélecteur de quantité : <div data-qty> [data-qty-minus] <input> [data-qty-plus]
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-qty-minus],[data-qty-plus]');
    if (!b) return;
    var box = b.closest('[data-qty]');
    var input = box.querySelector('input');
    var max = parseInt(input.getAttribute('max') || '999', 10);
    var v = parseInt(input.value || '1', 10) + (b.hasAttribute('data-qty-plus') ? 1 : -1);
    input.value = Math.min(Math.max(v, 1), max);
    if (box.hasAttribute('data-qty-submit')) { box.closest('form').submit(); }
  });

  // Barre de chargement en haut de page lors d'une navigation ou d'un envoi de formulaire
  var loader = document.createElement('div');
  loader.id = 'topbar-loader';
  document.addEventListener('DOMContentLoaded', function () { document.body.appendChild(loader); });
  function startLoader() { loader.classList.add('run'); }
  window.addEventListener('pageshow', function () { loader.classList.remove('run'); });
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (a && !a.target && !e.ctrlKey && !e.metaKey && a.getAttribute('href').charAt(0) !== '#' && a.origin === location.origin && !a.hasAttribute('download')) { startLoader(); }
  });
  document.addEventListener('submit', function (e) { if (!e.defaultPrevented) { startLoader(); } });

  document.addEventListener('DOMContentLoaded', function () {
    // Compteurs animés : <div class="stat-value" data-count="1250" data-suffix=" FCFA">
    document.querySelectorAll('[data-count]').forEach(function (el) {
      var end = parseFloat(el.getAttribute('data-count')) || 0, suffix = el.getAttribute('data-suffix') || '', t0 = null;
      function step(t) { if (!t0) t0 = t; var p = Math.min((t - t0) / 900, 1), v = Math.round(end * (1 - Math.pow(1 - p, 3)));
        el.textContent = v.toLocaleString('fr-FR').replace(/\u202f/g, ' ') + suffix; if (p < 1) requestAnimationFrame(step); }
      requestAnimationFrame(step);
    });
    // Apparition au défilement : <div class="reveal">
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (entries) { entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } }); }, { threshold: .1 });
      document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
    } else { document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); }); }
  });

  /* ---- Interface « application » : lueur qui suit le curseur, cascade, ondulation, palette Ctrl+K, menu compact ---- */
  document.addEventListener('pointermove', function (e) {
    var card = e.target.closest && e.target.closest('.kpi, .glow'); if (!card) return;
    var r = card.getBoundingClientRect(); card.style.setProperty('--mx', (e.clientX - r.left) + 'px'); card.style.setProperty('--my', (e.clientY - r.top) + 'px');
  });
  document.addEventListener('click', function (e) {
    var b = e.target.closest('.btn'); if (!b || b.disabled) return;
    var r = b.getBoundingClientRect(), d = Math.max(r.width, r.height), s = document.createElement('span');
    s.className = 'ripple'; s.style.width = s.style.height = d + 'px'; s.style.left = (e.clientX - r.left - d / 2) + 'px'; s.style.top = (e.clientY - r.top - d / 2) + 'px';
    b.appendChild(s); setTimeout(function () { s.remove(); }, 650);
  });
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.stagger').forEach(function (g) { Array.prototype.forEach.call(g.children, function (c, i) { c.style.setProperty('--i', i); }); });
    document.querySelectorAll('.skeleton[data-ready]').forEach(function (s) { setTimeout(function () { s.classList.remove('skeleton'); }, 900); });
    // menu latéral compact (mémorisé)
    try { if (localStorage.getItem('side_mini') === '1') document.body.classList.add('side-mini'); } catch (e) {}
    document.querySelectorAll('[data-side-toggle]').forEach(function (b) { b.addEventListener('click', function () {
      document.body.classList.toggle('side-mini'); try { localStorage.setItem('side_mini', document.body.classList.contains('side-mini') ? '1' : '0'); } catch (e) {}
    }); });

    // palette de commandes (Ctrl/Cmd + K ou « / »)
    var cmd = document.getElementById('cmd'); if (!cmd) return;
    var input = cmd.querySelector('input'), items = Array.prototype.slice.call(cmd.querySelectorAll('.cmd-item[data-label]')), sel = 0, shopLink = cmd.querySelector('[data-shop-search]');
    function visible() { return items.filter(function (i) { return !i.hidden; }); }
    function mark() { var v = visible(); v.forEach(function (i, n) { i.classList.toggle('sel', n === sel); }); if (v[sel]) v[sel].scrollIntoView({ block: 'nearest' }); }
    function open() { document.body.classList.add('cmd-open'); input.value = ''; filter(); setTimeout(function () { input.focus(); }, 30); }
    function close() { document.body.classList.remove('cmd-open'); }
    function filter() {
      var q = input.value.trim().toLowerCase();
      items.forEach(function (i) { i.hidden = q && i.getAttribute('data-label').toLowerCase().indexOf(q) === -1; });
      if (shopLink) { shopLink.hidden = !q; if (q) { shopLink.href = shopLink.getAttribute('data-base') + encodeURIComponent(input.value.trim()); shopLink.querySelector('span').textContent = 'Rechercher « ' + input.value.trim() + ' » dans la boutique'; } }
      sel = 0; mark();
    }
    document.querySelectorAll('[data-cmd-open]').forEach(function (b) { b.addEventListener('click', open); });
    cmd.addEventListener('click', function (e) { if (e.target === cmd) close(); });
    input.addEventListener('input', filter);
    document.addEventListener('keydown', function (e) {
      var typing = /INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName || '');
      if ((e.key === 'k' && (e.ctrlKey || e.metaKey)) || (e.key === '/' && !typing)) { e.preventDefault(); document.body.classList.contains('cmd-open') ? close() : open(); return; }
      if (!document.body.classList.contains('cmd-open')) return;
      var v = visible().concat(shopLink && !shopLink.hidden ? [shopLink] : []);
      if (e.key === 'Escape') close();
      else if (e.key === 'ArrowDown') { e.preventDefault(); sel = Math.min(sel + 1, v.length - 1); v.forEach(function (i, n) { i.classList.toggle('sel', n === sel); }); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(sel - 1, 0); v.forEach(function (i, n) { i.classList.toggle('sel', n === sel); }); }
      else if (e.key === 'Enter' && v[sel]) { e.preventDefault(); location.href = v[sel].href; }
    });
  });

  document.addEventListener('DOMContentLoaded', function () {
    // Toasts Bootstrap
    if (window.bootstrap) {
      // Plus le message est long, plus il reste affiché (4,5 s minimum, 12 s maximum)
      document.querySelectorAll('.toast').forEach(function (el) {
        var len = (el.textContent || '').trim().length;
        new bootstrap.Toast(el, { delay: Math.min(12000, 4500 + len * 40) }).show();
      });
    }
    // Tableaux « empilés » sur mobile : recopie l'en-tête de chaque colonne dans les cellules (data-label)
    document.querySelectorAll('table.table-stack').forEach(function (table) {
      var heads = Array.prototype.map.call(table.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
      table.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.prototype.forEach.call(tr.children, function (td, i) {
          if (td.hasAttribute('colspan')) return;
          var label = heads[i] || '';
          if (!td.hasAttribute('data-label') && label) td.setAttribute('data-label', label);
          if (!label || /^actions?$/i.test(label)) td.classList.add('cell-actions');
        });
      });
    });
    // Chat : défile vers le dernier message
    var chat = document.querySelector('.chat-body');
    if (chat) { chat.scrollTop = chat.scrollHeight; }
  });
})();

/* Présence : signal « je suis en ligne » envoyé chaque minute tant que la page est visible */
(function () {
  var meta = document.querySelector('meta[name="presence-url"]'), token = document.querySelector('meta[name="csrf-token"]');
  if (!meta || !token) { return; }
  function ping() {
    if (document.visibilityState !== 'visible') { return; }
    fetch(meta.content, { method: 'POST', headers: { 'X-CSRF-TOKEN': token.content, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', keepalive: true }).catch(function () {});
  }
  ping();
  setInterval(ping, 60000);
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { ping(); } });
})();

/* Comptes à rebours (promotions flash, affiches) : <span data-countdown="2026-12-31T23:59:00+00:00"><b></b></span>
   et copie d'un code promo : <span data-copy="TABASKI26"> */
(function () {
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function fmt(ms) {
    var s = Math.max(0, Math.floor(ms / 1000)), d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
    return (d > 0 ? d + 'j ' : '') + pad(h) + ':' + pad(m) + ':' + pad(x);
  }
  function tick() {
    document.querySelectorAll('[data-countdown]').forEach(function (el) {
      var end = Date.parse(el.getAttribute('data-countdown')); if (isNaN(end)) { return; }
      var left = end - Date.now(), b = el.querySelector('b');
      if (left <= 0) { el.classList.add('is-over'); if (b) { b.textContent = 'terminé'; } if (el.hasAttribute('data-countdown-hide')) { el.hidden = true; } return; }
      if (b) { b.textContent = fmt(left); }
      el.classList.toggle('is-urgent', left < 6 * 3600 * 1000);
    });
  }
  if (document.querySelector('[data-countdown]')) { tick(); setInterval(tick, 1000); }

  function copy(el) {
    var code = el.getAttribute('data-copy'); if (!code) { return; }
    var done = function () { var em = el.querySelector('em'); if (em) { em.textContent = 'copié ✓'; setTimeout(function () { em.textContent = 'copier'; }, 1800); } };
    if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(code).then(done, done); }
    else { var t = document.createElement('textarea'); t.value = code; t.style.position = 'fixed'; t.style.opacity = '0'; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (e) {} t.remove(); done(); }
  }
  document.addEventListener('click', function (e) { var el = e.target.closest('[data-copy]'); if (el) { e.preventDefault(); e.stopPropagation(); copy(el); } });
  document.addEventListener('keydown', function (e) { if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches('[data-copy]')) { e.preventDefault(); copy(e.target); } });
})();
