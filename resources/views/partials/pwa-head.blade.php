{{-- PWA : application installable (manifeste, couleur de la barre, service worker, invitation à installer) --}}
@php
    // Espace de l'application installée : fourni, sinon déduit de la page (tableau de bord / connexion) ou du compte connecté
    $__pwaRole = $pwaRole ?? $theme ?? $authRole ?? $role ?? (auth()->check() ? auth()->user()->role : null);
    $__pwaRole = in_array($__pwaRole, ['admin', 'vendeur', 'livreur'], true) ? $__pwaRole : 'client';
    $__pwaApp  = ['client' => 'E-Shop SN', 'vendeur' => 'E-Shop Vendeur', 'livreur' => 'E-Shop Livreur', 'admin' => 'E-Shop Admin'][$__pwaRole];
    $__pwaThemeColor = ['client' => '#7c3aed', 'vendeur' => '#0369a1', 'livreur' => '#e8431f', 'admin' => '#4f46e5'][$__pwaRole];
@endphp
{{-- crossorigin="use-credentials" : le navigateur envoie ses cookies en lisant le manifeste. Indispensable derrière ngrok (version gratuite) :
     sans cela, la page d'avertissement de ngrok est renvoyée à la place du manifeste et l'installation est refusée. --}}
<link rel="manifest" href="{{ \App\Support\Pwa::rel(route('pwa.manifest', $__pwaRole === 'client' ? [] : ['r' => $__pwaRole])) }}" crossorigin="use-credentials">
<link rel="apple-touch-icon" href="{{ \App\Support\Pwa::asset('images/pwa/' . $__pwaRole . '-apple-touch.png') }}">
<meta name="pwa-icon" content="{{ \App\Support\Pwa::asset('images/pwa/' . $__pwaRole . '-192.png') }}">
<meta name="pwa-role" content="{{ $__pwaRole }}">
<meta name="pwa-app" content="{{ ['client' => 'E-Shop SN', 'vendeur' => 'E-Shop SN Vendeur', 'livreur' => 'E-Shop SN Livreur', 'admin' => 'E-Shop SN Admin'][$__pwaRole] }}">
@if(session()->pull('pwa_offer'))<meta name="pwa-offer" content="1">@endif
@auth<meta name="presence-url" content="{{ route('presence.ping') }}">@endauth
<meta name="theme-color" content="{{ $pwaTheme ?? $__pwaThemeColor }}">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ $__pwaApp }}">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="pwa-sw" content="{{ \App\Support\Pwa::asset('sw.js') }}">
@auth
    @php $pushKey = \App\Support\WebPush::publicKey(); @endphp
    @if($pushKey)
        <meta name="push-key" content="{{ $pushKey }}">
        <meta name="push-csrf" content="{{ csrf_token() }}">
        <meta name="push-user" content="{{ auth()->id() }}">
        <meta name="push-pref" content="{{ \Illuminate\Support\Facades\Schema::hasColumn('users', 'push_pref') ? auth()->user()->push_pref : '' }}">
    @else
        <meta name="push-error" content="Le serveur n'a pas pu créer sa clé de sécurité.">
    @endif
@endauth
<script src="{{ asset('js/pwa.js') }}?v={{ @filemtime(public_path('js/pwa.js')) }}" defer></script>
