<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remet le stock chiffré (produits et variantes).
 *
 * La migration 2026_11_28_000009 avait supprimé les colonnes `stock`, alors que toute l'application
 * (boutique, panier, commande, tableau de bord vendeur) lit et décrémente encore ce stock :
 * résultat, tous les produits s'affichaient « Rupture ».
 *
 * Les quantités supprimées ne sont pas récupérables. Pour que les produits actuellement marqués
 * « disponibles » ne restent pas en rupture, on leur donne une quantité de départ (PLACEHOLDER_STOCK)
 * que le vendeur ajuste ensuite. Les produits/variantes marqués « en rupture » restent à 0.
 */
return new class extends Migration
{
    private const PLACEHOLDER_STOCK = 10;

    public function up(): void
    {
        if (! Schema::hasColumn('products', 'stock')) {
            Schema::table('products', function (Blueprint $table) {
                $table->integer('stock')->default(0);
            });
        }
        if (Schema::hasTable('product_variants') && ! Schema::hasColumn('product_variants', 'stock')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->unsignedInteger('stock')->default(0);
            });
        }

        // Valeurs NULL éventuelles -> 0
        DB::table('products')->whereNull('stock')->update(['stock' => 0]);
        DB::table('product_variants')->whereNull('stock')->update(['stock' => 0]);

        // Quantité de départ pour ce qui est « disponible » mais à 0
        if (Schema::hasColumn('product_variants', 'is_available')) {
            DB::table('product_variants')->where('is_available', true)->where('stock', '<=', 0)
                ->update(['stock' => self::PLACEHOLDER_STOCK]);
        } else {
            DB::table('product_variants')->where('stock', '<=', 0)->update(['stock' => self::PLACEHOLDER_STOCK]);
        }

        // Produits avec variantes : stock = somme des variantes
        $withVariants = DB::table('product_variants')->distinct()->pluck('product_id');
        foreach ($withVariants as $productId) {
            DB::table('products')->where('id', $productId)
                ->update(['stock' => (int) DB::table('product_variants')->where('product_id', $productId)->sum('stock')]);
        }

        // Produits simples (sans variante) disponibles mais à 0
        DB::table('products')->where('is_available', true)->where('stock', '<=', 0)
            ->whereNotIn('id', $withVariants)
            ->update(['stock' => self::PLACEHOLDER_STOCK]);
    }

    public function down(): void
    {
        // Volontairement vide : on ne supprime pas à nouveau le stock.
    }
};
