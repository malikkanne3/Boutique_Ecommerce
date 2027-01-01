@extends('layouts.auth')
@section('title', 'Mot de passe oublié')

@section('content')
    <div class="portal-icon"><i class="bi bi-key"></i></div>
    <h1 class="auth-title">Mot de passe oublié ?</h1>
    <p class="auth-sub">Entrez l'adresse e-mail de votre compte : nous vous envoyons un lien pour en choisir un nouveau. </p>

    @if(session('status'))
        <div class="auth-alert ok"><i class="bi bi-envelope-check-fill"></i><div>{{ session('status') }}</div></div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        @if($authRole)<input type="hidden" name="portal" value="{{ $authRole }}">@endif
        <div class="af mb-4">
            <label class="af-label" for="email">Adresse email</label>
            <div class="af-box">
                <i class="bi bi-envelope af-ico"></i>
                <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="vous@exemple.com" required autofocus>
            </div>
            @error('email')<div class="af-error"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@enderror
        </div>
        <button class="btn-auth"><i class="bi bi-send"></i>Envoyer le lien</button>
    </form>
    <p class="auth-links mb-0"><a href="{{ $authLogin }}"><i class="bi bi-arrow-left me-1"></i>Retour à la connexion</a></p>
@endsection
