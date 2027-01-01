@extends('layouts.dashboard')
@php
    $editing = $product->exists;
    $variantRows = old('variants', $product->exists ? $product->variants->map(fn ($v) => ['size' => $v->size, 'color' => $v->color, 'is_available' => $v->is_available ? 1 : 0])->values()->all() : []);
    $dt = fn ($d) => $d ? $d->format('Y-m-d\TH:i') : '';
@endphp
@section('title', $editing ? 'Modifier le produit' : 'Nouveau produit')

@section('content')
<x-page-head :title="$editing ? 'Modifier « '.$product->name.' »' : 'Nouveau produit'" subtitle="Ces informations sont visibles par vos clients.">
    <x-slot:actions><a href="{{ route($prefix.'.products.index') }}" class="btn btn-ghost"><i class="bi bi-arrow-left me-1"></i>Retour</a>
        @if(! $editing && $prefix === 'vendeur')<a href="{{ route('vendeur.import.index') }}" class="btn btn-soft"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Importer (Excel / CSV)</a>@endif</x-slot:actions>
</x-page-head>

@if($editing && $product->is_blocked)
    <div class="alert alert-danger d-flex gap-2 align-items-start rise"><i class="bi bi-slash-circle fs-5"></i><div><b>Ce produit a été bloqué par l'administration.</b> Il n'est plus visible dans la boutique et vous ne pouvez pas le republier.@if($product->blocked_reason)<br>Motif : {{ $product->blocked_reason }}@endif<br><small>Contactez l'administration pour demander son déblocage.</small></div></div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route($prefix.'.products.update', $product) : route($prefix.'.products.store') }}" class="row g-4">
    @csrf
    @if($editing) @method('PUT') @endif

    <div class="col-lg-8">
        {{-- Informations --}}
        <div class="ui-card mb-4 rise"><div class="ui-card-head">Informations générales</div>
        <div class="ui-card-body row g-3">
            <div class="col-12"><label class="form-label">Nom du produit</label>
                <input type="text" name="name" value="{{ old('name', $product->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-8"><label class="form-label">Catégorie</label>
                <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                    <option value="">Choisir…</option>
                    @foreach($categories as $c)<option value="{{ $c->id }}" @selected((int) old('category_id', $product->category_id) === $c->id)>{{ $c->name }}</option>@endforeach
                </select>@error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label">Prix (FCFA)</label>
                <input type="number" step="1" min="0" name="price" value="{{ old('price', $product->exists ? (int) $product->price : '') }}" class="form-control @error('price') is-invalid @enderror" required>
                @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-12"><label class="form-label">Description</label>
                <textarea name="description" rows="5" class="form-control" placeholder="Matière, dimensions, garantie, entretien…">{{ old('description', $product->description) }}</textarea></div>
        </div></div>

        {{-- Photos --}}
        <div class="ui-card mb-4 rise"><div class="ui-card-head">Photos <small>jusqu'à 6 · la première est la photo principale</small></div>
        <div class="ui-card-body">
            @if($editing && $product->images->isNotEmpty())
                <div class="photo-grid mb-3">
                    @foreach($product->images as $img)
                        <div class="ph"><img src="{{ $img->url }}" alt=""><label><input type="checkbox" name="remove_images[]" value="{{ $img->id }}" class="form-check-input me-1">Supprimer</label></div>
                    @endforeach
                </div>
            @elseif($editing && $product->image)
                <div class="photo-grid mb-3"><div class="ph"><img src="{{ $product->thumb_url }}" alt=""></div></div>
            @endif
            <input type="file" name="images[]" accept="image/*" multiple class="form-control @error('images.*') is-invalid @enderror">
            @error('images')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            @error('images.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            <small class="text-muted d-block mt-1">JPG / PNG, 3 Mo maximum par photo.</small>
            <label class="form-label mt-3">…ou lien d'image <small class="text-muted">(si aucune photo envoyée)</small></label>
            <input type="url" name="image_url" value="{{ old('image_url') }}" class="form-control @error('image_url') is-invalid @enderror" placeholder="https://…">
            @error('image_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div></div>

        {{-- Variantes : chaque combinaison est disponible ou en rupture (pas de quantité) --}}
        <div class="ui-card mb-4 rise"><div class="ui-card-head">Tailles &amp; couleurs <small>facultatif — idéal pour les vêtements et chaussures</small></div>
        <div class="ui-card-body">
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-5"><label class="form-label">Tailles <small class="text-muted">(séparées par des virgules)</small></label>
                    <input type="text" id="sizes-input" class="form-control" placeholder="S, M, L, XL"></div>
                <div class="col-12 col-md-5"><label class="form-label">Couleurs <small class="text-muted">(séparées par des virgules)</small></label>
                    <input type="text" id="colors-input" class="form-control" placeholder="Noir, Blanc, Rouge"></div>
                <div class="col-12 col-md-2 d-flex align-items-end"><button type="button" class="btn btn-soft w-100" id="gen-btn" data-no-loading><i class="bi bi-magic me-1"></i>Générer</button></div>
            </div>
            <div id="variants-empty" class="text-muted small"><i class="bi bi-info-circle me-1"></i>Sans variantes, le produit est simplement « disponible » ou « en rupture » (interrupteur à droite). Avec des variantes, marquez chaque combinaison comme disponible ou en rupture.</div>
            <div class="table-responsive"><table class="table table-ui" id="variants-table" style="display:none">
                <thead><tr><th>Taille</th><th>Couleur</th><th style="min-width:150px">Disponibilité</th><th></th></tr></thead>
                <tbody id="variants-body"></tbody>
            </table></div>
        </div></div>

        {{-- Tarifs --}}
        <div class="ui-card rise"><div class="ui-card-head">Promotions &amp; tarifs dégressifs</div>
        <div class="ui-card-body row g-3">
            <div class="col-12"><b class="small text-muted text-uppercase">Réduction sur une période</b></div>
            <div class="col-md-4"><label class="form-label">Réduction (%)</label>
                <input type="number" min="1" max="90" name="discount_percent" value="{{ old('discount_percent', $product->discount_percent) }}" class="form-control @error('discount_percent') is-invalid @enderror" placeholder="Ex : 20">
                @error('discount_percent')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label">Début</label>
                <input type="datetime-local" name="discount_starts_at" value="{{ old('discount_starts_at', $dt($product->discount_starts_at)) }}" class="form-control"></div>
            <div class="col-md-4"><label class="form-label">Fin</label>
                <input type="datetime-local" name="discount_ends_at" value="{{ old('discount_ends_at', $dt($product->discount_ends_at)) }}" class="form-control @error('discount_ends_at') is-invalid @enderror">
                @error('discount_ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-12"><small class="text-muted">Laissez la réduction vide pour ne pas en appliquer. Sans dates, elle s'applique tout de suite et sans limite.</small></div>
            <div class="col-12 mt-3"><b class="small text-muted text-uppercase">Tarif dégressif</b></div>
            <div class="col-md-4"><label class="form-label">À partir de (unités)</label>
                <input type="number" min="2" name="bulk_min_qty" value="{{ old('bulk_min_qty', $product->bulk_min_qty) }}" class="form-control @error('bulk_min_qty') is-invalid @enderror" placeholder="Ex : 5">
                @error('bulk_min_qty')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-4"><label class="form-label">Réduction supplémentaire (%)</label>
                <input type="number" min="1" max="90" name="bulk_percent" value="{{ old('bulk_percent', $product->bulk_percent) }}" class="form-control @error('bulk_percent') is-invalid @enderror" placeholder="Ex : 10">
                @error('bulk_percent')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        </div></div>
    </div>

    <div class="col-lg-4">
        <div class="ui-card mb-4 rise"><div class="ui-card-head">Publication</div>
        <div class="ui-card-body">
            @php $blocked = $editing && $product->is_blocked; @endphp
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" @checked(old('is_active', $product->is_active)) @disabled($blocked)>
                <label class="form-check-label fw-bold" for="is_active">Visible dans la boutique</label>
                @if($blocked)<div class="small text-danger">Bloqué par l'administration.</div>@endif
            </div>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" name="is_available" value="1" id="is_available" @checked(old('is_available', $product->is_available))>
                <label class="form-check-label fw-bold" for="is_available">Disponible à la vente</label>
                <div class="small text-muted">Décochez pour afficher « en rupture ».</div>
            </div>
            @php $limited = old('limit_stock', $product->stock_qty !== null ? '1' : null); @endphp
            <div class="stock-box">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" name="limit_stock" value="1" id="limit_stock" @checked($limited)>
                    <label class="form-check-label fw-bold" for="limit_stock">Limiter la quantité</label>
                    <div class="small text-muted">Facultatif. Le produit passe en rupture quand il n'en reste plus.</div>
                </div>
                <div id="stock-field" class="{{ $limited ? '' : 'd-none' }}">
                    <label class="form-label small fw-bold mb-1" for="stock_qty">Quantité disponible</label>
                    <input type="number" min="0" max="100000" step="1" inputmode="numeric" name="stock_qty" id="stock_qty" value="{{ old('stock_qty', $product->stock_qty) }}" class="form-control @error('stock_qty') is-invalid @enderror" placeholder="Ex : 25">
                    @error('stock_qty')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <script>
                (function () {
                    var cb = document.getElementById('limit_stock'), box = document.getElementById('stock-field'), qty = document.getElementById('stock_qty');
                    cb.addEventListener('change', function () { box.classList.toggle('d-none', !cb.checked); if (cb.checked && qty.value === '') { qty.value = 10; } });
                })();
            </script>
            <button class="btn btn-primary btn-lg w-100 mt-4"><i class="bi bi-check2-circle me-1"></i>{{ $editing ? 'Enregistrer' : 'Publier le produit' }}</button>
        </div></div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    var rows = @json($variantRows);
    var body = document.getElementById('variants-body'), table = document.getElementById('variants-table'), empty = document.getElementById('variants-empty');

    function esc(v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;'); }

    function render() {
        body.innerHTML = '';
        rows.forEach(function (r, i) {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td><input class="form-control form-control-sm" name="variants[' + i + '][size]" value="' + esc(r.size) + '" placeholder="—"></td>'
                + '<td><input class="form-control form-control-sm" name="variants[' + i + '][color]" value="' + esc(r.color) + '" placeholder="—"></td>'
                + '<td><select class="form-select form-select-sm" name="variants[' + i + '][is_available]"><option value="1"' + (String(r.is_available) === '0' ? '' : ' selected') + '>Disponible</option><option value="0"' + (String(r.is_available) === '0' ? ' selected' : '') + '>En rupture</option></select></td>'
                + '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-i="' + i + '" data-no-loading><i class="bi bi-x-lg"></i></button></td>';
            body.appendChild(tr);
        });
        var has = rows.length > 0;
        table.style.display = has ? '' : 'none';
        empty.style.display = has ? 'none' : '';
    }

    function split(v) { return v.split(',').map(function (x) { return x.trim(); }).filter(Boolean); }

    document.getElementById('gen-btn').addEventListener('click', function () {
        var sizes = split(document.getElementById('sizes-input').value), colors = split(document.getElementById('colors-input').value);
        if (!sizes.length && !colors.length) { return; }
        var combos = [];
        (sizes.length ? sizes : [null]).forEach(function (s) { (colors.length ? colors : [null]).forEach(function (c) { combos.push({ size: s, color: c }); }); });
        combos.forEach(function (cb) {
            var exists = rows.some(function (r) { return (r.size || '').toLowerCase() === (cb.size || '').toLowerCase() && (r.color || '').toLowerCase() === (cb.color || '').toLowerCase(); });
            if (!exists) { rows.push({ size: cb.size, color: cb.color, is_available: 1 }); }
        });
        render();
    });
    body.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-i]'); if (!b) return;
        // conserve les valeurs saisies avant de supprimer une ligne
        rows = Array.prototype.map.call(body.querySelectorAll('tr'), function (tr) { var i = tr.querySelectorAll('input'), sel = tr.querySelector('select'); return { size: i[0].value, color: i[1].value, is_available: sel ? sel.value : 1 }; });
        rows.splice(parseInt(b.getAttribute('data-i'), 10), 1);
        render();
    });
    render();
})();
</script>
@endpush
