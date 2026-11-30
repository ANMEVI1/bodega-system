<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class LocalSpeechService
{
    /**
     * Transcribe a 16kHz mono PCM WAV file using Windows built-in Spanish SAPI recognition
     * boosted with active catalog vocabulary so Brave and Firefox work completely offline.
     *
     * @return array{text: string, confidence: float, engine: string, error?: string}
     */
    public function transcribeWavBytes(string $wavBytes): array
    {
        if (strlen($wavBytes) < 44 || substr($wavBytes, 0, 4) !== 'RIFF' || substr($wavBytes, 8, 4) !== 'WAVE') {
            return [
                'text' => '',
                'confidence' => 0.0,
                'engine' => 'windows-sapi',
                'error' => 'Formato de audio inválido (se esperaba WAV PCM).',
            ];
        }

        if (PHP_OS_FAMILY !== 'Windows') {
            return [
                'text' => '',
                'confidence' => 0.0,
                'engine' => 'unsupported-os',
                'error' => 'El motor de voz local del servidor requiere Windows Speech (SAPI).',
            ];
        }

        $scriptPath = base_path('scripts'.DIRECTORY_SEPARATOR.'stt-windows.ps1');
        if (! is_file($scriptPath)) {
            return [
                'text' => '',
                'confidence' => 0.0,
                'engine' => 'windows-sapi',
                'error' => 'Falta el script local de reconocimiento de voz.',
            ];
        }

        $id = (string) Str::uuid();
        $tmpDir = storage_path('app'.DIRECTORY_SEPARATOR.'stt-tmp');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }
        $audioPath = $tmpDir.DIRECTORY_SEPARATOR."pos-stt-{$id}.wav";
        $vocabPath = $tmpDir.DIRECTORY_SEPARATOR."pos-vocab-{$id}.json";
        $outPath = $tmpDir.DIRECTORY_SEPARATOR."pos-out-{$id}.json";

        try {
            file_put_contents($audioPath, $wavBytes);
            file_put_contents($vocabPath, json_encode([
                'terms' => $this->catalogTerms(),
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            $psExe = rtrim((string) (getenv('SystemRoot') ?: 'C:\\Windows'), '\\/').'\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';
            if (! is_file($psExe)) {
                $psExe = 'powershell';
            }

            $process = new Process([
                $psExe,
                '-Sta',
                '-NoProfile',
                '-NonInteractive',
                '-ExecutionPolicy',
                'Bypass',
                '-File',
                $scriptPath,
                '-AudioPath',
                $audioPath,
                '-VocabPath',
                $vocabPath,
                '-OutPath',
                $outPath,
            ]);
            $process->setTimeout(15);
            $process->run();

            if (! is_file($outPath)) {
                return [
                    'text' => '',
                    'confidence' => 0.0,
                    'engine' => 'windows-sapi',
                    'error' => trim($process->getErrorOutput()) ?: 'No se pudo procesar el audio en el servidor.',
                ];
            }

            $decoded = json_decode((string) file_get_contents($outPath), true);
            if (! is_array($decoded)) {
                return [
                    'text' => '',
                    'confidence' => 0.0,
                    'engine' => 'windows-sapi',
                    'error' => 'Respuesta inválida del motor local de voz.',
                ];
            }

            $text = trim((string) ($decoded['text'] ?? ''));
            $confidence = (float) ($decoded['confidence'] ?? 0.0);
            $err = trim((string) ($decoded['error'] ?? ''));

            $payload = [
                'text' => $text,
                'confidence' => $confidence,
                'engine' => 'windows-sapi',
            ];

            if ($err !== '') {
                $payload['error'] = $err;
            }

            return $payload;
        } finally {
            @unlink($audioPath);
            @unlink($vocabPath);
            @unlink($outPath);
        }
    }

    /**
     * @return array<int, string>
     */
    private function catalogTerms(): array
    {
        $products = Product::query()
            ->where('active', true)
            ->orderBy('name')
            ->limit(150)
            ->get(['name', 'category', 'unit']);

        $terms = [];

        foreach ($products as $product) {
            $name = trim((string) $product->name);
            if ($name !== '') {
                $terms[] = mb_strtolower($name, 'UTF-8');
                // Strip parenthetical / measurement tokens so spoken shorter forms match cleanly
                $words = preg_split('/[\s\-\/]+/u', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                foreach ($words as $word) {
                    if (mb_strlen($word, 'UTF-8') >= 3 && preg_match('/^\d/', $word) !== 1) {
                        $terms[] = mb_strtolower($word, 'UTF-8');
                    }
                }
            }

            $unit = trim((string) $product->unit);
            if ($unit !== '') {
                $terms[] = mb_strtolower($unit, 'UTF-8');
            }
        }

        return array_values(array_unique($terms));
    }
}
