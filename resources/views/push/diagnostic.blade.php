@extends('layouts.dashboard')
@section('title', 'Diagnostic des notifications')

@section('content')
<x-page-head title="Diagnostic des notifications" subtitle="Vérifie chaque étape : serveur, téléphone, abonnement, envoi." />

<div class="row g-4">
    <div class="col-lg-6">
        <div class="ui-card rise"><div class="ui-card-head">1. Serveur</div>
            <ul class="list-group list-group-flush">
                @foreach($server as [$label, $ok, $detail])
                    <li class="list-group-item d-flex gap-2 align-items-start" style="background:transparent">
                        <i class="bi bi-{{ $ok ? 'check-circle-fill text-success' : 'x-circle-fill text-danger' }} mt-1"></i>
                        <div class="min-w-0"><div class="fw-bold">{{ $label }}</div>@if($detail)<div class="small text-muted text-break">{{ $detail }}</div>@endif</div>
                    </li>
                @endforeach
                <li class="list-group-item small text-muted" style="background:transparent">Certificats (cURL) : <span class="text-break">{{ $caInfo }}</span></li>
            </ul>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="ui-card rise"><div class="ui-card-head">2. Cet appareil <small>vérifié dans votre navigateur</small></div>
            <ul class="list-group list-group-flush" id="client-checks"><li class="list-group-item small text-muted" style="background:transparent">Analyse en cours…</li></ul>
        </div>
    </div>
</div>

<div class="ui-card mt-4 rise"><div class="ui-card-head">3. Essais</div><div class="ui-card-body">
    <div class="d-flex flex-wrap gap-2 mb-3">
        <button type="button" class="btn btn-soft" id="btn-local"><i class="bi bi-phone me-1"></i>Test local (téléphone seul)</button>
        <button type="button" class="btn btn-primary" id="btn-server"><i class="bi bi-send me-1"></i>Envoyer un vrai test</button>
        <button type="button" class="btn btn-ghost" id="btn-resub"><i class="bi bi-arrow-repeat me-1"></i>Me réabonner</button>
    </div>
    <div id="test-out" class="small"></div>
    <div class="small text-muted mt-3">
        <b>Test local</b> : affiche une notification sans passer par le serveur. S'il n'apparaît pas, les notifications sont coupées dans les réglages du téléphone (mode « Ne pas déranger », notifications du navigateur désactivées, économiseur de batterie).<br>
        <b>Vrai test</b> : le serveur envoie un message via Google / Apple / Mozilla ; le résultat s'affiche ici et la notification arrive dans quelques secondes. Fermez l'application avant de tester.
    </div>
</div></div>
@endsection

