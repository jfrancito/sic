<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

trait ReporteDivSaldosTraits
{
    public function rds_obtener_div_saldos(string $fechaCorte, string $empresaId, string $indReporte): array
    {
        $codCentro = '';
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.REPORTE_DIV_SALDOS
                @CODEMPRESA = ?,
                @FECHAINI = ?,
                @FECHAFIN = ?,
                @CODCENTRO = ?,
                @IND_REPORTE = ?'
        );
        $stmt->bindParam(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaCorte, PDO::PARAM_STR);
        $stmt->bindParam(3, $fechaCorte, PDO::PARAM_STR);
        $stmt->bindParam(4, $codCentro, PDO::PARAM_STR);
        $stmt->bindParam(5, $indReporte, PDO::PARAM_STR);
        $stmt->execute();

        $results = [];
        do {
            if ($stmt->columnCount() > 0) {
                $results[] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            }
        } while ($stmt->nextRowset());
        $stmt->closeCursor();

        $rows = $results[0] ?? [];
        $dateFields = ['FEC_DIV_ORIGINAL', 'FEC_DIV_VEN_ORIGINAL', 'FEC_CPE_ORIGINAL', 'FEC_CPE_VEN_ORIGINAL'];
        foreach ($rows as &$row) {
            foreach ($dateFields as $df) {
                if (!empty($row[$df])) {
                    $val = trim((string) $row[$df]);
                    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $val)) {
                        $row[$df] = substr($val, 0, 10);
                    }
                }
            }
        }
        unset($row);

        return $rows;
    }

    public function rds_columnas_excel(): array
    {
        return [
            ['NRO_CONTRATO', 'NRO_CONTRATO', 's'],
            ['COD_DIV', 'COD_DIV', 's'],
            ['NRO_DIV', 'NRO_DIV', 's'],
            ['FECHA_DIV', 'FEC_DIV_ORIGINAL', 'd'],
            ['FECHA_VEN_DIV', 'FEC_DIV_VEN_ORIGINAL', 'd'],
            ['TITULAR_DIV', 'TITULAR_DIV', 's'],
            ['IMPORTE_DIV', 'IMPORTE_DIV', 'n'],
            ['TOTAL NCI', 'TOTAL_NCI', 'n'],
            ['COBRADO', 'COBRADO', 'n'],
            ['POR_COBRAR', 'POR_COBRAR', 'n'],
            ['COD_DOCUMENTO_CTBLE', 'COD_DOCUMENTO_CTBLE', 's'],
            ['TXT_CATEGORIA_TIPO_DOC', 'TXT_CATEGORIA_TIPO_DOC', 's'],
            ['NRO_SERIE', 'NRO_SERIE', 's'],
            ['NRO_DOC', 'NRO_DOC', 's'],
            ['FECHA_DOC', 'FEC_CPE_ORIGINAL', 'd'],
            ['FECHA_VEN_DOC', 'FEC_CPE_VEN_ORIGINAL', 'd'],
            ['TITULAR_DOC', 'TITULAR_DOC', 's'],
            ['ALTERNATIVO_DOC', 'ALTERNATIVO_DOC', 's'],
            ['TOTAL_DOC', 'TOTAL_DOC', 'n'],
            ['TOTAL NC', 'TOTAL_NC', 'n'],
            ['TOTAL ND', 'TOTAL_ND', 'n'],
            ['CAN_AMORTIZADO', 'CAN_AMORTIZADO', 'n'],
            ['FILA', 'FILA', 's'],
        ];
    }

    public function rds_escribir_xlsx(array $lista, string $path): void
    {
        $cols = $this->rds_columnas_excel();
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
            . '<col min="1" max="3" width="18" customWidth="1"/>'
            . '<col min="4" max="5" width="15" customWidth="1"/>'
            . '<col min="6" max="6" width="32" customWidth="1"/>'
            . '<col min="7" max="10" width="15" customWidth="1"/>'
            . '<col min="11" max="14" width="18" customWidth="1"/>'
            . '<col min="15" max="16" width="15" customWidth="1"/>'
            . '<col min="17" max="18" width="32" customWidth="1"/>'
            . '<col min="19" max="22" width="15" customWidth="1"/>'
            . '<col min="23" max="23" width="10" customWidth="1"/>'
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

        $rowNum = 2;
        foreach ($lista as $item) {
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
            . '<sheets><sheet name="DIV Saldos" sheetId="1" r:id="rId1"/></sheets>'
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
            . '<fonts count="2">'
            . '<font><sz val="9"/><name val="Cambria"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Cambria"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF002060"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>');
        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }
}
