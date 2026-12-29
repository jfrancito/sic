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
 * DescargarReporteValidacionCommand
 * Descarga masiva en Excel (.xls) de los reportes de Validación de Costo de Producción
 * por empresa, proceso y centro.
 * Migrado desde meta/app/Console/Commands/DescargarReporteValidacionCommand.php.
 */
class DescargarReporteValidacionCommand extends Command
{
    use CostoProduccionTraits;
    use DescargarReporteHelpersTrait;

    protected $signature = 'kardex:descargar-reporte-validacion
                            {--desde= : Fecha inicio DD-MM-YYYY o YYYY-MM-DD (opcional, default 01-01-año actual)}
                            {--hasta= : Fecha fin DD-MM-YYYY o YYYY-MM-DD (opcional, default 31-08-año actual)}
                            {--empresa= : Código o nombre de empresa (opcional, por defecto procesa Internacional y Comercial)}
                            {--proceso= : Proceso específico a filtrar (opcional)}
                            {--centro= : Centro específico a filtrar (opcional)}
                            {--output= : Carpeta de destino personalizada donde guardar los archivos .xls}
                            {--dropbox-dir= : Ruta base destino Dropbox/UNC (sobrescribe REPORTES_DROPBOX_BASE_PATH)}
                            {--no-sync : Omite la copia automática hacia la carpeta de Dropbox en 10.1.0.201}';

    protected $description = 'Descarga masiva de reportes de Validación de Costo de Producción en Excel por cada Proceso y Centro';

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
            $outputFolder = $this->dr_asegurar_carpeta($outputOption, 'reportes_validacion_costo');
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
        $this->info(' INICIANDO DESCARGA MASIVA DE REPORTES DE VALIDACIÓN DE COSTO (EXCEL)');
        $this->info(' Opción      : gestion-ple-kardex-envases (Validación de Costo)');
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
                    $this->line('   -> [1/2] Consultando base de datos y calculando datos de validación...');
                    $startTime = microtime(true);

