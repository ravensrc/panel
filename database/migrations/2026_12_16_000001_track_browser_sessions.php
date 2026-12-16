<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('tracked_only')->default(false));
        Schema::create('browser_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->char('binding', 64)->unique();
            $table->char('password_stamp', 64);
            $table->string('name', 64)->nullable();
            $table->string('agent', 512);
            $table->string('ip', 45)->nullable();
            $table->string('method', 32)->nullable();
            $table->boolean('remember')->nullable();
            $table->dateTime('signed_in')->nullable();
            $table->dateTime('last_active');
            $table->dateTime('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('browser_sessions');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('tracked_only'));
    }
};
