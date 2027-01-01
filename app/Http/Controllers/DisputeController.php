<?php
namespace App\Http\Controllers;

use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Models\Order;
use App\Models\User;
use App\Services\Notifier;
use App\Support\Activity;
use App\Support\ChatPayload;

/**
 * Retours et litiges : le client signale un problème sur une commande livrée,
 * le vendeur répond, l'admin arbitre si besoin.
 */
class DisputeController extends Controller
{
    private function role(Dispute $d): string
    {
        $me = auth()->user();
        if ($me->isAdmin()) {
            return 'admin';
        }
        if ((int) $d->user_id === $me->id) {
            return 'client';
        }
        if ($d->seller_id && (int) $d->seller_id === $me->id) {
            return 'seller';
        }
        abort(403);
    }

    private function window(): int
    {
        return (int) config('shop.dispute_days', 7);
    }

    /** Prévient l'autre partie ; sans vendeur (boutique officielle), ce sont les admins. */
    private function notifySellerSide(Dispute $d, string $title, string $body): void
    {
        $link = '/litiges/' . $d->id;
        if ($d->seller_id) {
            Notifier::notify($d->seller_id, $title, $body, 'exclamation-octagon', 'warning', $link, auth()->id());
            return;
        }
        foreach (User::where('role', 'admin')->where('status', 'active')->pluck('id') as $adminId) {
            Notifier::notify($adminId, $title, $body, 'exclamation-octagon', 'warning', $link, auth()->id());
        }
    }

    private function notifyAdmins(Dispute $d, string $title, string $body): void
    {
        foreach (User::where('role', 'admin')->where('status', 'active')->pluck('id') as $adminId) {
            Notifier::notify($adminId, $title, $body, 'shield-exclamation', 'danger', '/litiges/' . $d->id, auth()->id());
        }
    }

    public function index()
    {
        $me = auth()->user();
        $query = Dispute::with(['order', 'client', 'seller'])->latest();

        if ($me->isAdmin()) {
            // tous les litiges
        } elseif ($me->isVendeur()) {
            $query->where('seller_id', $me->id);
        } else {
            $query->where('user_id', $me->id);
        }

        $base = clone $query;
        $counts = $base->reorder()->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        if (request('status')) {
            $query->where('status', request('status'));
        }

        $disputes = $query->paginate(10)->withQueryString();

        return view('disputes.index', compact('disputes', 'counts'));
    }

    public function create(Order $order)
    {
        $this->authorizeOrder($order);
        if ($error = $this->cannotOpen($order)) {
            return redirect()->route('orders.show', $order)->with('error', $error);
        }
        return view('disputes.create', ['order' => $order->load('products')]);
    }

