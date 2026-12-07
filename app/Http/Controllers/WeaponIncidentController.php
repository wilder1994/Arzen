<?php

namespace App\Http\Controllers;

use App\Models\IncidentModality;
use App\Models\IncidentType;
use App\Models\Weapon;
use App\Models\WeaponIncident;
use App\Models\WeaponIncidentUpdate;
use App\Services\WeaponIncidentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WeaponIncidentController extends Controller
{
    /** Max attachment size in kilobytes (50 MB). */
    private const ATTACHMENT_MAX_KB = 51200;

    private const ATTACHMENT_RULES = ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp', 'max:'.self::ATTACHMENT_MAX_KB];

    public function __construct(private readonly WeaponIncidentService $service)
    {
    }

    public function store(Request $request)
    {
        $this->authorize('create', WeaponIncident::class);

        $data = $request->validate([
            'weapon_id' => ['required', 'exists:weapons,id'],
            'incident_type_id' => [
                'required',
                Rule::exists('incident_types', 'id')->where(fn ($query) => $query->where('is_reportable', true)->where('is_active', true)),
            ],
            'incident_modality_id' => ['nullable', 'exists:incident_modalities,id'],
            'status' => ['nullable', Rule::in(array_keys(WeaponIncident::initialStatusOptions()))],
            'note' => ['required', 'string', 'max:5000'],
            'event_at' => ['required', 'date'],
            'attachment' => self::ATTACHMENT_RULES,
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => self::ATTACHMENT_RULES,
            'redirect_to' => ['nullable', 'string', 'max:2000'],
            'return' => ['nullable', 'string', 'max:2000'],
        ]);

        $weapon = Weapon::query()->findOrFail($data['weapon_id']);
        $type = IncidentType::query()->findOrFail($data['incident_type_id']);

        if ($type->requires_modality && empty($data['incident_modality_id'])) {
            return back()->withErrors(['incident_modality_id' => 'Seleccione la modalidad de la novedad.'])->withInput();
        }

        if (! empty($data['incident_modality_id'])) {
            $modalityBelongs = IncidentModality::query()
                ->where('incident_type_id', $type->id)
                ->whereKey($data['incident_modality_id'])
                ->exists();

            if (! $modalityBelongs) {
                return back()->withErrors(['incident_modality_id' => 'La modalidad no pertenece al tipo seleccionado.'])->withInput();
            }

            $modalityIsActive = IncidentModality::query()
                ->whereKey($data['incident_modality_id'])
                ->where('is_active', true)
                ->exists();

            if (! $modalityIsActive) {
                return back()->withErrors(['incident_modality_id' => 'La modalidad no está disponible para nuevos reportes.'])->withInput();
            }
        }

        $files = $this->collectUploadedFiles($request);
        if ($type->requires_attachment && $files === []) {
            return back()->withErrors(['attachment' => 'Este tipo de novedad requiere soporte documental.'])->withInput();
        }

        if (empty($data['status'])) {
            $data['status'] = $type->default_status ?: WeaponIncident::STATUS_OPEN;
        }

        $data['attachments'] = $files;

        try {
            $incident = $this->service->create($weapon, $data, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['incident_type_id' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->to($this->safeRedirect($request))
            ->with('status', 'Novedad registrada para el arma '.($incident->weapon->internal_code ?? $incident->weapon->serial_number).'.');
    }

    public function storeUpdate(Request $request, WeaponIncident $weaponIncident)
    {
        $this->authorize('update', $weaponIncident);

        $data = $request->validate([
            'event_type' => ['required', Rule::in(array_keys(WeaponIncidentUpdate::manualEventTypeOptions()))],
            'status' => ['nullable', Rule::in(array_keys(WeaponIncident::initialStatusOptions()))],
            'note' => ['nullable', 'string', 'max:5000'],
            'happened_at' => ['required', 'date'],
            'attachment' => self::ATTACHMENT_RULES,
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => self::ATTACHMENT_RULES,
            'redirect_to' => ['nullable', 'string', 'max:2000'],
            'return' => ['nullable', 'string', 'max:2000'],
            'focus_incident_id' => ['nullable', 'integer'],
        ]);

        $files = $this->collectUploadedFiles($request);
        $data['attachments'] = $files;
        if ($files !== []) {
            $data['attachment'] = array_shift($files);
            $data['extra_attachments'] = $files;
        }

        try {
            $this->service->addUpdate($weaponIncident, $data, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['incident_update' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->to($this->safeRedirect($request))
            ->with('status', 'Seguimiento registrado para la novedad.');
    }

    public function close(Request $request, WeaponIncident $weaponIncident)
    {
        $this->authorize('close', $weaponIncident);

        $data = $request->validate([
            'status' => ['required', Rule::in([WeaponIncident::STATUS_RESOLVED, WeaponIncident::STATUS_CANCELLED])],
            'closure_outcome' => ['nullable', 'string', 'max:100'],
            'resolution_note' => ['nullable', 'string', 'max:5000'],
            'attachment' => self::ATTACHMENT_RULES,
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => self::ATTACHMENT_RULES,
            'redirect_to' => ['nullable', 'string', 'max:2000'],
            'return' => ['nullable', 'string', 'max:2000'],
            'focus_incident_id' => ['nullable', 'integer'],
        ]);

        if ($data['status'] === WeaponIncident::STATUS_RESOLVED && empty($data['closure_outcome'])) {
            return back()->withErrors(['closure_outcome' => 'Seleccione el resultado del cierre para definir el impacto operativo.'])->withInput();
        }

        $type = $weaponIncident->type;
        if ($type?->requires_resolution_note && trim((string) ($data['resolution_note'] ?? '')) === '') {
            return back()->withErrors(['resolution_note' => 'Esta novedad exige una nota de cierre para conservar la trazabilidad.'])->withInput();
        }

        $data['attachments'] = $this->collectUploadedFiles($request);

        try {
            $this->service->close($weaponIncident, $data, $request->user());
        } catch (InvalidArgumentException $e) {
            $field = str_contains(mb_strtolower($e->getMessage()), 'resultado') ? 'closure_outcome' : 'resolution_note';

            return back()->withErrors([$field => $e->getMessage()])->withInput();
        }

        return redirect()
            ->to($this->safeRedirect($request))
            ->with('status', 'Novedad actualizada.');
    }

    public function reopen(Request $request, WeaponIncident $weaponIncident)
    {
        $this->authorize('update', $weaponIncident);

        $data = $request->validate([
            'status' => ['nullable', Rule::in([WeaponIncident::STATUS_OPEN, WeaponIncident::STATUS_IN_PROGRESS])],
            'message' => ['nullable', 'string', 'max:5000'],
            'follow_up_at' => ['nullable', 'date'],
            'redirect_to' => ['nullable', 'string', 'max:2000'],
            'return' => ['nullable', 'string', 'max:2000'],
            'focus_incident_id' => ['nullable', 'integer'],
        ]);

        try {
            $this->service->reopen($weaponIncident, $data, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->to($this->safeRedirect($request))
            ->with('status', 'Novedad reabierta para seguimiento.');
    }

    public function downloadAttachment(WeaponIncident $weaponIncident)
    {
        $this->authorize('downloadAttachment', $weaponIncident);

        return $this->streamFile($weaponIncident->attachmentFile, false);
    }

    public function previewAttachment(WeaponIncident $weaponIncident)
    {
        $this->authorize('downloadAttachment', $weaponIncident);

        return $this->streamFile($weaponIncident->attachmentFile, true);
    }

    public function downloadUpdateAttachment(WeaponIncident $weaponIncident, WeaponIncidentUpdate $weaponIncidentUpdate)
    {
        $this->authorize('downloadUpdateAttachment', $weaponIncident);

        if ($weaponIncidentUpdate->weapon_incident_id !== $weaponIncident->id) {
            abort(404);
        }

        return $this->streamFile($weaponIncidentUpdate->attachmentFile, false);
    }

    public function previewUpdateAttachment(WeaponIncident $weaponIncident, WeaponIncidentUpdate $weaponIncidentUpdate)
    {
        $this->authorize('downloadUpdateAttachment', $weaponIncident);

        if ($weaponIncidentUpdate->weapon_incident_id !== $weaponIncident->id) {
            abort(404);
        }

        return $this->streamFile($weaponIncidentUpdate->attachmentFile, true);
    }

    /**
     * @return list<\Illuminate\Http\UploadedFile>
     */
    private function collectUploadedFiles(Request $request): array
    {
        $files = [];

        if ($request->file('attachment')) {
            $files[] = $request->file('attachment');
        }

        foreach ((array) $request->file('attachments', []) as $file) {
            if ($file) {
                $files[] = $file;
            }
        }

        return $files;
    }

    private function streamFile($file, bool $inline): StreamedResponse
    {
        if (! $file || ! Storage::disk($file->disk)->exists($file->path)) {
            abort(404);
        }

        $mime = (string) ($file->mime_type ?: 'application/octet-stream');
        $inlineAllowed = $inline && (
            $mime === 'application/pdf'
            || str_starts_with($mime, 'image/')
        );

        $disposition = $inlineAllowed ? 'inline' : 'attachment';

        return Storage::disk($file->disk)->response(
            $file->path,
            $file->original_name,
            [
                'Content-Type' => $mime,
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => $inlineAllowed
                    ? "default-src 'none'; img-src 'self'; style-src 'none'; object-src 'self'; frame-ancestors 'self'; sandbox"
                    : "default-src 'none'",
                'Cache-Control' => 'private, no-store, max-age=0',
            ],
            $disposition,
        );
    }

    private function safeRedirect(Request $request): string
    {
        $fallback = route('reports.weapon-incidents.index');
        $raw = $request->input('return') ?? $request->input('redirect_to');

        if (! is_string($raw) || $raw === '') {
            return $fallback;
        }

        $path = $raw;
        $query = '';

        if (str_contains($raw, '://')) {
            $parts = parse_url($raw);
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if (($parts['host'] ?? null) !== $appHost) {
                return $fallback;
            }
            $path = (string) ($parts['path'] ?? '');
            $query = isset($parts['query']) && is_string($parts['query']) && $parts['query'] !== ''
                ? '?'.$parts['query']
                : '';
        } elseif (! str_starts_with($raw, '/') || str_starts_with($raw, '//') || str_contains($raw, '\\')) {
            return $fallback;
        } else {
            $parts = parse_url($raw);
            $path = (string) ($parts['path'] ?? '');
            $query = isset($parts['query']) && is_string($parts['query']) && $parts['query'] !== ''
                ? '?'.$parts['query']
                : '';
        }

        foreach (['/reports/weapon-incidents', '/reports', '/weapons'] as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return $path.$query;
            }
        }

        return $fallback;
    }
}
