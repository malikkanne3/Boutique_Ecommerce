<!DOCTYPE html>
@php
    // Page d'inscription avec « Vendre » sélectionné : thème vendeur dès le chargement
    $asVendeur = ! $authRole && request()->routeIs('register') && old('account_type', request('type')) === 'vendeur';
    if ($asVendeur) { $authMeta = \App\Support\AuthTheme::meta('vendeur'); }
@endphp
<html lang="fr" @if($authRole === 'admin') data-bs-theme="dark" @endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') — E-Shop SN</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset($authRole ? 'css/dashboard.css' : 'css/storefront.css') }}?v={{ @filemtime(public_path($authRole ? 'css/dashboard.css' : 'css/storefront.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/auth.css') }}?v={{ @filemtime(public_path('css/auth.css')) }}" rel="stylesheet">
    @include('partials.pwa-head', ['pwaTheme' => ['vendeur' => '#059669', 'livreur' => '#ea580c', 'admin' => '#1e1b4b'][$authRole] ?? '#7c3aed'])
    <link href="{{ asset('css/certification.css') }}?v={{ @filemtime(public_path('css/certification.css')) }}" rel="stylesheet">
</head>
<body class="{{ $authRole ? 'dash theme-' . $authRole : 'store' }}{{ $asVendeur ? ' as-vendeur' : '' }}">
@include('partials.flash')
<div class="auth-wrap">
    @include('partials.auth-side', ['meta' => $authMeta])

    <main class="auth-main">
        <div class="auth-mobile-head"><img src="{{ asset('images/logo-white.svg') }}" alt="E-Shop SN"><p>{{ $authMeta['mobile'] }}</p></div>
        <div class="auth-top">
            @unless($authRole) @include('partials.lang-picker') @endunless
            @if($authRole)<a href="{{ $authLogin }}" class="auth-back"><i class="bi bi-arrow-left"></i>Retour à la connexion</a>@else<a href="{{ route('home') }}" class="auth-back"><i class="bi bi-arrow-left"></i>Retour à la boutique</a>@endif
            <span class="secure d-none d-sm-inline-flex"><i class="bi bi-shield-lock-fill"></i>Connexion sécurisée</span>
        </div>
        <div class="auth-box rise">@yield('content')</div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/ui.js') }}?v={{ @filemtime(public_path('js/ui.js')) }}"></script>
<script src="{{ asset('js/phone.js') }}?v={{ @filemtime(public_path('js/phone.js')) }}"></script>
<script src="{{ asset('js/auth.js') }}?v={{ @filemtime(public_path('js/auth.js')) }}"></script>
@stack('scripts')
<script src="{{ asset('js/keep.js') }}?v={{ @filemtime(public_path('js/keep.js')) }}"></script>
@unless($authRole)<script src="{{ asset('js/lang.js') }}?v={{ @filemtime(public_path('js/lang.js')) }}"></script>@endunless
</body>
</html>
