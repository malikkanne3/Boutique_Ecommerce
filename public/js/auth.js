/* Pages de connexion / inscription : confort de saisie (aucune dépendance) */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* Afficher / masquer le mot de passe */
  $$('[data-pw-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-pw-toggle'));
      if (!input) { return; }
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      var ico = btn.querySelector('i');
      if (ico) { ico.className = 'bi ' + (show ? 'bi-eye-slash' : 'bi-eye'); }
      btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
      input.focus();
    });
  });

  /* Alerte « Verr. Maj » */
  $$('input[data-caps]').forEach(function (input) {
    var warn = document.querySelector('[data-caps-for="' + input.id + '"]');
    if (!warn) { return; }
    var check = function (e) {
      if (e.getModifierState) { warn.classList.toggle('on', e.getModifierState('CapsLock')); }
    };
    input.addEventListener('keydown', check);
    input.addEventListener('keyup', check);
    input.addEventListener('blur', function () { warn.classList.remove('on'); });
  });

  /* Force du mot de passe + règles */
  var pw = $('input[data-strength]');
  if (pw) {
    var meter = $('#pw-meter'), label = $('#pw-label'), rules = $$('#pw-rules [data-rule]');
    var names = ['', 'Faible', 'Moyen', 'Bien', 'Excellent'];
    var tests = {
      len: function (v) { return v.length >= 8; },
      case: function (v) { return /[a-z]/.test(v) && /[A-Z]/.test(v); },
      num: function (v) { return /\d/.test(v); },
      sym: function (v) { return /[^A-Za-z0-9]/.test(v); }
    };
    var update = function () {
      var v = pw.value, score = 0;
      rules.forEach(function (r) {
        var ok = tests[r.getAttribute('data-rule')](v);
        r.classList.toggle('ok', ok);
        r.querySelector('i').className = 'bi ' + (ok ? 'bi-check-circle-fill' : 'bi-circle');
        if (ok) { score++; }
      });
      if (v.length < 8 && score > 1) { score = 1; }
      if (!v.length) { score = 0; }
      meter.setAttribute('data-level', score);
      label.textContent = score ? names[score] : '—';
    };
    pw.addEventListener('input', update); update();
  }

  /* Confirmation identique ? */
  var conf = $('input[data-match]');
  if (conf) {
    var ref = document.getElementById(conf.getAttribute('data-match')), hint = $('#match-hint');
    var chk = function () {
      if (!conf.value) { hint.className = 'match-hint'; hint.textContent = ''; return; }
      var ok = ref.value === conf.value;
      hint.className = 'match-hint ' + (ok ? 'ok' : 'bad');
      hint.innerHTML = ok ? '<i class="bi bi-check-circle-fill me-1"></i>Les mots de passe correspondent' : '<i class="bi bi-x-circle-fill me-1"></i>Les mots de passe sont différents';
    };
    conf.addEventListener('input', chk); ref.addEventListener('input', chk);
  }

  /* Aperçu de la photo choisie */
  var file = $('input[data-avatar-input]');
  if (file) {
    var pic = $('#au-pic'), name = $('#au-name'), original = pic ? pic.innerHTML : '';
    file.addEventListener('change', function () {
      var f = file.files && file.files[0];
      if (!f) { pic.innerHTML = original; name.textContent = 'Ajouter une photo'; return; }
      name.textContent = f.name.length > 28 ? f.name.slice(0, 25) + '…' : f.name;
      var r = new FileReader();
      r.onload = function (e) { pic.innerHTML = '<img src="' + e.target.result + '" alt="">'; };
      r.readAsDataURL(f);
    });
  }

  /* Client / vendeur : champ boutique + libellés */
  var types = $$('input[name=account_type]');
  if (types.length) {
    var shop = $('#shop-field'), photoLabel = $('#photo-label'), cta = $('#register-cta');
    var sidesEl = document.getElementById('auth-sides'), SIDES = null;
    try { SIDES = sidesEl ? JSON.parse(sidesEl.textContent) : null; } catch (e) { SIDES = null; }
    var el = function (tag, cls, txt) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (txt != null) { n.textContent = txt; } return n; };
    var paintSide = function (m) {
      var side = $('.auth-side'); if (!side || !m) { return; }
      var badge = side.querySelector('.auth-badge'), h2 = side.querySelector('.auth-hero h2'), p = side.querySelector('.auth-hero > p'),
          feats = side.querySelector('.auth-feats'), glass = side.querySelector('.glass-stack'), mob = $('.auth-mobile-head p');
      if (badge) { badge.innerHTML = ''; badge.appendChild(el('i', 'bi bi-' + m.icon)); badge.appendChild(document.createTextNode(' ' + m.badge)); }
      if (h2) { h2.textContent = m.headline; } if (p) { p.textContent = m.tag; } if (mob) { mob.textContent = m.mobile; }
      if (feats) { feats.innerHTML = ''; m.feats.forEach(function (f) { var d = el('div', 'auth-feat'), t = el('div'); d.appendChild(el('i', 'bi bi-' + f[0])); t.appendChild(el('b', null, f[1])); t.appendChild(el('span', null, f[2])); d.appendChild(t); feats.appendChild(d); }); }
      if (glass) { glass.innerHTML = ''; m.glass.forEach(function (g) { var d = el('div', 'glass'), ic = el('span', 'g-ico'), t = el('div'); ic.appendChild(el('i', 'bi bi-' + g[0])); d.appendChild(ic); t.appendChild(el('b', null, g[1])); t.appendChild(el('small', null, g[2])); d.appendChild(t); d.appendChild(el('span', 'g-end', g[3])); glass.appendChild(d); }); }
      side.classList.remove('swap'); void side.offsetWidth; side.classList.add('swap');
    };
    var current = null;
    var apply = function () {
      var vendeur = (types.filter(function (r) { return r.checked; })[0] || {}).value === 'vendeur';
      document.body.classList.toggle('as-vendeur', vendeur);               // thème vendeur (vert) / thème client (violet)
      var tc = document.querySelector('meta[name="theme-color"]'); if (tc) { tc.setAttribute('content', vendeur ? '#059669' : '#7c3aed'); }
      if (SIDES && current !== vendeur) { if (current !== null) { paintSide(vendeur ? SIDES.vendeur : SIDES.client); } current = vendeur; }
      if (shop) { shop.classList.toggle('open', vendeur); }
      if (photoLabel) { photoLabel.textContent = vendeur ? 'Logo de la boutique' : 'Photo de profil'; }
      if (cta) { cta.querySelector('span').textContent = vendeur ? 'Demander l\u2019ouverture de ma boutique' : 'Créer mon compte'; }
    };
    types.forEach(function (r) { r.addEventListener('change', apply); }); apply();
  }
})();
