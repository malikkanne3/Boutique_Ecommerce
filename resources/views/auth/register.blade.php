@extends('layouts.auth')
@section('title', 'Inscription')

@section('content')
    <script type="application/json" id="auth-sides">{!! json_encode(['client' => \App\Support\AuthTheme::meta('client'), 'vendeur' => \App\Support\AuthTheme::meta('vendeur')], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    <div class="auth-tabs" role="tablist">
        <a href="{{ route('login') }}">Connexion</a>
        <a href="{{ route('register') }}" class="on" aria-current="page">Inscription</a>
    </div>

    <h1 class="auth-title">Créer mon compte</h1>
    <p class="auth-sub">Rejoignez E-Shop SN en moins d'une minute.</p>

    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
        @csrf
        @php $type = old('account_type', request('type', 'client')); @endphp

        <div class="af-label mb-2" style="font-weight:700;font-size:.8rem">Je souhaite…</div>
        <div class="type-grid">
            <div class="type-card"><input type="radio" name="account_type" id="t-client" value="client" @checked($type === 'client')><label for="t-client"><span class="t-ico"><i class="bi bi-bag-heart"></i></span>Acheter<small>Compte client, actif tout de suite</small></label></div>
            <div class="type-card"><input type="radio" name="account_type" id="t-vendeur" value="vendeur" @checked($type === 'vendeur')><label for="t-vendeur"><span class="t-ico"><i class="bi bi-shop"></i></span>Vendre<small>Compte vendeur, validé par l'équipe</small></label></div>
        </div>

        <div id="shop-field" class="shop-reveal {{ $type === 'vendeur' ? 'open' : '' }}">
            <div>
                <div class="af">
                    <label class="af-label" for="shop_name">Nom de votre boutique</label>
                    <div class="af-box">
                        <i class="bi bi-shop-window af-ico"></i>
                        <input id="shop_name" type="text" name="shop_name" value="{{ old('shop_name') }}" class="form-control @error('shop_name') is-invalid @enderror" placeholder="Ex : Boutique Teranga">
                    </div>
                    @error('shop_name')<div class="af-error"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@else
                    <div class="af-hint"><i class="bi bi-info-circle"></i>Votre boutique sera examinée par l'administration. Vous recevrez votre lien de connexion par e-mail une fois validée.</div>@enderror
                </div>
            </div>
        </div>

        <label class="avatar-up" for="photo">
            <span class="au-pic" id="au-pic"><i class="bi bi-camera"></i></span>
            <span><b id="au-name">Ajouter une photo</b><small><span id="photo-label">Photo de profil</span> · facultatif</small></span>
            <input type="file" id="photo" name="photo" accept="image/*" data-avatar-input>
        </label>
        @error('photo')<div class="af-error mb-2"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@enderror

        <div class="af">
            <label class="af-label" for="name">Nom complet</label>
            <div class="af-box">
                <i class="bi bi-person af-ico"></i>
                <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Prénom et nom" required autocomplete="name">
            </div>
            @error('name')<div class="af-error"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@enderror
        </div>

        <div class="af">
            <label class="af-label" for="reg-email">Adresse email</label>
            <div class="af-box">
                <i class="bi bi-envelope af-ico"></i>
                <input id="reg-email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="vous@exemple.com" required autocomplete="username">
            </div>
            @error('email')<div class="af-error"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@enderror
        </div>

        <div class="af">
            <label class="af-label" for="phone">Téléphone <small>facultatif</small></label>
            <div class="af-box">
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="77 123 45 67" autocomplete="tel-national">
            </div>
            @error('phone')<div class="af-error"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@enderror
        </div>

        <div class="af">
            <label class="af-label" for="reg-password">Mot de passe</label>
            <div class="af-box has-toggle">
                <i class="bi bi-lock af-ico"></i>
                <input id="reg-password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Choisissez un mot de passe" required autocomplete="new-password" data-strength data-caps>
                <button type="button" class="af-toggle" data-pw-toggle="reg-password" data-no-loading aria-label="Afficher le mot de passe"><i class="bi bi-eye"></i></button>
            </div>
            <div class="caps-warn" data-caps-for="reg-password"><i class="bi bi-capslock-fill"></i>Verr. Maj est activé</div>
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
            <label class="af-label" for="reg-password2">Confirmation du mot de passe</label>
            <div class="af-box">
                <i class="bi bi-shield-lock af-ico"></i>
                <input id="reg-password2" type="password" name="password_confirmation" class="form-control" placeholder="Retapez le mot de passe" required autocomplete="new-password" data-match="reg-password">
            </div>
            <div id="match-hint" class="match-hint"></div>
        </div>

        <button class="btn-auth" id="register-cta"><span>Créer mon compte</span> <i class="bi bi-arrow-right"></i></button>
    </form>

    <p class="auth-links mb-0">Déjà inscrit ? <a href="{{ route('login') }}">Se connecter</a></p>
    <div class="reassure"><span><i class="bi bi-shield-check"></i>Données protégées</span><span><i class="bi bi-lightning-charge"></i>Inscription en 1 minute</span></div>
@endsection
