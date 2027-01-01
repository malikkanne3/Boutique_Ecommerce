<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Support\Activity;
use Illuminate\Validation\Rule;

/** Codes promo de la plateforme (ex. TABASKI26 : -20 %). */
class AdminCouponController extends Controller
{
    private function rules(?Coupon $coupon = null): array
    {
        return [
            'code'        => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'description' => 'nullable|string|max:160',
            'type'        => 'required|in:percent,fixed',
            'value'       => 'required|integer|min:1|max:10000000',
            'min_order'   => 'nullable|integer|min:0|max:100000000',
            'max_uses'    => 'nullable|integer|min:1|max:10000000',
            'per_user'    => 'nullable|integer|min:0|max:1000',
            'starts_at'   => 'nullable|date',
            'ends_at'     => 'nullable|date|after_or_equal:starts_at',
        ];
    }

    private function payload(array $data): array
    {
        $data['code']      = Coupon::normalize($data['code']);
        $data['min_order'] = (int) ($data['min_order'] ?? 0);
        $data['per_user']  = (int) ($data['per_user'] ?? 1);
        $data['is_active'] = request()->boolean('is_active');
        if ($data['type'] === 'percent') {
            $data['value'] = min(100, (int) $data['value']);
        }

        return $data;
    }

    public function index()
    {
        return view('admin.coupons.index', ['coupons' => Coupon::latest()->get()]);
    }

    public function create()
    {
        return view('admin.coupons.create', ['coupon' => new Coupon(['type' => 'percent', 'value' => 10, 'per_user' => 1, 'is_active' => true])]);
    }

    public function store()
    {
        $coupon = Coupon::create($this->payload(request()->validate($this->rules(), ['code.regex' => 'Le code ne peut contenir que des lettres, chiffres, tirets (-) et underscores (_).', 'code.unique' => 'Ce code existe déjà.'])));
        Activity::log('coupon.create', "Code promo créé : {$coupon->code} ({$coupon->label})", $coupon);

        return redirect()->route('admin.coupons.index')->with('success', "Code {$coupon->code} créé.");
    }

    public function edit(Coupon $coupon)
    {
        return view('admin.coupons.edit', compact('coupon'));
    }

    public function update(Coupon $coupon)
    {
        $coupon->update($this->payload(request()->validate($this->rules($coupon), ['code.regex' => 'Le code ne peut contenir que des lettres, chiffres, tirets (-) et underscores (_).', 'code.unique' => 'Ce code existe déjà.'])));
        Activity::log('coupon.update', "Code promo modifié : {$coupon->code}", $coupon);

        return redirect()->route('admin.coupons.index')->with('success', 'Code promo mis à jour.');
    }

    public function toggle(Coupon $coupon)
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);

        return back()->with('success', $coupon->is_active ? 'Code activé.' : 'Code désactivé.');
    }

    public function destroy(Coupon $coupon)
    {
        Activity::log('coupon.delete', "Code promo supprimé : {$coupon->code}", $coupon);
        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('success', 'Code supprimé.');
    }
}
