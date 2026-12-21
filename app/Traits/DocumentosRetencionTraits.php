<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

trait DocumentosRetencionTraits
{
    public function dr_obtener_documentos_retencion(
        string $empresaId,
        string $fechaIni,
        string $fechaFin,
        string $serie = '',
        string $numero = ''
    ): array {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.LISTAR_DOCUMENTOS_RETENCION
                @COD_EMPRESA = ?,
                @FECHA_INI = ?,
                @FECHA_FIN = ?,
                @SERIE = ?,
                @NUMERO = ?'
        );

        $stmt->bindParam(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaIni, PDO::PARAM_STR);
        $stmt->bindParam(3, $fechaFin, PDO::PARAM_STR);
        $stmt->bindParam(4, $serie, PDO::PARAM_STR);
        $stmt->bindParam(5, $numero, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function dr_columnas_excel(): array
    {
        return [
            ['RUC PROVEEDOR', 'RUC', 's'],
            ['PROVEEDOR', 'PROVEEDOR', 's'],
            ['BIEN / SERVICIO', 'BIEN_SERVICIO', 's'],
            ['ORDEN COMPRA', 'ORDEN_COMPRA', 's'],
            ['DOCUMENTO', 'COD_DOC', 's'],
            ['FECHA DOCUMENTO', 'FEC_DOC', 'd'],
            ['SERIE DOCUMENTO', 'SERIE_DOC', 's'],
            ['NUMERO DOCUMENTO', 'NRO_DOC', 's'],
            ['MONEDA', 'MONEDA', 's'],
            ['BASE', 'BASE', 'n'],
            ['IGV', 'IGV', 'n'],
            ['TOTAL', 'TOTAL', 'n'],
            ['FECHA PAGO', 'FEC_PAGO', 'd'],
            ['RETENCIÓN', 'RET', 'n'],
            ['PAGO SOLES', 'PAGO_MN', 'n'],
            ['PAGO DÓLARES', 'PAGO_ME', 'n'],
            ['TIPO CAMBIO', 'TC', 'n'],
            ['CAJA / BANCO', 'CAJA_BANCO', 's'],
            ['DESC. CAJA / BANCO', 'DESC_CAJ_BAN', 's'],
            ['COD. DOC. RETENCIÓN', 'COD_DOC_RET', 's'],
            ['DOC. RETENCIÓN', 'DOC_RETENCION', 's'],
            ['FOLIO PAGO', 'FOLIO_PAGO', 's'],
        ];
    }

    public function dr_escribir_xlsx(array $lista, string $path): void
    {
        $cols = $this->dr_columnas_excel();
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

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>'
            . '<col min="1" max="1" width="16" customWidth="1"/>'
            . '<col min="2" max="2" width="28" customWidth="1"/>'
            . '<col min="3" max="9" width="16" customWidth="1"/>'
            . '<col min="10" max="12" width="14" customWidth="1"/>'
            . '<col min="13" max="13" width="14" customWidth="1"/>'
            . '<col min="14" max="17" width="14" customWidth="1"/>'
            . '<col min="18" max="22" width="18" customWidth="1"/>'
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

        $toExcelDate = static function (string $val): ?int {
            $s = trim($val);
            if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:\s+\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?)?$/', $s, $m)) {
                return (int) (25569 + (gmmktime(0, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1]) / 86400));
            }
            if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})(?:\s+\d{2}:\d{2}(?::\d{2})?)?$/', $s, $m)) {
                return (int) (25569 + (gmmktime(0, 0, 0, (int) $m[2], (int) $m[1], (int) $m[3]) / 86400));
            }
            return null;
        };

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
                        $rowXml .= '<c r="' . $ref . '" s="4"><v>' . $serial . '</v></c>';
                    } else {
                        $rowXml .= '<c r="' . $ref . '" s="3"/>';
                    }
                } elseif ($tipo === 'n') {
                    $numStr = number_format(is_numeric($str) ? (float) $str : 0.0, 4, '.', '');
                    $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="2"><is><t>' . $numStr . '</t></is></c>';
                } else {
                    if ($str === '' || strcasecmp($str, 'null') === 0) {
                        $rowXml .= '<c r="' . $ref . '" s="3"/>';
                    } else {
                        $safe = htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                        $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="3"><is><t>' . $safe . '</t></is></c>';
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
            . '<sheets><sheet name="Pagos Retencion" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="0.0000"/>'
            . '<numFmt numFmtId="165" formatCode="yyyy-mm-dd"/>'
            . '</numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="8"/><color rgb="FF000000"/><name val="Cambria"/></font>'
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
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>');
        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }
}
