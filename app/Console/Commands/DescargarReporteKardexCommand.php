<?php

namespace App\Console\Commands;

use App\Support\ExcelSpreadsheetXmlWriter;
use App\Traits\Console\DescargarReporteHelpersTrait;
use App\Traits\KardexCascaraTraits;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * DescargarReporteKardexCommand
 * Descarga masiva en Excel (.xls multi-hoja) de los reportes de Kardex de Existencias
 * por empresa, centro y proceso/tipo de kardex.
 * Migrado desde meta/app/Console/Commands/DescargarReporteKardexCommand.php.
 */
class DescargarReporteKardexCommand extends Command
{
    use KardexCascaraTraits;
    use DescargarReporteHelpersTrait;

    protected $signature = 'kardex:descargar-reporte-kardex
                            {--desde= : Fecha inicio DD-MM-YYYY o YYYY-MM-DD (opcional, default 01-01-año actual)}
                            {--hasta= : Fecha fin DD-MM-YYYY o YYYY-MM-DD (opcional, default 30-09-año actual)}
                            {--empresa= : Código o nombre de empresa (opcional, por defecto procesa Internacional y Comercial)}
                            {--centro= : Centro específico a filtrar (opcional, por defecto TOD)}
                            {--proceso= : Proceso/Tipo Kardex específico a filtrar (opcional, default todos)}
                            {--tipo=PRT : Tipo de Kardex (default PRT)}
                            {--output= : Carpeta de destino personalizada donde guardar los archivos .xls}
                            {--dropbox-dir= : Ruta base destino Dropbox/UNC (sobrescribe REPORTES_DROPBOX_BASE_PATH)}
                            {--no-sync : Omite la copia automática hacia la carpeta de Dropbox en 10.1.0.201}';

    protected $description = 'Descarga masiva de reportes de Kardex en Excel por cada Proceso y Centro';

    /** Lista de procesos activos por defecto para descarga masiva de Kardex (idéntica a meta). */
    public function getProcesos(): array
    {
        return [
            'AÑEJAMIENTO'          => 'AÑEJAMIENTO',
            'BOBINAS'              => 'BOBINAS',
            'CASCARA'              => 'CASCARA',
            'CASCARA_UNION'        => 'CASCARA_UNION',
            //'CASCARA_CONSOLIDADO'  => 'CASCARA CONSOLIDADO',
            'CASCARILLA'           => 'CASCARILLA',
            'COMERCIALIZACION'     => 'COMERCIALIZACION',
            'COMPRAS_ENVASES'      => 'COMPRAS_ENVASES',
            'COMPACTADO'           => 'COMPACTADO',
            'ENVASES'              => 'ENVASES',
            'EMBOLSADO'            => 'EMBOLSADO',
            'FERTILIZANTES'        => 'FERTILIZANTES',
            'IMPORTACION'          => 'IMPORTACION',
            'MEZCLAARTESANAL'      => 'MEZCLAARTESANAL',
            'MEZCLAINDUSTRIAL'     => 'MEZCLAINDUSTRIAL',
            'PILADO'               => 'PILADO',
            'REPROCESO'            => 'REPROCESO',
            'MATERIALESAUXILIARES' => 'MATERIALES AUXILIARES',
        ];
    }

    /** Centros por defecto del comando Kardex (idéntico a meta: solo TOD si no se pasa --centro). */
    public function getCentrosKardexDefault(): array
    {
        return [
            'TOD' => 'TODOS',
        ];
    }

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        set_time_limit(0);
        DB::connection('sqlsrv')->disableQueryLog();

        $fechaIniInput = $this->option('desde') ?: '01-01-' . date('Y');
        $fechaFinInput = $this->option('hasta') ?: '30-09-' . date('Y');
        $empresaFilter = $this->option('empresa');
        $centroFilter  = $this->option('centro');
        $procesoFilter = $this->option('proceso');
        $outputOption  = $this->option('output');

