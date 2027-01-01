<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disputes', function (Blueprint $t) {
            if (! Schema::hasColumn('disputes', 'refund_decision')) {
                $t->string('refund_decision', 12)->nullable();          // accepted | refused (décision du vendeur)
            }
            if (! Schema::hasColumn('disputes', 'refund_refusal_reason')) {
                $t->text('refund_refusal_reason')->nullable();          // motif du refus
            }
            if (! Schema::hasColumn('disputes', 'refund_proof_path')) {
                $t->string('refund_proof_path')->nullable();            // photo / capture du paiement
                $t->string('refund_proof_name')->nullable();
            }
            if (! Schema::hasColumn('disputes', 'client_confirm_status')) {
                $t->string('client_confirm_status', 16)->nullable();    // requested | confirmed | not_received
                $t->timestamp('client_confirm_requested_at')->nullable();
                $t->timestamp('client_confirmed_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('disputes', function (Blueprint $t) {
            foreach (['refund_decision', 'refund_refusal_reason', 'refund_proof_path', 'refund_proof_name', 'client_confirm_status', 'client_confirm_requested_at', 'client_confirmed_at'] as $c) {
                if (Schema::hasColumn('disputes', $c)) {
                    $t->dropColumn($c);
                }
            }
        });
    }
};
