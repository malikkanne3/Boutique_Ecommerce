@extends('layouts.dashboard')
@section('title', 'Certification')
@section('content')
@php $ok = $u->is_verified; @endphp
<section class="ct-hero"><h1>Bienvenue {{ $u->display_name }} 👋</h1><p>La certification montre à vos clients que votre boutique est sérieuse. Remplissez au moins 4 conditions sur 5 : l’administrateur est alors prévenu et prend la décision.</p>
    <div class="ct-bar"><i style="width:{{ $a['met'] * 20 }}%"></i></div><b>{{ $a['met'] }} / 5 conditions remplies</b></section>
@if(! $ok && in_array($row->status, ['pending', 'refused', 'revoked']))
    <div class="alert alert-{{ $row->status === 'pending' ? 'info' : 'warning' }}">{{ $row->status === 'pending' ? 'Votre dossier attend la décision de l’administrateur.' : 'Certification non accordée. Motif : '.$row->reason }}</div>
@endif
<div class="ct-grid">
    @foreach($a['checks'] as [$label, $done, $detail])
        <div class="ui-card p-3 ct-item {{ $done ? 'ok' : '' }}"><i class="bi bi-{{ $done ? 'check-circle-fill' : 'hourglass-split' }}"></i><div><strong>{{ $label }}</strong><small>{{ $detail }}</small></div></div>
    @endforeach
</div>
<div class="ui-card p-3 my-3"><strong>Vos avantages</strong><div>Badge « Vérifié » visible par les clients · certificat officiel à télécharger et à afficher · plus de confiance au moment d’acheter.</div></div>
@if($ok)
    <canvas id="cert" width="1600" height="1130" data-shop="{{ $u->display_name }}" data-logo="{{ $u->shop_logo ? asset('storage/'.$u->shop_logo) : '' }}" data-date="{{ optional($u->verified_at)->format('d/m/Y') ?? '' }}" data-ref="ESN-{{ str_pad($u->id, 6, '0', STR_PAD_LEFT) }}"></canvas>
    <div class="d-flex gap-2 justify-content-center my-3"><button type="button" class="btn btn-primary" data-cert="png">Télécharger en PNG</button><button type="button" class="btn btn-outline-primary" data-cert="pdf">Télécharger en PDF</button></div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="{{ asset('js/certificate.js') }}?v={{ @filemtime(public_path('js/certificate.js')) }}"></script>
@endif
@endsection
