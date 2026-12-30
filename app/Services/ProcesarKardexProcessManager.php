<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * ProcesarKardexProcessManager
 * Servicio dedicado a detectar, detener y confirmar la terminación real del
 * proceso en segundo plano `kardex:procesar-fondo {id}` antes de restaurar
 * saldos o limpiar tablas del período.
 */
class ProcesarKardexProcessManager
{
    /**
     * Busca los PIDs activos del comando `kardex:procesar-fondo {id}`.
     *
     * @return int[]
     */
    public function buscarPidsActivos(int $procesoId): array
    {
        if ($procesoId <= 0) {
            return [];
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $pattern = '*kardex:procesar-fondo ' . $procesoId . '*';
            $ps      = 'powershell -NoProfile -NonInteractive -Command '
                . '"Get-CimInstance Win32_Process '
                . '| Where-Object { $_.Name -like \'php*\' -and ($_.CommandLine -like \'' . $pattern . '\') } '
                . '| Select-Object -ExpandProperty ProcessId"';

            $output = [];
            $code   = 0;
            exec($ps . ' 2>&1', $output, $code);

            if ($code !== 0) {
                Log::warning('ProcesarKardexProcessManager: error al consultar PIDs en Windows', [
                    'proceso_id' => $procesoId,
                    'exit_code'  => $code,
                    'output'     => implode(' | ', $output),
                ]);
                return [];
            }

            return $this->parsearPids($output);
        }

        // Linux / Unix
        $cmd    = 'pgrep -f ' . escapeshellarg('kardex:procesar-fondo ' . $procesoId) . ' 2>&1';
        $output = [];
        $code   = 0;
        exec($cmd, $output, $code);

        // pgrep retorna 1 cuando no encuentra procesos (no es error)
        if ($code > 1) {
            Log::warning('ProcesarKardexProcessManager: error al consultar PIDs en Unix', [
                'proceso_id' => $procesoId,
                'exit_code'  => $code,
                'output'     => implode(' | ', $output),
            ]);
            return [];
        }

        return $this->parsearPids($output);
    }

    /**
     * Detiene los procesos asociados al histórico y confirma con reintentos
     * que realmente hayan terminado antes de autorizar cualquier limpieza de BD.
     *
     * @return array{detenido: bool, pids_encontrados: int[], pids_restantes: int[], detalle: string}
     */
    public function detenerYConfirmar(int $procesoId, int $maxReintentos = 5, int $esperaMs = 400): array
    {
        $pidsIniciales = $this->buscarPidsActivos($procesoId);

        if (empty($pidsIniciales)) {
            return [
                'detenido'         => true,
                'pids_encontrados' => [],
                'pids_restantes'   => [],
                'detalle'          => 'No se encontraron procesos activos en el sistema operativo para este histórico.',
            ];
        }

        $this->terminarPids($pidsIniciales, $procesoId);

        $restantes = $pidsIniciales;
        for ($i = 0; $i < $maxReintentos; $i++) {
            usleep(max(100, $esperaMs) * 1000);
            $restantes = $this->buscarPidsActivos($procesoId);
            if (empty($restantes)) {
                return [
                    'detenido'         => true,
                    'pids_encontrados' => $pidsIniciales,
                    'pids_restantes'   => [],
                    'detalle'          => 'Proceso(s) detenido(s) y confirmado(s): ' . implode(', ', $pidsIniciales),
                ];
            }

            // Reintentar terminación forzada sobre los PIDs que aún permanecen vivos
            $this->terminarPids($restantes, $procesoId);
        }

        Log::error('ProcesarKardexProcessManager: no se pudo confirmar la detención del proceso worker', [
            'proceso_id'     => $procesoId,
            'pids_restantes' => $restantes,
        ]);

        return [
            'detenido'         => false,
            'pids_encontrados' => $pidsIniciales,
            'pids_restantes'   => $restantes,
            'detalle'          => 'No se pudo confirmar la detención del proceso (PIDs aún activos: ' . implode(', ', $restantes) . ').',
        ];
    }

    /** Envía señal de terminación explícita por PID exacto (sin silenciar errores en log). */
    private function terminarPids(array $pids, int $procesoId): void
    {
        foreach ($pids as $pid) {
            $pidInt = (int) $pid;
            if ($pidInt <= 0 || $pidInt === getmypid()) {
                continue;
            }

            $output = [];
            $code   = 0;

            if (PHP_OS_FAMILY === 'Windows') {
                exec('taskkill /F /T /PID ' . $pidInt . ' 2>&1', $output, $code);
            } else {
                exec('kill -9 ' . $pidInt . ' 2>&1', $output, $code);
            }

            if ($code !== 0) {
                Log::warning('ProcesarKardexProcessManager: fallo al terminar PID', [
                    'proceso_id' => $procesoId,
                    'pid'        => $pidInt,
                    'exit_code'  => $code,
                    'output'     => implode(' | ', $output),
                ]);
            }
        }
    }

    /**
     * Filtra solo enteros positivos válidos y excluye el PID del propio request web.
     *
     * @param  string[] $lines
     * @return int[]
     */
    private function parsearPids(array $lines): array
    {
        $selfPid = getmypid();
        $pids    = [];

        foreach ($lines as $line) {
            $trim = trim((string) $line);
            if ($trim !== '' && ctype_digit($trim)) {
                $pid = (int) $trim;
                if ($pid > 0 && $pid !== $selfPid) {
                    $pids[] = $pid;
                }
            }
        }

        return array_values(array_unique($pids));
    }
}
