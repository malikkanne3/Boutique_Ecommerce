@extends('layouts.auth')
@section('title', 'Nouveau mot de passe')

@section('content')
    <div class="portal-icon"><i class="bi bi-shield-lock"></i></div>
    <h1 class="auth-title">Nouveau mot de passe</h1>
    <p class="auth-sub">Choisissez un mot de passe d'au moins 8 caractères.</p>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="af">
            <label class="af-label" for="email">Adresse email</label>
            <div class="af-box"><i class="bi bi-envelope af-ico"></i>
                <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="username"></div>
            @error('email')<div class="af-error"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@enderror
        </div>
        <div class="af">
            <label class="af-label" for="password">Nouveau mot de passe</label>
            <div class="af-box has-toggle"><i class="bi bi-lock af-ico"></i>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autofocus autocomplete="new-password" data-strength data-caps>
                <button type="button" class="af-toggle" data-pw-toggle="password" data-no-loading aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button></div>
            <div class="caps-warn" data-caps-for="password"><i class="bi bi-capslock-fill"></i>Verr. Maj est activé</div>
            <div class="pw-meter" id="pw-meter" data-level="0"><i></i><i></i><i></i><i></i></div>
            <div class="pw-meta"><span>Force : <span class="pw-label" id="pw-label">—</span></span></div>
            <div class="pw-rules" id="pw-rules">
                <span data-rule="len"><i class="bi bi-circle"></i>8 caractères</span>
                <span data-rule="case"><i class="bi bi-circle"></i>Majuscule + minuscule</span>
                <span data-rule="num"><i class="bi bi-circle"></i>Un chiffre</span>
                <span data-rule="sym"><i class="bi bi-circle"></i>Un symbole</span>
            </div>
            @error('password')<div class="af-error"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@enderror
        </div>
        <div class="af mb-4">
            <label class="af-label" for="password2">Confirmation</label>
            <div class="af-box"><i class="bi bi-shield-lock af-ico"></i>
                <input id="password2" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password" data-match="password"></div>
            <div id="match-hint" class="match-hint"></div>
        </div>
        <button class="btn-auth"><i class="bi bi-check2-circle"></i>Enregistrer le mot de passe</button>
    </form>
@endsection
