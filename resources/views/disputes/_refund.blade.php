{{-- Retour du produit & remboursement : suivi en étapes + actions de chaque rôle ($dispute, $role) --}}
@php
    use App\Models\Dispute;
    $isSeller   = $role === 'seller' || ($role === 'admin' && ! $dispute->seller_id);   // le vendeur concerné (ou l'admin pour la boutique officielle)
    $orderMax   = max(0, (float) $dispute->order->total_amount - (int) $dispute->order->delivery_fee);
    $needsReturn = $dispute->return_status || $dispute->request_type === 'return_refund';
    $retourOk   = ! $needsReturn || $dispute->return_status === 'received';
    $st         = $dispute->status;
    $showCard   = $dispute->request_type || $dispute->return_status || $dispute->refund_decision || ($isSeller && $dispute->is_open);
    $proofMsg   = $dispute->refund_proof_path ? $dispute->messages->first(fn ($m) => $m->attachment_path === $dispute->refund_proof_path) : null;
    $proofUrl   = $proofMsg ? route('chat.attachment', ['dispute', $proofMsg->id]) : null;
    $cc         = $dispute->client_confirm_status;

    // [titre, état (done|now|todo|fail), détail]
    $steps = [];
    if ($dispute->request_label) { $steps[] = ['Demande du client', 'done', $dispute->request_label]; }
    if ($needsReturn) {
        $steps[] = ['Retour du produit', $dispute->return_status === 'received' ? 'done' : ($dispute->return_status === 'awaiting' ? 'now' : 'todo'),
                    $dispute->return_status ? Dispute::RETURN_STATUSES[$dispute->return_status] : 'À demander au client'];
    }
    $steps[] = ['Décision du vendeur',
        $dispute->refund_decision === 'accepted' ? 'done' : ($dispute->refund_decision === 'refused' ? 'fail' : ($retourOk ? 'now' : 'todo')),
        $dispute->refund_decision === 'accepted' ? 'Remboursement accepté' . ($dispute->formatted_refund ? ' · ' . $dispute->formatted_refund : '')
            : ($dispute->refund_decision === 'refused' ? 'Remboursement refusé' : 'En attente')];
    if ($dispute->refund_decision !== 'refused') {
        $steps[] = ['Remboursement envoyé', $dispute->refund_status === 'done' ? 'done' : ($dispute->refund_status === 'pending' ? 'now' : 'todo'),
            $dispute->refund_status === 'done' ? 'le ' . optional($dispute->refunded_at)->format('d/m/Y à H:i') : 'Avec preuve (référence ou photo)'];
        $steps[] = ['Confirmation du client', $cc === 'confirmed' ? 'done' : ($cc === 'requested' ? 'now' : ($cc === 'not_received' ? 'fail' : 'todo')),
            $cc === 'confirmed' ? 'Reçu le ' . optional($dispute->client_confirmed_at)->format('d/m/Y à H:i') : ($cc === 'requested' ? 'Demandée par l\'administration' : ($cc === 'not_received' ? 'Le client n\'a pas reçu l\'argent' : 'Demandée par l\'administration'))];
        $steps[] = ['Clôture par l\'administration', $st === 'resolved' ? 'done' : ($st === 'client_confirmed' ? 'now' : 'todo'), $st === 'resolved' ? 'Litige clôturé' : 'Après la confirmation du client'];
    }
    $icons = ['done' => 'check-circle-fill', 'now' => 'hourglass-split', 'todo' => 'circle', 'fail' => 'x-circle-fill'];
@endphp

