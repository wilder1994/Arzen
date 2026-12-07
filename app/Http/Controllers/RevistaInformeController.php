<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RevistaReport;
use App\Models\User;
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
