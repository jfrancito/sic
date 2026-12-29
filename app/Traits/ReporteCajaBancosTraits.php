<?php

namespace App\Traits;

use App\Models\CajaBanco;
use App\Models\Centro;
use Illuminate\Support\Facades\DB;
use PDO;

trait ReporteCajaBancosTraits
{
    public function rcb_combo_centro(): array
    {
        $array = Centro::where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_CENTRO', 'asc')
            ->pluck('NOM_CENTRO', 'COD_CENTRO')
            ->toArray();

        return ['TODOS' => 'TODOS'] + $array;
    }

    public function rcb_combo_caja_banco(string $empresaId, string $tipo = 'opt_caja', string $codCentro = ''): array
    {
        $codCentro = strtoupper(trim($codCentro)) === 'TODOS' ? '' : trim($codCentro);

        $q = CajaBanco::where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1);

        if ($tipo === 'opt_caja') {
            $q->where('IND_BANCO', '=', 0)
              ->where('IND_CAJA', '=', 1)
              ->where('TXT_CAJA_BANCO', '<>', 'CAJA VARIOS');
        } else {
            $q->where('IND_BANCO', '=', 1)
              ->where('IND_CAJA', '=', 0);
        }

        if ($codCentro !== '') {
            $q->where('COD_CENTRO', '=', $codCentro);
        }

        $array = $q->orderBy('TXT_CAJA_BANCO', 'asc')
            ->pluck('TXT_CAJA_BANCO', 'COD_CAJA_BANCO')
            ->toArray();