@push('scripts')
<script>
(function () {
    var SERVER_HASHES = @json($serverHash), SERVER_TIME = {{ $serverTime }}, KEY = @json($key);
    var list = document.getElementById('client-checks'), out = document.getElementById('test-out');
    function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function add(state, label, detail) {
        var icon = state === true ? 'check-circle-fill text-success' : (state === 'warn' ? 'exclamation-triangle-fill text-warning' : 'x-circle-fill text-danger');
        list.insertAdjacentHTML('beforeend', '<li class="list-group-item d-flex gap-2 align-items-start" style="background:transparent"><i class="bi bi-' + icon + ' mt-1"></i><div class="min-w-0"><div class="fw-bold">' + esc(label) + '</div>' + (detail ? '<div class="small text-muted text-break">' + esc(detail) + '</div>' : '') + '</div></li>');
    }
    function b64u(buf) { var s = ''; new Uint8Array(buf).forEach(function (b) { s += String.fromCharCode(b); }); return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); }
    function sha256hex(text) {
        return crypto.subtle.digest('SHA-256', new TextEncoder().encode(text)).then(function (d) { return Array.prototype.map.call(new Uint8Array(d), function (b) { return ('0' + b.toString(16)).slice(-2); }).join(''); });
    }
    var isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

    async function run() {
        list.innerHTML = '';
        add(window.isSecureContext, 'Connexion sécurisée (HTTPS)', window.isSecureContext ? location.origin : 'Ouvrez le site en https:// pour activer les notifications.');
        add('serviceWorker' in navigator, 'Service worker pris en charge', null);
        var hasPush = 'PushManager' in window && 'Notification' in window;
        add(hasPush ? true : false, 'Notifications push prises en charge', hasPush ? null : (isIOS && !standalone ? 'Sur iPhone : installez d\'abord l\'application (Partager > Sur l\'écran d\'accueil) puis ouvrez-la.' : 'Utilisez Chrome sur Android.'));
        if (isIOS) add(standalone ? true : 'warn', 'Application installée sur l\'écran d\'accueil', standalone ? null : 'Obligatoire sur iPhone (iOS 16.4 ou plus).');
        if (!hasPush) return;

        var perm = Notification.permission;
        add(perm === 'granted' ? true : (perm === 'denied' ? false : 'warn'), 'Autorisation du navigateur : ' + perm, perm === 'denied' ? 'Bloqué : autorisez les notifications pour ce site (cadenas près de l\'adresse, puis Paramètres du site).' : (perm === 'default' ? 'Pas encore demandée : cliquez sur « Activer les notifications » (page Notifications).' : null));
        add(!!document.querySelector('meta[name="push-key"]'), 'Clé de sécurité reçue du serveur', null);

        var reg = null;
        try { reg = await navigator.serviceWorker.getRegistration(); } catch (e) {}
        add(!!reg, 'Service worker enregistré', reg ? reg.scope : 'Rechargez la page. Si cela persiste, un autre site sur la même adresse a peut-être pris la place.');
        if (reg && reg.active) {
            try {
                var txt = await fetch(reg.active.scriptURL, { cache: 'no-store', headers: { 'ngrok-skip-browser-warning': '1' } }).then(function (r) { return r.text(); });
                var mine = txt.indexOf("addEventListener('push'") !== -1 && txt.indexOf('eshop-') !== -1;
                add(mine, 'Le service worker est bien celui d\'E-Shop SN', mine ? reg.active.scriptURL : 'Un AUTRE site (même adresse ngrok ?) utilise ce service worker. Utilisez une adresse différente par projet, ou effacez les données du site et réinstallez.');
            } catch (e) { add('warn', 'Lecture du service worker impossible', e.message); }
        }
        var sub = null;
        if (reg) { try { sub = await reg.pushManager.getSubscription(); } catch (e) {} }
        add(!!sub, 'Cet appareil est abonné aux notifications', sub ? new URL(sub.endpoint).host : 'Cliquez sur « Activer les notifications » (page Notifications) ou « Me réabonner » ci-dessous.');
        if (sub) {
            var h = await sha256hex(sub.endpoint);
            var saved = SERVER_HASHES.indexOf(h) !== -1;
            add(saved, 'Abonnement enregistré sur le serveur', saved ? null : 'L\'abonnement existe sur le téléphone mais pas sur le serveur (migration oubliée ou erreur) : cliquez sur « Me réabonner ».');
            if (sub.options && sub.options.applicationServerKey && KEY) {
                var same = b64u(sub.options.applicationServerKey) === KEY;
                add(same, 'Clé de sécurité identique téléphone / serveur', same ? null : 'La clé du serveur a changé : cliquez sur « Me réabonner ».');
            }
        }
        var diff = Math.abs(Date.now() / 1000 - SERVER_TIME);
        add(diff < 300 ? true : false, 'Heure du téléphone synchronisée avec le serveur', diff < 300 ? null : 'Écart de ' + Math.round(diff / 60) + ' min : l\'heure du PC serveur ou du téléphone est fausse, les notifications seront refusées. Réglez l\'heure automatique.');
    }

    function explain(r) {
        if (r.code >= 200 && r.code < 300) return ['ok', 'Accepté par ' + r.host + ' (code ' + r.code + ') : la notification doit arriver dans quelques secondes.'];
        if (r.code === 401 || r.code === 403) return ['bad', 'Clé de sécurité refusée (code ' + r.code + ') : cliquez sur « Me réabonner » et vérifiez l\'heure du PC serveur.'];
        if (r.code === 404 || r.code === 410) return ['bad', 'Abonnement expiré (code ' + r.code + ') : il a été supprimé. Cliquez sur « Me réabonner ».'];
        if (r.code === 400) return ['bad', 'Requête refusée (code 400) : réabonnez-vous. ' + (r.body || '')];
        if (r.code === 429) return ['bad', 'Trop de requêtes (code 429) : patientez une minute.'];
        if (r.code > 0) return ['bad', 'Réponse inattendue (code ' + r.code + '). ' + (r.body || '')];
        var e = r.error || '';
        if (/error 60|SSL certificate/i.test(e)) return ['bad', 'Certificats SSL introuvables sur le serveur (cURL 60). Dans php.ini, définissez curl.cainfo et openssl.cafile vers un fichier cacert.pem, puis redémarrez Laragon. Détail : ' + e];
        if (/error 28|timed out/i.test(e)) return ['bad', 'Délai dépassé : le serveur n\'arrive pas à joindre ' + r.host + ' (internet coupé ou pare-feu). Détail : ' + e];
        if (/resolve host|error 6/i.test(e)) return ['bad', 'Le serveur n\'a pas accès à Internet (DNS). Détail : ' + e];
        return ['bad', 'Échec d\'envoi : ' + e];
    }

    function show(html) { out.innerHTML = html; }

    document.getElementById('btn-local').addEventListener('click', async function () {
        try {
            var reg = await navigator.serviceWorker.ready;
            if (Notification.permission !== 'granted') { var p = await Notification.requestPermission(); if (p !== 'granted') { show('<div class="text-danger">Autorisation refusée : impossible d\'afficher une notification.</div>'); return; } }
            await reg.showNotification('🔔 Test local', { body: 'Votre téléphone sait afficher les notifications.', icon: '{{ asset('images/logo-icon-192.png') }}', tag: 'eshop-local-test' });
            show('<div class="text-success">Notification demandée. Si vous ne la voyez pas, elle est bloquée dans les réglages du téléphone (Ne pas déranger, notifications du navigateur, économie de batterie).</div>');
        } catch (e) { show('<div class="text-danger">Échec : ' + esc(e.message) + '</div>'); }
    });

    document.getElementById('btn-server').addEventListener('click', function () {
        var btn = this; btn.disabled = true; show('Envoi en cours…');
        fetch('{{ route('push.test') }}', { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="push-csrf"]') ? document.querySelector('meta[name="push-csrf"]').content : '{{ csrf_token() }}', 'ngrok-skip-browser-warning': '1' } })
            .then(function (r) { return r.json().then(function (j) { return { status: r.status, j: j }; }); })
            .then(function (res) {
                var j = res.j; if (j.message) { show('<div class="text-danger">' + esc(j.message) + '</div>'); return; }
                show(j.results.map(function (r) { var x = explain(r); return '<div class="mb-2 text-' + (x[0] === 'ok' ? 'success' : 'danger') + '"><i class="bi bi-' + (x[0] === 'ok' ? 'check-circle-fill' : 'x-circle-fill') + ' me-1"></i>' + esc(x[1]) + '</div>'; }).join(''));
            })
            .catch(function (e) { show('<div class="text-danger">Erreur : ' + esc(e.message) + '</div>'); })
            .finally(function () { btn.disabled = false; });
    });

    document.getElementById('btn-resub').addEventListener('click', async function () {
        var btn = this; btn.disabled = true; show('Réabonnement…');
        try {
            if (!window.EShopPush) throw new Error('script de notifications non chargé (rechargez la page).');
            await window.EShopPush.disable();
            await window.EShopPush.enable();
            show('<div class="text-success">Réabonné ✅</div>'); await run();
        } catch (e) { show('<div class="text-danger">' + esc(e.message === 'denied' ? 'Autorisation refusée par le navigateur.' : e.message) + '</div>'); }
        btn.disabled = false;
    });

    run();
})();
</script>
@endpush
