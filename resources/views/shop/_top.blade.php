@php
    $url = fn (array $add, array $drop = []) => route('shop.index', array_merge(request()->except(array_merge(['page'], $drop)), $add));
    $current = $categories->firstWhere('slug', request('category'));
    $active = collect([
        'search' => request('search') ? '« '.request('search').' »' : null,
        'category' => $current?->name,
        'min' => request('min') ? 'Dès '.number_format((int) request('min'), 0, ',', ' ').' FCFA' : null,
        'max' => request('max') ? 'Jusqu’à '.number_format((int) request('max'), 0, ',', ' ').' FCFA' : null,
        'city' => request('city'),
        'seller' => request('seller') ? $sellers->firstWhere('id', (int) request('seller'))?->display_name : null,
    ])->filter();
@endphp
<section class="sk-hero" style="--c: {{ $current?->theme_color ?? '#7c3aed' }};@if($current?->image_url) --sk:url('{{ $current->image_url }}'); @endif">
    <small>La boutique E-Shop SN</small>
    <h2>{{ $current->name ?? 'Tout ce qu’il vous faut, chez les vendeurs d’ici' }}</h2>
    <form action="{{ route('shop.index') }}" class="sk-search">
        <i class="bi bi-search"></i>
        @if($current)<input type="hidden" name="category" value="{{ $current->slug }}">@endif
        <input name="search" value="{{ request('search') }}" @if($current) data-category="{{ $current->slug }}" @endif placeholder="{{ $current ? 'Chercher dans '.$current->name : 'Que cherchez-vous ?' }}" aria-label="Rechercher">
        <button>Chercher</button>
    </form>
</section>
<nav class="sk-cats" aria-label="Catégories">
    <a href="{{ $url([], ['category']) }}" class="{{ $current ? '' : 'on' }}"><span><i class="bi bi-grid-fill"></i></span>Tout</a>
    @foreach($categories as $c)
        <a href="{{ $url(['category' => $c->slug]) }}" style="--c: {{ $c->theme_color }}" class="{{ $current?->id === $c->id ? 'on' : '' }}"><span>@if($c->image_url)<img src="{{ $c->image_url }}" alt="" loading="lazy">@else<i class="bi bi-tag"></i>@endif</span>{{ $c->name }}</a>
    @endforeach
</nav>
<div class="sk-bar">
    <div class="sk-pills">
        @foreach([5000, 15000, 50000] as $max)
            <a href="{{ $url(['max' => $max], ['min']) }}" class="{{ (int) request('max') === $max ? 'on' : '' }}">Moins de {{ number_format($max, 0, ',', ' ') }} F</a>
        @endforeach
    </div>
    <div class="sk-view" role="group" aria-label="Affichage">
        <button type="button" data-view="grid" aria-label="Grille"><i class="bi bi-grid-3x3-gap-fill"></i></button>
        <button type="button" data-view="list" aria-label="Liste"><i class="bi bi-list-ul"></i></button>
    </div>
</div>
@if($active->count())
    <div class="sk-active">
        @foreach($active as $key => $label)<a href="{{ $url([], [$key]) }}">{{ $label }} <i class="bi bi-x-lg"></i></a>@endforeach
        <a href="{{ route('shop.index') }}" class="all">Tout effacer</a>
    </div>
@endif
@if(! request()->hasAny(['search', 'category', 'seller', 'min', 'max', 'city', 'page', 'sort']))
    @include('shop._more')
@endif
<dialog class="sk-quick">
    <button type="button" class="x" aria-label="Fermer">×</button>
    <img alt="">
    <div><h3></h3><b></b><a class="btn btn-primary w-100">Voir le produit</a></div>
</dialog>
