<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plus de stock chiffré : un produit (ou une variante) est « disponible » ou « en rupture ».
 * Ajoute aussi le blocage d'un produit par l'administration (distinct du « masqué » du vendeur).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Disponibilité par variante (taille / couleur)
        if (Schema::hasTable('product_variants') && ! Schema::hasColumn('product_variants', 'is_available')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->boolean('is_available')->default(true);
            });
        }

        // Blocage par l'administration
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'is_blocked')) {
                $table->boolean('is_blocked')->default(false);
            }
            if (! Schema::hasColumn('products', 'blocked_reason')) {
                $table->string('blocked_reason', 255)->nullable();
            }
            if (! Schema::hasColumn('products', 'blocked_at')) {
                $table->timestamp('blocked_at')->nullable();
            }
        });

        // Reprise de l'existant : ce qui avait un stock à 0 devient « en rupture »
        if (Schema::hasColumn('product_variants', 'stock')) {
            DB::table('product_variants')->where('stock', '<=', 0)->update(['is_available' => false]);
        }
        if (Schema::hasColumn('products', 'stock')) {
            DB::table('products')->where('stock', '<=', 0)->update(['is_available' => false]);
        }

        // Suppression définitive des colonnes de stock
        if (Schema::hasColumn('product_variants', 'stock')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->dropColumn('stock');
            });
        }
        if (Schema::hasColumn('products', 'stock')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('stock');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('products', 'stock')) {
            Schema::table('products', function (Blueprint $table) {
                $table->integer('stock')->default(0);
            });
        }
        if (! Schema::hasColumn('product_variants', 'stock')) {
            Schema::table('product_variants', function (Blueprint $table) {
                $table->unsignedInteger('stock')->default(0);
            });
        }
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_blocked', 'blocked_reason', 'blocked_at']);
        });
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('is_available');
        });
    }
};
