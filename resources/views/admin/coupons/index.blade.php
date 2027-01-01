@extends('layouts.dashboard')
@section('title', 'Codes promo')

@section('content')
<x-page-head title="Codes promo" subtitle="Créez des codes à afficher sur vos affiches (Noël, Tabaski, soldes…).">
    <x-slot:actions><a href="{{ route('admin.coupons.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouveau code</a></x-slot:actions>
</x-page-head>

@php $labels = ['live' => ['Actif', 'pill-ok'], 'scheduled' => ['Programmé', 'pill-confirmed'], 'expired' => ['Expiré', 'pill-off'], 'used_up' => ['Épuisé', 'pill-bad'], 'off' => ['Désactivé', 'pill-off']]; @endphp
<div class="cp-grid">
    @forelse($coupons as $c)
        @php [$lab, $cls] = $labels[$c->status]; @endphp
        <div class="cp-card rise">
            <div class="cp-top"><span class="cp-code">{{ $c->code }}</span><span class="cp-val">{{ $c->label }}</span></div>
            <div class="d-flex flex-wrap gap-2 align-items-center mb-2"><span class="pill {{ $cls }}">{{ $lab }}</span>@if($c->description)<small class="text-muted">{{ $c->description }}</small>@endif</div>
            <ul class="cp-meta">
                <li><i class="bi bi-people"></i>{{ $c->uses }} utilisation(s){{ $c->max_uses ? ' / ' . $c->max_uses : '' }} · {{ $c->per_user ? $c->per_user . ' par client' : 'illimité par client' }}</li>
                @if($c->min_order)<li><i class="bi bi-cart-check"></i>Dès {{ number_format($c->min_order, 0, ',', ' ') }} FCFA d'articles</li>@endif
                <li><i class="bi bi-calendar-event"></i>@if($c->starts_at || $c->ends_at){{ $c->starts_at ? 'du ' . $c->starts_at->format('d/m/Y H:i') : '' }} {{ $c->ends_at ? 'au ' . $c->ends_at->format('d/m/Y H:i') : '' }}@else
                    Sans limite de date
                @endif</li>
            </ul>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.coupons.edit', $c) }}" class="btn btn-soft btn-sm"><i class="bi bi-pencil me-1"></i>Modifier</a>
                <form action="{{ route('admin.coupons.toggle', $c) }}" method="POST" data-no-loading>@csrf<button class="btn btn-ghost btn-sm">{{ $c->is_active ? 'Désactiver' : 'Activer' }}</button></form>
                <form action="{{ route('admin.coupons.destroy', $c) }}" method="POST" data-confirm="Supprimer le code {{ $c->code }} ?">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" aria-label="Supprimer"><i class="bi bi-trash3"></i></button></form>
            </div>
        </div>
    @empty
        <div class="ui-card w-100"><x-empty-state icon="ticket-perforated" title="Aucun code promo" text="Créez un code (ex. TABASKI26 : -20 %) puis liez-le à une affiche pour l'afficher sur la page d'accueil." /></div>
    @endforelse
</div>
@endsection