        return ['TODOS' => 'TODOS'] + $array;
    }

    public function rcb_obtener_reporte(
        string $empresaId,
        string $codCentro,
        string $fechaIni,
        string $fechaFin,
        string $tipo,
        string $codCajaBanco
    ): array {
        $codCentro = strtoupper(trim($codCentro)) === 'TODOS' ? '' : trim($codCentro);
        $codCajaBanco = strtoupper(trim($codCajaBanco)) === 'TODOS' ? '' : trim($codCajaBanco);

        $tipoOperacion = 'CBC';
        $tipoMovimiento = '';
        $indCaja = $tipo === 'opt_caja' ? '1' : '0';
        $indBanco = $tipo === 'opt_caja' ? '0' : '1';

        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[REPORTE_CAJA_CONTABILIDAD]
                @TIPO_OPERACION = ?,
                @COD_EMPR = ?,
                @COD_CENTRO = ?,
                @PERIODO_INI = ?,
                @PERIODO_FIN = ?,
                @COD_CONCEPTO_CUENTA = ?,
                @IND_CAJA = ?,
                @IND_BANCO = ?,
                @COD_CAJA_BANCO = ?'
        );

        $stmt->bindParam(1, $tipoOperacion, PDO::PARAM_STR);
        $stmt->bindParam(2, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(3, $codCentro, PDO::PARAM_STR);
        $stmt->bindParam(4, $fechaIni, PDO::PARAM_STR);
        $stmt->bindParam(5, $fechaFin, PDO::PARAM_STR);
        $stmt->bindParam(6, $tipoMovimiento, PDO::PARAM_STR);
        $stmt->bindParam(7, $indCaja, PDO::PARAM_STR);
        $stmt->bindParam(8, $indBanco, PDO::PARAM_STR);
        $stmt->bindParam(9, $codCajaBanco, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function rcb_columnas_excel(): array
    {
        return [
            ['EMPRESA', 'EMPRESA_SISTEMA', 's'],
            ['CENTRO', 'NOM_CENTRO', 's'],
            ['CATEGORIA OPERACION ORIGEN', 'NOM_CAT_OP_ORIGEN', 's'],
            ['TIPO CUENTA', 'TIPO_CUENTA', 's'],
            ['CAJA / BANCO', 'NOM_BANCO_CAJA', 's'],
            ['NRO. CUENTA CCI', 'TXT_NRO_CCI', 's'],
            ['FECHA REGISTRO', 'FEC_REGISTO_CAJABANCO', 'd'],
            ['FECHA MOVIMIENTO', 'FEC_MOVIMIENTO_CAJABANCO', 'd'],
            ['COD. OPERACIÓN', 'COD_OPERACION', 's'],
            ['NRO. OPERACIÓN', 'NRO_OPERACION', 's'],
            ['MONEDA', 'MONEDA', 's'],
            ['TIPO OPERACIÓN CAJA', 'TIPO', 's'],
            ['CAN. INGRESO', 'CAN_INGRESO', 'n'],
            ['CAN. EGRESO', 'CAN_EGRESO', 'n'],
            ['CAN. SALDO', 'CAN_SALDO', 'n'],
            ['FLUJO CAJA', 'FLUJO_CAJA', 's'],
            ['ITEM MOVIMIENTO', 'ITEM_MOVIMIENTO', 's'],
            ['CONCEPTO CONCILIACIÓN', 'CONCEPTO_CONCILIACION', 's'],
            ['DESCRIPCIÓN', 'DESCRIPCION', 's'],
            ['GLOSA', 'TXT_GLOSA', 's'],
            ['EMPRESA AFECTA', 'EMPR_AFECTA', 's'],
            ['COD. DOCUMENTO', 'COD_DOCUMENTO', 's'],
            ['COD. TIPO DOCUMENTO', 'COD_TIPO_DOCUMENTO', 's'],
            ['DOCUMENTOS', 'DOCUMENTO', 's'],
            ['USUARIO CREACIÓN', 'USUARIOCREACION', 's'],
            ['COD. ASIENTO', 'COD_ASIENTO_DOC', 's'],
        ];
    }

    public function rcb_escribir_xlsx(array $lista, string $path): void
    {
        $cols = $this->rcb_columnas_excel();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_exists($path)) {
            unlink($path);
        }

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

        $toExcelDate = static function (string $val): ?int {
            $s = substr(trim($val), 0, 10);
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m)) {
                return (int) (25569 + (gmmktime(0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]) / 86400));
            }
            return null;
        };

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>'
            . '<col min="1" max="1" width="24" customWidth="1"/>'
            . '<col min="2" max="6" width="18" customWidth="1"/>'
            . '<col min="7" max="8" width="15" customWidth="1"/>'
            . '<col min="9" max="12" width="18" customWidth="1"/>'
            . '<col min="13" max="15" width="15" customWidth="1"/>'
            . '<col min="16" max="26" width="22" customWidth="1"/>'
            . '</cols>'
            . '<sheetData>');

        $headerXml = '<row r="1" ht="24" customHeight="1">';
        foreach ($cols as $ci => $col) {
            $ref = $colLetter($ci) . '1';
            $title = htmlspecialchars((string) $col[0], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $headerXml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . $title . '</t></is></c>';
        }
        $headerXml .= '</row>';
        fwrite($fh, $headerXml);

        $totalIngreso = 0.0;
        $totalEgreso = 0.0;
        $totalSaldo = 0.0;
        $rowNum = 2;

        foreach ($lista as $item) {
            $totalIngreso += (float) ($item['CAN_INGRESO'] ?? 0);
            $totalEgreso += (float) ($item['CAN_EGRESO'] ?? 0);
            $totalSaldo += (float) ($item['CAN_SALDO'] ?? 0);

            $rowXml = '<row r="' . $rowNum . '">';
            foreach ($cols as $ci => $col) {
                $ref = $colLetter($ci) . $rowNum;
                $tipo = $col[2] ?? 's';
                $raw = $item[$col[1]] ?? '';
                $str = trim((string) $raw);

                if ($tipo === 'd') {
                    $serial = $toExcelDate($str);
                    if ($serial !== null) {
                        $rowXml .= '<c r="' . $ref . '" s="3"><v>' . $serial . '</v></c>';
                    } else {
                        $rowXml .= '<c r="' . $ref . '" s="4"/>';
                    }
                } elseif ($tipo === 'n') {
                    $num = is_numeric($str) ? (float) $str : 0.0;
                    $rowXml .= '<c r="' . $ref . '" s="2"><v>' . $num . '</v></c>';
                } else {
                    if ($str === '' || strcasecmp($str, 'null') === 0) {
                        $rowXml .= '<c r="' . $ref . '" s="4"/>';
                    } else {
                        $safe = htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                        $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="4"><is><t>' . $safe . '</t></is></c>';
                    }
                }
            }
            $rowXml .= '</row>';
            fwrite($fh, $rowXml);
            $rowNum++;
        }

        // Fila de totales (igual que SIC actual: A="TOTAL", M=INGRESO, N=EGRESO, O=SALDO, fondo #E0E0E0)
        $totXml = '<row r="' . $rowNum . '">';
        $totXml .= '<c r="A' . $rowNum . '" t="inlineStr" s="5"><is><t>TOTAL</t></is></c>';
        for ($ci = 1; $ci < 12; $ci++) {
            $totXml .= '<c r="' . $colLetter($ci) . $rowNum . '" s="5"/>';
        }
        $totXml .= '<c r="M' . $rowNum . '" s="6"><v>' . round($totalIngreso, 2) . '</v></c>';
        $totXml .= '<c r="N' . $rowNum . '" s="6"><v>' . round($totalEgreso, 2) . '</v></c>';
        $totXml .= '<c r="O' . $rowNum . '" s="6"><v>' . round($totalSaldo, 2) . '</v></c>';
        for ($ci = 15; $ci < 26; $ci++) {
            $totXml .= '<c r="' . $colLetter($ci) . $rowNum . '" s="5"/>';
        }
        $totXml .= '</row>';
        fwrite($fh, $totXml);

        fwrite($fh, '</sheetData></worksheet>');
        fclose($fh);

        $zip = new \ZipArchive();
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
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
            . '<sheets><sheet name="Reporte Caja" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="yyyy-mm-dd"/>'
            . '</numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="8"/><name val="Cambria"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Cambria"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FF000000"/><name val="Cambria"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF002060"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE0E0E0"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="7">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>');
        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }

    public function rcb_combos_asiento(string $empresaId): array
    {
        $anio = date('Y');
        $anios = DB::connection('sqlsrv')->table('CON.PERIODO')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->select('COD_ANIO')
            ->distinct()
            ->orderBy('COD_ANIO', 'desc')
            ->pluck('COD_ANIO', 'COD_ANIO')
            ->toArray();

        $periodos = DB::connection('sqlsrv')->table('CON.PERIODO')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('COD_MES', 'asc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        $monedas = DB::connection('sqlsrv')->table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', '=', 'MONEDA')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        $tiposAsiento = DB::connection('sqlsrv')->table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', '=', 'TIPO_ASIENTO')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        $tiposDoc = DB::connection('sqlsrv')->table('STD.TIPO_DOCUMENTO')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('TXT_TIPO_DOCUMENTO', 'asc')
            ->pluck('TXT_TIPO_DOCUMENTO', 'COD_TIPO_DOCUMENTO')
            ->toArray();

        $descuentos = DB::connection('sqlsrv')->table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', '=', 'DESCUENTO')
            ->where('COD_CATEGORIA', '=', 'DCT0000000000002')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        $niveles = DB::connection('sqlsrv')->table('WEB.cuentacontables')
            ->where('empresa_id', '=', $empresaId)
            ->where('anio', '=', $anio)
            ->where('activo', '=', 1)
            ->select('nivel')
            ->distinct()
            ->orderBy('nivel', 'asc')
            ->pluck('nivel', 'nivel')
            ->toArray();

        $cuentas = DB::connection('sqlsrv')->table('WEB.cuentacontables')
            ->where('empresa_id', '=', $empresaId)
            ->where('anio', '=', $anio)
            ->where('nivel', '=', 6)
            ->where('activo', '=', 1)
            ->selectRaw("id, nro_cuenta + ' - ' + nombre AS descripcion")
            ->orderBy('id', 'asc')
            ->pluck('descripcion', 'id')
            ->toArray();

        $partidas = DB::connection('sqlsrv')->table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', '=', 'CONTABILIDAD_PARTIDA')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        $tiposIgv = DB::connection('sqlsrv')->table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', '=', 'CONTABILIDAD_IGV')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        $tiposIvap = DB::connection('sqlsrv')->table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', '=', 'CONTABILIDAD_IVAP')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        return [
            'combo_anio'           => ['' => 'Seleccione año'] + $anios,
            'combo_periodo'        => ['' => 'Seleccione periodo'] + $periodos,
            'combo_moneda'         => ['' => 'Seleccione moneda'] + $monedas,
            'combo_tipo_asiento'   => ['' => 'Seleccione tipo asiento'] + $tiposAsiento,
            'combo_tipo_documento' => ['' => 'Seleccione tipo documento'] + $tiposDoc,
            'combo_descuento'      => ['' => 'Seleccione tipo descuento'] + $descuentos,
            'combo_nivel_pc'       => ['' => 'Seleccione nivel'] + $niveles,
            'combo_cuenta'         => ['' => 'Seleccione cuenta contable'] + $cuentas,
            'combo_partida'        => ['' => 'Seleccione partida'] + $partidas,
            'combo_tipo_igv'       => ['' => 'Seleccione tipo igv'] + $tiposIgv,
            'combo_porc_tipo_igv'  => ['' => 'Seleccione porcentaje', '0' => '0%', '10' => '10%', '10.5' => '10.5%', '18' => '18%'],
            'combo_tipo_ivap'      => ['' => 'Seleccione tipo ivap'] + $tiposIvap,
            'combo_porc_tipo_ivap' => ['' => 'Seleccione porcentaje', '0' => '0%', '4' => '4%'],
            'combo_activo'         => ['1' => 'ACTIVO', '0' => 'ELIMINAR'],
        ];
    }

    public function rcb_obtener_detalle_asiento(string $empresaId, string $usuarioId, string $asientoId, string $operacionId): array
    {
        $asiento = null;
        $movimientos = [];

        if ($asientoId !== '') {
            $row = DB::connection('sqlsrv')->table('WEB.asientos')
                ->where('COD_ASIENTO', '=', $asientoId)
                ->first();
            if ($row) {
                $asiento = (array) $row;
                $movs = DB::connection('sqlsrv')->table('WEB.asientomovimientos')
                    ->where('COD_ASIENTO', '=', $asientoId)
                    ->orderBy('NRO_LINEA', 'asc')
                    ->get();
                $movimientos = array_map(fn ($m) => (array) $m, $movs->all());
            }
        }

        if (empty($asiento) && $operacionId !== '') {
            $pdo = DB::connection('sqlsrv')->getPdo();
            $stmt = $pdo->prepare(
                'SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTO_CAJA_BANCOS_SIC]
                    @anio = ?,
                    @empresa = ?,
                    @cod_contable = ?,
                    @ind_anulado = 0,
                    @igv = 0,
                    @ind_recalcular = 0,
                    @centro_costo = ?,
                    @ind_igv = 0,
                    @cod_usuario_registra = ?'
            );
            $anio = date('Y');
            $cc = '';
            $stmt->bindValue(1, $anio, PDO::PARAM_STR);
            $stmt->bindValue(2, $empresaId, PDO::PARAM_STR);
            $stmt->bindValue(3, $operacionId, PDO::PARAM_STR);
            $stmt->bindValue(4, $cc, PDO::PARAM_STR);
            $stmt->bindValue(5, $usuarioId, PDO::PARAM_STR);
            $stmt->execute();

            $sets = [];
            do {
                if ($stmt->columnCount() > 0) {
                    $sets[] = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            } while ($stmt->nextRowset());
            $stmt->closeCursor();

            $asiento = $sets[1][0] ?? ($sets[0][0] ?? []);
            $movimientos = $sets[2] ?? ($sets[1] ?? []);
            if (isset($movimientos[0]) && !is_array($movimientos[0])) {
                $movimientos = [];
            }
        }

        return [
            'asiento'           => $asiento ?: [],
            'asientomovimiento' => $movimientos,
        ];
    }

    public function rcb_ejecutar_asiento_iud(array $cabecera, string $indicador, string $empresaId, string $usuarioId): ?string
    {
        $pdo = DB::connection('sqlsrv')->getPdo();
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

        $codMoneda = (string) ($cabecera['COD_CATEGORIA_MONEDA'] ?? 'MON0000000000001');
        $monPen = DB::connection('sqlsrv')->table('CMP.CATEGORIA')->where('TXT_GRUPO', 'MONEDA')->where('COD_ESTADO', 1)->where('CODIGO_SUNAT', 'PEN')->first();
        $monUsd = DB::connection('sqlsrv')->table('CMP.CATEGORIA')->where('TXT_GRUPO', 'MONEDA')->where('COD_ESTADO', 1)->where('CODIGO_SUNAT', 'USD')->first();
        $esUsd = $codMoneda === 'MON0000000000002' || ($monUsd && $codMoneda === $monUsd->COD_CATEGORIA);

        $codTipoDoc = !empty($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO']) ? (string) $cabecera['COD_CATEGORIA_TIPO_DOCUMENTO'] : 'TDO0000000000066';
        $tipoDoc = DB::connection('sqlsrv')->table('STD.TIPO_DOCUMENTO')->where('COD_TIPO_DOCUMENTO', $codTipoDoc)->first();
        $codTipoDocRef = (string) ($cabecera['COD_CATEGORIA_TIPO_DOCUMENTO_REF'] ?? '');
        $tipoDocRef = $codTipoDocRef !== '' ? DB::connection('sqlsrv')->table('STD.TIPO_DOCUMENTO')->where('COD_TIPO_DOCUMENTO', $codTipoDocRef)->first() : null;
        $codTipoAsiento = (string) ($cabecera['COD_CATEGORIA_TIPO_ASIENTO'] ?? '');
        $tipoAsiento = $codTipoAsiento !== '' ? DB::connection('sqlsrv')->table('CMP.CATEGORIA')->where('COD_CATEGORIA', $codTipoAsiento)->first() : null;
        $codEmprCli = (string) ($cabecera['COD_EMPR_CLI'] ?? '');
        $emprCli = $codEmprCli !== '' ? DB::connection('sqlsrv')->table('STD.EMPRESA')->where('COD_EMPR', $codEmprCli)->first() : null;

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':COD_ASIENTO', (string) ($cabecera['COD_ASIENTO'] ?? ''));
        $stmt->bindValue(':IND_TIPO_OPERACION', $indicador);
        $stmt->bindValue(':COD_EMPR', $empresaId);
        $stmt->bindValue(':COD_CENTRO', (string) ($cabecera['COD_CENTRO'] ?? 'CEN0000000000001'));
        $stmt->bindValue(':COD_PERIODO', (string) ($cabecera['COD_PERIODO'] ?? ''));
        $stmt->bindValue(':COD_CATEGORIA_TIPO_ASIENTO', $tipoAsiento ? $tipoAsiento->COD_CATEGORIA : $codTipoAsiento);
        $stmt->bindValue(':TXT_CATEGORIA_TIPO_ASIENTO', $tipoAsiento ? $tipoAsiento->NOM_CATEGORIA : (string) ($cabecera['TXT_CATEGORIA_TIPO_ASIENTO'] ?? ''));
        $stmt->bindValue(':NRO_ASIENTO', (string) ($cabecera['NRO_ASIENTO'] ?? ''));
        $stmt->bindValue(':FEC_ASIENTO', !empty($cabecera['FEC_ASIENTO']) ? substr((string) $cabecera['FEC_ASIENTO'], 0, 10) : '1901-01-01');
        $stmt->bindValue(':TXT_GLOSA', (string) ($cabecera['TXT_GLOSA'] ?? ''));
        $stmt->bindValue(':COD_CATEGORIA_ESTADO_ASIENTO', (string) ($cabecera['COD_CATEGORIA_ESTADO_ASIENTO'] ?? 'IACHTE0000000025'));
        $stmt->bindValue(':TXT_CATEGORIA_ESTADO_ASIENTO', (string) ($cabecera['TXT_CATEGORIA_ESTADO_ASIENTO'] ?? 'CONFIRMADO'));
        $stmt->bindValue(':COD_CATEGORIA_MONEDA', $monPen ? $monPen->COD_CATEGORIA : $codMoneda);
        $stmt->bindValue(':TXT_CATEGORIA_MONEDA', $monPen ? $monPen->NOM_CATEGORIA : (string) ($cabecera['TXT_CATEGORIA_MONEDA'] ?? 'SOLES'));
        $stmt->bindValue(':CAN_TIPO_CAMBIO', (float) ($cabecera['CAN_TIPO_CAMBIO'] ?? 0));
        $stmt->bindValue(':CAN_TOTAL_DEBE', (float) ($cabecera['CAN_TOTAL_DEBE'] ?? 0));
        $stmt->bindValue(':CAN_TOTAL_HABER', (float) ($cabecera['CAN_TOTAL_HABER'] ?? 0));
        $stmt->bindValue(':COD_ASIENTO_EXTORNO', (string) ($cabecera['COD_ASIENTO_EXTORNO'] ?? ''));
        $stmt->bindValue(':COD_ASIENTO_EXTORNADO', (string) ($cabecera['COD_ASIENTO_EXTORNADO'] ?? ''));
        $stmt->bindValue(':IND_EXTORNO', (int) ($cabecera['IND_EXTORNO'] ?? 0));
        $stmt->bindValue(':COD_ASIENTO_MODELO', (string) ($cabecera['COD_ASIENTO_MODELO'] ?? ''));
        $stmt->bindValue(':TXT_TIPO_REFERENCIA', (string) ($cabecera['TXT_TIPO_REFERENCIA'] ?? ''));
        $stmt->bindValue(':TXT_REFERENCIA', (string) ($cabecera['TXT_REFERENCIA'] ?? ''));
        $stmt->bindValue(':COD_ESTADO', 1);
        $stmt->bindValue(':COD_USUARIO_REGISTRO', $usuarioId);
        $stmt->bindValue(':COD_MOTIVO_EXTORNO', (string) ($cabecera['COD_MOTIVO_EXTORNO'] ?? ''));
        $stmt->bindValue(':GLOSA_EXTORNO', (string) ($cabecera['GLOSA_EXTORNO'] ?? ''));
        $stmt->bindValue(':COD_EMPR_CLI', $emprCli ? $emprCli->COD_EMPR : $codEmprCli);
        $stmt->bindValue(':TXT_EMPR_CLI', $emprCli ? $emprCli->NOM_EMPR : (string) ($cabecera['TXT_EMPR_CLI'] ?? ''));
        $stmt->bindValue(':COD_CATEGORIA_TIPO_DOCUMENTO', $tipoDoc ? $tipoDoc->COD_TIPO_DOCUMENTO : $codTipoDoc);
        $stmt->bindValue(':TXT_CATEGORIA_TIPO_DOCUMENTO', $tipoDoc ? $tipoDoc->TXT_TIPO_DOCUMENTO : (string) ($cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO'] ?? ''));
        $stmt->bindValue(':NRO_SERIE', (string) ($cabecera['NRO_SERIE'] ?? ''));
        $stmt->bindValue(':NRO_DOC', (string) ($cabecera['NRO_DOC'] ?? ''));
        $stmt->bindValue(':FEC_DETRACCION', !empty($cabecera['FEC_DETRACCION']) ? substr((string) $cabecera['FEC_DETRACCION'], 0, 10) : '1901-01-01');
        $stmt->bindValue(':NRO_DETRACCION', (string) ($cabecera['NRO_DETRACCION'] ?? ''));
        $stmt->bindValue(':CAN_DESCUENTO_DETRACCION', (float) ($cabecera['CAN_DESCUENTO_DETRACCION'] ?? 0));
        $stmt->bindValue(':CAN_TOTAL_DETRACCION', (float) ($cabecera['CAN_TOTAL_DETRACCION'] ?? 0));
        $stmt->bindValue(':COD_CATEGORIA_TIPO_DOCUMENTO_REF', $tipoDocRef ? $tipoDocRef->COD_TIPO_DOCUMENTO : $codTipoDocRef);
        $stmt->bindValue(':TXT_CATEGORIA_TIPO_DOCUMENTO_REF', $tipoDocRef ? $tipoDocRef->TXT_TIPO_DOCUMENTO : (string) ($cabecera['TXT_CATEGORIA_TIPO_DOCUMENTO_REF'] ?? ''));
        $stmt->bindValue(':NRO_SERIE_REF', (string) ($cabecera['NRO_SERIE_REF'] ?? ''));
        $stmt->bindValue(':NRO_DOC_REF', (string) ($cabecera['NRO_DOC_REF'] ?? ''));
        $stmt->bindValue(':FEC_VENCIMIENTO', !empty($cabecera['FEC_VENCIMIENTO']) ? substr((string) $cabecera['FEC_VENCIMIENTO'], 0, 10) : '1901-01-01');
        $stmt->bindValue(':IND_AFECTO', (int) ($cabecera['IND_AFECTO'] ?? 0));
        $stmt->bindValue(':COD_CATEGORIA_MONEDA_CONVERSION', $esUsd && $monUsd ? $monUsd->COD_CATEGORIA : ($monPen ? $monPen->COD_CATEGORIA : $codMoneda));
        $stmt->bindValue(':TXT_CATEGORIA_MONEDA_CONVERSION', $esUsd && $monUsd ? $monUsd->NOM_CATEGORIA : ($monPen ? $monPen->NOM_CATEGORIA : 'SOLES'));
        $stmt->bindValue(':PREFIJO', 'ASTSIC');
        $stmt->execute();

        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {}
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $row ? trim((string) $row['COD_ASIENTO']) : null;
    }

    public function rcb_ejecutar_movimiento_iud(array $mov, string $op, string $codAsiento, int $linea, string $empresaId, string $usuarioId): void
    {
        $pdo = DB::connection('sqlsrv')->getPdo();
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

        $codDocRef = (string) ($mov['COD_DOC_CTBLE_REF'] ?? '');
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':op', $op);
        $stmt->bindValue(':asientoMovimiento', (string) ($mov['COD_ASIENTO_MOVIMIENTO'] ?? ''));
        $stmt->bindValue(':empresa', $empresaId);
        $stmt->bindValue(':centro', (string) ($mov['COD_CENTRO'] ?? 'CEN0000000000001'));
        $stmt->bindValue(':asiento', $codAsiento);
        $stmt->bindValue(':cuenta', (string) ($mov['COD_CUENTA_CONTABLE'] ?? ''));
        $stmt->bindValue(':txtCuenta', (string) ($mov['TXT_CUENTA_CONTABLE'] ?? ''));
        $stmt->bindValue(':glosa', (string) ($mov['TXT_GLOSA'] ?? ''));
        $stmt->bindValue(':debeMN', (float) ($mov['CAN_DEBE_MN'] ?? 0));
        $stmt->bindValue(':haberMN', (float) ($mov['CAN_HABER_MN'] ?? 0));
        $stmt->bindValue(':debeME', (float) ($mov['CAN_DEBE_ME'] ?? 0));
        $stmt->bindValue(':haberME', (float) ($mov['CAN_HABER_ME'] ?? 0));
        $stmt->bindValue(':linea', $linea);
        $stmt->bindValue(':codCuo', (string) ($mov['COD_CUO'] ?? ''));
        $stmt->bindValue(':indExtorno', (int) ($mov['IND_EXTORNO'] ?? 0));
        $stmt->bindValue(':txtTipoReferencia', (string) ($mov['TXT_TIPO_REFERENCIA'] ?? ''));
        $stmt->bindValue(':txtReferencia', (string) ($mov['TXT_REFERENCIA'] ?? ''));
        $stmt->bindValue(':codEstado', (int) ($mov['COD_ESTADO'] ?? 1));
        $stmt->bindValue(':codUsuario', $usuarioId);
        $stmt->bindValue(':codDocCtableRef', $codDocRef);
        $stmt->bindValue(':codOrdenRef', (string) ($mov['COD_ORDEN_REF'] ?? ''));
        $stmt->bindValue(':indProducto', $codDocRef !== '' ? 1 : (int) ($mov['IND_PRODUCTO'] ?? 0));
        $stmt->bindValue(':codProducto', (string) ($mov['COD_PRODUCTO'] ?? ''));
        $stmt->bindValue(':txtNombreProducto', (string) ($mov['TXT_NOMBRE_PRODUCTO'] ?? ''));
        $stmt->bindValue(':codLote', (string) ($mov['COD_LOTE'] ?? ''));
        $stmt->bindValue(':nroLineaProducto', (int) ($mov['NRO_LINEA_PRODUCTO'] ?? 0));
        $stmt->bindValue(':codEmprCliRef', (string) ($mov['COD_EMPR_CLI_REF'] ?? ''));
        $stmt->bindValue(':txtEmprCliRef', (string) ($mov['TXT_EMPR_CLI_REF'] ?? ''));
        $stmt->bindValue(':documentoRef', (string) ($mov['DOCUMENTO_REF'] ?? ''));
        $stmt->bindValue(':prefijo', 'MOVSIC');
        $stmt->execute();

        while ($stmt->columnCount() === 0 && $stmt->nextRowset()) {}
        $stmt->closeCursor();
    }
}
