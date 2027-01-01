<?php
namespace App\Services;

use App\Models\{Dispute, Notification, Order, Product, User};

/** Adminix surveille la plateforme : alerte dans l'application et push, jamais d'e-mail. */
class AdminWatch
{
    public static function issues(): array
    {
        $late = Order::whereIn('status', ['pending', 'confirmed'])->where('created_at', '<', now()->subDay())->count();
        $problem = Order::where('status', 'problem')->count();
        $disputes = Dispute::whereNull('resolved_at')->count();
        $sellers = User::where('role', 'vendeur')->where('status', 'pending')->count();
        $empty = Product::where('is_active', true)->where('is_available', false)->count();

        return array_filter([
            'late' => $late ? "$late commande(s) sans avancement depuis plus de 24 h." : null,
            'problem' => $problem ? "$problem commande(s) signalée(s) en problème." : null,
            'disputes' => $disputes ? "$disputes litige(s) non résolu(s)." : null,
            'sellers' => $sellers ? "$sellers compte(s) vendeur en attente de validation." : null,
            'empty' => $empty >= 10 ? "$empty produits visibles sont en rupture." : null,
        ]);
    }

    public static function run(): void
    {
        $titles = ['late' => 'Commandes en retard', 'problem' => 'Commandes à problème', 'disputes' => 'Litiges à traiter', 'sellers' => 'Vendeurs à valider', 'empty' => 'Ruptures nombreuses'];
        $admins = User::where('role', 'admin')->where('status', 'active')->pluck('id');
        foreach (self::issues() as $key => $body) {
            $title = 'Adminix : ' . $titles[$key];
            foreach ($admins as $id) {
                // pas de répétition : même alerte au plus une fois par jour
                if (! Notification::where('user_id', $id)->where('title', $title)->where('body', $body)->where('created_at', '>', now()->subDay())->exists()) {
                    Notifier::notify($id, $title, $body, 'shield-exclamation', 'danger');
                }
            }
        }
    }
}
