<?php
namespace App\Services;

use App\Models\{Dispute, Order, Product, Review, User};

/** Réponses d'Adminix, calculées directement sur la base. Lecture seule. */
class AdminBrain
{
    private static function money($n): string { return number_format((int) $n, 0, ',', ' ') . ' FCFA'; }

    /** Toutes les boutiques avec leurs chiffres réels (commandes livrées, toutes périodes). */
    private static function shops()
    {
        $sales = Order::where('status', 'delivered')->selectRaw('seller_id, COUNT(*) as n, SUM(total_amount) as s')->groupBy('seller_id')->get()->keyBy('seller_id');

        return User::whereIn('id', $sales->keys())->orWhere('role', 'vendeur')->get()
            ->map(fn ($u) => ['u' => $u, 'n' => (int) ($sales[$u->id]->n ?? 0), 's' => (int) ($sales[$u->id]->s ?? 0)])
            ->sortByDesc('s')->values();
    }

    /** Alertes de toutes les boutiques, y compris celles déjà certifiées. */
    public static function shopAlerts(): array
    {
        $out = [];
        foreach (User::where('role', 'vendeur')->get() as $u) {
            $a = Certification::analyse($u);
            foreach ($a['alerts'] as $alert) $out[] = "{$u->display_name} : $alert";
            if ($u->is_verified && $a['met'] < 4) $out[] = "{$u->display_name} : certifiée alors que {$a['met']} condition(s) sur 5 sont remplies (badge attribué par l’admin ou critères perdus).";
        }
        return $out;
    }

    public static function shopReport(User $u): string
    {
        $a = Certification::analyse($u);
        $orders = Order::where('seller_id', $u->id);
        $count = fn (string $s) => (clone $orders)->where('status', $s)->count();
        $lines = [
            "Boutique {$u->display_name} (compte {$u->status})",
            'Commandes : ' . (clone $orders)->count() . ' au total, ' . $count('delivered') . ' livrées, ' . $count('cancelled') . ' annulées, ' . $count('problem') . ' en problème.',
            'Ventes livrées : ' . self::money((clone $orders)->where('status', 'delivered')->sum('total_amount')),
            'Produits : ' . Product::where('seller_id', $u->id)->count(),
            'Certification : ' . ($u->is_verified ? 'attribuée' : 'non attribuée') . ", {$a['met']} condition(s) sur 5.",
        ];
        foreach ($a['checks'] as $c) if (! $c[1]) $lines[] = "✗ {$c[0]} : {$c[2]}";
        foreach ($a['alerts'] as $x) $lines[] = "⚠ $x";
        return implode("\n", $lines);
    }

    public static function report(string $key): string
    {
        $list = fn (array $i, string $empty) => $i ? '• ' . implode("\n• ", $i) : $empty;
        $role = fn (string $r) => User::where('role', $r)->count();
        $delivered = fn () => Order::where('status', 'delivered');
        $since = fn ($d) => (clone $delivered())->whereRaw('COALESCE(delivered_at, updated_at) >= ?', [$d]);
        $st = fn (string $s) => Order::where('status', $s)->count();

        return match ($key) {
            'a_users' => User::count() . ' utilisateurs : ' . $role('client') . ' clients, ' . $role('vendeur') . ' vendeurs, ' . $role('livreur') . ' livreurs, ' . $role('admin') . ' admin.',
            'a_sales' => Order::count() . ' commandes : ' . $st('delivered') . ' livrées, ' . $st('pending') . ' en attente, ' . $st('cancelled') . ' annulées, ' . $st('problem') . " en problème.\nVentes livrées au total : " . self::money($delivered()->sum('total_amount'))
                . "\nAujourd’hui : " . self::money($since(today())->sum('total_amount')) . "\nCette semaine : " . self::money($since(now()->startOfWeek())->sum('total_amount')) . "\nCe mois : " . self::money($since(now()->startOfMonth())->sum('total_amount')),
            'a_sellers' => "Classement sur toutes les ventes livrées :\n" . $list(self::shops()->take(5)->map(fn ($x) => "{$x['u']->display_name} : " . self::money($x['s']) . " ({$x['n']} commandes livrées)")->all(), 'Aucune boutique.'),
            'a_products' => $list(\Illuminate\Support\Facades\DB::table('order_product')->join('orders', 'orders.id', '=', 'order_product.order_id')->join('products', 'products.id', '=', 'order_product.product_id')->where('orders.status', 'delivered')->groupBy('products.id', 'products.name')->selectRaw('products.name, SUM(order_product.quantity) as q')->orderByDesc('q')->limit(5)->get()->map(fn ($r) => "{$r->name} : {$r->q} vendu(s)")->all(), 'Aucune vente livrée.'),
            'a_disputes' => Dispute::whereNull('resolved_at')->count() . ' litige(s) ouvert(s) sur ' . Dispute::count() . '.',
            'a_problems' => $list(Order::where('status', 'problem')->orWhere(fn ($q) => $q->whereIn('status', ['pending', 'confirmed'])->where('created_at', '<', now()->subDay()))->latest()->take(8)->get()->map(fn ($o) => "{$o->order_number} : {$o->status_label}, " . self::money($o->total_amount))->all(), 'Aucune commande problématique.'),
            'a_accounts' => User::where('status', 'active')->count() . ' comptes actifs, ' . User::where('status', '!=', 'active')->count() . " inactifs ou en attente. Je ne modifie aucun compte : passez par « Utilisateurs ».",
            'a_alerts' => $list(array_merge(array_values(AdminWatch::issues()), self::shopAlerts()), 'Aucune alerte détectée sur les points que je contrôle.'),
            'a_certif' => $list(User::where('role', 'vendeur')->get()->map(fn ($u) => $u->display_name . ' : ' . ($u->is_verified ? 'certifiée' : 'non certifiée') . ', ' . Certification::analyse($u)['met'] . '/5')->all(), 'Aucun vendeur.'),
            'a_stock' => $list(Product::where('is_available', false)->take(10)->pluck('name')->all(), 'Aucun produit en rupture.'),
            'a_couriers' => $list(User::where('role', 'livreur')->get()->map(fn ($u) => "{$u->name} : " . Order::where('livreur_id', $u->id)->where('status', 'delivered')->count() . ' livraisons, ' . Order::where('livreur_id', $u->id)->whereNotIn('status', ['delivered', 'cancelled'])->count() . ' en cours')->all(), 'Aucun livreur.'),
            'a_reviews' => Review::count() . ' avis, note moyenne ' . round((float) Review::avg('rating'), 1) . ' / 5.',
            default => self::report('a_users') . "\n\n" . self::report('a_sales') . "\n\nÀ surveiller :\n" . self::report('a_alerts'),
        };
    }