    private function authorizeOrder(Order $order): void
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);
    }

    private function cannotOpen(Order $order): ?string
    {
        if ($order->status !== 'delivered') {
            return 'Vous ne pouvez signaler un problème que sur une commande livrée.';
        }
        $since = $order->delivered_at ?: $order->updated_at;
        if ($since && $since->lt(now()->subDays($this->window()))) {
            return 'Le délai de ' . $this->window() . ' jours pour signaler un problème est dépassé.';
        }
        if ($order->disputes()->where('status', '!=', 'resolved')->exists()) {
            return 'Un litige est déjà en cours pour cette commande.';
        }
        return null;
    }

    public function store(Order $order)
    {
        $this->authorizeOrder($order);
        if ($error = $this->cannotOpen($order)) {
            return redirect()->route('orders.show', $order)->with('error', $error);
        }

        $data = request()->validate([
            'reason'      => 'required|in:' . implode(',', array_keys(Dispute::REASONS)),
            'description' => 'required|string|min:10|max:2000',
            'request_type' => 'nullable|in:' . implode(',', array_keys(Dispute::REQUESTS)),
            'file'        => ChatPayload::rules()['file'],
        ]);

        $dispute = Dispute::create([
            'request_type' => $data['request_type'] ?? 'refund',
            'order_id'    => $order->id,
            'user_id'     => auth()->id(),
            'seller_id'   => $order->seller_id,
            'reason'      => $data['reason'],
            'description' => $data['description'],
            'status'      => 'open',
        ]);

        $message = ['dispute_id' => $dispute->id, 'user_id' => auth()->id(), 'body' => $data['description'], 'type' => 'text'];
        if (request()->hasFile('file')) {
            $payload = ChatPayload::build(request());
            $message = array_merge($message, array_intersect_key($payload, array_flip(['type', 'attachment_path', 'attachment_name', 'attachment_mime', 'attachment_size'])));
        }
        DisputeMessage::create($message);

        $this->notifySellerSide($dispute, '⚠️ Nouveau litige', auth()->user()->name . ' signale un problème sur ' . $order->order_number . ' (' . $dispute->reason_label . ').');
        if ($order->seller) {
            Notifier::mail($order->seller->email, $order->seller->display_name, 'Litige sur la commande ' . $order->order_number,
                '<h2>Un client signale un problème</h2><p>Commande <strong>' . e($order->order_number) . '</strong> — ' . e($dispute->reason_label) . '</p><p>' . nl2br(e($dispute->description)) . '</p><p>Merci de répondre depuis votre espace, rubrique Litiges.</p>');
        }

        return redirect()->route('disputes.show', $dispute)->with('success', 'Votre signalement a été envoyé. Le vendeur va vous répondre.');
    }

    public function show(Dispute $dispute)
    {
        $role = $this->role($dispute);
        $dispute->load(['order.products', 'client', 'seller', 'messages.user']);

        return view('disputes.show', compact('dispute', 'role'));
    }

    public function reply(Dispute $dispute)
    {
        $role = $this->role($dispute);
        if (! $dispute->is_open) {
            return back()->with('error', 'Ce litige est clôturé.');
        }

        request()->validate(['body' => 'nullable|string|max:2000', 'file' => ChatPayload::rules()['file']]);
        $payload = ChatPayload::build(request());
        if (! $payload || ($payload['type'] === 'location')) {
            return back()->with('error', 'Écrivez un message ou joignez un fichier.');
        }

        DisputeMessage::create(['dispute_id' => $dispute->id, 'user_id' => auth()->id()] + array_intersect_key($payload, array_flip(['body', 'type', 'attachment_path', 'attachment_name', 'attachment_mime', 'attachment_size'])));

        if ($role === 'seller' && $dispute->status === 'open') {
            $dispute->update(['status' => 'seller_replied']);
        }

        $link = '/litiges/' . $dispute->id;
        $preview = $payload['body'] !== '' ? mb_strimwidth($payload['body'], 0, 90, '…') : '📎 Pièce jointe';
        if ($role !== 'client') {
            Notifier::notify($dispute->user_id, '💬 Réponse sur votre litige', $preview, 'chat-dots', 'info', $link, auth()->id());
        }
        if ($role === 'client') {
            $this->notifySellerSide($dispute, '💬 Le client a répondu', $preview);
        }
        if ($role === 'admin' && $dispute->seller_id) {
            Notifier::notify($dispute->seller_id, '💬 Message de l\'administration', $preview, 'shield-check', 'info', $link, auth()->id());
        }

        return back();
    }

    /** Le client demande l'arbitrage de l'administration. */
    public function escalate(Dispute $dispute)
    {
        abort_unless($this->role($dispute) === 'client', 403);
        if (! in_array($dispute->status, ['open', 'seller_replied'], true)) {
            return back()->with('error', 'Ce litige ne peut pas être transmis à l\'administration.');
        }
        $dispute->update(['status' => 'escalated']);

        $this->notifyAdmins($dispute, '⚖️ Litige à arbitrer', 'Le client ' . auth()->user()->name . ' demande l\'arbitrage pour la commande ' . $dispute->order->order_number . '.');
        if ($dispute->seller_id) {
            Notifier::notify($dispute->seller_id, '⚖️ Litige transmis à l\'administration', 'Commande ' . $dispute->order->order_number, 'shield-exclamation', 'warning', '/litiges/' . $dispute->id, auth()->id());
        }

        return back()->with('success', 'Votre litige a été transmis à l\'administration.');
    }

    /** Le client indique que le problème est réglé. */
    public function close(Dispute $dispute)
    {
        abort_unless($this->role($dispute) === 'client', 403);
        if (! $dispute->is_open) {
            return back();
        }
        if ($dispute->refund_decision === 'accepted') {
            return back()->with('error', 'Un remboursement est en cours : c\'est l\'administration qui clôturera le litige après votre confirmation de réception.');
        }
        $dispute->update(['status' => 'resolved', 'resolution' => 'agreement', 'resolved_at' => now()]);
        $this->notifySellerSide($dispute, '✅ Litige résolu', 'Le client a indiqué que le problème est réglé (' . $dispute->order->order_number . ').');

        return back()->with('success', 'Litige clôturé. Merci !');
    }

    /** Décision de l'administrateur (arbitrage). */
    public function decide(Dispute $dispute)
    {
        abort_unless($this->role($dispute) === 'admin', 403);
        if (! $dispute->is_open) {
            return back()->with('error', 'Ce litige est déjà clôturé.');
        }
        if (! in_array($dispute->status, ['open', 'seller_replied', 'escalated'], true)) {
            return back()->with('error', 'Un remboursement est déjà en cours : suivez les étapes (preuve, confirmation du client, clôture).');
        }

        $data = request()->validate([
            'resolution'     => 'required|in:refund,exchange,no_action',
            'admin_decision' => 'required|string|min:5|max:2000',
        ]);

        $label = Dispute::RESOLUTIONS[$data['resolution']];
        $link  = '/litiges/' . $dispute->id;

        if ($data['resolution'] === 'refund') {
            // Le vendeur doit rembourser et en fournir la preuve ; le client confirme ; l'administration clôture ensuite.
            $amount = max(0, (float) $dispute->order->total_amount - (int) $dispute->order->delivery_fee);
            $dispute->update([
                'admin_decision' => $data['admin_decision'], 'resolution' => 'refund', 'refund_decision' => 'accepted',
                'refund_amount' => $dispute->refund_amount ?: $amount, 'refund_status' => 'pending', 'status' => 'refund_pending',
            ]);
            $this->say($dispute, "⚖️ Décision de l'administration : remboursement de {$dispute->formatted_refund}.\n" . $data['admin_decision']);
            Notifier::notify($dispute->user_id, '⚖️ Remboursement décidé', "{$dispute->formatted_refund} vous seront remboursés (commande {$dispute->order->order_number}).", 'shield-check', 'success', $link, auth()->id());
            if ($dispute->seller_id) {
                Notifier::notify($dispute->seller_id, '⚖️ Remboursement à effectuer', "L'administration a décidé de rembourser le client ({$dispute->order->order_number}). Envoyez l'argent puis joignez la preuve.", 'cash-coin', 'warning', $link, auth()->id());
            }
            Activity::log('dispute.decide', "Litige {$dispute->order->order_number} tranché : {$label}", $dispute);

            return back()->with('success', 'Décision enregistrée : le vendeur doit maintenant rembourser et fournir la preuve.');
        }

        $dispute->update($data + ['status' => 'resolved', 'resolved_at' => now()]);
        $this->say($dispute, "⚖️ Décision de l'administration : {$label}.\n" . $data['admin_decision']);
        Activity::log('dispute.decide', "Litige {$dispute->order->order_number} tranché : {$label}", $dispute);
        Notifier::notify($dispute->user_id, '⚖️ Décision sur votre litige', $label, 'shield-check', 'success', $link, auth()->id());
        if ($dispute->seller_id) {
            Notifier::notify($dispute->seller_id, '⚖️ Décision de l\'administration', $label, 'shield-check', 'success', $link, auth()->id());
        }
        Notifier::mail($dispute->client->email, $dispute->client->name, 'Décision sur votre litige — ' . $dispute->order->order_number,
            '<h2>Votre litige a été examiné</h2><p>Décision : <strong>' . e($label) . '</strong></p><p>' . nl2br(e($data['admin_decision'])) . '</p>');

        return back()->with('success', 'Décision enregistrée et notifiée aux deux parties.');
    }

    /* =====================  RETOURS & REMBOURSEMENTS  ===================== */

    /** Vendeur concerné, ou admin pour les retours (suivi). */
    private function sellerSide(Dispute $d): string
    {
        $role = $this->role($d);
        abort_unless(in_array($role, ['seller', 'admin'], true), 403);
        return $role;
    }

    /** Décision et remboursement : le vendeur concerné ; l'admin seulement pour la boutique officielle (sans vendeur). */
    private function refundActor(Dispute $d): string
    {
        $role = $this->role($d);
        abort_unless($role === 'seller' || ($role === 'admin' && ! $d->seller_id), 403, 'Seul le vendeur concerné peut accepter ou refuser un remboursement et l\'effectuer.');
        return $role;
    }

    private function say(Dispute $d, string $text): void
    {
        DisputeMessage::create(['dispute_id' => $d->id, 'user_id' => auth()->id(), 'body' => $text, 'type' => 'text']);
    }

    /** Le vendeur (ou l'admin) demande au client de renvoyer le produit. */
    public function requestReturn(Dispute $dispute)
    {
        $this->sellerSide($dispute);
        if (! $dispute->is_open) {
            return back()->with('error', 'Ce litige est clôturé.');
        }
        if ($dispute->return_status) {
            return back()->with('error', 'Le retour a déjà été demandé.');
        }
        $data = request()->validate(['return_note' => 'nullable|string|max:500']);
        $note = trim((string) ($data['return_note'] ?? ''));

        $dispute->update(['return_status' => 'awaiting', 'return_note' => $note ?: null]);
        $this->say($dispute, '📦 Retour du produit demandé.' . ($note ? "\n" . $note : ' Merci de le renvoyer au vendeur ; il confirmera sa réception.'));
        Notifier::notify($dispute->user_id, '📦 Retour du produit demandé', 'Renvoyez le produit au vendeur (commande ' . $dispute->order->order_number . ').', 'box-arrow-in-left', 'warning', '/litiges/' . $dispute->id, auth()->id());

        return back()->with('success', 'Retour demandé : le client a été prévenu.');
    }

    /** Le produit est bien revenu chez le vendeur. */
    public function confirmReturn(Dispute $dispute)
    {
        $this->sellerSide($dispute);
        if ($dispute->return_status !== 'awaiting') {
            return back()->with('error', 'Aucun retour en attente.');
        }
        $dispute->update(['return_status' => 'received']);
        $this->say($dispute, '✅ Produit reçu en retour.');
        Notifier::notify($dispute->user_id, '✅ Produit reçu en retour', 'Le vendeur a bien reçu votre produit (' . $dispute->order->order_number . ').', 'check-circle', 'success', '/litiges/' . $dispute->id, auth()->id());

        return back()->with('success', 'Retour confirmé.');
    }

    /** Décision du vendeur sur le remboursement : accepter (montant) ou refuser (motif obligatoire). */
    public function approveRefund(Dispute $dispute)
    {
        $role = $this->refundActor($dispute);
        if (! $dispute->is_open) {
            return back()->with('error', 'Ce litige est déjà clôturé.');
        }
        if ($dispute->refund_decision) {
            return back()->with('error', 'Une décision a déjà été prise sur le remboursement.');
        }
        if ($role === 'seller' && $dispute->status === 'escalated') {
            return back()->with('error', 'Ce litige est en arbitrage : seule l\'administration peut le trancher.');
        }
        if ($dispute->return_status === 'awaiting' || ($dispute->request_type === 'return_refund' && $dispute->return_status !== 'received')) {
            return back()->with('error', 'Confirmez d\'abord avoir reçu le produit retourné, puis décidez du remboursement.');
        }

        $order = $dispute->order;
        $max   = max(0, (float) $order->total_amount - (int) $order->delivery_fee);
        $data  = request()->validate([
            'decision' => 'required|in:accept,refuse',
            'amount'   => 'required_if:decision,accept|nullable|numeric|min:1|max:' . $max,
            'reason'   => 'required_if:decision,refuse|nullable|string|min:10|max:1000',
        ], [
            'reason.required_if' => 'Indiquez le motif du refus (au moins 10 caractères) : il sera communiqué au client.',
            'reason.min'         => 'Le motif du refus doit contenir au moins 10 caractères.',
        ]);
        $link = '/litiges/' . $dispute->id;

        if ($data['decision'] === 'refuse') {
            $dispute->update(['refund_decision' => 'refused', 'refund_refusal_reason' => trim($data['reason']), 'status' => 'seller_replied']);
            $this->say($dispute, "❌ Remboursement refusé.\nMotif : " . trim($data['reason']));
            Notifier::notify($dispute->user_id, '❌ Remboursement refusé', 'Motif : ' . mb_strimwidth(trim($data['reason']), 0, 100, '…'), 'x-circle', 'danger', $link, auth()->id());
            Notifier::mail($dispute->client->email, $dispute->client->name, 'Remboursement refusé — ' . $order->order_number,
                '<h2>Votre demande de remboursement a été refusée</h2><p>Commande <strong>' . e($order->order_number) . '</strong>.</p>'
                . \App\Support\MailTemplate::note('<b>Motif du vendeur :</b><br>' . nl2br(e(trim($data['reason']))), 'warn')
                . '<p>Si vous n\'êtes pas d\'accord, vous pouvez demander l\'arbitrage de l\'administration depuis la page du litige.</p>'
                . \App\Support\MailTemplate::button(url($link), 'Voir mon litige'));
            $this->notifyAdmins($dispute, 'ℹ️ Remboursement refusé par le vendeur', 'Commande ' . $order->order_number);

            return back()->with('success', 'Refus enregistré : le client en est informé avec votre motif.');
        }

        $dispute->update([
            'refund_decision' => 'accepted', 'resolution' => 'refund', 'refund_amount' => $data['amount'], 'refund_status' => 'pending', 'status' => 'refund_pending',
        ]);
        $amount = number_format((float) $data['amount'], 0, ',', ' ') . ' FCFA';
        $this->say($dispute, "💸 Remboursement accepté : {$amount}. Il vous sera envoyé par Wave / Orange Money ; la preuve du paiement sera publiée ici.");
        Notifier::notify($dispute->user_id, '💸 Remboursement accepté', "{$amount} vous seront remboursés (commande {$order->order_number}).", 'cash-coin', 'success', $link, auth()->id());
        Notifier::mail($dispute->client->email, $dispute->client->name, 'Remboursement accepté — ' . $order->order_number,
            '<h2>Votre remboursement est accepté</h2><p>Montant : <strong>' . e($amount) . '</strong> (commande ' . e($order->order_number) . ').</p><p>Il vous sera envoyé par Wave ou Orange Money. Le vendeur publiera la preuve du paiement dans la discussion du litige.</p>'
            . \App\Support\MailTemplate::button(url($link), 'Suivre mon remboursement'));

        return back()->with('success', 'Remboursement accepté. Envoyez l\'argent au client puis publiez la preuve (référence ou photo).');
    }

    /** Remboursement envoyé : la preuve (référence de transaction et/ou photo) est obligatoire et publiée dans la discussion. */
    public function markRefunded(Dispute $dispute)
    {
        $role = $this->refundActor($dispute);
        if ($dispute->refund_status !== 'pending') {
            return back()->with('error', 'Aucun remboursement en attente.');
        }
        $data = request()->validate([
            'refund_note' => 'nullable|string|max:255',
            'proof'       => 'nullable|file|max:10240|mimes:jpg,jpeg,png,webp,pdf',
        ], ['proof.mimes' => 'La preuve doit être une photo (JPG, PNG, WEBP) ou un PDF.', 'proof.max' => 'La preuve est trop volumineuse (10 Mo maximum).']);
        $reference = trim((string) ($data['refund_note'] ?? ''));
        if ($reference === '' && ! request()->hasFile('proof')) {
            return back()->withInput()->with('error', 'Preuve obligatoire : indiquez la référence de la transaction (Wave / Orange Money) ou joignez une photo / capture du paiement.');
        }

        $msg = ['dispute_id' => $dispute->id, 'user_id' => auth()->id(), 'type' => 'text'];
        $proofPath = $proofName = null;
        if (request()->hasFile('proof')) {
            $file = request()->file('proof');
            $mime = (string) $file->getMimeType();
            $proofPath = $file->store('chat', 'local');
            $proofName = \Illuminate\Support\Str::limit(basename($file->getClientOriginalName()), 150, '');
            $msg += ['attachment_path' => $proofPath, 'attachment_name' => $proofName, 'attachment_mime' => $mime, 'attachment_size' => $file->getSize()];
            $msg['type'] = str_starts_with($mime, 'image/') ? 'image' : 'file';
        }

        $amount = $dispute->formatted_refund;
        $dispute->update([
            'refund_status' => 'done', 'refunded_at' => now(), 'refund_note' => $reference ?: null, 'status' => 'refund_sent',
            'refund_proof_path' => $proofPath, 'refund_proof_name' => $proofName,
        ]);
        $dispute->order->update(['payment_status' => 'refunded']);

        // La réponse (avec la preuve) est publiée dans la discussion du litige
        $msg['body'] = "✅ Remboursement de {$amount} effectué." . ($reference !== '' ? "\nRéférence : {$reference}" : '') . ($proofPath ? "\nPreuve de paiement jointe ci-dessous." : '');
        DisputeMessage::create($msg);

        $link = '/litiges/' . $dispute->id;
        Notifier::notify($dispute->user_id, '✅ Remboursement envoyé', "{$amount} vous ont été envoyés (commande {$dispute->order->order_number}). L'administration vous demandera de confirmer la réception.", 'cash-coin', 'success', $link, auth()->id());
        Notifier::mail($dispute->client->email, $dispute->client->name, 'Remboursement envoyé — ' . $dispute->order->order_number,
            '<h2>Votre remboursement a été envoyé</h2><p>Montant : <strong>' . e($amount) . '</strong> (commande ' . e($dispute->order->order_number) . ').</p>'
            . ($reference !== '' ? '<p>Référence : <strong>' . e($reference) . '</strong></p>' : '')
            . '<p>L\'administration va vous demander de confirmer que vous avez bien reçu l\'argent.</p>'
            . \App\Support\MailTemplate::button(url($link), 'Voir ma preuve de remboursement'));
        $this->notifyAdmins($dispute, '💸 Remboursement envoyé — à faire confirmer', 'Demandez au client de confirmer la réception (commande ' . $dispute->order->order_number . ').');
        if ($role === 'admin') {
            Activity::log('dispute.refund', "Remboursement de {$amount} marqué effectué (commande {$dispute->order->order_number})", $dispute);
        }

        return back()->with('success', 'Preuve publiée dans la discussion. L\'administration va demander au client de confirmer la réception.');
    }

    /** ADMIN : demande au client de confirmer qu'il a bien reçu l'argent. */
    public function requestClientConfirm(Dispute $dispute)
    {
        abort_unless($this->role($dispute) === 'admin', 403);
        if ($dispute->refund_status !== 'done' || ! in_array($dispute->status, ['refund_sent', 'awaiting_client'], true)) {
            return back()->with('error', 'Le remboursement doit d\'abord être envoyé (avec sa preuve) par le vendeur.');
        }
        $dispute->update(['status' => 'awaiting_client', 'client_confirm_status' => 'requested', 'client_confirm_requested_at' => now()]);

        $this->say($dispute, "🔔 L'administration vous demande de confirmer que vous avez bien reçu votre remboursement de {$dispute->formatted_refund}. Utilisez les boutons « Oui, j'ai reçu » / « Non, pas encore » sur cette page.");
        $link = '/litiges/' . $dispute->id;
        Notifier::notify($dispute->user_id, '🔔 Confirmez votre remboursement', "Avez-vous bien reçu {$dispute->formatted_refund} ? Merci de le confirmer (commande {$dispute->order->order_number}).", 'cash-coin', 'warning', $link, auth()->id());
        Notifier::mail($dispute->client->email, $dispute->client->name, 'Confirmez la réception de votre remboursement — ' . $dispute->order->order_number,
            '<h2>Avez-vous bien reçu votre remboursement ?</h2><p>Le vendeur indique vous avoir envoyé <strong>' . e($dispute->formatted_refund) . '</strong> (commande ' . e($dispute->order->order_number) . ').</p>'
            . '<p>Merci de confirmer la réception depuis la page de votre litige : cela permet à l\'administration de le clôturer.</p>'
            . \App\Support\MailTemplate::button(url($link), 'Confirmer la réception'));
        if ($dispute->seller_id) {
            Notifier::notify($dispute->seller_id, '🔔 Confirmation demandée au client', 'Commande ' . $dispute->order->order_number, 'hourglass-split', 'info', $link, auth()->id());
        }

        return back()->with('success', 'Demande de confirmation envoyée au client.');
    }

    /** CLIENT : confirme (ou non) la réception du remboursement. */
    public function clientConfirm(Dispute $dispute)
    {
        abort_unless($this->role($dispute) === 'client', 403);
        if ($dispute->status !== 'awaiting_client') {
            return back()->with('error', 'Aucune confirmation n\'est attendue pour ce litige.');
        }
        $data = request()->validate(['received' => 'required|in:yes,no', 'note' => 'nullable|string|max:500']);
        $link = '/litiges/' . $dispute->id;
        $num  = $dispute->order->order_number;

        if ($data['received'] === 'yes') {
            $dispute->update(['status' => 'client_confirmed', 'client_confirm_status' => 'confirmed', 'client_confirmed_at' => now()]);
            $this->say($dispute, "✅ J'ai bien reçu mon remboursement de {$dispute->formatted_refund}. Merci !");
            $this->notifyAdmins($dispute, '✅ Réception confirmée par le client', "Vous pouvez clôturer le litige (commande {$num}).");
            if ($dispute->seller_id) {
                Notifier::notify($dispute->seller_id, '✅ Le client a confirmé le remboursement', "Commande {$num}", 'check-circle', 'success', $link, auth()->id());
            }

            return back()->with('success', 'Merci ! Votre confirmation est transmise à l\'administration, qui clôturera le litige.');
        }

        $note = trim((string) ($data['note'] ?? ''));
        $dispute->update(['status' => 'refund_sent', 'client_confirm_status' => 'not_received']);
        $this->say($dispute, "⚠️ Je n'ai pas encore reçu mon remboursement de {$dispute->formatted_refund}." . ($note !== '' ? "\n" . $note : ''));
        $this->notifyAdmins($dispute, '⚠️ Remboursement non reçu', "Le client dit ne pas avoir reçu l'argent (commande {$num}).");
        if ($dispute->seller_id) {
            Notifier::notify($dispute->seller_id, '⚠️ Le client n\'a pas reçu le remboursement', "Vérifiez le paiement (commande {$num}).", 'exclamation-triangle', 'danger', $link, auth()->id());
        }

        return back()->with('success', 'Signalé : l\'administration et le vendeur vont vérifier le paiement.');
    }

    /** ADMIN : clôture finale, uniquement après la confirmation du client. */
    public function adminClose(Dispute $dispute)
    {
        abort_unless($this->role($dispute) === 'admin', 403);
        if ($dispute->status !== 'client_confirmed') {
            return back()->with('error', 'Le litige ne peut être clôturé qu\'après la confirmation de réception par le client.');
        }
        $data = request()->validate(['note' => 'nullable|string|max:1000']);
        $note = trim((string) ($data['note'] ?? ''));

        $dispute->update([
            'status' => 'resolved', 'resolution' => 'refund', 'resolved_at' => now(),
            'admin_decision' => $dispute->admin_decision ?: ($note !== '' ? $note : 'Remboursement effectué et confirmé par le client.'),
        ]);
        $this->say($dispute, '🔒 Litige clôturé par l\'administration.' . ($note !== '' ? "\n" . $note : ' Merci à tous les deux.'));
        Activity::log('dispute.close', "Litige {$dispute->order->order_number} clôturé après remboursement confirmé", $dispute);

        $link = '/litiges/' . $dispute->id;
        Notifier::notify($dispute->user_id, '🔒 Litige clôturé', 'Remboursement confirmé : votre litige est clôturé.', 'check-circle', 'success', $link, auth()->id());
        if ($dispute->seller_id) {
            Notifier::notify($dispute->seller_id, '🔒 Litige clôturé', 'Commande ' . $dispute->order->order_number, 'check-circle', 'success', $link, auth()->id());
        }
        Notifier::mail($dispute->client->email, $dispute->client->name, 'Litige clôturé — ' . $dispute->order->order_number,
            '<h2>Votre litige est clôturé</h2><p>Votre remboursement de <strong>' . e((string) $dispute->formatted_refund) . '</strong> a été confirmé. Merci pour votre confiance.</p>');

        return back()->with('success', 'Litige clôturé.');
    }
}
