<?php

namespace App\Traits;

use App\Models\Periodo;
use App\Models\PlanContable;
use Illuminate\Support\Facades\DB;
use PDO;

trait MovimientoCuentaTraits
{
    public function mc_combo_periodo_xanio_xempresa($anio, string $empresaId, string $titulo = 'Seleccione periodo'): array
    {
        $array = Periodo::where('COD_ESTADO', '=', 1)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_MES', 'DESC')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return ['' => $titulo] + $array;
    }

    public function mc_array_nivel_cuentas_contable(string $empresaId): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->orderBy('nivel', 'asc')
            ->groupBy('nivel')
            ->pluck('nivel', 'nivel')
            ->toArray();
    }

    public function mc_obtener_movimiento_cuenta(
        string $fechaInicio,
        string $fechaFin,
        string $empresaId,
        string $nroCuenta,
        int $decimales
    ): array {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.MOVIMIENTO_CUENTA_XFECHA
                @FECHA_INICIO = ?,
                @FECHA_FIN = ?,
                @COD_EMPRESA = ?,
                @COD_CUENTA = ?,
                @CAN_DIGITOS = ?'
        );

        $stmt->bindParam(1, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaFin, PDO::PARAM_STR);
        $stmt->bindParam(3, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(4, $nroCuenta, PDO::PARAM_STR);
        $stmt->bindParam(5, $decimales, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function mc_escribir_xlsx(array $lista, string $path, int $decimales = 2): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_exists($path)) {
            unlink($path);
        }

        $cols = [
            ['ID', '__index__', 'i'],
            ['PERIODO', 'PERIODO', 's'],
            ['COD. CATEGORIA ASIENTO', 'COD_CATEGORIA_TIPO_ASIENTO', 's'],
            ['CATEGORIA ASIENTO', 'TXT_CATEGORIA_TIPO_ASIENTO', 's'],
            ['FECHA EMISIÓN', 'FECHA_EMISION', 'd'],
            ['FECHA VENCIMIENTO', 'FECHA_VENCIMIENTO', 'd'],
            ['FECHA PAGO', 'FECHA_PAGO', 'd'],
            ['CÓDIGO DE ASIENTO', 'COD_ASIENTO', 's'],
            ['NRO. REGISTRO', 'NUMERO_ASIENTO', 's'],
            ['CUENTA', 'CUENTA_CONTABLE', 's'],
            ['TIPO DOCUMENTO', 'COD_SUNAT_DOCUMENTO', 's'],
            ['NRO. DOCUMENTO', 'SERIE_NUMERO', 's'],
            ['RAZÓN SOCIAL', 'NOMBRE_EMPRESA', 's'],
            ['RUC', 'NUMERO_DOCUMENTO', 's'],
            ['GLOSA', 'GLOSA', 's'],
            ['DEBE SOLES', 'DEBE_SOLES', 'n'],
            ['HABER SOLES', 'HABER_SOLES', 'n'],
            ['DEBE DÓLARES', 'DEBE_DOLARES', 'n'],
            ['HABER DÓLARES', 'HABER_DOLARES', 'n'],
            ['CUENTA IMPUTABLE', 'CUENTA_IMPUTABLE', 's'],
            ['CUENTA PUENTE', 'CUENTA_PUENTE', 's'],
            ['MONEDA', 'MONEDA', 's'],
        ];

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

        $dec = max(2, min(10, $decimales));
        $numFmt = '#,##0.' . str_repeat('0', $dec);

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetData>');

        $headerXml = '<row r="1" ht="24" customHeight="1">';
        foreach ($cols as $ci => $col) {
            $ref = $colLetter($ci) . '1';
            $title = htmlspecialchars($col[0], ENT_XML1 | ENT_QUOTES, 'UTF-8');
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
        foreach ($lista as $index => $item) {
            $rowXml = '<row r="' . $rowNum . '">';
            foreach ($cols as $ci => $col) {
                $ref = $colLetter($ci) . $rowNum;
                if ($col[2] === 'i') {
                    $rowXml .= '<c r="' . $ref . '"><v>' . ($index + 1) . '</v></c>';
                    continue;
                }
                $raw = $item[$col[1]] ?? '';
                $str = trim((string) $raw);
                if ($str === '' || strcasecmp($str, 'null') === 0) {
                    continue;
                }
                if ($col[2] === 'd') {
                    $serial = $toExcelDate($str);
                    if ($serial !== null) {
                        $rowXml .= '<c r="' . $ref . '" s="3"><v>' . $serial . '</v></c>';
                        continue;
                    }
                }
                if ($col[2] === 'n' && is_numeric($str)) {
                    $rowXml .= '<c r="' . $ref . '" s="2"><v>' . (float) $str . '</v></c>';
                } else {
                    $safe = htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $rowXml .= '<c r="' . $ref . '" t="inlineStr"><is><t>' . $safe . '</t></is></c>';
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
            . '<sheets><sheet name="Movimiento Cuenta" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="' . $numFmt . '"/>'
            . '<numFmt numFmtId="165" formatCode="yyyy-mm-dd"/>'
            . '</numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D3A6D"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF2E4E87"/></left><right style="thin"><color rgb="FF2E4E87"/></right><top style="thin"><color rgb="FF0F254A"/></top><bottom style="medium"><color rgb="FFF59E0B"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>');
        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }
}
