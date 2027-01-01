<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Panier enregistré pour chaque utilisateur connecté : il survit à la déconnexion et se retrouve sur tous les appareils
        if (! Schema::hasTable('user_carts')) {
            Schema::create('user_carts', function (Blueprint $t) {
                $t->unsignedBigInteger('user_id')->primary();
                $t->longText('items');                         // JSON : {"produit:variante": {"quantity": 2}, ...}
                $t->timestamp('updated_at')->nullable();
                $t->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_carts');
    }
};
