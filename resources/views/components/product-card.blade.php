@props(['product'])
@php $hasVariants = $product->variants->isNotEmpty(); $isFav = \App\Support\Favorites::has($product->id); @endphp
<div class="pcard h-100">
    <div class="pcard-media">
        <a href="{{ route('shop.show', $product) }}" class="pcard-img">
            <img src="{{ $product->thumb_url }}" alt="{{ $product->name }}" loading="lazy">
            @if($product->is_on_sale)<span class="pcard-tag tag-sale">-{{ $product->discount_percent }}%</span>@endif
            @unless($product->is_available && $product->has_available_option)<span class="pcard-tag tag-out">En rupture</span>@endunless
            @if(isset($product->gallery[1]))<img class="alt" src="{{ $product->gallery[1] }}" alt="" loading="lazy">@endif
            @if(! $product->is_on_sale && $product->created_at?->gt(now()->subDays(14)))<span class="pcard-new">Nouveau</span>@endif
            <span class="pcard-cat">{{ $product->category?->name }}</span>
        </a>
        @auth
            <form action="{{ route('favorites.toggle', $product) }}" method="POST" data-no-loading>@csrf
                <button class="pcard-fav {{ $isFav ? 'on' : '' }}" title="{{ $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' }}" aria-label="Favori"><i class="bi bi-heart{{ $isFav ? '-fill' : '' }}"></i></button></form>
        @else
            <a href="{{ route('login') }}" class="pcard-fav" title="Connectez-vous pour ajouter aux favoris"><i class="bi bi-heart"></i></a>
        @endauth
    </div>
    <div class="pcard-body">
        <a href="{{ route('shop.show', $product) }}" class="pcard-name">{{ $product->name }}</a>
        <div class="pcard-seller d-flex align-items-center gap-1">
            @if($product->seller)<x-avatar :user="$product->seller" size="xs" />@else<i class="bi bi-shop"></i>@endif
            <span class="text-truncate">{{ $product->seller_name }}</span>
            @if($product->seller?->is_verified)<i class="bi bi-patch-check-fill pcard-ok" title="Boutique vérifiée"></i>@endif
        </div>
        @if($product->low_stock_label)<div class="small fw-bold text-warning mt-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ $product->low_stock_label }}</div>@endif
        @if($product->rating_count > 0)<div class="mt-1"><x-stars :value="$product->rating_avg" :count="$product->rating_count" size=".8rem" /></div>@endif
        @php $sold = \App\Support\BestSellers::sold($product->id); @endphp
        @if($sold > 0)<div class="pcard-sold"><i class="bi bi-fire"></i> {{ $sold }} vendu(s)</div>@endif
        @if($product->is_on_sale)<div class="pcard-save">Vous économisez {{ number_format((float) $product->price - $product->current_price, 0, ',', ' ') }} FCFA</div>@endif
        @if($hasVariants)
            <div class="small text-muted mt-1">
                @if($product->sizes->isNotEmpty())<i class="bi bi-rulers"></i> {{ $product->sizes->count() }} taille(s)@endif
                @if($product->colors->isNotEmpty())<i class="bi bi-palette ms-1"></i> {{ $product->colors->count() }} couleur(s)@endif
            </div>
        @endif
        @if($product->is_on_sale && $product->discount_ends_at && $product->discount_ends_at->lt(now()->addDays(7)))<div class="mt-2"><span class="promo-count" data-countdown="{{ $product->discount_ends_at->toIso8601String() }}" data-countdown-hide="1"><i class="bi bi-lightning-charge-fill"></i><b>…</b></span></div>@endif
        <div class="d-flex align-items-center justify-content-between mt-auto pt-2">
            <span class="pcard-price">{{ $product->formatted_price }}@if($product->is_on_sale)<span class="price-old">{{ $product->formatted_original_price }}</span>@endif</span>
            @if($hasVariants)
                <a href="{{ route('shop.show', $product) }}" class="pcard-add" title="Choisir taille / couleur"><i class="bi bi-sliders"></i></a>
            @elseif(auth()->check() && $product->seller_id && (int) $product->seller_id === (int) auth()->id())
                <span class="pcard-add" style="opacity:.45;cursor:not-allowed" title="C'est votre produit"><i class="bi bi-shop"></i></span>
            @else
                <form action="{{ route('cart.add', $product) }}" method="POST">
                    @csrf
                    <button class="pcard-add" title="Ajouter au panier" data-no-loading><i class="bi bi-cart-plus"></i></button>
                </form>
            @endif
        </div>
    </div>
</div>