                    try {
                        $codCentroParam = ($codCentro === 'TOD') ? '' : $codCentro;
                        $data           = $this->cp_obtener_validacion($fIni, $fFin, $codEmpr, $codCentroParam, $codProceso);
                        $tablas         = $data['tablas'] ?? [];

                        $tieneMovimientos = (
                            !empty($data['ls_productos'])
                            || !empty($tablas['inventario_inicial'])
                            || !empty($tablas['produccion'])
                            || !empty($tablas['otros_ingresos'])
                        );

                        if (!$tieneMovimientos) {
                            $totalOmitidos++;
                            $duration = round(microtime(true) - $startTime, 2);
                            $this->warn("   -> Sin movimientos para [{$codProceso} - {$nomCentro}]. Omitiendo generación. ({$duration}s)");
                            continue;
                        }

                        $nomCentroClean  = $this->dr_limpiar_segmento_archivo($nomCentro);
                        $nomEmpresaClean = $this->dr_nombre_empresa_archivo($codEmpr);
                        $fileName        = 'Reporte_Validacion_' . $nomEmpresaClean . '_' . $codProceso . '_' . $nomCentroClean . '_' . date('Ymd', strtotime($fIni)) . '_' . date('Ymd', strtotime($fFin));
                        $filePath        = $outputFolder . DIRECTORY_SEPARATOR . $fileName . '.xls';

                        $this->line('   -> [2/2] Generando y guardando archivo Excel .xls...');
                        $this->escribirExcelValidacion($filePath, $tablas);

                        $archivosGenerados[] = $filePath;
                        $totalExitosos++;
                        $duration = round(microtime(true) - $startTime, 2);
                        $this->info("   [OK] Guardado con éxito: {$fileName}.xls ({$duration}s)");
                    } catch (Throwable $e) {
                        $totalErrores++;
                        $this->error('   [X] Error: ' . $e->getMessage());
                        Log::error("Error descargando reporte validacion [{$nomEmpresa} - {$codProceso} - {$nomCentro}]: " . $e->getMessage(), [
                            'exception' => $e,
                        ]);
                    }
                }
            }
        }

        $subcarpeta = (string) config('reportes_costos.subcarpetas.validacion', 'reportes_validacion_costo');
        $resSync    = $this->dr_sincronizar_dropbox($archivosGenerados, $subcarpeta, $fechaCarpeta);

        $this->line('');
        $this->info('==========================================================================');
        $this->info(' DESCARGA MASIVA DE VALIDACIÓN FINALIZADA');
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

    /** Escribe el libro Excel de Validación en la hoja Datos (paridad con meta y excel_validacion.blade.php). */
    private function escribirExcelValidacion(string $filePath, array $t): void
    {
        $xls   = new ExcelSpreadsheetXmlWriter($filePath);
        $meses = $this->dr_meses_es();

        $widths = [42];
        for ($i = 0; $i < 24; $i++) {
            $widths[] = 14;
        }

        $xls->beginSheet('Datos', $widths);

        // 1. Inventario Inicial
        $xls->addRow([ExcelSpreadsheetXmlWriter::str('Inventario Inicial', 'title', 2)], 22);
        $xls->addRow([
            ExcelSpreadsheetXmlWriter::str('Producto', 'header'),
            ExcelSpreadsheetXmlWriter::str('Cantidad (KG)', 'header'),
            ExcelSpreadsheetXmlWriter::str('Valor (S/.)', 'header'),
        ], 20);
        foreach ($t['inventario_inicial'] ?? [] as $r) {
            $esTot = ($r['_tipo'] ?? '') === 'total_val';
            $xls->addRow([
                ExcelSpreadsheetXmlWriter::str($r['producto'] ?? '', $esTot ? 'subtotal' : 'text'),
                ExcelSpreadsheetXmlWriter::num($r['kg'] ?? 0, $esTot ? 'subtotal_num2' : 'num2'),
                ExcelSpreadsheetXmlWriter::num($r['valor'] ?? 0, $esTot ? 'subtotal_num2' : 'num2'),
            ]);
        }
        $xls->addEmptyRow();

        // 2. Bloques de 12 meses (Kg + S/.)
        $bloquesDobles = [
            ['1.- Producción', $t['produccion'] ?? [], 'S/.'],
            ['Ingreso Transferencia Local', $t['ingreso_transferencia'] ?? [], 'S/.'],
            ['Otros Ingresos (Ajustes, etc)', $t['otros_ingresos'] ?? [], 'S/.'],
            ['2.- Productos Vendidos', $t['vendidos'] ?? [], 'Costo Venta'],
            ['4.- Inventario Final', $t['inventario_final'] ?? [], 'S/.'],
        ];

        foreach ($bloquesDobles as [$secTitulo, $filasSec, $colSub]) {
            $xls->addRow([ExcelSpreadsheetXmlWriter::str($secTitulo, 'title', 24)], 22);

            $hdr1 = [ExcelSpreadsheetXmlWriter::str('Producto', 'header', 0, 1)];
            for ($i = 1; $i <= 12; $i++) {
                $hdr1[] = ExcelSpreadsheetXmlWriter::str($meses[$i], 'header', 1, 0);
            }
            $xls->addRow($hdr1, 20);

            $hdr2 = [];
            for ($i = 1; $i <= 12; $i++) {
                $hdr2[] = ExcelSpreadsheetXmlWriter::str('Kg', 'subheader', 0, 0, $i === 1 ? 2 : null);
                $hdr2[] = ExcelSpreadsheetXmlWriter::str($colSub, 'subheader');
            }
            $xls->addRow($hdr2, 18);

            foreach ($filasSec as $r) {
                $esTot   = ($r['_tipo'] ?? '') === 'total_val';
                $styTxt  = $esTot ? 'subtotal' : 'text';
                $styNum  = $esTot ? 'subtotal_num2' : 'num2';
                $cells   = [ExcelSpreadsheetXmlWriter::str($r['producto'] ?? '', $styTxt)];
                for ($i = 1; $i <= 12; $i++) {
                    $kg      = $r['kg_' . $i] ?? null;
                    $cells[] = $kg !== null
                        ? ExcelSpreadsheetXmlWriter::num($kg, $styNum)
                        : ExcelSpreadsheetXmlWriter::str('-', $styTxt);
                    $cells[] = ExcelSpreadsheetXmlWriter::num($r['so_' . $i] ?? 0, $styNum);
                }
                $xls->addRow($cells);
            }
            $xls->addEmptyRow();
        }

        // 3. Salidas por maquila
        foreach ($t['salidas_maquila'] ?? [] as $sal) {
            $xls->addRow([ExcelSpreadsheetXmlWriter::str('Salidas: ' . ($sal['proceso'] ?? '') . ' (S/.)', 'title', 12)], 22);
            $hdr = [ExcelSpreadsheetXmlWriter::str('Producto', 'header')];
            for ($i = 1; $i <= 12; $i++) {
                $hdr[] = ExcelSpreadsheetXmlWriter::str($meses[$i], 'header');
            }
            $xls->addRow($hdr, 20);

            foreach ($sal['rows'] ?? [] as $r) {
                $esTot  = ($r['_tipo'] ?? '') === 'total_val';
                $styTxt = $esTot ? 'subtotal' : 'text';
                $styNum = $esTot ? 'subtotal_num2' : 'num2';
                $cells  = [ExcelSpreadsheetXmlWriter::str($r['producto'] ?? '', $styTxt)];
                for ($i = 1; $i <= 12; $i++) {
                    $cells[] = ExcelSpreadsheetXmlWriter::num($r['m' . $i] ?? 0, $styNum);
                }
                $xls->addRow($cells);
            }
            $xls->addEmptyRow();
        }

        // 4. Validaciones finales (Kardex vs Cálculo con semaforización)
        $validaciones = [
            ['Validación 1.- Costo de Producción según Kardex (S/.)', $t['validacion_kardex'] ?? []],
            ['Validación 2.- Según información extraída: If - Io + Sal + CV (S/.)', $t['validacion_calculo'] ?? []],
        ];

        foreach ($validaciones as [$secTitulo, $filasVal]) {
            $xls->addRow([ExcelSpreadsheetXmlWriter::str($secTitulo, 'header_green', 12)], 22);
            $hdr = [ExcelSpreadsheetXmlWriter::str('Producto', 'header_green')];
            for ($i = 1; $i <= 12; $i++) {
                $hdr[] = ExcelSpreadsheetXmlWriter::str($meses[$i], 'header_green');
            }
            $xls->addRow($hdr, 20);

            foreach ($filasVal as $r) {
                $esTot   = ($r['_tipo'] ?? '') === 'total_val';
                $estados = $r['_estados'] ?? [];
                $cells   = [ExcelSpreadsheetXmlWriter::str($r['producto'] ?? '', $esTot ? 'subtotal' : 'text')];

                for ($i = 1; $i <= 12; $i++) {
                    $est = $estados['m' . $i] ?? '';
                    $sty = match ($est) {
                        'ok'       => 'ok_num2',
                        'redondeo' => 'warn_num2',
                        'error'    => 'error_num2',
                        default    => ($esTot ? 'subtotal_num2' : 'num2'),
                    };
                    $cells[] = ExcelSpreadsheetXmlWriter::num($r['m' . $i] ?? 0, $sty);
                }
                $xls->addRow($cells);
            }
            $xls->addEmptyRow();
        }

        $xls->endSheet();
        $xls->close();
    }
}
