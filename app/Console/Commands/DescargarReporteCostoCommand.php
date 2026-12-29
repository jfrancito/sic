<?php

namespace App\Console\Commands;

use App\Support\ExcelSpreadsheetXmlWriter;
use App\Traits\Console\DescargarReporteHelpersTrait;
use App\Traits\CostoProduccionTraits;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * DescargarReporteCostoCommand
 * Descarga masiva en Excel (.xls multi-hoja) de los reportes de Costo de Producción
 * (Hoja de Trabajo de Costo) por empresa, proceso y centro.
 * Migrado desde meta/app/Console/Commands/DescargarReporteCostoCommand.php.
 */
class DescargarReporteCostoCommand extends Command
{
    use CostoProduccionTraits;
    use DescargarReporteHelpersTrait;

    protected $signature = 'kardex:descargar-reporte-costo
                            {--desde= : Fecha inicio DD-MM-YYYY o YYYY-MM-DD (opcional, default 01-01-año actual)}
                            {--hasta= : Fecha fin DD-MM-YYYY o YYYY-MM-DD (opcional, default 30-09-año actual)}
                            {--empresa= : Código o nombre de empresa (opcional, por defecto procesa Internacional y Comercial)}
                            {--proceso= : Proceso específico a filtrar (opcional)}
                            {--centro= : Centro específico a filtrar (opcional)}
                            {--output= : Carpeta de destino personalizada donde guardar los archivos .xls}
                            {--dropbox-dir= : Ruta base destino Dropbox/UNC (sobrescribe REPORTES_DROPBOX_BASE_PATH)}
                            {--no-sync : Omite la copia automática hacia la carpeta de Dropbox en 10.1.0.201}';

    protected $description = 'Descarga masiva de reportes de Costo de Producción (Hoja de Trabajo de Costo) en Excel por cada Proceso y Centro';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        set_time_limit(0);
        DB::connection('sqlsrv')->disableQueryLog();

        $fechaIniInput = $this->option('desde') ?: '01-01-' . date('Y');
        $fechaFinInput = $this->option('hasta') ?: '30-09-' . date('Y');
        $empresaFilter = $this->option('empresa');
        $procesoFilter = $this->option('proceso');
        $centroFilter  = $this->option('centro');
        $outputOption  = $this->option('output');

        try {
            $fIni         = $this->dr_parsear_fecha($fechaIniInput);
            $fFin         = $this->dr_parsear_fecha($fechaFinInput);
            $outputFolder = $this->dr_asegurar_carpeta($outputOption, 'reportes_costo_produccion');
        } catch (Throwable $e) {
            $this->error('Error en parámetros iniciales: ' . $e->getMessage());
            return self::FAILURE;
        }

        $empresas = $this->dr_resolver_empresas($empresaFilter);
        $procesos = !empty($procesoFilter) ? [trim((string) $procesoFilter)] : $this->getProcesosCP();
        $centros  = $this->dr_resolver_centros($centroFilter);

        $totalCombinaciones = count($empresas) * count($procesos) * count($centros);
        $totalProcesados    = 0;
        $totalExitosos      = 0;
        $totalOmitidos      = 0;
        $totalErrores       = 0;
        $fechaCarpeta       = date('Ymd');
        $archivosGenerados  = [];

        $this->info('==========================================================================');
        $this->info(' INICIANDO DESCARGA MASIVA DE REPORTES DE COSTO DE PRODUCCIÓN (EXCEL)');
        $this->info(' Opción      : gestion-ple-kardex-envases (Hoja de Trabajo de Costo)');
        $this->info(' Empresas    : ' . implode(', ', array_values($empresas)));
        $this->info(" Rango Fecha : {$fechaIniInput} al {$fechaFinInput}");
        $this->info(" Total Combi : {$totalCombinaciones} (Empresas: " . count($empresas) . ' x Procesos: ' . count($procesos) . ' x Centros: ' . count($centros) . ')');
        $this->info(" Carpeta Out : {$outputFolder}");
        $this->info('==========================================================================');

