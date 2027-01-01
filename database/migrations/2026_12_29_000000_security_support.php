<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->unsignedInteger('failed_logins')->default(0);
            $t->boolean('must_reset')->default(false);
        });
        Schema::create('support_tickets', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('subject', 100);
            $t->text('message');
            $t->string('status', 10)->default('open');
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['failed_logins', 'must_reset']));
    }
};
