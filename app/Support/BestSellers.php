<?php
namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

/** Articles les plus vendus, d'après les commandes réellement livrées. */
class BestSellers
{
    /** Quantités réellement livrées, par produit (une seule requête par page). */
    public static function sold(int $productId): int
    {
        static $map = null;
        $map ??= DB::table('order_product')->join('orders', 'orders.id', '=', 'order_product.order_id')
            ->where('orders.status', 'delivered')->groupBy('product_id')
            ->selectRaw('product_id, SUM(quantity) as q')->pluck('q', 'product_id')->all();

        return (int) ($map[$productId] ?? 0);
    }

    public static function get(int $limit = 10)
    {
        $ids = DB::table('order_product')->join('orders', 'orders.id', '=', 'order_product.order_id')
            ->where('orders.status', 'delivered')->groupBy('product_id')
            ->orderByRaw('SUM(quantity) DESC')->limit($limit * 2)->pluck('product_id')->all();

        return Product::active()->available()->with(['category', 'seller', 'variants'])->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids))->take($limit)->values();
    }
}
