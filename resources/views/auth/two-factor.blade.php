@extends('layouts.auth')
@section('title', 'Vérification de sécurité')

@section('content')
    <div class="portal-icon"><i class="bi bi-shield-lock-fill"></i></div>
    <h1 class="auth-title">Vérification en 2 étapes</h1>
    <p class="auth-sub">Un code à 6 chiffres vient d'être envoyé à <b>{{ $maskedEmail }}</b>. Saisissez-le pour finaliser votre connexion {{ ($authRole ?? 'admin') === 'vendeur' ? 'vendeur' : 'administrateur' }}.</p>

    @if(session('status'))<div class="auth-alert ok"><i class="bi bi-envelope-check-fill"></i><div>{{ session('status') }}</div></div>@endif

    <form method="POST" action="{{ route('two-factor.verify') }}" id="otp-form">
        @csrf
        <div class="af mb-3">
            <label class="af-label" for="code">Code de vérification</label>
            <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code" autofocus required
                   class="form-control otp-input @error('code') is-invalid @enderror" placeholder="••••••" aria-describedby="otp-help">
            @error('code')<div class="af-error"><i class="bi bi-exclamation-circle-fill"></i>{{ $message }}</div>@enderror
            <div class="af-hint" id="otp-help"><i class="bi bi-clock"></i>Le code est valable 10 minutes. Pensez à vérifier vos courriers indésirables.</div>
        </div>
        <button class="btn-auth"><i class="bi bi-unlock-fill"></i>Vérifier et me connecter</button>
    </form>

    <div class="otp-actions">
        <form method="POST" action="{{ route('two-factor.resend') }}" data-no-loading>@csrf
            <button class="btn-auth-alt" id="resend-btn" type="submit" disabled><i class="bi bi-arrow-repeat"></i><span id="resend-txt">Renvoyer le code</span></button>
        </form>
        <form method="POST" action="{{ route('two-factor.cancel') }}" data-no-loading>@csrf
            <button class="btn btn-link text-muted fw-bold" style="text-decoration:none" type="submit"><i class="bi bi-arrow-left me-1"></i>Retour à la connexion</button>
        </form>
    </div>
@endsection

@push('scripts')
<style>
    .otp-input { text-align: center; font-size: 1.9rem !important; font-weight: 800; letter-spacing: .55em; padding: .8rem .5rem .8rem 1.1rem !important; font-family: 'Courier New', monospace; border-radius: 16px !important; border: 1.5px solid var(--border, #e6ddfb); background: var(--surface-2, #faf8ff); color: var(--text, #1d1437); }
    .otp-input:focus { border-color: var(--accent, #7c3aed); box-shadow: 0 0 0 .25rem rgba(var(--accent-rgb, 124,58,237), .16); outline: 0; }
    .otp-actions { margin-top: 1rem; display: grid; gap: .4rem; text-align: center; }
    .btn-auth-alt:disabled { opacity: .55; cursor: not-allowed; }
</style>
<script>
(function () {
    var input = document.getElementById('code'), form = document.getElementById('otp-form');
    input.addEventListener('input', function () {
        input.value = input.value.replace(/\D/g, '').slice(0, 6);
        if (input.value.length === 6) { form.requestSubmit ? form.requestSubmit() : form.submit(); }
    });
    // Le renvoi est possible après 60 s
    var btn = document.getElementById('resend-btn'), txt = document.getElementById('resend-txt'), left = 60;
    (function tick() {
        if (left > 0) { txt.textContent = 'Renvoyer le code (' + left + ' s)'; left--; setTimeout(tick, 1000); }
        else { txt.textContent = 'Renvoyer le code'; btn.disabled = false; }
    })();
})();
</script>
@endpush
