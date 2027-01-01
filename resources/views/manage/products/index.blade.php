@extends('layouts.dashboard')
@section('title', $prefix === 'admin' ? 'Catalogue' : 'Mes produits')

@section('content')
@php $isAdmin = $prefix === 'admin'; @endphp
<x-page-head :title="$isAdmin ? 'Catalogue de la plateforme' : 'Mes produits'" :subtitle="$summary['total'].' produit(s) · '.$summary['active'].' visible(s) en boutique'">
    <x-slot:actions>@unless($isAdmin)<a href="{{ route('vendeur.import.index') }}" class="btn btn-soft"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Importer (Excel / CSV)</a>
    <a href="{{ route('vendeur.products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouveau produit</a>@endunless</x-slot:actions>
</x-page-head>

@if($isAdmin)
    <div class="alert alert-info d-flex gap-2 align-items-start rise"><i class="bi bi-info-circle fs-5"></i><div>Vous modérez le catalogue. <b>Vous pouvez bloquer ou supprimer un produit, mais pas le modifier</b> : les fiches produits, les photos et la disponibilité sont gérées par chaque vendeur. Un produit bloqué disparaît de la boutique et son vendeur ne peut pas le republier.</div></div>
@endif

<div class="chips mb-3">
    <a href="{{ route($prefix.'.products.index') }}" class="chip {{ ! request('dispo') && ! request('state') ? 'active' : '' }}">Tous <em>{{ $summary['total'] }}</em></a>
    <a href="{{ route($prefix.'.products.index', ['dispo' => 'out']) }}" class="chip {{ request('dispo') === 'out' ? 'active' : '' }}">En rupture <em>{{ $summary['out'] }}</em></a>
    <a href="{{ route($prefix.'.products.index', ['state' => 'inactive']) }}" class="chip {{ request('state') === 'inactive' ? 'active' : '' }}">Masqués <em>{{ $summary['inactive'] }}</em></a>
    <a href="{{ route($prefix.'.products.index', ['state' => 'blocked']) }}" class="chip {{ request('state') === 'blocked' ? 'active' : '' }}">Bloqués <em>{{ $summary['blocked'] }}</em></a>
</div>

<form method="GET" class="ui-card ui-card-body mb-3 row g-2 align-items-center mx-0 rise" data-no-loading>
    <div class="col-12 {{ $prefix === 'admin' ? 'col-md-4' : 'col-md-6' }}"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Rechercher un produit…" aria-label="Rechercher"></div>
    @if($prefix === 'admin')
    <div class="col-12 col-md-3"><select name="seller" class="form-select" data-autosubmit aria-label="Vendeur">
        <option value="">Tous les vendeurs</option>
        @foreach(\App\Models\User::whereIn('id', \App\Models\Product::select('seller_id'))->orWhere('role', 'vendeur')->get()->sortBy('display_name') as $s)<option value="{{ $s->id }}" @selected((int) request('seller') === $s->id)>{{ $s->display_name }} ({{ \App\Models\Product::where('seller_id', $s->id)->count() }})</option>@endforeach
    </select></div>
    @endif
    <div class="col-12 {{ $prefix === 'admin' ? 'col-md-3' : 'col-md-4' }}"><select name="category" class="form-select" data-autosubmit aria-label="Catégorie">
        <option value="">Toutes les catégories</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected((int) request('category') === $c->id)>{{ $c->name }}</option>@endforeach
    </select></div>
    <div class="col-12 col-md-2"><button class="btn btn-soft w-100"><i class="bi bi-search me-1"></i>Filtrer</button></div>
</form>

