<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('coupons', fn (Blueprint $t) => $t->unsignedBigInteger('seller_id')->nullable()->index());
    }
    public function down(): void
    {
        Schema::table('coupons', fn (Blueprint $t) => $t->dropColumn('seller_id'));
    }
};
