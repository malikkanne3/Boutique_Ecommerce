@extends('layouts.auth')
@section('title', 'Connexion')

@section('content')
    <div class="auth-tabs" role="tablist">
        <a href="{{ route('login') }}" class="on" aria-current="page">Connexion</a>
        <a href="{{ route('register') }}">Inscription</a>
    </div>

    <h1 class="auth-title">Bon retour 👋</h1>
    <p class="auth-sub">Connectez-vous pour suivre vos commandes et retrouver vos favoris.</p>

    @if(session('status'))<div class="auth-alert ok"><i class="bi bi-check-circle-fill"></i><div>{{ session('status') }}</div></div>@endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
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
            <div class="form-check"><input class="form-check-input" type="checkbox" name="remember" id="remember"><label class="form-check-label" for="remember">Se souvenir de moi</label></div>
            @if(Route::has('password.request'))<a href="{{ route('password.request') }}">Mot de passe oublié ?</a>@endif
        </div>

        <button class="btn-auth">Se connecter <i class="bi bi-arrow-right"></i></button>
    </form>

    <div class="auth-divider">Nouveau sur E-Shop SN ?</div>
    <a href="{{ route('register') }}" class="btn-auth-alt"><i class="bi bi-person-plus"></i>Créer un compte gratuitement</a>
    <div class="reassure"><span><i class="bi bi-shield-check"></i>Données protégées</span><span><i class="bi bi-truck"></i>Livraison suivie</span><span><i class="bi bi-wallet2"></i>Wave · Orange Money</span></div>
@endsection
