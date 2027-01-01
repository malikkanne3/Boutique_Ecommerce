@php
    $all = \App\Models\Product::active()->available()->with(['category', 'seller', 'variants']);
    $promos = (clone $all)->latest()->take(60)->get()->filter(fn ($p) => $p->is_on_sale)->take(10)->values();
    $fresh = (clone $all)->latest()->take(10)->get();
    $certified = \App\Models\User::where('role', 'vendeur')->where('is_verified', true)->take(8)->get();
@endphp
@include('partials.poster-carousel')
<div class="sm-perks">
    <div><i class="bi bi-truck"></i><b>Livraison suivie</b><span>Position exacte ou zone</span></div>
    <div><i class="bi bi-wallet2"></i><b>Wave · Orange Money</b><span>Paiement mobile</span></div>
    <div><i class="bi bi-patch-check"></i><b>Boutiques certifiées</b><span>Validées par l’équipe</span></div>
    <div><i class="bi bi-chat-dots"></i><b>Besoin d’aide ?</b><span>ShopIA vous répond</span></div>
</div>
@include('partials.rail', ['title' => 'Les promos du moment', 'items' => $promos])
@include('partials.rail', ['title' => 'Les plus vendus', 'items' => \App\Support\BestSellers::get(10), 'ranked' => true])
@if($certified->count())
    <div class="section-head"><h2>Boutiques certifiées</h2></div>
    <div class="sm-shops">
        @foreach($certified as $s)
            <a href="{{ route('shop.index', ['seller' => $s->id]) }}"><x-avatar :user="$s" /><b>{{ $s->display_name }}</b><span><i class="bi bi-patch-check-fill"></i> Vérifiée</span></a>
        @endforeach
    </div>
@endif
@include('partials.rail', ['title' => 'Tout juste arrivés', 'items' => $fresh])
@include('partials.discover')
<div class="section-head"><h2>Tous les articles</h2></div>
