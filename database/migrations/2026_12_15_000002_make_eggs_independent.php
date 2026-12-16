<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        // Preserve older API group memberships without tying egg lifetime to them.
        foreach (['eggs', 'servers'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->dropForeign($name === 'eggs' ? 'service_options_nest_id_foreign' : 'servers_nest_id_foreign');
            });
            Schema::table($name, function (Blueprint $table) {
                $table->unsignedInteger('nest_id')->nullable()->change();
                $table->foreign('nest_id')->references('id')->on('nests')->nullOnDelete();
            });
        }
        Schema::table('eggs', function (Blueprint $table) {
            $table->string('category', 80)->nullable();
            $table->string('artwork', 40)->nullable();
            $table->string('icon', 40)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('eggs')->whereNull('nest_id')->exists() || DB::table('servers')->whereNull('nest_id')->exists()) {
            throw new RuntimeException('Assign legacy nest IDs to independent eggs and servers before rollback.');
        }
        foreach (['eggs', 'servers'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropForeign(['nest_id']));
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->unsignedInteger('nest_id')->change();
                $table->foreign('nest_id', $name === 'eggs' ? 'service_options_nest_id_foreign' : 'servers_nest_id_foreign')
                    ->references('id')->on('nests')->onDelete($name === 'eggs' ? 'cascade' : 'restrict');
            });
        }
        Schema::table('eggs', fn (Blueprint $table) => $table->dropColumn(['category', 'artwork', 'icon']));
    }
};
