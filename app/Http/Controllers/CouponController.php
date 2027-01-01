<?php
namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Support\Cart;
use App\Support\CartCoupon;

/** Saisie d'un code promo dans le panier. */
class CouponController extends Controller
{
    public function apply()
    {
        if (! CartCoupon::available()) {
            return back()->with('error', 'Les codes promo ne sont pas encore disponibles.');
        }
        $data = request()->validate(['code' => 'required|string|max:40'], ['code.required' => 'Saisissez un code promo.']);
        $coupon = Coupon::findByCode($data['code']);
        if (! $coupon) {
            return back()->with('error', 'Code promo inconnu. Vérifiez l\'orthographe.');
        }
        [$items] = Cart::items();
        $total = $coupon->eligibleTotal($items);
        if ($total === 0) {
            return back()->with('error', 'Ce code ne concerne aucun article de votre panier.');
        }
        if ($problem = $coupon->problemFor(auth()->user(), (int) $total)) {
            return back()->with('error', $problem);
        }
        session()->put('coupon', $coupon->code);

        return back()->with('success', 'Code ' . $coupon->code . ' appliqué : ' . $coupon->label . '.');
    }

    public function remove()
    {
        session()->forget('coupon');

        return back()->with('success', 'Code promo retiré.');
    }
}
