<?php

namespace App\Traits;

use App\Models\ConPeriodo;
use App\Models\PlanContable;
use Illuminate\Support\Facades\DB;
use PDO;
use ZipArchive;

/**
 * Lógica de datos exclusiva de la opción "Estado de Situación Financiera Nava" (reporte-sf-nava).
 */
trait SituacionFinancieraNavaTraits
{
    /**
     * Años con plan contable activo para la empresa.
     */
    private function sfn_array_anio_cuentas_contable(string $empresaId): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->groupBy('anio')
            ->orderBy('anio', 'desc')
            ->pluck('anio', 'anio')
            ->toArray();
    }

    /**
     * Combo de periodos por año y empresa.
     */
    private function sfn_combo_periodo_xanio_xempresa(string $anio, string $empresaId): array
    {
        if (trim($anio) === '') {
            return ['' => 'SELECCIONE OPCION'];
        }

        $periodos = ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'desc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return $this->gn_combo_array('SELECCIONE OPCION', '', $periodos);
    }

    /**
     * Ejecuta SP WEB.GENERAR_ESTADO_FINANCIERO_AUXILIAR.
     */
    private function sfn_generar_estado_situacion_financiera(string $codEmpresa, string $periodos, string $indicador): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.GENERAR_ESTADO_FINANCIERO_AUXILIAR
            @CADENA_PERIODO = ?,
            @COD_EMPRESA = ?,
            @TIPO_REPORTE = ?');
        $stmt->bindParam(1, $periodos, PDO::PARAM_STR);
        $stmt->bindParam(2, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $indicador, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Ejecuta SP WEB.ESTADO_DE_RESULTADOS.
     */
    private function sfn_generar_estado_resultado(string $codEmpresa, string $periodos, string $clase, string $indicador): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare('SET NOCOUNT ON;EXEC WEB.ESTADO_DE_RESULTADOS
            @CADENA_PERIODO = ?,
            @COD_EMPRESA = ?,
            @CLASE_REPORTE = ?,
            @TIPO_REPORTE = ?');
        $stmt->bindParam(1, $periodos, PDO::PARAM_STR);
        $stmt->bindParam(2, $codEmpresa, PDO::PARAM_STR);
        $stmt->bindParam(3, $clase, PDO::PARAM_STR);
        $stmt->bindParam(4, $indicador, PDO::PARAM_STR);
        $stmt->execute();

        $rows = [];
        do {
            if ($stmt->columnCount() > 0) {
                $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if ($res) {
                    $rows = $res;
                    break;
                }
            }
        } while ($stmt->nextRowset());

        return $rows;
    }

    /**
     * Lee el Excel (.xlsx) subido para SF Nava (columna C = nombre, columna E = monto)
     * usando ZipArchive + SimpleXML sin depender de Maatwebsite\Excel.
     */
    private function sfn_leer_excel_nava(string $path, string $extension): array
    {
        $ext = strtolower(trim($extension));
        $filas = [];

        if ($ext === 'csv') {
            if (($handle = fopen($path, 'r')) !== false) {
                while (($data = fgetcsv($handle, 0, ',')) !== false) {
                    $filas[] = $data;
                }
                fclose($handle);
            }
        } elseif ($ext === 'xlsx') {
            $zip = new ZipArchive();
            if ($zip->open($path) !== true) {
                throw new \RuntimeException('No se pudo abrir el archivo Excel (.xlsx).');
            }

            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $xml = @simplexml_load_string($sharedXml);
                if ($xml !== false) {
                    foreach ($xml->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } elseif (isset($si->r)) {
                            $text = '';
                            foreach ($si->r as $r) {
                                $text .= (string) $r->t;
                            }
                            $sharedStrings[] = $text;
                        } else {
                            $sharedStrings[] = '';
                        }
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = $zip->getNameIndex($i);
                    if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                        $sheetXml = $zip->getFromName($name);
                        break;
                    }
                }
            }
            $zip->close();

            if ($sheetXml === false) {
                throw new \RuntimeException('No se encontró ninguna hoja en el archivo .xlsx.');
            }

            $sheet = @simplexml_load_string($sheetXml);
            if ($sheet === false || !isset($sheet->sheetData)) {
                throw new \RuntimeException('Contenido XML de Excel no válido.');
            }

            foreach ($sheet->sheetData->row as $row) {
                $rowData = [];
                $maxCol  = -1;
                foreach ($row->c as $cell) {
                    $ref    = (string) $cell['r'];
                    $colIdx = $this->sfn_col_letters_to_index(preg_replace('/\d+/', '', $ref));
                    if ($colIdx > $maxCol) {
                        $maxCol = $colIdx;
                    }

                    $type = (string) $cell['t'];
                    if ($type === 's') {
                        $val = $sharedStrings[(int) $cell->v] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $val = isset($cell->is->t) ? (string) $cell->is->t : '';
                    } else {
                        $val = isset($cell->v) ? (string) $cell->v : '';
                    }
                    $rowData[$colIdx] = $val;
                }

                if ($maxCol >= 0) {
                    $normalized = [];
                    for ($c = 0; $c <= $maxCol; $c++) {
                        $normalized[] = $rowData[$c] ?? '';
                    }
                    $filas[] = $normalized;
                }
            }
        } else {
            throw new \RuntimeException('Formato no soportado. Suba un archivo .xlsx o .csv.');
        }

        $dataExcel     = [];
        $fullDataExcel = [];

        foreach ($filas as $fila) {
            $nombre = isset($fila[2]) ? trim((string) $fila[2]) : '';
            $monto  = isset($fila[4]) ? (float) str_replace(',', '', (string) $fila[4]) : 0.0;

            if ($nombre !== '' && $nombre !== '0') {
                $upperNombre = mb_strtoupper($nombre, 'UTF-8');
                $dataExcel[$upperNombre] = $monto;
                $fullDataExcel[] = [
                    'NOMBRE' => $nombre,
                    'MONTO'  => round($monto, 4),
                ];
            }
        }

        return [
            'map'  => $dataExcel,
            'full' => $fullDataExcel,
        ];
    }

    /**
     * Convierte letras de columna Excel (A..Z, AA..) a índice base 0.
     */
    private function sfn_col_letters_to_index(string $letters): int
    {
        $letters = strtoupper($letters);
        $index   = 0;
        $len     = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $index - 1);
    }

    /**
     * Obtiene los periodos en rango y la cadena SQL 'P1','P2'...
     */
    private function sfn_obtener_periodos_rango(string $empresaId, string $anio, string $periodoInicioId, string $periodoFinId): array
    {
        $pIni = ConPeriodo::where('COD_PERIODO', '=', $periodoInicioId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();
        $pFin = ConPeriodo::where('COD_PERIODO', '=', $periodoFinId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$pIni || !$pFin) {
            return ['periodos' => collect(), 'cadena' => ''];
        }

        $listaPeriodos = ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_MES', '>=', $pIni->COD_MES)
            ->where('COD_MES', '<=', $pFin->COD_MES)
            ->orderBy('COD_PERIODO', 'ASC')
            ->get();

        $codigos = $listaPeriodos->pluck('COD_PERIODO')->toArray();
        $cadena  = count($codigos) > 0 ? ("'" . implode("','", $codigos) . "'") : '';

        return [
            'periodos' => $listaPeriodos,
            'cadena'   => $cadena,
        ];
    }

    /**
     * Transforma las filas del SP de Situación Financiera en filas estructuradas para Tabulator.
     */
    private function sfn_formatear_filas_reporte(array $listaCuentaContable, $listaPeriodos, array $dataExcel, string $reporte): array
    {
        $cabsPermitidas = ($reporte === 'DETALLADO')
            ? ['B', 'C', 'D', 'E', 'F', 'G', 'H']
            : ['B', 'C', 'D', 'F', 'G', 'H'];

        $cabsConMonto = ($reporte === 'DETALLADO')
            ? ['D', 'E', 'F', 'G', 'H']
            : ['D', 'F', 'G', 'H'];

        $rows = [];
        foreach ($listaCuentaContable as $cuentacontable) {
            $indCab = trim((string) ($cuentacontable['IND_CAB'] ?? ''));
            if (!in_array($indCab, $cabsPermitidas, true)) {
                continue;
            }

            $titulo = trim((string) ($cuentacontable['TITULO'] ?? ''));
            $tituloUpper = mb_strtoupper($titulo, 'UTF-8');
            $montoExcel = array_key_exists($tituloUpper, $dataExcel) ? $dataExcel[$tituloUpper] : null;

            $fila = [
                'IND_CAB'     => $indCab,
                'TITULO'      => $titulo,
                'MATCH_EXCEL' => !is_null($montoExcel),
            ];

            $totalRow = 0.0;
            $tieneMontos = in_array($indCab, $cabsConMonto, true);

            foreach ($listaPeriodos as $periodo) {
                $cod = $periodo->COD_PERIODO;
                if ($tieneMontos) {
                    $val = (float) ($cuentacontable[$cod] ?? 0);
                    $fila[$cod] = round($val, 4);
                    $totalRow += $val;
                } else {
                    $fila[$cod] = null;
                }
            }

            $fila['TOTAL'] = $tieneMontos ? round($totalRow, 4) : null;
            $fila['EXCEL'] = ($tieneMontos && !is_null($montoExcel)) ? round((float) $montoExcel, 4) : null;

            $rows[] = $fila;
        }

        return $rows;
    }
}
