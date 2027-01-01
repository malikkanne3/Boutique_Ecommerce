@php
    $imgs = $categories->filter(fn ($c) => $c->image_url && $c->products_count > 0)->sortByDesc('products_count')->take(3)->values();
    $styles = [['c1', 'Nouveau chez nous', 'Découvrez'], ['c2', 'Votre style, votre choix', 'Explorez'], ['c3', 'Livré jusqu’à votre porte', 'Commandez']];
@endphp
@if($imgs->count())
    <div class="section-head"><h2>À l’affiche</h2></div>
    <div class="af-row">
        @foreach($imgs as $i => $c)
            @php [$class, $slogan, $action] = $styles[$i]; @endphp
            <a href="{{ route('shop.index', ['category' => $c->slug]) }}" class="af {{ $class }}">
                <span class="af-ring"></span>
                <span class="af-text"><small>{{ $slogan }}</small><b>{{ $c->name }}</b><em>{{ $action }} <i class="bi bi-arrow-right"></i></em></span>
                <img src="{{ $c->image_url }}" alt="" loading="lazy">
            </a>
        @endforeach
    </div>
@endif
<div class="af-stats">
    <div><b data-count="{{ $categories->sum('products_count') }}">{{ $categories->sum('products_count') }}</b><span>produits en ligne</span></div>
    <div><b data-count="{{ $categories->count() }}">{{ $categories->count() }}</b><span>catégories</span></div>
    <div><b data-count="{{ \App\Models\User::where('role', 'vendeur')->where('status', 'active')->count() }}">{{ \App\Models\User::where('role', 'vendeur')->where('status', 'active')->count() }}</b><span>vendeurs actifs</span></div>
</div>