@if($showCard)
<div class="ui-card mb-3 rise"><div class="ui-card-body">
    <h6 class="fw-bold mb-3"><i class="bi bi-arrow-return-left text-accent me-1"></i>Retour &amp; remboursement</h6>

    <ol class="rf-steps">
        @foreach($steps as [$title, $state, $detail])
            <li class="rf-step {{ $state }}">
                <i class="bi bi-{{ $icons[$state] }}"></i>
                <span><b>{{ $title }}</b><small>{{ $detail }}</small></span>
            </li>
        @endforeach
    </ol>

    @if($dispute->return_note)<div class="small text-muted mt-2"><i class="bi bi-chat-left-text me-1"></i>{{ $dispute->return_note }}</div>@endif

    {{-- Motif de refus (visible par tous) --}}
    @if($dispute->refund_decision === 'refused')
        <div class="rf-box bad mt-3"><b><i class="bi bi-x-octagon me-1"></i>Remboursement refusé</b><div class="small" style="white-space:pre-line">{{ $dispute->refund_refusal_reason }}</div></div>
    @endif

    {{-- Preuve du remboursement (visible par tous) --}}
    @if($dispute->refund_status === 'done')
        <div class="rf-box ok mt-3">
            <b><i class="bi bi-receipt me-1"></i>Preuve du remboursement</b>
            @if($dispute->refund_note)<div class="small">Référence : <b>{{ $dispute->refund_note }}</b></div>@endif
            @if($proofUrl)<a href="{{ $proofUrl }}" target="_blank" rel="noopener" class="small fw-bold"><i class="bi bi-paperclip me-1"></i>{{ $dispute->refund_proof_name ?: 'Voir la photo' }}</a>@endif
        </div>
    @endif

    {{-- ================= VENDEUR ================= --}}
    @if($isSeller && $dispute->is_open)
        {{-- 1. Demander le retour --}}
        @if(! $dispute->return_status && ! $dispute->refund_decision)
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

        {{-- 3. Décision : accepter ou refuser --}}
        @if(! $dispute->refund_decision && $retourOk && ! ($role === 'seller' && $st === 'escalated'))
            <div class="mt-3 pt-3 border-top">
                <div class="fw-bold small mb-2"><i class="bi bi-signpost-split me-1 text-accent"></i>Votre décision sur le remboursement</div>
                <form action="{{ route('disputes.refund.approve', $dispute) }}" method="POST" class="rf-decision ok" data-confirm="Accepter ce remboursement ?">@csrf
                    <input type="hidden" name="decision" value="accept">
                    <label class="form-label small mb-1" for="refund-amount">Montant à rembourser</label>
                    <div class="input-group input-group-sm mb-1"><input type="number" id="refund-amount" name="amount" value="{{ old('amount', (int) $orderMax) }}" min="1" max="{{ (int) $orderMax }}" step="1" class="form-control" required inputmode="numeric"><span class="input-group-text">FCFA</span></div>
                    <div class="form-text mb-2">Maximum : {{ number_format($orderMax, 0, ',', ' ') }} FCFA (articles, hors livraison). Remboursement partiel possible.</div>
                    <button class="btn btn-success btn-sm w-100"><i class="bi bi-check-circle me-1"></i>Accepter le remboursement</button>
                </form>
                <form action="{{ route('disputes.refund.approve', $dispute) }}" method="POST" class="rf-decision bad mt-2" data-confirm="Refuser ce remboursement ? Le client sera informé de votre motif.">@csrf
                    <input type="hidden" name="decision" value="refuse">
                    <label class="form-label small mb-1" for="refuse-reason">Refuser — motif obligatoire</label>
                    <textarea id="refuse-reason" name="reason" rows="3" minlength="10" maxlength="1000" class="form-control form-control-sm mb-2 @error('reason') is-invalid @enderror" placeholder="Expliquez au client pourquoi le remboursement est refusé…" required>{{ old('reason') }}</textarea>
                    @error('reason')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                    <button class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-x-circle me-1"></i>Refuser le remboursement</button>
                </form>
            </div>
        @endif

        {{-- 4. Remboursement envoyé : preuve obligatoire --}}
        @if($dispute->refund_status === 'pending')
            <form action="{{ route('disputes.refund.done', $dispute) }}" method="POST" enctype="multipart/form-data" class="mt-3 pt-3 border-top" data-confirm="Confirmer que vous avez envoyé {{ $dispute->formatted_refund }} au client ?">@csrf
                <div class="fw-bold small mb-1"><i class="bi bi-cash-coin me-1 text-accent"></i>Remboursement envoyé — {{ $dispute->formatted_refund }}</div>
                <div class="form-text mb-2">Preuve obligatoire : la référence de la transaction <b>et/ou</b> une photo ou capture du paiement. Elle sera publiée dans la discussion.</div>
                <label class="form-label small mb-1" for="refund-note">Référence Wave / Orange Money / facture</label>
                <input type="text" id="refund-note" name="refund_note" value="{{ old('refund_note') }}" maxlength="255" class="form-control form-control-sm mb-2" placeholder="Ex : Wave, réf. T123456">
                <label class="form-label small mb-1" for="refund-proof">Photo ou capture du paiement</label>
                <input type="file" id="refund-proof" name="proof" accept="image/*,.pdf" class="form-control form-control-sm mb-2 @error('proof') is-invalid @enderror">
                @error('proof')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                <button class="btn btn-primary btn-sm w-100"><i class="bi bi-check2-circle me-1"></i>J'ai envoyé le remboursement</button>
                @if($dispute->client->phone)<a class="btn btn-whatsapp btn-sm w-100 mt-2" target="_blank" rel="noopener" href="{{ \App\Support\Whatsapp::link($dispute->client->phone, 'Bonjour '.$dispute->client->name.', votre remboursement de '.$dispute->formatted_refund.' (commande '.$dispute->order->order_number.') vient d\'être envoyé.') }}"><i class="bi bi-whatsapp me-1"></i>Prévenir le client sur WhatsApp</a>@endif
            </form>
        @endif
    @endif

    {{-- ================= ADMIN : demander la confirmation, puis clôturer ================= --}}
    @if($role === 'admin')
        @if(in_array($st, ['refund_sent'], true))
            @if($cc === 'not_received')<div class="alert alert-warning small mt-3 mb-2"><i class="bi bi-exclamation-triangle me-1"></i>Le client indique <b>ne pas avoir reçu</b> l'argent. Vérifiez la preuve avec le vendeur, puis redemandez la confirmation.</div>@endif
            <form action="{{ route('disputes.confirm.request', $dispute) }}" method="POST" class="mt-3 pt-3 border-top" data-confirm="Demander au client de confirmer qu'il a bien reçu {{ $dispute->formatted_refund }} ?">@csrf
                <button class="btn btn-primary btn-sm w-100"><i class="bi bi-bell me-1"></i>{{ $cc === 'not_received' ? 'Redemander' : 'Demander' }} au client de confirmer la réception</button>
            </form>
        @elseif($st === 'awaiting_client')
            <div class="alert alert-info small mt-3 mb-0"><i class="bi bi-hourglass-split me-1"></i>Confirmation demandée au client {{ optional($dispute->client_confirm_requested_at)->diffForHumans() }}. Vous pourrez clôturer dès sa réponse.</div>
        @elseif($st === 'client_confirmed')
            <form action="{{ route('disputes.close.admin', $dispute) }}" method="POST" class="mt-3 pt-3 border-top" data-confirm="Clôturer définitivement ce litige ?">@csrf
                <div class="alert alert-success small py-2"><i class="bi bi-check-circle me-1"></i>Le client a confirmé avoir reçu son remboursement.</div>
                <label class="form-label small mb-1" for="close-note">Message de clôture <small class="text-muted">(facultatif)</small></label>
                <textarea id="close-note" name="note" rows="2" maxlength="1000" class="form-control form-control-sm mb-2" placeholder="Ex : Merci à tous les deux."></textarea>
                <button class="btn btn-primary btn-sm w-100"><i class="bi bi-lock me-1"></i>Clôturer le litige</button>
            </form>
        @endif
    @endif

    {{-- ================= CLIENT ================= --}}
    @if($role === 'client')
        @if($st === 'awaiting_client')
            <div class="rf-confirm mt-3">
                <div class="fw-bold mb-1"><i class="bi bi-cash-coin me-1 text-accent"></i>Avez-vous bien reçu {{ $dispute->formatted_refund }} ?</div>
                <div class="small text-muted mb-2">L'administration vous demande de confirmer. Votre réponse permet de clôturer le litige.</div>
                <form action="{{ route('disputes.confirm.client', $dispute) }}" method="POST" class="mb-2" data-confirm="Confirmer que vous avez bien reçu votre remboursement ?">@csrf<input type="hidden" name="received" value="yes">
                    <button class="btn btn-success w-100"><i class="bi bi-check2-circle me-1"></i>Oui, j'ai bien reçu mon argent</button></form>
                <details><summary class="small fw-bold text-danger" style="cursor:pointer">Non, je n'ai pas reçu l'argent</summary>
                    <form action="{{ route('disputes.confirm.client', $dispute) }}" method="POST" class="mt-2">@csrf<input type="hidden" name="received" value="no">
                        <textarea name="note" rows="2" maxlength="500" class="form-control form-control-sm mb-2" placeholder="Précisez (facultatif) : numéro Wave utilisé, etc."></textarea>
                        <button class="btn btn-outline-danger btn-sm w-100">Signaler que je n'ai rien reçu</button></form></details>
            </div>
        @elseif($st === 'refund_pending')
            <div class="alert alert-info small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Votre remboursement est accepté. Le vendeur vous l'envoie par Wave ou Orange Money et publie la preuve dans la discussion.</div>
        @elseif($st === 'refund_sent')
            <div class="alert alert-info small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Le vendeur a envoyé votre remboursement (preuve ci-dessus). L'administration va vous demander de confirmer la réception.</div>
        @elseif($st === 'client_confirmed')
            <div class="alert alert-success small mt-3 mb-0"><i class="bi bi-check-circle me-1"></i>Merci pour votre confirmation : l'administration va clôturer le litige.</div>
        @endif
    @endif
</div></div>
@endif
