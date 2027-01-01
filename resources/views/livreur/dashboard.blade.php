@extends('layouts.dashboard')
@section('title', 'Missions')

@section('content')
@php
    $me        = auth()->user();
    $hasTour   = count($tour) >= 2;
    $hasMap    = $mapPoints->count() > 0;
    $defaultTab = $stats['to_accept'] > 0 ? 'accept' : ($stats['ongoing'] > 0 ? 'ongoing' : 'accept');
    $hour      = now()->hour;
    $greet     = $hour < 12 ? 'Bonjour' : ($hour < 18 ? 'Bon après-midi' : 'Bonsoir');
    $first     = \Illuminate\Support\Str::before($me->name, ' ');
    $goal      = 10000;                                   // objectif par défaut (modifiable, mémorisé sur l'appareil)
    $goalPct   = min(100, (int) round($stats['earned_today'] / $goal * 100));
    $weekMax   = max(1, collect($week)->max('sum'));
    $bestDay   = $perf['best'] ? \Carbon\Carbon::parse($perf['best']['date'])->locale('fr')->translatedFormat('l j F') : null;
    $todayTrend = \App\Support\Stats::trend((float) $stats['today'], (float) $perf['yesterday']);
@endphp

{{-- Alerte nouvelle mission (affichée par le script) --}}
<div id="new-banner" class="new-banner d-none" role="status">
    <i class="bi bi-bell-fill"></i><span class="flex-grow-1"><b>Nouvelle mission !</b> Une livraison vient de vous être assignée.</span>
    <button type="button" class="btn btn-light btn-sm" onclick="location.reload()">Actualiser</button>
</div>

