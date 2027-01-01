{{-- Carte de mission : $order, $mode = 'accept' | 'ongoing' | 'done' --}}
@php
    $isDone = $mode === 'done';
    $tel    = preg_replace('/[^0-9+]/', '', (string) $order->customer_phone);
    $km     = $order->getAttribute('distance_km');
@endphp

@if($isDone)
    <article class="mission mission-done rise">
        <div class="d-flex justify-content-between gap-3">
            <div class="min-w-0">
                <div class="mono">{{ $order->order_number }}</div>
                <div class="small text-muted">{{ $order->customer_name }} · {{ $order->delivered_at ? $order->delivered_at->format('d/m/Y H:i') : $order->updated_at->format('d/m/Y') }}</div>
                <div class="small text-muted m-clamp mt-1"><i class="bi bi-geo-alt me-1"></i>{{ $order->shipping_address }}</div>
            </div>
            <div class="text-end flex-shrink-0">
                <b class="text-success d-block">+ {{ number_format((int) $order->courier_fee, 0, ',', ' ') }} FCFA</b>
                <small class="text-muted">{{ $order->formatted_total }}</small>
            </div>
        </div>
        @if($order->proof_path)<div class="mt-2"><span class="pill pill-ok"><i class="bi bi-camera"></i> Photo de preuve</span></div>@endif
    </article>
