@extends('layouts.dashboard')
@section('title', 'Support technique')
@section('content')
<x-page-head title="Support technique" subtitle="Les problèmes signalés par vos utilisateurs." />
@forelse($tickets as $t)
    @php $from = $senders[$t->user_id] ?? null; @endphp
    <div class="ui-card p-3 mb-2">
        <div class="d-flex gap-3 align-items-center">
            @if($from)<x-avatar :user="$from" />@else<i class="bi bi-person-x fs-3"></i>@endif
            <div class="me-auto" style="min-width:0">
                <strong class="d-block">{{ $from?->display_name ?? 'Compte supprimé' }}</strong>
                <small class="text-muted">@if($from){{ ['vendeur' => 'Vendeur', 'livreur' => 'Livreur', 'client' => 'Client'][$from->role] ?? $from->role }} · {{ $from->email }} · @endif{{ \Illuminate\Support\Carbon::parse($t->created_at)->format('d/m/Y H:i') }}</small>
            </div>
            <span class="badge {{ $t->status === 'open' ? 'text-bg-warning' : 'text-bg-success' }}">{{ $t->status === 'open' ? 'À traiter' : 'Résolu' }}</span>
        </div>
        <h6 class="fw-bold mt-3 mb-0">{{ $t->subject }}</h6>
        <p class="my-2" style="white-space:pre-line">{{ $t->message }}</p>
        @if($t->status === 'open')<form method="POST" action="{{ route('admin.support.done', $t->id) }}">@csrf<button class="btn btn-sm btn-success">Marquer résolu</button></form>@endif
    </div>
@empty
    <p class="text-muted">Aucun problème signalé.</p>
@endforelse
{{ $tickets->links() }}
@endsection
