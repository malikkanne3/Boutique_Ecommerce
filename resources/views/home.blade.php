@extends('layouts.app')
@section('title', 'Accueil')

@section('content')
<div class="container" style="max-width:1240px">

    {{-- AFFICHES PROMO (Noël, Pâques, Tabaski…) gérées par l'administration --}}
    @include('partials.poster-carousel')

    {{-- HERO --}}
    <div class="ac-top">
    @php $slides = $featured->take(4); @endphp
    <section class="hm-stage">
        <div>
            <h1>Le shopping sénégalais, livré chez vous.</h1>
            <p>Trouvez les articles des vendeurs locaux et suivez votre commande jusqu’à votre porte.</p>
            <a href="{{ route('shop.index') }}" class="go">Découvrir la boutique</a>
        </div>
        @if($slides->count())
        <div>
            <div class="hm-show">
                @foreach($slides as $p)
                    <a href="{{ route('shop.show', $p) }}" class="hm-slide {{ $loop->first ? 'on' : '' }}">
                        <img src="{{ $p->image_url }}" alt="{{ $p->name }}">
                        <span><em class="text-truncate fst-normal">{{ $p->name }}</em><em class="fst-normal text-nowrap">{{ $p->formatted_price }}</em></span>
                    </a>
                @endforeach
            </div>
            <div class="hm-dots">@foreach($slides as $p)<button type="button" class="{{ $loop->first ? 'on' : '' }}" aria-label="Article {{ $loop->iteration }}"></button>@endforeach</div>
        </div>
        @endif
    </section>
    <aside>
        <a href="{{ route('shop.index') }}" class="ac-promo a"><i class="bi bi-percent"></i><b>Les bonnes affaires</b><span>Voir la boutique →</span></a>
        <a href="{{ auth()->user()?->role === 'vendeur' ? auth()->user()->dashboardUrl() : route('register', ['type' => 'vendeur']) }}" class="ac-promo b"><i class="bi bi-shop"></i><b>Vendez sur E-Shop SN</b><span>Ouvrir ma boutique →</span></a>
    </aside>
    </div>

    {{-- CATÉGORIES --}}
    <nav class="ac-cats" aria-label="Catégories">
        @foreach($categories as $cat)
            <a href="{{ route('shop.index', ['category' => $cat->slug]) }}"><span>@if($cat->image_url)<img src="{{ $cat->image_url }}" alt="" loading="lazy">@else<i class="bi bi-tag"></i>@endif</span>{{ $cat->name }}</a>
        @endforeach
    </nav>

    <div class="trust rise">
        <div><i class="bi bi-truck"></i><span><b>Livraison rapide</b><small>Suivi en temps réel</small></span></div>
        <div><i class="bi bi-shield-check"></i><span><b>Vendeurs vérifiés</b><small>Achat en confiance</small></span></div>
        <div><i class="bi bi-chat-heart"></i><span><b>Messagerie intégrée</b><small>Parlez au vendeur</small></span></div>
        <div><i class="bi bi-arrow-repeat"></i><span><b>Annulation facile</b><small>Tant que non confirmée</small></span></div>
    </div>

    @include('partials.affiches')

    @include('partials.rail', ['title' => 'Les plus vendus', 'items' => \App\Support\BestSellers::get(), 'ranked' => true])

    @php $tiles = $categories->filter(fn ($c) => $c->products_count > 0 && $c->image_url)->sortByDesc('products_count')->take(5); @endphp
    @if($tiles->count() >= 3)
        <div class="section-head"><h2>Trouvez votre style</h2></div>
        <div class="fx-mosaic">
            @foreach($tiles as $c)
                <a href="{{ route('shop.index', ['category' => $c->slug]) }}"><img src="{{ $c->image_url }}" alt="" loading="lazy"><span>{{ $c->name }}</span></a>
            @endforeach
        </div>
    @endif

    @include('partials.rail', ['title' => 'Les promos du moment', 'items' => $promos])

    {{-- NOUVEAUTÉS --}}
    <div class="section-head"><h2>Les dernières nouveautés</h2><a href="{{ route('shop.index') }}" class="fw-bold small">Voir plus <i class="bi bi-arrow-right"></i></a></div>
    <div class="hm-tabs">
        <button type="button" class="on" data-f="">Tout</button>
        @foreach($featured->pluck('category')->filter()->unique('id') as $c)<button type="button" data-f="{{ $c->id }}">{{ $c->name }}</button>@endforeach
    </div>
    <div class="row g-3">
        @forelse($featured as $product)
            <div class="col-6 col-md-4 col-xl-3" data-cat="{{ $product->category_id }}"><x-product-card :product="$product" /></div>
        @empty
            <div class="col-12"><x-empty-state icon="box-seam" title="Aucun produit pour le moment" text="Revenez bientôt, de nouveaux articles arrivent !" /></div>
        @endforelse
    </div>

    @if($recent->count())
        <div class="section-head"><h2>Reprenez où vous en étiez</h2></div>
        <div class="row g-3">@foreach($recent as $product)<div class="col-6 col-md-4 col-lg-2"><x-product-card :product="$product" /></div>@endforeach</div>
    @endif

    {{-- BOUTIQUES --}}
    @if($shops->count())
        <div class="section-head"><h2>Nos vendeurs</h2></div>
        <div class="row g-3">
            @foreach($shops as $shop)
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="{{ route('shops.show', $shop) }}" class="shop-card">
                        <div class="d-flex justify-content-center mb-2"><x-avatar :user="$shop" size="lg" /></div>
                        <div class="fw-bold small text-truncate">{{ $shop->display_name }}</div>
                        <small class="text-muted">{{ $shop->products_count }} produit(s)</small>
                    </a>
                </div>
            @endforeach
        </div>
    @endif

    @if($newProducts->count())
        <div class="section-head"><h2>À ne pas manquer</h2></div>
        <div class="row g-3">
            @foreach($newProducts as $product)
                <div class="col-6 col-md-4 col-xl-3"><x-product-card :product="$product" /></div>
            @endforeach
        </div>
    @endif

    <div class="section-head"><h2>Commander en trois étapes</h2></div>
    <ol class="hm-steps">
        <li><i class="bi bi-search"></i><b>Choisissez</b><span>Parcourez les boutiques et ajoutez vos articles au panier.</span></li>
        <li><i class="bi bi-bag-check"></i><b>Commandez</b><span>Indiquez votre adresse et validez votre commande.</span></li>
        <li><i class="bi bi-truck"></i><b>Recevez</b><span>Suivez la livraison depuis votre espace.</span></li>
    </ol>

    @guest
    <section class="card-ui p-4 p-md-5 mt-5 text-center">
        <h3 class="fw-bold">Vous avez des produits à vendre ?</h3>
        <p class="text-muted mb-4">Ouvrez votre boutique gratuitement, gérez vos produits, vos commandes et vos livraisons depuis un seul tableau de bord.</p>
        <a href="{{ route('register', ['type' => 'vendeur']) }}" class="btn btn-primary btn-lg px-5">Ouvrir ma boutique</a>
    </section>
    @endguest
</div>
@endsection
