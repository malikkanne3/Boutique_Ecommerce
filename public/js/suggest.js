/* Suggestions de recherche pendant la frappe (produits, catégories, boutiques). S'applique à tous les <input name="search">. */
(function () {
  'use strict';
  var URL_ = document.querySelector('meta[name="search-suggest-url"]');
  if (!URL_) { return; }
  var endpoint = URL_.getAttribute('content');
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var hi = function (text, q) {
    var t = esc(text); if (!q) { return t; }
    var re = new RegExp('(' + q.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
    return t.replace(re, '<mark>$1</mark>');
  };

  function attach(input) {
    if (input.__sg) { return; } input.__sg = true;
    var host = input.closest('form') || input.parentNode;
    host.style.position = host.style.position || 'relative';
    var box = document.createElement('div');
    box.className = 'sg-box'; box.setAttribute('role', 'listbox'); box.hidden = true;
    host.appendChild(box);
    input.setAttribute('autocomplete', 'off'); input.setAttribute('aria-autocomplete', 'list');
    var timer = null, ctrl = null, items = [], idx = -1, last = '';

    function close() { box.hidden = true; box.innerHTML = ''; idx = -1; items = []; }
    function mark() { items.forEach(function (a, i) { a.classList.toggle('on', i === idx); }); if (items[idx]) { items[idx].scrollIntoView({ block: 'nearest' }); } }

    function render(data, q) {
      var html = '';
      if (data.products.length) {
        html += '<div class="sg-h">Produits</div>' + data.products.map(function (p) {
          return '<a class="sg-i" href="' + esc(p.url) + '" role="option"><img src="' + esc(p.img) + '" alt="" loading="lazy"><span class="sg-t"><b>' + hi(p.name, q) + '</b><small>' + esc(p.shop) + '</small></span><span class="sg-p">' + esc(p.price) + '</span></a>';
        }).join('');
      }
      if (data.categories.length) {
        html += '<div class="sg-h">Catégories</div>' + data.categories.map(function (c) {
          return '<a class="sg-i" href="' + esc(c.url) + '" role="option">' + (c.img ? '<img src="' + esc(c.img) + '" alt="" loading="lazy">' : '<span class="sg-ic"><i class="bi bi-tag"></i></span>') + '<span class="sg-t"><b>' + hi(c.name, q) + '</b><small>Catégorie</small></span></a>';
        }).join('');
      }
      if (data.shops.length) {
        html += '<div class="sg-h">Boutiques</div>' + data.shops.map(function (s) {
          return '<a class="sg-i" href="' + esc(s.url) + '" role="option">' + (s.img ? '<img class="r" src="' + esc(s.img) + '" alt="" loading="lazy">' : '<span class="sg-ic"><i class="bi bi-shop"></i></span>') + '<span class="sg-t"><b>' + hi(s.name, q) + '</b><small>Boutique</small></span></a>';
        }).join('');
      }
      if (!html) { html = '<div class="sg-none"><i class="bi bi-search"></i> Aucun résultat pour « ' + esc(q) + ' »</div>'; }
      html += '<a class="sg-all" href="' + esc(input.form ? input.form.action.split('?')[0] : '/boutique') + '?search=' + encodeURIComponent(q) + (input.dataset.category ? '&category=' + encodeURIComponent(input.dataset.category) : '') + '"><i class="bi bi-search"></i> Voir tous les résultats pour « ' + esc(q) + ' »</a>';
      box.innerHTML = html; box.hidden = false; items = [].slice.call(box.querySelectorAll('a')); idx = -1;
    }

    function query() {
      var q = input.value.trim();
      if (q.length < 2) { close(); last = ''; return; }
      if (q === last) { return; } last = q;
      if (ctrl) { ctrl.abort(); }
      ctrl = window.AbortController ? new AbortController() : null;
      fetch(endpoint + '?q=' + encodeURIComponent(q) + (input.dataset.category ? '&category=' + encodeURIComponent(input.dataset.category) : ''), { headers: { 'Accept': 'application/json' }, signal: ctrl ? ctrl.signal : undefined })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) { if (d && input.value.trim() === q) { render(d, q); } })
        .catch(function () {});
    }

    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(query, 220); });
    input.addEventListener('focus', function () { if (input.value.trim().length >= 2 && !box.innerHTML) { last = ''; query(); } else if (box.innerHTML) { box.hidden = false; } });
    input.addEventListener('keydown', function (e) {
      if (box.hidden) { return; }
      if (e.key === 'ArrowDown') { e.preventDefault(); idx = Math.min(items.length - 1, idx + 1); mark(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); idx = Math.max(-1, idx - 1); mark(); }
      else if (e.key === 'Enter' && idx >= 0 && items[idx]) { e.preventDefault(); window.location.href = items[idx].href; }
      else if (e.key === 'Escape') { close(); }
    });
    document.addEventListener('click', function (e) { if (!host.contains(e.target)) { close(); } });
  }

  function init() { [].forEach.call(document.querySelectorAll('input[name="search"]'), attach); }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
