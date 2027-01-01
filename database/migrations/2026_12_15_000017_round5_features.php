<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'push_pref')) {
                $t->string('push_pref', 3)->nullable();            // on | off : choix de l'utilisateur pour les notifications push
            }
            if (! Schema::hasColumn('users', 'locale')) {
                $t->string('locale', 5)->nullable();               // fr | en | wo
            }
            if (! Schema::hasColumn('users', 'city')) {
                $t->string('city', 80)->nullable();                // ville de la boutique (filtre de recherche)
            }
        });

        Schema::table('orders', function (Blueprint $t) {
            if (! Schema::hasColumn('orders', 'livreur_rating')) {
                $t->unsignedTinyInteger('livreur_rating')->nullable();
                $t->string('livreur_comment', 500)->nullable();
                $t->timestamp('livreur_rated_at')->nullable();
            }
            if (! Schema::hasColumn('orders', 'coupon_code')) {
                $t->string('coupon_code', 40)->nullable();
                $t->unsignedInteger('discount_amount')->default(0);
            }
        });

        if (! Schema::hasColumn('reviews', 'photos')) {
            Schema::table('reviews', fn (Blueprint $t) => $t->text('photos')->nullable());   // JSON : chemins des photos
        }

        if (! Schema::hasTable('product_questions')) {
            Schema::create('product_questions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('product_id')->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->text('question');
                $t->text('answer')->nullable();
                $t->foreignId('answered_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('answered_at')->nullable();
                $t->boolean('is_hidden')->default(false);
                $t->timestamps();
                $t->index(['product_id', 'is_hidden']);
            });
        }

        if (! Schema::hasTable('coupons')) {
            Schema::create('coupons', function (Blueprint $t) {
                $t->id();
                $t->string('code', 40)->unique();
                $t->string('description', 160)->nullable();
                $t->string('type', 8)->default('percent');       // percent | fixed
                $t->unsignedInteger('value');                      // % ou FCFA
                $t->unsignedInteger('min_order')->default(0);      // panier minimum (articles, FCFA)
                $t->unsignedInteger('max_uses')->nullable();       // nombre total d'utilisations
                $t->unsignedInteger('uses')->default(0);
                $t->unsignedSmallInteger('per_user')->default(1);  // utilisations par client
                $t->timestamp('starts_at')->nullable();
                $t->timestamp('ends_at')->nullable();
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('coupon_uses')) {
            Schema::create('coupon_uses', function (Blueprint $t) {
                $t->id();
                $t->foreignId('coupon_id')->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->unsignedBigInteger('order_id')->nullable();
                $t->unsignedInteger('amount')->default(0);
                $t->timestamps();
                $t->index(['coupon_id', 'user_id']);
            });
        }

        Schema::table('posters', function (Blueprint $t) {
            if (! Schema::hasColumn('posters', 'coupon_code')) {
                $t->string('coupon_code', 40)->nullable();
                $t->boolean('show_countdown')->default(true);
            }
        });

        if (Schema::hasTable('user_carts') && ! Schema::hasColumn('user_carts', 'reminded_at')) {
            Schema::table('user_carts', fn (Blueprint $t) => $t->timestamp('reminded_at')->nullable());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_uses');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('product_questions');
    }
};
