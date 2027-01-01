@if($items->count())
    <div class="section-head"><h2>{{ $title }}</h2><span class="ac-nav"><button type="button" data-rail="-1" aria-label="Précédent"><i class="bi bi-chevron-left"></i></button><button type="button" data-rail="1" aria-label="Suivant"><i class="bi bi-chevron-right"></i></button></span></div>
    <div class="ac-rail {{ ($ranked ?? false) ? 'ranked' : '' }}">@foreach($items as $product)<div><x-product-card :product="$product" /></div>@endforeach</div>
@endif
