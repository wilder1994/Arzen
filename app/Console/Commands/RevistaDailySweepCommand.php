<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Revista\RevistaDailySweep;
use Illuminate\Console\Command;

class RevistaDailySweepCommand extends Command
{
    protected $signature = 'revista:sweep';

    protected $description = 'Avisos de ventana, avisos de fotos pendientes por aceptar y limpieza de fotos al iniciar el periodo.';

    public function handle(RevistaDailySweep $sweep): int
    {
        $result = $sweep->run();
        $this->info(__('Ventanas: :w · Avisos pendientes: :p · Fotos limpiadas: :c', [
            'w' => $result['windows'], 'p' => $result['pending'], 'c' => $result['cleaned'],
        ]));

        return self::SUCCESS;
    }
}