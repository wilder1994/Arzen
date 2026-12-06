<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weapon_transfers', function (Blueprint $table) {
            $table->boolean('for_maintenance')->default(false)->after('provider_origin_post_id');
            $table->foreignId('destination_post_id')
                ->nullable()
                ->after('for_maintenance')
                ->constrained('posts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('weapon_transfers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('destination_post_id');
            $table->dropColumn('for_maintenance');
        });
    }
};
