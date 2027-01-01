@extends('layouts.dashboard')
@section('title', 'Codes promo')
@section('content')
<x-page-head title="Mes codes promo" subtitle="Récompensez vos clients : la réduction s’applique uniquement à vos articles." />
<div class="cp-stats">
    <div class="ui-card"><i class="bi bi-ticket-perforated"></i><b>{{ $coupons->count() }}</b><span>codes créés</span></div>
    <div class="ui-card"><i class="bi bi-lightning-charge"></i><b>{{ $coupons->where('is_active', true)->count() }}</b><span>actifs</span></div>
    <div class="ui-card"><i class="bi bi-people"></i><b>{{ $coupons->sum('uses') }}</b><span>utilisations</span></div>
</div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="cp-grid">
    <form method="POST" action="{{ route('vendeur.coupons.store') }}" class="ui-card p-4 row g-3 mx-0" id="cp-form">
        @csrf
        <h5 class="fw-bold mb-0"><i class="bi bi-plus-circle me-1"></i> Créer un code</h5>
        <label class="col-12 small">Code<input name="code" class="form-control text-uppercase" value="{{ old('code') }}" required maxlength="40" placeholder="Ex. BIENVENUE10"></label>
        <label class="col-6 small">Type<select name="type" class="form-select"><option value="percent">Pourcentage (%)</option><option value="fixed" @selected(old('type') === 'fixed')>Montant (FCFA)</option></select></label>
        <label class="col-6 small">Valeur<input type="number" name="value" class="form-control" value="{{ old('value', 10) }}" min="1" required></label>
        <label class="col-6 small">Achat minimum (FCFA)<input type="number" name="min_order" class="form-control" value="{{ old('min_order') }}" min="0" placeholder="Aucun"></label>
        <label class="col-6 small">Valable jusqu’au<input type="date" name="ends_at" class="form-control" value="{{ old('ends_at') }}"></label>
        <label class="col-6 small">Utilisations au total<input type="number" name="max_uses" class="form-control" value="{{ old('max_uses') }}" min="1" placeholder="Illimité"></label>
        <label class="col-6 small">Par client<input type="number" name="per_user" class="form-control" value="{{ old('per_user', 1) }}" min="1" required></label>
        <div class="col-12"><button class="btn btn-primary w-100 py-2">Créer le code</button></div>
    </form>
    <aside>
        <p class="small fw-bold mb-2">Aperçu pour votre client</p>
        <div class="cp-ticket" aria-live="polite">
            <div class="cp-value" id="cp-v">-10%</div>
            <div><b id="cp-c">VOTRECODE</b><small id="cp-m">Sans minimum d’achat</small><small id="cp-d">Sans date de fin</small></div>
        </div>
    </aside>
</div>
<h5 class="fw-bold mt-4 mb-3">Vos codes</h5>
<div class="cp-list">
    @forelse($coupons as $c)
        <div class="cp-ticket {{ $c->is_active ? '' : 'off' }}">
            <div class="cp-value">{{ $c->label }}</div>
            <div>
                <b>{{ $c->code }}</b>
                <small>{{ $c->uses }} utilisation(s) · {{ $c->is_active ? 'Actif' : 'Désactivé' }}</small>
                @if($c->ends_at)<small>Jusqu’au {{ $c->ends_at->format('d/m/Y') }}</small>@endif
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <button type="button" class="btn btn-sm btn-light" data-copy="{{ $c->code }}"><i class="bi bi-copy"></i> Copier</button>
                    <form method="POST" action="{{ route('vendeur.coupons.toggle', $c->id) }}">@csrf<button class="btn btn-sm btn-light">{{ $c->is_active ? 'Désactiver' : 'Activer' }}</button></form>
                    <form method="POST" action="{{ route('vendeur.coupons.destroy', $c->id) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger">Supprimer</button></form>
                </div>
            </div>
        </div>
    @empty
        <div class="ui-card p-4 text-center"><i class="bi bi-ticket-perforated fs-1"></i><p class="mb-0 mt-2">Aucun code pour l’instant. Créez le premier : il apparaîtra ici.</p></div>
    @endforelse
</div>
<style>
.cp-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.8rem;margin-bottom:1rem}
.cp-stats>div{display:flex;flex-direction:column;align-items:center;padding:1rem .5rem;text-align:center}
.cp-stats i{font-size:1.4rem;color:var(--accent)}.cp-stats b{font-size:1.7rem}.cp-stats span{font-size:.8rem;color:var(--muted)}
.cp-grid{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:1rem;align-items:start}
.cp-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,340px),1fr));gap:1rem}
.cp-ticket{display:grid;grid-template-columns:120px minmax(0,1fr);border-radius:20px;overflow:hidden;background:var(--surface);border:1px solid var(--border);box-shadow:0 12px 28px rgba(var(--accent-rgb),.14)}
.cp-ticket>div:last-child{padding:1rem 1.1rem;display:flex;flex-direction:column;justify-content:center;border-left:3px dashed var(--border);overflow-wrap:anywhere}
.cp-ticket b{font-size:1.15rem;letter-spacing:.06em}.cp-ticket small{color:var(--muted)}
.cp-value{display:grid;place-items:center;padding:.6rem;text-align:center;font-weight:800;font-size:1.35rem;color:#fff;background:linear-gradient(135deg,var(--accent),var(--accent-2))}
.cp-ticket.off{opacity:.6}.cp-ticket.off .cp-value{background:#64748b}
@media(max-width:900px){.cp-grid{grid-template-columns:minmax(0,1fr)}.cp-ticket{grid-template-columns:96px minmax(0,1fr)}}
</style>
<script>
(() => {
    const f = document.getElementById('cp-form'), $ = id => document.getElementById(id), fr = n => Number(n).toLocaleString('fr-FR');
    const draw = () => {
        const v = f.value.value || 0;
        $('cp-v').textContent = f.type.value === 'percent' ? `-${v}%` : `-${fr(v)} F`;
        $('cp-c').textContent = f.code.value.trim().toUpperCase() || 'VOTRECODE';
        $('cp-m').textContent = f.min_order.value > 0 ? `Dès ${fr(f.min_order.value)} FCFA d’achat` : 'Sans minimum d’achat';
        $('cp-d').textContent = f.ends_at.value ? 'Jusqu’au ' + f.ends_at.value.split('-').reverse().join('/') : 'Sans date de fin';
    };
    f.addEventListener('input', draw); f.addEventListener('change', draw); draw();
    document.querySelectorAll('[data-copy]').forEach(b => b.onclick = () => {
        const t = document.createElement('textarea'); t.value = b.dataset.copy; document.body.append(t); t.select(); document.execCommand('copy'); t.remove(); b.textContent = 'Copié';
    });
})();
</script>
@endsection
