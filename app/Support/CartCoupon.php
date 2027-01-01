<?php
namespace App\Support;

use App\Models\Coupon;
use Illuminate\Support\Facades\Schema;

/** Code promo appliqué au panier (gardé en session) et réduction correspondante. */
class CartCoupon
{
    public static function available(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable('coupons');
    }

    /** @return array{coupon: ?Coupon, discount: int, error: ?string} */
    public static function summary(int $itemsTotal): array
    {
        $none = ['coupon' => null, 'discount' => 0, 'error' => null];
        if (! self::available() || ! ($code = session('coupon'))) {
            return $none;
        }
        $coupon = Coupon::findByCode($code);
        if (! $coupon) {
            session()->forget('coupon');

            return $none;
        }
        [$items] = Cart::items();
        $itemsTotal = $coupon->eligibleTotal($items);
        if ($itemsTotal === 0) {
            return ['coupon' => null, 'discount' => 0, 'error' => 'Ce code ne concerne aucun article de votre panier.'];
        }
        $problem = $coupon->problemFor(auth()->user(), $itemsTotal);
        if ($problem) {
            // Code devenu invalide (expiré, épuisé, panier trop petit…) : on ne le retient pas, mais on explique pourquoi
            return ['coupon' => null, 'discount' => 0, 'error' => $problem];
        }

        return ['coupon' => $coupon, 'discount' => $coupon->discountFor($itemsTotal), 'error' => null];
    }
}
