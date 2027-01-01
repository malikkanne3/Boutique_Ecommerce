/* Messagerie façon WhatsApp : envoi sans rechargement, mise à jour en direct, présence « en ligne », recherche, filtres. */
(function () {
  'use strict';
  var wa = document.getElementById('wa');
  if (!wa) { return; }
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var coarse = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;

  /* ================= Liste : recherche, filtres, nouvelle discussion ================= */
  var q = $('#wa-q'), filter = 'all', items = $('#wa-items'), newBox = $('#wa-new');
  function applyFilter() {
    var term = (q.value || '').trim().toLowerCase(), shown = 0, rows = $$('.wa-item', items);
    rows.forEach(function (el) {
      var ok = (!term || (el.getAttribute('data-name') || '').indexOf(term) >= 0) &&
               (filter === 'all' || (filter === 'unread' && +el.getAttribute('data-unread') > 0) || el.getAttribute('data-kind') === filter);
      el.hidden = !ok; if (ok) { shown++; }
    });
    var none = $('.wa-noresult', items); if (none) { none.classList.toggle('d-none', shown > 0 || !rows.length); }
    $$('.wa-new-item', newBox).forEach(function (a) { a.hidden = term && a.textContent.toLowerCase().indexOf(term) < 0; });
  }
  q.addEventListener('input', applyFilter);
  $$('.wa-chips button').forEach(function (b) {
    b.addEventListener('click', function () {
      $$('.wa-chips button').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on');
      filter = b.getAttribute('data-f'); applyFilter();
    });
  });
  function toggleNew(force) {
    var open = force !== undefined ? force : newBox.classList.contains('d-none');
    newBox.classList.toggle('d-none', !open); $('#wa-new-btn').setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) { wa.classList.remove('has-chat'); q.focus(); }
  }
  $('#wa-new-btn').addEventListener('click', function () { toggleNew(); });
  var wn = $('#wa-welcome-new'); if (wn) { wn.addEventListener('click', function () { toggleNew(true); wa.classList.remove('has-chat'); }); }

  /* Rafraîchissement de la liste (messages non lus, dernière phrase, pastilles « en ligne ») */
  function refreshList() {
    if (document.visibilityState !== 'visible') { return; }
    var qs = wa.getAttribute('data-list-query');
    fetch(wa.getAttribute('data-list-url') + (qs ? '?' + qs : ''), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) { return; }
        items.innerHTML = d.html; applyFilter();
        var t = $('#wa-total-unread'); if (t) { t.textContent = d.unread; t.hidden = !d.unread; }
      }).catch(function () {});
  }
  setInterval(refreshList, 10000);

  /* ================= Transfert de message (panneau « Transférer à… ») ================= */
  var fw = $('#fw'), toastEl = $('#wa-toast'), toastT = null;
  function toast(t, bad) {
    if (!toastEl) { return; }
    toastEl.textContent = t; toastEl.classList.toggle('bad', !!bad); toastEl.hidden = false; toastEl.classList.add('show');
    clearTimeout(toastT); toastT = setTimeout(function () { toastEl.classList.remove('show'); setTimeout(function () { toastEl.hidden = true; }, 250); }, 3800);
  }
  if (fw) {
    var fwState = null, fwSend = $('#fw-send'), fwErr = $('#fw-err'), fwQ = $('#fw-q');
    var fwChecked = function () { return $$('input[type=checkbox]:checked', fw); };
    var fwCount = function () { var n = fwChecked().length; fwSend.disabled = !n; $('span', fwSend).textContent = n > 1 ? 'Transférer (' + n + ')' : 'Transférer'; };
    var fwClose = function () { fw.hidden = true; document.body.classList.remove('fw-open'); };
    var fwOpen = function (kind, id) {
      fwState = { kind: kind, id: id }; fwErr.classList.add('d-none');
      $$('input[type=checkbox]', fw).forEach(function (c) { c.checked = false; }); fwQ.value = ''; fwFilter(); fwCount();
      fw.hidden = false; document.body.classList.add('fw-open'); if (!coarse) { fwQ.focus(); }
    };
    function fwFilter() {
      var t = fwQ.value.trim().toLowerCase(), shown = 0;
      $$('.fw-item', fw).forEach(function (el) { var ok = !t || (el.getAttribute('data-name') || '').indexOf(t) >= 0; el.hidden = !ok; if (ok) { shown++; } });
      $('#fw-none').classList.toggle('d-none', shown > 0);
    }
    document.addEventListener('click', function (e) {
      var b = e.target.closest('[data-forward]');
      if (b) { e.preventDefault(); fwOpen(b.getAttribute('data-kind'), b.getAttribute('data-id')); return; }
      if (e.target.closest('[data-fw-close]')) { fwClose(); }
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !fw.hidden) { fwClose(); } });
    fwQ.addEventListener('input', fwFilter);
    fw.addEventListener('change', fwCount);
    fwSend.addEventListener('click', function () {
      if (!fwState) { return; }
      var fd = new FormData(); fd.append('kind', fwState.kind); fd.append('message_id', fwState.id);
      fwChecked().forEach(function (c) { fd.append('targets[]', c.value); });
      var token = document.querySelector('meta[name="csrf-token"]'); if (token) { fd.append('_token', token.content); }
      fwSend.disabled = true; fwErr.classList.add('d-none');
      fetch(wa.getAttribute('data-forward-url'), { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) {
          return r.json().catch(function () { return {}; }).then(function (j) {
            if (r.status === 419) { throw new Error('Session expirée : rechargez la page.'); }
            if (!r.ok) { throw new Error(j.message || (j.errors && Object.values(j.errors)[0][0]) || 'Le transfert a échoué.'); }
            return j;
          });
        })
        .then(function (j) { fwClose(); toast(j.message || 'Message transféré.'); if (typeof poll === 'function') { poll(); } refreshList(); })
        .catch(function (er) { fwErr.textContent = er.message || 'Le transfert a échoué. Réessayez.'; fwErr.classList.remove('d-none'); })
        .then(function () { fwCount(); });
    });
  }

  /* ================= Conversation ================= */
  var body = $('#wa-body'), form = $('#wa-form');
  if (!body || !form) { return; }

  var pollUrl = wa.getAttribute('data-poll-url'), kind = wa.getAttribute('data-kind');
  var lastId = parseInt(wa.getAttribute('data-last-id'), 10) || 0, seen = {};
  $$('.wa-msg', body).forEach(function (m) { seen[m.getAttribute('data-id')] = 1; });
  var down = $('#wa-down'), downN = $('#wa-down-n'), unseen = 0;

  var nearBottom = function () { return body.scrollHeight - body.scrollTop - body.clientHeight < 140; };
  var toBottom = function (smooth) { body.scrollTo({ top: body.scrollHeight, behavior: smooth ? 'smooth' : 'auto' }); unseen = 0; down.classList.add('d-none'); };
  toBottom(false);
  window.addEventListener('load', function () { toBottom(false); });
  $$('img', body).forEach(function (im) { im.addEventListener('load', function () { if (nearBottom()) { toBottom(false); } }); });
  body.addEventListener('scroll', function () { if (nearBottom()) { unseen = 0; down.classList.add('d-none'); } else { down.classList.remove('d-none'); } });
  down.addEventListener('click', function () { toBottom(true); });

  function lastDate() { var m = $$('.wa-msg', body).pop(); return m ? m.getAttribute('data-date') : null; }
  function append(msgs, fromMe) {
    var wasBottom = nearBottom(), added = 0, incoming = 0;
    msgs.forEach(function (m) {
      if (seen[m.id]) { return; } seen[m.id] = 1;
      var hello = $('#wa-hello'); if (hello) { hello.remove(); }
      if (lastDate() !== m.date) { body.insertAdjacentHTML('beforeend', '<div class="wa-day"><span>' + m.label.replace(/[<>&]/g, '') + '</span></div>'); }
      body.insertAdjacentHTML('beforeend', m.html);
      if (m.id > lastId) { lastId = m.id; } added++; if (!m.mine) { incoming++; }
    });
    if (!added) { return; }
    if (fromMe || wasBottom) { toBottom(!fromMe); }
    else { unseen += incoming; if (unseen) { downN.textContent = unseen; down.classList.remove('d-none'); } }
  }

  /* ---- Présence + accusés de lecture ---- */
  function applyPresence(p) {
    if (!p) { return; }
    var st = $('#wa-status'); if (st) { st.classList.toggle('on', p.online); $('span', st).textContent = p.label; $('.wa-dot', st).classList.toggle('on', p.online); }
    var dot = $('.wa-head .pres-dot'); if (dot) { dot.classList.toggle('on', p.online); }
  }
  function applyRead(ids) {
    (ids || []).forEach(function (id) {
      var t = $('.wa-msg.me[data-id="' + id + '"] .tick'); if (t && !t.classList.contains('read')) { t.classList.add('read'); t.title = 'Lu'; }
    });
  }

  /* ---- Mise à jour en direct (toutes les 3,5 s quand l'onglet est visible) ---- */
  var polling = false;
  function poll() {
    if (polling || document.visibilityState !== 'visible' || !pollUrl) { return; }
    polling = true;
    fetch(pollUrl + '?after=' + lastId, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (!d) { return; } append(d.messages || [], false); applyRead(d.read_ids); applyPresence(d.presence); if ((d.messages || []).length) { refreshList(); } })
      .catch(function () {}).then(function () { polling = false; });
  }
  setInterval(poll, 3500);
  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { poll(); refreshList(); } });

  /* ================= Zone d'écriture ================= */
  var ta = $('#wa-body-input'), file = $('#wa-file'), lat = $('#wa-lat'), lng = $('#wa-lng'), chip = $('#wa-chip'), chipTxt = $('#wa-chip-text'),
      err = $('#wa-err'), menu = $('#wa-attach-menu'), emoji = $('#wa-emoji'), send = $('#wa-send'), sending = false;

  var grow = function () { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 130) + 'px'; };
  ta.addEventListener('input', grow);
  var showErr = function (t) { err.textContent = t; err.classList.toggle('d-none', !t); };
  var closePops = function () { menu.classList.add('d-none'); emoji.classList.add('d-none'); };
  var resetAttach = function () { file.value = ''; lat.value = ''; lng.value = ''; chip.classList.add('d-none'); };
  var showChip = function (t, icon) { chipTxt.textContent = t; chip.querySelector('i').className = 'bi bi-' + icon; chip.classList.remove('d-none'); };

  $('#wa-btn-attach').addEventListener('click', function (e) { e.stopPropagation(); emoji.classList.add('d-none'); menu.classList.toggle('d-none'); });
  $('#wa-btn-emoji').addEventListener('click', function (e) { e.stopPropagation(); menu.classList.add('d-none'); emoji.classList.toggle('d-none'); });
  document.addEventListener('click', function (e) { if (!e.target.closest('.wa-attach-menu, .wa-emoji')) { closePops(); } });

  $$('button', menu).forEach(function (b) {
    b.addEventListener('click', function () {
      var k = b.getAttribute('data-pick'); closePops();
      if (k === 'file') { file.removeAttribute('capture'); file.accept = '.jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip,image/*'; file.click(); }
      else if (k === 'photo') { file.accept = 'image/*'; file.setAttribute('capture', 'environment'); file.click(); }
      else {
        if (!navigator.geolocation) { showErr('La géolocalisation n\u2019est pas disponible sur cet appareil.'); return; }
        showChip('Recherche de votre position…', 'geo-alt');
        navigator.geolocation.getCurrentPosition(function (p) {
          file.value = ''; lat.value = p.coords.latitude.toFixed(7); lng.value = p.coords.longitude.toFixed(7);
          showChip('Position exacte jointe (± ' + Math.round(p.coords.accuracy) + ' m)', 'geo-alt-fill');
        }, function () { resetAttach(); showErr('Position introuvable. Autorisez la localisation (elle exige une connexion https).'); }, { enableHighAccuracy: true, timeout: 15000 });
      }
    });
  });
  file.addEventListener('change', function () {
    if (!file.files.length) { return; }
    if (file.files[0].size > 10 * 1024 * 1024) { showErr('Fichier trop volumineux (10 Mo maximum).'); resetAttach(); return; }
    showErr(''); lat.value = ''; lng.value = ''; showChip(file.files[0].name, file.files[0].type.indexOf('image/') === 0 ? 'image' : 'paperclip');
  });
  $('#wa-chip-x').addEventListener('click', resetAttach);

  /* Émojis */
  var EMOJIS = '😀 😃 😄 😁 😆 😅 😂 🤣 😊 😇 🙂 😉 😍 🥰 😘 😋 😎 🤩 🥳 🤗 🤔 😐 😴 😢 😭 😡 🙏 👍 👎 👌 ✌️ 🤝 👏 🙌 💪 🔥 ✨ 🎉 ❤️ 💚 💜 💯 ✅ ❌ ⚠️ 📦 🚚 🛵 📍 💰 🛍️ 🎁 ⭐ 👋 🤞 😬 🙈 😅 🥲 😌'.split(' ');
  emoji.innerHTML = EMOJIS.map(function (e) { return '<button type="button" role="option" data-no-loading>' + e + '</button>'; }).join('');
  emoji.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) { return; }
    var s = ta.selectionStart || ta.value.length, en = ta.selectionEnd || ta.value.length;
    ta.value = ta.value.slice(0, s) + b.textContent + ta.value.slice(en); ta.focus(); ta.selectionStart = ta.selectionEnd = s + b.textContent.length; grow();
  });

  /* Entrée = envoyer (ordinateur) ; Maj+Entrée = nouvelle ligne ; sur téléphone Entrée = nouvelle ligne */
  ta.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey && !coarse) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true })); }
  });

  /* Envoi sans recharger la page */
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    if (sending) { return; }
    if (!ta.value.trim() && !file.files.length && !lat.value) { ta.focus(); return; }
    sending = true; send.disabled = true; showErr(''); closePops();
    fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) {
        if (r.status === 419) { throw new Error('Session expirée : rechargez la page.'); }
        return r.json().then(function (j) { if (!r.ok) { throw new Error(j.error || (j.message || 'Envoi impossible.')); } return j; });
      })
      .then(function (j) { append([j.message], true); ta.value = ''; grow(); resetAttach(); refreshList(); if (!coarse) { ta.focus(); } })
      .catch(function (er) { showErr(er.message || 'Envoi impossible. Vérifiez votre connexion.'); })
      .then(function () { sending = false; send.disabled = false; });
  });
  if (!coarse) { ta.focus(); }
})();
