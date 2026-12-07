<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weapon_transfer_ammunitions', function (Blueprint $table) {
            $table->unsignedInteger('returned_quantity')->default(0)->after('quantity');
        });

        Schema::table('ammunition_movements', function (Blueprint $table) {
            $table->foreignId('weapon_transfer_id')
                ->nullable()
                ->after('weapon_id')
                ->constrained('weapon_transfers')
                ->nullOnDelete();
        });

        Schema::table('weapon_transfers', function (Blueprint $table) {
            $table->foreignId('destination_worker_id')
                ->nullable()
                ->after('destination_post_id')
                ->constrained('workers')
                ->nullOnDelete();
            $table->foreignId('answered_by')
                ->nullable()
                ->after('accepted_by')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::create('provider_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 12);
            $table->string('reason', 40);
            $table->foreignId('brand_id')->nullable()->constrained('weapon_brands')->nullOnDelete();
            $table->string('weapon_type', 100)->nullable();
            $table->unsignedInteger('quantity');
            $table->foreignId('weapon_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('weapon_transfer_id')->nullable()->constrained('weapon_transfers')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['post_id', 'created_at']);
            $table->index('weapon_transfer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_movements');

        Schema::table('weapon_transfers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('answered_by');
            $table->dropConstrainedForeignId('destination_worker_id');
        });

        Schema::table('ammunition_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('weapon_transfer_id');
        });

        Schema::table('weapon_transfer_ammunitions', function (Blueprint $table) {
            $table->dropColumn('returned_quantity');
        });
    }
};
