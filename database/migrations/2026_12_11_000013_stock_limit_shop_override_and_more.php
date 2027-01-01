<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quantité limitée (optionnelle) : NULL = illimité, 0 = épuisé automatiquement
        if (! Schema::hasColumn('products', 'stock_qty')) {
            Schema::table('products', fn (Blueprint $t) => $t->unsignedInteger('stock_qty')->nullable()->after('is_available'));
        }
        // Ouverture / fermeture manuelle de la boutique : NULL = selon les horaires, 'open' ou 'closed' = forcé par le vendeur
        if (! Schema::hasColumn('users', 'shop_override')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('shop_override', 10)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'stock_qty')) {
            Schema::table('products', fn (Blueprint $t) => $t->dropColumn('stock_qty'));
        }
        if (Schema::hasColumn('users', 'shop_override')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('shop_override'));
        }
    }
};
