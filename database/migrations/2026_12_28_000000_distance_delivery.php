<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void
    {
        Schema::table('delivery_zones', function (Blueprint $t) {
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
        });
        Schema::create('delivery_settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('base')->default(1000);
            $t->unsignedInteger('included_km')->default(3);
            $t->unsignedInteger('per_km')->default(100);
            $t->unsignedInteger('max_fee')->default(4000);
        });
        DB::table('delivery_settings')->insert(['id' => 1]);

        // Points centraux approximatifs, à vérifier par l'admin
        foreach (['Dakar' => [14.6928, -17.4467], 'Pikine' => [14.7646, -17.3907], 'Guédiawaye' => [14.7747, -17.3984], 'Rufisque' => [14.7167, -17.2731], 'Keur Massar' => [14.7810, -17.3110], 'Thiès' => [14.7910, -16.9359]] as $name => [$lat, $lng]) {
            DB::table('delivery_zones')->where('name', 'like', "%$name%")->whereNull('lat')->update(['lat' => $lat, 'lng' => $lng]);
        }
    }
    public function down(): void
    {
        Schema::dropIfExists('delivery_settings');
        Schema::table('delivery_zones', fn (Blueprint $t) => $t->dropColumn(['lat', 'lng']));
    }
};
