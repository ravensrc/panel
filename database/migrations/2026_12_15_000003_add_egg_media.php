<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('eggs', function (Blueprint $table) {
            $table->uuid('logo_file')->nullable();
            $table->uuid('cover_file')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('eggs', fn (Blueprint $table) => $table->dropColumn(['logo_file', 'cover_file']));
    }
};
