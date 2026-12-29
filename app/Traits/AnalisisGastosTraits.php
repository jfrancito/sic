<?php

namespace App\Traits;

use App\Models\Periodo;
use App\Models\PlanContable;
use Illuminate\Support\Facades\DB;
use PDO;

trait AnalisisGastosTraits
{
    public function ag_combo_periodo($anio, string $empresaId, string $titulo = 'Seleccione periodo'): array
    {
        $array = Periodo::where('COD_ESTADO', '=', 1)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_EMPR', '=', $empresaId)
            ->orderBy('COD_MES', 'DESC')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return ['' => $titulo] + $array;
    }

    public function ag_array_nivel_cuentas(string $empresaId): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->orderBy('nivel', 'asc')
            ->groupBy('nivel')
            ->pluck('nivel', 'nivel')
            ->toArray();
    }

    public function ag_obtener_analisis_gastos(
        string $periodoIni,
        string $periodoFin,
        string $cuentaIni,
        string $cuentaFin,
        string $anio,
        string $empresaId
    ): array {
        $indReporte = '6';
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; SET ARITHABORT ON; EXEC [WEB].[REPORTES_CONTABILIDAD_ASIENTOS_OPERATIVO]
                @COD_PERIODO = ?,
                @COD_PERIODO_FIN = ?,
                @IND_REPORTE = ?,
                @COD_CUENTA_INI = ?,
                @COD_CUENTA_FIN = ?,
                @COD_ANIO = ?,
                @COD_EMPRESA = ?'
        );
        $stmt->bindParam(1, $periodoIni, PDO::PARAM_STR);
        $stmt->bindParam(2, $periodoFin, PDO::PARAM_STR);
        $stmt->bindParam(3, $indReporte, PDO::PARAM_STR);
        $stmt->bindParam(4, $cuentaIni, PDO::PARAM_STR);
        $stmt->bindParam(5, $cuentaFin, PDO::PARAM_STR);
        $stmt->bindParam(6, $anio, PDO::PARAM_STR);
        $stmt->bindParam(7, $empresaId, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->columnCount() > 0 ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        $stmt->closeCursor();

        return $rows;
    }

    /**
     * Prepara periodos dinámicos, filas del cuerpo y fila de totales ($ultimo) igual que meta.
     */
    public function ag_preparar_datos_web(array $lista): array
    {
        if (empty($lista)) {
            return [
                'periodos' => [],
                'data'     => [],
                'footer'   => null,
            ];
        }

        $headers = array_keys($lista[0]);
        $periodos = count($headers) > 5
            ? array_values(array_map('strval', array_slice($headers, 4, -1)))
            : [];

        $normalizar = static function (array $row) use ($periodos): array {
            foreach ($periodos as $p) {
                $row[$p] = (float) ($row[$p] ?? 0);
            }
            $row['TOTAL'] = (float) ($row['TOTAL'] ?? 0);
            return $row;
        };

        $totalRows = count($lista);
        $ultimo = $normalizar($lista[$totalRows - 1]);
        $cuerpo = [];
        for ($i = 0; $i < $totalRows - 1; $i++) {
            $cuerpo[] = $normalizar($lista[$i]);
        }

        return [
            'periodos' => $periodos,
            'data'     => $cuerpo,
            'footer'   => $ultimo,
        ];
    }

    /**
     * Genera el Excel .xlsx de Análisis de Gastos Mensual fiel a meta (título, niveles A/B/C/D, bordes y fila TOTALES).
     */
    public function ag_escribir_xlsx(array $lista, string $path, string $sheetName, string $titulo): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_exists($path)) {
            unlink($path);
        }

        $prep = $this->ag_preparar_datos_web($lista);
        $periodos = $prep['periodos'];
        $cuerpo = $prep['data'];
        $ultimo = $prep['footer'];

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

        $xmlEsc = static fn ($s): string => htmlspecialchars((string) $s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $safeSheet = preg_replace('/[\\\\\\/?*\\[\\]:]/', '', substr($sheetName, 0, 31)) ?: 'AnalisisGastos';
        $totalCols = 2 + count($periodos) + 1;
        $lastCol = $colLetter($totalCols - 1);

        // Estilos:
        // 0: normal texto (borde negro)
        // 1: header azul marino (#1D3A6D, blanco negrita centrado, borde negro)
        // 2: normal número (#,##0.00 derecha, borde negro)
        // 3: footer texto gris (#E0E0E0, negro negrita centrado, borde negro)
        // 4: footer número gris (#E0E0E0, negro negrita #,##0.00 derecha, borde negro)
        // 5/6: Nivel A (#5F99F5) texto / número
        // 7/8: Nivel B (#577CB9) texto / número
        // 9/10: Nivel C (#ADD8E6) texto / número
        // 11/12: Nivel D (#3BC4FA) texto / número
        $nivelMap = [
            'A' => [5, 6],
            'B' => [7, 8],
            'C' => [9, 10],
            'D' => [11, 12],
        ];

        // Calcular anchos automáticos de columna para que nada aparezca comprimido ni como ###
        $maxLens = array_fill(0, $totalCols, 10);
        $maxLens[0] = max(12, mb_strlen('CUENTA') + 4);
        $maxLens[1] = max(36, mb_strlen('GLOSA') + 6);
        foreach ($periodos as $pi => $p) {
            $maxLens[2 + $pi] = max(18, mb_strlen((string) $p) + 6);
        }
        $maxLens[$totalCols - 1] = 20;

        $allRowsForWidth = $ultimo !== null ? array_merge($cuerpo, [$ultimo]) : $cuerpo;
        foreach ($allRowsForWidth as $item) {
            $ctaLen = mb_strlen(trim((string) ($item['NRO_CUENTA'] ?? ''))) + 4;
            if ($ctaLen > $maxLens[0]) {
                $maxLens[0] = $ctaLen;
            }
            $glosaLen = mb_strlen(trim((string) ($item['NOM_CUENTA'] ?? ''))) + 5;
            if ($glosaLen > $maxLens[1]) {
                $maxLens[1] = min(65, $glosaLen);
            }
            foreach ($periodos as $pi => $p) {
                $fmtLen = mb_strlen(number_format((float) ($item[$p] ?? 0), 2, '.', ',')) + 4;
                if ($fmtLen > $maxLens[2 + $pi]) {
                    $maxLens[2 + $pi] = $fmtLen;
                }
            }
            $totLen = mb_strlen(number_format((float) ($item['TOTAL'] ?? 0), 2, '.', ',')) + 4;
            if ($totLen > $maxLens[$totalCols - 1]) {
                $maxLens[$totalCols - 1] = $totLen;
            }
        }

        $colsXml = '<cols>';
        foreach ($maxLens as $ci => $w) {
            $colNum = $ci + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        $merges = ['A1:' . $lastCol . '1'];

        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="2" topLeftCell="A3" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . $colsXml
            . '<sheetData>');

        // Fila 1: Título
        $xml = '<row r="1" ht="24" customHeight="1">';
        $xml .= '<c r="A1" t="inlineStr" s="1"><is><t>' . $xmlEsc($titulo) . '</t></is></c>';
        for ($c = 1; $c < $totalCols; $c++) {
            $xml .= '<c r="' . $colLetter($c) . '1" s="1"/>';
        }
        $xml .= '</row>';
        fwrite($fh, $xml);

        // Fila 2: Cabeceras
        $headersRow = array_merge(['CUENTA', 'GLOSA'], $periodos, ['TOTAL']);
        $xml = '<row r="2" ht="22" customHeight="1">';
        foreach ($headersRow as $ci => $h) {
            $hStr = trim((string) $h);
            if ($hStr !== '' && ctype_digit($hStr)) {
                $xml .= '<c r="' . $colLetter($ci) . '2" s="1"><v>' . $hStr . '</v></c>';
            } else {
                $xml .= '<c r="' . $colLetter($ci) . '2" t="inlineStr" s="1"><is><t>' . $xmlEsc($hStr) . '</t></is></c>';
            }
        }
        $xml .= '</row>';
        fwrite($fh, $xml);

        // Cuerpo
        $rowNum = 3;
        foreach ($cuerpo as $item) {
            $orden = (string) ($item['ORDEN_AL'] ?? '');
            [$sTxt, $sNum] = $nivelMap[$orden] ?? [0, 2];

            $xml = '<row r="' . $rowNum . '">';
            $cta = trim((string) ($item['NRO_CUENTA'] ?? ''));
            $glosa = (string) ($item['NOM_CUENTA'] ?? '');
            if ($cta !== '' && ctype_digit($cta)) {
                $xml .= '<c r="A' . $rowNum . '" s="' . $sTxt . '"><v>' . $cta . '</v></c>';
            } elseif ($cta !== '') {
                $xml .= '<c r="A' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $xmlEsc($cta) . '</t></is></c>';
            } else {
                $xml .= '<c r="A' . $rowNum . '" s="' . $sTxt . '"/>';
            }
            $xml .= $glosa !== ''
                ? '<c r="B' . $rowNum . '" t="inlineStr" s="' . $sTxt . '"><is><t>' . $xmlEsc($glosa) . '</t></is></c>'
                : '<c r="B' . $rowNum . '" s="' . $sTxt . '"/>';

            $ci = 2;
            foreach ($periodos as $p) {
                $val = number_format((float) ($item[$p] ?? 0), 2, '.', '');
                $xml .= '<c r="' . $colLetter($ci) . $rowNum . '" s="' . $sNum . '"><v>' . $val . '</v></c>';
                $ci++;
            }
            $totVal = number_format((float) ($item['TOTAL'] ?? 0), 2, '.', '');
            $xml .= '<c r="' . $colLetter($ci) . $rowNum . '" s="' . $sNum . '"><v>' . $totVal . '</v></c>';
            $xml .= '</row>';
            fwrite($fh, $xml);
            $rowNum++;
        }

        // Pie TOTALES ($ultimo)
        if ($ultimo !== null) {
            $merges[] = 'A' . $rowNum . ':B' . $rowNum;
            $xml = '<row r="' . $rowNum . '" ht="20" customHeight="1">';
            $xml .= '<c r="A' . $rowNum . '" t="inlineStr" s="3"><is><t>' . $xmlEsc($ultimo['NOM_CUENTA'] ?? 'TOTAL GENERAL') . '</t></is></c>';
            $xml .= '<c r="B' . $rowNum . '" s="3"/>';
            $ci = 2;
            foreach ($periodos as $p) {
                $val = number_format((float) ($ultimo[$p] ?? 0), 2, '.', '');
                $xml .= '<c r="' . $colLetter($ci) . $rowNum . '" s="4"><v>' . $val . '</v></c>';
                $ci++;
            }
            $totVal = number_format((float) ($ultimo['TOTAL'] ?? 0), 2, '.', '');
            $xml .= '<c r="' . $colLetter($ci) . $rowNum . '" s="4"><v>' . $totVal . '</v></c>';
            $xml .= '</row>';
            fwrite($fh, $xml);
        }

        fwrite($fh, '</sheetData>');
        fwrite($fh, '<mergeCells count="' . count($merges) . '">');
        foreach ($merges as $m) {
            fwrite($fh, '<mergeCell ref="' . $m . '"/>');
        }
        fwrite($fh, '</mergeCells></worksheet>');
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
            . '<sheets><sheet name="' . $xmlEsc($safeSheet) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1">'
            . '<numFmt numFmtId="164" formatCode="#,##0.00"/>'
            . '</numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="9"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="9"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="8">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D3A6D"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE0E0E0"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF5F99F5"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF577CB9"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFADD8E6"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF3BC4FA"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="13">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="164" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="164" fontId="2" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="164" fontId="2" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            . '<xf numFmtId="164" fontId="2" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>');
        $zip->addFile($sheetXmlPath, 'xl/worksheets/sheet1.xml');
        $zip->close();
        @unlink($sheetXmlPath);
    }
}
