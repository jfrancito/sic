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
 * DescargarReporteCostoDetalleCommand
 * Descarga masiva en Excel (.xls con una hoja por mes) del Costo de Producción Detallado
 * por empresa, proceso y centro.
 * Migrado desde meta/app/Console/Commands/DescargarReporteCostoDetalleCommand.php.
 */
class DescargarReporteCostoDetalleCommand extends Command
{
    use CostoProduccionTraits;
    use DescargarReporteHelpersTrait;

    protected $signature = 'kardex:descargar-reporte-costo-detalle
                            {--desde= : Fecha inicio DD-MM-YYYY o YYYY-MM-DD (opcional, default 01-01-año actual)}
                            {--hasta= : Fecha fin DD-MM-YYYY o YYYY-MM-DD (opcional, default 31-08-año actual)}
                            {--empresa= : Código o nombre de empresa (opcional, por defecto procesa Internacional y Comercial)}
                            {--proceso= : Proceso específico a filtrar (opcional)}
                            {--centro= : Centro específico a filtrar (opcional)}
                            {--output= : Carpeta de destino personalizada donde guardar los archivos .xls}
                            {--dropbox-dir= : Ruta base destino Dropbox/UNC (sobrescribe REPORTES_DROPBOX_BASE_PATH)}
                            {--no-sync : Omite la copia automática hacia la carpeta de Dropbox en 10.1.0.201}';

    protected $description = 'Descarga masiva de reportes de Costo de Producción Detallado en Excel por cada Proceso y Centro (una hoja por mes)';

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        set_time_limit(0);
        DB::connection('sqlsrv')->disableQueryLog();

        $fechaIniInput = $this->option('desde') ?: '01-01-' . date('Y');
        $fechaFinInput = $this->option('hasta') ?: '31-08-' . date('Y');
        $empresaFilter = $this->option('empresa');
        $procesoFilter = $this->option('proceso');
        $centroFilter  = $this->option('centro');
        $outputOption  = $this->option('output');

