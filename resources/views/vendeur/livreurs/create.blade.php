@extends('layouts.dashboard')
@section('title', 'Proposer un livreur')

@section('content')
<x-page-head title="Proposer un livreur" subtitle="Son compte sera créé après validation par l'administration.">
    <x-slot:actions><a href="{{ route('vendeur.livreurs.index') }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i>Retour</a></x-slot:actions>
</x-page-head>

<div class="row justify-content-center"><div class="col-lg-7 col-xl-6">
<form action="{{ route('vendeur.livreurs.store') }}" method="POST" enctype="multipart/form-data" class="ui-card rise"><div class="ui-card-body">
    @csrf
    <label class="avatar-up" for="photo" style="cursor:pointer">
        <span class="au-pic" id="au-pic"><i class="bi bi-camera"></i></span>
        <span><b id="au-name">Photo du livreur</b><small>Visible par les vendeurs au moment d'assigner une commande · facultatif</small></span>
        <input type="file" id="photo" name="photo" accept="image/*" data-avatar-input>
    </label>
    @error('photo')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

    <div class="mb-3"><label class="form-label fw-bold" for="name">Nom complet</label>
        <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required placeholder="Prénom et nom">
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label fw-bold" for="email">Adresse e-mail</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required placeholder="livreur@exemple.com">
        <div class="form-text">Ses identifiants de connexion lui seront envoyés à cette adresse après validation.</div>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-4"><label class="form-label fw-bold" for="phone">Téléphone</label>
        <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" required>
        @error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>

    <div class="alert alert-warning small d-flex gap-2"><i class="bi bi-hourglass-split"></i><div>Le livreur ne pourra pas se connecter tant que l'administrateur n'a pas validé le compte. Une fois validé, il sera <b>commun à tous les vendeurs</b>.</div></div>
    <button class="btn btn-primary btn-lg w-100"><i class="bi bi-send-check me-1"></i>Envoyer la demande</button>
</div></form>
</div></div>
@endsection

@push('scripts')
<script src="{{ asset('js/auth.js') }}?v={{ @filemtime(public_path('js/auth.js')) }}"></script>
<style>
    .avatar-up { display: flex; align-items: center; gap: 1rem; padding: .75rem; border: 1.5px dashed var(--border); border-radius: 18px; background: var(--surface-2); margin-bottom: 1rem; position: relative; }
    .avatar-up:hover { border-color: var(--accent); background: var(--accent-soft); }
    .avatar-up .au-pic { width: 62px; height: 62px; border-radius: 50%; flex-shrink: 0; display: grid; place-items: center; font-size: 1.5rem; color: var(--accent); background: var(--accent-soft); overflow: hidden; }
    .avatar-up .au-pic img { width: 100%; height: 100%; object-fit: cover; }
    .avatar-up b { display: block; font-size: .9rem; } .avatar-up small { color: var(--muted); font-size: .75rem; display: block; }
    .avatar-up input[type=file] { position: absolute; width: 1px; height: 1px; opacity: 0; }
</style>
@endpush
