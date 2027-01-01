@php
    $dt = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
    $type = old('type', $coupon->type ?: 'percent');
@endphp
<div class="row justify-content-center"><div class="col-lg-7 col-xl-6">
<form method="POST" action="{{ $action }}" class="ui-card rise">
    @csrf @if($method !== 'POST') @method($method) @endif
    <div class="ui-card-body">
        <div class="mb-3"><label class="form-label fw-bold" for="c-code">Code</label>
            <input id="c-code" type="text" name="code" value="{{ old('code', $coupon->code) }}" maxlength="40" class="form-control text-uppercase fw-bold @error('code') is-invalid @enderror" placeholder="TABASKI26" style="letter-spacing:.06em" required>
            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">Lettres, chiffres, tirets. Le client peut l'écrire en minuscules.</div></div>
        <div class="mb-3"><label class="form-label fw-bold" for="c-desc">Description <small class="text-muted fw-normal">(interne, facultatif)</small></label>
            <input id="c-desc" type="text" name="description" value="{{ old('description', $coupon->description) }}" maxlength="160" class="form-control" placeholder="Promo Tabaski 2026"></div>
        <div class="row g-2 mb-3">
            <div class="col-sm-6"><label class="form-label fw-bold" for="c-type">Type de réduction</label>
                <select id="c-type" name="type" class="form-select"><option value="percent" @selected($type === 'percent')>Pourcentage (%)</option><option value="fixed" @selected($type === 'fixed')>Montant fixe (FCFA)</option></select></div>
            <div class="col-sm-6"><label class="form-label fw-bold" for="c-value">Valeur <span id="c-unit" class="text-muted fw-normal">{{ $type === 'percent' ? '(%)' : '(FCFA)' }}</span></label>
                <input id="c-value" type="number" name="value" min="1" value="{{ old('value', $coupon->value) }}" class="form-control @error('value') is-invalid @enderror" required>
                @error('value')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        </div>
        <div class="row g-2 mb-3">
            <div class="col-sm-4"><label class="form-label fw-bold" for="c-min">Panier minimum</label><input id="c-min" type="number" name="min_order" min="0" value="{{ old('min_order', $coupon->min_order) }}" class="form-control" placeholder="0"><div class="form-text">FCFA d'articles</div></div>
            <div class="col-sm-4"><label class="form-label fw-bold" for="c-uses">Utilisations max.</label><input id="c-uses" type="number" name="max_uses" min="1" value="{{ old('max_uses', $coupon->max_uses) }}" class="form-control" placeholder="Illimité"><div class="form-text">au total</div></div>
            <div class="col-sm-4"><label class="form-label fw-bold" for="c-per">Par client</label><input id="c-per" type="number" name="per_user" min="0" value="{{ old('per_user', $coupon->per_user ?? 1) }}" class="form-control"><div class="form-text">0 = illimité</div></div>
        </div>
        <div class="row g-2 mb-3">
            <div class="col-sm-6"><label class="form-label fw-bold" for="c-start">Début <small class="text-muted fw-normal">(facultatif)</small></label><input id="c-start" type="datetime-local" name="starts_at" value="{{ old('starts_at', $dt($coupon->starts_at)) }}" class="form-control"></div>
            <div class="col-sm-6"><label class="form-label fw-bold" for="c-end">Fin <small class="text-muted fw-normal">(facultatif)</small></label><input id="c-end" type="datetime-local" name="ends_at" value="{{ old('ends_at', $dt($coupon->ends_at)) }}" class="form-control @error('ends_at') is-invalid @enderror">@error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        </div>
        <div class="form-check form-switch mb-4"><input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="c-active" @checked(old('is_active', $coupon->is_active ?? true))><label class="form-check-label fw-bold" for="c-active">Code actif</label></div>
        <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>La réduction s'applique au <b>montant des articles</b> (pas à la livraison) et est répartie entre les commandes des vendeurs. Elle réduit le montant payé : le vendeur reçoit le montant après réduction.</div>
        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-check2-circle me-1"></i>Enregistrer le code</button>
    </div>
</form>
</div></div>
@push('scripts')
<script>document.getElementById('c-type').addEventListener('change', function () { document.getElementById('c-unit').textContent = this.value === 'percent' ? '(%)' : '(FCFA)'; });</script>
@endpush
