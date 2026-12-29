<?php

namespace App\Console\Commands;

use App\Support\ExcelSpreadsheetXmlWriter;
use App\Traits\Console\DescargarReporteHelpersTrait;
use App\Traits\ResumenCostoTraits;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * DescargarReporteEcuacionCostoCommand
 * Descarga masiva en Excel (.xls) de los reportes de Ecuación Costo Venta por empresa y centro.
 * Migrado desde meta/app/Console/Commands/DescargarReporteEcuacionCostoCommand.php.
 */
class DescargarReporteEcuacionCostoCommand extends Command
{
    use ResumenCostoTraits;
    use DescargarReporteHelpersTrait;

    protected $signature = 'kardex:descargar-reporte-ecuacion-costo
                            {--desde= : Fecha inicio DD-MM-YYYY o YYYY-MM-DD (opcional, default 01-01-año actual)}
                            {--hasta= : Fecha fin DD-MM-YYYY o YYYY-MM-DD (opcional, default 31-08-año actual)}
                            {--empresa= : Código o nombre de empresa (opcional, por defecto procesa Internacional y Comercial)}
                            {--centro= : Centro específico a filtrar (opcional)}
                            {--output= : Carpeta de destino personalizada donde guardar los archivos .xls}
                            {--dropbox-dir= : Ruta base destino Dropbox/UNC (sobrescribe REPORTES_DROPBOX_BASE_PATH)}
                            {--no-sync : Omite la copia automática hacia la carpeta de Dropbox en 10.1.0.201}';

    protected $description = 'Descarga masiva de reportes de Ecuación Costo Venta en Excel por Centro';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        set_time_limit(0);
        DB::connection('sqlsrv')->disableQueryLog();

        $fechaIniInput = $this->option('desde') ?: '01-01-' . date('Y');
        $fechaFinInput = $this->option('hasta') ?: '31-08-' . date('Y');
        $empresaFilter = $this->option('empresa');
        $centroFilter  = $this->option('centro');
        $outputOption  = $this->option('output');

        try {
            $fIni         = $this->dr_parsear_fecha($fechaIniInput);
            $fFin         = $this->dr_parsear_fecha($fechaFinInput);
            $outputFolder = $this->dr_asegurar_carpeta($outputOption, 'reportes_ecuacion_costo_venta');
        } catch (Throwable $e) {
            $this->error('Error en parámetros iniciales: ' . $e->getMessage());
            return self::FAILURE;
        }

        $empresas = $this->dr_resolver_empresas($empresaFilter);
        $centros  = $this->dr_resolver_centros($centroFilter);

        $totalCombinaciones = count($empresas) * count($centros);
        $totalProcesados    = 0;
        $totalExitosos      = 0;
        $totalOmitidos      = 0;
        $totalErrores       = 0;
        $fechaCarpeta       = date('Ymd');
        $archivosGenerados  = [];

        $this->info('==========================================================================');
        $this->info(' INICIANDO DESCARGA MASIVA DE ECUACIÓN COSTO VENTA (EXCEL)');
        $this->info(' Opción      : gestion-resumen-costo (Ecuación Costo Venta)');
        $this->info(' Empresas    : ' . implode(', ', array_values($empresas)));
        $this->info(" Rango Fecha : {$fechaIniInput} al {$fechaFinInput}");
        $this->info(" Total Combi : {$totalCombinaciones} (Empresas: " . count($empresas) . ' x Centros: ' . count($centros) . ')');
        $this->info(" Carpeta Out : {$outputFolder}");
        $this->info('==========================================================================');