{{-- ============ Bandeau d'accueil ============ --}}
<section class="lv-hero rise">
    <div class="lv-hero-top">
        <div class="min-w-0">
            <div class="lv-date"><i class="bi bi-calendar3"></i>{{ \App\Support\Stats::today() }}</div>
            <h2 class="lv-hello">{{ $greet }}, {{ $first }} 👋</h2>
            <p class="lv-lead">
                @if($stats['ongoing'] > 0)Vous avez <b>{{ $stats['ongoing'] }}</b> livraison{{ $stats['ongoing'] > 1 ? 's' : '' }} en cours. Bonne route !
                @elseif($stats['to_accept'] > 0)<b>{{ $stats['to_accept'] }}</b> mission{{ $stats['to_accept'] > 1 ? 's' : '' }} vous attend{{ $stats['to_accept'] > 1 ? 'ent' : '' }}.
                @elseif($me->is_available)Vous êtes en ligne : les vendeurs peuvent vous confier des courses.
                @else Passez en ligne pour recevoir de nouvelles missions.@endif
            </p>
        </div>
        <span class="lv-status {{ $me->is_available ? 'on' : 'off' }}"><i></i>{{ $me->is_available ? 'En ligne' : 'Hors ligne' }}</span>
    </div>

    <div class="lv-hero-main">
        <div class="lv-earn">
            <small>Gains aujourd'hui</small>
            <b><span data-count="{{ $stats['earned_today'] }}">{{ number_format($stats['earned_today'], 0, ',', ' ') }}</span> <em>FCFA</em></b>
            <div class="lv-goal">
                <div class="lv-goal-bar"><i id="goal-bar" style="width: {{ $goalPct }}%"></i></div>
                <div class="lv-goal-txt"><span id="goal-pct">{{ $goalPct }} %</span> de l'objectif
                    <button type="button" id="goal-btn" class="lv-goal-edit" title="Modifier mon objectif du jour"><span id="goal-val">{{ number_format($goal, 0, ',', ' ') }}</span> FCFA <i class="bi bi-pencil"></i></button>
                    <input type="number" id="goal-input" class="lv-goal-input d-none" min="1000" step="500" inputmode="numeric" aria-label="Objectif du jour en FCFA"></div>
            </div>
        </div>
        <div class="lv-ring" aria-hidden="true">
            <svg viewBox="0 0 80 80"><circle class="rt" cx="40" cy="40" r="34"/><circle class="rv" id="goal-ring" cx="40" cy="40" r="34" stroke-dasharray="213.6" stroke-dashoffset="{{ round(213.6 * (1 - $goalPct / 100), 1) }}"/></svg>
            <span><b id="goal-ring-pct">{{ $goalPct }}</b>%</span>
        </div>
    </div>

    <div class="lv-switches">
        <div class="lv-sw">
            <span class="lv-sw-ico"><i class="bi bi-{{ $me->is_available ? 'check-circle-fill' : 'pause-circle-fill' }}"></i></span>
            <div class="lv-sw-txt"><b>Disponible</b><small>{{ $me->is_available ? 'Les vendeurs peuvent vous assigner des courses' : 'Aucune course ne vous sera assignée' }}</small></div>
            <form action="{{ route('livreur.availability') }}" method="POST" data-no-loading>@csrf
                <div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" role="switch" @checked($me->is_available) onchange="this.form.submit()" aria-label="Disponible pour de nouvelles missions"></div></form>
        </div>
        <div class="lv-sw">
            <span class="lv-sw-ico"><i class="bi bi-broadcast"></i></span>
            <div class="lv-sw-txt"><b>Position en direct</b><small id="share-status">Désactivé — vos clients ne vous voient pas sur la carte.</small></div>
            <div class="form-check form-switch m-0"><input class="form-check-input" type="checkbox" role="switch" id="share-toggle" aria-label="Partager ma position en direct"></div>
        </div>
    </div>
</section>

{{-- ============ Indicateurs ============ --}}
<div class="kpi-grid stagger">
    <x-kpi icon="inbox" tone="warn" label="À accepter" :value="$stats['to_accept']" foot="missions en attente" />
    <x-kpi icon="truck" tone="info" label="En cours" :value="$stats['ongoing']" foot="livraisons sur la route" />
    <x-kpi icon="check2-circle" tone="ok" label="Livrées aujourd'hui" :value="$stats['today']" :trend="$todayTrend" :foot="'Hier : ' . $perf['yesterday']" />
    <x-kpi icon="cash-coin" label="Gains · 7 jours" :value="$perf['week_sum']" suffix=" FCFA" :trend="$perf['trend']" :series="$perf['spark']" :foot="$perf['week_count'] . ' course' . ($perf['week_count'] > 1 ? 's' : '')" />
</div>

<div class="row g-4 mt-1">
    {{-- ============ Colonne principale : missions ============ --}}
    <div class="col-xl-8">
        <div class="lv-quick">
            <a href="{{ route('livreur.history') }}"><i class="bi bi-wallet2"></i><span>Gains & historique</span></a>
            <a href="{{ route('messages.index') }}"><i class="bi bi-chat-dots"></i><span>Messages</span>@if($me->unreadMessagesCount())<em>{{ $me->unreadMessagesCount() }}</em>@endif</a>
            <a href="{{ route('profile.edit') }}"><i class="bi bi-person-gear"></i><span>Mon profil</span></a>
        </div>

        <div class="seg" role="tablist" id="seg">
            <button type="button" role="tab" data-tab="accept"><i class="bi bi-inbox"></i>À accepter <span class="cnt">{{ $stats['to_accept'] }}</span></button>
            <button type="button" role="tab" data-tab="ongoing"><i class="bi bi-truck"></i>En cours <span class="cnt">{{ $stats['ongoing'] }}</span></button>
            @if($hasTour)<button type="button" role="tab" data-tab="tour"><i class="bi bi-signpost-split"></i>Tournée</button>@endif
            @if($hasMap)<button type="button" role="tab" data-tab="map"><i class="bi bi-map"></i>Carte</button>@endif
        </div>

        <div data-panel="accept">
            @forelse($toAccept as $order)
                @include('livreur.partials.mission', ['order' => $order, 'mode' => 'accept'])
            @empty
                <div class="ui-card"><x-empty-state icon="inbox" title="Aucune nouvelle mission" :text="$me->is_available ? 'Vous serez alerté dès qu\'un vendeur vous en assigne une.' : 'Vous êtes hors ligne : activez votre disponibilité pour recevoir des missions.'" /></div>
            @endforelse
        </div>

        <div data-panel="ongoing">
            @forelse($ongoing as $order)
                @include('livreur.partials.mission', ['order' => $order, 'mode' => 'ongoing'])
            @empty
                <div class="ui-card"><x-empty-state icon="truck" title="Aucune livraison en cours" text="Acceptez une mission pour démarrer votre tournée." /></div>
            @endforelse
        </div>

        @if($hasTour)
            @php
                $gps = collect($tour)->filter(fn ($t) => $t['order']->has_exact_location)->map(fn ($t) => $t['order']->delivery_lat . ',' . $t['order']->delivery_lng)->values();
                $dirUrl = $gps->count() ? 'https://www.google.com/maps/dir/?api=1&travelmode=driving&destination=' . $gps->last() . ($gps->count() > 1 ? '&waypoints=' . urlencode($gps->slice(0, -1)->implode('|')) : '') : null;
            @endphp
            <div data-panel="tour">
                <div class="ui-card">
                    <div class="ui-card-head"><span><i class="bi bi-signpost-split text-accent me-2"></i>Tournée conseillée</span><small>de la plus proche à la plus lointaine</small></div>
                    @foreach($tour as $i => $t)
                        @php $o = $t['order']; @endphp
                        <div class="tour-row">
                            <span class="tour-n">{{ $i + 1 }}</span>
                            <div class="min-w-0 flex-grow-1"><b>{{ $o->customer_name }}</b><div class="small text-muted m-clamp">{{ $o->shipping_address }}</div></div>
                            <div class="tour-km">@if($t['leg'] !== null)<b>≈ {{ $t['leg'] }} km</b>@elseif(! $o->has_exact_location)<span class="text-muted">sans GPS</span>@else<span class="text-muted">départ</span>@endif</div>
                            <a href="{{ $o->map_url }}" target="_blank" class="btn btn-soft btn-sm" aria-label="Itinéraire"><i class="bi bi-map"></i></a>
                        </div>
                    @endforeach
                    @if($dirUrl)<div class="p-3"><a href="{{ $dirUrl }}" target="_blank" class="btn btn-primary w-100"><i class="bi bi-signpost me-1"></i>Ouvrir l'itinéraire complet</a></div>@endif
                </div>
            </div>
        @endif

        @if($hasMap)
            <div data-panel="map">
                <div class="ui-card overflow-hidden">
                    <div class="ui-card-head"><span><i class="bi bi-map text-accent me-2"></i>Mes livraisons sur la carte</span><small>{{ $mapPoints->count() }} point{{ $mapPoints->count() > 1 ? 's' : '' }} · {{ $myPos ? 'votre position incluse' : 'activez la position en direct' }}</small></div>
                    <div id="lv-map" class="lv-map" role="application" aria-label="Carte de mes livraisons"></div>
                    <div class="lv-map-foot"><span><i class="bi bi-circle-fill" style="color:#3b82f6"></i>Vous</span><span><i class="bi bi-circle-fill text-accent"></i>Clients à livrer (n° = ordre conseillé)</span></div>
                </div>
            </div>
        @endif
    </div>

    {{-- ============ Colonne latérale : performance ============ --}}
    <div class="col-xl-4">
        <div class="panel rise mb-4" style="height:auto">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-bar-chart-line"></i>Mes 7 derniers jours</h3><span class="panel-sub">{{ number_format($perf['week_sum'], 0, ',', ' ') }} FCFA</span></div>
            <div class="panel-body">
                <div class="lv-bars" role="img" aria-label="Gains par jour sur 7 jours">
                    @foreach($week as $d)
                        <div class="lv-bar {{ $d['today'] ? 'today' : '' }}" title="{{ $d['label'] }} {{ $d['date'] }} : {{ number_format($d['sum'], 0, ',', ' ') }} FCFA · {{ $d['count'] }} course(s)">
                            <span class="lv-bar-val">{{ $d['sum'] > 0 ? ($d['sum'] >= 1000 ? round($d['sum'] / 1000, 1) . 'k' : $d['sum']) : '' }}</span>
                            <div class="lv-bar-track"><i style="--h: {{ max(4, round($d['sum'] / $weekMax * 100)) }}%; --i: {{ $loop->index }}"></i></div>
                            <span class="lv-bar-day">{{ $d['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="panel rise mb-4" style="height:auto">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-speedometer2"></i>Ma performance</h3></div>
            <div class="panel-body">
                <div class="lv-perf">
                    @php $lr = $me->livreur_rating; @endphp
                    <div class="lv-perf-row"><span><i class="bi bi-star-fill" style="color:#f59e0b"></i>Note des clients</span><b>@if($lr['avg']){{ $lr['avg'] }} / 5<small>{{ $lr['count'] }} avis</small>@else — @endif</b></div>
                    <div class="lv-perf-row"><span><i class="bi bi-trophy"></i>Taux de réussite</span><b>{{ $perf['success'] !== null ? $perf['success'] . ' %' : '—' }}</b></div>
                    @if($perf['success'] !== null)<div class="lv-meter"><i style="width: {{ $perf['success'] }}%"></i></div>@endif
                    <div class="lv-perf-row"><span><i class="bi bi-box2-heart"></i>Livraisons réussies</span><b>{{ number_format($stats['total'], 0, ',', ' ') }}</b></div>
                    <div class="lv-perf-row"><span><i class="bi bi-calendar-month"></i>Gains du mois</span><b>{{ number_format($perf['month_sum'], 0, ',', ' ') }} FCFA</b></div>
                    <div class="lv-perf-row"><span><i class="bi bi-graph-up"></i>Moyenne / jour (30 j)</span><b>{{ number_format($perf['avg30'], 0, ',', ' ') }} FCFA</b></div>
                    <div class="lv-perf-row"><span><i class="bi bi-star"></i>Meilleure journée</span><b>@if($perf['best']){{ number_format($perf['best']['sum'], 0, ',', ' ') }} FCFA<small>{{ $bestDay }}</small>@else — @endif</b></div>
                    <div class="lv-perf-row"><span><i class="bi bi-exclamation-triangle"></i>Incidents signalés</span><b>{{ $perf['incidents'] }}</b></div>
                </div>
            </div>
        </div>

        <div class="lv-tip rise">
            <i class="bi bi-lightbulb"></i>
            <div><b>Astuce</b><p>Activez la position en direct dès l'acceptation : vos clients vous suivent sur la carte et vous recevez moins d'appels.</p></div>
        </div>
    </div>
</div>

{{-- ============ Calendrier global ============ --}}
<div class="mt-4">@include('partials.calendar')</div>

<div class="mt-4">@include('partials.dash-extras')</div>
@endsection

@push('scripts')
<script>
(function () {
    var fmt = function (n) { return new Intl.NumberFormat('fr-FR').format(Math.round(n)); };

    /* ---- onglets ---- */
    var buttons = document.querySelectorAll('#seg [data-tab]'), panels = document.querySelectorAll('[data-panel]');
    var counts = { accept: {{ (int) $stats['to_accept'] }}, ongoing: {{ (int) $stats['ongoing'] }}, tour: {{ $hasTour ? 1 : 0 }}, map: {{ $hasMap ? 1 : 0 }} };
    function show(name) {
        buttons.forEach(function (b) { var on = b.getAttribute('data-tab') === name; b.classList.toggle('on', on); b.setAttribute('aria-selected', on ? 'true' : 'false'); });
        panels.forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== name; });
        try { sessionStorage.setItem('livreur_tab', name); } catch (e) {}
        if (name === 'map') { openMap(); }
    }
    var saved = null; try { saved = sessionStorage.getItem('livreur_tab'); } catch (e) {}
    buttons.forEach(function (b) { b.addEventListener('click', function () { show(b.getAttribute('data-tab')); }); });

    /* ---- carte (Leaflet chargé à la demande) ---- */
    var points = @json($mapPoints), me = @json($myPos), map = null;
    function loadLeaflet(cb) {
        if (window.L) { cb(); return; }
        var css = document.createElement('link'); css.rel = 'stylesheet'; css.href = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css'; document.head.appendChild(css);
        var js = document.createElement('script'); js.src = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js'; js.onload = cb;
        js.onerror = function () { var el = document.getElementById('lv-map'); if (el) { el.innerHTML = '<div class="p-4 text-center text-muted">Carte indisponible (connexion).</div>'; } };
        document.head.appendChild(js);
    }
    function openMap() {
        var el = document.getElementById('lv-map'); if (!el) { return; }
        loadLeaflet(function () {
            if (map) { setTimeout(function () { map.invalidateSize(); }, 50); return; }
            map = L.map(el, { zoomControl: true, scrollWheelZoom: false }).setView([14.7167, -17.4677], 12);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
            var bounds = [];
            points.forEach(function (p) {
                var icon = L.divIcon({ className: '', iconSize: [34, 34], iconAnchor: [17, 34], popupAnchor: [0, -30], html: '<div class="lv-pin' + (p.status === 'delivering' ? ' go' : '') + '"><span>' + (p.n || '•') + '</span></div>' });
                var box = document.createElement('div'); box.className = 'lv-pop';
                var t = document.createElement('b'); t.textContent = p.name; var a = document.createElement('div'); a.textContent = p.address; a.className = 'small';
                var l = document.createElement('a'); l.href = p.nav; l.target = '_blank'; l.rel = 'noopener'; l.textContent = 'Itinéraire →';
                box.appendChild(t); box.appendChild(a); box.appendChild(l);
                L.marker([p.lat, p.lng], { icon: icon }).addTo(map).bindPopup(box); bounds.push([p.lat, p.lng]);
            });
            if (me) {
                L.marker([me.lat, me.lng], { icon: L.divIcon({ className: '', iconSize: [22, 22], iconAnchor: [11, 11], html: '<div class="lv-me"></div>' }) }).addTo(map).bindPopup('Votre position'); bounds.push([me.lat, me.lng]);
            }
            if (bounds.length > 1) { map.fitBounds(bounds, { padding: [40, 40] }); } else if (bounds.length) { map.setView(bounds[0], 15); }
            setTimeout(function () { map.invalidateSize(); }, 80);
        });
    }

    var first = saved && counts[saved] > 0 ? saved : @json($defaultTab);
    show(first);

    /* ---- objectif du jour (mémorisé sur l'appareil) ---- */
    var earned = {{ (int) $stats['earned_today'] }}, goal = 10000;
    try { goal = parseInt(localStorage.getItem('lv_goal'), 10) || 10000; } catch (e) {}
    var bar = document.getElementById('goal-bar'), pctEl = document.getElementById('goal-pct'), ring = document.getElementById('goal-ring'), ringPct = document.getElementById('goal-ring-pct');
    var gval = document.getElementById('goal-val'), gbtn = document.getElementById('goal-btn'), ginput = document.getElementById('goal-input');
    function paintGoal() {
        var pct = Math.min(100, Math.round(earned / goal * 100));
        bar.style.width = pct + '%'; pctEl.textContent = pct + ' %'; ringPct.textContent = pct;
        ring.setAttribute('stroke-dashoffset', (213.6 * (1 - pct / 100)).toFixed(1)); gval.textContent = fmt(goal);
        gbtn.classList.toggle('done', pct >= 100);
    }
    paintGoal();
    gbtn.addEventListener('click', function () { ginput.value = goal; gbtn.classList.add('d-none'); ginput.classList.remove('d-none'); ginput.focus(); ginput.select(); });
    function saveGoal() {
        var v = parseInt(ginput.value, 10);
        if (v >= 1000) { goal = v; try { localStorage.setItem('lv_goal', String(v)); } catch (e) {} }
        ginput.classList.add('d-none'); gbtn.classList.remove('d-none'); paintGoal();
    }
    ginput.addEventListener('blur', saveGoal);
    ginput.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); ginput.blur(); } if (e.key === 'Escape') { ginput.value = goal; ginput.blur(); } });

    /* ---- partage de position ---- */
    var toggle = document.getElementById('share-toggle'), status = document.getElementById('share-status');
    var token = document.querySelector('meta[name=csrf-token]').content, url = @json(route('livreur.position'));
    var watchId = null, lastSent = 0, idle = 'Désactivé — vos clients ne vous voient pas sur la carte.';
    function send(p) {
        var now = Date.now(); if (now - lastSent < 10000) { return; } lastSent = now;
        fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ lat: p.coords.latitude, lng: p.coords.longitude }) })
            .then(function (r) { status.textContent = r.ok ? 'Position partagée à ' + new Date().toLocaleTimeString('fr-FR') : 'Envoi refusé (reconnectez-vous).'; })
            .catch(function () { status.textContent = 'Envoi impossible (réseau)…'; });
    }
    function start() {
        if (!navigator.geolocation) { status.textContent = 'Géolocalisation indisponible sur cet appareil.'; toggle.checked = false; return; }
        status.textContent = 'Recherche de votre position…';
        watchId = navigator.geolocation.watchPosition(send, function (e) {
            status.textContent = e.code === 1 ? 'Accès à la position refusé : autorisez-le dans le navigateur.' : 'Position indisponible (https requis).';
            toggle.checked = false; localStorage.removeItem('share_position');
        }, { enableHighAccuracy: true, maximumAge: 5000, timeout: 20000 });
        localStorage.setItem('share_position', '1');
    }
    function stop() { if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; } localStorage.removeItem('share_position'); status.textContent = idle; }
    toggle.addEventListener('change', function () { this.checked ? start() : stop(); });
    if (localStorage.getItem('share_position') === '1') { toggle.checked = true; start(); }

    /* ---- alerte nouvelle mission (toutes les 30 s) + compteur dans l'onglet du navigateur ---- */
    var base = { a: {{ (int) $stats['to_accept'] }}, o: {{ (int) $stats['ongoing'] }} }, banner = document.getElementById('new-banner'), title = document.title;
    if (base.a > 0) { document.title = '(' + base.a + ') ' + title; }
    setInterval(function () {
        fetch(@json(route('livreur.poll')), { headers: { 'Accept': 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
            if (d.to_accept > base.a || d.ongoing !== base.o) { banner.classList.remove('d-none'); document.title = '🔔 Nouvelle mission · ' + title; if (navigator.vibrate) { navigator.vibrate([200, 100, 200]); } }
        }).catch(function () {});
    }, 30000);
})();
</script>
@endpush
