<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * DropboxReportesSyncService
 * Sincroniza los reportes .xls generados por los comandos Descargar* hacia
 * la carpeta compartida de Dropbox en el servidor 10.1.0.201:
 *   <base_path>\<subcarpeta>\<YYYYMMDD>\<archivo>.xls
 *
 * Características:
 * - Soporta rutas UNC de red Windows (\\10.1.0.201\...) y rutas locales.
 * - Soporta autenticación SMB temporal opcional vía `net use` si se configuran
 *   REPORTES_DROPBOX_USER y REPORTES_DROPBOX_PASSWORD en .env.
 * - Copia segura (archivo temporal .tmp -> reemplazo final) para evitar que
 *   Dropbox sincronice archivos incompletos mientras se transfieren por red.
 * - Reemplaza automáticamente archivos existentes con el mismo nombre.
 */
class DropboxReportesSyncService
{
    /**
     * Sincroniza la lista de archivos locales hacia <basePath>\<subcarpeta>\<fechaCarpeta>.
     *
     * @param  string[]    $archivosOrigen Rutas absolutas de los archivos .xls generados
     * @param  string      $subcarpeta     Nombre de subcarpeta (ej. reportes_kardex)
     * @param  string      $fechaCarpeta   Subcarpeta de fecha en formato YYYYMMDD
     * @param  string|null $basePathOverride Sobrescribe la ruta base configurada en config/.env
     * @return array{
     *     habilitado: bool,
     *     destino: string,
     *     copiados: int,
     *     reemplazados: int,
     *     errores: int,
     *     mensajes_error: string[]
     * }
     */
    public function sincronizar(
        array $archivosOrigen,
        string $subcarpeta,
        string $fechaCarpeta,
        ?string $basePathOverride = null
    ): array {
        $habilitado = $this->obtenerBoolConfig('reportes_costos.dropbox_enabled', 'REPORTES_DROPBOX_ENABLED', true);
        $baseConfig = $this->obtenerStringConfig('reportes_costos.dropbox_base_path', 'REPORTES_DROPBOX_BASE_PATH', '\\\\10.1.0.201\\costos-produccion');
        $basePath   = trim((string) ($basePathOverride ?: $baseConfig));

        $resultado = [
            'habilitado'     => $habilitado,
            'destino'        => '',
            'copiados'       => 0,
            'reemplazados'   => 0,
            'errores'        => 0,
            'mensajes_error' => [],
        ];

        if (!$habilitado && empty($basePathOverride)) {
            return $resultado;
        }

        if ($basePath === '') {
            $resultado['errores']          = 1;
            $resultado['mensajes_error'][] = 'REPORTES_DROPBOX_BASE_PATH no está configurado en .env.';
            return $resultado;
        }

        $sep         = DIRECTORY_SEPARATOR;
        $baseNorm    = rtrim($basePath, '/\\');
        $subClean    = trim($subcarpeta, '/\\');
        $fechaClean  = trim($fechaCarpeta, '/\\');
        $carpetaDest = $baseNorm . $sep . $subClean . $sep . $fechaClean;

        $resultado['destino'] = $carpetaDest;

        if (empty($archivosOrigen)) {
            return $resultado;
        }

        $conectadoSmb = false;
        $shareRoot    = '';

        try {
            [$conectadoSmb, $shareRoot] = $this->conectarRecursoSmbSiAplica($baseNorm);

            if (!is_dir($baseNorm)) {
                throw new RuntimeException(
                    "No se puede acceder a la ruta base '{$baseNorm}'. Verifique que la carpeta esté compartida en 10.1.0.201 y que el equipo tenga permisos/conectividad SMB."
                );
            }

            if (!is_dir($carpetaDest) && !@mkdir($carpetaDest, 0777, true) && !is_dir($carpetaDest)) {
                throw new RuntimeException("No se pudo crear la carpeta destino: {$carpetaDest}");
            }

            foreach ($archivosOrigen as $origen) {
                if (!is_file($origen)) {
                    $resultado['errores']++;
                    $resultado['mensajes_error'][] = "Archivo origen no encontrado: {$origen}";
                    continue;
                }

                $nombreArchivo = basename($origen);
                $destinoFinal  = $carpetaDest . $sep . $nombreArchivo;
                $yaExistia     = is_file($destinoFinal);

                try {
                    $this->copiarConReemplazoSeguro($origen, $destinoFinal);
                    $resultado['copiados']++;
                    if ($yaExistia) {
                        $resultado['reemplazados']++;
                    }
                } catch (Throwable $e) {
                    $resultado['errores']++;
                    $resultado['mensajes_error'][] = "Error copiando {$nombreArchivo}: " . $e->getMessage();
                    Log::error("DropboxReportesSyncService: error copiando {$nombreArchivo} hacia {$destinoFinal}", [
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        } catch (Throwable $e) {
            $resultado['errores']++;
            $resultado['mensajes_error'][] = $e->getMessage();
            Log::error('DropboxReportesSyncService: fallo general de sincronización', [
                'destino' => $carpetaDest,
                'error'   => $e->getMessage(),
            ]);
        } finally {
            if ($conectadoSmb && $shareRoot !== '') {
                $this->desconectarRecursoSmb($shareRoot);
            }
        }

        return $resultado;
    }

    /**
     * Copia de forma segura usando un archivo temporal y luego reemplazando el destino final,
     * garantizando que Dropbox no sincronice archivos incompletos.
     */
    private function copiarConReemplazoSeguro(string $origen, string $destinoFinal): void
    {
        $tmpPath = $destinoFinal . '.tmp_' . getmypid() . '_' . uniqid('', true);

        if (!@copy($origen, $tmpPath)) {
            throw new RuntimeException("Fallo copy() temporal hacia {$tmpPath}");
        }

        $tamOrigen = filesize($origen);
        $tamTmp    = filesize($tmpPath);
        if ($tamOrigen !== false && $tamTmp !== false && $tamOrigen !== $tamTmp) {
            @unlink($tmpPath);
            throw new RuntimeException("Tamaño inconsistente al copiar ({$tamTmp} bytes vs {$tamOrigen} bytes).");
        }

        // En Windows, rename() falla si el destino existe; eliminar previo y renombrar.
        if (is_file($destinoFinal) && !@unlink($destinoFinal)) {
            // Respaldo: sobrescritura directa si el archivo está temporalmente bloqueado para unlink
            if (!@copy($tmpPath, $destinoFinal)) {
                @unlink($tmpPath);
                throw new RuntimeException("No se pudo reemplazar el archivo existente: {$destinoFinal}");
            }
            @unlink($tmpPath);
            return;
        }

        if (!@rename($tmpPath, $destinoFinal)) {
            if (!@copy($tmpPath, $destinoFinal)) {
                @unlink($tmpPath);
                throw new RuntimeException("No se pudo mover el archivo temporal hacia {$destinoFinal}");
            }
            @unlink($tmpPath);
        }
    }

    /**
     * En Windows, si la ruta es UNC (\\servidor\recurso\...) y hay credenciales configuradas
     * en .env (REPORTES_DROPBOX_USER / REPORTES_DROPBOX_PASSWORD), abre conexión SMB temporal.
     *
     * @return array{0: bool, 1: string} [seConectoAqui, shareRoot]
     */
    private function conectarRecursoSmbSiAplica(string $basePath): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [false, ''];
        }

        if (!str_starts_with($basePath, '\\\\')) {
            return [false, ''];
        }

        $user = trim($this->obtenerStringConfig('reportes_costos.dropbox_user', 'REPORTES_DROPBOX_USER', ''));
        $pass = $this->obtenerStringConfig('reportes_costos.dropbox_password', 'REPORTES_DROPBOX_PASSWORD', '');
        if ($user === '' || $pass === '') {
            return [false, ''];
        }

        $shareRoot = trim($this->obtenerStringConfig('reportes_costos.dropbox_share_root', 'REPORTES_DROPBOX_SHARE_ROOT', ''));
        if ($shareRoot === '') {
            // Extraer \\servidor\recurso desde \\servidor\recurso\sub\ruta
            if (preg_match('/^(\\\\\\\\[^\\\\]+\\\\[^\\\\]+)/', $basePath, $m)) {
                $shareRoot = $m[1];
            }
        }

        if ($shareRoot === '') {
            return [false, ''];
        }

        // Si ya es accesible con la sesión actual, no reabrir `net use`
        if (is_dir($basePath)) {
            return [false, ''];
        }

        $cmd = sprintf(
            'net use %s %s /user:%s /persistent:no 2>&1',
            escapeshellarg($shareRoot),
            escapeshellarg($pass),
            escapeshellarg($user)
        );

        $output = [];
        $code   = 0;
        exec($cmd, $output, $code);

        if ($code !== 0) {
            $detalle = trim(implode(' | ', $output));
            throw new RuntimeException("No se pudo autenticar contra el recurso compartido {$shareRoot}: {$detalle}");
        }

        return [true, $shareRoot];
    }

    /** Cierra la sesión SMB temporal abierta por este proceso. */
    private function desconectarRecursoSmb(string $shareRoot): void
    {
        if (PHP_OS_FAMILY !== 'Windows' || $shareRoot === '') {
            return;
        }

        $cmd = sprintf('net use %s /delete /y 2>&1', escapeshellarg($shareRoot));
        @exec($cmd);
    }

    /** Lee configuración con respaldo directo a env() (compatible con repos donde /config está en .gitignore). */
    private function obtenerStringConfig(string $configKey, string $envKey, string $default = ''): string
    {
        $val = config($configKey);
        if ($val !== null) {
            return (string) $val;
        }

        $envVal = env($envKey);
        return $envVal !== null ? (string) $envVal : $default;
    }

    private function obtenerBoolConfig(string $configKey, string $envKey, bool $default = true): bool
    {
        $val = config($configKey);
        if ($val !== null) {
            return (bool) $val;
        }

        $envVal = env($envKey);
        if ($envVal === null) {
            return $default;
        }

        return filter_var($envVal, FILTER_VALIDATE_BOOLEAN);
    }
}
