<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;
use ZipArchive;

trait ReportePagosVentasReferenciasTraits
{
    public function rpvr_obtener_datos(string $fechaIni, string $fechaFin, string $empresaId): array
    {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[REPORTE_PAGOS_VENTAS_REFERENCIAS]
                @COD_EMPR = ?,
                @FECHA_INI = ?,
                @FECHA_FIN = ?'
        );
        $stmt->bindParam(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaIni, PDO::PARAM_STR);
        $stmt->bindParam(3, $fechaFin, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function rpvr_columnas_excel(): array
    {
        return [
            ['Fecha Cobro', 'FEC_COBRO', 'd'],
            ['Nro Operacion Cobro', 'NRO_OPERACION_COBRO', 's'],
            ['Cuenta Cobro', 'CUENTA_COBRO', 's'],
            ['Importe Cobro', 'IMPORTE_COBRO', 'n'],
            ['Tipo Documento Cobro', 'TIPO_DOCUMENTO_COBRO', 's'],
            ['Documento Cobro', 'DOCUMENTO_COBRO', 's'],
            ['Codigo Div', 'COD_DIV', 's'],
            ['Cliente Div', 'CLIENTE_DIV', 's'],
            ['Fecha Div', 'FECHA_DIV', 'd'],
            ['Doc Div', 'DOC_DIV', 's'],
            ['Total Div', 'TOTAL_DIV', 'n'],
            ['Codigo Factura', 'COD_FACT', 's'],
            ['Cliente Factura', 'CLIENTE_FACT', 's'],
            ['Cliente Alterno Factura', 'CLIENTE_ALTERNOFACT', 's'],
            ['Tipo Factura', 'TIPO_FACT', 's'],
            ['Documento Factura', 'DOCUMENTO_FACT', 's'],
            ['Fecha Factura', 'FECHA_FACT', 'd'],
            ['Total Factura', 'TOTAL_FACT', 'n'],
            ['Importe Amortizado', 'IMPORTE_AMORTIZADO', 'n'],
            ['Detalle Amortizacion', 'DETALLE_AMORTIZACION', 's'],
            ['Fecha Compensacion', 'FECHA_COMPENSACION', 'd'],
            ['Compensacion', 'COMPENSACION', 's'],
        ];
    }

    /**
     * Genera el archivo .xlsx del Reporte Pagos Ventas Referencias
     * con el mismo formato que el SIC actual (proyecto/meta):
     * - Hoja: "Pagos Ventas Referencias", Calibri 10
     * - Cabecera A1:V1 en fondo #1D3A6D, texto blanco negrita centrado
     * - Columnas fecha (A, I, Q, U): serial Excel con zona horaria America/Lima
     *   y formato yyyy-mm-dd (muestra 2026-12-12 en celda y 12/12/2026 05:00:00 al editar)
     * - Columnas numéricas (D, K, R, S): #,##0.00
     * - Columnas texto: formato @
     */
    public function rpvr_escribir_xlsx(array $lista, string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_exists($path)) {
            unlink($path);
        }

        $cols = $this->rpvr_columnas_excel();
        $letters = [];
        foreach (array_keys($cols) as $ci) {
            $letter = '';
            $n = $ci + 1;
            while ($n > 0) {
                $mod = ($n - 1) % 26;
                $letter = chr(65 + $mod) . $letter;
                $n = intdiv($n - 1, 26);
            }
            $letters[$ci] = $letter;
        }

        $tzLima = new \DateTimeZone('America/Lima');
        $toExcelDateLima = static function ($raw) use ($tzLima): ?float {
            $s = trim((string) ($raw ?? ''));
            if ($s === '' || strcasecmp($s, 'null') === 0) {
                return null;
            }
            try {
                $dt = new \DateTimeImmutable($s, $tzLima);
                return 25569 + ($dt->getTimestamp() / 86400);
            } catch (\Throwable $e) {
                return null;
            }
        };

        $esc = static fn (string $v): string => htmlspecialchars($v, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>');

        // Fila 1: encabezados A1:V1 (estilo s=1)
        $headerXml = '<row r="1">';
        foreach ($cols as $ci => $col) {
            $headerXml .= '<c r="' . $letters[$ci] . '1" t="inlineStr" s="1"><is><t>' . $esc((string) $col[0]) . '</t></is></c>';
        }
        $headerXml .= '</row>';
        fwrite($fh, $headerXml);

        $rowNum = 2;
        foreach ($lista as $item) {
            $row = (array) $item;
            $rowXml = '<row r="' . $rowNum . '">';
            foreach ($cols as $ci => $col) {
                $ref = $letters[$ci] . $rowNum;
                $field = $col[1];
                $tipo = $col[2];
                $raw = $row[$field] ?? null;

                if ($tipo === 'd') {
                    $serial = !empty($raw) ? $toExcelDateLima($raw) : null;
                    if ($serial !== null) {
                        $rowXml .= '<c r="' . $ref . '" s="3"><v>' . $serial . '</v></c>';
                    } else {
                        $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="3"><is><t></t></is></c>';
                    }
                } elseif ($tipo === 'n') {
                    if (!empty($raw) && is_numeric($raw)) {
                        $rowXml .= '<c r="' . $ref . '" s="2"><v>' . (float) $raw . '</v></c>';
                    } else {
                        $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="2"><is><t></t></is></c>';
                    }
                } else {
                    $str = $raw === null ? '' : (string) $raw;
                    $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="4"><is><t>' . $esc($str) . '</t></is></c>';
                }
            }
            $rowXml .= '</row>';
            fwrite($fh, $rowXml);
            $rowNum++;
        }

        fwrite($fh, '</sheetData></worksheet>');
        fclose($fh);

        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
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
            . '<sheets><sheet name="Pagos Ventas Referencias" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        // Estilos:
        // s=0: Normal (Calibri 10)
        // s=1: Cabecera (#1D3A6D, Calibri 10 bold blanco, centrado)
        // s=2: Número (#,##0.00, Calibri 10)
        // s=3: Fecha (yyyy-mm-dd, Calibri 10)
        // s=4: Texto (@, Calibri 10)
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '<numFmt numFmtId="165" formatCode="yyyy-mm-dd"/>'
            . '</numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D3A6D"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '</cellXfs>'
            . '</styleSheet>');

        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }
}
