@extends('layouts.dashboard')
@section('title', 'Mes livreurs')

@section('content')
<x-page-head title="Mes livreurs" subtitle="Proposez vos livreurs. Une fois validés par l'administration, ils sont partagés avec tous les vendeurs.">
    <x-slot:actions><a href="{{ route('vendeur.livreurs.create') }}" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Proposer un livreur</a></x-slot:actions>
</x-page-head>

<div class="alert alert-info d-flex gap-2 align-items-start rise">
    <i class="bi bi-info-circle-fill fs-5"></i>
    <div class="small">Les livreurs de la plateforme sont <b>communs à tous les vendeurs</b> : vous pouvez assigner une commande à un livreur que vous avez proposé <b>ou</b> à n'importe quel autre livreur validé. Un livreur que vous proposez doit d'abord être <b>validé par l'administrateur</b>.</div>
</div>

<div class="section-title mb-2"><h3 class="h6 fw-bold mb-0"><i class="bi bi-person-check me-1 text-accent"></i>Mes propositions <span class="text-muted fw-normal">({{ $mine->count() }})</span></h3></div>
<div class="lvl-grid mb-4">
    @forelse($mine as $l)
        @php $st = ['active' => ['Validé', 'pill-ok'], 'pending' => ['En attente de validation', 'pill-warn'], 'rejected' => ['Refusé', 'pill-bad'], 'suspended' => ['Désactivé', 'pill-off']][$l->account_status] ?? ['—', 'pill-off']; @endphp
        <div class="lvl-card rise">
            <x-avatar :user="$l" size="lg" :presence="$l->account_status === 'active'" />
            <div class="lvl-info">
                <b>{{ $l->name }}</b>
                <small><i class="bi bi-envelope"></i> {{ $l->email }}</small>
                <small><i class="bi bi-telephone"></i> {{ $l->phone }}</small>
                <span class="pill {{ $st[1] }} mt-1">{{ $st[0] }}</span>
            </div>
            @if($l->account_status === 'pending')
                <form action="{{ route('vendeur.livreurs.destroy', $l) }}" method="POST" data-confirm="Retirer la demande pour {{ $l->name }} ?">@csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" aria-label="Retirer la demande"><i class="bi bi-trash"></i></button></form>
            @endif
        </div>
    @empty
        <div class="ui-card w-100"><x-empty-state icon="bicycle" title="Aucune proposition" text="Proposez un livreur de confiance : il sera disponible pour vos commandes (et celles des autres boutiques) après validation." /></div>
    @endforelse
</div>

<div class="section-title mb-2"><h3 class="h6 fw-bold mb-0"><i class="bi bi-people me-1 text-accent"></i>Autres livreurs de la plateforme <span class="text-muted fw-normal">({{ $others->count() }})</span></h3></div>
<div class="lvl-grid">
    @forelse($others as $l)
        <div class="lvl-card rise">
            <x-avatar :user="$l" size="lg" :presence="true" />
            <div class="lvl-info">
                <b>{{ $l->name }}</b>
                <small class="{{ $l->is_online ? 'online-txt' : '' }}">{{ $l->last_seen_label }}</small>
                @php $lr = $l->livreur_rating; @endphp
                <small>@if($lr['avg'])<i class="bi bi-star-fill" style="color:#f59e0b"></i> {{ $lr['avg'] }}/5 ({{ $lr['count'] }}) · @endif{{ $l->active_count }} mission(s) en cours</small>
                <span class="pill {{ $l->is_available ? 'pill-ok' : 'pill-off' }} mt-1">{{ $l->is_available ? 'Disponible' : 'Indisponible' }}</span>
            </div>
        </div>
    @empty
        <div class="ui-card w-100"><x-empty-state icon="people" title="Aucun autre livreur" text="Les livreurs validés par l'administration apparaîtront ici." /></div>
    @endforelse
</div>
@endsection
