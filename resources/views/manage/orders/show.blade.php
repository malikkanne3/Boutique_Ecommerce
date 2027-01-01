@extends('layouts.dashboard')
@section('title', 'Commande ' . $order->order_number)

@section('content')
<x-page-head :title="'Commande '.$order->order_number" :subtitle="'Reçue le '.$order->created_at->format('d/m/Y à H:i')">
    <x-slot:actions>
        <a href="{{ route($prefix.'.orders.index') }}" class="btn btn-ghost"><i class="bi bi-arrow-left me-1"></i>Commandes</a>
        <a href="{{ route('orders.invoice', $order) }}" target="_blank" class="btn btn-ghost"><i class="bi bi-file-earmark-text me-1"></i>Facture</a>
        <a href="{{ route('orders.delivery_note', $order) }}" target="_blank" class="btn btn-ghost"><i class="bi bi-truck me-1"></i>Bon de livraison</a>
    </x-slot:actions>
</x-page-head>

<div class="ui-card mb-4 rise"><div class="ui-card-body">
    <div class="d-flex justify-content-between align-items-center mb-3"><x-status-badge :status="$order->status" /><b class="fs-5">{{ $order->formatted_total }}</b></div>
    <x-order-steps :order="$order" />
</div></div>

@if($order->status === 'problem')
    <div class="ui-card mb-4 rise" style="border-color:#f97316"><div class="ui-card-body d-flex gap-3">
        <i class="bi bi-exclamation-triangle-fill fs-2" style="color:#f97316"></i>
        <div><b>Incident de livraison : {{ $order->incident_label }}</b>
            <div class="small text-muted">Signalé le {{ $order->incident_at?->format('d/m/Y à H:i') }}@if($order->livreur) par {{ $order->livreur->name }}@endif</div>
            @if($order->incident_note)<p class="mb-1 mt-2">« {{ $order->incident_note }} »</p>@endif
            <div class="small mt-2">Contactez le client puis <b>réassignez un livreur</b>, ou annulez la commande.</div></div>
    </div></div>
@endif

