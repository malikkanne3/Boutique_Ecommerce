@extends('layouts.dashboard')
@section('title', 'Gains')

@section('content')
<x-page-head title="Mes gains" subtitle="Vos livraisons terminées et ce qu'elles vous ont rapporté." />

<div class="m-stats rise">
    <div class="earn"><b>{{ number_format($earn['today'], 0, ',', ' ') }}</b><span>FCFA aujourd'hui</span></div>
    <div><b>{{ number_format($earn['week'], 0, ',', ' ') }}</b><span>Cette semaine</span></div>
    <div><b>{{ number_format($earn['month'], 0, ',', ' ') }}</b><span>Ce mois</span></div>
    <div><b>{{ number_format($earn['total'], 0, ',', ' ') }}</b><span>Total</span></div>
</div>

<div class="ui-card mb-4 rise">
    <div class="ui-card-head"><span><i class="bi bi-bar-chart-line text-accent me-2"></i>Récapitulatif hebdomadaire</span><small>{{ $earn['count'] }} course(s) au total</small></div>
    @php $max = max(1, collect($weeks)->max('sum')); @endphp
    <div class="week-list">
        @foreach($weeks as $w)
            <div class="week-row">
                <div class="week-label">{{ $w['label'] }}<small class="text-muted d-block">{{ $w['count'] }} course(s)</small></div>
                <div class="week-bar"><span style="width:{{ round($w['sum'] / $max * 100) }}%"></span></div>
                <b class="week-sum">{{ number_format($w['sum'], 0, ',', ' ') }}</b>
            </div>
        @endforeach
    </div>
</div>

<h5 class="fw-bold mb-3">Livraisons terminées</h5>
@forelse($orders as $order)
    @include('livreur.partials.mission', ['order' => $order, 'mode' => 'done'])
@empty
    <div class="ui-card"><x-empty-state icon="clock-history" title="Aucune livraison terminée" text="Vos livraisons terminées apparaîtront ici." /></div>
@endforelse
<div class="mt-3 d-flex justify-content-center">{{ $orders->links() }}</div>
@endsection
