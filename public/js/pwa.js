/* E-Shop SN — PWA : enregistrement du service worker + invitation à installer l'application.
   Aucune dépendance. Fonctionne sur Android (Chrome, Edge, Samsung Internet) et donne le mode d'emploi sur iPhone. */
(function () {
  'use strict';

  var swMeta = document.querySelector('meta[name="pwa-sw"]');

  // 1) Service worker (nécessite HTTPS, sauf en local)
  var secure = location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1';
  if ('serviceWorker' in navigator && secure && swMeta) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(swMeta.getAttribute('content')).catch(function () { /* sans conséquence */ });
    });
  }

  // 1 bis) Notifications push (activées par un bouton, jamais automatiquement)
  var pushKey  = (document.querySelector('meta[name="push-key"]') || {}).content || '';
  var pushCsrf = (document.querySelector('meta[name="push-csrf"]') || {}).content || '';
  var isIOSDevice = /iphone|ipad|ipod/i.test(navigator.userAgent || '') || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

  function b64uToBytes(b64) {
    var pad = '='.repeat((4 - b64.length % 4) % 4), raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    var out = new Uint8Array(raw.length); for (var i = 0; i < raw.length; i++) out[i] = raw.charCodeAt(i); return out;
  }
  function postJson(url, body) {
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': pushCsrf, 'ngrok-skip-browser-warning': '1' }, body: JSON.stringify(body) });
  }
  function pushSupported() { return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window && secure && !!pushKey; }

  function currentSub() {
    return navigator.serviceWorker.ready.then(function (reg) { return reg.pushManager.getSubscription(); });
  }
  function enablePush() {
    return Notification.requestPermission().then(function (perm) {
      if (perm !== 'granted') { throw new Error('denied'); }
      return navigator.serviceWorker.ready;
    }).then(function (reg) {
      return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64uToBytes(pushKey) });
    }).then(function (sub) {
      return postJson(swMeta.getAttribute('content').replace(/sw\.js.*$/, '') + 'push/subscribe', Object.assign({}, sub.toJSON(), { explicit: true })).then(function (res) {
        if (!res.ok) {
          return sub.unsubscribe().then(function () { throw new Error('Le serveur a refusé l\'abonnement (code ' + res.status + '). Lancez « php artisan migrate » puis réessayez.'); });
        }
        return res;
      });
    });
  }
  window.EShopPush = { supported: pushSupported, enable: function () { return enablePush(); }, disable: function () { return disablePush(); }, current: function () { return currentSub(); }, key: pushKey };
  function pushMeta(n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.getAttribute('content') : ''; }
  function setPref(v) { var m = document.querySelector('meta[name="push-pref"]'); if (m) { m.setAttribute('content', v); } }

  /* Synchronisation silencieuse : si l'utilisateur a déjà autorisé les notifications sur cet appareil, son abonnement est
     (re)lié à SON compte à chaque connexion, sans rien lui redemander. Aucun clic, aucune fenêtre. */
  function autoSync() {
    if (!pushSupported() || Notification.permission !== 'granted') { return; }
    var uid = pushMeta('push-user'), pref = pushMeta('push-pref');
    if (!uid || pref === 'off') { return; }
    var owner = null; try { owner = sessionStorage.getItem('eshop-push-owner'); } catch (e) {}
    if (owner === uid) { return; }
    navigator.serviceWorker.ready.then(function (reg) {
      return reg.pushManager.getSubscription().then(function (sub) {
        return sub || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64uToBytes(pushKey) });
      });
    }).then(function (sub) {
      var body = sub.toJSON(); if (pref === '') { body.explicit = true; }          // ancien abonné : on mémorise son choix
      return postJson(swMeta.getAttribute('content').replace(/sw\.js.*$/, '') + 'push/subscribe', body).then(function (res) {
        if (res.ok) { setPref('on'); try { sessionStorage.setItem('eshop-push-owner', uid); } catch (e) {} }
      });
    }).catch(function () { /* silencieux : réessayé à la prochaine page */ });
  }
  window.addEventListener('load', function () { setTimeout(autoSync, 1200); });

  function disablePush() {
    return currentSub().then(function (sub) {
      if (!sub) return;
      var ep = sub.endpoint;
      return sub.unsubscribe().then(function () { setPref('off'); try { sessionStorage.removeItem('eshop-push-owner'); } catch (e) {} return postJson(swMeta.getAttribute('content').replace(/sw\.js.*$/, '') + 'push/unsubscribe', { endpoint: ep }); });
    });
  }

  function setupPushCards() {
    var cards = document.querySelectorAll('[data-push-card]');
    if (!cards.length) { return; }
    if (!document.querySelector('meta[name="push-key"]')) {
      var err = document.querySelector('meta[name="push-error"]');
      cards.forEach(function (card) {
        if (card.getAttribute('data-push-card') === 'compact' || !err) { return; }
        card.hidden = false; card.querySelector('[data-push-toggle]').hidden = true;
        card.querySelector('[data-push-msg]').textContent = 'Notifications indisponibles : ' + err.content + ' Ouvrez le diagnostic ci-dessous pour voir la cause.';
      });
      return;
    }

    function render(state, card) {
      var msg = card.querySelector('[data-push-msg]'), btn = card.querySelector('[data-push-toggle]'), compact = card.getAttribute('data-push-card') === 'compact';
      card.hidden = false; btn.hidden = false; btn.disabled = false;
      if (state === 'unsupported') {
        if (compact) { card.hidden = true; return; }
        btn.hidden = true;
        msg.textContent = (isIOSDevice && !isStandalone)
          ? 'Sur iPhone, installez d\'abord l\'application (Partager, puis « Sur l\'écran d\'accueil »), ouvrez-la, puis activez les notifications ici.'
          : 'Votre navigateur ne permet pas les notifications push. Essayez Chrome sur Android.';
      } else if (state === 'denied') {
        btn.hidden = true;
        msg.textContent = 'Les notifications sont bloquées pour ce site. Autorisez-les dans les réglages du navigateur (cadenas près de l\'adresse).';
        if (compact) { card.hidden = true; }
      } else if (state === 'on') {
        if (compact) { card.hidden = true; return; }
        msg.textContent = 'Notifications activées sur cet appareil ✅ (commande confirmée, livreur en route, messages…).';
        btn.textContent = 'Désactiver'; btn.setAttribute('data-state', 'on');
      } else {
        msg.textContent = 'Recevez une alerte sur votre téléphone : commande confirmée, livreur en route, message du vendeur…';
        btn.textContent = 'Activer les notifications'; btn.setAttribute('data-state', 'off');
      }
    }
    function refresh() {
      cards.forEach(function (card) {
        if (!pushSupported()) { render('unsupported', card); return; }
        if (Notification.permission === 'denied') { render('denied', card); return; }
        // Carte discrète des tableaux de bord : jamais redemandée si l'appareil est déjà autorisé (liaison automatique) ou si l'utilisateur a désactivé
        if (card.getAttribute('data-push-card') === 'compact' && (pushMeta('push-pref') === 'off' || Notification.permission === 'granted')) { card.hidden = true; return; }
        currentSub().then(function (sub) { render(sub ? 'on' : 'off', card); }).catch(function () { render('unsupported', card); });
      });
    }
    cards.forEach(function (card) {
      card.querySelector('[data-push-toggle]').addEventListener('click', function () {
        var btn = this; btn.disabled = true;
        var on = btn.getAttribute('data-state') === 'on';
        (on ? disablePush() : enablePush().then(function (r) { setPref('on'); try { sessionStorage.setItem('eshop-push-owner', pushMeta('push-user')); } catch (x) {} return r; })).then(refresh, function (e) {
          refresh();
          var m = card.querySelector('[data-push-msg]');
          m.textContent = (e && e.message === 'denied') ? 'Autorisation refusée : autorisez les notifications pour ce site dans le navigateur.' : ('Échec : ' + ((e && e.message) || 'erreur inconnue') + ' — ouvrez le diagnostic ci-dessous.');
          card.hidden = false;
        });
      });
    });
    refresh();
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', setupPushCards); } else { setupPushCards(); }

  // 2) Invitation à installer
  var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
  if (standalone) { return; }

  var meta = function (n) { var m = document.querySelector('meta[name="' + n + '"]'); return m ? m.getAttribute('content') : ''; };
  var ROLE = meta('pwa-role') || 'client', APP = meta('pwa-app') || 'E-Shop SN', ICON = meta('pwa-icon') || 'images/logo-icon-192.png', OFFER = !!meta('pwa-offer');
  var COLORS = { client: ['#7c3aed', '#d946ef'], vendeur: ['#059669', '#14b8a6'], livreur: ['#ea580c', '#f59e0b'], admin: ['#4338ca', '#818cf8'] }[ROLE] || ['#7c3aed', '#d946ef'];
  var KEY = 'eshop-pwa-dismissed-' + ROLE, NEVER = 'eshop-pwa-never-' + ROLE, DAYS = 14, deferred = null, banner = null, sheet = null;

  var ua = navigator.userAgent || '';
  var isIOS = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var isSafari = /safari/i.test(ua) && !/crios|fxios|edgios|opios/i.test(ua);
  var isEdge = /edga?\//i.test(ua), isAndroid = /android/i.test(ua);

  function dismissed() {
    try { var t = parseInt(localStorage.getItem(KEY) || '0', 10); return t && (Date.now() - t) < DAYS * 864e5; } catch (e) { return false; }
  }
  function remember() { try { localStorage.setItem(KEY, String(Date.now())); } catch (e) {} }
  function never() { try { return localStorage.getItem(NEVER) === '1'; } catch (e) { return false; } }
  function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  function closeBanner() { if (banner) { banner.remove(); banner = null; } }
  function closeSheet() { if (sheet) { sheet.remove(); sheet = null; } try { sessionStorage.setItem('eshop-pwa-sheet', '1'); } catch (e) {} }

  /* ---- petite bannière (pages ordinaires) ---- */
  function buildBanner(html, withInstall) {
    if (banner || sheet || dismissed() || never() || document.getElementById('pwa-banner')) { return; }
    var offset = document.querySelector('.bottom-nav') ? 84 : 14;
    banner = document.createElement('div');
    banner.id = 'pwa-banner';
    banner.setAttribute('role', 'dialog');
    banner.setAttribute('aria-label', 'Installer l\'application');
    banner.style.cssText = 'position:fixed;left:12px;right:12px;bottom:calc(' + offset + 'px + env(safe-area-inset-bottom,0px));z-index:1990;max-width:460px;margin:0 auto;'
      + 'display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:18px;background:#fff;color:#1d1437;'
      + 'border:1px solid #e6ddfb;box-shadow:0 14px 40px rgba(60,20,120,.22);font:600 14px/1.35 system-ui,-apple-system,"Segoe UI",sans-serif';
    banner.innerHTML =
      '<img src="' + esc(ICON) + '" alt="" width="44" height="44" style="border-radius:12px;flex-shrink:0">'
      + '<div style="flex:1;min-width:0;overflow-wrap:anywhere">' + html + '</div>'
      + (withInstall ? '<button type="button" data-pwa-go style="border:0;border-radius:12px;padding:10px 14px;background:' + COLORS[0] + ';color:#fff;font:700 14px system-ui,sans-serif;cursor:pointer;white-space:nowrap">Installer</button>' : '')
      + '<button type="button" data-pwa-close aria-label="Fermer" style="border:0;background:none;font-size:22px;line-height:1;color:#6c6590;cursor:pointer;padding:4px 6px">&times;</button>';
    document.body.appendChild(banner);
    banner.querySelector('[data-pwa-close]').addEventListener('click', function () { remember(); closeBanner(); });
    var go = banner.querySelector('[data-pwa-go]');
    if (go) { go.addEventListener('click', install); }
  }

  /* ---- fenêtre proposée juste après la connexion ---- */
  function manualSteps() {
    if (isIOS) { return isSafari ? ['Touchez le bouton <b>Partager</b> <span style="font-size:16px">⬆️</span> (en bas de l\'écran)', 'Choisissez <b>Sur l\'écran d\'accueil</b>', 'Touchez <b>Ajouter</b>'] : ['Ouvrez ce site dans <b>Safari</b>', 'Touchez <b>Partager</b> puis <b>Sur l\'écran d\'accueil</b>']; }
    if (isAndroid && isEdge) { return ['Touchez le menu <b>⋯</b> en bas de l\'écran', 'Choisissez <b>Ajouter au téléphone</b> (ou « Ajouter à l\'écran d\'accueil »)', 'Touchez <b>Ajouter</b>']; }
    if (isAndroid) { return ['Touchez le menu <b>⋮</b> en haut à droite', 'Choisissez <b>Installer l\'application</b> (ou « Ajouter à l\'écran d\'accueil »)', 'Touchez <b>Installer</b>']; }
    return ['Dans la barre d\'adresse, cliquez sur l\'icône <b>Installer</b> ⊕', 'Ou ouvrez le menu du navigateur puis <b>Installer ' + esc(APP) + '</b>'];
  }

  function paintSheet() {
    if (!sheet) { return; }
    var box = sheet.querySelector('[data-body]');
    var benefits = '<ul style="list-style:none;margin:14px 0 4px;padding:0;display:grid;gap:8px;font:600 14px/1.35 system-ui,sans-serif">'
      + ['Accès en un geste depuis l\'écran d\'accueil', 'Plein écran, plus rapide et plus fluide', 'Notifications de vos commandes et messages'].map(function (t) { return '<li style="display:flex;gap:10px;align-items:flex-start"><span style="color:' + COLORS[0] + ';font-size:16px;line-height:1.2">✓</span><span>' + t + '</span></li>'; }).join('')
      + '</ul>';
    var main;
    if (deferred) {
      main = '<button type="button" data-pwa-go style="width:100%;border:0;border-radius:16px;padding:14px;margin-top:14px;background:linear-gradient(135deg,' + COLORS[0] + ',' + COLORS[1] + ');color:#fff;font:800 16px system-ui,sans-serif;cursor:pointer;box-shadow:0 10px 24px rgba(0,0,0,.2)">Installer sur mon téléphone</button>';
    } else {
      main = '<div style="margin-top:12px;padding:12px 14px;border-radius:14px;background:#f6f3ff;font:500 13.5px/1.5 system-ui,sans-serif;color:#1d1437"><b style="display:block;margin-bottom:6px">Comment faire :</b><ol style="margin:0;padding-left:18px;display:grid;gap:4px">'
        + manualSteps().map(function (t) { return '<li>' + t + '</li>'; }).join('') + '</ol></div>';
    }
    box.innerHTML = benefits + main
      + '<div style="display:flex;justify-content:space-between;gap:10px;margin-top:12px;font:700 13px system-ui,sans-serif"><button type="button" data-pwa-later style="border:0;background:none;color:#6c6590;cursor:pointer;padding:6px 4px">Plus tard</button>'
      + '<button type="button" data-pwa-never style="border:0;background:none;color:#9a94b8;cursor:pointer;padding:6px 4px;font-weight:600">Ne plus me le proposer</button></div>';
    var go = box.querySelector('[data-pwa-go]'); if (go) { go.addEventListener('click', install); }
    box.querySelector('[data-pwa-later]').addEventListener('click', closeSheet);
    box.querySelector('[data-pwa-never]').addEventListener('click', function () { try { localStorage.setItem(NEVER, '1'); } catch (e) {} closeSheet(); });
  }

  function openSheet() {
    if (sheet || never()) { return; }
    try { if (sessionStorage.getItem('eshop-pwa-sheet') === '1') { return; } } catch (e) {}
    closeBanner();
    sheet = document.createElement('div');
    sheet.id = 'pwa-sheet';
    sheet.setAttribute('role', 'dialog'); sheet.setAttribute('aria-modal', 'true'); sheet.setAttribute('aria-label', 'Installer ' + APP);
    sheet.style.cssText = 'position:fixed;inset:0;z-index:2200;display:flex;align-items:flex-end;justify-content:center;background:rgba(10,8,25,.5);backdrop-filter:blur(3px);padding:0;';
    sheet.innerHTML =
      '<div style="width:100%;max-width:440px;background:#fff;color:#1d1437;border-radius:26px 26px 0 0;padding:22px 20px calc(18px + env(safe-area-inset-bottom,0px));box-shadow:0 -20px 60px rgba(0,0,0,.35);animation:pwaUp .28s ease-out">'
      + '<div style="display:flex;align-items:center;gap:14px"><img src="' + esc(ICON) + '" alt="" width="64" height="64" style="border-radius:18px;box-shadow:0 8px 20px rgba(0,0,0,.25);flex-shrink:0">'
      + '<div style="min-width:0"><div style="font:800 12px system-ui,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:' + COLORS[0] + '">Application</div>'
      + '<div style="font:800 19px/1.2 system-ui,sans-serif;overflow-wrap:anywhere">Installer ' + esc(APP) + '</div>'
      + '<div style="font:500 13px/1.35 system-ui,sans-serif;color:#6c6590;margin-top:2px">Ajoutez-la à votre écran d\'accueil.</div></div></div>'
      + '<div data-body></div></div>'
      + '<style>@keyframes pwaUp{from{transform:translateY(40px);opacity:0}}@media(min-width:600px){#pwa-sheet{align-items:center!important}#pwa-sheet>div{border-radius:26px!important}}</style>';
    document.body.appendChild(sheet);
    sheet.addEventListener('click', function (e) { if (e.target === sheet) { closeSheet(); } });
    paintSheet();
  }

  function install() {
    if (!deferred) { return; }
    deferred.prompt();
    deferred.userChoice.then(function (choice) {
      if (choice && choice.outcome !== 'accepted') { remember(); }
      deferred = null; closeBanner(); closeSheet(); toggleButtons(false);
    });
  }

  function toggleButtons(show) {
    document.querySelectorAll('[data-pwa-install]').forEach(function (el) { el.hidden = !show; });
  }

  // Android / ordinateur : le navigateur propose l'installation
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferred = e;
    toggleButtons(true);
    if (OFFER) { if (sheet) { paintSheet(); } else { openSheet(); } return; }
    buildBanner('<span style="display:block;font-weight:800">Installer ' + esc(APP) + '</span><span style="font-weight:500;color:#6c6590;font-size:13px">Accès direct depuis votre écran d\'accueil, plus rapide.</span>', true);
  });

  window.addEventListener('appinstalled', function () { deferred = null; closeBanner(); closeSheet(); toggleButtons(false); remember(); });

  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-pwa-install]')) { e.preventDefault(); if (deferred) { install(); } else { try { sessionStorage.removeItem('eshop-pwa-sheet'); } catch (x) {} openSheet(); } }
  });

  // Juste après la connexion : on propose toujours l'installation (bouton direct si le navigateur le permet, sinon mode d'emploi)
  if (OFFER) {
    window.addEventListener('load', function () { setTimeout(openSheet, 1800); });
  } else if (isIOS && isSafari) {
    // iPhone / iPad (Safari) : pas d'invitation automatique, on explique le geste
    window.addEventListener('load', function () {
      setTimeout(function () {
        buildBanner('<span style="display:block;font-weight:800">Installer ' + esc(APP) + '</span><span style="font-weight:500;color:#6c6590;font-size:13px">Touchez <b>Partager</b> (carré avec une flèche) puis <b>Sur l\'écran d\'accueil</b>.</span>', false);
      }, 4000);
    });
  }
})();
