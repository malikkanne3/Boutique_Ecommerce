@extends('layouts.dashboard')
@section('title', "Journal d'activité")

@section('content')
<x-page-head title="Journal d'activité" subtitle="Qui a fait quoi, et quand : blocages, rôles, comptes, sauvegardes…" />

<form method="GET" class="ui-card ui-card-body mb-3 row g-2 align-items-end mx-0 rise" data-no-loading>
    <div class="col-12 col-md-3"><label class="form-label small">Type</label>
        <select name="type" class="form-select" data-autosubmit><option value="">Toutes les actions</option>
            @foreach($families as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-12 col-md-3"><label class="form-label small">Administrateur</label>
        <select name="admin" class="form-select" data-autosubmit><option value="">Tous</option>
            @foreach($admins as $a)<option value="{{ $a->id }}" @selected((int) request('admin') === $a->id)>{{ $a->name }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><label class="form-label small">Du</label><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-6 col-md-2"><label class="form-label small">Au</label><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-12 col-md-2"><button class="btn btn-soft w-100"><i class="bi bi-search me-1"></i>Filtrer</button></div>
    <div class="col-12"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Rechercher dans les descriptions (nom, e-mail, produit…)"></div>
</form>

<div class="ui-card rise">
    <div class="table-responsive"><table class="table table-ui table-stack">
        <thead><tr><th>Date</th><th>Administrateur</th><th>Action</th><th>Détail</th></tr></thead>
        <tbody>
        @forelse($logs as $l)
            <tr>
                <td class="text-nowrap small">{{ $l->created_at->format('d/m/Y H:i') }}</td>
                <td><div class="d-flex align-items-center gap-2 justify-content-end justify-content-md-start">@if($l->user)<x-avatar :user="$l->user" size="xs" />{{ $l->user->name }}@else<span class="text-muted">Système</span>@endif</div></td>
                <td><span class="pill pill-off">{{ \App\Support\Activity::label($l->action) }}</span></td>
                <td class="small text-break">{{ $l->description }}@if($l->ip)<div class="text-muted" style="font-size:.72rem">IP {{ $l->ip }}</div>@endif</td>
            </tr>
        @empty
            <tr><td colspan="4"><x-empty-state icon="clock-history" title="Aucune activité" text="Les actions de l'administration apparaîtront ici." /></td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<div class="mt-4 d-flex justify-content-center">{{ $logs->links() }}</div>
@endsection