        foreach ($empresas as $codEmpr => $nomEmpresa) {
            foreach ($centros as $codCentro => $nomCentro) {
                $totalProcesados++;
                $porcentaje = $totalCombinaciones > 0 ? round(($totalProcesados / $totalCombinaciones) * 100) : 100;
                $this->line('');
                $this->info('--------------------------------------------------------------------------');
                $this->info("[{$totalProcesados}/{$totalCombinaciones}] ({$porcentaje}%) | Empresa: <comment>{$nomEmpresa}</comment> | Centro: <comment>{$nomCentro}</comment>");
                $this->line('   -> [1/2] Consultando base de datos y calculando Ecuación Costo Venta...');
                $startTime = microtime(true);

                try {
                    $codCentroParam = ($codCentro === 'TOD') ? '' : $codCentro;
                    $data           = $this->rc_obtener_ecuacion_costo_venta($fIni, $fFin, $codEmpr, $codCentroParam);

                    if (!$this->tieneMovimientosEcuacion($data)) {
                        $totalOmitidos++;
                        $duration = round(microtime(true) - $startTime, 2);
                        $this->warn("   -> Sin movimientos para [{$nomCentro}]. Omitiendo generación. ({$duration}s)");
                        continue;
                    }

                    $nomCentroClean  = $this->dr_limpiar_segmento_archivo($nomCentro);
                    $nomEmpresaClean = $this->dr_nombre_empresa_archivo($codEmpr);
                    $fileName        = 'Reporte_Ecuacion_Costo_Venta_' . $nomEmpresaClean . '_' . $nomCentroClean . '_' . date('Ymd', strtotime($fIni)) . '_' . date('Ymd', strtotime($fFin));
                    $filePath        = $outputFolder . DIRECTORY_SEPARATOR . $fileName . '.xls';

                    $this->line('   -> [2/2] Generando y guardando archivo Excel .xls...');
                    $this->escribirExcelEcuacion($filePath, $data);

                    $archivosGenerados[] = $filePath;
                    $totalExitosos++;
                    $duration = round(microtime(true) - $startTime, 2);
                    $this->info("   [OK] Guardado con éxito: {$fileName}.xls ({$duration}s)");
                } catch (Throwable $e) {
                    $totalErrores++;
                    $this->error('   [X] Error: ' . $e->getMessage());
                    Log::error("Error descargando ecuacion costo venta [{$nomEmpresa} - {$nomCentro}]: " . $e->getMessage(), [
                        'exception' => $e,
                    ]);
                }
            }
        }

        $subcarpeta = (string) config('reportes_costos.subcarpetas.ecuacion_costo', 'reportes_ecuacion_costo_venta');
        $resSync    = $this->dr_sincronizar_dropbox($archivosGenerados, $subcarpeta, $fechaCarpeta);

        $this->line('');
        $this->info('==========================================================================');
        $this->info(' DESCARGA MASIVA DE ECUACIÓN COSTO VENTA FINALIZADA');
        $this->info(" Total Solicitados : {$totalProcesados}");
        $this->info(" Exitosos          : {$totalExitosos}");
        $this->info(" Omitidos (Sin Data): {$totalOmitidos}");
        $this->info(" Con Errores       : {$totalErrores}");
        $this->info(" Archivos en       : {$outputFolder}");
        if (!empty($resSync['destino'])) {
            $this->info(' Destino Dropbox   : ' . $resSync['destino']);
        }
        $this->info('==========================================================================');

