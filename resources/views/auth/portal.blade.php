<!DOCTYPE html>
<html lang="fr" @if($role === 'admin') data-bs-theme="dark" @endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $meta['title'] }} — E-Shop SN</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/dashboard.css') }}?v={{ @filemtime(public_path('css/dashboard.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/auth.css') }}?v={{ @filemtime(public_path('css/auth.css')) }}" rel="stylesheet">
    @include('partials.pwa-head', ['pwaRole' => $role])
</head>
<body class="dash theme-{{ $role }}">
@include('partials.flash')

<div class="auth-wrap">
    @include('partials.auth-side', ['meta' => $meta])

    <main class="auth-main">
        <div class="auth-mobile-head"><img src="{{ asset('images/logo-white.svg') }}" alt="E-Shop SN"><p>{{ $meta['title'] }}</p></div>
        <div class="auth-top">
            <a href="{{ route('home') }}" class="auth-back"><i class="bi bi-arrow-left"></i>Retour à la boutique</a>
            <span class="secure d-none d-sm-inline-flex"><i class="bi bi-shield-lock-fill"></i>Accès sécurisé</span>
        </div>

        <div class="auth-box rise">
            <div class="portal-icon"><i class="bi bi-{{ $meta['icon'] }}"></i></div>
            <h1 class="auth-title">Connexion {{ strtolower($label) }}</h1>
            <p class="auth-sub">Accès réservé aux comptes <b>{{ strtolower($label) }}</b>. Entrez vos identifiants pour continuer.</p>

            @if(session('status'))<div class="auth-alert ok"><i class="bi bi-check-circle-fill"></i><div>{{ session('status') }}</div></div>@endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <input type="hidden" name="portal" value="{{ $role }}">

                <div class="af">
                    <label class="af-label" for="email">Adresse email</label>
                    <div class="af-box">
                        <i class="bi bi-envelope af-ico"></i>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="vous@exemple.com" required autofocus autocomplete="username">
                    </div>
                    @error('email')<div class="af-error"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@enderror
                </div>

                <div class="af">
                    <label class="af-label" for="password">Mot de passe</label>
                    <div class="af-box has-toggle">
                        <i class="bi bi-lock af-ico"></i>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Votre mot de passe" required autocomplete="current-password" data-caps>
                        <button type="button" class="af-toggle" data-pw-toggle="password" data-no-loading aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
                    </div>
                    <div class="caps-warn" data-caps-for="password"><i class="bi bi-capslock-fill"></i>Verr. Maj est activé</div>
                    @error('password')<div class="af-error"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@enderror
                </div>

                <div class="auth-opts">
@if($role !== 'admin')
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Rester connecté</label></div>
@else<span></span>@endif
                    @if(Route::has('password.request'))<a href="{{ route('password.request', ['portal' => $role]) }}">Mot de passe oublié ?</a>@endif
                </div>

                <button class="btn-auth">Se connecter <i class="bi bi-arrow-right"></i></button>
            </form>

            @if($meta['note'])
                <div class="auth-note"><i class="bi bi-info-circle-fill"></i><div>{{ $meta['note'] }}</div></div>
            @endif
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/ui.js') }}?v={{ @filemtime(public_path('js/ui.js')) }}"></script>
<script src="{{ asset('js/auth.js') }}?v={{ @filemtime(public_path('js/auth.js')) }}"></script>
</body>
</html>
