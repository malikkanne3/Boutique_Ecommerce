<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dernière activité de l'utilisateur dans l'application : évite d'envoyer une notification push à quelqu'un qui est déjà en train de lire. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'last_active_at')) {
            Schema::table('users', fn (Blueprint $t) => $t->timestamp('last_active_at')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'last_active_at')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('last_active_at'));
        }
    }
};