{{-- ===== Mobile : une carte par produit ===== --}}
<div class="pc-list d-md-none">
    @forelse($products as $p)
        @php $out = ! $p->is_available || ! $p->has_available_option; @endphp
        <article class="pc rise">
            <div class="pc-top">
                <img class="pc-img" src="{{ $p->thumb_url }}" alt="" loading="lazy">
                <div class="pc-info">
                    <div class="pc-name">{{ $p->name }}</div>
                    <div class="pc-meta">{{ $p->category?->name ?? 'Sans catégorie' }}@if($isAdmin) · {{ $p->seller_name }}@endif @if($p->variants->isNotEmpty())· {{ $p->variants->count() }} variante(s)@endif</div>
                    <div class="pc-price">{{ $p->formatted_price }} @if($p->is_on_sale)<span class="badge-sale">-{{ $p->discount_percent }}%</span> <s class="pc-old">{{ $p->formatted_original_price }}</s>@endif</div>
                </div>
            </div>
            <div class="pc-pills">
                @if($isAdmin)
                    <span class="pill {{ $out ? 'pill-bad' : 'pill-ok' }}">{{ $out ? 'En rupture' : 'Disponible' }}</span>
                @else
                    <form action="{{ route($prefix.'.products.availability', $p) }}" method="POST" data-no-loading>@csrf @method('PATCH')
                        <button class="pill border-0 {{ $out ? 'pill-bad' : 'pill-ok' }}"><i class="bi bi-{{ $out ? 'x-circle' : 'check-circle' }}"></i>{{ $out ? 'En rupture' : 'Disponible' }}</button></form>
                @endif
                @if($p->is_blocked)
                    <span class="pill pill-bad"><i class="bi bi-slash-circle"></i>Bloqué</span>
                @elseif($isAdmin)
                    <span class="pill {{ $p->is_active ? 'pill-ok' : 'pill-off' }}"><i class="bi bi-{{ $p->is_active ? 'eye' : 'eye-slash' }}"></i>{{ $p->is_active ? 'Visible' : 'Masqué' }}</span>
                @else
                    <form action="{{ route($prefix.'.products.toggle', $p) }}" method="POST" data-no-loading>@csrf @method('PATCH')
                        <button class="pill border-0 {{ $p->is_active ? 'pill-ok' : 'pill-off' }}"><i class="bi bi-{{ $p->is_active ? 'eye' : 'eye-slash' }}"></i>{{ $p->is_active ? 'Visible' : 'Masqué' }}</button></form>
                @endif
            </div>
            @unless($isAdmin)@include('manage.products._stock', ['p' => $p, 'prefix' => $prefix])@else @if($p->stock_qty !== null)<div class="small text-muted mb-2"><i class="bi bi-boxes me-1"></i>Quantité : {{ $p->stock_qty }}</div>@endif @endunless
            @if($p->is_blocked && $p->blocked_reason)<div class="pc-reason"><i class="bi bi-info-circle me-1"></i>Motif : {{ $p->blocked_reason }}</div>@endif
            <div class="pc-actions">
                <a href="{{ route('shop.show', $p) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Voir</a>
                @if($isAdmin)
                    @if($p->is_blocked)
                        <form action="{{ route('admin.products.block', $p) }}" method="POST" data-confirm="Débloquer « {{ $p->name }} » ? Son vendeur sera prévenu.">@csrf @method('PATCH')
                            <button class="btn btn-soft btn-sm"><i class="bi bi-unlock me-1"></i>Débloquer</button></form>
                    @else
                        <button type="button" class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#blockModal" data-action="{{ route('admin.products.block', $p) }}" data-name="{{ $p->name }}"><i class="bi bi-slash-circle me-1"></i>Bloquer</button>
                    @endif
                @else
                    <a href="{{ route($prefix.'.products.edit', $p) }}" class="btn btn-soft btn-sm"><i class="bi bi-pencil me-1"></i>Modifier</a>
                @endif
                <form action="{{ route($prefix.'.products.destroy', $p) }}" method="POST" data-confirm="Supprimer « {{ $p->name }} » ?{{ $isAdmin ? ' Son vendeur sera prévenu.' : '' }}">@csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash3"></i></button></form>
            </div>
        </article>
    @empty
        <div class="ui-card"><x-empty-state icon="box-seam" title="Aucun produit" :text="$isAdmin ? 'Aucun produit ne correspond à ces filtres.' : 'Ajoutez votre premier produit pour le rendre visible en boutique.'">
            @unless($isAdmin)<a href="{{ route('vendeur.products.create') }}" class="btn btn-primary">Ajouter un produit</a>@endunless</x-empty-state></div>
    @endforelse
</div>

