<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weapon_photo_staging', function (Blueprint $table) {
            $table->timestamp('accepted_at')->nullable()->after('file_id');
            $table->foreignId('accepted_by')->nullable()->after('accepted_at')->constrained('users')->nullOnDelete();
            $table->index(['weapon_id', 'accepted_at']);
        });

        Schema::create('revista_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weapon_id')->constrained()->cascadeOnDelete();
            $table->foreignId('field_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('accepted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->char('period', 7);
            $table->timestamp('accepted_at');
            $table->timestamps();

            $table->unique(['weapon_id', 'period']);
            $table->index(['field_user_id', 'period']);
        });

        // Los informes ya generados cuentan como aceptaciones del periodo.
        DB::table('revista_reports')->orderBy('id')->each(function (object $report): void {
            foreach ((array) json_decode((string) $report->weapon_ids, true) as $weaponId) {
                if (! DB::table('weapons')->where('id', (int) $weaponId)->exists()) {
                    continue;
                }

                DB::table('revista_acceptances')->updateOrInsert(
                    ['weapon_id' => (int) $weaponId, 'period' => $report->period],
                    [
                        'field_user_id' => $report->field_user_id,
                        'accepted_by' => $report->generated_by,
                        'accepted_at' => $report->created_at ?? now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revista_acceptances');

        Schema::table('weapon_photo_staging', function (Blueprint $table) {
            $table->dropConstrainedForeignId('accepted_by');
            $table->dropIndex(['weapon_id', 'accepted_at']);
            $table->dropColumn('accepted_at');
        });
    }
};