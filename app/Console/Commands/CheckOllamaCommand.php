<?php

namespace App\Console\Commands;

use App\Services\PosAiService;
use Illuminate\Console\Command;

class CheckOllamaCommand extends Command
{
    protected $signature = 'ollama:check {--warm : Pre-carga el modelo configurado en memoria}';

    protected $description = 'Verifica la conectividad con Ollama local y la disponibilidad del modelo POS configurado.';

    public function handle(PosAiService $ai): int
    {
        $status = $ai->healthCheck(warm: (bool) $this->option('warm'));

        $this->line('Endpoint : '.$status['baseUrl']);
        $this->line('Modelo   : '.$status['model']);
        $this->line('Latencia : '.$status['latencyMs'].' ms');

        if (! $status['ok']) {
            $this->error($status['message']);
            if ($status['installedModels'] !== []) {
                $this->line('Modelos instalados: '.implode(', ', $status['installedModels']));
            }

            return self::FAILURE;
        }

        $this->info($status['message']);
        if ($status['installedModels'] !== []) {
            $this->line('Modelos disponibles: '.implode(', ', $status['installedModels']));
        }

        return self::SUCCESS;
    }
}
