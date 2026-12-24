<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use PDO;
use ZipArchive;

trait CompensacionCuentaTraits
{
    public function cc_combo_tipo_compensacion(): array
    {
        return [
            'TODOS'              => '🔍 Todos los Tipos de Compensación',
            'ANTICIPO_CLIENTE'   => '🛒 Anticipos Clientes vs Venta (DIV/Comprobante)',
            'VALE_RENDICION'     => '💼 Rendición Vales de Caja vs Liquidación Gastos',
            'NCI_VENTA'          => '📄 Notas de Crédito Internas (NCI) vs Ventas',
            'PLANILLA_PERSONAL'  => '👥 Planilla Trabajadores vs Préstamos/Descuentos',
            'ANTICIPO_PROVEEDOR' => '🚚 Anticipos Proveedor vs Comprobantes Compra',
            'NC_PROVEEDOR'       => '📋 Notas de Crédito Proveedor vs Facturas',
            'REGULARIZACION'     => '⚙️ Regularizaciones y Otros Cruces',
        ];
    }

    public function cc_combo_estado_asiento(): array
    {
        return [
            'TODOS'     => '📋 Todos (Pendientes, Generados y Observados)',
            'PENDIENTE' => '🔴 Solo Pendientes de Generar Asiento',
            'OBSERVADO' => '⚠️ Solo Observados (Doc. Interno sin Asiento)',
            'GENERADO'  => '🟢 Solo Asientos WEB Generados',
        ];
    }

