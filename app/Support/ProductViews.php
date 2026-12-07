<?php
namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

/** Compte les vues d'un produit par jour (hors vendeur/admin, hors robots, 1 vue par visiteur et par 30 min). */
class ProductViews
{
    public static function record(Product $product): void
    {
        try {
            $user = auth()->user();
            if ($user && ($user->isAdmin() || (int) $user->id === (int) $product->seller_id)) {
                return;
            }
            if (preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget/i', (string) request()->userAgent())) {
                return;
            }
            $key = 'pv_' . $product->id;
            if (session()->has($key) && now()->timestamp - (int) session($key) < 1800) {
                return;
            }
            session([$key => now()->timestamp]);

            $day = now()->toDateString();
            $n = DB::table('product_views')->where('product_id', $product->id)->where('day', $day)->increment('views');
            if (! $n) {
                try {
                    DB::table('product_views')->insert(['product_id' => $product->id, 'day' => $day, 'views' => 1]);
                } catch (\Throwable $e) {
                    DB::table('product_views')->where('product_id', $product->id)->where('day', $day)->increment('views');
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
