@extends('layouts.dashboard')
@section('title', 'Livraison')
@section('content')
<x-page-head title="Livraison" subtitle="Réglez le calcul des frais et vos zones." />
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('admin.delivery.save') }}" class="ui-card p-3 mb-3">
    @csrf
    <h5>Calcul des frais</h5>
    <p class="small text-muted">Base + (km au-delà du forfait × prix par km), depuis la boutique du vendeur.</p>
    <div class="row g-2">
        @foreach(['base' => 'Prix de base (FCFA)', 'included_km' => 'Km inclus', 'per_km' => 'Prix par km (FCFA)', 'max_fee' => 'Plafond (FCFA)'] as $k => $label)
            <label class="col-6 col-md-3 small">{{ $label }}<input type="number" min="0" name="{{ $k }}" value="{{ $s->$k }}" class="form-control" required></label>
        @endforeach
    </div>
    <button class="btn btn-primary mt-3">Enregistrer le calcul</button>
</form>
<h5>Zones de livraison</h5>
<p class="small text-muted">Latitude et longitude : clic droit sur le centre de la zone dans Google Maps. Le prix de secours sert seulement si la boutique n’a pas enregistré sa position.</p>
@foreach($zones->concat([new \App\Models\DeliveryZone]) as $z)
    <form method="POST" action="{{ route('admin.delivery.zone') }}" class="ui-card p-3 mb-2 row g-2 mx-0 align-items-end">
        @csrf
        <input type="hidden" name="id" value="{{ $z->id }}">
        <label class="col-12 col-md-3 small">{{ $z->id ? 'Zone' : 'Nouvelle zone' }}<input name="name" value="{{ $z->name }}" class="form-control" required maxlength="80"></label>
        <label class="col-6 col-md-2 small">Latitude<input name="lat" value="{{ $z->lat }}" class="form-control" required inputmode="decimal"></label>
        <label class="col-6 col-md-2 small">Longitude<input name="lng" value="{{ $z->lng }}" class="form-control" required inputmode="decimal"></label>
        <label class="col-6 col-md-2 small">Délai<input name="eta" value="{{ $z->eta }}" class="form-control" maxlength="40" placeholder="24 à 48 h"></label>
        <label class="col-6 col-md-1 small">Secours<input type="number" min="0" name="fee" value="{{ $z->fee }}" class="form-control"></label>
        <div class="col-12 col-md-2 d-flex gap-2 align-items-center">
            <label class="small"><input type="checkbox" name="is_active" value="1" @checked($z->id ? $z->is_active : true)> Active</label>
            <button class="btn btn-sm btn-primary">{{ $z->id ? 'OK' : 'Créer' }}</button>
            @if($z->id)<button class="btn btn-sm btn-outline-danger" name="delete" value="1" formnovalidate aria-label="Supprimer"><i class="bi bi-trash"></i></button>@endif
        </div>
    </form>
@endforeach
@endsection
