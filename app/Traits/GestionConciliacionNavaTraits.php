<?php

namespace App\Traits;

use App\Models\ConPeriodo;
use App\Models\PlanContable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDO;
use ZipArchive;

/**
 * Lógica de datos exclusiva de la opción "Conciliación Nava - PLE" (gestion-de-le-nava).
 */
trait GestionConciliacionNavaTraits
{
    /**
     * Años con plan contable activo para la empresa [anio => anio].
     */
    private function gcn_array_anio_cuentas_contable(string $empresaId): array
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
    private function gcn_combo_periodo_xanio_xempresa(string $anio, string $empresaId): array
    {
        if (trim($anio) === '') {
            return ['' => 'SELECCIONE OPCION'];
        }

        $periodos = ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return $this->gn_combo_array('SELECCIONE OPCION', '', $periodos);
    }

    /**
     * Asegura que exista la tabla WEB.CONCILIACION_NAVA y sus columnas auxiliares.
     */
    private function gcn_asegurar_tabla_conciliacion(): void
    {
        $sql = "
        IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[WEB].[CONCILIACION_NAVA]') AND type in (N'U'))
        BEGIN
            CREATE TABLE [WEB].[CONCILIACION_NAVA](
                [ID] [varchar](50) NOT NULL,
                [COD_EMPRESA] [varchar](50) NOT NULL,
                [ANIO] [int] NOT NULL,
                [PERIODO_ID] [varchar](50) NOT NULL,
                [TIPO_ASIENTO_ID] [varchar](50) NOT NULL,
                [COMPRO] [varchar](100) NULL,
                [FECHA] [varchar](20) NULL,
                [GLOSA] [text] NULL,
                [CODDOC] [varchar](20) NULL,
                [NRODOC] [varchar](50) NULL,
                [CODREF] [varchar](20) NULL,
                [NROREF] [varchar](50) NULL,
                [CUENTA] [varchar](50) NULL,
                [DESCRI] [text] NULL,
                [ORIGEN] [varchar](50) NULL,
                [NOMORI] [varchar](200) NULL,
                [MES_AS] [varchar](20) NULL,
                [CCOSTO] [varchar](50) NULL,
                [CODSCC] [varchar](50) NULL,
                [CODPOS] [varchar](50) NULL,
                [DEBE] [decimal](18, 2) NULL,
                [HABER] [decimal](18, 2) NULL,
                [CODSNT] [varchar](50) NULL,
                [IDCOMPRO] [varchar](100) NULL,
                [CODSUB] [varchar](50) NULL,
                [IDREFE] [varchar](100) NULL,
                [NOMREF] [varchar](200) NULL,
                [RUCREF] [varchar](20) NULL,
                [MONEDA] [varchar](10) NULL,
                [TIPCAM] [decimal](18, 4) NULL,
                [FECHAO] [varchar](20) NULL,
                [TXT_EMPRESA] [varchar](200) NULL,
                [TXT_PERIODO] [varchar](100) NULL,
                [TXT_TIPO_ASIENTO] [varchar](100) NULL,
                [FECHA_CREA] [datetime] NULL,
                [USUARIO_CREA] [varchar](50) NULL,
                CONSTRAINT [PK_CONCILIACION_NAVA] PRIMARY KEY CLUSTERED ([ID] ASC)
            )
        END";

        DB::connection('sqlsrv')->statement($sql);

        $cols = [
            'TXT_EMPRESA'      => "ALTER TABLE [WEB].[CONCILIACION_NAVA] ADD [TXT_EMPRESA] [varchar](200) NULL",
            'TXT_PERIODO'      => "ALTER TABLE [WEB].[CONCILIACION_NAVA] ADD [TXT_PERIODO] [varchar](100) NULL",
            'TXT_TIPO_ASIENTO' => "ALTER TABLE [WEB].[CONCILIACION_NAVA] ADD [TXT_TIPO_ASIENTO] [varchar](100) NULL",
        ];

        foreach ($cols as $col => $alterSql) {
            $checkSql = "IF NOT EXISTS (SELECT * FROM sys.columns WHERE object_id = OBJECT_ID(N'[WEB].[CONCILIACION_NAVA]') AND name = '{$col}') BEGIN {$alterSql} END";
            DB::connection('sqlsrv')->statement($checkSql);
        }
    }

