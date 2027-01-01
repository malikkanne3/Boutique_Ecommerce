<?php
namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Portal;

/** Toutes les transitions de statut d'une commande (un seul endroit, mêmes notifications partout). */
class OrderWorkflow
{
    public static function confirm(Order $order): bool
    {
        if ($order->status !== 'pending') {
            return false;
        }
        $order->update(['status' => 'confirmed']);

        Notifier::notify($order->user_id, '✅ Commande confirmée', "Votre commande {$order->order_number} a été confirmée par {$order->seller_name}.", 'check-circle', 'success', '/my-orders/' . $order->id, $order->seller_id);
        Notifier::mail($order->customer_email, $order->customer_name, '✅ Commande confirmée - ' . $order->order_number,
            '<h2>Votre commande est confirmée ✅</h2><p>Bonne nouvelle : <strong>' . e($order->seller_name) . '</strong> a confirmé votre commande et la prépare pour l\'expédition.</p>'
            . \App\Support\MailTemplate::orderSummary($order)
            . \App\Support\MailTemplate::button(url('/my-orders/' . $order->id), 'Suivre ma commande'));
        return true;
    }

    /** Assigne (ou réassigne après un incident) un livreur disponible. */
    public static function assign(Order $order, User $livreur): bool
    {
        if (! in_array($order->status, ['confirmed', 'assigned', 'problem'], true) || ! $livreur->isLivreur()) {
            return false;
        }
        $order->update([
            'livreur_id' => $livreur->id, 'status' => 'assigned',
            'incident_type' => null, 'incident_note' => null, 'incident_at' => null,
            'delivery_code' => null, 'courier_lat' => null, 'courier_lng' => null, 'courier_updated_at' => null,
        ]);

        Notifier::notify($livreur->id, '🚀 Nouvelle livraison', "La commande {$order->order_number} vous a été assignée.", 'truck', 'warning', Portal::path('livreur', 'dashboard'), auth()->id());
        Notifier::mail($livreur->email, $livreur->name, '🚀 Nouvelle livraison - ' . $order->order_number,
            '<h2>Nouvelle livraison assignée 🚀</h2><p>La commande <strong>' . e($order->order_number) . '</strong> vous a été confiée.</p>'
            . \App\Support\MailTemplate::note('<b>Client :</b> ' . e($order->customer_name) . '<br><b>Téléphone :</b> ' . e((string) $order->customer_phone) . '<br><b>Adresse :</b> ' . e($order->shipping_address)
                . ($order->payment_status === 'paid' ? '<br><b>Paiement :</b> déjà payé, rien à encaisser.' : ''), 'info')
            . \App\Support\MailTemplate::button(Portal::url('livreur', 'dashboard'), 'Ouvrir mes livraisons', '#ea580c'));
        return true;
    }

    /** $by : 'client' | 'seller' */
    public static function cancel(Order $order, string $by = 'seller'): bool
    {
        if (! in_array($order->status, ['pending', 'confirmed', 'assigned', 'problem'], true)) {
            return false;
        }

        $livreurId = $order->livreur_id;
        $order->update(['status' => 'cancelled', 'livreur_id' => null, 'delivery_code' => null]);

        // Code promo : l'utilisation est rendue au client si c'est cette commande qui l'avait enregistrée
        if ($order->coupon_code && \Illuminate\Support\Facades\Schema::hasTable('coupon_uses')) {
            $use = \App\Models\CouponUse::where('order_id', $order->id)->first();
            if ($use) {
                \App\Models\Coupon::where('id', $use->coupon_id)->where('uses', '>', 0)->decrement('uses');
                $use->delete();
            }
        }

        // Quantités limitées : les exemplaires retournent en stock
        $order->loadMissing('products');
        foreach ($order->products as $p) {
            $p->giveBackStock((int) $p->pivot->quantity);
        }

        if ($by === 'client') {
            Notifier::toSellerSide($order, '❌ Commande annulée', "Le client a annulé la commande {$order->order_number}.", 'x-circle', 'danger', 'order', $order->user_id);
        } else {
            Notifier::notify($order->user_id, '❌ Commande annulée', "Votre commande {$order->order_number} a été annulée.", 'x-circle', 'danger', '/my-orders/' . $order->id, $order->seller_id);
        }
        Notifier::notify($livreurId, '❌ Livraison annulée', "La commande {$order->order_number} a été annulée.", 'x-circle', 'danger', Portal::path('livreur', 'dashboard'));
        return true;
    }