        try {
            $fIni         = $this->dr_parsear_fecha($fechaIniInput);
            $fFin         = $this->dr_parsear_fecha($fechaFinInput);
            $outputFolder = $this->dr_asegurar_carpeta($outputOption, 'reportes_kardex');
        } catch (Throwable $e) {
            $this->error('Error en parámetros iniciales: ' . $e->getMessage());
            return self::FAILURE;
        }

        $empresas = $this->dr_resolver_empresas($empresaFilter);

        $allProcesos = $this->getProcesos();
        if (!empty($procesoFilter)) {
            $procUpper = mb_strtoupper(trim((string) $procesoFilter), 'UTF-8');
            if ($procUpper === 'TOD' || $procUpper === 'TODOS') {
                $procesos = array_keys($allProcesos);
            } else {
                $procesos = [$procUpper];
            }
        } else {
            $procesos = array_keys($allProcesos);
        }

        // Si el usuario NO especifica --centro, conserva el default de meta ('TOD');
        // si especifica --centro (ej. CHICLAYO o CEN0000000000001), lo resuelve contra todo el catálogo de centros.
        if (empty($centroFilter)) {
            $centros = $this->getCentrosKardexDefault();
        } else {
            $centros = $this->dr_resolver_centros($centroFilter, $this->getCentros());
        }

        $totalCombinaciones = count($empresas) * count($centros) * count($procesos);
        $totalProcesados    = 0;
        $totalExitosos      = 0;
        $totalOmitidos      = 0;
        $totalErrores       = 0;
        $fechaCarpeta       = date('Ymd');
        $archivosGenerados  = [];

        $this->info('==========================================================================');
        $this->info(' INICIANDO DESCARGA MASIVA DE REPORTES DE KARDEX (EXCEL)');
        $this->info(' Opción      : gestion-kardex-cascara (Kardex de Existencias)');
        $this->info(' Empresas    : ' . implode(', ', array_values($empresas)));
        $this->info(" Rango Fecha : {$fechaIniInput} al {$fechaFinInput}");
        $this->info(" Total Combi : {$totalCombinaciones} (Empresas: " . count($empresas) . ' x Centros: ' . count($centros) . ' x Procesos: ' . count($procesos) . ')');
        $this->info(" Carpeta Out : {$outputFolder}");
        $this->info('==========================================================================');

