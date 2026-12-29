<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

trait MigracionComprasTraits
{
    private function mc_array_anio_cuentas_contable(string $empresaId): array
    {
        return DB::table('WEB.cuentacontables')
            ->where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->select('anio')
            ->distinct()
            ->orderBy('anio', 'desc')
            ->pluck('anio', 'anio')
            ->toArray();
    }

    private function mc_combo_periodo_xanio_xempresa($anio, string $empresaId): array
    {
        $lista = DB::table('CON.PERIODO')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return ['' => 'SELECCIONE OPCION'] + $lista;
    }

    private function mc_listar_asientos_migracion(string $empresaId, string $periodoId): array
    {
        $tipoAsientoId = 'TAS0000000000004';
        $codEstado     = 'IACHTE0000000025';
        $serie         = 'IGV10';
        $documento     = 'IGV18';

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.OBTENER_ASIENTOS_DIARIO
                @COD_TIPO_ASIENTO = ?,
                @COD_EMPR = ?,
                @COD_PERIODO = ?,
                @COD_ESTADO_ASIENTO = ?,
                @NRO_SERIE = ?,
                @NRO_DOC = ?'
        );
        $stmt->bindParam(1, $tipoAsientoId, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(3, $periodoId, PDO::PARAM_STR);
        $stmt->bindParam(4, $codEstado, PDO::PARAM_STR);
        $stmt->bindParam(5, $serie, PDO::PARAM_STR);
        $stmt->bindParam(6, $documento, PDO::PARAM_STR);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Lector nativo de archivos .xlsx (ZipArchive + SimpleXML) y .csv sin dependencias externas.
     * Devuelve un arreglo de filas asociativas con encabezados normalizados en minúsculas.
     */
    private function mc_leer_excel_nativo(string $filePath, string $extension): array
    {
        $ext = strtolower($extension);
        if ($ext === 'csv' || $ext === 'txt') {
            return $this->mc_leer_csv($filePath);
        }

        if ($ext !== 'xlsx') {
            throw new \RuntimeException('Formato no soportado. Por favor suba un archivo .xlsx o .csv.');
        }

        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('La extensión ZipArchive de PHP no está habilitada.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new \RuntimeException('No se pudo abrir el archivo Excel (.xlsx).');
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xml = @simplexml_load_string($ssXml);
            if ($xml !== false) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $txt = '';
                        foreach ($si->r as $r) {
                            $txt .= (string) $r->t;
                        }
                        $sharedStrings[] = $txt;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new \RuntimeException('No se encontró la hoja principal (sheet1.xml) en el archivo Excel.');
        }

        $sheet = @simplexml_load_string($sheetXml);
        if ($sheet === false || !isset($sheet->sheetData)) {
            throw new \RuntimeException('El archivo Excel no contiene datos válidos.');
        }

        $rawRows = [];
        foreach ($sheet->sheetData->row as $row) {
            $rowVals = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $colLetters = preg_replace('/[0-9]+/', '', $ref);
                $colIdx = $this->mc_col_letters_to_index($colLetters);
                $type = (string) $c['t'];
                $val = '';
                if ($type === 's') {
                    $idx = (int) $c->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($c->is->t ?? '');
                } else {
                    $val = isset($c->v) ? (string) $c->v : '';
                }
                $rowVals[$colIdx] = $val;
            }
            if (!empty($rowVals)) {
                $maxCol = max(array_keys($rowVals));
                $dense = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $dense[$i] = $rowVals[$i] ?? '';
                }
                $rawRows[] = $dense;
            }
        }

        if (count($rawRows) < 2) {
            return [];
        }

        $headers = array_map(function ($h) {
            $h = strtolower(trim((string) $h));
            $h = preg_replace('/[^a-z0-9_]+/', '_', $h);
            return trim((string) $h, '_');
        }, $rawRows[0]);

