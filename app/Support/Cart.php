<?php
namespace App\Support;

use App\Models\Product;

/**
 * Panier en session. Clé d'une ligne : "{produit}:{variante}" (variante 0 = produit sans taille/couleur).
 * Prix et disponibilité (disponible / en rupture) sont toujours recalculés depuis la base.
 * La quantité est plafonnée par MAX_QTY et, si le vendeur a limité sa quantité, par le stock restant.
 * Seul le mode vacances du vendeur bloque les commandes (ouvert / fermé n'est qu'une information).
 * Un vendeur ne peut pas commander ses propres produits (il peut commander ceux des autres boutiques).
 */
class Cart
{
    public const MAX_QTY = 99;

    public static function key(int $productId, int $variantId = 0): string
    {
        return $productId . ':' . $variantId;
    }

    /** @return array{0: \Illuminate\Support\Collection, 1: float|int} [lignes, total] */
    public static function items(): array
    {
        $cart = session('cart', []);

        $productIds = collect(array_keys($cart))
            ->map(fn ($k) => (int) explode(':', (string) $k)[0])->unique()->all();
        $products = Product::with(['seller', 'variants'])->whereIn('id', $productIds)->get()->keyBy('id');

        $items = collect();
        $clean = [];

        foreach ($cart as $key => $row) {
            $parts = array_pad(explode(':', (string) $key), 2, 0);
            $pid = (int) $parts[0];
            $vid = (int) $parts[1];

            $p = $products->get($pid);
            if (! $p || ! $p->is_purchasable || ($p->seller && $p->seller->on_vacation)) {
                continue;
            }
            if (auth()->check() && $p->seller_id && (int) $p->seller_id === (int) auth()->id()) {
                continue; // son propre article
            }

            $variant = null;
            if ($p->variants->isNotEmpty()) {
                $variant = $p->variants->firstWhere('id', $vid);
                if (! $variant) {
                    continue; // variante supprimée ou jamais choisie
                }
                if (! $variant->is_available) {
                    continue; // combinaison en rupture
                }
            }

            $qty  = min(max((int) ($row['quantity'] ?? 1), 1), max(1, $p->max_order_qty));
            $unit = $p->priceForQty($qty);
            $newKey = self::key($pid, $variant ? $variant->id : 0);

            $clean[$newKey] = ['quantity' => $qty];
            $items->push((object) [
                'key'        => $newKey,
                'product'    => $p,
                'variant'    => $variant,
                'quantity'   => $qty,
                'unit_price' => $unit,
                'subtotal'   => $unit * $qty,
                'saved'      => max(0, ((float) $p->price - $unit) * $qty),
            ]);
        }

        session()->put('cart', $clean);

        return [$items, $items->sum('subtotal')];
    }

    public static function count(): int
    {
        return (int) array_sum(array_column(session('cart', []), 'quantity'));
    }
}
