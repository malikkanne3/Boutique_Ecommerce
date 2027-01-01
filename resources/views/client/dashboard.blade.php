@extends('layouts.dashboard')
@section('title', 'Mon espace')

@section('content')
@php
    $user = auth()->user();
    $first = \Illuminate\Support\Str::before($user->name, ' ');
    $h = (int) now()->format('H');
    $hello = $h < 12 ? 'Bonjour' : ($h < 18 ? 'Bon après-midi' : 'Bonsoir');
@endphp

<section class="hero-app rise">
    <div class="hero-date"><i class="bi bi-calendar3 me-1"></i>{{ \App\Support\Stats::today() }}</div>
    <h2>{{ $hello }} {{ $first }} 👋</h2>
    <p>{{ $stats['active'] > 0 ? 'Vous avez '.$stats['active'].' commande(s) en cours : suivez-les en direct ci-dessous.' : 'Prêt pour une nouvelle découverte ? Des centaines de produits vous attendent.' }}</p>
    <form action="{{ route('shop.index') }}" method="GET" class="hero-search" data-no-loading>
        <input type="search" name="search" placeholder="Que cherchez-vous aujourd'hui ?" aria-label="Rechercher un produit"><button>Rechercher</button>
    </form>
    <div class="hero-chips">
        <a href="{{ route('orders.index', ['status' => 'active']) }}" class="hero-chip"><i class="bi bi-truck"></i>{{ $stats['active'] }} en cours</a>
        <a href="{{ route('favorites.index') }}" class="hero-chip"><i class="bi bi-heart"></i>{{ $stats['favorites'] }} favori(s)</a>
        <a href="{{ route('cart.index') }}" class="hero-chip"><i class="bi bi-cart3"></i>{{ $stats['cart'] }} dans le panier</a>
    </div>
</section>

<nav class="fx-quick" aria-label="Accès rapides">
    @foreach([['shop.index', 'shop', 'Boutique'], ['orders.index', 'box-seam', 'Mes commandes'], ['favorites.index', 'heart', 'Mes favoris'], ['cart.index', 'cart3', 'Panier'], ['eshopai', 'robot', \App\Support\Bot::name()]] as [$r, $icon, $label])
        <a href="{{ route($r) }}"><i class="bi bi-{{ $icon }}"></i>{{ $label }}</a>
    @endforeach
</nav>
@include('partials.rail', ['title' => 'Les plus vendus', 'items' => \App\Support\BestSellers::get(8), 'ranked' => true])

<div class="kpi-grid stagger">
    <x-kpi icon="box-seam" label="Commandes" :value="$stats['orders']" :series="$sparkOrders" foot="depuis votre inscription" />
    <x-kpi icon="truck" tone="info" label="En cours" :value="$stats['active']" foot="préparation ou livraison" />
    <x-kpi icon="bag-check" tone="ok" label="Livrées" :value="$stats['delivered']" foot="commandes reçues" />
    <x-kpi icon="wallet2" tone="warn" label="Total dépensé" :value="$stats['spent']" suffix=" FCFA" :series="$sparkSpend" foot="hors commandes annulées" />
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7 d-flex flex-column gap-4">
        @if($tracking)
            <div class="panel rise">
                <div class="panel-head"><h3 class="panel-title"><i class="bi bi-geo-alt"></i>Suivi de ma commande<span class="live-dot ms-2">En direct</span></h3><a href="{{ route('orders.show', $tracking) }}" class="pill-btn">Détails</a></div>
                <div class="panel-body">
                    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3"><span class="mono">{{ $tracking->order_number }}</span><b>{{ $tracking->formatted_total }}</b></div>
                    <x-order-steps :order="$tracking" />
                    <div class="d-flex flex-wrap gap-3 small text-muted mt-3">
                        <span><i class="bi bi-shop me-1"></i>{{ $tracking->seller_name }}</span>
                        @if($tracking->livreur)<span><i class="bi bi-truck me-1"></i>Livreur : {{ $tracking->livreur->name }}</span>@endif
                        @if($tracking->status === 'delivering' && $tracking->delivery_code)<span class="pill pill-ok"><i class="bi bi-shield-lock"></i> Code : {{ $tracking->delivery_code }}</span>@endif
                    </div>
                </div>
            </div>
        @else
            <div class="panel rise">
                <div class="panel-body pt-4 text-center">
                    <div class="empty-mini"><i class="bi bi-bag-heart"></i><b class="d-block text-body mb-1">Aucune commande en cours</b>Découvrez nos nouveautés et passez votre première commande.</div>
                    <a href="{{ route('shop.index') }}" class="btn btn-primary mb-2"><i class="bi bi-bag-plus me-1"></i>Parcourir la boutique</a>
                </div>
            </div>
        @endif

        <div class="panel rise">
            <div class="panel-head"><div><h3 class="panel-title"><i class="bi bi-bar-chart"></i>Mes dépenses</h3><div class="panel-sub">6 derniers mois</div></div></div>
            <div class="panel-body"><div class="chart-box sm skeleton" data-ready><canvas id="spendChart"></canvas></div></div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel rise">
            <div class="panel-head"><h3 class="panel-title"><i class="bi bi-receipt"></i>Mes dernières commandes</h3><a href="{{ route('orders.index') }}" class="small fw-bold">Tout voir</a></div>
            @forelse($recent as $order)
                <a href="{{ route('orders.show', $order) }}" class="oc">
                    <div class="d-flex flex-shrink-0">@foreach($order->products->take(2) as $p)<img class="thumb" style="margin-left:-8px;border:2px solid var(--surface)" src="{{ $p->image_url }}" alt="">@endforeach</div>
                    <div class="oc-main"><b class="mono">{{ $order->order_number }}</b><small>{{ $order->created_at->format('d/m/Y') }} · {{ $order->seller_name }}</small></div>
                    <div class="oc-end"><x-status-badge :status="$order->status" /><b>{{ $order->formatted_total }}</b></div>
                </a>
            @empty
                <div class="empty-mini"><i class="bi bi-bag"></i>Votre première commande apparaîtra ici.</div>
            @endforelse
        </div>
    </div>
</div>

@if($recentlyViewed->count())
    <div class="panel rise mb-4">
        <div class="panel-head"><h3 class="panel-title"><i class="bi bi-clock-history"></i>Récemment consultés</h3></div>
        <div class="panel-body"><div class="carousel-x">@foreach($recentlyViewed as $product)<div><x-product-card :product="$product" /></div>@endforeach</div></div>
    </div>
@endif

<div class="panel rise mb-4">
    <div class="panel-head"><h3 class="panel-title"><i class="bi bi-stars"></i>Recommandé pour vous</h3><a href="{{ route('shop.index') }}" class="small fw-bold">Voir la boutique</a></div>
    <div class="panel-body"><div class="row g-3">@foreach($suggestions as $product)<div class="col-6 col-md-3"><x-product-card :product="$product" /></div>@endforeach</div></div>
</div>

@include('partials.dash-extras')
@endsection

@push('scripts')
    @include('partials.charts2')
@endpush