@if($order->status === 'delivered' && $order->proof_path)
    <div class="ui-card mb-4 rise"><div class="ui-card-body d-flex gap-3 align-items-center">
        <a href="{{ route('orders.proof', $order) }}" target="_blank"><img src="{{ route('orders.proof', $order) }}" alt="Preuve" style="width:90px;height:90px;object-fit:cover;border-radius:14px"></a>
        <div><b><i class="bi bi-camera-fill text-accent me-1"></i>Preuve de livraison (photo)</b><div class="small text-muted">Livré le {{ $order->delivered_at?->format('d/m/Y à H:i') }} par {{ $order->livreur?->name }}</div></div>
    </div></div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        <div class="ui-card mb-4 rise">
            <div class="ui-card-head">Articles ({{ $order->products->count() }})</div>
            @foreach($order->products as $p)
                <div class="d-flex align-items-center gap-3 p-3 border-bottom">
                    <img class="thumb" style="width:56px;height:56px" src="{{ $p->thumb_url }}" alt="">
                    <div class="flex-grow-1"><b>{{ $p->name }}</b><div class="small text-muted">@if($p->pivot->size)<span class="var-chip">{{ $p->pivot->size }}</span>@endif @if($p->pivot->color)<span class="var-chip">{{ $p->pivot->color }}</span>@endif {{ $p->category?->name }} · {{ $p->pivot->quantity }} × {{ number_format($p->pivot->price, 0, ',', ' ') }} FCFA</div></div>
                    <b>{{ number_format($p->pivot->price * $p->pivot->quantity, 0, ',', ' ') }} FCFA</b>
                </div>
            @endforeach
        </div>

        <div class="ui-card rise">
            <div class="ui-card-head">Client &amp; livraison</div>
            <div class="ui-card-body row g-3">
                <div class="col-md-6"><small class="text-muted d-block">Client</small><div class="d-flex align-items-center gap-2"><x-avatar :user="$order->user" size="sm" /><div><b>{{ $order->customer_name }}</b><div class="small">{{ $order->customer_email }}</div></div></div></div>
                <div class="col-md-6"><small class="text-muted d-block">Téléphone</small><a href="tel:{{ $order->customer_phone }}" class="fw-bold">{{ $order->customer_phone }}</a></div>
                <div class="col-12"><small class="text-muted d-block">Adresse de livraison</small><b>{{ $order->shipping_address }}</b>
                    <a href="{{ $order->map_url }}" target="_blank" class="small ms-2"><i class="bi bi-map"></i> {{ $order->has_exact_location ? 'Position exacte (GPS)' : 'Voir sur la carte' }}</a>
                    @if($order->delivery_note)<div class="small text-muted mt-1"><i class="bi bi-sticky me-1"></i>{{ $order->delivery_note }}</div>@endif</div>
                @if($order->delivery_zone)<div class="col-md-6"><small class="text-muted d-block">Zone de livraison</small><b>{{ $order->delivery_zone }}</b> <span class="text-muted small">· {{ $order->formatted_delivery_fee }}</span></div>@endif
                <div class="col-md-6"><small class="text-muted d-block">Paiement</small><b>{{ $order->payment_label }}</b> <span class="pill {{ in_array($order->payment_status, ['paid', 'refunded']) ? 'pill-ok' : 'pill-warn' }}">{{ $order->payment_status === 'refunded' ? 'Remboursé' : ($order->payment_status === 'paid' ? 'Payé' : 'À encaisser') }}</span>
                    @if($order->needs_whatsapp_payment)<div class="small text-muted mt-1"><i class="bi bi-whatsapp me-1" style="color:#25d366"></i>Le client paie via WhatsApp : envoyez-lui le lien {{ $order->payment_label }}, puis vérifiez la réception dans votre application avant de cliquer sur « Marquer comme payée ».</div>@endif</div>
                @if($order->has_exact_location)<div class="col-12"><iframe class="map-frame" loading="lazy" src="https://www.openstreetmap.org/export/embed.html?bbox={{ (float) $order->delivery_lng - 0.004 }},{{ (float) $order->delivery_lat - 0.0025 }},{{ (float) $order->delivery_lng + 0.004 }},{{ (float) $order->delivery_lat + 0.0025 }}&layer=mapnik&marker={{ $order->delivery_lat }},{{ $order->delivery_lng }}"></iframe></div>@endif
                @if($order->user)<div class="col-12"><a href="{{ route('messages.conversation', $order->user) }}" class="btn btn-soft btn-sm"><i class="bi bi-chat-dots me-1"></i>Écrire au client</a></div>@endif
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="ui-card rise mb-4">
            <div class="ui-card-head">Actions</div>
            <div class="ui-card-body d-grid gap-3">
                @if($order->status === 'pending')
                    <form action="{{ route($prefix.'.orders.update', $order) }}" method="POST">@csrf @method('PUT')<input type="hidden" name="action" value="confirm">
                        <button class="btn btn-primary btn-lg w-100"><i class="bi bi-check2-circle me-1"></i>Confirmer la commande</button></form>
                @endif

                @if($order->status !== 'cancelled')
                    @if($order->needs_whatsapp_payment && $order->whatsapp_customer_url)
                        <a href="{{ $order->whatsapp_customer_url }}" target="_blank" rel="noopener" class="btn btn-whatsapp w-100"><i class="bi bi-whatsapp me-2"></i>Envoyer le lien de paiement (WhatsApp)</a>
                    @endif
                    @if($order->payment_status === 'paid')
                        <form action="{{ route($prefix.'.orders.update', $order) }}" method="POST" data-confirm="Remettre cette commande « à encaisser » ?">@csrf @method('PUT')<input type="hidden" name="action" value="mark_unpaid">
                            <button class="btn btn-ghost w-100"><i class="bi bi-arrow-counterclockwise me-1"></i>Annuler « payée »</button></form>
                    @elseif($order->payment_status !== 'refunded')
                        <form action="{{ route($prefix.'.orders.update', $order) }}" method="POST" data-confirm="Confirmer que vous avez bien reçu {{ $order->formatted_total }} ?">@csrf @method('PUT')<input type="hidden" name="action" value="mark_paid">
                            <button class="btn btn-soft w-100"><i class="bi bi-cash-coin me-1"></i>Marquer comme payée</button></form>
                    @endif
                @endif

                @if(in_array($order->status, ['confirmed', 'assigned', 'problem']))
                    <form action="{{ route($prefix.'.orders.update', $order) }}" method="POST" @if($order->payment_status !== 'paid' && $order->payment_method !== 'cash') data-confirm="Le paiement {{ $order->payment_label }} n'est pas encore confirmé. Assigner quand même un livreur ?" @endif>@csrf @method('PUT')<input type="hidden" name="action" value="assign">
                        <label class="form-label">{{ $order->status === 'assigned' ? 'Changer de livreur' : 'Assigner un livreur' }}</label>
                        <div class="lv-pick" role="radiogroup" aria-label="Choisir un livreur">
                            @foreach($livreurs as $l)
                                @php $mine = (int) $l->created_by === (int) auth()->id(); @endphp
                                <label class="lv-opt {{ $l->is_available ? '' : 'off' }}">
                                    <input type="radio" name="livreur_id" value="{{ $l->id }}" @checked($order->livreur_id === $l->id) @disabled(! $l->is_available) required>
                                    <span class="lv-card">
                                        <x-avatar :user="$l" size="lg" :presence="true" />
                                        <span class="lv-info">
                                            <b>{{ $l->name }}</b>
                                            @php $lr = $l->livreur_rating; @endphp
                                            <small>@if($lr['avg'])<i class="bi bi-star-fill" style="color:#f59e0b"></i> {{ $lr['avg'] }}/5 ({{ $lr['count'] }}) · @endif{{ $l->active_count }} mission(s) en cours</small>
                                            <small class="{{ $l->is_available ? 'text-success' : 'text-danger' }}"><i class="bi bi-circle-fill me-1" style="font-size:.45rem"></i>{{ $l->is_available ? 'Disponible' : 'Indisponible' }}@if($l->is_online) · <span class="online-txt">en ligne</span>@endif</small>
                                            @if($mine)<small class="lv-mine"><i class="bi bi-person-check"></i> Créé par vous</small>@endif
                                        </span>
                                        <i class="bi bi-check-circle-fill lv-check"></i>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <button class="btn btn-primary w-100"><i class="bi bi-truck me-1"></i>Assigner</button>
                        @if($livreurs->isEmpty())<small class="text-muted d-block mt-2">Aucun livreur validé pour le moment. Vous pouvez en proposer un dans « Mes livreurs » (validation par l'administration).</small>@endif
                    </form>
                @endif

                @if($order->livreur)
                    <div class="p-3 rounded-3" style="background:var(--accent-soft)"><small class="text-muted d-block mb-1">Livreur</small><div class="d-flex align-items-center gap-2"><x-avatar :user="$order->livreur" size="md" :presence="true" /><div class="min-w-0"><b class="d-block text-truncate">{{ $order->livreur->name }}</b><small class="{{ $order->livreur->is_online ? 'online-txt' : 'text-muted' }}">{{ $order->livreur->last_seen_label }}</small></div></div>
                        <a href="{{ route('messages.conversation', $order->livreur) }}" class="small d-block mt-1"><i class="bi bi-chat-dots"></i> Envoyer un message</a></div>
                @endif

                @if(in_array($order->status, ['pending', 'confirmed', 'assigned', 'problem']))
                    <form action="{{ route($prefix.'.orders.update', $order) }}" method="POST" data-confirm="Annuler cette commande ?">@csrf @method('PUT')<input type="hidden" name="action" value="cancel">
                        <button class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i>Annuler la commande</button></form>
                @endif

                @if(in_array($order->status, ['delivered', 'cancelled']))<p class="text-muted small mb-0 text-center">Cette commande est terminée.</p>@endif
            </div>
        </div>
 @if($prefix === 'vendeur' && $siblings->isNotEmpty())
            <div class="ui-card rise mb-4">
                <div class="ui-card-head"><span><i class="bi bi-people text-accent me-1"></i>Autres vendeurs de ce panier</span><small>même client</small></div>
                @foreach($siblings as $sib)
                    <div class="p-3 border-bottom">
                        <div class="d-flex align-items-center gap-2 mb-2"><x-avatar :user="$sib->seller" size="sm" /><b class="small flex-grow-1">{{ $sib->seller->display_name }}</b>
                            @if(auth()->user()->canMessage($sib->seller))<a href="{{ route('messages.conversation', $sib->seller) }}" class="btn btn-soft btn-sm"><i class="bi bi-chat-dots me-1"></i>Discuter</a>@endif</div>
                        @foreach($sib->products as $sp)
                            <div class="d-flex align-items-center gap-2 small text-muted mb-1"><img class="thumb" style="width:30px;height:30px" src="{{ $sp->thumb_url }}" alt="">{{ $sp->name }} × {{ $sp->pivot->quantity }}</div>
                        @endforeach
                    </div>
                @endforeach
                <div class="p-3 small text-muted"><i class="bi bi-info-circle me-1"></i>Ces articles du même panier sont livrés séparément : coordonnez-vous avec l'autre vendeur.</div>
            </div>
        @endif
        @if($prefix === 'vendeur')
            <form action="{{ route('vendeur.orders.note', $order) }}" method="POST" class="ui-card rise mb-4">@csrf @method('PATCH')
                <div class="ui-card-head"><span><i class="bi bi-lock-fill text-accent me-1"></i>Notes internes</span><small>visibles uniquement par vous</small></div>
                <div class="ui-card-body">
                    <textarea name="seller_note" rows="4" maxlength="1000" class="form-control mb-2" placeholder="Ex : client à rappeler après 17h, emballage cadeau…">{{ old('seller_note', $order->seller_note) }}</textarea>
                    <button class="btn btn-soft btn-sm w-100">Enregistrer la note</button>
                </div>
            </form>
        @endif
        @if($prefix === 'admin')<div class="ui-card rise"><div class="ui-card-body small"><span class="text-muted">Vendeur :</span> <b>{{ $order->seller_name }}</b></div></div>@endif
    </div>
</div>
@endsection