        foreach ($empresas as $codEmpr => $nomEmpresa) {
            foreach ($centros as $codCentro => $nomCentro) {
                foreach ($procesos as $codProceso) {
                    $totalProcesados++;
                    $porcentaje = $totalCombinaciones > 0 ? round(($totalProcesados / $totalCombinaciones) * 100) : 100;
                    $this->line('');
                    $this->info('--------------------------------------------------------------------------');
                    $this->info("[{$totalProcesados}/{$totalCombinaciones}] ({$porcentaje}%) | Empresa: <comment>{$nomEmpresa}</comment> | Centro: <comment>{$nomCentro}</comment> | Proceso: <comment>{$codProceso}</comment>");
                    $this->line('   -> [1/2] Consultando saldos iniciales y movimientos de Kardex...');
                    $startTime = microtime(true);

                    try {
                        $nomCentroClean  = $this->dr_limpiar_segmento_archivo($nomCentro);
                        $nomEmpresaClean = $this->dr_nombre_empresa_archivo($codEmpr);

                        if ($codProceso === 'MATERIALESAUXILIARES') {
                            $dataMat = $this->kc_obtener_mat_auxiliares($fIni, $codEmpr);
                            if (empty($dataMat['filas'])) {
                                $totalOmitidos++;
                                $duration = round(microtime(true) - $startTime, 2);
                                $this->warn("   -> Sin registros de Materiales Auxiliares para [{$nomEmpresa}]. Omitiendo. ({$duration}s)");
                                continue;
                            }

                            $fileName = 'Reporte_Kardex_' . $nomEmpresaClean . '_' . $nomCentroClean . '_MATERIALESAUXILIARES_' . date('Ymd', strtotime($fIni)) . '_' . date('Ymd', strtotime($fFin));
                            $filePath = $outputFolder . DIRECTORY_SEPARATOR . $fileName . '.xls';

                            $this->line('   -> [2/2] Generando y guardando archivo Excel .xls (Materiales Auxiliares)...');
                            $this->escribirExcelMatAux($filePath, $dataMat);

                            $archivosGenerados[] = $filePath;
                            $totalExitosos++;
                            $duration = round(microtime(true) - $startTime, 2);
                            $this->info("   [OK] Guardado con éxito: {$fileName}.xls ({$duration}s)");
                            continue;
                        }

                        $dataKx = $this->kc_obtener_kardex_existencias($fIni, $fFin, $codEmpr, $codCentro, $codProceso);

                        if (empty($dataKx['productos'])) {
                            $totalOmitidos++;
                            $duration = round(microtime(true) - $startTime, 2);
                            $this->warn("   -> Sin registros de Kardex para [{$nomCentro}] - [{$codProceso}]. Omitiendo. ({$duration}s)");
                            continue;
                        }

                        $procEfectivo    = (string) ($dataKx['cod_proceso'] ?? $codProceso);
                        $nomProcesoClean = $this->dr_limpiar_segmento_archivo($procEfectivo);
                        $fileName        = 'Reporte_Kardex_' . $nomEmpresaClean . '_' . $nomCentroClean . '_' . $nomProcesoClean . '_' . date('Ymd', strtotime($fIni)) . '_' . date('Ymd', strtotime($fFin));
                        $filePath        = $outputFolder . DIRECTORY_SEPARATOR . $fileName . '.xls';

                        $cantHojas = count($dataKx['productos']) + (!empty($dataKx['es_cascara']) ? 2 : 1);
                        $this->line("   -> [2/2] Generando y guardando archivo Excel .xls ({$cantHojas} hojas)...");
                        $this->escribirExcelKardex($filePath, $dataKx);

                        $archivosGenerados[] = $filePath;
                        $totalExitosos++;
                        $duration = round(microtime(true) - $startTime, 2);
                        $this->info("   [OK] Guardado con éxito: {$fileName}.xls ({$duration}s)");
                    } catch (Throwable $e) {
                        $totalErrores++;
                        $this->error('   [X] Error: ' . $e->getMessage());
                        Log::error("Error descargando reporte de kardex [{$nomEmpresa} - {$nomCentro} - {$codProceso}]: " . $e->getMessage(), [
                            'exception' => $e,
                        ]);
                    }
                }
            }
        }

        $subcarpeta = (string) config('reportes_costos.subcarpetas.kardex', 'reportes_kardex');
        $resSync    = $this->dr_sincronizar_dropbox($archivosGenerados, $subcarpeta, $fechaCarpeta);

        $this->line('');
        $this->info('==========================================================================');
        $this->info(' DESCARGA MASIVA DE REPORTES DE KARDEX FINALIZADA');
        $this->info(" Total Solicitados : {$totalCombinaciones}");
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

