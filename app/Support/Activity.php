<?php
namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/** Journal d'activité : qui a fait quoi, et quand. N'interrompt jamais l'action en cours. */
class Activity
{
    public const ACTIONS = [
        'user.create'         => 'Compte créé',
        'user.approve'        => 'Vendeur approuvé',
        'user.reject'         => 'Demande refusée',
        'user.suspend'        => 'Compte suspendu',
        'user.activate'       => 'Compte réactivé',
        'user.delete'         => 'Compte supprimé',
        'user.role'           => 'Rôle modifié',
        'user.reset_password' => 'Mot de passe réinitialisé',
        'user.verify'         => 'Badge vérifié',
        'product.block'       => 'Produit bloqué',
        'product.unblock'     => 'Produit débloqué',
        'product.delete'      => 'Produit supprimé',
        'order.cancel'        => 'Commande annulée',
        'dispute.decide'      => 'Litige tranché',
        'dispute.refund'      => 'Remboursement effectué',
        'user'                => 'Compte',
        'product'             => 'Produit',
        'order'               => 'Commande',
        'dispute'             => 'Litige',
        'announcement'        => 'Annonce',
        'category'            => 'Catégorie',
        'zone'                => 'Zone de livraison',
        'backup'              => 'Sauvegarde',
        'review'              => 'Avis',
    ];

    public static function log(string $action, string $description, ?Model $subject = null): void
    {
        try {
            ActivityLog::create([
                'user_id'      => auth()->id(),
                'action'       => $action,
                'description'  => mb_substr($description, 0, 500),
                'subject_type' => $subject ? class_basename($subject) : null,
                'subject_id'   => $subject?->getKey(),
                'ip'           => request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Libellé lisible d'une action (gère les familles : « zone.create » → « Zone de livraison »). */
    public static function label(string $action): string
    {
        return self::ACTIONS[$action] ?? self::ACTIONS[explode('.', $action)[0]] ?? $action;
    }
}
