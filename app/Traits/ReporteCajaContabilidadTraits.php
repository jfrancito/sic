<?php

namespace App\Traits;

use App\Models\CajaBanco;
use App\Models\Centro;
use Illuminate\Support\Facades\DB;
use PDO;

trait ReporteCajaContabilidadTraits
{
    public function rcc_combo_centro(): array
    {
        $array = Centro::where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_CENTRO', 'asc')
            ->pluck('NOM_CENTRO', 'COD_CENTRO')
            ->toArray();

        return ['TODOS' => 'TODOS'] + $array;
    }

    public function rcc_combo_caja(string $empresaId, string $codCentro = ''): array
    {
        $codCentro = strtoupper(trim($codCentro)) === 'TODOS' ? '' : trim($codCentro);

        $q = CajaBanco::where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', 1)
            ->where('IND_BANCO', '=', 0)
            ->where('IND_CAJA', '=', 1)
            ->where('TXT_CAJA_BANCO', '<>', 'CAJA VARIOS');

        if ($codCentro !== '') {
            $q->where('COD_CENTRO', '=', $codCentro);
        }

        $array = $q->orderBy('TXT_CAJA_BANCO', 'asc')
            ->pluck('TXT_CAJA_BANCO', 'COD_CAJA_BANCO')
            ->toArray();

        return ['TODOS' => 'TODOS'] + $array;
    }

    public function rcc_obtener_reporte_caja(
        string $empresaId,
        string $codCentro,
        string $fechaIni,
        string $fechaFin,
        string $codCajaBanco
    ): array {
        $codCentro = strtoupper(trim($codCentro)) === 'TODOS' ? '' : trim($codCentro);
        $codCajaBanco = strtoupper(trim($codCajaBanco)) === 'TODOS' ? '' : trim($codCajaBanco);

        $tipoOperacion = 'MOV';
        $tipoMovimiento = '';
        $indCaja = '1';
        $indBanco = '0';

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

    public function rcc_columnas_excel(): array
    {
        return [
            ['FECHA REGISTRO', 'FEC_REGISTRO', 's'],
            ['FECHA COBRO', 'FEC_MOVIMIENTO', 's'],
            ['TIPO OPERACIÓN', 'TIPO_OP', 's'],
            ['NOMBRE CAJA', 'NOM_BANCO', 's'],
            ['ZONA', 'CENTRO', 's'],
            ['NRO. RECIBO', 'NRO_RECIBO', 's'],
            ['DESCRIPCIÓN', 'DESCRIPCION', 's'],
            ['CLIENTE / PROVEEDOR', 'CLI_PR', 's'],
            ['NRO. DIV. / OC', 'NRO_DIV_OC', 's'],
            ['NRO. CPE.', 'NRO_CPE', 's'],
            ['INGRESO', 'CAN_INGRESO', 'n'],
            ['EGRESO', 'CAN_EGRESO', 'n'],
            ['USUARIO ENCARGADO', 'COD_USUARIO_CREA_AUD', 's'],
        ];
    }

    public function rcc_escribir_xlsx(array $lista, string $path): void
    {
        $cols = $this->rcc_columnas_excel();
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
            . '<col min="1" max="2" width="15" customWidth="1"/>'
            . '<col min="3" max="3" width="16" customWidth="1"/>'
            . '<col min="4" max="4" width="28" customWidth="1"/>'
            . '<col min="5" max="6" width="14" customWidth="1"/>'
            . '<col min="7" max="8" width="38" customWidth="1"/>'
            . '<col min="9" max="10" width="28" customWidth="1"/>'
            . '<col min="11" max="12" width="15" customWidth="1"/>'
            . '<col min="13" max="13" width="20" customWidth="1"/>'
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
        $rowNum = 2;

        foreach ($lista as $item) {
            $totalIngreso += (float) ($item['CAN_INGRESO'] ?? 0);
            $totalEgreso += (float) ($item['CAN_EGRESO'] ?? 0);

            $rowXml = '<row r="' . $rowNum . '">';
            foreach ($cols as $ci => $col) {
                $ref = $colLetter($ci) . $rowNum;
                $tipo = $col[2] ?? 's';
                $raw = $item[$col[1]] ?? '';
                $str = trim((string) $raw);

                if ($ci === 0 || $ci === 1) {
                    $serial = $toExcelDate($str);
                    if ($serial !== null) {
                        $rowXml .= '<c r="' . $ref . '" s="3"><v>' . $serial . '</v></c>';
                    } elseif ($str !== '' && strcasecmp($str, 'null') !== 0) {
                        $safe = htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                        $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="3"><is><t>' . $safe . '</t></is></c>';
                    }
                } elseif ($tipo === 'n') {
                    $num = is_numeric($str) ? (float) $str : 0.0;
                    $rowXml .= '<c r="' . $ref . '" s="2"><v>' . $num . '</v></c>';
                } else {
                    if ($str !== '' && strcasecmp($str, 'null') !== 0) {
                        $safe = htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                        $rowXml .= '<c r="' . $ref . '" t="inlineStr"><is><t>' . $safe . '</t></is></c>';
                    }
                }
            }
            $rowXml .= '</row>';
            fwrite($fh, $rowXml);
            $rowNum++;
        }

        // Fila de totales al final (igual que el SIC actual: A:J combinadas "Total", K Ingreso, L Egreso)
        $totXml = '<row r="' . $rowNum . '">';
        $totXml .= '<c r="A' . $rowNum . '" t="inlineStr" s="4"><is><t>Total</t></is></c>';
        for ($ci = 1; $ci <= 9; $ci++) {
            $totXml .= '<c r="' . $colLetter($ci) . $rowNum . '" s="4"/>';
        }
        $totXml .= '<c r="K' . $rowNum . '" s="5"><v>' . round($totalIngreso, 2) . '</v></c>';
        $totXml .= '<c r="L' . $rowNum . '" s="5"><v>' . round($totalEgreso, 2) . '</v></c>';
        $totXml .= '<c r="M' . $rowNum . '" s="4"/>';
        $totXml .= '</row>';
        fwrite($fh, $totXml);

        fwrite($fh, '</sheetData><mergeCells count="1"><mergeCell ref="A' . $rowNum . ':J' . $rowNum . '"/></mergeCells></worksheet>');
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
            . '<font><sz val="9"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D3A6D"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="6">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="2" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>');
        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }
}
