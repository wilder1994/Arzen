<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CompanySetting;
use App\Models\File;
use App\Models\RevistaDelivery;
use App\Models\RevistaReport;
use App\Models\User;
use App\Models\Weapon;
use App\Models\WeaponClientAssignment;
use App\Models\WeaponPhoto;
use App\Models\WeaponPhotoStaging;
use App\Services\RevalidationDocumentBuilder;
use App\Support\Access\ModuleAccess;
use App\Support\FieldAccessSchedule;
use App\Support\RevistaWeaponPhotoSlots;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class RevistaWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    public function test_field_schedule_enables_only_the_programmed_months_and_days(): void
    {
        $user = User::factory()->create([
            'account_kind' => User::KIND_FIELD,
            'field_day_start' => 1,
            'field_day_end' => 5,
            'field_period_months' => 3,
            'field_period_start' => '2026-01-01',
        ]);

        $this->assertTrue(FieldAccessSchedule::isOpen($user, \Carbon\Carbon::parse('2026-04-03')));
        $this->assertTrue(FieldAccessSchedule::isOpen($user, \Carbon\Carbon::parse('2026-07-05')));
        $this->assertFalse(FieldAccessSchedule::isOpen($user, \Carbon\Carbon::parse('2026-04-06')));
        $this->assertFalse(FieldAccessSchedule::isOpen($user, \Carbon\Carbon::parse('2026-05-03')));
        $this->assertFalse(FieldAccessSchedule::isOpen($user, \Carbon\Carbon::parse('2026-06-03')));

        $next = FieldAccessSchedule::nextWindow($user, \Carbon\Carbon::parse('2026-04-10'));
        $this->assertSame('2026-07-01', $next['start']->toDateString());
        $this->assertSame('2026-07-05', $next['end']->toDateString());
    }

    public function test_user_form_stores_the_schedule(): void
    {
        [$owner] = $this->responsibleWithWeapon('SCH-1');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->post(route('users.store'), [
            'account_kind' => User::KIND_FIELD,
            'email' => 'programado@arzen.test',
            'zone' => 'Sur',
            'field_owner_id' => $owner->id,
            'field_day_start' => 2,
            'field_day_end' => 6,
            'field_period_months' => 4,
            'field_period_start' => '2026-03',
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $field = User::query()->where('email', 'programado@arzen.test')->firstOrFail();
        $this->assertSame(4, (int) $field->field_period_months);
        $this->assertSame('2026-03-01', $field->field_period_start->toDateString());
    }

    public function test_list_filters_search_and_status(): void
    {
        [$responsible, $weaponA] = $this->responsibleWithWeapon('FLT-A');
        $weaponB = $this->extraWeapon($responsible, 'FLT-B');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach([$weaponA->id, $weaponB->id], ['assigned_by_user_id' => $responsible->id]);
        $this->stageComplete($field, $weaponA);

        $this->actingAs($responsible)
            ->get(route('revista-armas.index', ['estado' => 'revision']))
            ->assertOk()->assertSee('FLT-A')->assertDontSee('FLT-B');

        $this->actingAs($responsible)
            ->get(route('revista-armas.index', ['estado' => 'pendientes']))
            ->assertOk()->assertSee('FLT-B')->assertDontSee('FLT-A');

        $this->actingAs($responsible)
            ->get(route('revista-armas.index', ['q' => 'FLT-B']))
            ->assertOk()->assertSee('FLT-B')->assertDontSee('FLT-A');

        $this->actingAs($responsible)
            ->get(route('revista-armas.index', ['usuario' => $field->id]))
            ->assertOk()->assertSee('FLT-A')->assertSee('FLT-B');
    }

    public function test_bulk_accept_promotes_photos_marks_imprint_and_generates_both_reports(): void
    {
        [$responsible, $weaponA] = $this->responsibleWithWeapon('ACC-A');
        $weaponB = $this->extraWeapon($responsible, 'ACC-B');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach([$weaponA->id, $weaponB->id], ['assigned_by_user_id' => $responsible->id]);
        $this->stageComplete($field, $weaponA);
        $this->stageComplete($field, $weaponB);

        $this->actingAs($responsible)
            ->post(route('revista-armas.accept'), ['weapon_ids' => [$weaponA->id, $weaponB->id]])
            ->assertRedirect()
            ->assertSessionHas('revista_reports');

        foreach ([$weaponA, $weaponB] as $weapon) {
            $weapon->refresh();
            $this->assertSame(now()->format('Y-m'), $weapon->imprint_month);
            $this->assertSame($responsible->id, (int) $weapon->imprint_received_by);
            $this->assertSame(5, WeaponPhoto::query()->where('weapon_id', $weapon->id)->count());
        }
        $this->assertSame(0, WeaponPhotoStaging::query()->count());

        $report = RevistaReport::query()->firstOrFail();
        $this->assertSame(2, $report->weapons_count);
        $this->assertNotNull($report->pdfFile);
        $this->assertNotNull($report->docxFile);
        $this->assertTrue(Storage::disk('local')->exists($report->pdfFile->path));
        $this->assertTrue(Storage::disk('local')->exists($report->docxFile->path));
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($report->pdfFile->path));

        $zip = new ZipArchive();
        $this->assertTrue($zip->open(Storage::disk('local')->path($report->docxFile->path)) === true);
        $this->assertStringContainsString('REVISTA DE ARMAMENTO', (string) $zip->getFromName('word/document.xml'));
        $zip->close();

        $this->actingAs($responsible)->get(route('revista-armas.informes.download', [$report, 'pdf']))->assertOk();
        $this->actingAs($responsible)->get(route('revista-armas.informes.download', [$report, 'word']))->assertOk();
        $this->actingAs($responsible)->get(route('revista-armas.informes.index'))->assertOk()->assertSee('PDF');

        $outsider = $this->responsibleWithWeapon('ACC-OUT')[0];
        $this->actingAs($outsider)->get(route('revista-armas.informes.download', [$report, 'pdf']))->assertForbidden();
    }

    public function test_incomplete_photos_are_not_accepted_in_bulk(): void
    {
        [$responsible, $weapon] = $this->responsibleWithWeapon('INC-A');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);
        $this->stage($field, $weapon, array_slice(RevistaWeaponPhotoSlots::keys(), 0, 3));

        $this->actingAs($responsible)
            ->post(route('revista-armas.accept'), ['weapon_ids' => [$weapon->id]])
            ->assertRedirect()
            ->assertSessionHas('revista_warning');

        $this->assertNull($weapon->refresh()->imprint_month);
        $this->assertSame(0, RevistaReport::query()->count());
        $this->assertSame(3, WeaponPhotoStaging::query()->count());
    }

    public function test_monthly_pdf_delivery_never_marks_the_imprint_and_feeds_the_checklist(): void
    {
        [$responsible, $weapon] = $this->responsibleWithWeapon('DEL-A');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);
        $period = now()->format('Y-m');

        $this->actingAs($responsible)
            ->get(route('revista-armas.entregas.index'))
            ->assertOk()->assertSee($field->email)->assertSee(__('Pendiente'));

        $this->actingAs($responsible)->post(route('revista-armas.entregas.store'), [
            'field_user_id' => $field->id,
            'period' => $period,
            'pdf' => UploadedFile::fake()->create('revista.pdf', 120, 'application/pdf'),
        ])->assertRedirect();

        $delivery = RevistaDelivery::query()->firstOrFail();
        $this->assertSame($period, $delivery->period);
        $this->assertTrue(Storage::disk('local')->exists($delivery->file->path));
        $this->assertNull($weapon->refresh()->imprint_month);

        $this->actingAs($responsible)
            ->get(route('revista-armas.entregas.index', ['periodo' => $period]))
            ->assertOk()->assertSee(__('Entregada'));
        $this->actingAs($responsible)->get(route('revista-armas.entregas.download', $delivery))->assertOk();

        $this->actingAs($responsible)->post(route('revista-armas.entregas.store'), [
            'field_user_id' => $field->id,
            'period' => $period,
            'pdf' => UploadedFile::fake()->create('otra.pdf', 80, 'application/pdf'),
        ])->assertRedirect();
        $this->assertSame(1, RevistaDelivery::query()->count());

        $foreign = $this->responsibleWithWeapon('DEL-OUT')[0];
        $this->actingAs($foreign)->post(route('revista-armas.entregas.store'), [
            'field_user_id' => $field->id,
            'period' => $period,
            'pdf' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertForbidden();

        $this->actingAs($responsible)->delete(route('revista-armas.entregas.destroy', $delivery))->assertRedirect();
        $this->assertSame(0, RevistaDelivery::query()->count());
    }

    public function test_excel_format_downloads_empty_and_with_data(): void
    {
        [$responsible, $weapon] = $this->responsibleWithWeapon('XLS-A');

        $this->actingAs($responsible)->get(route('revista-armas.formato.vacio'))->assertOk();
        $this->actingAs($responsible)
            ->post(route('revista-armas.formato.datos'), ['weapon_ids' => [$weapon->id]])
            ->assertOk();
        $this->actingAs($responsible)
            ->post(route('revista-armas.formato.datos'))
            ->assertOk();
    }

    public function test_revalidation_document_survives_unsupported_images_and_missing_letterhead_file(): void
    {
        [, $weapon] = $this->responsibleWithWeapon('WAR-A');

        Storage::disk('public')->put('weapons/svg-photo.jpg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>');
        $svg = File::create([
            'disk' => 'public', 'path' => 'weapons/svg-photo.jpg', 'original_name' => 'x.svg',
            'mime_type' => 'image/svg+xml', 'size' => 10, 'checksum' => 'x', 'uploaded_by' => null,
        ]);
        $weapon->photos()->create(['file_id' => $svg->id, 'description' => 'lado_derecho']);

        Storage::disk('public')->put('weapons/permit.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $permit = File::create([
            'disk' => 'public', 'path' => 'weapons/permit.svg', 'original_name' => 'p.svg',
            'mime_type' => 'image/svg+xml', 'size' => 10, 'checksum' => 'y', 'uploaded_by' => null,
        ]);
        $weapon->forceFill(['permit_file_id' => $permit->id])->save();

        $company = CompanySetting::firstOrCreateSingleton();
        $broken = File::create([
            'disk' => 'local', 'path' => 'company/broken.docx', 'original_name' => 'm.docx',
            'mime_type' => 'application/octet-stream', 'size' => 5, 'checksum' => 'z', 'uploaded_by' => null,
        ]);
        Storage::disk('local')->put('company/broken.docx', 'no es un zip');
        $company->update(['legal_name' => 'Arzen Seguridad', 'nit' => '900123', 'letterhead_file_id' => $broken->id]);

        $output = Storage::disk('local')->path('tmp/war.docx');
        app(RevalidationDocumentBuilder::class)->buildForWeapons(collect([$weapon->fresh()]), $output);

        $this->assertFileExists($output);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($output) === true);
        $headers = collect(range(0, $zip->numFiles - 1))
            ->map(fn (int $index) => (string) $zip->getNameIndex($index))
            ->filter(fn (string $name) => str_starts_with($name, 'word/header'));
        $this->assertNotEmpty($headers, 'El membrete de respaldo debe estar presente.');
        $this->assertStringContainsString('ARZEN SEGURIDAD', (string) $zip->getFromName($headers->first()));
        $zip->close();
    }

    public function test_admin_can_be_the_owner_of_a_field_user_and_appears_in_the_selector(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'name' => 'Admin Unico']);

        $this->actingAs($admin)->get(route('users.create'))
            ->assertOk()
            ->assertSee('Admin Unico')
            ->assertSee(__('Frecuencia'))
            ->assertSee(__('Calendario'))
            ->assertSee(__('Programar subida de fotos'))
            ->assertDontSee(__('Días de cada mes'));

        $this->actingAs($admin)->post(route('users.store'), [
            'account_kind' => User::KIND_FIELD,
            'email' => 'campo-admin@arzen.test',
            'field_owner_id' => $admin->id,
            'field_day_start' => 1,
            'field_day_end' => 5,
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $field = User::query()->where('email', 'campo-admin@arzen.test')->firstOrFail();
        $this->assertSame($admin->id, (int) $field->field_owner_id);
        $this->assertNotNull($field->fieldPasswordPlain());
    }

    public function test_tab_is_called_revistas_recibidas(): void
    {
        [$responsible] = $this->responsibleWithWeapon('TAB-1');

        $this->actingAs($responsible)->get(route('revista-armas.index'))
            ->assertOk()->assertSee('Revistas recibidas')->assertDontSee('Entrega mensual');
        $this->actingAs($responsible)->get(route('revista-armas.entregas.index'))
            ->assertOk()->assertSee('Revistas recibidas')->assertSee('Cómo usar Revista armas');
    }

    public function test_imprint_stays_valid_for_the_whole_programmed_cycle(): void
    {
        [$responsible, $weapon] = $this->responsibleWithWeapon('IMP-1');
        $field = $this->fieldUser($responsible);
        $field->update(['field_period_months' => 3, 'field_period_start' => '2026-01-01']);
        $field->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);

        $this->travelTo(\Carbon\Carbon::parse('2026-04-02 10:00'));
        $this->stageComplete($field, $weapon);
        $this->actingAs($responsible)->post(route('revista-armas.accept'), ['weapon_ids' => [$weapon->id]])->assertRedirect();

        $weapon->refresh();
        $this->assertSame('2026-04', $weapon->imprint_month);
        $this->assertSame('2026-06', $weapon->imprint_valid_until);
        $this->assertTrue($weapon->imprintIsCurrent('2026-05'));
        $this->assertTrue($weapon->imprintIsCurrent('2026-06'));
        $this->assertFalse($weapon->imprintIsCurrent('2026-07'));

        $this->travelTo(\Carbon\Carbon::parse('2026-05-20 10:00'));
        $this->actingAs($responsible)->get(route('revista-armas.index', ['impronta' => 'con']))
            ->assertOk()->assertSee('IMP-1');
        $this->travelTo(\Carbon\Carbon::parse('2026-07-02 10:00'));
        $this->actingAs($responsible)->get(route('revista-armas.index', ['impronta' => 'con']))
            ->assertOk()->assertDontSee('IMP-1');
    }

    public function test_window_notice_goes_to_responsible_and_field_user_once_per_period(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        [$responsible, $weapon] = $this->responsibleWithWeapon('MAIL-1');
        $field = $this->fieldUser($responsible);
        $field->update(['field_day_start' => 1, 'field_day_end' => 10]);
        $field->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);
        $field->rememberFieldPassword('Clave-Campo-1');

        $notifier = app(\App\Services\Revista\RevistaAccessNotifier::class);
        $at = \Carbon\Carbon::parse('2026-03-03 06:00');

        $this->assertSame(2, $notifier->notifyOpenWindows($at));
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RevistaWindowMail::class, 2);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RevistaWindowMail::class, fn ($mail) => $mail->hasTo($responsible->email)
            && $mail->password === 'Clave-Campo-1' && $mail->startsOn === '01/03/2026' && $mail->endsOn === '10/03/2026' && ! $mail->extension);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RevistaWindowMail::class, fn ($mail) => $mail->hasTo($field->email) && $mail->forFieldUser);

        $this->assertSame(0, $notifier->notifyOpenWindows($at->copy()->addDay()));
        $this->assertSame(0, $notifier->notifyOpenWindows(\Carbon\Carbon::parse('2026-03-20')));
    }

    public function test_expanding_the_range_resends_the_notice_to_both(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $field = $this->fieldUser($admin);
        $field->update(['field_day_start' => 1, 'field_day_end' => 31]);
        $field->update(['field_day_end' => 3]);
        $this->travelTo(\Carbon\Carbon::parse('2026-03-02 09:00'));

        $this->actingAs($admin)->put(route('users.update', $field), [
            'account_kind' => User::KIND_FIELD,
            'email' => $field->email,
            'field_owner_id' => $admin->id,
            'field_day_start' => 1,
            'field_day_end' => 9,
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RevistaWindowMail::class, 2);
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\RevistaWindowMail::class, fn ($mail) => $mail->extension && $mail->endsOn === '09/03/2026');
    }

    public function test_exact_start_date_gates_the_schedule_and_drives_the_cycle(): void
    {
        $user = User::factory()->create([
            'account_kind' => User::KIND_FIELD,
            'field_day_start' => 1,
            'field_day_end' => 10,
            'field_period_months' => 2,
            'field_period_start' => '2026-03-05',
        ]);

        $this->assertFalse(FieldAccessSchedule::isOpen($user, \Carbon\Carbon::parse('2026-03-04')));
        $this->assertTrue(FieldAccessSchedule::isOpen($user, \Carbon\Carbon::parse('2026-03-05')));
        $this->assertTrue(FieldAccessSchedule::isOpen($user, \Carbon\Carbon::parse('2026-03-10')));
        $this->assertFalse(FieldAccessSchedule::isOpen($user, \Carbon\Carbon::parse('2026-04-05')));
        $this->assertTrue(FieldAccessSchedule::isOpen($user, \Carbon\Carbon::parse('2026-05-02')));

        $window = FieldAccessSchedule::windowFor($user, \Carbon\Carbon::parse('2026-03-20'));
        $this->assertSame('2026-03-05', $window['start']->toDateString());

        $late = User::factory()->create([
            'account_kind' => User::KIND_FIELD,
            'field_day_start' => 1,
            'field_day_end' => 10,
            'field_period_months' => 1,
            'field_period_start' => '2026-03-15',
        ]);
        $next = FieldAccessSchedule::nextWindow($late, \Carbon\Carbon::parse('2026-03-15'));
        $this->assertSame('2026-04-01', $next['start']->toDateString());
    }

    public function test_user_form_stores_exact_start_date_and_users_index_is_compact(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)->post(route('users.store'), [
            'account_kind' => User::KIND_FIELD,
            'email' => 'fecha@arzen.test',
            'field_owner_id' => $admin->id,
            'field_day_start' => 3,
            'field_day_end' => 8,
            'field_period_months' => 3,
            'field_period_start' => '2026-02-12',
            'is_active' => '1',
        ])->assertRedirect(route('users.index'));

        $field = User::query()->where('email', 'fecha@arzen.test')->firstOrFail();
        $this->assertSame('2026-02-12', $field->field_period_start->toDateString());

        $this->actingAs($admin)->get(route('users.index'))
            ->assertOk()->assertSee('fecha@arzen.test')->assertSee('Cada 3 meses')->assertDontSee('sj-user-list');
        $this->actingAs($admin)->get(route('users.index', ['q' => 'no-existe-xyz']))
            ->assertOk()->assertDontSee('fecha@arzen.test');
        $this->actingAs($admin)->get(route('users.index', ['rol' => 'field']))
            ->assertOk()->assertSee('fecha@arzen.test');
    }
    /**
     * @return array{0: User, 1: Weapon}
     */
    public function test_compliance_report_classifies_users_and_posts(): void
    {
        [$responsible, $weaponA] = $this->responsibleWithWeapon('CMP-A');
        $weaponB = $this->extraWeapon($responsible, 'CMP-B');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach([$weaponA->id, $weaponB->id], ['assigned_by_user_id' => $responsible->id]);
        $this->stageComplete($field, $weaponA);
        $this->stageComplete($field, $weaponB);

        $service = app(\App\Services\Revista\RevistaComplianceService::class);
        $period = now()->format('Y-m');

        $inReview = $service->report($responsible, $period);
        $this->assertSame('partial', $inReview['users']->first()['status']);
        $this->assertSame(2, $inReview['users']->first()['review']);

        $this->actingAs($responsible)
            ->post(route('revista-armas.accept'), ['weapon_ids' => [$weaponA->id, $weaponB->id]])
            ->assertRedirect();

        $done = $service->report($responsible, $period);
        $this->assertSame('complete', $done['users']->first()['status']);
        $this->assertSame(100, $done['users']->first()['percent']);
        $this->assertCount(2, $done['posts']);
        $this->assertSame(1, $done['totals']['complete']);

        $notDue = $service->report($responsible, now()->subYear()->format('Y-m'));
        $this->assertSame(0, $notDue['users']->first()['accepted']);
    }

    public function test_compliance_page_and_excel_export(): void
    {
        [$responsible, $weapon] = $this->responsibleWithWeapon('CMP-X');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);

        $this->actingAs($responsible)
            ->get(route('revista-armas.cumplimiento.index'))
            ->assertOk()
            ->assertSee('Zona Norte')
            ->assertSee('Descargar Excel');

        $response = $this->actingAs($responsible)
            ->get(route('revista-armas.cumplimiento.export', ['periodo' => now()->format('Y-m')]));

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml', (string) $response->headers->get('content-type'));

        $path = $response->baseResponse->getFile()->getPathname();
        $copy = tempnam(sys_get_temp_dir(), 'cmp_').'.xlsx';
        copy($path, $copy);
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($copy);
        $this->assertGreaterThanOrEqual(3, $book->getSheetCount());
        @unlink($copy);
    }

    public function test_no_code_builds_public_storage_urls(): void
    {
        $offenders = [];
        $roots = [app_path(), resource_path('views')];

        foreach ($roots as $root) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if (! in_array($file->getExtension(), ['php'], true)) {
                    continue;
                }

                $source = (string) file_get_contents($file->getPathname());
                if (str_starts_with($file->getPathname(), app_path())) {
                    $this->assertFalse(str_starts_with($source, "\xEF\xBB\xBF"), 'BOM en '.$file->getPathname());
                }
                if (preg_match('/Storage::(?:disk\([^)]*\)->)?url\(|asset\(\s*[\'"]storage|[\'"]\/storage\//', $source)) {
                    $offenders[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
                }
            }
        }

        $this->assertSame([], $offenders, 'Las imágenes deben servirse por rutas autenticadas, nunca por /storage: '.implode(', ', $offenders));
    }

    public function test_staging_photos_are_served_only_to_authorized_users(): void
    {
        [$responsible, $weapon] = $this->responsibleWithWeapon('PRV-A');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);
        $this->stageComplete($field, $weapon);
        $staging = WeaponPhotoStaging::query()->where('weapon_id', $weapon->id)->firstOrFail();

        $otherField = $this->fieldUser($responsible);
        $otherField->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);
        $outsider = User::factory()->create(['role' => User::ROLE_RESPONSABLE, 'account_kind' => User::KIND_PLATFORM]);
        $outsider->syncModuleLevels(['revista' => ModuleAccess::MANAGE, 'weapons' => ModuleAccess::MANAGE]);

        $staffUrl = route('revista-armas.photos.staging', [$weapon, $staging]);

        $this->get($staffUrl)->assertRedirect();
        $this->actingAs($outsider)->get($staffUrl)->assertForbidden();

        $response = $this->actingAs($responsible)->get($staffUrl);
        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertStringStartsWith('image/', (string) $response->headers->get('Content-Type'));

        $guestUrl = route('revista-armas.guest.weapons.photos.show', [$weapon, $staging]);
        auth()->logout();
        $this->flushSession();
        $this->get($guestUrl)->assertRedirect();

        $this->withSession(['revista_field_user_id' => $field->id])->get($guestUrl)->assertOk();
        $this->withSession(['revista_field_user_id' => $otherField->id])->get($guestUrl)->assertNotFound();
    }

    public function test_review_modal_urls_point_to_authenticated_routes(): void
    {
        [$responsible, $weapon] = $this->responsibleWithWeapon('PRV-B');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);
        $this->stageComplete($field, $weapon);

        $payload = $this->actingAs($responsible)->getJson(route('revista-armas.photos', $weapon))->assertOk()->json();

        foreach ($payload['reviews'][0]['slots'] as $slot) {
            $this->assertStringContainsString('/revista-armas/armas/'.$weapon->id.'/fotos/revision/', $slot['url']);
            $this->assertStringNotContainsString('/storage/', $slot['url']);
        }
    }

    public function test_accepting_weapons_already_in_a_period_report_asks_for_a_decision(): void
    {
        [$responsible, $weaponA] = $this->responsibleWithWeapon('DUP-A');
        $weaponB = $this->extraWeapon($responsible, 'DUP-B');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach([$weaponA->id, $weaponB->id], ['assigned_by_user_id' => $responsible->id]);

        $this->stageComplete($field, $weaponA);
        $this->stageComplete($field, $weaponB);
        $this->actingAs($responsible)->post(route('revista-armas.accept'), ['weapon_ids' => [$weaponA->id, $weaponB->id]])->assertRedirect();
        $first = RevistaReport::query()->firstOrFail();

        $this->stageComplete($field, $weaponA);

        $this->actingAs($responsible)
            ->post(route('revista-armas.accept'), ['weapon_ids' => [$weaponA->id]])
            ->assertSessionHas('revista_conflict', fn (array $conflict) => $conflict['reports'][0]['id'] === $first->id
                && $conflict['reports'][0]['serials'] === ['DUP-A']);

        $this->assertSame(1, RevistaReport::query()->count());
        $this->assertSame(5, WeaponPhotoStaging::query()->where('weapon_id', $weaponA->id)->count());

        $this->actingAs($responsible)
            ->post(route('revista-armas.accept'), ['weapon_ids' => [$weaponA->id], 'report_decision' => 'replace'])
            ->assertSessionHas('status');

        $this->assertNull(RevistaReport::query()->find($first->id));
        $this->assertSame(1, RevistaReport::query()->count());
        $replacement = RevistaReport::query()->firstOrFail();
        $this->assertEqualsCanonicalizing([$weaponA->id, $weaponB->id], $replacement->weapon_ids);
        $this->assertFalse(Storage::disk('local')->exists('revista/informes/'.$first->id));
    }

    public function test_creating_another_report_keeps_the_existing_one(): void
    {
        [$responsible, $weapon] = $this->responsibleWithWeapon('DUP-C');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);

        $this->stageComplete($field, $weapon);
        $this->actingAs($responsible)->post(route('revista-armas.accept'), ['weapon_ids' => [$weapon->id]]);
        $this->stageComplete($field, $weapon);
        $this->actingAs($responsible)->post(route('revista-armas.accept'), ['weapon_ids' => [$weapon->id], 'report_decision' => 'new'])
            ->assertSessionHas('status');

        $this->assertSame(2, RevistaReport::query()->count());
    }

    public function test_single_approval_returns_conflict_json_before_accepting(): void
    {
        [$responsible, $weapon] = $this->responsibleWithWeapon('DUP-D');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);

        $this->stageComplete($field, $weapon);
        $this->actingAs($responsible)->post(route('revista-armas.accept'), ['weapon_ids' => [$weapon->id]]);
        $this->stageComplete($field, $weapon);

        $this->actingAs($responsible)
            ->postJson(route('revista-armas.review.approve', ['weapon' => $weapon->id, 'fieldUser' => $field->id]))
            ->assertStatus(409)
            ->assertJsonPath('conflict.reports.0.serials.0', 'DUP-D');

        $this->assertSame(5, WeaponPhotoStaging::query()->where('weapon_id', $weapon->id)->count());
    }

    public function test_only_admin_can_delete_reports_and_files_are_removed(): void
    {
        [$responsible, $weapon] = $this->responsibleWithWeapon('DEL-A');
        $field = $this->fieldUser($responsible);
        $field->fieldWeapons()->attach($weapon->id, ['assigned_by_user_id' => $responsible->id]);
        $this->stageComplete($field, $weapon);
        $this->actingAs($responsible)->post(route('revista-armas.accept'), ['weapon_ids' => [$weapon->id]]);

        $report = RevistaReport::query()->with(['pdfFile', 'docxFile'])->firstOrFail();
        $pdfPath = $report->pdfFile->path;
        $this->assertTrue(Storage::disk('local')->exists($pdfPath));

        $this->actingAs($responsible)->delete(route('revista-armas.informes.destroy', $report))->assertForbidden();
        $this->assertSame(1, RevistaReport::query()->count());

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->get(route('revista-armas.informes.index'))->assertOk()->assertSee('Eliminar');
        $this->actingAs($admin)->delete(route('revista-armas.informes.destroy', $report))->assertRedirect();

        $this->assertSame(0, RevistaReport::query()->count());
        $this->assertFalse(Storage::disk('local')->exists($pdfPath));
        $this->assertSame(0, File::query()->whereIn('id', [$report->pdf_file_id, $report->docx_file_id])->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'delete_revista_report', 'auditable_id' => $report->id]);
    }

    private function responsibleWithWeapon(string $serial): array
    {
        $responsible = User::factory()->create([
            'role' => User::ROLE_RESPONSABLE,
            'account_kind' => User::KIND_PLATFORM,
        ]);
        $responsible->syncModuleLevels([
            'weapons' => ModuleAccess::MANAGE,
            'revista' => ModuleAccess::MANAGE,
        ]);

        $weapon = $this->extraWeapon($responsible, $serial);

        return [$responsible, $weapon];
    }

    private function extraWeapon(User $responsible, string $serial): Weapon
    {
        $client = Client::create(['name' => 'Cliente '.$serial, 'nit' => '900'.$serial]);

        $weapon = Weapon::create([
            'internal_code' => $serial,
            'serial_number' => $serial,
            'weapon_type' => 'Pistola',
            'caliber' => '9MM',
            'brand' => 'Glock',
            'capacity' => '15',
            'permit_type' => 'porte',
            'permit_number' => 'P-'.$serial,
            'permit_expires_at' => now()->addYear(),
        ]);

        WeaponClientAssignment::create([
            'weapon_id' => $weapon->id,
            'client_id' => $client->id,
            'responsible_user_id' => $responsible->id,
            'start_at' => now()->toDateString(),
            'is_active' => true,
            'assigned_by' => $responsible->id,
        ]);

        return $weapon;
    }

    private function fieldUser(User $owner): User
    {
        return User::factory()->create([
            'account_kind' => User::KIND_FIELD,
            'role' => User::ROLE_RESPONSABLE,
            'field_owner_id' => $owner->id,
            'field_day_start' => 1,
            'field_day_end' => 31,
            'name' => 'Zona Norte',
        ]);
    }

    private function stageComplete(User $field, Weapon $weapon): void
    {
        $this->stage($field, $weapon, RevistaWeaponPhotoSlots::keys());
    }

    /**
     * @param  list<string>  $descriptions
     */
    private function stage(User $field, Weapon $weapon, array $descriptions): void
    {
        foreach ($descriptions as $description) {
            $path = 'weapons/'.$weapon->id.'/staging/'.$field->id.'/'.$description.'.png';
            Storage::disk('public')->put($path, $this->png());
            $file = File::create([
                'disk' => 'public', 'path' => $path, 'original_name' => $description.'.png',
                'mime_type' => 'image/png', 'size' => 100, 'checksum' => md5($path), 'uploaded_by' => null,
            ]);
            WeaponPhotoStaging::create([
                'user_id' => $field->id,
                'weapon_id' => $weapon->id,
                'description' => $description,
                'file_id' => $file->id,
            ]);
        }
    }

    private function png(): string
    {
        $image = imagecreatetruecolor(40, 30);
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 30, 90, 140));
        ob_start();
        imagepng($image);
        $contents = (string) ob_get_clean();
        imagedestroy($image);

        return $contents;
    }
}
