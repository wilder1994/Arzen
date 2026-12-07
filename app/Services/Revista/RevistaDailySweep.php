<?php

declare(strict_types=1);

namespace App\Services\Revista;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mantenimiento diario de Revista armas: avisos de ventana, aviso de fotos pendientes y limpieza
 * de fotos de campo al iniciar un nuevo periodo. Sin cron se dispara una vez al día desde el listado.
 */
final class RevistaDailySweep
{
    public function __construct(
        private readonly RevistaAccessNotifier $windows,
        private readonly RevistaPendingAcceptanceNotifier $pending,
        private readonly RevistaStagingCleanupService $cleanup,
    ) {
    }

    /**
     * @return array{windows: int, pending: int, cleaned: int}
     */
    public function run(): array
    {
        $result = ['windows' => 0, 'pending' => 0, 'cleaned' => 0];

        foreach ([
            'windows' => fn (): int => $this->windows->notifyOpenWindows(),
            'pending' => fn (): int => $this->pending->notifyDaily(),
            'cleaned' => fn (): int => $this->cleanup->clearStale(),
        ] as $key => $task) {
            try {
                $result[$key] = $task();
            } catch (Throwable $exception) {
                Log::warning('Revista: falló una tarea de la revisión diaria.', ['task' => $key, 'error' => $exception->getMessage()]);
            }
        }

        return $result;
    }

    public function runOncePerDay(): void
    {
        if (Cache::add('revista:daily-sweep:'.now()->toDateString(), true, now()->endOfDay())) {
            $this->run();
        }
    }
}