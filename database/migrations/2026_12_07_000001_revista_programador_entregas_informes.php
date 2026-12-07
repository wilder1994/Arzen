<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('field_period_months')->default(1)->after('field_day_end');
            $table->date('field_period_start')->nullable()->after('field_period_months');
        });

        Schema::create('revista_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_user_id')->constrained('users')->cascadeOnDelete();
            $table->char('period', 7);
            $table->foreignId('file_id')->constrained('files')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('delivered_at')->useCurrent();
            $table->timestamps();

            $table->unique(['field_user_id', 'period']);
            $table->index('period');
        });

        Schema::create('revista_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('field_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->char('period', 7);
            $table->json('weapon_ids');
            $table->unsignedInteger('weapons_count')->default(0);
            $table->foreignId('pdf_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->foreignId('docx_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->timestamps();

            $table->index(['field_user_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revista_reports');
        Schema::dropIfExists('revista_deliveries');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['field_period_months', 'field_period_start']);
        });
    }
};