{{-- ===== Tablette / ordinateur : tableau ===== --}}
<div class="ui-card rise d-none d-md-block">
    <div class="table-responsive"><table class="table table-ui table-hover">
        <thead><tr><th>Produit</th>@if($isAdmin)<th>Vendeur</th>@endif<th>Prix</th><th>Disponibilité</th><th>{{ $isAdmin ? 'Statut' : 'Visible' }}</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
        @forelse($products as $p)
            @php $out = ! $p->is_available || ! $p->has_available_option; @endphp
            <tr>
                <td data-label="Produit"><div class="d-flex align-items-center gap-3"><img class="thumb" src="{{ $p->thumb_url }}" alt="">
                    <div class="min-w-0"><div class="fw-bold text-break">{{ $p->name }}</div><small class="text-muted">{{ $p->category?->name ?? 'Sans catégorie' }}</small>
                    @if($p->is_on_sale)<span class="badge-sale ms-1">-{{ $p->discount_percent }}%</span>@endif
                    @if($p->variants->isNotEmpty())<div><span class="var-chip">{{ $p->variants->count() }} variante(s)</span></div>@endif</div></div></td>
                @if($isAdmin)<td data-label="Vendeur"><small>{{ $p->seller_name }}</small></td>@endif
                <td data-label="Prix" class="fw-bold">{{ $p->formatted_price }}@if($p->is_on_sale)<div class="price-old ms-0">{{ $p->formatted_original_price }}</div>@endif</td>
                <td data-label="Disponibilité">
                    @if($isAdmin)
                        <span class="pill {{ $out ? 'pill-bad' : 'pill-ok' }}">{{ $out ? 'En rupture' : 'Disponible' }}</span>
                    @else
                        <form action="{{ route($prefix.'.products.availability', $p) }}" method="POST" data-no-loading>@csrf @method('PATCH')
                            <button class="pill border-0 {{ $out ? 'pill-bad' : 'pill-ok' }}" title="Cliquer pour basculer disponible / en rupture"><i class="bi bi-{{ $out ? 'x-circle' : 'check-circle' }}"></i>{{ $out ? 'En rupture' : 'Disponible' }}</button></form>
                    @endif
                
                    @unless($isAdmin)@include('manage.products._stock', ['p' => $p, 'prefix' => $prefix])@elseif($p->stock_qty !== null)<div class="small text-muted mt-1"><i class="bi bi-boxes me-1"></i>Qté : {{ $p->stock_qty }}</div>@endunless
                </td>
                <td data-label="{{ $isAdmin ? 'Statut' : 'Visible' }}">
                    @if($p->is_blocked)
                        <span class="pill pill-bad" title="{{ $p->blocked_reason }}"><i class="bi bi-slash-circle"></i>Bloqué</span>
                        @if($p->blocked_reason)<div class="small text-muted mt-1 text-break" style="max-width:240px">Motif : {{ $p->blocked_reason }}</div>@endif
                    @elseif($isAdmin)
                        <span class="pill {{ $p->is_active ? 'pill-ok' : 'pill-off' }}"><i class="bi bi-{{ $p->is_active ? 'eye' : 'eye-slash' }}"></i>{{ $p->is_active ? 'Visible' : 'Masqué' }}</span>
                    @else
                        <form action="{{ route($prefix.'.products.toggle', $p) }}" method="POST" data-no-loading>@csrf @method('PATCH')
                            <button class="pill border-0 {{ $p->is_active ? 'pill-ok' : 'pill-off' }}" title="Cliquer pour changer"><i class="bi bi-{{ $p->is_active ? 'eye' : 'eye-slash' }}"></i>{{ $p->is_active ? 'Visible' : 'Masqué' }}</button></form>
                    @endif
                </td>
                <td data-label="Actions" class="text-end text-nowrap cell-actions">
                    <a href="{{ route('shop.show', $p) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm" title="Voir en boutique" aria-label="Voir en boutique"><i class="bi bi-box-arrow-up-right"></i></a>
                    @if($isAdmin)
                        @if($p->is_blocked)
                            <form action="{{ route('admin.products.block', $p) }}" method="POST" class="d-inline" data-confirm="Débloquer « {{ $p->name }} » ? Son vendeur sera prévenu.">@csrf @method('PATCH')
                                <button class="btn btn-soft btn-sm"><i class="bi bi-unlock me-1"></i>Débloquer</button></form>
                        @else
                            <button type="button" class="btn btn-soft btn-sm" data-bs-toggle="modal" data-bs-target="#blockModal"
                                    data-action="{{ route('admin.products.block', $p) }}" data-name="{{ $p->name }}"><i class="bi bi-slash-circle me-1"></i>Bloquer</button>
                        @endif
                    @else
                        <a href="{{ route($prefix.'.products.edit', $p) }}" class="btn btn-soft btn-sm" aria-label="Modifier"><i class="bi bi-pencil"></i></a>
                    @endif
                    <form action="{{ route($prefix.'.products.destroy', $p) }}" method="POST" class="d-inline" data-confirm="Supprimer « {{ $p->name }} » ?{{ $isAdmin ? ' Son vendeur sera prévenu.' : '' }}">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash3"></i></button></form>
                </td>
            </tr>
        @empty
            <tr class="row-empty"><td colspan="6"><x-empty-state icon="box-seam" title="Aucun produit" :text="$isAdmin ? 'Aucun produit ne correspond à ces filtres.' : 'Ajoutez votre premier produit pour le rendre visible en boutique.'">
                @unless($isAdmin)<a href="{{ route('vendeur.products.create') }}" class="btn btn-primary">Ajouter un produit</a>@endunless</x-empty-state></td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>

@if($isAdmin)
<div class="modal fade" id="blockModal" tabindex="-1" aria-labelledby="blockModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" id="block-form" class="modal-content" style="background:var(--surface);color:var(--text);border-radius:20px">
            @csrf @method('PATCH')
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="blockModalTitle">Bloquer ce produit</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted mb-3">Produit : <b id="block-name" class="text-reset text-break"></b>. Il disparaîtra de la boutique et son vendeur ne pourra pas le republier tant que vous ne l'aurez pas débloqué.</p>
                <label class="form-label" for="block-reason">Motif <small class="text-muted">(facultatif, envoyé au vendeur)</small></label>
                <textarea name="reason" id="block-reason" rows="3" maxlength="255" class="form-control" placeholder="Ex : description trompeuse, produit interdit…"></textarea>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Annuler</button>
                <button class="btn btn-primary"><i class="bi bi-slash-circle me-1"></i>Bloquer le produit</button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script>
    document.getElementById('blockModal').addEventListener('show.bs.modal', function (e) {
        var b = e.relatedTarget; if (!b) return;
        document.getElementById('block-form').setAttribute('action', b.getAttribute('data-action'));
        document.getElementById('block-name').textContent = b.getAttribute('data-name');
        document.getElementById('block-reason').value = '';
    });
</script>
@endpush
@endif
@endsection
