<?php
namespace App\Services;

use Illuminate\Support\Facades\{DB, Schema};

/** Frais = prix de base + (km au-delà du forfait × prix par km), du départ de la boutique. */
class DeliveryFee
{
    public static function settings(): ?object
    {
        return Schema::hasTable('delivery_settings') ? DB::table('delivery_settings')->first() : null;
    }

    /** Distance estimée : vol d'oiseau majoré de 30 %. */
    public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;
        return 6371 * 2 * asin(min(1, sqrt($a))) * 1.3;
    }

    public static function price(float $km, object $s): int
    {
        $fee = $s->base + max(0, $km - $s->included_km) * $s->per_km;
        return (int) min($s->max_fee, round($fee / 100) * 100);
    }

    /** La position exacte est prioritaire, sinon le centre de la zone, sinon le prix fixe de la zone. */
    public static function for($shop, $lat, $lng, $zone): int
    {
        $s = self::settings();
        $toLat = $lat ?? $zone?->lat;
        $toLng = $lng ?? $zone?->lng;
        if ($s && $shop?->shop_lat && $shop?->shop_lng && $toLat && $toLng) {
            return self::price(self::km((float) $shop->shop_lat, (float) $shop->shop_lng, (float) $toLat, (float) $toLng), $s);
        }
        return (int) ($zone->fee ?? $s?->base ?? 0);
    }
}
