{{-- Retour du produit & remboursement (lié au litige) --}}
@php
    $isSellerSide = in_array($role, ['seller', 'admin'], true);
    $orderMax = max(0, (float) $dispute->order->total_amount - (int) $dispute->order->delivery_fee);
    $showCard = $dispute->request_type || $dispute->return_status || $dispute->refund_status || ($isSellerSide && $dispute->is_open);
@endphp
@if($showCard)
<div class="ui-card mb-3 rise"><div class="ui-card-body">
    <h6 class="fw-bold mb-3"><i class="bi bi-arrow-return-left text-accent me-1"></i>Retour &amp; remboursement</h6>

    @if($dispute->request_label)
        <div class="small mb-3"><span class="text-muted">Demande du client</span><br><b>{{ $dispute->request_label }}</b></div>
    @endif

    {{-- Suivi --}}
    <ul class="list-unstyled small mb-0">
        <li class="d-flex gap-2 mb-2"><i class="bi bi-{{ $dispute->return_status === 'received' ? 'check-circle-fill text-success' : ($dispute->return_status === 'awaiting' ? 'hourglass-split text-warning' : 'circle text-muted') }}"></i>
            <span>Retour du produit : <b>{{ $dispute->return_status ? \App\Models\Dispute::RETURN_STATUSES[$dispute->return_status] : 'non demandé' }}</b>@if($dispute->return_note)<br><span class="text-muted">{{ $dispute->return_note }}</span>@endif</span></li>
        <li class="d-flex gap-2"><i class="bi bi-{{ $dispute->refund_status === 'done' ? 'check-circle-fill text-success' : ($dispute->refund_status === 'pending' ? 'hourglass-split text-warning' : 'circle text-muted') }}"></i>
            <span>Remboursement : <b>{{ $dispute->refund_status ? \App\Models\Dispute::REFUND_STATUSES[$dispute->refund_status] : 'non accepté' }}</b>
                @if($dispute->formatted_refund) · {{ $dispute->formatted_refund }}@endif
                @if($dispute->refund_status === 'done' && $dispute->refunded_at)<br><span class="text-muted">le {{ $dispute->refunded_at->format('d/m/Y à H:i') }}@if($dispute->refund_note) · {{ $dispute->refund_note }}@endif</span>@endif</span></li>
    </ul>

    @if($isSellerSide)
        {{-- 1. Demander le retour --}}
        @if($dispute->is_open && ! $dispute->return_status)
            <form action="{{ route('disputes.return', $dispute) }}" method="POST" class="mt-3 pt-3 border-top" data-confirm="Demander au client de renvoyer le produit ?">@csrf
                <label class="form-label small mb-1">Demander le retour du produit <small class="text-muted">(consignes facultatives)</small></label>
                <textarea name="return_note" rows="2" maxlength="500" class="form-control form-control-sm mb-2" placeholder="Ex : renvoyez-le avec son emballage à…"></textarea>
                <button class="btn btn-soft btn-sm w-100"><i class="bi bi-box-arrow-in-left me-1"></i>Demander le retour</button>
            </form>
        @endif

        {{-- 2. Retour reçu --}}
        @if($dispute->return_status === 'awaiting')
            <form action="{{ route('disputes.return.received', $dispute) }}" method="POST" class="mt-3 pt-3 border-top" data-confirm="Confirmer que le produit est bien revenu ?">@csrf
                <button class="btn btn-primary btn-sm w-100"><i class="bi bi-box-seam me-1"></i>J'ai reçu le produit en retour</button></form>
        @endif

        {{-- 3. Accepter le remboursement --}}
        @if($dispute->is_open && ! ($role === 'seller' && $dispute->status === 'escalated'))
            <form action="{{ route('disputes.refund.approve', $dispute) }}" method="POST" class="mt-3 pt-3 border-top" data-confirm="Accepter ce remboursement ? Le litige sera clôturé.">@csrf
                <label class="form-label small mb-1" for="refund-amount">Accepter le remboursement (FCFA)</label>
                <div class="input-group input-group-sm mb-1"><input type="number" id="refund-amount" name="amount" value="{{ (int) $orderMax }}" min="1" max="{{ (int) $orderMax }}" step="1" class="form-control" required inputmode="numeric"><span class="input-group-text">FCFA</span></div>
                <div class="form-text mb-2">Maximum : {{ number_format($orderMax, 0, ',', ' ') }} FCFA (articles, hors livraison). Remboursement partiel possible.</div>
                <button class="btn btn-primary btn-sm w-100"><i class="bi bi-cash-coin me-1"></i>Accepter le remboursement</button>
            </form>
        @endif

        {{-- 4. Remboursement envoyé --}}
        @if($dispute->refund_status === 'pending')
            <form action="{{ route('disputes.refund.done', $dispute) }}" method="POST" class="mt-3 pt-3 border-top" data-confirm="Confirmer que vous avez envoyé {{ $dispute->formatted_refund }} au client ?">@csrf
                <label class="form-label small mb-1" for="refund-note">Remboursement envoyé <small class="text-muted">(référence Wave / Orange, facultatif)</small></label>
                <input type="text" id="refund-note" name="refund_note" maxlength="255" class="form-control form-control-sm mb-2" placeholder="Ex : Wave, réf. T123456">
                @if($dispute->return_status === 'awaiting')<div class="small text-warning mb-2"><i class="bi bi-exclamation-triangle me-1"></i>Attendez d'avoir reçu le produit retourné.</div>@endif
                <button class="btn btn-primary btn-sm w-100" @disabled($dispute->return_status === 'awaiting')><i class="bi bi-check2-circle me-1"></i>J'ai envoyé le remboursement</button>
                @if($dispute->client->phone)<a class="btn btn-whatsapp btn-sm w-100 mt-2" target="_blank" rel="noopener" href="{{ \App\Support\Whatsapp::link($dispute->client->phone, 'Bonjour '.$dispute->client->name.', votre remboursement de '.$dispute->formatted_refund.' (commande '.$dispute->order->order_number.') vient d\'être envoyé.') }}"><i class="bi bi-whatsapp me-1"></i>Prévenir le client sur WhatsApp</a>@endif
            </form>
        @endif
    @elseif($role === 'client' && $dispute->refund_status === 'pending')
        <div class="alert alert-info small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Votre remboursement est accepté. Le vendeur vous l'envoie par Wave ou Orange Money et vous prévient dès que c'est fait.</div>
    @endif
</div></div>
@endif
