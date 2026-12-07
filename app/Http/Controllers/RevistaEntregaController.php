<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RevistaDelivery;
use App\Models\User;
use App\Services\Revista\RevistaDeliveryService;
use App\Services\RevistaArmasScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RevistaEntregaController extends Controller
{
    public function __construct(
        private readonly RevistaDeliveryService $deliveries,
        private readonly RevistaArmasScopeService $scopeService,
    ) {
        $this->middleware(['auth', 'revista.staff']);
    }

    public function index(Request $request): View
    {
        $options = $this->deliveries->periodOptions();
        $period = (string) $request->query('periodo', array_key_first($options));
        if (! array_key_exists($period, $options)) {
            $period = (string) array_key_first($options);
        }

        $rows = $this->deliveries->checklist($request->user(), $period);
        $due = $rows->where('due', true);

        return view('revista-armas.entregas', [
            'period' => $period,
            'periodOptions' => $options,
            'rows' => $rows,
            'dueCount' => $due->count(),
            'deliveredCount' => $due->filter(fn (array $row) => $row['delivery'] !== null)->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'field_user_id' => ['required', 'integer', 'exists:users,id'],
            'period' => ['required', 'date_format:Y-m'],
            'pdf' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:20480'],
        ]);

        $fieldUser = User::query()->findOrFail($data['field_user_id']);
        abort_unless($this->scopeService->canStaffManageFieldUser($request->user(), $fieldUser), 403);

        $this->deliveries->store($request->user(), $fieldUser, $data['period'], $request->file('pdf'));

        return redirect()
            ->route('revista-armas.entregas.index', ['periodo' => $data['period']])
            ->with('status', __('Revista de :name registrada como entregada.', ['name' => $fieldUser->name]));
    }

    public function download(Request $request, RevistaDelivery $delivery): StreamedResponse
    {
        $this->authorizeDelivery($request->user(), $delivery);
        $file = $delivery->file;
        abort_unless($file && Storage::disk($file->disk)->exists($file->path), 404);

        return Storage::disk($file->disk)->download(
            $file->path,
            'revista_'.$delivery->period.'_'.$delivery->fieldUser->id.'.pdf',
            ['Content-Type' => 'application/pdf'],
        );
    }

    public function destroy(Request $request, RevistaDelivery $delivery): RedirectResponse
    {
        $this->authorizeDelivery($request->user(), $delivery);
        $period = $delivery->period;
        $this->deliveries->remove($delivery);

        return redirect()
            ->route('revista-armas.entregas.index', ['periodo' => $period])
            ->with('status', __('Entrega retirada.'));
    }

    private function authorizeDelivery(User $staff, RevistaDelivery $delivery): void
    {
        abort_unless($this->scopeService->canStaffManageFieldUser($staff, $delivery->fieldUser), 403);
    }
}
