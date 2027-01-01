@extends('layouts.dashboard')
@section('title', 'Vue d\'ensemble')

@section('content')
@php
    $me = auth()->user();
    $first = \Illuminate\Support\Str::before($me->name, ' ');
    $h = (int) now()->format('H');
    $hello = $h < 12 ? 'Bonjour' : ($h < 18 ? 'Bon après-midi' : 'Bonsoir');
    $rangeLabel = [7 => '7 derniers jours', 30 => '30 derniers jours', 90 => '90 derniers jours'][$range] ?? '';
    $total = array_sum($statusCounts->all());
    $todo = $stats['pending_sellers'] + $stats['escalated'] + $stats['incidents'];
@endphp

<section class="hero-app rise">
    <div class="hero-date"><i class="bi bi-calendar3 me-1"></i>{{ \App\Support\Stats::today() }}</div>
    <h2>{{ $hello }} {{ $first }} 👋</h2>
    <p>{{ $todo > 0 ? $todo.' élément(s) attendent votre attention aujourd\'hui.' : 'La plateforme tourne parfaitement, rien d\'urgent.' }} Voici la supervision de <b>E-Shop SN</b>.</p>
    <div class="hero-chips">
        <a href="{{ route('admin.users.index', ['status' => 'pending']) }}" class="hero-chip"><i class="bi bi-person-check"></i>{{ $stats['pending_sellers'] }} vendeur(s) à valider</a>
        <a href="{{ route('disputes.index', ['status' => 'escalated']) }}" class="hero-chip"><i class="bi bi-exclamation-octagon"></i>{{ $stats['escalated'] }} litige(s) à arbitrer</a>
        <a href="{{ route('admin.orders.index', ['status' => 'problem']) }}" class="hero-chip"><i class="bi bi-exclamation-triangle"></i>{{ $stats['incidents'] }} incident(s) livraison</a>
    </div>
    <div class="hero-actions">
        <a href="{{ route('admin.users.create') }}" class="btn btn-light"><i class="bi bi-person-plus me-1"></i>Créer un compte</a>
        <a href="{{ route('admin.announcements.index') }}" class="btn" style="background:rgba(255,255,255,.2);color:#fff;font-weight:700"><i class="bi bi-megaphone me-1"></i>Envoyer une annonce</a>
    </div>
</section>

