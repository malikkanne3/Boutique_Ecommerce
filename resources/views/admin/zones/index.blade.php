@extends('layouts.dashboard')
@section('title', 'Zones de livraison')

@section('content')
<x-page-head title="Zones de livraison" subtitle="Fixez le tarif de livraison par zone. Le client choisit sa zone à la commande." />

<div class="alert alert-info d-flex gap-2 align-items-start rise"><i class="bi bi-info-circle fs-5"></i>
    <div>Les frais s'ajoutent <b>à chaque commande</b> (une commande par vendeur). Tant qu'<b>aucune zone active</b> n'existe, le site garde l'ancien fonctionnement : « livraison à convenir ». Les commandes déjà passées gardent leur tarif.</div></div>

<div class="row g-4">
    <div class="col-lg-4">
        <form method="POST" action="{{ route('admin.zones.store') }}" class="ui-card rise">
            @csrf
            <div class="ui-card-head">Nouvelle zone</div>
            <div class="ui-card-body">
                <div class="mb-3"><label class="form-label">Nom de la zone</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="Ex : Dakar centre" maxlength="120" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label">Frais de livraison (FCFA)</label>
                    <input type="number" name="fee" value="{{ old('fee', 1000) }}" min="0" step="50" class="form-control @error('fee') is-invalid @enderror" required inputmode="numeric">
                    @error('fee')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label">Délai estimé <small class="text-muted">(facultatif)</small></label>
                    <input type="text" name="eta" value="{{ old('eta') }}" class="form-control" placeholder="Ex : 24 h, 2 à 3 jours" maxlength="60"></div>
                <button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Ajouter la zone</button>
            </div>
        </form>
    </div>

    <div class="col-lg-8">
        @forelse($zones as $z)
            <form method="POST" action="{{ route('admin.zones.update', $z) }}" class="ui-card mb-3 rise">
                @csrf @method('PUT')
                <div class="ui-card-body">
                    <div class="row g-2 align-items-end">
                        <div class="col-12 col-md-4"><label class="form-label small">Zone</label><input type="text" name="name" value="{{ $z->name }}" class="form-control" maxlength="120" required></div>
                        <div class="col-6 col-md-3"><label class="form-label small">Frais (FCFA)</label><input type="number" name="fee" value="{{ $z->fee }}" min="0" step="50" class="form-control" required inputmode="numeric"></div>
                        <div class="col-6 col-md-3"><label class="form-label small">Délai</label><input type="text" name="eta" value="{{ $z->eta }}" class="form-control" maxlength="60"></div>
                        <div class="col-12 col-md-2"><label class="form-label small">Ordre</label><input type="number" name="position" value="{{ $z->position }}" min="0" class="form-control"></div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                        <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="za{{ $z->id }}" @checked($z->is_active)><label class="form-check-label" for="za{{ $z->id }}">{{ $z->is_active ? 'Active' : 'Désactivée' }}</label></div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-soft btn-sm"><i class="bi bi-check2 me-1"></i>Enregistrer</button>
                            <button type="submit" form="del-zone-{{ $z->id }}" class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash3"></i></button>
                        </div>
                    </div>
                </div>
            </form>
            <form id="del-zone-{{ $z->id }}" method="POST" action="{{ route('admin.zones.destroy', $z) }}" data-confirm="Supprimer la zone « {{ $z->name }} » ?">@csrf @method('DELETE')</form>
        @empty
            <div class="ui-card rise"><x-empty-state icon="truck" title="Aucune zone" text="Ajoutez par exemple : Dakar centre, Banlieue, Régions…" /></div>
        @endforelse
    </div>
</div>
@endsection
