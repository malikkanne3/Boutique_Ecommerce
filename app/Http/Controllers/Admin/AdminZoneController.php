<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Support\Activity;

class AdminZoneController extends Controller
{
    private function rules(): array
    {
        return [
            'name'      => 'required|string|max:120',
            'fee'       => 'required|integer|min:0|max:1000000',
            'eta'       => 'nullable|string|max:60',
            'position'  => 'nullable|integer|min:0|max:9999',
        ];
    }

    public function index()
    {
        return view('admin.zones.index', ['zones' => DeliveryZone::ordered()->get()]);
    }

    public function store()
    {
        $data = request()->validate($this->rules());
        $data['position']  = $data['position'] ?? ((int) DeliveryZone::max('position') + 1);
        $data['is_active'] = true;
        $zone = DeliveryZone::create($data);
        Activity::log('zone.create', "Zone créée : {$zone->name} ({$zone->formatted_fee})", $zone);

        return back()->with('success', 'Zone ajoutée.');
    }

    public function update(DeliveryZone $zone)
    {
        $data = request()->validate($this->rules());
        $data['is_active'] = request()->boolean('is_active');
        $data['position']  = $data['position'] ?? $zone->position;
        $zone->update($data);
        Activity::log('zone.update', "Zone modifiée : {$zone->name} ({$zone->formatted_fee})" . ($zone->is_active ? '' : ' — désactivée'), $zone);

        return back()->with('success', 'Zone mise à jour.');
    }

    public function destroy(DeliveryZone $zone)
    {
        Activity::log('zone.delete', "Zone supprimée : {$zone->name}", $zone);
        $zone->delete(); // les anciennes commandes gardent le nom et le tarif de la zone

        return back()->with('success', 'Zone supprimée.');
    }
}