    /**
     * Lee filas de un archivo .xlsx (ZipArchive + SimpleXML) o .csv sin depender de Maatwebsite\Excel.
     * Retorna un array de filas indexadas numéricamente [0 => colA, 1 => colB, ...].
     */
    private function gcn_leer_archivo_excel(string $path, string $extension): array
    {
        $ext = strtolower(trim($extension));

        if ($ext === 'csv') {
            $rows = [];
            if (($handle = fopen($path, 'r')) !== false) {
                while (($data = fgetcsv($handle, 0, ',')) !== false) {
                    $rows[] = $data;
                }
                fclose($handle);
            }
            return $rows;
        }

        if ($ext !== 'xlsx') {
            throw new \RuntimeException('Formato de archivo no soportado. Suba un archivo .xlsx o .csv.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo Excel (.xlsx). Verifique que no esté dañado.');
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

        // Localizar la primera hoja del libro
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
            throw new \RuntimeException('No se encontró ninguna hoja de cálculo en el archivo .xlsx.');
        }

        $sheet = @simplexml_load_string($sheetXml);
        if ($sheet === false || !isset($sheet->sheetData)) {
            throw new \RuntimeException('El contenido XML del archivo .xlsx no es válido.');
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $rowData = [];
            $maxCol  = -1;

            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $colIdx = $this->gcn_col_letters_to_index(preg_replace('/\d+/', '', $ref));
                if ($colIdx > $maxCol) {
                    $maxCol = $colIdx;
                }

                $type = (string) $cell['t'];
                $val  = '';

                if ($type === 's') {
                    $idx = (int) $cell->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = isset($cell->is->t) ? (string) $cell->is->t : '';
                } elseif ($type === 'str' || $type === 'b') {
                    $val = (string) $cell->v;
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
                $rows[] = $normalized;
            }
        }

        return $rows;
    }

    /**
     * Convierte letras de columna Excel (A, B, ..., Z, AA, ...) a índice base 0.
     */
    private function gcn_col_letters_to_index(string $letters): int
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
     * Convierte serial numérico de fecha Excel (base 1899-12-30) a dd/mm/YYYY si corresponde.
     */
    private function gcn_formatear_fecha_excel($valor): string
    {
        if ($valor instanceof \DateTimeInterface) {
            return $valor->format('d/m/Y');
        }
        $str = trim((string) ($valor ?? ''));
        if ($str === '') {
            return '';
        }
        if (is_numeric($str) && (float) $str > 20000 && (float) $str < 80000) {
            $timestamp = ((int) floor((float) $str) - 25569) * 86400;
            if ($timestamp > 0) {
                return gmdate('d/m/Y', $timestamp);
            }
        }
        return $str;
    }

