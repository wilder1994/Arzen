<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weapon_brands', function (Blueprint $table) {
            $table->string('kind', 20)->default('weapon')->after('name');
            $table->dropUnique(['name']);
            $table->unique(['kind', 'name']);
        });

        Schema::table('weapon_calibers', function (Blueprint $table) {
            $table->string('kind', 20)->default('weapon')->after('name');
            $table->dropUnique(['name']);
            $table->unique(['kind', 'name']);
        });

        Schema::table('weapon_post_assignments', function (Blueprint $table) {
            $table->boolean('for_maintenance')->default(false)->after('is_active');
        });

        Schema::create('ammunition_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained('weapon_brands')->restrictOnDelete();
            $table->foreignId('caliber_id')->constrained('weapon_calibers')->restrictOnDelete();
            $table->string('lot', 120)->default('');
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();

            $table->unique(['post_id', 'brand_id', 'caliber_id', 'lot'], 'ammunition_stock_lot_unique');
        });

        Schema::create('ammunition_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 12);
            $table->string('reason', 40);
            $table->foreignId('brand_id')->constrained('weapon_brands')->restrictOnDelete();
            $table->foreignId('caliber_id')->constrained('weapon_calibers')->restrictOnDelete();
            $table->string('lot', 120)->default('');
            $table->unsignedInteger('quantity');
            $table->text('observation')->nullable();
            $table->foreignId('weapon_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('weapon_ammunition_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weapon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained('weapon_brands')->restrictOnDelete();
            $table->foreignId('caliber_id')->constrained('weapon_calibers')->restrictOnDelete();
            $table->string('lot', 120)->default('');
            $table->unsignedInteger('quantity');
            $table->boolean('is_active')->default(true);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('name');
            $table->string('nit', 40)->nullable();
            $table->string('contact_name')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('neighborhood')->nullable();
            $table->string('city')->nullable();
            $table->string('department')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('supplier_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['supplier_id', 'user_id']);
        });

        Schema::create('supplier_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 12);
            $table->foreignId('weapon_id')->nullable()->constrained()->nullOnDelete();
            $table->text('description');
            $table->text('ammunition_summary')->nullable();
            $table->unsignedInteger('provider_count')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('owner_responsible_user_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });

        Schema::dropIfExists('supplier_movements');
        Schema::dropIfExists('supplier_user');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('weapon_ammunition_lines');
        Schema::dropIfExists('ammunition_movements');
        Schema::dropIfExists('ammunition_stocks');

        Schema::table('weapon_post_assignments', function (Blueprint $table) {
            $table->dropColumn('for_maintenance');
        });

        Schema::table('weapon_brands', function (Blueprint $table) {
            $table->dropUnique(['kind', 'name']);
            $table->dropColumn('kind');
            $table->unique('name');
        });

        Schema::table('weapon_calibers', function (Blueprint $table) {
            $table->dropUnique(['kind', 'name']);
            $table->dropColumn('kind');
            $table->unique('name');
        });
    }
};
