<?php

namespace App\Traits\Console;

use App\Services\DropboxReportesSyncService;
use DateTime;
use RuntimeException;

/**
 * DescargarReporteHelpersTrait
 * Utilidades comunes para los comandos Artisan de descarga masiva de reportes
 * (catálogos de empresas/centros/procesos, resolución de opciones CLI, fechas y carpetas).
 */
trait DescargarReporteHelpersTrait
{
    /** Empresas predeterminadas (idénticas a meta). */
    public function getEmpresas(): array
    {
        return [
            'IACHEM0000010394' => 'Internacional',
            'IACHEM0000007086' => 'Comercial',
        ];
    }

    /** Procesos de Costo de Producción (CP). */
    public function getProcesosCP(): array
    {
        return [
            'AÑEJAMIENTO',
            'COMPACTADO',
            'EMBOLSADO',
            'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL',
            'PILADO',
            'REPROCESO',
        ];
    }

    /** Centros / sedes predeterminadas (idénticas a meta). */
    public function getCentros(): array
    {
        return [
            'TOD'              => 'TODOS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA',
        ];
    }

    /** Resuelve el mapa de empresas según la opción --empresa (acepta código, nombre o TOD/TODOS). */
    protected function dr_resolver_empresas(?string $empresaFilter): array
    {
        $allEmpresas = $this->getEmpresas();
        if (empty($empresaFilter)) {
            return $allEmpresas;
        }

        $filterClean = trim($empresaFilter);
        $empUpper    = strtoupper($filterClean);
        if ($empUpper === 'TOD' || $empUpper === 'TODOS') {
            return $allEmpresas;
        }

        foreach ($allEmpresas as $cod => $nom) {
            if (strcasecmp($cod, $filterClean) === 0 || strcasecmp($nom, $filterClean) === 0) {
                return [$cod => $nom];
            }
        }

        return [$filterClean => $filterClean];
    }

    /** Resuelve el mapa de centros según la opción --centro (acepta código, nombre o TOD/TODOS). */
    protected function dr_resolver_centros(?string $centroFilter, ?array $catalogo = null): array
    {
        $allCentros = $catalogo ?? $this->getCentros();
        if (empty($centroFilter)) {
            return $allCentros;
        }

        $filterClean = trim($centroFilter);
        $centroUpper = strtoupper($filterClean);
        if ($centroUpper === 'TOD' || $centroUpper === 'TODOS') {
            return $allCentros;
        }

        foreach ($allCentros as $cod => $nom) {
            if (strcasecmp($cod, $filterClean) === 0 || strcasecmp($nom, $filterClean) === 0) {
                return [$cod => $nom];
            }
        }

        return [$filterClean => $filterClean];
    }

    /** Parseo seguro de fecha aceptando DD-MM-YYYY, DD/MM/YYYY y YYYY-MM-DD. */
    protected function dr_parsear_fecha(string $input): string
    {
        $raw = trim($input);
        foreach (['d-m-Y', 'Y-m-d', 'd/m/Y', 'Y/m/d'] as $fmt) {
            $dt = DateTime::createFromFormat($fmt, $raw);
            if ($dt instanceof DateTime && $dt->format($fmt) === $raw) {
                return $dt->format('Y-m-d');
            }
        }

        $ts = strtotime($raw);
        if ($ts === false) {
            throw new RuntimeException("Formato de fecha inválido: '{$input}'. Use DD-MM-YYYY o YYYY-MM-DD.");
        }

        return date('Y-m-d', $ts);
    }

    /** Crea el directorio de salida si no existe y retorna la ruta normalizada. */
    protected function dr_asegurar_carpeta(?string $outputOption, string $defaultSubdir): string
    {
        $folder = !empty($outputOption)
            ? trim($outputOption)
            : storage_path('app/' . trim($defaultSubdir, '/\\') . '/' . date('Ymd'));

        if (!is_dir($folder) && !mkdir($folder, 0777, true) && !is_dir($folder)) {
            throw new RuntimeException("No se pudo crear la carpeta de salida: {$folder}");
        }

        return rtrim($folder, '/\\');
    }

