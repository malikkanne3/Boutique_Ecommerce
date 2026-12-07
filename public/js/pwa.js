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
      return postJson(swMeta.getAttribute('content').replace(/sw\.js.*$/, '') + 'push/subscribe', sub.toJSON()).then(function (res) {
        if (!res.ok) {
          return sub.unsubscribe().then(function () { throw new Error('Le serveur a refusé l\'abonnement (code ' + res.status + '). Lancez « php artisan migrate » puis réessayez.'); });
        }
        return res;
      });
    });
  }
  window.EShopPush = { supported: pushSupported, enable: function () { return enablePush(); }, disable: function () { return disablePush(); }, current: function () { return currentSub(); }, key: pushKey };
  function disablePush() {
    return currentSub().then(function (sub) {
      if (!sub) return;
      var ep = sub.endpoint;
      return sub.unsubscribe().then(function () { return postJson(swMeta.getAttribute('content').replace(/sw\.js.*$/, '') + 'push/unsubscribe', { endpoint: ep }); });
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
        currentSub().then(function (sub) { render(sub ? 'on' : 'off', card); }).catch(function () { render('unsupported', card); });
      });
    }
    cards.forEach(function (card) {
      card.querySelector('[data-push-toggle]').addEventListener('click', function () {
        var btn = this; btn.disabled = true;
        var on = btn.getAttribute('data-state') === 'on';
        (on ? disablePush() : enablePush()).then(refresh, function (e) {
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

  var KEY = 'eshop-pwa-dismissed', DAYS = 14, deferred = null, banner = null;

  function dismissed() {
    try { var t = parseInt(localStorage.getItem(KEY) || '0', 10); return t && (Date.now() - t) < DAYS * 864e5; } catch (e) { return false; }
  }
  function remember() { try { localStorage.setItem(KEY, String(Date.now())); } catch (e) {} }

  function closeBanner() { if (banner) { banner.remove(); banner = null; } }

  function buildBanner(html, withInstall) {
    if (banner || dismissed() || document.getElementById('pwa-banner')) { return; }
    var offset = document.querySelector('.bottom-nav, .cart-sticky-bar') ? 84 : 14;
    banner = document.createElement('div');
    banner.id = 'pwa-banner';
    banner.setAttribute('role', 'dialog');
    banner.setAttribute('aria-label', 'Installer l\'application');
    banner.style.cssText = 'position:fixed;left:12px;right:12px;bottom:calc(' + offset + 'px + env(safe-area-inset-bottom,0px));z-index:1990;max-width:460px;margin:0 auto;'
      + 'display:flex;align-items:center;gap:12px;padding:12px 14px;border-radius:18px;background:#fff;color:#1d1437;'
      + 'border:1px solid #e6ddfb;box-shadow:0 14px 40px rgba(60,20,120,.22);font:600 14px/1.35 system-ui,-apple-system,"Segoe UI",sans-serif';
    banner.innerHTML =
      '<img src="' + (swMeta ? swMeta.getAttribute('content').replace(/sw\.js.*$/, '') : '') + 'images/logo-icon-192.png" alt="" width="44" height="44" style="border-radius:12px;flex-shrink:0">'
      + '<div style="flex:1;min-width:0;overflow-wrap:anywhere">' + html + '</div>'
      + (withInstall ? '<button type="button" data-pwa-go style="border:0;border-radius:12px;padding:10px 14px;background:#7c3aed;color:#fff;font:700 14px system-ui,sans-serif;cursor:pointer;white-space:nowrap">Installer</button>' : '')
      + '<button type="button" data-pwa-close aria-label="Fermer" style="border:0;background:none;font-size:22px;line-height:1;color:#6c6590;cursor:pointer;padding:4px 6px">&times;</button>';
    document.body.appendChild(banner);

    banner.querySelector('[data-pwa-close]').addEventListener('click', function () { remember(); closeBanner(); });
    var go = banner.querySelector('[data-pwa-go]');
    if (go) { go.addEventListener('click', install); }
  }

  function install() {
    if (!deferred) { return; }
    deferred.prompt();
    deferred.userChoice.then(function (choice) {
      if (choice && choice.outcome !== 'accepted') { remember(); }
      deferred = null; closeBanner(); toggleButtons(false);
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
    buildBanner('<span style="display:block;font-weight:800">Installer E-Shop SN</span><span style="font-weight:500;color:#6c6590;font-size:13px">Accès direct depuis votre écran d\'accueil, plus rapide.</span>', true);
  });

  window.addEventListener('appinstalled', function () { deferred = null; closeBanner(); toggleButtons(false); remember(); });

  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-pwa-install]')) { e.preventDefault(); install(); }
  });

  // iPhone / iPad (Safari) : pas d'invitation automatique, on explique le geste
  var ua = navigator.userAgent || '';
  var isIOS = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
  var isSafari = /safari/i.test(ua) && !/crios|fxios|edgios|opios/i.test(ua);
  if (isIOS && isSafari) {
    window.addEventListener('load', function () {
      setTimeout(function () {
        buildBanner('<span style="display:block;font-weight:800">Installer E-Shop SN</span><span style="font-weight:500;color:#6c6590;font-size:13px">Touchez <b>Partager</b> (carré avec une flèche) puis <b>Sur l\'écran d\'accueil</b>.</span>', false);
      }, 4000);
    });
  }
})();
