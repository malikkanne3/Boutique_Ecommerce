<?php
use App\Models\{DeliveryZone, Product, User};
use App\Services\DeliveryFee;
use App\Support\Cart;
use Illuminate\Support\Facades\{DB, Route};

Route::middleware(['auth', 'role:admin'])->group(function () use ($portal) {
    Route::get($portal['admin'] . '/tarifs-livraison', fn () => view('admin.delivery', ['s' => DeliveryFee::settings(), 'zones' => DeliveryZone::orderBy('position')->get()]))->name('admin.delivery');
    Route::post($portal['admin'] . '/tarifs-livraison', function () {
        $d = request()->validate(['base' => 'required|integer|min:0', 'included_km' => 'required|integer|min:0', 'per_km' => 'required|integer|min:0', 'max_fee' => 'required|integer|gte:base']);
        DB::table('delivery_settings')->where('id', 1)->update($d);
        return back()->with('success', 'Calcul enregistré.');
    })->name('admin.delivery.save');

    Route::post($portal['admin'] . '/tarifs-livraison/zone', function () {
        if (request('delete')) {
            DeliveryZone::findOrFail(request('id'))->delete();
            return back()->with('success', 'Zone supprimée.');
        }
        $d = request()->validate(['id' => 'nullable|integer', 'name' => 'required|string|max:80', 'lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180', 'eta' => 'nullable|string|max:40', 'fee' => 'nullable|integer|min:0']);
        $zone = empty($d['id']) ? new DeliveryZone : DeliveryZone::findOrFail($d['id']);
        $zone->forceFill(['name' => $d['name'], 'lat' => $d['lat'], 'lng' => $d['lng'], 'eta' => $d['eta'] ?? null, 'fee' => $d['fee'] ?? 0, 'is_active' => request()->boolean('is_active')]);
        if (! $zone->exists) {
            $zone->position = (int) DeliveryZone::max('position') + 1;
        }
        $zone->save();
        return back()->with('success', 'Zone enregistrée.');
    })->name('admin.delivery.zone');
});

// Aperçu des frais avant de confirmer (même calcul que la commande)
Route::middleware('auth')->get('/frais-livraison', function () {
    $d = request()->validate(['zone' => 'nullable|integer', 'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180']);
    [$items] = Cart::items();
    $zone = DeliveryZone::active()->find($d['zone'] ?? null);
    $fee = $items->groupBy(fn ($i) => $i->product->seller_id)->keys()->sum(fn ($id) => DeliveryFee::for(User::find($id), $d['lat'] ?? null, $d['lng'] ?? null, $zone));
    return response()->json(['fee' => $fee, 'ready' => $zone !== null || isset($d['lat'])]);
})->name('delivery.quote');
