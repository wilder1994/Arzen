<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\Weapon;
use App\Models\WeaponDocument;
use App\Services\WeaponDocumentService;
use App\Support\AlertDocumentPeriod;
use Illuminate\Http\Request;
use RuntimeException;

class AlertsController extends Controller
{
    public function documents(Request $request, WeaponDocumentService $documentService)
    {
        $this->authorizeAdmin();

        $selectedMonths = AlertDocumentPeriod::normalizeFromRequest($request);
        $hasMonthFilter = $selectedMonths !== [];
        $monthLabel = AlertDocumentPeriod::label($selectedMonths);

        $today = now()->startOfDay();
        $alertWindowEnd = $today->copy()->addDays(120)->endOfDay();

        $documentsQuery = WeaponDocument::with([
            'weapon.activeClientAssignment.client',
            'weapon.revalidationDocumentExcludingIncidents',
            'file',
        ])
            ->where('is_renewal', true)
            ->whereNotNull('valid_until');

        AlertDocumentPeriod::applyMonthFilter($documentsQuery, $selectedMonths);

        $documents = $documentsQuery
            ->orderBy('valid_until')
            ->orderBy('weapon_id')
            ->get();

        $expired = $documents
            ->filter(fn (WeaponDocument $document) => $document->valid_until?->copy()->startOfDay()->lte($today))
            ->values();

        $expiring = $documents
            ->filter(fn (WeaponDocument $document) => $document->valid_until?->copy()->startOfDay()->gt($today)
                && $document->valid_until?->copy()->endOfDay()->lte($alertWindowEnd))
            ->values();

        $noAlerts = $documents
            ->filter(fn (WeaponDocument $document) => $document->valid_until?->copy()->endOfDay()->gt($alertWindowEnd))
            ->values();

        $revalidatableWeaponCount = fn ($collection) => $collection
            ->filter(fn (WeaponDocument $document) => $document->weapon !== null && ! $document->weapon->isExcludedFromRevalidationDocuments())
            ->pluck('weapon_id')
            ->filter()
            ->unique()
            ->count();

        $summaryCards = [
            'expired' => [
                'count' => $revalidatableWeaponCount($expired),
                'label' => 'Documentos vencidos',
                'subtitle' => $hasMonthFilter
                    ? 'Armas revalidables vencidas en ' . $monthLabel
                    : 'Armas revalidables con documento vencido',
                'empty' => $hasMonthFilter
                    ? 'No hay armas vencidas para los meses seleccionados.'
                    : 'No hay armas vencidas registradas.',
            ],
            'expiring' => [
                'count' => $revalidatableWeaponCount($expiring),
                'label' => 'Documentos por vencer',
                'subtitle' => $hasMonthFilter
                    ? 'Armas revalidables por vencer en ' . $monthLabel
                    : 'Armas revalidables dentro de 120 días',
                'empty' => $hasMonthFilter
                    ? 'No hay armas por vencer dentro de la ventana de 120 días para los meses seleccionados.'
                    : 'No hay armas por vencer dentro de la ventana de 120 días.',
            ],
            'no_alerts' => [
                'count' => $revalidatableWeaponCount($noAlerts),
                'label' => 'Armas sin alertas',
                'subtitle' => $hasMonthFilter
                    ? 'Armas de los meses seleccionados fuera de la ventana de alerta'
                    : 'Armas del sistema fuera de la ventana de alerta',
                'empty' => $hasMonthFilter
                    ? 'No hay armas fuera de alerta para los meses seleccionados.'
                    : 'No hay armas fuera de alerta.',
            ],
        ];

        $previewAvailable = $documentService->hasPdfPreviewSupport();
        $missingLetterFields = CompanySetting::current()->missingLetterFields();
        $letterReady = $missingLetterFields === [];
        $companyUrl = route('company.edit');

        return view('alerts.documents', compact(
            'expired',
            'expiring',
            'noAlerts',
            'selectedMonths',
            'monthLabel',
            'summaryCards',
            'hasMonthFilter',
            'previewAvailable',
            'missingLetterFields',
            'letterReady',
            'companyUrl',
        ));
    }

    public function downloadBatch(Request $request, WeaponDocumentService $documentService)
    {
        $this->authorizeAdmin();

        if ($missing = CompanySetting::current()->missingLetterFields()) {
            if ($request->ajax() || $request->expectsJson()) {
                return $this->missingLetterJson($missing);
            }

            return redirect()
                ->route('alerts.documents')
                ->with('error', __('Completa los datos de Mi empresa antes de generar la carta: :fields.', ['fields' => implode(', ', $missing)]));
        }

        $weapons = $this->selectedWeapons($request);
        $downloadBaseName = $this->resolveDownloadBaseName($request);

        $batch = $documentService->buildBatchDocument($weapons, $downloadBaseName);

        return response()->download($batch['path'], $batch['file_name'])->deleteFileAfterSend(true);
    }

    public function previewBatch(Request $request, WeaponDocumentService $documentService)
    {
        $this->authorizeAdmin();

        if ($missing = CompanySetting::current()->missingLetterFields()) {
            if ($request->ajax() || $request->expectsJson()) {
                return $this->missingLetterJson($missing);
            }

            abort(422, __('Completa los datos de Mi empresa antes de generar la carta: :fields.', ['fields' => implode(', ', $missing)]));
        }

        $weapons = $this->selectedWeapons($request);
        $downloadBaseName = $this->resolveDownloadBaseName($request);

        try {
            $preview = $documentService->buildBatchPreviewPdf($weapons, $downloadBaseName);
        } catch (RuntimeException $exception) {
            abort(503, $exception->getMessage());
        }

        return response()->file($preview['path'], [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $preview['file_name'] . '"',
        ])->deleteFileAfterSend(true);
    }

    private function selectedWeapons(Request $request)
    {
        $data = $request->validate([
            'weapon_ids' => ['required', 'array', 'min:1'],
            'weapon_ids.*' => ['integer', 'distinct', 'exists:weapons,id'],
        ]);

        $weapons = Weapon::with([
            'photos.file',
            'permitFile',
            'documents.file',
        ])
            ->whereIn('id', $data['weapon_ids'])
            ->orderBy('internal_code')
            ->get();

        abort_if($weapons->isEmpty(), 422, 'Debe seleccionar al menos un arma.');

        return $weapons;
    }

    private function resolveDownloadBaseName(Request $request): string
    {
        $months = AlertDocumentPeriod::normalizeFromRequest($request);

        return AlertDocumentPeriod::downloadBaseName($months);
    }

    /**
     * @param  list<string>  $missing
     */
    private function missingLetterJson(array $missing)
    {
        return response()->json([
            'code' => 'letter_incomplete',
            'message' => __('alerts.letter_incomplete'),
            'missing' => $missing,
            'company_url' => route('company.edit'),
        ], 422);
    }

    private function authorizeAdmin(): void
    {
        if (! request()->user()?->canViewModule('alerts')) {
            abort(403);
        }
    }
}
