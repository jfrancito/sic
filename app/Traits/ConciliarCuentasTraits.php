<?php

namespace App\Traits;

use App\Models\GvyConciliacionCuenta;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lógica de negocio y consultas para Gestión de Conciliar Cuentas (Gvy).
 */
trait ConciliarCuentasTraits
{
    /**
     * Inserta un registro importado en WEB.gvy_conciliacion_cuentas.
     */
    public function gvy_guardar_conciliacion(array $data, string $codEmpresa, string $ahora): GvyConciliacionCuenta
    {
        $registro           = new GvyConciliacionCuenta();
        $registro->COD_EMPR = $codEmpresa;
        $registro->DIA_AS   = isset($data['dia_as']) ? trim((string) $data['dia_as']) : null;
        $registro->MES_AS   = isset($data['mes_as']) ? trim((string) $data['mes_as']) : null;
        $registro->ANO_AS   = isset($data['ano_as']) ? trim((string) $data['ano_as']) : null;
        $registro->COMPRO   = isset($data['compro']) ? trim((string) $data['compro']) : null;
        $registro->ORIGEN   = isset($data['origen']) ? trim((string) $data['origen']) : null;
        $registro->CUENTA   = isset($data['cuenta']) ? trim((string) $data['cuenta']) : null;
        $registro->CCOSTO   = (isset($data['ccosto']) && trim((string) $data['ccosto']) !== '') ? trim((string) $data['ccosto']) : null;
        $registro->CODDOC   = isset($data['coddoc']) ? trim((string) $data['coddoc']) : null;
        $registro->NRODOC   = isset($data['nrodoc']) ? trim((string) $data['nrodoc']) : null;
        $registro->DOCREF   = isset($data['docref']) ? trim((string) $data['docref']) : null;
        $registro->NROREF   = isset($data['nroref']) ? trim((string) $data['nroref']) : null;

        $fvenciRaw = $data['fvenci'] ?? ($data['fvencl'] ?? null);
        $registro->FVENCI = $this->gvy_parsear_fecha_sql($fvenciRaw);

        $registro->IDREFE     = isset($data['idrefe']) ? trim((string) $data['idrefe']) : null;
        $registro->NOMREF     = isset($data['nomref']) ? trim((string) $data['nomref']) : null;
        $registro->RUCREF     = isset($data['rucref']) ? trim((string) $data['rucref']) : null;
        $registro->GLOSA      = isset($data['glosa']) ? trim((string) $data['glosa']) : null;
        $registro->TMOVIM     = isset($data['tmovim']) ? trim((string) $data['tmovim']) : null;
        $registro->DEBE       = (isset($data['debe']) && is_numeric($data['debe'])) ? (float) $data['debe'] : 0;
        $registro->HABER      = (isset($data['haber']) && is_numeric($data['haber'])) ? (float) $data['haber'] : 0;
        $registro->FEC_CREATE = $ahora;
        $registro->save();

        return $registro;
    }

