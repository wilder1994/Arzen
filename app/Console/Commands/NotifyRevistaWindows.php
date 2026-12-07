<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Revista\RevistaAccessNotifier;
use Illuminate\Console\Command;

class NotifyRevistaWindows extends Command
{
    protected $signature = 'revista:notify-windows';

    protected $description = 'Avisa por correo al responsable y al usuario de campo cuando se habilita su ventana de revista.';

    public function handle(RevistaAccessNotifier $notifier): int
    {
        $sent = $notifier->notifyOpenWindows();
        $this->info(__('Correos enviados: :n', ['n' => $sent]));

        return self::SUCCESS;
    }
}
