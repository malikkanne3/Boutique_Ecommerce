/* Saisie des numéros de téléphone avec choix du pays (drapeau + indicatif).
   S'applique automatiquement à tous les <input type="tel"> (sauf data-no-country).
   Le champ visible contient le numéro local ; un champ caché portant le nom d'origine reçoit le numéro
   international complet (ex. « +221 77 123 45 67 »). Aucune dépendance. */
(function () {
  'use strict';

  /* ISO | nom | indicatif */
  var RAW = 'AF|Afghanistan|93;AL|Albanie|355;DZ|Algérie|213;DE|Allemagne|49;AD|Andorre|376;AO|Angola|244;AG|Antigua-et-Barbuda|1268;SA|Arabie saoudite|966;AR|Argentine|54;AM|Arménie|374;AU|Australie|61;AT|Autriche|43;AZ|Azerbaïdjan|994;BS|Bahamas|1242;BH|Bahreïn|973;BD|Bangladesh|880;BB|Barbade|1246;BE|Belgique|32;BZ|Belize|501;BJ|Bénin|229;BT|Bhoutan|975;BY|Biélorussie|375;MM|Birmanie|95;BO|Bolivie|591;BA|Bosnie-Herzégovine|387;BW|Botswana|267;BR|Brésil|55;BN|Brunei|673;BG|Bulgarie|359;BF|Burkina Faso|226;BI|Burundi|257;KH|Cambodge|855;CM|Cameroun|237;CA|Canada|1;CV|Cap-Vert|238;CL|Chili|56;CN|Chine|86;CY|Chypre|357;CO|Colombie|57;KM|Comores|269;CG|Congo|242;CD|RD Congo|243;KR|Corée du Sud|82;KP|Corée du Nord|850;CR|Costa Rica|506;CI|Côte d\'Ivoire|225;HR|Croatie|385;CU|Cuba|53;DK|Danemark|45;DJ|Djibouti|253;DM|Dominique|1767;EG|Égypte|20;AE|Émirats arabes unis|971;EC|Équateur|593;ER|Érythrée|291;ES|Espagne|34;EE|Estonie|372;SZ|Eswatini|268;US|États-Unis|1;ET|Éthiopie|251;FJ|Fidji|679;FI|Finlande|358;FR|France|33;GA|Gabon|241;GM|Gambie|220;GE|Géorgie|995;GH|Ghana|233;GR|Grèce|30;GD|Grenade|1473;GP|Guadeloupe|590;GT|Guatemala|502;GN|Guinée|224;GW|Guinée-Bissau|245;GQ|Guinée équatoriale|240;GF|Guyane française|594;GY|Guyana|592;HT|Haïti|509;HN|Honduras|504;HK|Hong Kong|852;HU|Hongrie|36;IN|Inde|91;ID|Indonésie|62;IQ|Irak|964;IR|Iran|98;IE|Irlande|353;IS|Islande|354;IL|Israël|972;IT|Italie|39;JM|Jamaïque|1876;JP|Japon|81;JO|Jordanie|962;KZ|Kazakhstan|7;KE|Kenya|254;KG|Kirghizistan|996;KI|Kiribati|686;KW|Koweït|965;LA|Laos|856;LS|Lesotho|266;LV|Lettonie|371;LB|Liban|961;LR|Libéria|231;LY|Libye|218;LI|Liechtenstein|423;LT|Lituanie|370;LU|Luxembourg|352;MK|Macédoine du Nord|389;MG|Madagascar|261;MY|Malaisie|60;MW|Malawi|265;MV|Maldives|960;ML|Mali|223;MT|Malte|356;MA|Maroc|212;MQ|Martinique|596;MU|Maurice|230;MR|Mauritanie|222;MX|Mexique|52;MD|Moldavie|373;MC|Monaco|377;MN|Mongolie|976;ME|Monténégro|382;MZ|Mozambique|258;NA|Namibie|264;NP|Népal|977;NI|Nicaragua|505;NE|Niger|227;NG|Nigéria|234;NO|Norvège|47;NC|Nouvelle-Calédonie|687;NZ|Nouvelle-Zélande|64;OM|Oman|968;UG|Ouganda|256;UZ|Ouzbékistan|998;PK|Pakistan|92;PS|Palestine|970;PA|Panama|507;PG|Papouasie-Nouvelle-Guinée|675;PY|Paraguay|595;NL|Pays-Bas|31;PE|Pérou|51;PH|Philippines|63;PL|Pologne|48;PF|Polynésie française|689;PR|Porto Rico|1787;PT|Portugal|351;QA|Qatar|974;CF|République centrafricaine|236;DO|République dominicaine|1809;RE|La Réunion|262;RO|Roumanie|40;GB|Royaume-Uni|44;RU|Russie|7;RW|Rwanda|250;SV|Salvador|503;WS|Samoa|685;KN|Saint-Christophe-et-Niévès|1869;SM|Saint-Marin|378;VC|Saint-Vincent-et-les-Grenadines|1784;LC|Sainte-Lucie|1758;ST|Sao Tomé-et-Principe|239;SN|Sénégal|221;RS|Serbie|381;SC|Seychelles|248;SL|Sierra Leone|232;SG|Singapour|65;SK|Slovaquie|421;SI|Slovénie|386;SO|Somalie|252;SD|Soudan|249;SS|Soudan du Sud|211;LK|Sri Lanka|94;SE|Suède|46;CH|Suisse|41;SR|Suriname|597;SY|Syrie|963;TJ|Tadjikistan|992;TW|Taïwan|886;TZ|Tanzanie|255;TD|Tchad|235;CZ|Tchéquie|420;TH|Thaïlande|66;TL|Timor oriental|670;TG|Togo|228;TO|Tonga|676;TT|Trinité-et-Tobago|1868;TN|Tunisie|216;TM|Turkménistan|993;TR|Turquie|90;UA|Ukraine|380;UY|Uruguay|598;VU|Vanuatu|678;VE|Venezuela|58;VN|Vietnam|84;YE|Yémen|967;ZM|Zambie|260;ZW|Zimbabwe|263';
  var TOP = ['SN', 'CI', 'ML', 'GN', 'BF', 'MR', 'GM', 'GW', 'TG', 'BJ', 'NE', 'CM', 'MA', 'DZ', 'TN', 'FR', 'BE', 'CH', 'CA', 'US', 'GB', 'ES', 'IT', 'DE'];
  var DEFAULT = 'SN';
  var KEEP_ZERO = ['39', '225', '229', '241'];   // Italie, Côte d'Ivoire, Bénin, Gabon : le 0 de tête fait partie du numéro

  var all = RAW.split(';').map(function (r) { var p = r.split('|'); return { iso: p[0], name: p[1], dial: p[2] }; });
  var byIso = {}; all.forEach(function (c) { byIso[c.iso] = c; });
  var rest = all.filter(function (c) { return TOP.indexOf(c.iso) < 0; }).sort(function (a, b) { return a.name.localeCompare(b.name, 'fr'); });
  var list = TOP.map(function (i) { return byIso[i]; }).concat(rest);
  var topCount = TOP.length;

  var plain = function (s) { return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); };
  var flagUrl = function (iso) { return 'https://cdn.jsdelivr.net/gh/lipis/flag-icons@7.2.3/flags/4x3/' + iso.toLowerCase() + '.svg'; };
  var flagFallback = function (iso) { return 'https://flagcdn.com/w40/' + iso.toLowerCase() + '.png'; };
  function flagImg(iso, cls) {
    var img = document.createElement('img');
    img.className = cls || 'ph-flag'; img.alt = ''; img.loading = 'lazy'; img.decoding = 'async'; img.src = flagUrl(iso);
    img.onerror = function () { img.onerror = function () { img.style.visibility = 'hidden'; }; img.src = flagFallback(iso); };
    return img;
  }

  /* Détection du pays d'un numéro international (+indicatif le plus long, pays « fréquents » prioritaires) */
  function detect(value) {
    var v = String(value || '').trim().replace(/[\s().-]/g, '');
    if (v.indexOf('00') === 0) { v = '+' + v.slice(2); }
    if (v.charAt(0) !== '+') { return null; }
    var digits = v.slice(1).replace(/\D/g, '');
    for (var len = 4; len >= 1; len--) {
      var d = digits.slice(0, len), hit = null;
      for (var i = 0; i < list.length; i++) { if (list[i].dial === d) { hit = list[i]; break; } }
      if (hit) { return { country: hit, rest: digits.slice(len) }; }
    }
    return null;
  }
  var pretty = function (digits) { return digits.replace(/(\d{2})(?=\d)/g, '$1 ').trim(); };
  /* Mise en forme : Sénégal « 77 123 45 67 », autres pays par groupes de 2 */
  var fmt = function (country, digits) {
    if (country && country.iso === 'SN' && digits.length === 9) { return digits.slice(0, 2) + ' ' + digits.slice(2, 5) + ' ' + digits.slice(5, 7) + ' ' + digits.slice(7); }
    return pretty(digits);
  };

  /* ---------- Styles (injectés une fois) ---------- */
  var css = '' +
    '.ph{position:relative;display:block;width:100%;flex:1 1 auto;min-width:0}.ph>input{width:100%}' +
    '.ph-btn{position:absolute;left:5px;top:5px;bottom:5px;z-index:3;display:flex;align-items:center;gap:.38rem;padding:0 .5rem 0 .45rem;border:0;border-radius:9px;background:var(--accent-soft,#ede9fe);color:var(--accent,#7c3aed);font:inherit;font-weight:800;font-size:.78rem;line-height:1;cursor:pointer;transition:filter .15s,box-shadow .15s}' +
    '.ph-btn:hover{filter:brightness(.96)}.ph-btn:focus-visible{outline:0;box-shadow:0 0 0 .2rem rgba(var(--accent-rgb,124,58,237),.3)}' +
    '.ph-btn .bi{font-size:.6rem;opacity:.75}.ph-flag{width:20px;height:15px;border-radius:3px;object-fit:cover;box-shadow:0 0 0 1px rgba(0,0,0,.12);flex-shrink:0;background:rgba(0,0,0,.06)}' +
    '.ph-menu{position:fixed;z-index:3000;width:310px;max-width:calc(100vw - 16px);max-height:340px;display:none;flex-direction:column;background:var(--surface,#fff);color:var(--text,#1d1437);border:1px solid var(--border,#e6ddfb);border-radius:16px;box-shadow:0 24px 60px rgba(20,10,50,.28);overflow:hidden}' +
    '.ph-menu.open{display:flex;animation:phIn .14s ease-out}@keyframes phIn{from{opacity:0;transform:translateY(-4px)}}' +
    '.ph-search{position:relative;padding:.6rem;border-bottom:1px solid var(--border,#e6ddfb)}.ph-search i{position:absolute;left:1.15rem;top:50%;transform:translateY(-50%);color:var(--muted,#6c6590);font-size:.85rem}' +
    '.ph-search input{width:100%;border:1.5px solid var(--border,#e6ddfb);border-radius:11px;background:var(--surface-2,#faf8ff);color:inherit;padding:.5rem .7rem .5rem 2.1rem;font-size:.86rem;font-weight:600;outline:0}.ph-search input:focus{border-color:var(--accent,#7c3aed)}' +
    '.ph-list{overflow-y:auto;overscroll-behavior:contain;padding:.3rem;flex:1}' +
    '.ph-item{display:flex;align-items:center;gap:.6rem;width:100%;border:0;background:transparent;color:inherit;text-align:left;padding:.5rem .6rem;border-radius:10px;font:inherit;font-size:.86rem;font-weight:600;cursor:pointer}' +
    '.ph-item:hover,.ph-item.act{background:var(--accent-soft,#ede9fe)}.ph-item.sel{color:var(--accent,#7c3aed);font-weight:800}' +
    '.ph-item .nm{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ph-item .dl{color:var(--muted,#6c6590);font-weight:700;font-size:.8rem;flex-shrink:0}' +
    '.ph-sep{padding:.45rem .65rem .2rem;font-size:.66rem;font-weight:800;letter-spacing:.07em;text-transform:uppercase;color:var(--muted,#6c6590)}' +
    '.ph-none{padding:1.1rem;text-align:center;color:var(--muted,#6c6590);font-size:.84rem}';
  var style = document.createElement('style'); style.textContent = css; document.head.appendChild(style);

  /* ---------- Menu partagé ---------- */
  var menu = null, ctx = null, items = [], active = -1;
  function buildMenu() {
    menu = document.createElement('div'); menu.className = 'ph-menu'; menu.setAttribute('role', 'dialog'); menu.setAttribute('aria-label', 'Choisir un pays');
    menu.innerHTML = '<div class="ph-search"><i class="bi bi-search"></i><input type="search" placeholder="Rechercher un pays ou un indicatif" aria-label="Rechercher un pays" autocomplete="off"></div><div class="ph-list" role="listbox"></div>';
    document.body.appendChild(menu);
    var q = menu.querySelector('input');
    q.addEventListener('input', function () { render(q.value); });
    q.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown') { e.preventDefault(); move(1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); move(-1); }
      else if (e.key === 'Enter') { e.preventDefault(); if (items[active]) { choose(items[active].getAttribute('data-iso')); } }
      else if (e.key === 'Escape') { e.preventDefault(); closeMenu(true); }
      else if (e.key === 'Tab') { closeMenu(); }
    });
    document.addEventListener('mousedown', function (e) { if (ctx && !menu.contains(e.target) && !ctx.btn.contains(e.target)) { closeMenu(); } });
    var lastW = window.innerWidth;
    window.addEventListener('resize', function () { if (window.innerWidth !== lastW) { lastW = window.innerWidth; closeMenu(); } });   // l'ouverture du clavier mobile ne ferme pas le menu
    window.addEventListener('scroll', function (e) { if (ctx && !menu.contains(e.target)) { closeMenu(); } }, true);
  }
  function render(term) {
    var box = menu.querySelector('.ph-list'), t = plain(term || '').trim(), frag = document.createDocumentFragment(); items = []; active = -1;
    var shown = list.filter(function (c) { return !t || plain(c.name).indexOf(t) >= 0 || c.dial.indexOf(t.replace('+', '')) === 0 || c.iso.toLowerCase() === t; });
    if (!shown.length) { box.innerHTML = '<div class="ph-none">Aucun pays trouvé</div>'; return; }
    var lastGroup = null;
    shown.forEach(function (c) {
      var group = (!t && list.indexOf(c) < topCount) ? 'Pays fréquents' : (!t ? 'Tous les pays' : null);
      if (group && group !== lastGroup) { var s = document.createElement('div'); s.className = 'ph-sep'; s.textContent = group; frag.appendChild(s); lastGroup = group; }
      var b = document.createElement('button'); b.type = 'button'; b.className = 'ph-item' + (ctx && ctx.country.iso === c.iso ? ' sel' : ''); b.setAttribute('role', 'option'); b.setAttribute('data-iso', c.iso);
      b.appendChild(flagImg(c.iso));
      var n = document.createElement('span'); n.className = 'nm'; n.textContent = c.name; b.appendChild(n);
      var d = document.createElement('span'); d.className = 'dl'; d.textContent = '+' + c.dial; b.appendChild(d);
      b.addEventListener('click', function () { choose(c.iso); });
      b.addEventListener('mousemove', function () { setActive(items.indexOf(b)); });
      frag.appendChild(b); items.push(b);
    });
    box.innerHTML = ''; box.appendChild(frag);
    var sel = items.filter(function (b) { return b.classList.contains('sel'); })[0];
    if (sel) { setActive(items.indexOf(sel)); sel.scrollIntoView({ block: 'center' }); } else { setActive(0); }
  }
  function setActive(i) { if (active >= 0 && items[active]) { items[active].classList.remove('act'); } active = i; if (items[i]) { items[i].classList.add('act'); } }
  function move(d) { if (!items.length) { return; } var i = Math.max(0, Math.min(items.length - 1, active + d)); setActive(i); items[i].scrollIntoView({ block: 'nearest' }); }
  function openMenu(c) {
    if (!menu) { buildMenu(); }
    if (ctx === c && menu.classList.contains('open')) { closeMenu(); return; }
    ctx = c; render('');
    var q = menu.querySelector('input'); q.value = '';
    var r = c.btn.getBoundingClientRect(), vw = window.innerWidth, vh = window.innerHeight, w = Math.min(310, vw - 16);
    menu.style.width = w + 'px';
    var left = Math.max(8, Math.min(r.left, vw - w - 8)), h = Math.min(340, vh - 16);
    var below = vh - r.bottom - 8, top = below >= 220 || below >= r.top ? r.bottom + 6 : Math.max(8, r.top - h - 6);
    menu.style.left = left + 'px'; menu.style.top = top + 'px'; menu.style.maxHeight = (top > r.top ? Math.max(180, below) : Math.min(340, r.top - 14)) + 'px';
    menu.classList.add('open'); c.btn.setAttribute('aria-expanded', 'true');
    if (window.matchMedia('(hover: hover)').matches) { q.focus({ preventScroll: true }); }
  }
  function closeMenu(refocus) {
    if (!menu || !ctx) { return; }
    menu.classList.remove('open'); ctx.btn.setAttribute('aria-expanded', 'false');
    if (refocus) { ctx.btn.focus(); } ctx = null;
  }
  function choose(iso) { var c = ctx; closeMenu(); if (c) { c.set(byIso[iso]); c.input.focus(); } }

  /* ---------- Un champ ---------- */
  function enhance(input) {
    if (input.getAttribute('data-phone-ready') || input.hasAttribute('data-no-country')) { return; }
    input.setAttribute('data-phone-ready', '1');

    var name = input.getAttribute('name'), initial = input.value;
    var hidden = document.createElement('input'); hidden.type = 'hidden';
    if (name) { hidden.name = name; input.removeAttribute('name'); }

    var wrap = document.createElement('div'); wrap.className = 'ph';
    input.parentNode.insertBefore(wrap, input); wrap.appendChild(input);

    var btn = document.createElement('button'); btn.type = 'button'; btn.className = 'ph-btn'; btn.setAttribute('data-no-loading', ''); btn.setAttribute('aria-haspopup', 'dialog'); btn.setAttribute('aria-expanded', 'false');
    wrap.insertBefore(btn, input); wrap.appendChild(hidden);
    input.setAttribute('inputmode', 'tel'); if (!input.getAttribute('autocomplete')) { input.setAttribute('autocomplete', 'tel-national'); }

    var country = byIso[DEFAULT], ph0 = input.getAttribute('placeholder');
    var det = detect(initial);
    if (det) { country = det.country; input.value = fmt(country, det.rest); }

    function pad() { var w = btn.offsetWidth || 86; input.style.paddingLeft = (w + 16) + 'px'; }
    function compose() {
      var digits = input.value.replace(/\D/g, '');
      if (!digits) { hidden.value = ''; return; }
      if (digits.charAt(0) === '0' && KEEP_ZERO.indexOf(country.dial) < 0) { digits = digits.replace(/^0+/, ''); }   // 0 de tête (trunk) à retirer en format international
      hidden.value = '+' + country.dial + ' ' + (country.iso === 'SN' ? fmt(country, digits) : digits);
    }
    function paint() {
      btn.innerHTML = ''; btn.appendChild(flagImg(country.iso)); var t = document.createElement('span'); t.textContent = '+' + country.dial; btn.appendChild(t);
      var ic = document.createElement('i'); ic.className = 'bi bi-chevron-down'; btn.appendChild(ic);
      btn.setAttribute('aria-label', 'Pays : ' + country.name + ', indicatif +' + country.dial + '. Changer de pays');
      btn.title = country.name + ' (+' + country.dial + ')';
      input.setAttribute('placeholder', country.iso === 'SN' ? '77 123 45 67' : (ph0 && ph0.charAt(0) !== '+' && country.iso === DEFAULT ? ph0 : 'Numéro de téléphone'));
      requestAnimationFrame(pad); compose();
    }
    var c = { btn: btn, input: input, get country() { return country; }, set: function (nc) { country = nc; paint(); } };
    btn.addEventListener('click', function () { openMenu(c); });
    btn.addEventListener('keydown', function (e) { if (e.key === 'ArrowDown') { e.preventDefault(); openMenu(c); } });

    input.addEventListener('input', function () {
      var d = detect(input.value);                       // numéro collé avec « +indicatif » : on change de pays automatiquement
      if (d && /^[+0]/.test(input.value.trim())) { if (input.value.trim().charAt(0) === '+' || input.value.trim().indexOf('00') === 0) { country = d.country; input.value = fmt(country, d.rest); paint(); return; } }
      compose();
    });
    input.addEventListener('change', compose);
    input.addEventListener('blur', compose);
    if (input.form) { input.form.addEventListener('submit', compose, true); }

    // Message d'erreur Bootstrap : il suit l'input, qui est maintenant dans un conteneur
    if (input.classList.contains('is-invalid')) { var n = wrap.nextElementSibling; while (n) { if (n.classList.contains('invalid-feedback')) { n.classList.add('d-block'); } n = n.nextElementSibling; } }

    paint();
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(pad); }
    window.addEventListener('load', pad);
  }

  function init() { Array.prototype.forEach.call(document.querySelectorAll('input[type="tel"]'), enhance); }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
  window.PhoneInput = { enhance: enhance, init: init };
})();