    /** Nombre limpio de empresa para nombres de archivo. */
    protected function dr_nombre_empresa_archivo(string $codEmpr): string
    {
        if ($codEmpr === 'IACHEM0000010394') {
            return 'Internacional';
        }
        if ($codEmpr === 'IACHEM0000007086') {
            return 'Comercial';
        }

        return (string) preg_replace('/[^A-Za-z0-9_\-]/', '_', $codEmpr);
    }

    /** Sanitiza un segmento de texto para usarlo en el nombre de archivo. */
    protected function dr_limpiar_segmento_archivo(string $texto): string
    {
        return (string) preg_replace('/[^A-Za-z0-9_\-]/', '_', $texto);
    }

    /** Nombres de meses en español (1..12). */
    protected function dr_meses_es(): array
    {
        return [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];
    }

    /** Nombres de meses en mayúsculas (1..12, igual que meta). */
    protected function dr_meses_mayus(): array
    {
        return [
            1 => 'ENERO', 2 => 'FEBRERO', 3 => 'MARZO', 4 => 'ABRIL',
            5 => 'MAYO', 6 => 'JUNIO', 7 => 'JULIO', 8 => 'AGOSTO',
            9 => 'SETIEMBRE', 10 => 'OCTUBRE', 11 => 'NOVIEMBRE', 12 => 'DICIEMBRE',
        ];
    }

    /**
     * Sincroniza los archivos .xls generados hacia la carpeta de Dropbox en 10.1.0.201
     * bajo <base_path>\<subcarpeta>\<YYYYMMDD>, reemplazando los archivos existentes.
     */
    protected function dr_sincronizar_dropbox(array $archivosGenerados, string $subcarpeta, ?string $fechaCarpeta = null): array
    {
        $noSync = $this->hasOption('no-sync') && (bool) $this->option('no-sync');
        if ($noSync) {
            $this->warn(' Sincronización Dropbox omitida (--no-sync).');
            return ['habilitado' => false, 'destino' => '', 'copiados' => 0, 'reemplazados' => 0, 'errores' => 0, 'mensajes_error' => []];
        }

        $dropboxDirOverride = $this->hasOption('dropbox-dir') ? $this->option('dropbox-dir') : null;
        $fecha              = $fechaCarpeta ?: date('Ymd');

        if (empty($archivosGenerados)) {
            $this->line(' Sincronización Dropbox: sin archivos nuevos que copiar.');
            return ['habilitado' => true, 'destino' => '', 'copiados' => 0, 'reemplazados' => 0, 'errores' => 0, 'mensajes_error' => []];
        }

        $this->line('');
        $this->info('--------------------------------------------------------------------------');
        $this->info(' SINCRONIZANDO ARCHIVOS HACIA DROPBOX (SERVIDOR 10.1.0.201)...');

        $service = app(DropboxReportesSyncService::class);
        $res     = $service->sincronizar(
            $archivosGenerados,
            $subcarpeta,
            $fecha,
            is_string($dropboxDirOverride) && trim($dropboxDirOverride) !== '' ? trim($dropboxDirOverride) : null
        );

        if (!$res['habilitado'] && empty($dropboxDirOverride)) {
            $this->warn(' Sincronización Dropbox deshabilitada por configuración (REPORTES_DROPBOX_ENABLED=false).');
            return $res;
        }

        $this->info(' Destino Dropbox   : ' . ($res['destino'] ?: '(no configurado)'));
        $this->info(' Archivos copiados : ' . $res['copiados'] . ' (reemplazados: ' . $res['reemplazados'] . ')');
        $this->info(' Errores sync      : ' . $res['errores']);

        foreach ($res['mensajes_error'] as $msg) {
            $this->error('   [X] ' . $msg);
        }

        $this->info('--------------------------------------------------------------------------');

        return $res;
    }
}
