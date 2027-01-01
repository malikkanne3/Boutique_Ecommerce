<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('certifications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->unique();
            $t->string('status', 20)->default('none');
            $t->text('reason')->nullable();
            $t->string('alert')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('certifications'); }
};