    /** Le livreur accepte : un code de livraison à 4 chiffres est envoyé au client. */
    public static function accept(Order $order): bool
    {
        if ($order->status !== 'assigned') {
            return false;
        }
        $code = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $order->update(['status' => 'delivering', 'delivery_code' => $code]);

        Notifier::notify($order->user_id, '🚚 Votre commande est en route', "Commande {$order->order_number} en livraison. Votre code de livraison : {$code} — donnez-le au livreur à la réception.", 'truck', 'info', '/my-orders/' . $order->id, $order->livreur_id);
        Notifier::mail($order->customer_email, $order->customer_name, '🚚 Votre commande est en route - ' . $order->order_number,
            '<h2>Votre commande est en route 🚚</h2><p>Le livreur est en chemin. À la réception, donnez-lui ce code pour confirmer la livraison :</p>'
            . \App\Support\MailTemplate::code($code, 'Code de livraison — ne le donnez qu\'à la réception de votre colis')
            . \App\Support\MailTemplate::button(url('/my-orders/' . $order->id), 'Suivre le livreur sur la carte'));
        Notifier::toSellerSide($order, '🚚 Livraison acceptée', "{$order->livreur?->name} a pris en charge {$order->order_number}.", 'truck', 'info', 'order', $order->livreur_id);
        return true;
    }

    public static function refuse(Order $order): bool
    {
        if ($order->status !== 'assigned') {
            return false;
        }
        $name = $order->livreur?->name ?? 'Le livreur';
        $actor = $order->livreur_id;
        $order->update(['status' => 'confirmed', 'livreur_id' => null]);
        Notifier::toSellerSide($order, '⚠️ Livraison refusée', "{$name} a refusé {$order->order_number}. Assignez un autre livreur.", 'x-circle', 'danger', 'order', $actor);
        return true;
    }

    /** Preuve de livraison validée (code ou photo) : la commande est livrée et la course rémunérée. */
    public static function deliver(Order $order, ?string $proofPath = null): bool
    {
        if (! in_array($order->status, ['assigned', 'delivering'], true)) {
            return false;
        }
        $data = [
            'status' => 'delivered', 'delivered_at' => now(),
            'courier_fee' => $order->courier_earning, // part des frais de livraison de la zone (ou montant fixe)
            'courier_lat' => null, 'courier_lng' => null, 'courier_updated_at' => null,
        ];
        if ($proofPath) {
            $data['proof_path'] = $proofPath;
        }
        $order->update($data);

        Notifier::notify($order->user_id, '🎉 Commande livrée', "Votre commande {$order->order_number} a été livrée. Merci ! Pensez à noter votre achat.", 'bag-check', 'success', '/my-orders/' . $order->id, $order->livreur_id);
        Notifier::toSellerSide($order, '📦 Commande livrée', "La commande {$order->order_number} a été livrée.", 'check2-all', 'success', 'order', $order->livreur_id);
        // Dernier e-mail du parcours : la FACTURE (logo E-Shop SN + logo de la boutique) est incluse dans le message et jointe en fichier
        $order->loadMissing(['products', 'seller', 'user']);
        Notifier::mail($order->customer_email, $order->customer_name, '🎉 Commande livrée - votre facture ' . $order->order_number,
            '<h2>Commande livrée 🎉</h2><p>Bonjour <strong>' . e($order->customer_name) . '</strong>, votre commande <strong>' . e($order->order_number) . '</strong> a bien été livrée. Merci pour votre confiance !</p>'
            . '<p>Voici votre <strong>facture</strong>. Elle est aussi jointe à ce message au format <strong>PDF</strong> : ouvrez le fichier pour la consulter, la télécharger ou l\'imprimer.</p>'
            . \App\Support\MailTemplate::invoice($order)
            . '<p>Un avis nous aide beaucoup : donnez votre opinion sur vos produits.</p>'
            . \App\Support\MailTemplate::button(url('/my-orders/' . $order->id), 'Noter mon achat'),
            ['preheader' => 'Votre commande ' . $order->order_number . ' est livrée. Votre facture est incluse dans ce message.', 'embeds' => \App\Support\MailTemplate::invoiceEmbeds($order), 'attachments' => [\App\Support\MailTemplate::invoiceAttachment($order)]]);
        return true;
    }

    /** Le livreur signale un incident : la commande repasse au vendeur, qui peut réassigner ou annuler. */
    public static function reportIncident(Order $order, string $type, ?string $note): bool
    {
        if (! in_array($order->status, ['assigned', 'delivering'], true)) {
            return false;
        }
        $actor = $order->livreur_id;
        $label = Order::INCIDENTS[$type] ?? 'Incident';
        $order->update([
            'status' => 'problem', 'incident_type' => $type, 'incident_note' => $note, 'incident_at' => now(),
            'courier_lat' => null, 'courier_lng' => null, 'courier_updated_at' => null,
        ]);

        Notifier::toSellerSide($order, '⚠️ Problème de livraison', "{$order->order_number} : {$label}. Réassignez un livreur ou contactez le client.", 'exclamation-triangle', 'danger', 'order', $actor);
        Notifier::notify($order->user_id, '⚠️ Souci de livraison', "Le livreur n'a pas pu vous livrer la commande {$order->order_number} ({$label}). Le vendeur va vous recontacter.", 'exclamation-triangle', 'warning', '/my-orders/' . $order->id, $actor);
        return true;
    }
}
