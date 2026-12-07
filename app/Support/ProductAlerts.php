<?php
namespace App\Support;

use App\Models\Product;
use App\Models\ProductAlert;
use App\Services\Notifier;

/** « Prévenez-moi quand c'est de nouveau disponible » : prévient les clients inscrits quand le produit redevient achetable. */
class ProductAlerts
{
    public static function dispatch(Product $product): void
    {
        try {
            $product->unsetRelation('variants');
            $product->load('variants');
            if (! $product->is_purchasable) {
                return;
            }
            $alerts = ProductAlert::where('product_id', $product->id)->with('user')->get();
            if ($alerts->isEmpty()) {
                return;
            }
            $path = route('shop.show', $product, false);
            $url  = route('shop.show', $product);

            foreach ($alerts as $a) {
                Notifier::notify($a->user_id, '🔔 De nouveau disponible !', "« {$product->name} » est de nouveau en vente ({$product->formatted_price}).", 'bell', 'success', $path);
            }
            foreach ($alerts->take(100) as $a) {
                if ($a->user) {
                    Notifier::mail($a->user->email, $a->user->name, 'De nouveau disponible : ' . $product->name,
                        '<h2>Bonne nouvelle !</h2><p>Le produit <strong>' . e($product->name) . '</strong> que vous attendiez est de nouveau disponible (' . e($product->formatted_price) . ').</p>'
                        . '<p style="text-align:center;margin:22px 0"><a href="' . e($url) . '" style="background:#7c3aed;color:#fff;padding:12px 24px;border-radius:10px;text-decoration:none;font-weight:bold">Voir le produit</a></p>');
                }
            }
            ProductAlert::where('product_id', $product->id)->delete();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
