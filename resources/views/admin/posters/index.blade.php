@extends('layouts.dashboard')
@section('title', 'Affiches promo')

@section('content')
<x-page-head title="Affiches promo" subtitle="Embellissez la page d'accueil des clients : Noël, Pâques, Tabaski, soldes…">
    <x-slot:actions><a href="{{ route('admin.posters.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Nouvelle affiche</a></x-slot:actions>
</x-page-head>

@php $labels = ['live' => ['En ligne', 'pill-ok'], 'scheduled' => ['Programmée', 'pill-confirmed'], 'expired' => ['Terminée', 'pill-off'], 'off' => ['Masquée', 'pill-off']]; @endphp
<div class="pl-grid">
    @forelse($posters as $p)
        @php [$lab, $cls] = $labels[$p->status]; @endphp
        <div class="pl-card rise">
            <div class="pl-preview">@include('partials.poster', ['poster' => $p, 'preview' => true])</div>
            <div class="pl-info">
                <div class="d-flex flex-wrap align-items-center gap-2"><span class="pill {{ $cls }}">{{ $lab }}</span><span class="pill pill-role-client">{{ $p->theme_data[0] }}</span></div>
                <div class="small text-muted mt-2">
                    <i class="bi bi-calendar-event me-1"></i>@if($p->starts_at || $p->ends_at){{ $p->starts_at ? 'du ' . $p->starts_at->format('d/m/Y H:i') : '' }} {{ $p->ends_at ? 'au ' . $p->ends_at->format('d/m/Y H:i') : '' }}@else
                        Toujours affichée
                    @endif
                </div>
                @if($p->link_url)<div class="small text-muted text-truncate"><i class="bi bi-link-45deg me-1"></i>{{ $p->link_url }}</div>@endif
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ route('admin.posters.edit', $p) }}" class="btn btn-soft btn-sm"><i class="bi bi-pencil me-1"></i>Modifier</a>
                    <form action="{{ route('admin.posters.toggle', $p) }}" method="POST" data-no-loading>@csrf<button class="btn btn-ghost btn-sm"><i class="bi bi-{{ $p->is_active ? 'eye-slash' : 'eye' }} me-1"></i>{{ $p->is_active ? 'Masquer' : 'Activer' }}</button></form>
                    <form action="{{ route('admin.posters.destroy', $p) }}" method="POST" data-confirm="Supprimer l'affiche « {{ $p->title }} » ?">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm" aria-label="Supprimer"><i class="bi bi-trash3"></i></button></form>
                </div>
            </div>
        </div>
    @empty
        <div class="ui-card w-100"><x-empty-state icon="images" title="Aucune affiche" text="Créez votre première affiche : choisissez un thème (Noël, Tabaski, Pâques…), personnalisez le texte et programmez ses dates." /></div>
    @endforelse
</div>
@endsection
