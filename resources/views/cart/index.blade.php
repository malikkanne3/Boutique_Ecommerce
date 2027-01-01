@extends('layouts.app')
@section('title', 'Mon panier')

@section('content')
<div class="container cart-page" style="max-width:1140px">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h1 class="fw-bold mb-0" style="letter-spacing:-.03em"><i class="bi bi-cart3 text-accent me-2"></i>Mon panier</h1>
        <div class="step-dots"><span class="on"><span class="n">1</span> Panier</span><i class="bi bi-chevron-right"></i><span><span class="n">2</span> Livraison &amp; paiement</span><i class="bi bi-chevron-right"></i><span><span class="n">3</span> Confirmation</span></div>
    </div>

    @if($items->isEmpty())
        <div class="card-ui"><x-empty-state icon="cart-x" title="Votre panier est vide" text="Ajoutez des produits pour commencer vos achats.">
            <a href="{{ route('shop.index') }}" class="btn btn-primary px-4">Découvrir la boutique</a></x-empty-state></div>
    @else
    <div class="row g-4">
        <div class="col-lg-8">
            @foreach($groups as $sellerKey => $lines)
                @php $seller = $lines->first()->product->seller; $groupTotal = $lines->sum('subtotal'); @endphp
                <div class="card-ui mb-3 overflow-hidden rise">
                    <div class="px-3 py-2 d-flex align-items-center justify-content-between" style="background:var(--accent-soft)">
                        <span class="fw-bold small" style="color:var(--accent)">
                            @if($seller)<x-avatar :user="$seller" size="xs" />@else<i class="bi bi-shop"></i>@endif
                            <span class="ms-1">Expédié par {{ $lines->first()->product->seller_name }}</span>
                        </span>
                        <span class="small fw-bold">{{ number_format($groupTotal, 0, ',', ' ') }} FCFA</span>
                    </div>
                    @foreach($lines as $line)
                        @php $p = $line->product; $v = $line->variant; @endphp
                        <div class="cart-line">
                            <a href="{{ route('shop.show', $p) }}"><img src="{{ $p->thumb_url }}" alt="{{ $p->name }}"></a>
                            <div class="flex-grow-1">
                                <a href="{{ route('shop.show', $p) }}" class="fw-bold text-dark">{{ $p->name }}</a>
                                @if($v)<div class="mt-1">@if($v->size)<span class="var-chip"><i class="bi bi-rulers"></i> {{ $v->size }}</span>@endif @if($v->color)<span class="var-chip"><i class="bi bi-palette"></i> {{ $v->color }}</span>@endif</div>@endif
                                <div class="text-muted small mt-1">
                                    {{ number_format($line->unit_price, 0, ',', ' ') }} FCFA l'unité
                                    @if($line->unit_price < (float) $p->price)<span class="price-old">{{ $p->formatted_original_price }}</span>@endif
                                </div>
                                @if($p->bulk_min_qty && $p->bulk_percent && $line->quantity < $p->bulk_min_qty)
                                    <div class="small mt-1" style="color:var(--accent)"><i class="bi bi-stack"></i> Ajoutez {{ $p->bulk_min_qty - $line->quantity }} unité(s) de plus pour -{{ $p->bulk_percent }}%</div>
                                @endif
                                <form action="{{ route('cart.update', $p) }}" method="POST" class="mt-2" data-no-loading>
                                    @csrf <input type="hidden" name="variant" value="{{ $v ? $v->id : 0 }}">
                                    <div class="qty" data-qty data-qty-submit>
                                        <button type="button" data-qty-minus>−</button>
                                        <input type="number" name="quantity" value="{{ $line->quantity }}" min="1" max="{{ \App\Support\Cart::MAX_QTY }}" onchange="this.form.submit()">
                                        <button type="button" data-qty-plus>+</button>
                                    </div>
                                </form>
                            </div>
                            <div class="text-end cart-line-side">
                                <div class="fw-bold">{{ number_format($line->subtotal, 0, ',', ' ') }} FCFA</div>
                                <form action="{{ route('cart.remove', $p) }}" method="POST" class="mt-2" data-no-loading>@csrf <input type="hidden" name="variant" value="{{ $v ? $v->id : 0 }}">
                                    <button class="btn btn-sm text-danger p-0" title="Retirer"><i class="bi bi-trash3"></i> Retirer</button></form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <form action="{{ route('cart.clear') }}" method="POST" data-confirm="Vider tout le panier ?">@csrf
                <button class="btn btn-sm btn-soft"><i class="bi bi-x-circle me-1"></i>Vider le panier</button></form>
        </div>

        <div class="col-lg-4">
            <div class="card-ui p-4 sum-card">
                <h5 class="fw-bold mb-3">Récapitulatif</h5>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Articles</span><b>{{ $items->sum('quantity') }}</b></div>
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Vendeurs</span><b>{{ $groups->count() }}</b></div>
                @if($savings > 0)<div class="d-flex justify-content-between mb-2"><span class="text-muted">Vous économisez</span><b class="text-success">- {{ number_format($savings, 0, ',', ' ') }} FCFA</b></div>@endif
                <div class="d-flex justify-content-between mb-2"><span class="text-muted">Livraison</span><b>{{ \App\Models\DeliveryZone::active()->exists() ? 'Selon votre zone (étape suivante)' : 'À convenir' }}</b></div>
                @if($groups->count() > 1)<div class="alert alert-info small py-2 mt-3"><i class="bi bi-info-circle me-1"></i>Vos articles viennent de {{ $groups->count() }} vendeurs : {{ $groups->count() }} commandes seront créées.</div>@endif
                <hr>
                @if(\App\Support\CartCoupon::available())
                    @auth
                        @if($coupon)
                            <div class="d-flex justify-content-between align-items-center small mb-1"><span class="text-muted"><i class="bi bi-ticket-perforated me-1"></i>Code <b>{{ $coupon->code }}</b> ({{ $coupon->label }})</span><b class="text-success">- {{ number_format($discount, 0, ',', ' ') }} FCFA</b></div>
                            <form action="{{ route('coupon.remove') }}" method="POST" class="mb-3">@csrf @method('DELETE')<button class="btn btn-link btn-sm p-0 text-danger" data-no-loading>Retirer le code</button></form>
                        @else
                            <form action="{{ route('coupon.apply') }}" method="POST" class="coupon-form mb-1">@csrf
                                <input type="text" name="code" class="form-control" placeholder="Code promo" maxlength="40" autocomplete="off" autocapitalize="characters" aria-label="Code promo"><button class="btn btn-soft" data-no-loading>Appliquer</button></form>
                            @if($couponError)<div class="small text-danger mb-2"><i class="bi bi-exclamation-circle me-1"></i>{{ $couponError }}</div>@endif
                            <div class="mb-3"></div>
                        @endif
                    @else
                        <div class="small text-muted mb-3"><i class="bi bi-ticket-perforated me-1"></i>Un code promo ? <a href="{{ route('login') }}" class="fw-bold">Connectez-vous</a> pour l'utiliser.</div>
                    @endauth
                @endif
                <div class="d-flex justify-content-between align-items-center mb-3"><span class="fw-bold">Total</span><span class="fs-4 fw-bold text-accent">{{ number_format(max(0, $total - ($discount ?? 0)), 0, ',', ' ') }} FCFA</span></div>
                <a href="{{ route('checkout.index') }}" class="btn btn-primary btn-lg w-100">Commander <i class="bi bi-arrow-right ms-1"></i></a>
                <a href="{{ route('shop.index') }}" class="btn btn-soft w-100 mt-2">Continuer mes achats</a>
                <ul class="list-unstyled small text-muted mt-3 mb-0">
                    <li class="mb-1"><i class="bi bi-shield-check text-accent me-1"></i>Paiement par Wave ou Orange Money</li>
                    <li class="mb-1"><i class="bi bi-geo-alt text-accent me-1"></i>Livraison à votre adresse ou position exacte</li>
                    <li><i class="bi bi-arrow-repeat text-accent me-1"></i>Annulation tant que non confirmée</li>
                </ul>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