        foreach ($empresas as $codEmpr => $nomEmpresa) {
            foreach ($procesos as $codProceso) {
                foreach ($centros as $codCentro => $nomCentro) {
                    $totalProcesados++;
                    $porcentaje = $totalCombinaciones > 0 ? round(($totalProcesados / $totalCombinaciones) * 100) : 100;
                    $this->line('');
                    $this->info('--------------------------------------------------------------------------');
                    $this->info("[{$totalProcesados}/{$totalCombinaciones}] ({$porcentaje}%) | Empresa: <comment>{$nomEmpresa}</comment> | Proceso: <comment>{$codProceso}</comment> | Centro: <comment>{$nomCentro}</comment>");
                    $this->line('   -> [1/2] Consultando base de datos y procesando datos...');
                    $startTime = microtime(true);

                    try {
                        $codCentroParam = ($codCentro === 'TOD') ? '' : $codCentro;
                        $data           = $this->cp_obtener_hoja_trabajo_costo($fIni, $fFin, $codEmpr, $codCentroParam, $codProceso, 'HOC');

                        $tieneMovimientos = (
                            !empty($data['g_producto'])
                            || !empty($data['g_productoCV'])
                            || !empty($data['man_obra'])
                            || !empty($data['data_PT'])
                        );

                        if (!$tieneMovimientos) {
                            $totalOmitidos++;
                            $duration = round(microtime(true) - $startTime, 2);
                            $this->warn("   -> Sin movimientos para [{$codProceso} - {$nomCentro}]. Omitiendo generación. ({$duration}s)");
                            continue;
                        }

                        $nomCentroClean  = $this->dr_limpiar_segmento_archivo($nomCentro);
                        $nomEmpresaClean = $this->dr_nombre_empresa_archivo($codEmpr);
                        $fileName        = 'Reporte_Costo_' . $nomEmpresaClean . '_' . $codProceso . '_' . $nomCentroClean . '_' . date('Ymd', strtotime($fIni)) . '_' . date('Ymd', strtotime($fFin));
                        $filePath        = $outputFolder . DIRECTORY_SEPARATOR . $fileName . '.xls';

                        $this->line('   -> [2/2] Generando y guardando archivo Excel .xls (4 hojas)...');
                        $this->escribirExcelHoc($filePath, $data);

                        $archivosGenerados[] = $filePath;
                        $totalExitosos++;
                        $duration = round(microtime(true) - $startTime, 2);
                        $this->info("   [OK] Guardado con éxito: {$fileName}.xls ({$duration}s)");
                    } catch (Throwable $e) {
                        $totalErrores++;
                        $this->error('   [X] Error: ' . $e->getMessage());
                        Log::error("Error descargando reporte costo [{$nomEmpresa} - {$codProceso} - {$nomCentro}]: " . $e->getMessage(), [
                            'exception' => $e,
                        ]);
                    }
                }
            }
        }

        $subcarpeta = (string) config('reportes_costos.subcarpetas.costo', 'reportes_costo_produccion');
        $resSync    = $this->dr_sincronizar_dropbox($archivosGenerados, $subcarpeta, $fechaCarpeta);

        $this->line('');
        $this->info('==========================================================================');
        $this->info(' DESCARGA MASIVA FINALIZADA');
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

