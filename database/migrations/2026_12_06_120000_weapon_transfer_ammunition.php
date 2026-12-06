<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weapon_transfer_ammunitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weapon_transfer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('weapon_ammunition_line_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('origin_post_id')->constrained('posts')->restrictOnDelete();
            $table->foreignId('brand_id')->constrained('weapon_brands')->restrictOnDelete();
            $table->foreignId('caliber_id')->constrained('weapon_calibers')->restrictOnDelete();
            $table->string('lot', 120)->default('');
            $table->unsignedInteger('quantity');
            $table->string('status', 20);
            $table->timestamps();

            $table->index(['weapon_transfer_id', 'status']);
        });

        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('weapon_transfers', function (Blueprint $table) {
            $table->dropForeign(['weapon_id']);
        });

        DB::statement('ALTER TABLE weapon_transfers MODIFY weapon_id BIGINT UNSIGNED NULL');

        Schema::table('weapon_transfers', function (Blueprint $table) {
            $table->foreign('weapon_id')->references('id')->on('weapons')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weapon_transfer_ammunitions');
    }
};