        $result = [];
        $countRows = count($rawRows);
        for ($r = 1; $r < $countRows; $r++) {
            $assoc = [];
            $hasContent = false;
            foreach ($headers as $idx => $key) {
                if ($key === '') {
                    continue;
                }
                $val = $rawRows[$r][$idx] ?? '';
                if (trim((string) $val) !== '') {
                    $hasContent = true;
                }
                $assoc[$key] = $val;
            }
            if ($hasContent) {
                $result[] = $assoc;
            }
        }

        return $result;
    }

    private function mc_leer_csv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            throw new \RuntimeException('No se pudo leer el archivo CSV.');
        }

        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = (substr_count((string) $firstLine, ';') > substr_count((string) $firstLine, ',')) ? ';' : ',';

        $headers = fgetcsv($handle, 0, $delimiter);
        if (!$headers) {
            fclose($handle);
            return [];
        }

        $headers = array_map(function ($h) {
            $h = preg_replace('/^\xEF\xBB\xBF/', '', (string) $h);
            $h = strtolower(trim($h));
            $h = preg_replace('/[^a-z0-9_]+/', '_', $h);
            return trim((string) $h, '_');
        }, $headers);

        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $assoc = [];
            $hasContent = false;
            foreach ($headers as $i => $key) {
                if ($key === '') {
                    continue;
                }
                $val = $data[$i] ?? '';
                if (trim((string) $val) !== '') {
                    $hasContent = true;
                }
                $assoc[$key] = $val;
            }
            if ($hasContent) {
                $rows[] = $assoc;
            }
        }

        fclose($handle);
        return $rows;
    }

    private function mc_col_letters_to_index(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $index - 1);
    }

    private function mc_ejecutar_asientos_iud(
        $IND_TIPO_OPERACION = 'I',
        $COD_ASIENTO = '',
        $COD_EMPR = '',
        $COD_CENTRO = '',
        $COD_PERIODO = '',
        $COD_CATEGORIA_TIPO_ASIENTO = '',
        $TXT_CATEGORIA_TIPO_ASIENTO = '',
        $NRO_ASIENTO = '',
        $FEC_ASIENTO = '1901-01-01',
        $TXT_GLOSA = '',
        $COD_CATEGORIA_ESTADO_ASIENTO = '',
        $TXT_CATEGORIA_ESTADO_ASIENTO = '',
        $COD_CATEGORIA_MONEDA = '',
        $TXT_CATEGORIA_MONEDA = '',
        $CAN_TIPO_CAMBIO = 0,
        $CAN_TOTAL_DEBE = 0,
        $CAN_TOTAL_HABER = 0,
        $COD_ASIENTO_EXTORNO = '',
        $COD_ASIENTO_EXTORNADO = '',
        $IND_EXTORNO = 0,
        $COD_ASIENTO_MODELO = '',
        $TXT_TIPO_REFERENCIA = '',
        $TXT_REFERENCIA = '',
        $COD_ESTADO = 0,
        $COD_USUARIO_REGISTRO = '',
        $COD_MOTIVO_EXTORNO = '',
        $GLOSA_EXTORNO = '',
        $COD_EMPR_CLI = '',
        $TXT_EMPR_CLI = '',
        $COD_CATEGORIA_TIPO_DOCUMENTO = '',
        $TXT_CATEGORIA_TIPO_DOCUMENTO = '',
        $NRO_SERIE = '',
        $NRO_DOC = '',
        $FEC_DETRACCION = '1901-01-01',
        $NRO_DETRACCION = '',
        $CAN_DESCUENTO_DETRACCION = 0,
        $CAN_TOTAL_DETRACCION = 0,
        $COD_CATEGORIA_TIPO_DOCUMENTO_REF = '',
        $TXT_CATEGORIA_TIPO_DOCUMENTO_REF = '',
        $NRO_SERIE_REF = '',
        $NRO_DOC_REF = '',
        $FEC_VENCIMIENTO = '1901-01-01',
        $IND_AFECTO = 0,
        $COD_CATEGORIA_MONEDA_CONVERSION = '',
        $TXT_CATEGORIA_MONEDA_CONVERSION = ''
    ) {
        $pdo = DB::connection('sqlsrv')->getPdo();
        $PREFIJO = 'ASTSIC';

        $sql = "
        DECLARE @COD_ASIENTO_OUT CHAR(16) = :COD_ASIENTO;

        EXEC [WEB].[ASIENTOS_IUD_PREFIJO]
            @IND_TIPO_OPERACION = :IND_TIPO_OPERACION,
            @COD_ASIENTO = @COD_ASIENTO_OUT OUTPUT,
            @COD_EMPR = :COD_EMPR,
            @COD_CENTRO = :COD_CENTRO,
            @COD_PERIODO = :COD_PERIODO,
            @COD_CATEGORIA_TIPO_ASIENTO = :COD_CATEGORIA_TIPO_ASIENTO,
            @TXT_CATEGORIA_TIPO_ASIENTO = :TXT_CATEGORIA_TIPO_ASIENTO,
            @NRO_ASIENTO = :NRO_ASIENTO,
            @FEC_ASIENTO = :FEC_ASIENTO,
            @TXT_GLOSA = :TXT_GLOSA,
            @COD_CATEGORIA_ESTADO_ASIENTO = :COD_CATEGORIA_ESTADO_ASIENTO,
            @TXT_CATEGORIA_ESTADO_ASIENTO = :TXT_CATEGORIA_ESTADO_ASIENTO,
            @COD_CATEGORIA_MONEDA = :COD_CATEGORIA_MONEDA,
            @TXT_CATEGORIA_MONEDA = :TXT_CATEGORIA_MONEDA,
            @CAN_TIPO_CAMBIO = :CAN_TIPO_CAMBIO,
            @CAN_TOTAL_DEBE = :CAN_TOTAL_DEBE,
            @CAN_TOTAL_HABER = :CAN_TOTAL_HABER,
            @COD_ASIENTO_EXTORNO = :COD_ASIENTO_EXTORNO,
            @COD_ASIENTO_EXTORNADO = :COD_ASIENTO_EXTORNADO,
            @IND_EXTORNO = :IND_EXTORNO,
            @COD_ASIENTO_MODELO = :COD_ASIENTO_MODELO,
            @TXT_TIPO_REFERENCIA = :TXT_TIPO_REFERENCIA,
            @TXT_REFERENCIA = :TXT_REFERENCIA,
            @COD_ESTADO = :COD_ESTADO,
            @COD_USUARIO_REGISTRO = :COD_USUARIO_REGISTRO,
            @COD_MOTIVO_EXTORNO = :COD_MOTIVO_EXTORNO,
            @GLOSA_EXTORNO = :GLOSA_EXTORNO,
            @COD_EMPR_CLI = :COD_EMPR_CLI,
            @TXT_EMPR_CLI = :TXT_EMPR_CLI,
            @COD_CATEGORIA_TIPO_DOCUMENTO = :COD_CATEGORIA_TIPO_DOCUMENTO,
            @TXT_CATEGORIA_TIPO_DOCUMENTO = :TXT_CATEGORIA_TIPO_DOCUMENTO,
            @NRO_SERIE = :NRO_SERIE,
            @NRO_DOC = :NRO_DOC,
            @FEC_DETRACCION = :FEC_DETRACCION,
            @NRO_DETRACCION = :NRO_DETRACCION,
            @CAN_DESCUENTO_DETRACCION = :CAN_DESCUENTO_DETRACCION,
            @CAN_TOTAL_DETRACCION = :CAN_TOTAL_DETRACCION,
            @COD_CATEGORIA_TIPO_DOCUMENTO_REF = :COD_CATEGORIA_TIPO_DOCUMENTO_REF,
            @TXT_CATEGORIA_TIPO_DOCUMENTO_REF = :TXT_CATEGORIA_TIPO_DOCUMENTO_REF,
            @NRO_SERIE_REF = :NRO_SERIE_REF,
            @NRO_DOC_REF = :NRO_DOC_REF,
            @FEC_VENCIMIENTO = :FEC_VENCIMIENTO,
            @IND_AFECTO = :IND_AFECTO,
            @COD_CATEGORIA_MONEDA_CONVERSION = :COD_CATEGORIA_MONEDA_CONVERSION,
            @TXT_CATEGORIA_MONEDA_CONVERSION = :TXT_CATEGORIA_MONEDA_CONVERSION,
            @PREFIJO = :PREFIJO;
        SELECT @COD_ASIENTO_OUT AS COD_ASIENTO;
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':COD_ASIENTO', $COD_ASIENTO);
        $stmt->bindValue(':IND_TIPO_OPERACION', $IND_TIPO_OPERACION);
        $stmt->bindValue(':COD_EMPR', $COD_EMPR);
        $stmt->bindValue(':COD_CENTRO', $COD_CENTRO);
        $stmt->bindValue(':COD_PERIODO', $COD_PERIODO);
        $stmt->bindValue(':COD_CATEGORIA_TIPO_ASIENTO', $COD_CATEGORIA_TIPO_ASIENTO);
        $stmt->bindValue(':TXT_CATEGORIA_TIPO_ASIENTO', $TXT_CATEGORIA_TIPO_ASIENTO);
        $stmt->bindValue(':NRO_ASIENTO', $NRO_ASIENTO);
        $stmt->bindValue(':FEC_ASIENTO', $FEC_ASIENTO);
        $stmt->bindValue(':TXT_GLOSA', $TXT_GLOSA);
        $stmt->bindValue(':COD_CATEGORIA_ESTADO_ASIENTO', $COD_CATEGORIA_ESTADO_ASIENTO);
        $stmt->bindValue(':TXT_CATEGORIA_ESTADO_ASIENTO', $TXT_CATEGORIA_ESTADO_ASIENTO);
        $stmt->bindValue(':COD_CATEGORIA_MONEDA', $COD_CATEGORIA_MONEDA);
        $stmt->bindValue(':TXT_CATEGORIA_MONEDA', $TXT_CATEGORIA_MONEDA);
        $stmt->bindValue(':CAN_TIPO_CAMBIO', $CAN_TIPO_CAMBIO);
        $stmt->bindValue(':CAN_TOTAL_DEBE', $CAN_TOTAL_DEBE);
        $stmt->bindValue(':CAN_TOTAL_HABER', $CAN_TOTAL_HABER);
        $stmt->bindValue(':COD_ASIENTO_EXTORNO', $COD_ASIENTO_EXTORNO);
        $stmt->bindValue(':COD_ASIENTO_EXTORNADO', $COD_ASIENTO_EXTORNADO);
        $stmt->bindValue(':IND_EXTORNO', $IND_EXTORNO);
        $stmt->bindValue(':COD_ASIENTO_MODELO', $COD_ASIENTO_MODELO);
        $stmt->bindValue(':TXT_TIPO_REFERENCIA', $TXT_TIPO_REFERENCIA);
        $stmt->bindValue(':TXT_REFERENCIA', $TXT_REFERENCIA);
        $stmt->bindValue(':COD_ESTADO', $COD_ESTADO);
        $stmt->bindValue(':COD_USUARIO_REGISTRO', $COD_USUARIO_REGISTRO);
        $stmt->bindValue(':COD_MOTIVO_EXTORNO', $COD_MOTIVO_EXTORNO);
        $stmt->bindValue(':GLOSA_EXTORNO', $GLOSA_EXTORNO);
        $stmt->bindValue(':COD_EMPR_CLI', $COD_EMPR_CLI);
        $stmt->bindValue(':TXT_EMPR_CLI', $TXT_EMPR_CLI);
        $stmt->bindValue(':COD_CATEGORIA_TIPO_DOCUMENTO', $COD_CATEGORIA_TIPO_DOCUMENTO);
        $stmt->bindValue(':TXT_CATEGORIA_TIPO_DOCUMENTO', $TXT_CATEGORIA_TIPO_DOCUMENTO);
        $stmt->bindValue(':NRO_SERIE', $NRO_SERIE);
        $stmt->bindValue(':NRO_DOC', $NRO_DOC);
        $stmt->bindValue(':FEC_DETRACCION', $FEC_DETRACCION);
        $stmt->bindValue(':NRO_DETRACCION', $NRO_DETRACCION);
        $stmt->bindValue(':CAN_DESCUENTO_DETRACCION', $CAN_DESCUENTO_DETRACCION);
        $stmt->bindValue(':CAN_TOTAL_DETRACCION', $CAN_TOTAL_DETRACCION);
        $stmt->bindValue(':COD_CATEGORIA_TIPO_DOCUMENTO_REF', $COD_CATEGORIA_TIPO_DOCUMENTO_REF);
        $stmt->bindValue(':TXT_CATEGORIA_TIPO_DOCUMENTO_REF', $TXT_CATEGORIA_TIPO_DOCUMENTO_REF);
        $stmt->bindValue(':NRO_SERIE_REF', $NRO_SERIE_REF);
        $stmt->bindValue(':NRO_DOC_REF', $NRO_DOC_REF);
        $stmt->bindValue(':FEC_VENCIMIENTO', $FEC_VENCIMIENTO);
        $stmt->bindValue(':IND_AFECTO', $IND_AFECTO);
        $stmt->bindValue(':COD_CATEGORIA_MONEDA_CONVERSION', $COD_CATEGORIA_MONEDA_CONVERSION);
        $stmt->bindValue(':TXT_CATEGORIA_MONEDA_CONVERSION', $TXT_CATEGORIA_MONEDA_CONVERSION);
        $stmt->bindValue(':PREFIJO', $PREFIJO);
        $stmt->execute();

        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {}
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $row['COD_ASIENTO'] : null;
    }

    private function mc_ejecutar_asientos_movimientos_iud(array $params)
    {
        $pdo = DB::connection('sqlsrv')->getPdo();
        $params['prefijo'] = 'MOVSIC';

        $sql = "
        DECLARE @COD_ASIENTO_MOVIMIENTO_OUT CHAR(16) = :asientoMovimiento;

        EXEC [WEB].[ASIENTO_MOVIMIENTOS_IUD_PREFIJO]
            @IND_TIPO_OPERACION       = :op,
            @COD_ASIENTO_MOVIMIENTO   = @COD_ASIENTO_MOVIMIENTO_OUT OUTPUT,
            @COD_EMPR                 = :empresa,
            @COD_CENTRO               = :centro,
            @COD_ASIENTO              = :asiento,
            @COD_CUENTA_CONTABLE      = :cuenta,
            @TXT_CUENTA_CONTABLE      = :txtCuenta,
            @TXT_GLOSA                = :glosa,
            @CAN_DEBE_MN              = :debeMN,
            @CAN_HABER_MN             = :haberMN,
            @CAN_DEBE_ME              = :debeME,
            @CAN_HABER_ME             = :haberME,
            @NRO_LINEA                = :linea,
            @COD_CUO                  = :codCuo,
            @IND_EXTORNO              = :indExtorno,
            @TXT_TIPO_REFERENCIA      = :txtTipoReferencia,
            @TXT_REFERENCIA           = :txtReferencia,
            @COD_ESTADO               = :codEstado,
            @COD_USUARIO_REGISTRO     = :codUsuario,
            @COD_DOC_CTBLE_REF        = :codDocCtableRef,
            @COD_ORDEN_REF            = :codOrdenRef,
            @IND_PRODUCTO             = :indProducto,
            @COD_PRODUCTO             = :codProducto,
            @TXT_NOMBRE_PRODUCTO      = :txtNombreProducto,
            @COD_LOTE                 = :codLote,
            @NRO_LINEA_PRODUCTO       = :nroLineaProducto,
            @COD_EMPR_CLI_REF         = :codEmprCliRef,
            @TXT_EMPR_CLI_REF         = :txtEmprCliRef,
            @DOCUMENTO_REF            = :documentoRef,
            @PREFIJO                  = :prefijo;
        SELECT @COD_ASIENTO_MOVIMIENTO_OUT AS COD_ASIENTO_MOVIMIENTO;
        ";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $value) {
            if (strpos($sql, ":$key") !== false) {
                $stmt->bindValue(":$key", $value);
            }
        }
        $stmt->execute();

        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {}
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $row['COD_ASIENTO_MOVIMIENTO'] : null;
    }
}
