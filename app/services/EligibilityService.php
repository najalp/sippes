<?php
declare(strict_types=1);

namespace App\Services;

final class EligibilityService
{
    private array $config;

    public function __construct()
    {
        $this->config = require dirname(__DIR__) . '/config/config.php';
    }

    /**
     * @return array{total_skor: float, status_eligible: bool}
     */
    public function calculate(float $nilaiUjian, float $nilaiRaport, float $bobotUjian, float $bobotRaport): array
    {
        $payload = json_encode([
            'nilai_ujian' => $nilaiUjian,
            'nilai_raport' => $nilaiRaport,
            'bobot_ujian' => $bobotUjian,
            'bobot_raport' => $bobotRaport,
            'threshold' => $this->config['eligibility']['threshold'],
        ], JSON_UNESCAPED_UNICODE);

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $command = [$this->config['python']['bin'], $this->config['python']['script']];
        $process = proc_open($command, $descriptors, $pipes);
        if (!is_resource($process)) {
            throw new \RuntimeException('Gagal menjalankan Python calculation engine.');
        }

        fwrite($pipes[0], $payload);
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            throw new \RuntimeException('Python calculation gagal: ' . trim($stderr ?: $stdout));
        }

        $result = json_decode((string) $stdout, true);
        if (!is_array($result) || !isset($result['total_skor'], $result['status_eligible'])) {
            throw new \RuntimeException('Output Python tidak valid: ' . trim((string) $stdout));
        }
        if (isset($result['error'])) {
            throw new \RuntimeException((string) $result['error']);
        }

        return [
            'total_skor' => round((float) $result['total_skor'], 2),
            'status_eligible' => (bool) $result['status_eligible'],
        ];
    }
}
