@extends('layouts.dashboard')
@section('title', 'Tableau de bord')

@section('content')
@php
    $me = auth()->user();
    $first = \Illuminate\Support\Str::before($me->name, ' ');
    $h = (int) now()->format('H');
    $hello = $h < 12 ? 'Bonjour' : ($h < 18 ? 'Bon après-midi' : 'Bonsoir');
    $rangeLabel = [7 => '7 derniers jours', 30 => '30 derniers jours', 90 => '90 derniers jours'][$range] ?? '';
    $total = array_sum($statusCounts->all());
@endphp

@if(! $me->whatsapp_number)
    <div class="alert alert-warning d-flex gap-3 align-items-center rise"><i class="bi bi-whatsapp fs-4" style="color:#25d366"></i>
        <div class="flex-grow-1"><b>Ajoutez votre numéro WhatsApp</b><div class="small">Sans lui, vos clients ne peuvent pas vous écrire pour payer par Wave ou Orange Money.</div></div>
        <a href="{{ route('profile.edit') }}" class="btn btn-primary btn-sm text-nowrap">Ajouter</a></div>
@endif

{{-- Bandeau d'accueil --}}
<section class="hero-app rise">
    <div class="hero-date"><i class="bi bi-calendar3 me-1"></i>{{ \App\Support\Stats::today() }}</div>
    <h2>{{ $hello }} {{ $first }} 👋</h2>
    <p>{{ $stats['pending'] > 0 ? 'Vous avez '.$stats['pending'].' commande(s) à confirmer.' : 'Tout est à jour, belle journée de ventes !' }} Voici l'activité de <b>{{ $me->display_name }}</b>.</p>
    <div class="hero-chips">
        <a href="{{ route('vendeur.orders.index', ['status' => 'pending']) }}" class="hero-chip"><i class="bi bi-hourglass-split"></i>{{ $stats['pending'] }} à confirmer</a>
        <a href="{{ route('vendeur.orders.index') }}" class="hero-chip"><i class="bi bi-truck"></i>{{ $stats['toship'] }} en livraison</a>
        <a href="{{ route('vendeur.products.index') }}" class="hero-chip"><i class="bi bi-exclamation-triangle"></i>{{ $stats['out'] }} en rupture</a>
        @if($me->seller_rating_count)<span class="hero-chip"><i class="bi bi-star-fill"></i>{{ number_format($me->seller_rating_avg, 1, ',', '') }} · {{ $me->seller_rating_count }} avis</span>@endif
    </div>
    <div class="hero-actions">
        <a href="{{ route('vendeur.products.create') }}" class="btn btn-light"><i class="bi bi-plus-lg me-1"></i>Nouveau produit</a>
        <a href="{{ $me->shop_url }}" target="_blank" class="btn" style="background:rgba(255,255,255,.2);color:#fff;font-weight:700"><i class="bi bi-shop me-1"></i>Voir ma boutique</a>
        <a href="{{ route('vendeur.stats') }}" class="btn" style="background:rgba(255,255,255,.2);color:#fff;font-weight:700"><i class="bi bi-bar-chart-line me-1"></i>Statistiques</a>
        <a href="{{ route('vendeur.qr') }}" class="btn" style="background:rgba(255,255,255,.2);color:#fff;font-weight:700"><i class="bi bi-qr-code me-1"></i>QR code</a>
    </div>
</section>

@if($stats['incidents'] > 0)
    <a href="{{ route('vendeur.orders.index', ['status' => 'problem']) }}" class="alert-bar rise" style="background:linear-gradient(135deg,#ef4444,#f97316)">
        <span class="ab-ico"><i class="bi bi-exclamation-triangle-fill"></i></span>
        <span class="flex-grow-1"><b>{{ $stats['incidents'] }} livraison(s) en incident</b><span class="d-block small" style="opacity:.9">Réassignez un livreur ou contactez le client.</span></span><i class="bi bi-arrow-right fs-4"></i>
    </a>
@endif
@if($stats['pending'] > 0)
    <a href="{{ route('vendeur.orders.index', ['status' => 'pending']) }}" class="alert-bar rise" style="background:var(--grad)">
        <span class="ab-ico"><i class="bi bi-bell-fill"></i></span>
        <span class="flex-grow-1"><b>{{ $stats['pending'] }} commande(s) à confirmer</b><span class="d-block small" style="opacity:.9">Vos clients attendent votre validation.</span></span><i class="bi bi-arrow-right fs-4"></i>
    </a>
@endif

{{-- Indicateurs --}}
{{-- Boutique ouverte / fermée --}}
@php $shopSt = $me->shop_status; @endphp
<div class="shop-card {{ $shopSt['tone'] }} rise">
    <div class="sc-ico"><i class="bi bi-{{ $shopSt['icon'] }}"></i></div>
    <div class="sc-txt">
        <div class="sc-title">Ma boutique est <b>{{ strtolower($shopSt['label']) === 'ouvert' ? 'ouverte' : 'fermée' }}</b></div>
        <div class="sc-sub">{{ $shopSt['detail'] }}@if($me->shop_override) · <span class="fw-bold">choix manuel</span>@else @if($me->has_hours) · selon vos horaires @endif @endif</div>
        <div class="sc-sub"><i class="bi bi-info-circle me-1"></i>Affiché sur votre page boutique. Vos clients peuvent toujours commander, sauf si vous activez le mode vacances.</div>
    </div>
    <div class="sc-actions">
        @if($shopSt['state'] === 'open')
            <form action="{{ route('vendeur.shop.status') }}" method="POST" data-confirm="Afficher votre boutique comme « Fermée » ? Vos clients pourront toujours commander (utilisez le mode vacances pour bloquer les commandes)." data-no-loading>@csrf<input type="hidden" name="mode" value="closed"><button class="btn btn-sm btn-danger"><i class="bi bi-door-closed me-1"></i>Fermer maintenant</button></form>
        @elseif($shopSt['state'] === 'closed')
            <form action="{{ route('vendeur.shop.status') }}" method="POST" data-no-loading>@csrf<input type="hidden" name="mode" value="open"><button class="btn btn-sm btn-success"><i class="bi bi-door-open me-1"></i>Ouvrir maintenant</button></form>
        @else
            <a href="{{ route('profile.edit') }}" class="btn btn-sm btn-soft"><i class="bi bi-umbrella me-1"></i>Mode vacances</a>
        @endif
        @if($me->shop_override)
            <form action="{{ route('vendeur.shop.status') }}" method="POST" data-no-loading>@csrf<input type="hidden" name="mode" value="auto"><button class="btn btn-sm btn-ghost"><i class="bi bi-clock me-1"></i>Suivre mes horaires</button></form>
        @endif
    </div>
</div>

<div class="kpi-grid stagger">
    <x-kpi icon="cash-stack" label="Chiffre d'affaires" :value="$kpi['revenue']" suffix=" FCFA" :trend="$trends['revenue']" :series="$chart['revenue']" :foot="$rangeLabel" />
    <x-kpi icon="receipt" tone="info" label="Commandes" :value="$kpi['orders']" :trend="$trends['orders']" :series="$chart['orders']" :foot="$stats['total'].' au total'" />
    <x-kpi icon="basket3" tone="warn" label="Panier moyen" :value="$kpi['avg']" suffix=" FCFA" :trend="$trends['avg']" foot="par commande" />
    <x-kpi icon="star-fill" tone="ok" label="Note de la boutique" :value="$me->seller_rating_count ? number_format($me->seller_rating_avg, 1, ',', '') : '—'" :suffix="$me->seller_rating_count ? ' / 5' : ''" :foot="$me->seller_rating_count.' avis clients'" />
</div>

{{-- Graphiques --}}
<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="panel rise">
            <div class="panel-head">
                <div><h3 class="panel-title"><i class="bi bi-graph-up-arrow"></i>Ventes &amp; commandes</h3><div class="panel-sub">{{ $rangeLabel }}</div></div>
                <div class="range">@foreach([7 => '7 j', 30 => '30 j', 90 => '90 j'] as $k => $l)<a href="{{ route('vendeur.dashboard', ['range' => $k]) }}" class="{{ $range === $k ? 'on' : '' }}">{{ $l }}</a>@endforeach</div>
            </div>
            <div class="panel-body"><div class="chart-box skeleton" data-ready><canvas id="revChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-xl-4 d-flex flex-column gap-4">
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-pie-chart"></i>Répartition</h3></div>
            <div class="panel-body">
                @if($total > 0)<div class="chart-box sm skeleton" data-ready><canvas id="statusChart"></canvas></div><div class="legend" id="statusLegend"></div>
                @else<div class="empty-mini"><i class="bi bi-pie-chart"></i>Les statistiques apparaîtront avec vos premières commandes.</div>@endif
            </div>
        </div>
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-heart-pulse"></i>Santé de la boutique</h3></div>
            <div class="panel-body d-flex align-items-center gap-3">
                <x-ring :percent="$deliveredRate" label="livrées" tone="ok" />
                <div class="small flex-grow-1">
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">Produits</span><b>{{ $stats['products'] }}</b></div>
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">En rupture</span><b class="{{ $stats['out'] ? 'text-warning' : '' }}">{{ $stats['out'] }}</b></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Incidents</span><b class="{{ $stats['incidents'] ? 'text-danger' : '' }}">{{ $stats['incidents'] }}</b></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Commandes, meilleurs produits, produits en rupture --}}
<div class="row g-4">
    <div class="col-lg-7">
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-receipt"></i>Dernières commandes<span class="live-dot ms-2">En direct</span></h3><a href="{{ route('vendeur.orders.index') }}" class="small fw-bold">Tout voir</a></div>
            @forelse($recentOrders as $o)
                <a href="{{ route('vendeur.orders.show', $o) }}" class="oc">
                    <x-avatar :user="$o->user" />
                    <div class="oc-main"><b>{{ $o->customer_name }}</b><small>{{ $o->order_number }} · {{ $o->created_at->diffForHumans() }}</small></div>
                    <div class="oc-end"><x-status-badge :status="$o->status" /><b>{{ $o->formatted_total }}</b></div>
                </a>
            @empty
                <div class="empty-mini"><i class="bi bi-receipt"></i>Aucune commande pour l'instant.</div>
            @endforelse
        </div>
    </div>
    <div class="col-lg-5 d-flex flex-column gap-4">
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-trophy"></i>Produits les plus vendus</h3></div>
            @php $maxQty = max(1, (int) $topProducts->max('qty')); @endphp
            @forelse($topProducts as $i => $t)
                <div class="lb-row">
                    <span class="lb-rank">{{ $i + 1 }}</span>
                    <div class="lb-main"><div class="lb-name">{{ $t->name }}</div><div class="lb-meta">{{ $t->qty }} vendu(s)</div><div class="lb-bar"><span style="--w:{{ round($t->qty / $maxQty * 100) }}%"></span></div></div>
                    <span class="lb-val">{{ \App\Support\Stats::money($t->revenue) }}</span>
                </div>
            @empty
                <div class="empty-mini"><i class="bi bi-trophy"></i>Pas encore de ventes.</div>
            @endforelse
        </div>
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-box-seam"></i>Produits en rupture</h3><span class="panel-sub">à remettre en vente</span></div>
            @forelse($outOfStock as $p)
                <form action="{{ route('vendeur.products.availability', $p) }}" method="POST" class="d-flex align-items-center gap-2 px-3 py-2 border-top" data-no-loading>
                    @csrf @method('PATCH')
                    <img class="thumb" src="{{ $p->thumb_url }}" alt="" style="width:38px;height:38px">
                    <div class="flex-grow-1 text-truncate small fw-bold">{{ $p->name }}</div>
                    <button class="pill-btn" title="Marquer comme disponible"><i class="bi bi-check-lg me-1"></i>Disponible</button>
                </form>
            @empty
                <div class="empty-mini"><i class="bi bi-check2-circle"></i>Tous vos produits sont disponibles.</div>
            @endforelse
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