        try {
            $fIni         = $this->dr_parsear_fecha($fechaIniInput);
            $fFin         = $this->dr_parsear_fecha($fechaFinInput);
            $outputFolder = $this->dr_asegurar_carpeta($outputOption, 'reportes_costo_detalle');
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
        $this->info(' INICIANDO DESCARGA MASIVA DE COSTO DE PRODUCCIÓN DETALLADO (EXCEL)');
        $this->info(' Opción      : gestion-ple-kardex-envases (Costo Detalle por Mes)');
        $this->info(' Empresas    : ' . implode(', ', array_values($empresas)));
        $this->info(" Rango Fecha : {$fechaIniInput} al {$fechaFinInput}");
        $this->info(" Total Combi : {$totalCombinaciones} (Empresas: " . count($empresas) . ' x Procesos: ' . count($procesos) . ' x Centros: ' . count($centros) . ')');
        $this->info(" Carpeta Out : {$outputFolder}");
        $this->info('==========================================================================');

        $nombresMeses = $this->dr_meses_mayus();

        foreach ($empresas as $codEmpr => $nomEmpresa) {
            foreach ($procesos as $codProceso) {
                foreach ($centros as $codCentro => $nomCentro) {
                    $totalProcesados++;
                    $porcentaje = $totalCombinaciones > 0 ? round(($totalProcesados / $totalCombinaciones) * 100) : 100;
                    $this->line('');
                    $this->info('--------------------------------------------------------------------------');
                    $this->info("[{$totalProcesados}/{$totalCombinaciones}] ({$porcentaje}%) | Empresa: <comment>{$nomEmpresa}</comment> | Proceso: <comment>{$codProceso}</comment> | Centro: <comment>{$nomCentro}</comment>");
                    $this->line('   -> [1/2] Consultando base de datos y organizando filas/columnas por mes...');
                    $startTime = microtime(true);

                    try {
                        [$cenNorm, $procNorm] = $this->cp_normalizar_centro_proceso($codCentro, $codProceso);

                        if ($cenNorm === '') {
                            $costosProduccion = [];
                            foreach (['CEN0000000000001', 'CEN0000000000004', 'CEN0000000000006', 'CEN0000000000002'] as $cId) {
                                $cRows = $this->cp_sp_detalle_produccion($codEmpr, $cId, $fIni, $fFin, $procNorm);
                                if (!empty($cRows)) {
                                    $costosProduccion = array_merge($costosProduccion, $cRows);
                                }
                            }
                        } else {
                            $costosProduccion = $this->cp_sp_detalle_produccion($codEmpr, $cenNorm, $fIni, $fFin, $procNorm);
                        }

                        if (empty($costosProduccion)) {
                            $totalOmitidos++;
                            $duration = round(microtime(true) - $startTime, 2);
                            $this->warn("   -> Sin movimientos para [{$codProceso} - {$nomCentro}]. Omitiendo generación. ({$duration}s)");
                            continue;
                        }

                        $dataPorMes = $this->agruparDetallePorMes($costosProduccion, $procNorm);

                        $nomCentroClean  = $this->dr_limpiar_segmento_archivo($nomCentro);
                        $nomEmpresaClean = $this->dr_nombre_empresa_archivo($codEmpr);
                        $fileName        = 'Reporte_Costo_Detalle_' . $nomEmpresaClean . '_' . $codProceso . '_' . $nomCentroClean . '_' . date('Ymd', strtotime($fIni)) . '_' . date('Ymd', strtotime($fFin));
                        $filePath        = $outputFolder . DIRECTORY_SEPARATOR . $fileName . '.xls';

                        $this->line('   -> [2/2] Generando y guardando archivo Excel .xls con hojas por mes...');
                        $this->escribirExcelDetallePorMes($filePath, $dataPorMes, $nombresMeses);

                        $archivosGenerados[] = $filePath;
                        $totalExitosos++;
                        $duration = round(microtime(true) - $startTime, 2);
                        $this->info("   [OK] Guardado con éxito: {$fileName}.xls ({$duration}s)");
                    } catch (Throwable $e) {
                        $totalErrores++;
                        $this->error('   [X] Error: ' . $e->getMessage());
                        Log::error("Error descargando reporte costo detalle [{$nomEmpresa} - {$codProceso} - {$nomCentro}]: " . $e->getMessage(), [
                            'exception' => $e,
                        ]);
                    }
                }
            }
        }

        $subcarpeta = (string) config('reportes_costos.subcarpetas.costo_detalle', 'reportes_costo_detalle');
        $resSync    = $this->dr_sincronizar_dropbox($archivosGenerados, $subcarpeta, $fechaCarpeta);

        $this->line('');
        $this->info('==========================================================================');
        $this->info(' DESCARGA MASIVA DE COSTO DETALLADO FINALIZADA');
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

    /** Agrupa los registros del SP de detalle por mes preservando reglas de Cascarilla (PILADO vs otros). */
    private function agruparDetallePorMes(array $costosProduccion, string $codProceso): array
    {
        $esProcesoPilado = str_replace(' ', '', strtoupper($codProceso)) === 'PILADO';
        $dataPorMes      = [];

        foreach ($costosProduccion as $item) {
            if (isset($item['activo']) && (string) $item['activo'] === '0') {
                continue;
            }

            $fecha  = (string) ($item['FEC_PRDC'] ?? '');
            $nroMes = $fecha !== ''
                ? (int) date('m', strtotime($fecha))
                : (isset($item['NRO_MES']) ? (int) $item['NRO_MES'] : 0);

            if ($nroMes < 1 || $nroMes > 12) {
                continue;
            }

            $nroProduccion = (string) ($item['NRO_PRDC_USU'] ?? '');
            $colKey        = $nroProduccion . '|' . $fecha;

            if (!isset($dataPorMes[$nroMes]['columnas'][$colKey])) {
                $dataPorMes[$nroMes]['columnas'][$colKey] = [
                    'key'            => $colKey,
                    'fecha'          => $fecha,
                    'fecha_fmt'      => $fecha !== '' ? date('d-m-Y', strtotime($fecha)) : '-',
                    'nro_produccion' => $nroProduccion,
                ];
            }

            $tipoDet = (string) ($item['tipo_det'] ?? '');

            if (($item['tipo'] ?? '') === 'CP') {
                $isCascarillaDetectada = (
                    ($item['producto_id'] ?? '') === 'PRD0000000002138'
                    || str_contains(strtoupper((string) ($item['NOM_PRODUCTO'] ?? '')), 'CASCARILLA')
                    || $tipoDet === 'CASCARILLA'
                );
                $isCascarilla = $esProcesoPilado && $isCascarillaDetectada;

                if (!empty($item['servicio'])) {
                    $detalle = (string) $item['servicio'];
                } elseif (!empty($item['NOM_PRODUCTO'])) {
                    $detalle = (string) $item['NOM_PRODUCTO'];
                } else {
                    $detalle = (string) ($item['producto_id'] ?? '');
                }

                if ($isCascarilla && !str_contains(strtoupper($detalle), 'DESCUENTO')) {
                    $detalle = 'Consumo Cascarilla (Descuento)';
                }

                $valFloat = (float) ($item['valor'] ?? 0);
                if ($isCascarilla && $valFloat > 0) {
                    $valFloat = -$valFloat;
                } elseif ($isCascarillaDetectada && !$esProcesoPilado && $valFloat < 0) {
                    $valFloat = -$valFloat;
                }

                $dataPorMes[$nroMes]['filas'][$tipoDet][$detalle][$colKey] = ($dataPorMes[$nroMes]['filas'][$tipoDet][$detalle][$colKey] ?? 0.0) + $valFloat;
            }
        }

        ksort($dataPorMes);
        return $dataPorMes;
    }

    /** Escribe el libro Excel con una pestaña por cada mes con movimientos. */
    private function escribirExcelDetallePorMes(string $filePath, array $dataPorMes, array $nombresMeses): void
    {
        $xls = new ExcelSpreadsheetXmlWriter($filePath);

        if (empty($dataPorMes)) {
            $xls->beginSheet('SIN DATA', [45, 20]);
            $xls->addRow([
                ExcelSpreadsheetXmlWriter::str('Detalle', 'header'),
                ExcelSpreadsheetXmlWriter::str('TOTAL', 'header_dark'),
            ], 22);
            $xls->endSheet();
            $xls->close();
            return;
        }

        foreach ($dataPorMes as $nroMes => $mesInfo) {
            $nombreHoja = $nombresMeses[$nroMes] ?? ('MES ' . $nroMes);
            $columnas   = $mesInfo['columnas'] ?? [];
            $filasRaw   = $mesInfo['filas'] ?? [];

            $widths = [45];
            for ($i = 0; $i < count($columnas) + 1; $i++) {
                $widths[] = 18;
            }

            $xls->beginSheet($nombreHoja, $widths);

            // Fila encabezado 1: Detalle (mergeDown 1), fechas de cada orden, TOTAL (mergeDown 1)
            $hdr1 = [ExcelSpreadsheetXmlWriter::str('Detalle', 'header', 0, 1)];
            foreach ($columnas as $col) {
                $hdr1[] = ExcelSpreadsheetXmlWriter::str($col['fecha_fmt'], 'header');
            }
            $hdr1[] = ExcelSpreadsheetXmlWriter::str('TOTAL', 'header_dark', 0, 1);
            $xls->addRow($hdr1, 22);

            // Fila encabezado 2: nro_produccion (inicia en columna 2 porque columna 1 tiene mergeDown)
            if (!empty($columnas)) {
                $hdr2  = [];
                $first = true;
                foreach ($columnas as $col) {
                    $hdr2[] = ExcelSpreadsheetXmlWriter::str($col['nro_produccion'], 'subheader', 0, 0, $first ? 2 : null);
                    $first  = false;
                }
                $xls->addRow($hdr2, 20);
            } else {
                $xls->addEmptyRow();
            }

            // Agrupación idéntica a CostoProduccionTraits::cp_obtener_detalle_costo
            $grupos = [
                'MPR'   => ['MPR'],
                'MNO'   => ['MNO', 'MANO_OBRA'],
                'OTROS' => ['ENE', 'EST'],
            ];
            $tiposProcesados = ['MPR', 'MNO', 'MANO_OBRA', 'ENE', 'EST'];
            foreach (array_keys($filasRaw) as $t) {
                if (!in_array($t, $tiposProcesados, true)) {
                    $grupos['OTROS'][] = $t;
                }
            }

            $totalesCol   = array_fill_keys(array_keys($columnas), 0.0);
            $totalGeneral = 0.0;

            foreach ($grupos as $nombreGrupo => $tiposDelGrupo) {
                $mostrarSubtotal = false;
                $subtotalesCol   = array_fill_keys(array_keys($columnas), 0.0);
                $subtotalGen     = 0.0;

                foreach ($tiposDelGrupo as $tipoFila) {
                    if (!isset($filasRaw[$tipoFila])) {
                        continue;
                    }
                    $mostrarSubtotal = true;
                    foreach ($filasRaw[$tipoFila] as $detalle => $valores) {
                        $cells     = [ExcelSpreadsheetXmlWriter::str($detalle, 'text')];
                        $totalFila = 0.0;
                        foreach ($columnas as $colKey => $colInfo) {
                            $val                     = (float) ($valores[$colKey] ?? 0.0);
                            $cells[]                 = ExcelSpreadsheetXmlWriter::num(round($val, 2), 'num2');
                            $totalFila              += $val;
                            $subtotalesCol[$colKey] += $val;
                            $subtotalGen            += $val;
                            $totalesCol[$colKey]    += $val;
                            $totalGeneral           += $val;
                        }
                        $cells[] = ExcelSpreadsheetXmlWriter::num(round($totalFila, 2), 'num2_bold');
                        $xls->addRow($cells);
                    }
                }

                if ($mostrarSubtotal) {
                    $etiqueta = $nombreGrupo === 'MPR'
                        ? 'SUB TOTAL MATERIA PRIMA'
                        : ($nombreGrupo === 'MNO' ? 'SUB TOTAL MANO DE OBRA' : 'SUB TOTAL OTROS COSTOS');

                    $cellsSub = [ExcelSpreadsheetXmlWriter::str($etiqueta, 'subtotal_det')];
                    foreach ($columnas as $colKey => $colInfo) {
                        $cellsSub[] = ExcelSpreadsheetXmlWriter::num(round($subtotalesCol[$colKey], 2), 'subtotal_det_num2');
                    }
                    $cellsSub[] = ExcelSpreadsheetXmlWriter::num(round($subtotalGen, 2), 'subtotal_det_num2');
                    $xls->addRow($cellsSub);
                }
            }

            // Fila TOTALES
            $cellsTot = [ExcelSpreadsheetXmlWriter::str('TOTALES', 'total_det')];
            foreach ($columnas as $colKey => $colInfo) {
                $cellsTot[] = ExcelSpreadsheetXmlWriter::num(round($totalesCol[$colKey], 2), 'total_det_num2');
            }
            $cellsTot[] = ExcelSpreadsheetXmlWriter::num(round($totalGeneral, 2), 'total_det_num2');
            $xls->addRow($cellsTot);

            $xls->endSheet();
        }

        $xls->close();
    }
}
