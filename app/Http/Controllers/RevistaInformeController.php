<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RevistaReport;
use App\Models\User;
use App\Services\Revista\RevistaReportBatchService;
use App\Services\Revista\RevistaReportService;
use App\Services\RevistaArmasScopeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevistaInformeController extends Controller
{
    private const PER_PAGE = 25;

    public function __construct(
        private readonly RevistaReportService $reports,
        private readonly RevistaReportBatchService $batch,
        private readonly RevistaArmasScopeService $scopeService,
    ) {
        $this->middleware(['auth', 'revista.staff']);
    }

    public function index(Request $request): View
    {
        $staff = $request->user();

        $reports = RevistaReport::query()
            ->with(['fieldUser:id,name,email', 'generator:id,name', 'pdfFile', 'docxFile'])
            ->when(! $staff->isAdmin(), function (Builder $query) use ($staff) {
                $query->where(function (Builder $inner) use ($staff) {
                    $inner
                        ->where('generated_by', $staff->id)
                        ->orWhereIn('field_user_id', $this->scopeService->fieldUsersQueryForStaff($staff)->select('users.id'));
                });
            })
            ->latest('id')
            ->paginate(self::PER_PAGE);

        return view('revista-armas.informes', [
            'reports' => $reports,
            'periodLabel' => fn (RevistaReport $report) => $this->reports->periodLabel($report),
        ]);
    }

    public function download(Request $request, RevistaReport $report, string $format): StreamedResponse
    {
        abort_unless(in_array($format, ['pdf', 'word'], true), 404);
        $this->authorizeReport($request->user(), $report);

        $report = $this->reports->ensureFiles($report);
        $file = $format === 'pdf' ? $report->pdfFile : $report->docxFile;
        abort_unless($file && Storage::disk($file->disk)->exists($file->path), 503, __('El informe no pudo generarse. Intente de nuevo en unos minutos.'));

        return Storage::disk($file->disk)->download(
            $file->path,
            $this->reports->fileName($report, $format === 'pdf' ? 'pdf' : 'docx'),
            ['Content-Type' => $file->mime_type],
        );
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'weapon_ids' => ['required', 'array', 'min:1'],
            'weapon_ids.*' => ['integer', 'min:1'],
        ]);

        $staff = $request->user();
        $weaponIds = array_map('intval', $data['weapon_ids']);
        $decision = $this->batch->resolveDecision($staff, $weaponIds, $request->input('report_decision'));

        if ($decision['blocked']) {
            return back()->with('revista_warning', __('No tiene permiso para reemplazar alguno de los informes existentes. Cree un informe nuevo o pida a un administrador.'));
        }

        if ($this->batch->eligibleGroups($staff, $weaponIds)->isEmpty()) {
            return back()->with('revista_warning', __('Ninguna de las armas seleccionadas tiene las fotos aceptadas en este periodo. Acepte primero las fotos.'));
        }

        if ($decision['needs_decision']) {
            return back()->with('revista_conflict', [
                'action' => route('revista-armas.informes.generate'),
                'weapon_ids' => $weaponIds,
                'filters' => $request->only(['q', 'estado', 'usuario', 'impronta']),
                'reports' => $decision['conflicts'],
            ]);
        }

        $result = $this->batch->generate($staff, $weaponIds, $decision['replace']);

        $redirect = back()
            ->with('status', trans_choice(
                '{1} Informe generado con 1 arma.|[2,*] Informe generado con :count armas.',
                $result['generated'],
                ['count' => $result['generated']]
            ))
            ->with('revista_reports', $result['reports']->pluck('id')->all());

        if ($result['skipped'] > 0) {
            $redirect->with('revista_warning', trans_choice(
                '{1} 1 arma se omitió por no tener fotos aceptadas en este periodo.|[2,*] :count armas se omitieron por no tener fotos aceptadas en este periodo.',
                $result['skipped'],
                ['count' => $result['skipped']]
            ));
        }

        return $redirect;
    }

    public function destroy(Request $request, RevistaReport $report): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $this->reports->delete($report, $request->user());

        return back()->with('status', __('Informe eliminado.'));
    }

    private function authorizeReport(User $staff, RevistaReport $report): void
    {
        if ($staff->isAdmin() || (int) $report->generated_by === (int) $staff->id) {
            return;
        }

        abort_unless($report->fieldUser && $this->scopeService->canStaffManageFieldUser($staff, $report->fieldUser), 403);
    }
}
