@extends('layouts.dashboard')
@section('title', 'Annonces')

@section('content')
<x-page-head title="Annonces de l'administration" subtitle="Informations importantes de la plateforme (lecture seule)." />

@if($announcements->count())
<div class="an-grid">
    @foreach($announcements as $a)
        <article class="an-card">
            <header><i class="bi bi-megaphone-fill"></i><div><h5>{{ $a->title }}</h5><time datetime="{{ $a->created_at->toIso8601String() }}">{{ $a->created_at->format('d/m/Y à H:i') }}</time></div></header>
            <p>{{ \Illuminate\Support\Str::limit($a->body, 180) }}</p>
            <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('an-{{ $a->id }}').showModal()">Voir les détails <i class="bi bi-arrow-right"></i></button>
        </article>
        <dialog class="an-full" id="an-{{ $a->id }}" onclick="if (event.target === this) this.close()">
            <div>
                <h4 class="fw-bold mb-1">{{ $a->title }}</h4>
                <small class="text-muted">{{ $a->created_at->format('d/m/Y à H:i') }} · Message de l’administration, sans réponse possible</small>
                <p>{{ $a->body }}</p>
                <form method="dialog"><button class="btn btn-primary w-100">Fermer</button></form>
            </div>
        </dialog>
    @endforeach
</div>
@else
    <div class="ui-card"><x-empty-state icon="megaphone" title="Aucune annonce" text="Les messages de l'administration apparaîtront ici." /></div>
@endif
<div class="mt-4 d-flex justify-content-center">{{ $announcements->links() }}</div>
@endsection
