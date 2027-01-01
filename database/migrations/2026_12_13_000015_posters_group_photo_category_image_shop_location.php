<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Photo de groupe de discussion
        if (! Schema::hasColumn('chat_groups', 'photo')) {
            Schema::table('chat_groups', fn (Blueprint $t) => $t->string('photo')->nullable());
        }
        // Image de catégorie (pour l'identifier facilement)
        if (! Schema::hasColumn('categories', 'image')) {
            Schema::table('categories', fn (Blueprint $t) => $t->string('image')->nullable());
        }
        // Localisation de la boutique : texte et/ou position exacte
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'shop_location')) {
                $t->string('shop_location', 255)->nullable();
            }
            if (! Schema::hasColumn('users', 'shop_lat')) {
                $t->decimal('shop_lat', 10, 7)->nullable();
                $t->decimal('shop_lng', 10, 7)->nullable();
            }
        });
        // Affiches promotionnelles de la plateforme (Noël, Pâques, Tabaski…)
        if (! Schema::hasTable('posters')) {
            Schema::create('posters', function (Blueprint $t) {
                $t->id();
                $t->string('title', 120);
                $t->string('subtitle', 255)->nullable();
                $t->string('badge', 40)->nullable();           // ex. « -30 % », « Joyeux Noël »
                $t->string('theme', 24)->default('custom');
                $t->string('image')->nullable();               // image de fond facultative
                $t->string('link_url', 500)->nullable();
                $t->string('cta_label', 40)->nullable();
                $t->timestamp('starts_at')->nullable();
                $t->timestamp('ends_at')->nullable();
                $t->boolean('is_active')->default(true);
                $t->unsignedSmallInteger('sort')->default(0);
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('posters');
        if (Schema::hasColumn('chat_groups', 'photo')) {
            Schema::table('chat_groups', fn (Blueprint $t) => $t->dropColumn('photo'));
        }
        Schema::table('users', function (Blueprint $t) {
            foreach (['shop_location', 'shop_lat', 'shop_lng'] as $c) {
                if (Schema::hasColumn('users', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
    }
};