    public function cc_listar_operativas(string $empresaId, string $fecIni, string $fecFin): array
    {
        $pdo = DB::connection('sqlsrv')->getPdo();
        $opts = defined('PDO::SQLSRV_ATTR_QUERY_TIMEOUT') ? [PDO::SQLSRV_ATTR_QUERY_TIMEOUT => 300] : [];
        $stmt = $pdo->prepare('SET NOCOUNT ON; EXEC WEB_COMPENSASIONES_CUENTA ?, ?, ?', $opts);
        $stmt->bindValue(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(2, $fecIni, PDO::PARAM_STR);
        $stmt->bindValue(3, $fecFin, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function cc_listar_contables(
        string $empresaId,
        string $fecIni,
        string $fecFin,
        string $tipoCompensacion,
        string $estadoAsiento,
        string $tipoListado = 'DETALLE'
    ): array {
        $pdo = DB::connection('sqlsrv')->getPdo();
        $opts = defined('PDO::SQLSRV_ATTR_QUERY_TIMEOUT') ? [PDO::SQLSRV_ATTR_QUERY_TIMEOUT => 300] : [];
        $stmt = $pdo->prepare("
            SET NOCOUNT ON;
            SET ARITHABORT ON;
            EXEC [WEB].[VALIDAR_COMPENSACIONES_ASIENTOS_DETALLE]
                @COD_EMPR = ?,
                @FEC_INI = ?,
                @FEC_FIN = ?,
                @TIPO_COMPENSACION = ?,
                @ESTADO_ASIENTO = ?,
                @TIPO_LISTADO = ?
        ", $opts);
        $stmt->bindValue(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(2, $fecIni, PDO::PARAM_STR);
        $stmt->bindValue(3, $fecFin, PDO::PARAM_STR);
        $stmt->bindValue(4, $tipoCompensacion, PDO::PARAM_STR);
        $stmt->bindValue(5, $estadoAsiento, PDO::PARAM_STR);
        $stmt->bindValue(6, $tipoListado, PDO::PARAM_STR);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function cc_calcular_resumen(array $detalle): array
    {
        $res = [
            'TOTAL_COMPENSACIONES' => count($detalle),
            'TOTAL_GENERADOS'      => 0,
            'TOTAL_PENDIENTES'     => 0,
            'TOTAL_OBSERVADOS'     => 0,
            'MONTO_TOTAL_MN'       => 0.0,
            'MONTO_GENERADO_MN'    => 0.0,
            'MONTO_PENDIENTE_MN'   => 0.0,
            'MONTO_OBSERVADO_MN'   => 0.0,
        ];

        foreach ($detalle as $row) {
            $monto = (float) ($row['TOTAL_COMPENSADO_MN'] ?? 0);
            $estado = (string) ($row['ESTADO_ASIENTO_WEB'] ?? '');
            $res['MONTO_TOTAL_MN'] += $monto;
            if ($estado === 'GENERADO') {
                $res['TOTAL_GENERADOS']++;
                $res['MONTO_GENERADO_MN'] += $monto;
            } elseif ($estado === 'OBSERVADO') {
                $res['TOTAL_OBSERVADOS']++;
                $res['MONTO_OBSERVADO_MN'] += $monto;
            } else {
                $res['TOTAL_PENDIENTES']++;
                $res['MONTO_PENDIENTE_MN'] += $monto;
            }
        }

        return $res;
    }

    /**
     * Ejecuta [WEB].[SP_GENERAR_ASIENTOS_COMPENSACIONES_AUTOMATICO] sin timeout de 30s de pdo_sqlsrv.
     */
    public function cc_ejecutar_sp_generar(
        string $empresaId,
        string $fecIni,
        string $fecFin,
        string $tipoCompensacion,
        string $codAsientoOrigen,
        string $usuarioId,
        int $regenerar,
        int $soloConsultar = 0
    ): ?object {
        $pdo = DB::connection('sqlsrv')->getPdo();
        $opts = defined('PDO::SQLSRV_ATTR_QUERY_TIMEOUT') ? [PDO::SQLSRV_ATTR_QUERY_TIMEOUT => 0] : [];
        $stmt = $pdo->prepare("
            SET NOCOUNT ON;
            SET ARITHABORT ON;
            EXEC [WEB].[SP_GENERAR_ASIENTOS_COMPENSACIONES_AUTOMATICO]
                @COD_EMPR = ?,
                @FEC_INI = ?,
                @FEC_FIN = ?,
                @TIPO_COMPENSACION = ?,
                @COD_ASIENTO_ORIGEN = ?,
                @COD_USUARIO = ?,
                @REGENERAR = ?,
                @SOLO_CONSULTAR = ?
        ", $opts);

        $stmt->bindValue(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindValue(2, $fecIni, PDO::PARAM_STR);
        $stmt->bindValue(3, $fecFin, PDO::PARAM_STR);
        $stmt->bindValue(4, $tipoCompensacion, PDO::PARAM_STR);
        $stmt->bindValue(5, $codAsientoOrigen, PDO::PARAM_STR);
        $stmt->bindValue(6, $usuarioId, PDO::PARAM_STR);
        $stmt->bindValue(7, $regenerar, PDO::PARAM_INT);
        $stmt->bindValue(8, $soloConsultar, PDO::PARAM_INT);
        $stmt->execute();

        $row = null;
        do {
            if ($stmt->columnCount() > 0) {
                $fetched = $stmt->fetch(PDO::FETCH_OBJ);
                if ($fetched !== false) {
                    $row = $fetched;
                    break;
                }
            }
        } while ($stmt->nextRowset());

        $stmt->closeCursor();

        return $row;
    }

    /**
     * Recalcula y actualiza CAN_TOTAL_DEBE y CAN_TOTAL_HABER en WEB.asientos (equivalente a gn_generar_total_asientos en meta).
     */
    public function cc_generar_total_asientos(string $codAsiento, string $empresaId): void
    {
        $movimientos = DB::connection('sqlsrv')->table('WEB.asientomovimientos')
            ->where('COD_ASIENTO', '=', $codAsiento)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->where(function ($q) {
                $q->whereNull('IND_PRODUCTO')
                  ->orWhere('IND_PRODUCTO', '<>', 2);
            })
            ->orderBy('NRO_LINEA', 'asc')
            ->get(['CAN_DEBE_MN', 'CAN_HABER_MN']);

        if ($movimientos->isEmpty()) {
            return;
        }

        $totalDebe = 0.0;
        $totalHaber = 0.0;
        foreach ($movimientos as $item) {
            $totalDebe += (float) $item->CAN_DEBE_MN;
            $totalHaber += (float) $item->CAN_HABER_MN;
        }

        $usuario = Session::get('usuario');
        DB::connection('sqlsrv')->table('WEB.asientos')
            ->where('COD_ASIENTO', '=', $codAsiento)
            ->where('COD_EMPR', '=', $empresaId)
            ->update([
                'CAN_TOTAL_DEBE'        => $totalDebe,
                'CAN_TOTAL_HABER'       => $totalHaber,
                'FEC_USUARIO_MODIF_AUD' => now()->format('Ymd H:i:s'),
                'COD_USUARIO_MODIF_AUD' => $usuario->name ?? ($usuario->id ?? ''),
            ]);
    }

    public function cc_columnas_contables_excel(): array
    {
        return [
            ['N°', '__index__', 'i'],
            ['FECHA', 'FEC_ASIENTO', 's'],
            ['N° ASIENTO ORIGEN', 'NRO_ASIENTO_ORIGEN', 's'],
            ['TIPO COMPENSACIÓN', 'TXT_TIPO_COMPENSACION', 's'],
            ['RUC / DNI TERCERO', 'RUC_DNI_TERCERO', 's'],
            ['RAZÓN SOCIAL TERCERO', 'NOM_TERCERO', 's'],
            ['DOC DEBE (CARGO)', 'DOC_DEBE_TIPO', 's'],
            ['N° DOC DEBE', 'DOC_DEBE_NUMERO', 's'],
            ['DOC HABER (ABONO)', 'DOC_HABER_TIPO', 's'],
            ['N° DOC HABER', 'DOC_HABER_NUMERO', 's'],
            ['MONEDA', 'TXT_MONEDA', 's'],
            ['MONTO COMPENSADO S/', 'TOTAL_COMPENSADO_MN', 'n'],
            ['ESTADO ASIENTO WEB', 'ESTADO_ASIENTO_WEB', 's'],
            ['N° ASIENTO WEB', 'NRO_ASIENTO_WEB', 's'],
            ['CÓDIGO ASIENTO WEB', 'COD_ASIENTO_WEB', 's'],
            ['GLOSA', 'TXT_GLOSA_ORIGEN', 's'],
        ];
    }

    public function cc_columnas_dinamicas(array $lista): array
    {
        if (empty($lista)) {
            return [];
        }
        $cols = [];
        foreach (array_keys($lista[0]) as $key) {
            $esNum = preg_match('/(TOTAL|MONTO|IMPORTE|DEBE|HABER|SALDO|CAN_)/i', $key) === 1;
            $cols[] = [str_replace('_', ' ', strtoupper($key)), $key, $esNum ? 'n' : 's'];
        }
        return $cols;
    }

    /**
     * Genera el archivo .xlsx exacto de meta para Compensaciones Operativas (WEB_COMPENSASIONES_CUENTA).
     */
    public function cc_escribir_xlsx_operativas(array $lista, string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_exists($path)) {
            unlink($path);
        }

        $esc = static fn ($s): string => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $colLetter = static function (int $idx): string {
            $letter = '';
            $n = $idx + 1;
            while ($n > 0) {
                $mod = ($n - 1) % 26;
                $letter = chr(65 + $mod) . $letter;
                $n = intdiv($n - 1, 26);
            }
            return $letter;
        };

        $keys = !empty($lista) ? array_keys($lista[0]) : [];
        $maxLens = [];
        foreach ($keys as $ci => $key) {
            $maxLens[$ci] = mb_strlen((string) $key, 'UTF-8');
        }

        // Escribir filas de datos en un archivo temporal para calcular anchos automáticos antes de armar <cols>
        $rowsXmlPath = $path . '.rows.xml';
        $rfh = fopen($rowsXmlPath, 'w');

        if (!empty($keys)) {
            $headerXml = '<row r="1">';
            foreach ($keys as $ci => $key) {
                $ref = $colLetter($ci) . '1';
                $headerXml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . $esc($key) . '</t></is></c>';
            }
            $headerXml .= '</row>';
            fwrite($rfh, $headerXml);

            $rowNum = 2;
            foreach ($lista as $item) {
                $rowXml = '<row r="' . $rowNum . '">';
                foreach ($keys as $ci => $key) {
                    $raw = $item[$key] ?? '';
                    $str = trim((string) $raw);
                    if ($str === '') {
                        continue;
                    }

                    $ref = $colLetter($ci) . $rowNum;
                    $esEntero = preg_match('/^-?(?:0|[1-9]\d*)$/', $str) === 1 && strlen(ltrim($str, '-')) <= 15;
                    $esDecimal = !$esEntero && preg_match('/^-?(?:(?:0|[1-9]\d*)\.\d+|\.\d+)$/', $str) === 1;

                    if ($esEntero) {
                        $valStr = $str;
                        $rowXml .= '<c r="' . $ref . '"><v>' . $valStr . '</v></c>';
                    } elseif ($esDecimal) {
                        $num = (float) $str;
                        if ($num == 0.0) {
                            $num = 0;
                        }
                        $valStr = (string) $num;
                        $rowXml .= '<c r="' . $ref . '"><v>' . $valStr . '</v></c>';
                    } else {
                        $valStr = $str;
                        $rowXml .= '<c r="' . $ref . '" t="inlineStr"><is><t>' . $esc($str) . '</t></is></c>';
                    }

                    $len = mb_strlen($valStr, 'UTF-8');
                    if ($len > $maxLens[$ci]) {
                        $maxLens[$ci] = $len;
                    }
                }
                $rowXml .= '</row>';
                fwrite($rfh, $rowXml);
                $rowNum++;
            }
        }
        fclose($rfh);

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">');

        if (!empty($maxLens)) {
            fwrite($fh, '<cols>');
            foreach ($maxLens as $ci => $len) {
                $colIdx = $ci + 1;
                $width = round(max(10, min(110, ($len * 1.15) + 3)), 2);
                fwrite($fh, '<col min="' . $colIdx . '" max="' . $colIdx . '" width="' . $width . '" customWidth="1"/>');
            }
            fwrite($fh, '</cols>');
        }

        fwrite($fh, '<sheetData>');
        $rfhIn = fopen($rowsXmlPath, 'r');
        stream_copy_to_stream($rfhIn, $fh);
        fclose($rfhIn);
        @unlink($rowsXmlPath);
        fwrite($fh, '</sheetData></worksheet>');
        fclose($fh);

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="10"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D3A6D"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="bottom"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($sheetXmlPath);
            throw new \RuntimeException('No se pudo crear el archivo Excel de compensaciones operativas.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Compensaciones" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }

    /**
     * Genera el archivo .xlsx exacto de meta para Control y Gestión de Asientos de Compensación Contable.
     */
    public function cc_escribir_xlsx_contables(
        array $lista,
        string $nomEmpr,
        string $fecIni,
        string $fecFin,
        string $tipoCompensacion,
        string $estadoAsiento,
        string $path
    ): void {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_exists($path)) {
            unlink($path);
        }

        $esc = static fn ($s): string => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $colLetter = static function (int $idx): string {
            $letter = '';
            $n = $idx + 1;
            while ($n > 0) {
                $mod = ($n - 1) % 26;
                $letter = chr(65 + $mod) . $letter;
                $n = intdiv($n - 1, 26);
            }
            return $letter;
        };

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols>'
            . '<col min="1" max="1" width="8" customWidth="1"/>'
            . '<col min="2" max="2" width="13" customWidth="1"/>'
            . '<col min="3" max="3" width="18" customWidth="1"/>'
            . '<col min="4" max="4" width="24" customWidth="1"/>'
            . '<col min="5" max="5" width="16" customWidth="1"/>'
            . '<col min="6" max="6" width="32" customWidth="1"/>'
            . '<col min="7" max="7" width="24" customWidth="1"/>'
            . '<col min="8" max="8" width="18" customWidth="1"/>'
            . '<col min="9" max="9" width="24" customWidth="1"/>'
            . '<col min="10" max="10" width="18" customWidth="1"/>'
            . '<col min="11" max="11" width="10" customWidth="1"/>'
            . '<col min="12" max="12" width="18" customWidth="1"/>'
            . '<col min="13" max="13" width="18" customWidth="1"/>'
            . '<col min="14" max="14" width="16" customWidth="1"/>'
            . '<col min="15" max="15" width="20" customWidth="1"/>'
            . '<col min="16" max="16" width="48" customWidth="1"/>'
            . '</cols>'
            . '<sheetData>');

        // Fila 1: Título principal (style 1)
        fwrite($fh, '<row r="1" ht="20" customHeight="1">'
            . '<c r="A1" t="inlineStr" s="1"><is><t>CONTROL Y GESTIÓN DE ASIENTOS DE COMPENSACIÓN CONTABLE</t></is></c>'
            . '</row>');

        // Fila 2: Subtítulo con filtros (style 2)
        $subtitulo = "Empresa: {$nomEmpr} | Desde: {$fecIni} Hasta: {$fecFin} | Tipo: {$tipoCompensacion} | Estado: {$estadoAsiento}";
        fwrite($fh, '<row r="2" ht="16" customHeight="1">'
            . '<c r="A2" t="inlineStr" s="2"><is><t>' . $esc($subtitulo) . '</t></is></c>'
            . '</row>');

        // Fila 3: Vacía
        fwrite($fh, '<row r="3"/>');

        // Fila 4: Cabeceras (style 3)
        $headers = [
            'N°', 'FECHA', 'N° ASIENTO ORIGEN', 'TIPO COMPENSACIÓN',
            'RUC / DNI TERCERO', 'RAZÓN SOCIAL TERCERO', 'DOC DEBE (CARGO)', 'N° DOC DEBE',
            'DOC HABER (ABONO)', 'N° DOC HABER', 'MONEDA', 'MONTO COMPENSADO S/',
            'ESTADO ASIENTO WEB', 'N° ASIENTO WEB', 'CÓDIGO ASIENTO WEB', 'GLOSA',
        ];
        $hXml = '<row r="4" ht="18" customHeight="1">';
        foreach ($headers as $ci => $hTitle) {
            $hXml .= '<c r="' . $colLetter($ci) . '4" t="inlineStr" s="3"><is><t>' . $esc($hTitle) . '</t></is></c>';
        }
        $hXml .= '</row>';
        fwrite($fh, $hXml);

        // Filas de datos desde fila 5
        $rowNum = 5;
        $item = 1;
        foreach ($lista as $fila) {
            $estado = (string) ($fila['ESTADO_ASIENTO_WEB'] ?? '');
            $esPendiente = ($estado === 'PENDIENTE');
            $sTxt = $esPendiente ? 6 : 4;  // 6 = rojo + fondo #FFF3F3, 4 = normal izq
            $sNum = 5;                     // 5 = número derecha (igual a $estiloNumero en meta)

            $fecRaw = (string) ($fila['FEC_ASIENTO'] ?? '');
            $fecFmt = $fecRaw !== '' ? date('d/m/Y', strtotime($fecRaw)) : '';
            $monto = (float) ($fila['TOTAL_COMPENSADO_MN'] ?? 0);

            $rXml = '<row r="' . $rowNum . '">';
            $rXml .= '<c r="A' . $rowNum . '" s="' . $sTxt . '"><v>' . ($item++) . '</v></c>';
            $rXml .= '<c r="B' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fecFmt) . '</t></is></c>';
            $rXml .= '<c r="C' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['NRO_ASIENTO_ORIGEN'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="D' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['TXT_TIPO_COMPENSACION'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="E' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['RUC_DNI_TERCERO'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="F' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['NOM_TERCERO'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="G' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['DOC_DEBE_TIPO'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="H' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['DOC_DEBE_NUMERO'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="I' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['DOC_HABER_TIPO'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="J' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['DOC_HABER_NUMERO'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="K' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['TXT_MONEDA'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="L' . $rowNum . '" s="' . $sNum . '"><v>' . $monto . '</v></c>';
            $rXml .= '<c r="M' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($estado) . '</t></is></c>';
            $rXml .= '<c r="N' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['NRO_ASIENTO_WEB'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="O' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['COD_ASIENTO_WEB'] ?? '') . '</t></is></c>';
            $rXml .= '<c r="P' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $esc($fila['TXT_GLOSA_ORIGEN'] ?? '') . '</t></is></c>';
            $rXml .= '</row>';

            fwrite($fh, $rXml);
            $rowNum++;
        }

        fwrite($fh, '</sheetData></worksheet>');
        fclose($fh);

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="5">'
            . '<font><sz val="9"/><name val="Calibri"/></font>'                                                       // 0: normal 9
            . '<font><b/><sz val="13"/><name val="Calibri"/></font>'                                                   // 1: titulo 13 bold
            . '<font><sz val="10"/><color rgb="FF00008B"/><name val="Calibri"/></font>'                                // 2: subtitulo azul oscuro 10
            . '<font><b/><sz val="9"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'                             // 3: cabecera 9 bold blanco
            . '<font><sz val="9"/><color rgb="FFFF0000"/><name val="Calibri"/></font>'                                 // 4: pendiente rojo 9
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'                                                         // 0
            . '<fill><patternFill patternType="gray125"/></fill>'                                                      // 1
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D3A6D"/></patternFill></fill>'                  // 2: azul cabecera
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFF3F3"/></patternFill></fill>'                  // 3: rosa claro pendiente
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            // 0: default
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            // 1: título
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            // 2: subtítulo azul oscuro
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            // 3: cabecera azul centrado
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            // 4: fila normal (izquierda para texto; general para N°)
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            // 5: número derecha
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="right"/></xf>'
            // 6: pendiente (texto rojo + fondo #FFF3F3)
            . '<xf numFmtId="0" fontId="4" fillId="3" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($sheetXmlPath);
            throw new \RuntimeException('No se pudo crear el archivo Excel de compensaciones contables.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Sheet1" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', $stylesXml);
        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }
}
