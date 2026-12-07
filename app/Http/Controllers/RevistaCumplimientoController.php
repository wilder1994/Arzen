<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Revista\RevistaComplianceExport;
use App\Services\Revista\RevistaComplianceService;
use App\Services\Revista\RevistaDeliveryService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RevistaCumplimientoController extends Controller
{
    public function __construct(
        private readonly RevistaComplianceService $compliance,
        private readonly RevistaComplianceExport $export,
        private readonly RevistaDeliveryService $deliveries,
    ) {
        $this->middleware(['auth', 'revista.staff']);
    }

    public function index(Request $request): View
    {
        [$period, $options] = $this->resolvePeriod($request);
        $report = $this->compliance->report($request->user(), $period);

        return view('revista-armas.cumplimiento', [
            'period' => $period,
            'periodOptions' => $options,
            'users' => $report['users'],
            'posts' => $report['posts'],
            'totals' => $report['totals'],
            'statusLabels' => $this->compliance->statusLabels(),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        [$period, $options] = $this->resolvePeriod($request);
        $report = $this->compliance->report($request->user(), $period);

        $spreadsheet = $this->export->build($report, $options[$period]);
        $path = tempnam(sys_get_temp_dir(), 'revista_');
        $this->export->write($spreadsheet, $path);

        return response()
            ->download($path, 'cumplimiento_revistas_'.$period.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * @return array{0: string, 1: array<string, string>}
     */
    private function resolvePeriod(Request $request): array
    {
        $options = $this->deliveries->periodOptions();
        $period = (string) $request->query('periodo', CarbonImmutable::now()->format('Y-m'));

        if (! array_key_exists($period, $options)) {
            $period = (string) array_key_first($options);
        }

        return [$period, $options];
    }
}