    /**
     * Lista los registros cargados desde Excel para la empresa en sesión.
     */
    public function gvy_listar_conciliacion(?string $codEmpresa = null): array
    {
        $codEmpresa = $codEmpresa ?? Session::get('empresa')->COD_EMPR;

        return GvyConciliacionCuenta::where('COD_EMPR', '=', $codEmpresa)
            ->orderBy('FEC_CREATE', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'ANO_AS' => $item->ANO_AS,
                    'COMPRO' => $item->COMPRO,
                    'ORIGEN' => $item->ORIGEN,
                    'CUENTA' => $item->CUENTA,
                    'CCOSTO' => $item->CCOSTO,
                    'CODDOC' => $item->CODDOC,
                    'NRODOC' => $item->NRODOC,
                    'DOCREF' => $item->DOCREF,
                    'NROREF' => $item->NROREF,
                    'FVENCI' => $item->FVENCI,
                    'IDREFE' => $item->IDREFE,
                    'NOMREF' => $item->NOMREF,
                    'RUCREF' => $item->RUCREF,
                    'GLOSA'  => $item->GLOSA,
                    'TMOVIM' => $item->TMOVIM,
                    'DEBE'   => is_numeric($item->DEBE) ? (float) $item->DEBE : 0,
                    'HABER'  => is_numeric($item->HABER) ? (float) $item->HABER : 0,
                ];
            })
            ->values()
            ->toArray();
    }

    /**
     * Obtiene el reporte unificado SIC vs SIEMPRESOFT.
     */
    public function gvy_obtener_conciliacion_unificada(?string $codEmpresa = null): array
    {
        $codEmpresa = $codEmpresa ?? Session::get('empresa')->COD_EMPR;

        $query = "
            SELECT
                -- DATA SIC (WEB.asientos)
                A.RUC AS SIC_RUC,
                A.CLIENTE AS SIC_CLIENTE,
                A.FECHA AS SIC_FECHA,
                A.NROREF AS SIC_NROREF,
                A.DEBE_SISTEMA AS SIC_DEBE,
                A.HABER_SISTEMA AS SIC_HABER,

                -- DATA SIEMPRESOFT (WEB.gvy_conciliacion)
                E.RUC AS SIEMPRESOFT_RUC,
                E.CLIENTE AS SIEMPRESOFT_CLIENTE,
                E.FECHA AS SIEMPRESOFT_FECHA,
                E.NROREF AS SIEMPRESOFT_NROREF,
                E.DEBE_EXCEL AS SIEMPRESOFT_DEBE,
                E.HABER_EXCEL AS SIEMPRESOFT_HABER,
                E.GLOSA AS SIEMPRESOFT_GLOSA,

                -- Diferencias (Monto SIC - Monto SIEMPRESOFT)
                (ISNULL(A.DEBE_SISTEMA, 0) - ISNULL(E.DEBE_EXCEL, 0)) AS DIF_DEBE,
                (ISNULL(A.HABER_SISTEMA, 0) - ISNULL(E.HABER_EXCEL, 0)) AS DIF_HABER,

                -- Estado para estilar en la vista
                CASE
                    WHEN A.NROREF IS NOT NULL AND E.NROREF IS NOT NULL THEN 'COINCIDE'
                    WHEN A.NROREF IS NOT NULL AND E.NROREF IS NULL THEN 'SOLO_SIC'
                    WHEN A.NROREF IS NULL AND E.NROREF IS NOT NULL THEN 'SOLO_SIEMPRESOFT'
                    ELSE 'DESCONOCIDO'
                END AS ESTADO

            FROM (
                SELECT EMP.NRO_DOCUMENTO AS RUC, EMP.NOM_EMPR AS CLIENTE, ASI.FEC_ASIENTO AS FECHA,
                ASI.NRO_SERIE+'-'+RIGHT(REPLICATE('0', 7) + ISNULL(LTRIM(RTRIM(ASI.NRO_DOC)), ''), 7) AS NROREF,
                CAST(ASI.CAN_TOTAL_DEBE AS DECIMAL(18,2)) AS DEBE_SISTEMA,
                CAST(ASI.CAN_TOTAL_HABER AS DECIMAL(18,2)) AS HABER_SISTEMA
                FROM WEB.asientos ASI (NOLOCK)
                LEFT JOIN STD.EMPRESA EMP (NOLOCK) ON ASI.COD_EMPR_CLI = EMP.COD_EMPR
                WHERE YEAR(ASI.FEC_ASIENTO)=2026 AND MONTH(ASI.FEC_ASIENTO) IN (1,2)
                AND ASI.COD_CATEGORIA_TIPO_ASIENTO = 'TAS0000000000004'
                AND ASI.COD_CATEGORIA_ESTADO_ASIENTO = 'IACHTE0000000025'
            ) A
            FULL OUTER JOIN (
                SELECT GVY.RUCREF AS RUC, GVY.NOMREF AS CLIENTE,
                (GVY.ANO_AS+'-'+GVY.MES_AS+'-'+GVY.DIA_AS) AS FECHA,
                GVY.NROREF, CAST(GVY.DEBE AS DECIMAL(18,2)) AS DEBE_EXCEL,
                CAST(GVY.HABER AS DECIMAL(18,2)) AS HABER_EXCEL, GVY.GLOSA
                FROM [WEB].[gvy_conciliacion_cuentas] GVY
                WHERE GVY.COD_EMPR = ?
            ) E ON A.RUC = E.RUC AND A.NROREF = E.NROREF
            ORDER BY ESTADO ASC, COALESCE(A.NROREF, E.NROREF) ASC
        ";

        $rows = DB::connection('sqlsrv')->select($query, [$codEmpresa]);

        return array_map(function ($item) {
            $rucValor = !empty($item->SIC_RUC) ? $item->SIC_RUC : $item->SIEMPRESOFT_RUC;
            return [
                'SIC_RUC'             => $item->SIC_RUC,
                'SIC_CLIENTE'         => $item->SIC_CLIENTE,
                'SIC_FECHA'           => $item->SIC_FECHA,
                'SIC_NROREF'          => $item->SIC_NROREF,
                'SIC_DEBE'            => $item->SIC_DEBE !== null ? (float) $item->SIC_DEBE : null,
                'SIC_HABER'           => $item->SIC_HABER !== null ? (float) $item->SIC_HABER : null,
                'SIEMPRESOFT_RUC'     => $item->SIEMPRESOFT_RUC,
                'SIEMPRESOFT_CLIENTE' => $item->SIEMPRESOFT_CLIENTE,
                'SIEMPRESOFT_FECHA'   => $item->SIEMPRESOFT_FECHA,
                'SIEMPRESOFT_NROREF'  => $item->SIEMPRESOFT_NROREF,
                'SIEMPRESOFT_DEBE'    => $item->SIEMPRESOFT_DEBE !== null ? (float) $item->SIEMPRESOFT_DEBE : null,
                'SIEMPRESOFT_HABER'   => $item->SIEMPRESOFT_HABER !== null ? (float) $item->SIEMPRESOFT_HABER : null,
                'SIEMPRESOFT_GLOSA'   => $item->SIEMPRESOFT_GLOSA,
                'DIF_DEBE'            => (float) ($item->DIF_DEBE ?? 0),
                'DIF_HABER'           => (float) ($item->DIF_HABER ?? 0),
                'ESTADO'              => $item->ESTADO,
                '_RUC'                => trim((string) ($rucValor ?? '')),
            ];
        }, $rows);
    }

    /**
     * Lee un archivo .xlsx o .csv y devuelve filas asociativas con cabeceras normalizadas.
     */
    public function gvy_leer_archivo_excel(string $path, string $extension): array
    {
        $ext = strtolower($extension);
        if ($ext === 'csv' || $ext === 'txt') {
            return $this->gvy_leer_csv($path);
        }

        return $this->gvy_leer_xlsx($path);
    }

    /**
     * Lee un archivo CSV (soporta coma y punto y coma).
     */
    private function gvy_leer_csv(string $path): array
    {
        $filas = [];
        if (($handle = fopen($path, 'r')) === false) {
            return [];
        }

        $headers = null;
        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            if (count($row) === 1 && strpos((string) $row[0], ';') !== false) {
                $row = str_getcsv((string) $row[0], ';');
            }
            if ($headers === null) {
                $headers = array_map(fn ($h) => $this->gvy_normalizar_cabecera((string) $h), $row);
                continue;
            }
            $assoc = [];
            foreach ($headers as $idx => $h) {
                if ($h !== '') {
                    $assoc[$h] = $row[$idx] ?? null;
                }
            }
            if (!empty(array_filter($assoc, fn ($v) => $v !== null && trim((string) $v) !== ''))) {
                $filas[] = $assoc;
            }
        }
        fclose($handle);

        return $filas;
    }

    /**
     * Lee un archivo XLSX nativamente con ZipArchive + SimpleXML.
     */
    private function gvy_leer_xlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo Excel (.xlsx).');
        }

        $sharedStrings = [];
        $sharedXml     = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $xml = new SimpleXMLElement($sharedXml);
            foreach ($xml->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string) $si->t;
                } else {
                    $texto = '';
                    foreach ($si->r as $r) {
                        $texto .= (string) $r->t;
                    }
                    $sharedStrings[] = $texto;
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $sheet   = new SimpleXMLElement($sheetXml);
        $rawRows = [];

        foreach ($sheet->sheetData->row as $row) {
            $fila = [];
            foreach ($row->c as $c) {
                $ref   = (string) $c['r'];
                $col   = preg_replace('/[0-9]+/', '', $ref);
                $idx   = $this->gvy_columna_a_indice($col);
                $tipo  = (string) $c['t'];
                $valor = isset($c->v) ? (string) $c->v : '';

                if ($tipo === 's' && isset($sharedStrings[(int) $valor])) {
                    $valor = $sharedStrings[(int) $valor];
                } elseif ($tipo === 'inlineStr' && isset($c->is->t)) {
                    $valor = (string) $c->is->t;
                }

                $fila[$idx] = $valor;
            }
            if (!empty($fila)) {
                $rawRows[] = $fila;
            }
        }

        if (count($rawRows) < 2) {
            return [];
        }

        $headers = [];
        foreach ($rawRows[0] as $idx => $h) {
            $headers[$idx] = $this->gvy_normalizar_cabecera((string) $h);
        }

        $resultado = [];
        for ($i = 1; $i < count($rawRows); $i++) {
            $assoc = [];
            foreach ($headers as $idx => $h) {
                if ($h !== '') {
                    $assoc[$h] = $rawRows[$i][$idx] ?? null;
                }
            }
            if (!empty(array_filter($assoc, fn ($v) => $v !== null && trim((string) $v) !== ''))) {
                $resultado[] = $assoc;
            }
        }

        return $resultado;
    }

    /**
     * Convierte columna Excel (A, B, AA) a índice entero base 0.
     */
    private function gvy_columna_a_indice(string $col): int
    {
        $col = strtoupper($col);
        $num = 0;
        for ($i = 0; $i < strlen($col); $i++) {
            $num = $num * 26 + (ord($col[$i]) - ord('A') + 1);
        }
        return $num - 1;
    }

    /**
     * Normaliza nombres de cabecera a snake_case ASCII.
     */
    private function gvy_normalizar_cabecera(string $texto): string
    {
        $texto = preg_replace('/^\xEF\xBB\xBF/', '', $texto);
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $texto = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'n'], $texto);
        $texto = preg_replace('/[^a-z0-9]+/', '_', $texto);
        return trim((string) $texto, '_');
    }

    /**
     * Convierte una fecha Excel serial o cadena a formato seguro SQL Server (Ymd H:i:s).
     */
    private function gvy_parsear_fecha_sql($valor): ?string
    {
        if ($valor === null || trim((string) $valor) === '') {
            return null;
        }
        if (is_numeric($valor)) {
            $serial = (float) $valor;
            if ($serial > 20000) {
                $ts = (int) round(($serial - 25569) * 86400);
                return gmdate('Ymd H:i:s', $ts);
            }
        }
        try {
            return Carbon::parse(str_replace('/', '-', trim((string) $valor)))->format('Ymd H:i:s');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
