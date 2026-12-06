<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique('post_id');
        });

        Schema::table('weapon_transfers', function (Blueprint $table) {
            $table->foreignId('provider_origin_post_id')
                ->nullable()
                ->after('provider_count')
                ->constrained('posts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('weapon_transfers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('provider_origin_post_id');
        });

        Schema::dropIfExists('provider_stocks');
    }
};