    /** Escribe el libro Excel con las 4 hojas equivalentes a meta. */
    private function escribirExcelHoc(string $filePath, array $data): void
    {
        $xls   = new ExcelSpreadsheetXmlWriter($filePath);
        $meses = $this->dr_meses_es();

        // Hoja 1: Materia Prima - Consumo Maquila
        $xls->beginSheet('Materia Prima - Consumo Maquila', [30, 15, 22, 20, 30, 40, 15, 18, 20, 28, 15, 15, 15, 18]);
        $headersMp = [
            'CONSUMO DEL KARDEX', 'MES', 'FECHA DE CONSUMO', 'NRO_PROCESO', 'OPERACION',
            'PRODUCTO', 'CENTRO', 'LOTE', 'ALMACÉN', 'FECHA HORA DE REGISTRO DE OPERACIÓN',
            'KG', 'COSTO', 'Cascarilla', 'COSTO TOTAL',
        ];
        $xls->addRow(array_map(fn ($h) => ExcelSpreadsheetXmlWriter::str($h, 'header_light'), $headersMp), 24);

        foreach ($data['excel_mp'] ?? [] as $r) {
            $xls->addRow([
                ExcelSpreadsheetXmlWriter::str($r['TIPO_KX'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['MES'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['FEC_EMISION'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['NRO_PROCESO'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['OPERACION'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['NOM_PRODUCTO'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['NOM_CENTRO'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['COD_LOTE'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['NOM_ALMACEN'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['FEC_USUARIO_CREADO'] ?? ''),
                ExcelSpreadsheetXmlWriter::num($r['KG'] ?? 0, 'num4'),
                ExcelSpreadsheetXmlWriter::num($r['COSTO'] ?? 0, 'num4'),
                ExcelSpreadsheetXmlWriter::num($r['CASCARILLA'] ?? 0, 'num4'),
                ExcelSpreadsheetXmlWriter::num($r['COSTO_TOTAL'] ?? 0, 'num4'),
            ]);
        }
        $xls->endSheet();

        // Hoja 2: Mano Obra
        $xls->beginSheet('Mano Obra', [15, 15, 40, 30, 30, 20]);
        $headersMo = ['PERIODO', 'MES', 'TRABAJADOR', 'AREA', 'CARGO', 'SUELDO TOTAL'];
        $xls->addRow(array_map(fn ($h) => ExcelSpreadsheetXmlWriter::str($h, 'header_light'), $headersMo), 24);

        foreach ($data['excel_mo'] ?? [] as $r) {
            $xls->addRow([
                ExcelSpreadsheetXmlWriter::str($r['PERIODO'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['MES'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['TRABAJADOR'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['AREA'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['CARGO'] ?? ''),
                ExcelSpreadsheetXmlWriter::num($r['SUELDO_TOTAL'] ?? 0, 'num4'),
            ]);
        }
        $xls->endSheet();

        // Hoja 3: Costos Indirectos
        $xls->beginSheet('Costos Indirectos', [18, 12, 18, 18, 25, 18, 35, 60, 30, 20]);
        $headersCi = [
            'PROCESO', 'MES', 'FECHA EMISIÓN', 'SERIE', 'NÚMERO COMPROBANTE',
            'RUC PROVEEDOR', 'PROVEEDOR', 'CONCEPTO / SERVICIO', 'REFERENCIA', 'MONTO TOTAL (S/)',
        ];
        $xls->addRow(array_map(fn ($h) => ExcelSpreadsheetXmlWriter::str($h, 'header_light'), $headersCi), 24);

        foreach ($data['excel_ci'] ?? [] as $r) {
            $xls->addRow([
                ExcelSpreadsheetXmlWriter::str($r['PROCESO'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['MES'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['FECHA_EMISION'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['SERIE'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['NUMERO_COMP'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['RUC_PROVEEDOR'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['PROVEEDOR'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['CONCEPTO'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['REFERENCIA'] ?? ''),
                ExcelSpreadsheetXmlWriter::num($r['MONTO_TOTAL'] ?? 0, 'num4'),
            ]);
        }
        $xls->endSheet();

        // Hoja 4: Costo de Producción (Resumen mensual)
        $xls->beginSheet('Costo de Producción', [55, 15, 15, 15, 15, 15, 15, 15, 15, 15, 15, 15, 15, 18]);
        $rowHdr = [ExcelSpreadsheetXmlWriter::str('Concepto', 'header')];
        for ($i = 1; $i <= 12; $i++) {
            $rowHdr[] = ExcelSpreadsheetXmlWriter::str($meses[$i] . ' (S/.)', 'header');
        }
        $rowHdr[] = ExcelSpreadsheetXmlWriter::str('Total (S/.)', 'header');
        $xls->addRow($rowHdr, 24);

        foreach ($data['filas_resumen'] ?? [] as $row) {
            $tipo = $row['_tipo'] ?? 'item';
            [$styleTxt, $styleNum] = match ($tipo) {
                'seccion'       => ['section', 'section'],
                'subseccion'    => ['subsection', 'subsection'],
                'descuento'     => ['discount', 'discount_num2'],
                'subtotal'      => ['subtotal', 'subtotal_num2'],
                'total_general' => ['total', 'total_num2'],
                default         => ['text', 'num2'],
            };

            $cells = [ExcelSpreadsheetXmlWriter::str($row['concepto'] ?? '', $styleTxt)];
            for ($i = 1; $i <= 12; $i++) {
                $val     = $row['m' . $i] ?? null;
                $cells[] = $val !== null
                    ? ExcelSpreadsheetXmlWriter::num($val, $styleNum)
                    : ExcelSpreadsheetXmlWriter::str('', $styleTxt);
            }
            $tot     = $row['total'] ?? null;
            $cells[] = $tot !== null
                ? ExcelSpreadsheetXmlWriter::num($tot, $styleNum)
                : ExcelSpreadsheetXmlWriter::str('', $styleTxt);

            $xls->addRow($cells);
        }
        $xls->endSheet();

        $xls->close();
    }
}
