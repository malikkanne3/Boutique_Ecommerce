<?php
namespace App\Services;

use App\Models\{Order, Product, Review, User};
use Illuminate\Support\Facades\{DB, Schema};

/** Analyse par règles : elle observe et prévient l'admin, elle ne décide jamais. */
class Certification
{
    public static function analyse(User $u): array
    {
        $done = Order::where('seller_id', $u->id)->where('status', 'delivered')->count();
        $ids = Product::where('seller_id', $u->id)->pluck('id');
        $reviews = Review::whereIn('product_id', $ids);
        $n = (clone $reviews)->count();
        $avg = round((float) $reviews->avg('rating'), 1);
        $checks = [
            ['Adresse de la boutique ou du point de retrait', filled($u->shop_location) || filled($u->address), filled($u->shop_location ?: $u->address) ? 'Renseignée' : 'Manquante'],
            ['5 commandes livrées (non annulées)', $done >= 5, "$done / 5"],
            ['Note moyenne d’au moins 4 sur 5', $n > 0 && $avg >= 4, $n ? "$avg / 5 ($n avis)" : 'Aucun avis'],
            ['Logo, description et horaires', filled($u->shop_logo) && filled($u->shop_description) && filled($u->shop_hours), collect(['logo' => $u->shop_logo, 'description' => $u->shop_description, 'horaires' => $u->shop_hours])->filter(fn ($v) => blank($v))->keys()->whenEmpty(fn ($c) => $c->push('Complet'), fn ($c) => $c->prepend('Manque :'))->implode(' ')],
            ['10 produits dans la boutique', $ids->count() >= 10, $ids->count() . ' / 10'],
        ];

        $total = Order::where('seller_id', $u->id)->count();
        $cancel = Order::where('seller_id', $u->id)->where('status', 'cancelled')->count();
        $alerts = array_values(array_filter([
            $total >= 5 && $cancel / $total > .3 ? "Annulations élevées : $cancel sur $total commandes." : null,
            Order::where('seller_id', $u->id)->where('user_id', $u->id)->exists() ? 'Le vendeur a passé des commandes dans sa propre boutique.' : null,
            $done >= 5 && Order::where('seller_id', $u->id)->where('status', 'delivered')->select('user_id')->groupBy('user_id')->havingRaw('COUNT(*) > ?', [$done * .7])->exists() ? 'Plus de 70 % des ventes viennent d’un seul client.' : null,
            Product::where('seller_id', $u->id)->where('is_blocked', true)->exists() ? 'Au moins un produit est bloqué par l’administration.' : null,
        ]));

        return ['checks' => $checks, 'met' => count(array_filter(array_column($checks, 1))), 'alerts' => $alerts];
    }

    public static function row(int $userId): object
    {
        return DB::table('certifications')->where('user_id', $userId)->first() ?? (object) ['status' => 'none', 'reason' => null, 'alert' => null, 'updated_at' => null];
    }

    public static function save(int $userId, array $data): void
    {
        DB::table('certifications')->updateOrInsert(['user_id' => $userId], $data + ['updated_at' => now()]);
    }

    /** Prévient l'admin (une seule fois par situation). */
    public static function watch(User $u): void
    {
        if (! Schema::hasTable('certifications')) return;
        $a = self::analyse($u);
        $row = self::row($u->id);
        $alert = $a['alerts'] ? md5(implode($a['alerts'])) : null;

        if ($row->status === 'none' && $a['met'] >= 4) {
            self::save($u->id, ['status' => 'pending']);
            self::tell("Certification à valider : {$u->display_name}", "{$a['met']} conditions sur 5 sont remplies.");
        }
        if ($alert && $alert !== $row->alert) {
            self::save($u->id, ['alert' => $alert]);
            self::tell("Activité à vérifier : {$u->display_name}", implode(' ', $a['alerts']));
        }
    }

    private static function tell(string $title, string $body): void
    {
        foreach (User::where('role', 'admin')->where('status', 'active')->get() as $admin) {
            Notifier::notify($admin->id, $title, $body, 'patch-check', 'primary', route('admin.certifications'));
            Notifier::mail($admin->email, $admin->name, $title, '<p>' . e($body) . '</p><p><a href="' . route('admin.certifications') . '">Analyser le compte</a></p>');
        }
    }
}
