<?php
namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Support\Facades\Schema;

class SellerCouponController extends Controller
{
    private function ready(): void
    {
        abort_unless(Schema::hasColumn('coupons', 'seller_id'), 503, 'Lancez : php artisan migrate');
    }

    private function mine(int $id): Coupon
    {
        $this->ready();
        return Coupon::where('seller_id', auth()->id())->findOrFail($id);
    }

    public function index()
    {
        $this->ready();
        return view('vendeur.coupons', ['coupons' => Coupon::where('seller_id', auth()->id())->latest()->get()]);
    }

    public function store()
    {
        $this->ready();
        request()->merge(['code' => Coupon::normalize(request('code'))]);
        $data = request()->validate([
            'code'      => 'required|min:3|max:40|unique:coupons,code',
            'type'      => 'required|in:percent,fixed',
            'value'     => 'required|integer|min:1' . (request('type') === 'percent' ? '|max:90' : ''),
            'min_order' => 'nullable|integer|min:0',
            'max_uses'  => 'nullable|integer|min:1',
            'per_user'  => 'required|integer|min:1',
            'ends_at'   => 'nullable|date|after_or_equal:today',
        ], ['code.unique' => 'Ce code existe déjà.']);
        $data['min_order'] ??= 0;
        if (! empty($data['ends_at'])) {
            $data['ends_at'] = \Illuminate\Support\Carbon::parse($data['ends_at'])->endOfDay();
        }
        $coupon = new Coupon($data + ['is_active' => true]);
        $coupon->seller_id = auth()->id();
        $coupon->save();

        return back()->with('success', 'Code ' . $coupon->code . ' créé.');
    }

    public function toggle(int $coupon)
    {
        $c = $this->mine($coupon);
        $c->update(['is_active' => ! $c->is_active]);
        return back();
    }

    public function destroy(int $coupon)
    {
        $c = $this->mine($coupon);
        // Un code déjà utilisé est désactivé pour garder l'historique
        $c->uses > 0 ? $c->update(['is_active' => false]) : $c->delete();
        return back();
    }
}