    /**
     * Obtiene los datos PLE según el tipo de libro (LC, LV, LD, LM, PC).
     */
    private function gcn_obtener_ple_data(string $empresaId, string $anio, string $tipoAsientoId, string $periodoInicioId, string $periodoFinId, string $documento = 'TODOS'): array
    {
        $periodoInicio = ConPeriodo::where('COD_PERIODO', '=', $periodoInicioId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();
        $periodoFin = ConPeriodo::where('COD_PERIODO', '=', $periodoFinId !== '' ? $periodoFinId : $periodoInicioId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$periodoInicio || !$periodoFin) {
            return [];
        }

        $periodosRango = ConPeriodo::where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_MES', '>=', $periodoInicio->COD_MES)
            ->where('COD_MES', '<=', $periodoFin->COD_MES)
            ->orderBy('COD_MES', 'asc')
            ->get();

        $lista = [];
        $pdo   = DB::connection('sqlsrv')->getPdo();

        if ($tipoAsientoId === 'LC') {
            $stmt = $pdo->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_COMPRAS_PLE @COD_PERIODO = ?, @COD_EMPRESA = ?');
            foreach ($periodosRango as $p) {
                $codPeriodo = $p->COD_PERIODO;
                $stmt->bindParam(1, $codPeriodo, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
                $stmt->execute();
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $lista[] = $row;
                }
            }
            return $lista;
        }

        if ($tipoAsientoId === 'LV') {
            $tranGratuita = (trim($documento) !== 'TODOS') ? '1' : '0';
            $stmt = $pdo->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_VENTAS_PLE @COD_PERIODO = ?, @COD_EMPRESA = ?, @IND_TG = ?');
            foreach ($periodosRango as $p) {
                $codPeriodo = $p->COD_PERIODO;
                $stmt->bindParam(1, $codPeriodo, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
                $stmt->bindParam(3, $tranGratuita, PDO::PARAM_STR);
                $stmt->execute();
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $lista[] = $row;
                }
            }
            return $lista;
        }

        if ($tipoAsientoId === 'LD' || $tipoAsientoId === 'LM') {
            $stmt = $pdo->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?, @COD_EMPRESA = ?, @IND_LIBRO = ?');
            foreach ($periodosRango as $p) {
                $codPeriodo = $p->COD_PERIODO;
                $stmt->bindParam(1, $codPeriodo, PDO::PARAM_STR);
                $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
                $stmt->bindParam(3, $tipoAsientoId, PDO::PARAM_STR);
                $stmt->execute();
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $lista[] = $row;
                }
            }
            return $lista;
        }

        if ($tipoAsientoId === 'PC') {
            $stmt = $pdo->prepare('SET NOCOUNT ON;EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?, @COD_EMPRESA = ?, @IND_LIBRO = ?');
            $stmt->bindParam(1, $periodoInicioId, PDO::PARAM_STR);
            $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
            $stmt->bindParam(3, $tipoAsientoId, PDO::PARAM_STR);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        return $lista;
    }

    /**
     * Ejecuta el cruce completo SIC vs NAVA para el periodo/libro y devuelve las filas unificadas
     * (31 columnas exactas de meta: 16 NAVA + 12 SIC + DIFERENCIA_DEBE + DIFERENCIA_HABER + ESTADO_FINAL).
     */
    private function gcn_generar_conciliacion(string $empresaId, string $anio, string $periodoId, string $tipoAsientoId): array
    {
        $listaSic = DB::connection('sqlsrv')->select(
            'EXEC WEB.LISTAR_FORMATO_ASIENTOS_DIARIO_MAYOR @COD_PERIODO = ?, @COD_EMPRESA = ?, @IND_LIBRO = ?',
            [$periodoId, $empresaId, $tipoAsientoId]
        );

        $listaNava = DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')
            ->where('COD_EMPRESA', $empresaId)
            ->where('ANIO', $anio)
            ->where('PERIODO_ID', $periodoId)
            ->where('TIPO_ASIENTO_ID', $tipoAsientoId)
            ->get();

        $catsPermitidas = ['COMPRAS', 'VENTAS', 'DIARIO'];
        $sicMap  = [];
        $navaMap = [];

        foreach ($listaSic as $item) {
            $cat = trim(strtoupper((string) ($item->TXT_CATEGORIA_TIPO_ASIENTO ?? '')));
            if (!in_array($cat, $catsPermitidas, true)) {
                continue;
            }

            $serie    = trim((string) ($item->nro_serie_11 ?? ''));
            $corr     = trim((string) ($item->nro_correlativo_12 ?? ''));
            $corrFmt  = str_pad(substr($corr, -7), 7, '0', STR_PAD_LEFT);
            $nroRef   = $serie . '-' . $corrFmt;

            $ruc = trim((string) ($item->documento_cliente_09 ?? ''));
            if (strlen($ruc) < 11 && $ruc !== '') {
                $ruc = 'DNI' . $ruc;
            }

            $key = $cat . '|' . trim((string) ($item->cuenta_04 ?? '')) . '|' . $nroRef . '|' . $ruc;
            $sicMap[$key][] = $item;
        }

        foreach ($listaNava as $item) {
            $cat = trim(strtoupper((string) ($item->NOMORI ?? '')));
            if (!in_array($cat, $catsPermitidas, true)) {
                continue;
            }

            $key = $cat . '|' . trim((string) ($item->CUENTA ?? '')) . '|' . trim((string) ($item->NROREF ?? '')) . '|' . trim((string) ($item->RUCREF ?? ''));
            $navaMap[$key][] = $item;
        }

        $conciliados = [];
        $diferencias = [];
        $soloNava    = [];
        $soloSic     = [];

        foreach ($navaMap as $key => $itemsNava) {
            if (isset($sicMap[$key])) {
                $itemsSic = $sicMap[$key];

                $debeNava  = 0.0;
                $haberNava = 0.0;
                foreach ($itemsNava as $n) {
                    $debeNava  += (float) ($n->DEBE ?? 0);
                    $haberNava += (float) ($n->HABER ?? 0);
                }

                $debeSic  = 0.0;
                $haberSic = 0.0;
                foreach ($itemsSic as $s) {
                    $debeSic  += (float) ($s->debe_18 ?? 0);
                    $haberSic += (float) ($s->haber_19 ?? 0);
                }

                $row = [
                    'NAVA_DEBE'  => $debeNava,
                    'NAVA_HABER' => $haberNava,
                    'SIC_DEBE'   => $debeSic,
                    'SIC_HABER'  => $haberSic,
                    'NAVA_ROWS'  => $itemsNava,
                    'SIC_ROWS'   => $itemsSic,
                ];

                if (abs($debeNava - $debeSic) < 0.01 && abs($haberNava - $haberSic) < 0.01) {
                    $conciliados[] = $row;
                } else {
                    $diferencias[] = $row;
                }

                unset($sicMap[$key]);
            } else {
                foreach ($itemsNava as $n) {
                    $soloNava[] = $n;
                }
            }
        }

        foreach ($sicMap as $itemsSic) {
            foreach ($itemsSic as $s) {
                $soloSic[] = $s;
            }
        }

        $filas = [];

        foreach (array_merge($conciliados, $diferencias) as $m) {
            $n    = $m['NAVA_ROWS'][0];
            $s    = $m['SIC_ROWS'][0];
            $isOk = (abs($m['NAVA_DEBE'] - $m['SIC_DEBE']) < 0.01 && abs($m['NAVA_HABER'] - $m['SIC_HABER']) < 0.01);

            $filas[] = [
                'NAVA_COMPRO'       => (string) ($n->COMPRO ?? ''),
                'NAVA_FECHA'        => (string) ($n->FECHA ?? ''),
                'NAVA_GLOSA'        => (string) ($n->GLOSA ?? ''),
                'NAVA_NRODOC'       => (string) ($n->NRODOC ?? ''),
                'NAVA_NROREF'       => (string) ($n->NROREF ?? ''),
                'NAVA_CUENTA'       => (string) ($n->CUENTA ?? ''),
                'NAVA_DESCRI'       => (string) ($n->DESCRI ?? ''),
                'NAVA_NOMORI'       => (string) ($n->NOMORI ?? ''),
                'NAVA_MES_AS'       => (string) ($n->MES_AS ?? ''),
                'NAVA_CCOSTO'       => (string) ($n->CCOSTO ?? ''),
                'NAVA_CODSCC'       => (string) ($n->CODSCC ?? ''),
                'NAVA_CODPOS'       => (string) ($n->CODPOS ?? ''),
                'NAVA_DEBE'         => round((float) $m['NAVA_DEBE'], 2),
                'NAVA_HABER'        => round((float) $m['NAVA_HABER'], 2),
                'NAVA_RUCREF'       => (string) ($n->RUCREF ?? ''),
                'NAVA_MONEDA'       => (string) ($n->MONEDA ?? ''),
                'SIC_PERIODO'       => (string) ($s->periodo_01 ?? ''),
                'SIC_CUENTA'        => (string) ($s->cuenta_04 ?? ''),
                'SIC_MONEDA'        => (string) ($s->moneda_07 ?? ''),
                'SIC_RUC_DNI'       => (string) ($s->documento_cliente_09 ?? ''),
                'SIC_TIPO_DOC'      => (string) ($s->tipo_documento_10 ?? ''),
                'SIC_SERIE'         => (string) ($s->nro_serie_11 ?? ''),
                'SIC_CORRELATIVO'   => (string) ($s->nro_correlativo_12 ?? ''),
                'SIC_FECHA_VENC'    => (string) ($s->fecha_vencimiento_14 ?? ''),
                'SIC_GLOSA'         => (string) ($s->glosa_16 ?? ''),
                'SIC_DEBE'          => round((float) ($s->debe_18 ?? 0), 2),
                'SIC_HABER'         => round((float) ($s->haber_19 ?? 0), 2),
                'SIC_CATEGORIA'     => (string) ($s->TXT_CATEGORIA_TIPO_ASIENTO ?? ''),
                'DIFERENCIA_DEBE'   => round((float) ($m['NAVA_DEBE'] - $m['SIC_DEBE']), 2),
                'DIFERENCIA_HABER'  => round((float) ($m['NAVA_HABER'] - $m['SIC_HABER']), 2),
                'ESTADO_FINAL'      => $isOk ? 'CONCILIADO' : 'DIFERENCIA',
            ];
        }

        foreach ($soloNava as $n) {
            $debe  = round((float) ($n->DEBE ?? 0), 2);
            $haber = round((float) ($n->HABER ?? 0), 2);
            $filas[] = [
                'NAVA_COMPRO'       => (string) ($n->COMPRO ?? ''),
                'NAVA_FECHA'        => (string) ($n->FECHA ?? ''),
                'NAVA_GLOSA'        => (string) ($n->GLOSA ?? ''),
                'NAVA_NRODOC'       => (string) ($n->NRODOC ?? ''),
                'NAVA_NROREF'       => (string) ($n->NROREF ?? ''),
                'NAVA_CUENTA'       => (string) ($n->CUENTA ?? ''),
                'NAVA_DESCRI'       => (string) ($n->DESCRI ?? ''),
                'NAVA_NOMORI'       => (string) ($n->NOMORI ?? ''),
                'NAVA_MES_AS'       => (string) ($n->MES_AS ?? ''),
                'NAVA_CCOSTO'       => (string) ($n->CCOSTO ?? ''),
                'NAVA_CODSCC'       => (string) ($n->CODSCC ?? ''),
                'NAVA_CODPOS'       => (string) ($n->CODPOS ?? ''),
                'NAVA_DEBE'         => $debe,
                'NAVA_HABER'        => $haber,
                'NAVA_RUCREF'       => (string) ($n->RUCREF ?? ''),
                'NAVA_MONEDA'       => (string) ($n->MONEDA ?? ''),
                'SIC_PERIODO'       => '',
                'SIC_CUENTA'        => '',
                'SIC_MONEDA'        => '',
                'SIC_RUC_DNI'       => '',
                'SIC_TIPO_DOC'      => '',
                'SIC_SERIE'         => '',
                'SIC_CORRELATIVO'   => '',
                'SIC_FECHA_VENC'    => '',
                'SIC_GLOSA'         => '',
                'SIC_DEBE'          => 0.0,
                'SIC_HABER'         => 0.0,
                'SIC_CATEGORIA'     => '',
                'DIFERENCIA_DEBE'   => $debe,
                'DIFERENCIA_HABER'  => $haber,
                'ESTADO_FINAL'      => 'SOLO EN NAVA',
            ];
        }

        foreach ($soloSic as $s) {
            $debe  = round((float) ($s->debe_18 ?? 0), 2);
            $haber = round((float) ($s->haber_19 ?? 0), 2);
            $filas[] = [
                'NAVA_COMPRO'       => '',
                'NAVA_FECHA'        => '',
                'NAVA_GLOSA'        => '',
                'NAVA_NRODOC'       => '',
                'NAVA_NROREF'       => '',
                'NAVA_CUENTA'       => '',
                'NAVA_DESCRI'       => '',
                'NAVA_NOMORI'       => '',
                'NAVA_MES_AS'       => '',
                'NAVA_CCOSTO'       => '',
                'NAVA_CODSCC'       => '',
                'NAVA_CODPOS'       => '',
                'NAVA_DEBE'         => 0.0,
                'NAVA_HABER'        => 0.0,
                'NAVA_RUCREF'       => '',
                'NAVA_MONEDA'       => '',
                'SIC_PERIODO'       => (string) ($s->periodo_01 ?? ''),
                'SIC_CUENTA'        => (string) ($s->cuenta_04 ?? ''),
                'SIC_MONEDA'        => (string) ($s->moneda_07 ?? ''),
                'SIC_RUC_DNI'       => (string) ($s->documento_cliente_09 ?? ''),
                'SIC_TIPO_DOC'      => (string) ($s->tipo_documento_10 ?? ''),
                'SIC_SERIE'         => (string) ($s->nro_serie_11 ?? ''),
                'SIC_CORRELATIVO'   => (string) ($s->nro_correlativo_12 ?? ''),
                'SIC_FECHA_VENC'    => (string) ($s->fecha_vencimiento_14 ?? ''),
                'SIC_GLOSA'         => (string) ($s->glosa_16 ?? ''),
                'SIC_DEBE'          => $debe,
                'SIC_HABER'         => $haber,
                'SIC_CATEGORIA'     => (string) ($s->TXT_CATEGORIA_TIPO_ASIENTO ?? ''),
                'DIFERENCIA_DEBE'   => -$debe,
                'DIFERENCIA_HABER'  => -$haber,
                'ESTADO_FINAL'      => 'SOLO EN SIC',
            ];
        }

        return [
            'rows'    => $filas,
            'resumen' => [
                'conciliados' => count($conciliados),
                'diferencias' => count($diferencias),
                'solo_nava'   => count($soloNava),
                'solo_sic'    => count($soloSic),
                'total'       => count($filas),
            ],
        ];
    }
}