        return ($totalErrores > 0 || ($resSync['errores'] ?? 0) > 0) ? self::FAILURE : self::SUCCESS;
    }

    /** Determina si la Ecuación Costo Venta tiene al menos un monto distinto de cero. */
    private function tieneMovimientosEcuacion(array $data): bool
    {
        foreach ($data['bloques_proceso'] ?? [] as $bloque) {
            foreach ($bloque['filas'] ?? [] as $fila) {
                for ($m = 1; $m <= 12; $m++) {
                    if (abs((float) ($fila['m' . $m] ?? 0.0)) > 0.00001) {
                        return true;
                    }
                }
            }
        }

        foreach (['tabla_cv', 'tabla_resumen_arroz', 'tabla_ecuacion'] as $key) {
            foreach ($data[$key] ?? [] as $fila) {
                for ($m = 1; $m <= 12; $m++) {
                    if (abs((float) ($fila['m' . $m] ?? 0.0)) > 0.00001) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /** Escribe la hoja Datos de Ecuación Costo Venta (paridad con meta y excel_ec.blade.php). */
    private function escribirExcelEcuacion(string $filePath, array $data): void
    {
        $xls   = new ExcelSpreadsheetXmlWriter($filePath);
        $meses = $this->dr_meses_es();

        $widths = [36, 16, 16, 16, 16, 16, 16, 16, 16, 16, 16, 16, 16];
        $xls->beginSheet('Datos', $widths);

        $titulo = 'ECUACIONES DE COSTO DE VENTA (' . ($data['fecha_ini'] ?? '') . ' AL ' . ($data['fecha_fin'] ?? '') . ')';
        $xls->addRow([ExcelSpreadsheetXmlWriter::str($titulo, 'title', 12)], 24);
        $xls->addEmptyRow();

        // 1. Bloques por proceso
        foreach ($data['bloques_proceso'] ?? [] as $bloque) {
            $xls->addRow([ExcelSpreadsheetXmlWriter::str($bloque['proceso'] ?? '', 'subtitle', 12)], 20);
            $hdr = [ExcelSpreadsheetXmlWriter::str('Descripción', 'header_gray')];
            for ($m = 1; $m <= 12; $m++) {
                $hdr[] = ExcelSpreadsheetXmlWriter::str($meses[$m], 'header_gray');
            }
            $xls->addRow($hdr, 20);

            foreach ($bloque['filas'] ?? [] as $r) {
                $estados = $r['_estados'] ?? [];
                $cells   = [ExcelSpreadsheetXmlWriter::str($r['descripcion'] ?? '', 'label')];
                for ($m = 1; $m <= 12; $m++) {
                    $est = $estados['m' . $m] ?? '';
                    $sty = match ($est) {
                        'ok'    => 'ok_num4',
                        'error' => 'error_num4',
                        default => 'num4',
                    };
                    $cells[] = ExcelSpreadsheetXmlWriter::num($r['m' . $m] ?? 0.0, $sty);
                }
                $xls->addRow($cells);
            }
            $xls->addEmptyRow();
        }

        // 2. Costo de Venta
        $xls->addRow([ExcelSpreadsheetXmlWriter::str('COSTO DE VENTA', 'subtitle', 12)], 20);
        $hdrCv = [ExcelSpreadsheetXmlWriter::str('Proceso', 'header_gray')];
        for ($m = 1; $m <= 12; $m++) {
            $hdrCv[] = ExcelSpreadsheetXmlWriter::str($meses[$m], 'header_gray');
        }
        $xls->addRow($hdrCv, 20);

        foreach ($data['tabla_cv'] ?? [] as $r) {
            $esTot = ($r['_tipo'] ?? '') === 'total_cv';
            $cells = [ExcelSpreadsheetXmlWriter::str($r['descripcion'] ?? '', $esTot ? 'total_cv' : 'label_bold')];
            for ($m = 1; $m <= 12; $m++) {
                $cells[] = ExcelSpreadsheetXmlWriter::num($r['m' . $m] ?? 0.0, $esTot ? 'total_cv_num4' : 'num4');
            }
            $xls->addRow($cells);
        }
        $xls->addEmptyRow();

        // 3. Resumen de Costo de Arroz
        $xls->addRow([ExcelSpreadsheetXmlWriter::str('RESUMEN DE COSTO DE ARROZ', 'subtitle', 12)], 20);
        $hdrRa = [ExcelSpreadsheetXmlWriter::str('Descripción', 'header_gray')];
        for ($m = 1; $m <= 12; $m++) {
            $hdrRa[] = ExcelSpreadsheetXmlWriter::str($meses[$m], 'header_gray');
        }
        $xls->addRow($hdrRa, 20);

        foreach ($data['tabla_resumen_arroz'] ?? [] as $r) {
            $cells = [ExcelSpreadsheetXmlWriter::str($r['descripcion'] ?? '', 'label')];
            for ($m = 1; $m <= 12; $m++) {
                $cells[] = ExcelSpreadsheetXmlWriter::num($r['m' . $m] ?? 0.0, 'num4');
            }
            $xls->addRow($cells);
        }
        $xls->addEmptyRow();

        // 4. Ecuación de Costo
        $xls->addRow([ExcelSpreadsheetXmlWriter::str('ECUACIÓN DE COSTO', 'subtitle', 12)], 20);
        $hdrEc = [ExcelSpreadsheetXmlWriter::str('Descripción', 'header_gray')];
        for ($m = 1; $m <= 12; $m++) {
            $hdrEc[] = ExcelSpreadsheetXmlWriter::str($meses[$m], 'header_gray');
        }
        $xls->addRow($hdrEc, 20);

        foreach ($data['tabla_ecuacion'] ?? [] as $r) {
            $estados = $r['_estados'] ?? [];
            $cells   = [ExcelSpreadsheetXmlWriter::str($r['descripcion'] ?? '', 'label_bold')];
            for ($m = 1; $m <= 12; $m++) {
                $est = $estados['m' . $m] ?? '';
                $sty = match ($est) {
                    'ok'    => 'ok_num4',
                    'error' => 'error_num4',
                    default => 'num4',
                };
                $cells[] = ExcelSpreadsheetXmlWriter::num($r['m' . $m] ?? 0.0, $sty);
            }
            $xls->addRow($cells);
        }

        $xls->endSheet();
        $xls->close();
    }
}
