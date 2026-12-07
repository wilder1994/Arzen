<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('field_access_secret')->nullable()->after('field_period_start');
            $table->char('field_notified_period', 7)->nullable()->after('field_access_secret');
        });

        Schema::table('weapons', function (Blueprint $table): void {
            $table->char('imprint_valid_until', 7)->nullable()->after('imprint_month');
        });

        DB::table('weapons')
            ->whereNotNull('imprint_month')
            ->update(['imprint_valid_until' => DB::raw('imprint_month')]);
    }

    public function down(): void
    {
        Schema::table('weapons', function (Blueprint $table): void {
            $table->dropColumn('imprint_valid_until');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['field_access_secret', 'field_notified_period']);
        });
    }
};
