<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nouvelles fonctions : notifications push, journal d'activité, vendeur vérifié, statistiques (vues),
 * alertes « de nouveau disponible », zones de livraison, retours & remboursements.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Notifications push : on note quand une notification a déjà été poussée sur le téléphone
        if (! Schema::hasColumn('notifications', 'pushed_at')) {
            Schema::table('notifications', fn (Blueprint $t) => $t->timestamp('pushed_at')->nullable());
        }

        if (! Schema::hasTable('push_subscriptions')) {
            Schema::create('push_subscriptions', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->text('endpoint');
                $t->string('endpoint_hash', 64)->unique();
                $t->string('user_agent', 255)->nullable();
                $t->timestamps();
            });
        }

        // Journal d'activité de l'administration
        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('user_id')->nullable()->index();
                $t->string('action', 60)->index();
                $t->string('description', 500);
                $t->string('subject_type', 60)->nullable();
                $t->unsignedBigInteger('subject_id')->nullable();
                $t->string('ip', 45)->nullable();
                $t->timestamps();
            });
        }

        // Vendeur vérifié
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'is_verified')) {
                $t->boolean('is_verified')->default(false);
            }
            if (! Schema::hasColumn('users', 'verified_at')) {
                $t->timestamp('verified_at')->nullable();
            }
        });

        // Statistiques : vues d'un produit par jour
        if (! Schema::hasTable('product_views')) {
            Schema::create('product_views', function (Blueprint $t) {
                $t->id();
                $t->unsignedBigInteger('product_id')->index();
                $t->date('day');
                $t->unsignedInteger('views')->default(0);
                $t->unique(['product_id', 'day']);
            });
        }

        // « Prévenez-moi quand c'est de nouveau disponible »
        if (! Schema::hasTable('product_alerts')) {
            Schema::create('product_alerts', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->unsignedBigInteger('product_id')->index();
                $t->timestamps();
                $t->unique(['user_id', 'product_id']);
            });
        }

        // Zones de livraison
        if (! Schema::hasTable('delivery_zones')) {
            Schema::create('delivery_zones', function (Blueprint $t) {
                $t->id();
                $t->string('name', 120);
                $t->unsignedInteger('fee')->default(0);
                $t->string('eta', 60)->nullable();
                $t->boolean('is_active')->default(true);
                $t->unsignedInteger('position')->default(0);
                $t->timestamps();
            });
        }
        Schema::table('orders', function (Blueprint $t) {
            if (! Schema::hasColumn('orders', 'delivery_zone')) {
                $t->string('delivery_zone', 120)->nullable();
            }
            if (! Schema::hasColumn('orders', 'delivery_fee')) {
                $t->unsignedInteger('delivery_fee')->default(0);
            }
        });

        // Retours & remboursements (reliés aux litiges)
        Schema::table('disputes', function (Blueprint $t) {
            if (! Schema::hasColumn('disputes', 'request_type')) {
                $t->string('request_type', 20)->nullable();
            }
            if (! Schema::hasColumn('disputes', 'return_status')) {
                $t->string('return_status', 20)->nullable();
            }
            if (! Schema::hasColumn('disputes', 'return_note')) {
                $t->string('return_note', 500)->nullable();
            }
            if (! Schema::hasColumn('disputes', 'refund_amount')) {
                $t->decimal('refund_amount', 12, 2)->nullable();
            }
            if (! Schema::hasColumn('disputes', 'refund_status')) {
                $t->string('refund_status', 20)->nullable();
            }
            if (! Schema::hasColumn('disputes', 'refund_note')) {
                $t->string('refund_note', 255)->nullable();
            }
            if (! Schema::hasColumn('disputes', 'refunded_at')) {
                $t->timestamp('refunded_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('product_views');
        Schema::dropIfExists('product_alerts');
        Schema::dropIfExists('delivery_zones');
        Schema::table('notifications', fn (Blueprint $t) => $t->dropColumn('pushed_at'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['is_verified', 'verified_at']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['delivery_zone', 'delivery_fee']));
        Schema::table('disputes', fn (Blueprint $t) => $t->dropColumn(['request_type', 'return_status', 'return_note', 'refund_amount', 'refund_status', 'refund_note', 'refunded_at']));
    }
};
