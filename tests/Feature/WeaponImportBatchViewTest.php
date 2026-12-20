<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\File;
use App\Models\User;
use App\Models\WeaponImportBatch;
use App\Models\WeaponImportRow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WeaponImportBatchViewTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function batchTypeProvider(): array
    {
        return [
            'weapon' => [WeaponImportBatch::TYPE_WEAPON],
            'client' => [WeaponImportBatch::TYPE_CLIENT],
            'worker' => [WeaponImportBatch::TYPE_WORKER],
        ];
    }

    /**
     * @dataProvider batchTypeProvider
     */
    public function test_draft_batch_preview_renders_for_each_import_type(string $type): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $batch = $this->createDraftBatch($admin, $type);

        $this->actingAs($admin)
            ->get(route('weapon-imports.show', ['weaponImportBatch' => $batch->id, 'preview' => 1]))
            ->assertOk()
            ->assertDontSee('<?php', false)
            ->assertDontSee('{{ $row', false);
    }

    private function createDraftBatch(User $uploader, string $type): WeaponImportBatch
    {
        $file = File::create([
            'disk' => 'local',
            'path' => 'imports/test.csv',
            'original_name' => 'test.csv',
            'mime_type' => 'text/csv',
            'size' => 10,
            'checksum' => hash('sha256', 'test'),
            'uploaded_by' => $uploader->id,
        ]);

        $batch = WeaponImportBatch::create([
            'file_id' => $file->id,
            'uploaded_by' => $uploader->id,
            'status' => 'draft',
            'type' => $type,
            'source_name' => 'test.csv',
            'total_rows' => 2,
            'create_count' => 1,
            'update_count' => 0,
            'no_change_count' => 0,
            'error_count' => 1,
        ]);

        WeaponImportRow::create([
            'batch_id' => $batch->id,
            'row_number' => 2,
            'action' => WeaponImportRow::ACTION_CREATE,
            'summary' => 'Fila válida',
            'raw_payload' => ['serial_number' => 'SER-001'],
            'normalized_payload' => [
                'serial_number' => 'SER-001',
                'name' => 'Persona Prueba',
                'document_type' => 'CC',
                'document' => '123',
                'permit_expires_at' => '2027-01-31',
            ],
            'errors' => [],
        ]);

        WeaponImportRow::create([
            'batch_id' => $batch->id,
            'row_number' => 3,
            'action' => WeaponImportRow::ACTION_ERROR,
            'summary' => 'Fila con error',
            'raw_payload' => [],
            'normalized_payload' => [],
            'errors' => ['Dato requerido.'],
        ]);

        return $batch;
    }
}
