<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('avatar_path')->nullable();
            $table->boolean('server_notifications')->default(true);
        });
        Schema::create('passkeys', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('credential_id', 1400)->charset('ascii')->collation('ascii_bin')->unique();
            $table->json('credential');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });
        Schema::create('passkey_challenges', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->timestamp('expires_at')->index();
        });
        Schema::create('inbox', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->unsignedInteger('server_id')->nullable();
            $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
            $table->string('event');
            $table->string('deduplication_key', 64)->unique();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['user_id', 'read_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox');
        Schema::dropIfExists('passkey_challenges');
        Schema::dropIfExists('passkeys');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['avatar_path', 'server_notifications']));
    }
};
