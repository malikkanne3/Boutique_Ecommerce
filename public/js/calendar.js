/* Calendrier global des tableaux de bord — sans dépendance.
   Usage : <div class="cal" data-url=".../calendrier/evenements"> … (voir partials/calendar.blade.php) */
(function () {
  'use strict';
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var key = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
  var monthKey = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1); };
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var cap = function (s) { return s.charAt(0).toUpperCase() + s.slice(1); };
  var fmtMoney = function (n) { return new Intl.NumberFormat('fr-FR').format(Math.round(n)) + ' FCFA'; };

  function Calendar(root) {
    this.root = root;
    this.url = root.getAttribute('data-url');
    this.today = new Date(); this.today.setHours(0, 0, 0, 0);
    this.cursor = new Date(this.today.getFullYear(), this.today.getMonth(), 1);
    this.selected = key(this.today);
    this.cache = {};
    this.legend = [];
    this.q = function (s) { return root.querySelector(s); };
    this.grid = this.q('[data-cal-grid]');
    this.bind();
    this.load();
  }

  Calendar.prototype.bind = function () {
    var self = this, r = this.root;
    r.querySelector('[data-cal-prev]').addEventListener('click', function () { self.go(-1); });
    r.querySelector('[data-cal-next]').addEventListener('click', function () { self.go(1); });
    r.querySelector('[data-cal-today]').addEventListener('click', function () {
      self.cursor = new Date(self.today.getFullYear(), self.today.getMonth(), 1); self.selected = key(self.today); self.load();
    });
    this.grid.addEventListener('click', function (e) {
      var cell = e.target.closest('[data-date]'); if (!cell) { return; }
      self.pick(cell.getAttribute('data-date'));
    });
    this.grid.addEventListener('keydown', function (e) {
      var d = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key]; if (!d) { return; }
      e.preventDefault();
      var p = self.selected.split('-'), cur = new Date(+p[0], +p[1] - 1, +p[2] + d);
      self.pick(key(cur), true);
    });
    // Glisser horizontalement pour changer de mois (téléphone)
    var x0 = null;
    this.grid.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    this.grid.addEventListener('touchend', function (e) {
      if (x0 === null) { return; }
      var dx = e.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 60) { self.go(dx < 0 ? 1 : -1); }
    });
  };

  Calendar.prototype.go = function (delta) {
    this.cursor = new Date(this.cursor.getFullYear(), this.cursor.getMonth() + delta, 1);
    var p = this.selected.split('-'), day = Math.min(+p[2], new Date(this.cursor.getFullYear(), this.cursor.getMonth() + 1, 0).getDate());
    this.selected = key(new Date(this.cursor.getFullYear(), this.cursor.getMonth(), day));
    this.load();
  };

  Calendar.prototype.pick = function (dateKey, focus) {
    var p = dateKey.split('-'), d = new Date(+p[0], +p[1] - 1, +p[2]);
    this.selected = dateKey;
    if (monthKey(d) !== monthKey(this.cursor)) { this.cursor = new Date(d.getFullYear(), d.getMonth(), 1); this.load(focus); return; }
    this.render(focus);
  };

  Calendar.prototype.load = function (focus) {
    var self = this, mk = monthKey(this.cursor);
    if (this.cache[mk]) { this.legend = this.cache[mk].legend; this.render(focus); return; }
    this.root.classList.add('is-loading'); this.render(focus);
    fetch(this.url + '?month=' + mk, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
      .then(function (data) {
        var by = {};
        data.events.forEach(function (e) { (by[e.date] = by[e.date] || []).push(e); });
        self.cache[mk] = { by: by, legend: data.legend, events: data.events };
        self.legend = data.legend; self.error = false;
      })
      .catch(function () { self.error = true; })
      .then(function () { self.root.classList.remove('is-loading'); if (monthKey(self.cursor) === mk) { self.render(focus); } });
  };

  Calendar.prototype.toneOf = function (type) {
    for (var i = 0; i < this.legend.length; i++) { if (this.legend[i][0] === type) { return this.legend[i][2]; } }
    return 'info';
  };

  Calendar.prototype.render = function (focus) {
    var self = this, mk = monthKey(this.cursor), data = this.cache[mk], by = data ? data.by : {};
    var title = cap(this.cursor.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' }));
    this.q('[data-cal-title]').textContent = title;

    // Grille : 6 semaines à partir du lundi
    var first = new Date(this.cursor.getFullYear(), this.cursor.getMonth(), 1), lead = (first.getDay() + 6) % 7;
    var start = new Date(first.getFullYear(), first.getMonth(), 1 - lead), html = '';
    for (var i = 0; i < 42; i++) {
      var d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i), k = key(d), ev = by[k] || [];
      var cls = 'cal-cell' + (d.getMonth() !== this.cursor.getMonth() ? ' other' : '') + (k === key(this.today) ? ' today' : '') + (k === this.selected ? ' sel' : '') + (ev.length ? ' has' : '');
      var seen = {}, dots = '';
      ev.forEach(function (e) { if (!seen[e.type] && Object.keys(seen).length < 4) { seen[e.type] = 1; dots += '<i class="cd t-' + esc(e.tone) + '"></i>'; } });
      var label = d.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }) + (ev.length ? ', ' + ev.length + ' événement' + (ev.length > 1 ? 's' : '') : '');
      html += '<button type="button" class="' + cls + '" data-date="' + k + '" tabindex="' + (k === this.selected ? 0 : -1) + '" aria-label="' + esc(label) + '"' + (k === this.selected ? ' aria-pressed="true"' : '') + '>' +
        '<span class="cn">' + d.getDate() + '</span>' + (ev.length ? '<span class="cdots">' + dots + '</span><span class="cc">' + ev.length + '</span>' : '') + '</button>';
    }
    this.grid.innerHTML = html;
    if (focus) { var f = this.grid.querySelector('[data-date="' + this.selected + '"]'); if (f) { f.focus(); } }

    // Légende
    this.q('[data-cal-legend]').innerHTML = this.legend.map(function (l) { return '<span><i class="cd t-' + esc(l[2]) + '"></i>' + esc(l[1]) + '</span>'; }).join('');

    // Agenda du jour sélectionné
    var p = this.selected.split('-'), sd = new Date(+p[0], +p[1] - 1, +p[2]), list = by[this.selected] || [];
    this.q('[data-cal-day-title]').textContent = (key(sd) === key(this.today) ? "Aujourd'hui · " : '') + cap(sd.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }));
    var total = list.reduce(function (s, e) { return s + (e.type === 'delivered' && e.amount ? e.amount : 0); }, 0);
    this.q('[data-cal-day-count]').textContent = this.error ? '' : (list.length ? list.length + ' événement' + (list.length > 1 ? 's' : '') + (total ? ' · ' + fmtMoney(total) : '') : '');
    var box = this.q('[data-cal-list]');
    if (this.error) {
      box.innerHTML = '<div class="cal-empty"><i class="bi bi-wifi-off"></i><div>Impossible de charger le calendrier.</div><button type="button" class="cal-retry" data-cal-retry>Réessayer</button></div>';
      box.querySelector('[data-cal-retry]').addEventListener('click', function () { self.error = false; self.load(); });
    } else if (!data) {
      box.innerHTML = '<div class="cal-skel"></div><div class="cal-skel"></div><div class="cal-skel"></div>';
    } else if (!list.length) {
      box.innerHTML = '<div class="cal-empty"><i class="bi bi-calendar2-check"></i><div>Rien de prévu ce jour.</div></div>';
    } else {
      box.innerHTML = list.map(function (e) {
        var tag = e.url ? 'a href="' + esc(e.url) + '"' : 'div';
        return '<' + tag + ' class="cal-ev t-' + esc(e.tone) + '"><span class="ce-ico"><i class="bi bi-' + esc(e.icon) + '"></i></span>' +
          '<span class="ce-txt"><b>' + esc(e.title) + '</b>' + (e.sub ? '<small>' + esc(e.sub) + '</small>' : '') + '</span>' +
          (e.time ? '<span class="ce-time">' + esc(e.time) + '</span>' : '') + '</' + (e.url ? 'a' : 'div') + '>';
      }).join('');
    }

    // Résumé du mois
    var sum = this.q('[data-cal-summary]');
    if (sum) {
      if (!data) { sum.innerHTML = ''; return; }
      var counts = {}; data.events.forEach(function (e) { if (e.date.slice(0, 7) === mk) { counts[e.type] = (counts[e.type] || 0) + (e.amount && e.type === 'order' ? 1 : 1); } });
      sum.innerHTML = this.legend.filter(function (l) { return counts[l[0]]; }).map(function (l) { return '<span class="t-' + esc(l[2]) + '"><b>' + counts[l[0]] + '</b>' + esc(l[1]) + '</span>'; }).join('') || '<span class="muted">Aucune activité ce mois-ci</span>';
      var earn = data.events.filter(function (e) { return e.type === 'delivered' && e.amount && e.date.slice(0, 7) === mk; }).reduce(function (s, e) { return s + e.amount; }, 0);
      if (earn) { sum.innerHTML += '<span class="t-ok earn"><b>' + fmtMoney(earn) + '</b>gagnés ce mois</span>'; }
    }
  };

  function init() { Array.prototype.forEach.call(document.querySelectorAll('.cal[data-url]'), function (el) { if (!el.__cal) { el.__cal = new Calendar(el); } }); }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
