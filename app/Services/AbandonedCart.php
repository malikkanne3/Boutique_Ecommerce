<?php
namespace App\Services;

use App\Models\Product;
use App\Models\User;
use App\Support\MailTemplate;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Relance des paniers abandonnés : notification + e-mail « Vous avez oublié des articles ».
 * Règle : panier inchangé depuis 6 h (et moins de 14 jours), au plus une relance tous les 3 jours, jamais deux fois pour le même panier.
 */
class AbandonedCart
{
    public const AFTER_HOURS = 6;

    /** Version « sans tâche planifiée » : toutes les 30 min au plus, déclenchée par l'activité du site. Ne plante jamais. */
    public static function runIfDue(): void
    {
        try {
            if (Cache::add('cart-reminders-due', 1, now()->addMinutes(30))) {
                self::run(15);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** @return int nombre de relances envoyées */
    public static function run(int $limit = 50): int
    {
        if (! Schema::hasTable('user_carts') || ! Schema::hasColumn('user_carts', 'reminded_at')) {
            return 0;
        }

        $rows = DB::table('user_carts')
            ->where('updated_at', '<=', now()->subHours(self::AFTER_HOURS))
            ->where('updated_at', '>=', now()->subDays(14))
            ->where(fn ($q) => $q->whereNull('reminded_at')->orWhere(fn ($w) => $w->whereColumn('reminded_at', '<', 'updated_at')->where('reminded_at', '<', now()->subDays(3))))
            ->limit($limit)->get();

        $sent = 0;
        foreach ($rows as $row) {
            $user = User::find($row->user_id);
            $cart = json_decode((string) $row->items, true) ?: [];
            if (! $user || ($user->status ?? 'active') !== 'active' || ! $cart) {
                DB::table('user_carts')->where('user_id', $row->user_id)->update(['reminded_at' => now()]);
                continue;
            }

            // Articles encore achetables
            $ids = collect(array_keys($cart))->map(fn ($k) => (int) explode(':', (string) $k)[0])->unique()->all();
            $products = Product::whereIn('id', $ids)->get()->filter(fn ($p) => $p->is_purchasable && (int) $p->seller_id !== (int) $user->id)->keyBy('id');
            $lines = [];
            $total = 0;
            foreach ($cart as $key => $item) {
                $p = $products->get((int) explode(':', (string) $key)[0]);
                if (! $p) {
                    continue;
                }
                $qty = min(max((int) ($item['quantity'] ?? 1), 1), max(1, $p->max_order_qty));
                $lines[] = ['p' => $p, 'qty' => $qty];
                $total += (int) $p->current_price * $qty;
            }
            DB::table('user_carts')->where('user_id', $row->user_id)->update(['reminded_at' => now()]);
            if (! $lines) {
                continue;
            }

            $n = count($lines);
            \App\Services\Notifier::notify($user->id, '🛒 Vous avez oublié des articles', $n . ' article' . ($n > 1 ? 's vous attendent' : ' vous attend') . ' dans votre panier.', 'cart3', 'info', '/cart', null);

            $rowsHtml = '';
            foreach (array_slice($lines, 0, 4) as $l) {
                $rowsHtml .= '<tr><td style="padding:8px 0;border-bottom:1px solid #f0eaff;font-size:14px;color:#1d1437">' . e($l['p']->name) . ($l['qty'] > 1 ? ' <span style="color:#8a84a3">× ' . $l['qty'] . '</span>' : '') . '</td>'
                    . '<td align="right" style="padding:8px 0;border-bottom:1px solid #f0eaff;font-size:14px;font-weight:700;color:#1d1437;white-space:nowrap">' . number_format((int) $l["p"]->current_price * $l["qty"], 0, ',', ' ') . ' FCFA</td></tr>';
            }
            if ($n > 4) {
                $rowsHtml .= '<tr><td colspan="2" style="padding:8px 0;font-size:13px;color:#8a84a3">… et ' . ($n - 4) . ' autre' . ($n - 4 > 1 ? 's' : '') . ' article' . ($n - 4 > 1 ? 's' : '') . '</td></tr>';
            }

            Notifier::mail($user->email, $user->name, '🛒 Vous avez oublié des articles dans votre panier',
                '<h2>Votre panier vous attend 🛒</h2><p>Bonjour <strong>' . e($user->name) . '</strong>, vous avez laissé des articles dans votre panier E-Shop SN :</p>'
                . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:10px 0 14px">' . $rowsHtml . '</table>'
                . '<p style="font-size:15px">Total : <strong style="color:#7c3aed">' . number_format($total, 0, ',', ' ') . ' FCFA</strong></p>'
                . MailTemplate::button(url('/cart'), 'Reprendre mon panier')
                . '<p style="font-size:12px;color:#8a84a3">Les quantités et les prix peuvent évoluer : vérifiez-les dans votre panier avant de commander.</p>',
                ['preheader' => $n . ' article' . ($n > 1 ? 's vous attendent' : ' vous attend') . ' dans votre panier.']);
            $sent++;
        }

        return $sent;
    }
}
