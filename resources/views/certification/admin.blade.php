@extends('layouts.dashboard')
@section('title', 'Certifications')
@section('content')
<div class="ct-bot"><img class="ct-orb" src="{{ asset('images/eshopai-admin.svg') }}?v=orbe" alt="E-ShopAI" width="72" height="72"><p>Bonjour ! J’ai analysé {{ $sellers->count() }} boutique(s) : {{ $sellers->where('row.status', 'pending')->count() }} à valider et {{ $sellers->filter(fn ($s) => $s['a']['alerts'])->count() }} à surveiller. Je vous informe, c’est vous qui décidez.</p></div>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@foreach($sellers as ['u' => $u, 'a' => $a, 'row' => $row])
    <details class="ui-card p-3 mb-2">
        <summary class="d-flex flex-wrap gap-2 align-items-center"><strong class="me-auto">{{ $u->display_name }}</strong>
            @if($a['alerts'])<span class="badge text-bg-danger">À vérifier</span>@endif
            @if($u->is_verified)<span class="badge text-bg-success">Certifiée</span>@elseif($row->status === 'pending')<span class="badge text-bg-warning">En attente</span>@endif
            <span class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i> Analyser ({{ $a['met'] }}/5)</span></summary>
        <ul class="list-unstyled mt-3">@foreach($a['checks'] as [$label, $done, $detail])<li class="{{ $done ? 'text-success' : 'text-danger' }}"><i class="bi bi-{{ $done ? 'check-circle' : 'x-circle' }}"></i> {{ $label }} — {{ $detail }}</li>@endforeach</ul>
        @foreach($a['alerts'] as $alert)<div class="alert alert-danger py-2"><img src="{{ asset('images/eshopai-admin.svg') }}?v=orbe" alt="" width="24" height="24" class="me-1"> {{ $alert }}</div>@endforeach
        <form method="POST" action="{{ route('admin.certifications.decide', $u) }}" class="d-flex flex-wrap gap-2">@csrf
            <input name="reason" class="form-control" maxlength="500" placeholder="Motif (obligatoire pour refuser ou retirer)">
            @if($u->is_verified)<button name="action" value="revoke" class="btn btn-danger">Retirer le badge</button>
            @else<button name="action" value="approve" class="btn btn-success">Attribuer le badge</button> <button name="action" value="refuse" class="btn btn-outline-danger">Refuser</button>@endif
        </form>
    </details>
@endforeach
@endsection