    /** Comprend la question ; null si aucun sujet ne correspond. */
    public static function intent(string $t): ?string
    {
        foreach ([
            'a_alerts' => 'alerte|suspect|fraude|risque|anomalie|urgent|surveill|probleme sur la plateforme|quoi de neuf',
            'a_certif' => 'certif|badge',
            'a_sellers' => '(meilleur|top|classement|performan).*(vendeur|boutique)|(vendeur|boutique).*(meilleur|plus)',
            'a_products' => '(produit|article).*(vendu|populaire|meilleur)|meilleur.*(produit|article)',
            'a_couriers' => 'livreur',
            'a_disputes' => 'litige|reclamation|plainte|rembours',
            'a_problems' => 'problemati|retard|bloque|incident|probleme',
            'a_stock' => 'rupture|stock',
            'a_reviews' => '\bavis\b|note moyenne',
            'a_accounts' => 'compte|suspend|suspendu',
            'a_users' => 'utilisateur|inscrit|client|vendeur',
            'a_sales' => 'vente|commande|chiffre|revenu|volume|gagne',
            'a_summary' => 'resume|bilan|activite|statisti|plateforme|synthese',
        ] as $key => $pattern) {
            if (preg_match('/' . $pattern . '/', $t)) return $key;
        }
        return null;
    }

    /** Boutons vers les pages qui correspondent au sujet. */
    public static function links(string $key): array
    {
        $orders = ['Voir les commandes', 'admin.orders.index'];
        $users = ['Gérer les utilisateurs', 'admin.users.index'];
        $certif = ['Voir les certifications', 'admin.certifications'];
        $products = ['Voir les produits', 'admin.products.index'];
        $disputes = ['Traiter les litiges', 'disputes.index'];
        $map = [
            'a_users' => [$users], 'a_accounts' => [$users], 'a_couriers' => [$users],
            'a_sales' => [$orders], 'a_problems' => [$orders],
            'a_sellers' => [$users, $orders], 'a_products' => [$products], 'a_stock' => [$products],
            'a_certif' => [$certif], 'a_alerts' => [$certif, $orders, $disputes],
            'a_disputes' => [$disputes], 'a_reviews' => [['Voir les avis', 'admin.reviews.index']],
            'a_shop' => [$certif, $users, $orders],
            'a_summary' => [['Voir le journal d’activité', 'admin.activity.index'], $orders],
        ];

        return array_values(array_map(
            fn ($l) => ['label' => $l[0], 'url' => route($l[1])],
            array_filter($map[$key] ?? [], fn ($l) => \Illuminate\Support\Facades\Route::has($l[1]))
        ));
    }

    public static function ask(string $t, callable $normalize): ?array
    {
        foreach (User::where('role', 'vendeur')->get() as $u) {
            $name = $normalize((string) $u->display_name);
            if (strlen($name) > 2 && str_contains(" $t ", " $name ")) return [self::shopReport($u), self::links('a_shop')];
        }
        $key = self::intent($t);
        return $key ? [self::report($key), self::links($key)] : null;
    }
}