<div class="kpi-grid stagger">
    <x-kpi icon="cash-stack" label="Volume d'affaires" :value="$kpi['revenue']" suffix=" FCFA" :trend="$trends['revenue']" :series="$chart['revenue']" :foot="$rangeLabel" />
    <x-kpi icon="receipt" tone="info" label="Commandes" :value="$kpi['orders']" :trend="$trends['orders']" :series="$chart['orders']" :foot="$stats['pending'].' en attente'" />
    <x-kpi icon="people" tone="ok" label="Nouveaux inscrits" :value="$kpi['users']" :trend="$trends['users']" :series="$kpi['usersSeries']" :foot="$stats['clients'].' clients · '.$stats['vendeurs'].' vendeurs'" />
    <x-kpi icon="basket3" tone="warn" label="Panier moyen" :value="$kpi['avg']" suffix=" FCFA" :trend="$trends['avg']" foot="par commande" />
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="panel rise">
            <div class="panel-head">
                <div><h3 class="panel-title"><i class="bi bi-graph-up-arrow"></i>Activité de la plateforme</h3><div class="panel-sub">{{ $rangeLabel }}</div></div>
                <div class="range">@foreach([7 => '7 j', 30 => '30 j', 90 => '90 j'] as $k => $l)<a href="{{ route('admin.dashboard', ['range' => $k]) }}" class="{{ $range === $k ? 'on' : '' }}">{{ $l }}</a>@endforeach</div>
            </div>
            <div class="panel-body"><div class="chart-box skeleton" data-ready><canvas id="revChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-xl-4 d-flex flex-column gap-4">
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-pie-chart"></i>Commandes par statut</h3></div>
            <div class="panel-body">
                @if($total > 0)<div class="chart-box sm skeleton" data-ready><canvas id="statusChart"></canvas></div><div class="legend" id="statusLegend"></div>
                @else<div class="empty-mini"><i class="bi bi-pie-chart"></i>Aucune commande pour l'instant.</div>@endif
            </div>
        </div>
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-heart-pulse"></i>Santé de la plateforme</h3></div>
            <div class="panel-body d-flex align-items-center gap-3">
                <x-ring :percent="$deliveredRate" label="livrées" tone="ok" />
                <div class="small flex-grow-1">
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Livreurs dispo.</span><b>{{ $stats['livreurs_dispo'] }} / {{ $stats['livreurs'] }}</b></div>
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Vendeurs actifs</span><b>{{ $stats['vendeurs'] }}</b></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Produits</span><b>{{ $stats['products'] }}</b></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-tags"></i>Ventes par catégorie</h3><span class="panel-sub">{{ $rangeLabel }}</span></div>
            <div class="panel-body">
                @if(count($categoryChart['labels']))<div class="chart-box sm skeleton" data-ready><canvas id="catChart"></canvas></div>
                @else<div class="empty-mini"><i class="bi bi-tags"></i>Pas encore de ventes sur la période.</div>@endif
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-trophy"></i>Meilleurs vendeurs</h3><a href="{{ route('admin.users.index', ['role' => 'vendeur']) }}" class="small fw-bold">Tous les vendeurs</a></div>
            @php $maxRev = max(1, (float) $topSellers->max('revenue')); @endphp
            @forelse($topSellers as $i => $s)
                <div class="lb-row">
                    <span class="lb-rank">{{ $i + 1 }}</span>
                    @if($s->user)<x-avatar :user="$s->user" size="sm" />@endif
                    <div class="lb-main"><div class="lb-name">{{ $s->label }}</div><div class="lb-meta">{{ $s->cnt }} commande(s)</div><div class="lb-bar"><span style="--w:{{ round($s->revenue / $maxRev * 100) }}%"></span></div></div>
                    <span class="lb-val">{{ \App\Support\Stats::money($s->revenue) }}</span>
                </div>
            @empty
                <div class="empty-mini"><i class="bi bi-trophy"></i>Pas encore de ventes.</div>
            @endforelse
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-receipt"></i>Dernières commandes<span class="live-dot ms-2">En direct</span></h3><a href="{{ route('admin.orders.index') }}" class="small fw-bold">Tout voir</a></div>
            @forelse($recentOrders as $o)
                <a href="{{ route('admin.orders.show', $o) }}" class="oc">
                    <x-avatar :user="$o->user" />
                    <div class="oc-main"><b>{{ $o->customer_name }}</b><small>{{ $o->order_number }} · {{ $o->seller_name }}</small></div>
                    <div class="oc-end"><x-status-badge :status="$o->status" /><b>{{ $o->formatted_total }}</b></div>
                </a>
            @empty<div class="empty-mini"><i class="bi bi-receipt"></i>Aucune commande.</div>@endforelse
        </div>
    </div>
    <div class="col-lg-5 d-flex flex-column gap-4">
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-person-check"></i>Vendeurs à valider</h3>@if($stats['pending_sellers'])<span class="pill pill-warn">{{ $stats['pending_sellers'] }}</span>@endif</div>
            @forelse($pendingSellers as $u)
                <div class="d-flex align-items-center gap-2 px-3 py-2 border-top">
                    <x-avatar :user="$u" size="sm" />
                    <div class="flex-grow-1 min-w-0"><div class="lb-name">{{ $u->shop_name ?: $u->name }}</div><div class="lb-meta text-truncate">{{ $u->email }}</div></div>
                    <form action="{{ route('admin.users.approve', $u) }}" method="POST">@csrf<button class="pill-btn">Valider</button></form>
                    <form action="{{ route('admin.users.reject', $u) }}" method="POST" data-confirm="Refuser la demande de {{ $u->name }} ?">@csrf<button class="pill-btn" style="background:#ef4444" aria-label="Refuser"><i class="bi bi-x-lg"></i></button></form>
                </div>
            @empty<div class="empty-mini"><i class="bi bi-person-check"></i>Aucune demande en attente.</div>@endforelse
        </div>
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-exclamation-octagon"></i>Litiges à arbitrer</h3>@if($stats['escalated'])<span class="pill pill-bad">{{ $stats['escalated'] }}</span>@endif</div>
            @forelse($disputes as $d)
                <a href="{{ route('disputes.show', $d) }}" class="oc"><div class="oc-main"><b>{{ $d->reason_label }}</b><small>{{ $d->order->order_number }} · {{ $d->client->name }}</small></div><i class="bi bi-chevron-right text-muted"></i></a>
            @empty<div class="empty-mini"><i class="bi bi-shield-check"></i>Aucun litige en arbitrage.</div>@endforelse
        </div>
    </div>
</div>

{{-- Calendrier global --}}
<div class="mt-4">@include('partials.calendar')</div>

@include('partials.dash-extras')
@endsection

@push('scripts')
    @include('partials.charts2')
@endpush