    /** Escribe el libro multi-hoja de Kardex: 1 hoja por producto + SOLES/KG o RESUMEN. */
    private function escribirExcelKardex(string $filePath, array $data): void
    {
        $xls   = new ExcelSpreadsheetXmlWriter($filePath);
        $meses = $this->dr_meses_es();

        $widthsProd = [14, 14, 16, 18, 18, 28, 45, 16, 18, 15, 32, 14, 14, 16, 14, 14, 16, 14, 14, 16];
        $subHdrProd = [
            'MES', 'FECHA', 'CENTRO', 'DOCUMENTO', 'N PROCESO', 'OPERACION', 'PRODUCTO', 'LOTE',
            'ORDEN COMPRA', 'RUC', 'CLIENTE',
            'CANTIDAD', 'COSTO UNITARIO', 'COSTO TOTAL',
            'CANTIDAD', 'COSTO UNITARIO', 'COSTO TOTAL',
            'CANTIDAD', 'COSTO UNITARIO', 'COSTO TOTAL',
        ];

        // 1. Una hoja por producto
        foreach ($data['productos'] ?? [] as $prod) {
            $nombreHoja = (string) ($prod['hoja'] ?: ($prod['nom_producto'] ?: $prod['cod_producto']));
            $xls->beginSheet($nombreHoja, $widthsProd);

            $xls->addRow([
                ExcelSpreadsheetXmlWriter::str('DATOS', 'header', 10, 0),
                ExcelSpreadsheetXmlWriter::str('PRODUCCION', 'header', 2, 0),
                ExcelSpreadsheetXmlWriter::str('SALIDAS', 'header', 2, 0),
                ExcelSpreadsheetXmlWriter::str('INVENTARIO', 'header', 2, 0),
            ], 22);

            $xls->addRow(array_map(fn ($h) => ExcelSpreadsheetXmlWriter::str($h, 'subheader'), $subHdrProd), 22);

            foreach ($prod['filas'] ?? [] as $f) {
                $esApertura = (($f['OPERACION'] ?? '') === 'APERTURA' || ($f['MES'] ?? '') === 'APERTURA');
                $styTxt     = $esApertura ? 'subtotal' : 'text';
                $styNum     = $esApertura ? 'subtotal_num2' : 'num4';

                $xls->addRow([
                    ExcelSpreadsheetXmlWriter::str($f['MES'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($f['FECHA'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($f['CENTRO'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($f['DOCUMENTO'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($f['N_PROCESO'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($f['OPERACION'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($f['PRODUCTO'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($f['LOTE'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($f['ORDEN_COMPRA'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($f['RUC'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($f['CLIENTE'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::num($f['ENT_CANT'] ?? null, $styNum),
                    ExcelSpreadsheetXmlWriter::num($f['ENT_CU'] ?? null, $styNum),
                    ExcelSpreadsheetXmlWriter::num($f['ENT_TOT'] ?? null, $styNum),
                    ExcelSpreadsheetXmlWriter::num($f['SAL_CANT'] ?? null, $styNum),
                    ExcelSpreadsheetXmlWriter::num($f['SAL_CU'] ?? null, $styNum),
                    ExcelSpreadsheetXmlWriter::num($f['SAL_TOT'] ?? null, $styNum),
                    ExcelSpreadsheetXmlWriter::num($f['INV_CANT'] ?? 0, $styNum),
                    ExcelSpreadsheetXmlWriter::num($f['INV_CU'] ?? 0, $styNum),
                    ExcelSpreadsheetXmlWriter::num($f['INV_TOT'] ?? 0, $styNum),
                ]);
            }

            $xls->endSheet();
        }

        // 2. Hojas de resumen (SOLES + KG para Cáscara, o RESUMEN para PT)
        $hojasResumen = !empty($data['es_cascara'])
            ? [
                ['SOLES', $data['resumen_soles'] ?? []],
                ['KG', $data['resumen_kg'] ?? []],
            ]
            : [
                ['RESUMEN', $data['resumen_pt'] ?? []],
            ];

        $widthsRes = [28, 34, 15, 15, 15, 15, 15, 15, 15, 15, 15, 15, 15, 15];

        foreach ($hojasResumen as [$nomHoja, $filasRes]) {
            $xls->beginSheet($nomHoja, $widthsRes);

            $hdr = [
                ExcelSpreadsheetXmlWriter::str('Concepto', 'header'),
                ExcelSpreadsheetXmlWriter::str('Producto / Variedad', 'header'),
            ];
            for ($i = 1; $i <= 12; $i++) {
                $hdr[] = ExcelSpreadsheetXmlWriter::str($meses[$i], 'header');
            }
            $xls->addRow($hdr, 22);

            foreach ($filasRes as $r) {
                $tipo    = $r['_tipo'] ?? 'item';
                $estados = $r['_estados'] ?? [];

                $styTxt = match ($tipo) {
                    'seccion'  => 'section',
                    'if_saldo' => 'subtotal',
                    'saldo_db' => 'label_bold',
                    default    => 'text',
                };

                $cells = [
                    ExcelSpreadsheetXmlWriter::str($r['concepto'] ?? '', $styTxt),
                    ExcelSpreadsheetXmlWriter::str($r['producto'] ?? '', $styTxt),
                ];

                for ($i = 1; $i <= 12; $i++) {
                    $val = $r['m' . $i] ?? null;
                    $est = $estados['m' . $i] ?? '';
                    $sty = match ($est) {
                        'ok'    => 'ok_num4',
                        'error' => 'error_num4',
                        default => ($tipo === 'seccion' ? 'section' : ($tipo === 'if_saldo' ? 'subtotal_num2' : 'num4')),
                    };

                    $cells[] = $val !== null
                        ? ExcelSpreadsheetXmlWriter::num($val, $sty)
                        : ExcelSpreadsheetXmlWriter::str($tipo === 'seccion' ? '' : '-', $styTxt);
                }

                $xls->addRow($cells);
            }

            $xls->endSheet();
        }

        $xls->close();
    }

    /** Escribe la hoja de Materiales Auxiliares (35 columnas, paridad con excel_mataux.blade.php). */
    private function escribirExcelMatAux(string $filePath, array $data): void
    {
        $xls   = new ExcelSpreadsheetXmlWriter($filePath);
        $meses = $this->dr_meses_mayus();

        $widths = [16, 16, 14, 14, 18, 36, 14, 34, 13, 13, 14];
        for ($i = 0; $i < 24; $i++) {
            $widths[] = 13;
        }

        $xls->beginSheet('MATERIALES AUXILIARES', $widths);

        $hdr1 = [
            ExcelSpreadsheetXmlWriter::str('DATOS', 'header', 7, 0),
            ExcelSpreadsheetXmlWriter::str('Ingresos', 'header_green', 2, 0),
        ];
        for ($i = 1; $i <= 12; $i++) {
            $hdr1[] = ExcelSpreadsheetXmlWriter::str($meses[$i], 'header_green', 1, 0);
        }
        $xls->addRow($hdr1, 22);

        $hdr2 = [];
        foreach (['OBSERVACIÓN', 'CENTRO', 'FECHA', 'GLOSA', 'NRO DOCUMENTO', 'NOMBRE REF', 'RUC', 'DESCRIPCIÓN', 'Cantidad', 'Costo', 'Entrada'] as $h) {
            $hdr2[] = ExcelSpreadsheetXmlWriter::str($h, 'subheader');
        }
        for ($i = 1; $i <= 12; $i++) {
            $hdr2[] = ExcelSpreadsheetXmlWriter::str('Cantidad', 'subheader');
            $hdr2[] = ExcelSpreadsheetXmlWriter::str('Costo', 'subheader');
        }
        $xls->addRow($hdr2, 20);

        foreach ($data['filas'] ?? [] as $r) {
            $cells = [
                ExcelSpreadsheetXmlWriter::str($r['OBSERVACION'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['CENTRO'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['FECHA'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['GLOSA'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['NRO_DOCUMENTO'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['NOMBRE_REF'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['RUC'] ?? ''),
                ExcelSpreadsheetXmlWriter::str($r['DESCRIPCION'] ?? ''),
                ExcelSpreadsheetXmlWriter::num($r['ING_CANT'] ?? 0, 'num4'),
                ExcelSpreadsheetXmlWriter::num($r['ING_COSTO'] ?? 0, 'num4'),
                ExcelSpreadsheetXmlWriter::num($r['ING_ENTRADA'] ?? 0, 'num4'),
            ];

            for ($i = 1; $i <= 12; $i++) {
                $cells[] = ExcelSpreadsheetXmlWriter::num($r['cant_' . $i] ?? null, 'num4');
                $cells[] = ExcelSpreadsheetXmlWriter::num($r['costo_' . $i] ?? null, 'num4');
            }

            $xls->addRow($cells);
        }

        $xls->endSheet();
        $xls->close();
    }
}