@else
<article class="mission rise">
    <header class="m-head">
        <div class="min-w-0">
            <div class="mono">{{ $order->order_number }}</div>
            <small class="text-muted">Assignée {{ $order->updated_at->diffForHumans() }}</small>
        </div>
        <div class="m-amount">
            @if($order->payment_status === 'paid')
                <b>0 <small>FCFA</small></b>
                <span class="pill pill-ok">Déjà payé · rien à encaisser</span>
            @elseif($order->payment_method === 'cash')
                <b>{{ number_format($order->total_amount, 0, ',', ' ') }} <small>FCFA</small></b>
                <span class="pill pill-warn">À encaisser · {{ $order->payment_label }}</span>
            @else
                <b>{{ number_format($order->total_amount, 0, ',', ' ') }} <small>FCFA</small></b>
                <span class="pill pill-warn">Paiement {{ $order->payment_label }} non confirmé</span>
            @endif
        </div>
    </header>

    <div class="m-body">
        <div class="m-route">
            <div class="m-stop">
                <span class="m-dot from"><i class="bi bi-shop"></i></span>
                <div class="min-w-0"><small>Récupérer chez</small><b>{{ $order->seller_name }}</b>@if($order->seller && $order->seller->address)<p>{{ $order->seller->address }}</p>@endif</div>
            </div>
            <div class="m-link"></div>
            <div class="m-stop">
                <span class="m-dot to"><i class="bi bi-geo-alt-fill"></i></span>
                <div class="min-w-0"><small>Livrer à</small><b>{{ $order->customer_name }}</b><p>{{ $order->shipping_address }}</p>
                    <div class="m-tags">
                        @if($order->has_exact_location)<span class="pill pill-ok"><i class="bi bi-crosshair2"></i> GPS exact</span>@endif
                        @if($km !== null)<span class="pill pill-confirmed"><i class="bi bi-signpost"></i> ≈ {{ $km }} km</span>@endif
                    </div>
                    @if($order->delivery_note)<div class="m-note"><i class="bi bi-sticky me-1"></i>{{ $order->delivery_note }}</div>@endif
                </div>
            </div>
        </div>

        <div class="m-gain">
            <i class="bi bi-coin"></i>
            <div class="min-w-0"><small>Votre gain pour cette course</small>@if($order->delivery_zone)<span>Livraison {{ $order->delivery_zone }} : {{ $order->formatted_delivery_fee }} payés par le client</span>@endif</div>
            <b>{{ number_format($order->courier_earning, 0, ',', ' ') }} FCFA</b>
        </div>
        @if($order->payment_status !== 'paid' && $order->payment_method !== 'cash')
            <div class="m-note"><i class="bi bi-hourglass-split me-1"></i>Paiement non confirmé : contactez le vendeur avant de livrer.</div>
        @endif

        <div class="m-actions">
            <a href="tel:{{ $tel }}" class="m-btn"><i class="bi bi-telephone"></i><span>Appeler</span></a>
            <a href="{{ $order->map_url }}" target="_blank" class="m-btn"><i class="bi bi-map"></i><span>Itinéraire</span></a>
            @if($order->user && auth()->user()->canMessage($order->user))<a href="{{ route('messages.conversation', $order->user) }}" class="m-btn"><i class="bi bi-chat-dots"></i><span>Client</span></a>@endif
            @if($order->seller && auth()->user()->canMessage($order->seller))<a href="{{ route('messages.conversation', $order->seller) }}" class="m-btn"><i class="bi bi-shop"></i><span>Vendeur</span></a>@endif
            <a href="{{ route('orders.delivery_note', $order) }}" target="_blank" class="m-btn"><i class="bi bi-printer"></i><span>Bon</span></a>
        </div>

        <details class="m-items">
            <summary><i class="bi bi-box-seam"></i> {{ $order->products->sum('pivot.quantity') }} article(s) à livrer <span class="m-more">voir</span></summary>
            <ul>
                @foreach($order->products as $p)
                    <li><b>{{ $p->pivot->quantity }}×</b> {{ $p->name }}@if($p->pivot->size || $p->pivot->color) <small class="text-muted">({{ trim($p->pivot->size.' '.$p->pivot->color) }})</small>@endif</li>
                @endforeach
            </ul>
        </details>

        @if($mode === 'accept')
            <div class="m-cta">
                <form action="{{ route('livreur.accepter', $order) }}" method="POST">@csrf<button class="btn btn-primary btn-big w-100"><i class="bi bi-check2-circle me-1"></i>Accepter la mission</button></form>
                <form action="{{ route('livreur.refuser', $order) }}" method="POST" data-confirm="Refuser cette mission ?">@csrf<button class="btn btn-outline-danger btn-big" aria-label="Refuser"><i class="bi bi-x-lg"></i></button></form>
            </div>
        @else
            <form action="{{ route('livreur.livree', $order) }}" method="POST" enctype="multipart/form-data" data-confirm="Confirmer que le colis a bien été remis au client ?">@csrf
                <div class="m-proof">
                    <div class="m-proof-title"><i class="bi bi-shield-check me-1"></i>Preuve de livraison</div>
                    @if($order->delivery_code)
                        <input type="text" name="code" inputmode="numeric" maxlength="4" pattern="[0-9]{4}" class="form-control form-control-lg m-code" placeholder="Code à 4 chiffres du client" autocomplete="off">
                        <div class="m-or">ou</div>
                    @endif
                    <input type="file" name="proof" accept="image/*" capture="environment" class="form-control">
                    <div class="form-text">{{ $order->delivery_code ? 'Photo du colis remis (si le client n\'a pas pu donner son code).' : 'Prenez une photo du colis remis.' }}</div>
                </div>
                <button class="btn btn-primary btn-big w-100"><i class="bi bi-bag-check me-1"></i>Confirmer la livraison</button>
            </form>
        @endif

        <details class="m-incident">
            <summary><i class="bi bi-exclamation-triangle me-1"></i>Signaler un incident</summary>
            <form action="{{ route('livreur.incident', $order) }}" method="POST" class="mt-2" data-confirm="Signaler cet incident ? La commande sera renvoyée au vendeur.">@csrf
                <select name="type" class="form-select mb-2" required>
                    <option value="">Que se passe-t-il ?</option>
                    @foreach(\App\Models\Order::INCIDENTS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
                <input type="text" name="note" maxlength="500" class="form-control mb-2" placeholder="Précisions (facultatif)">
                <button class="btn btn-outline-danger w-100">Envoyer le signalement</button>
            </form>
        </details>
    </div>
</article>
@endif
