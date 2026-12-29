<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use PDO;

trait ReporteIntegridadLiquidacionTraits
{
    public function ril_obtener_integridad_liquidacion(string $fechaInicio, string $fechaFin, string $empresaId): array
    {
        $tiposDoc = 'TDO0000000000080,TDO0000000000085,TDO0000000000004,TDO0000000000001';
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC WEB.REPORTE_INTEGRIDAD_LIQUIDACION_COMPRA
                @COD_EMPR = ?,
                @FEC_INI = ?,
                @FEC_FIN = ?,
                @COD_TIPO_DOC = ?'
        );
        $stmt->bindParam(1, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindParam(3, $fechaFin, PDO::PARAM_STR);
        $stmt->bindParam(4, $tiposDoc, PDO::PARAM_STR);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $rows;
    }

    public function ril_generar_asientos_masivo(
        string $fechaInicio,
        string $fechaFin,
        string $empresaId,
        string $usuario,
        int $regenerar
    ): array {
        $stmt = DB::connection('sqlsrv')->getPdo()->prepare(
            'SET NOCOUNT ON; EXEC [WEB].[GENERAR_ASIENTOS_LIQUIDACIONES_MASIVO]
                @FEC_INICIO = ?,
                @FEC_FIN = ?,
                @COD_EMPR = ?,
                @COD_USUARIO = ?,
                @REGENERAR = ?'
        );
        $stmt->bindParam(1, $fechaInicio, PDO::PARAM_STR);
        $stmt->bindParam(2, $fechaFin, PDO::PARAM_STR);
        $stmt->bindParam(3, $empresaId, PDO::PARAM_STR);
        $stmt->bindParam(4, $usuario, PDO::PARAM_STR);
        $stmt->bindParam(5, $regenerar, PDO::PARAM_INT);
        $stmt->execute();

        $allResults = [];
        do {
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($rows)) {
                $allResults[] = $rows;
            }
        } while ($stmt->nextRowset());
        $stmt->closeCursor();

        $final = !empty($allResults) ? end($allResults) : [];

        return !empty($final) ? $final[0] : [
            'status'                 => 'SUCCESS',
            'total_procesados'       => 0,
            'total_asientos_creados' => 0,
            'mensaje'                => 'Proceso ejecutado sin resultados.',
        ];
    }

    public function ril_columnas_excel(): array
    {
        return [
            ['INDICADOR', 'INDIC', 's'],
            ['FECHA DOCUMENTO', 'FEC_DOC', 'f'],
            ['TIPO DOCUMENTO', 'TIPO_DOC_FORMAL', 's'],
            ['NOMBRE CENTRO', 'NOM_CENTRO', 's'],
            ['NUMERO SERIE', 'NRO_SERIE_FORMAL', 's'],
            ['NUMERO DOCUMENTO', 'NRO_DOC_FORMAL', 's'],
            ['PROVEEDOR INTERNO', 'TXT_EMPRESA', 's'],
            ['PROVEEDOR FACTURADO', 'EMPR_DOC_FORMAL', 's'],
            ['RUC PROVEEDOR FACTURADO', 'NRO_RUC_FORMAL', 's'],
            ['MEDIO DE PAGO', 'NOM_MEDIO_PAGO', 's'],
            ['FECHA DE OPERACIÓN', 'FEC_OPERACION', 'f'],
            ['CAJA / BANCO', 'NOM_CAJA_BANCO', 's'],
            ['SERIE NI', 'TXT_SERIE_NI', 's'],
            ['NUMERO NI', 'TXT_NUMERO_NI', 's'],
            ['CANTIDAD PRODUCTO', 'CAN_PRODUCTO', 'n'],
            ['PRECIO UNIT. IGV', 'CAN_PRECIO_UNIT_IGV', 'n'],
            ['TOTAL IMPORTE', 'CAN_IMPORTE', 'n'],
            ['NOMBRE PRODUCTO', 'TXT_NOMBRE_PRODUCTO', 's'],
            ['GLOSA', 'TXT_GLOSA', 's'],
            ['CÓDIGO DOCUMENTO', 'CODIGO', 's'],
            ['ESTADO DOCUMENTO', 'ESTADO', 's'],
            ['TOTAL DOCUMENTO', 'TOTAL_DOCUMENTO', 'n'],
            ['TOTAL ANTICIPO', 'TOTAL_ANTICIPO_DOC', 'n'],
            ['CÓDIGO ASIENTO', 'COD_ASIENTO', 's'],
            ['TOTAL ASIENTO', 'TOTAL_ASIENTO', 'n'],
            ['PERIODO ASIENTO', 'PERIODO_ASIENTO', 's'],
            ['FECHA ASIENTO', 'FEC_ASIENTO', 'f'],
        ];
    }

    /**
     * Genera el archivo Excel de Integridad de Liquidación replicando exactamente
     * llenarexcelliquidacion (Box\Spout) del SIC actual:
     * - Hoja Sheet1, sin congelar paneles
     * - Cabecera: Cambria 10 Bold blanco, fondo #002060, centrado, borde negro fino
     * - Datos: Cambria 8 negro, borde negro fino, sin wrapText
     *   - Sin COD_ASIENTO: fondo #EC5252
     *   - Con COD_ASIENTO: fondo #FFFFFF
     *   - Fechas (FEC_DOC, FEC_OPERACION, FEC_ASIENTO): texto alineado a la derecha
     *   - Números: number_format(..., 6, '.', '') con formato 0.000000 alineado a la derecha
     */
    public function ril_escribir_xlsx(array $lista, string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (file_exists($path)) {
            unlink($path);
        }

        $cols = $this->ril_columnas_excel();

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

        $xmlEsc = static function (string $val): string {
            // Eliminar caracteres de control XML inválidos
            $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $val) ?? '';
            return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        };

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>');

        // Fila 1: Cabecera (s="1")
        $headerXml = '<row r="1">';
        foreach ($cols as $ci => $col) {
            $ref = $colLetter($ci) . '1';
            $headerXml .= '<c r="' . $ref . '" t="inlineStr" s="1"><is><t>' . $xmlEsc((string) $col[0]) . '</t></is></c>';
        }
        $headerXml .= '</row>';
        fwrite($fh, $headerXml);

        // Filas 2+: Datos
        $rowNum = 2;
        foreach ($lista as $item) {
            $sinAsiento = is_null($item['COD_ASIENTO'] ?? null) || empty($item['COD_ASIENTO']);
            // Offset de estilos: sin error => 2 (general), 3 (fecha), 4 (number)
            //                    con error => 5 (general), 6 (fecha), 7 (number)
            $baseStyle = $sinAsiento ? 5 : 2;

            $rowXml = '<row r="' . $rowNum . '">';
            foreach ($cols as $ci => $col) {
                $ref = $colLetter($ci) . $rowNum;
                $campo = $col[1];
                $tipo = $col[2];
                $raw = $item[$campo] ?? null;

                if ($tipo === 'n') {
                    $styleIdx = $baseStyle + 2;
                    $val = number_format((float) ($raw ?? 0), 6, '.', '');
                    $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="' . $styleIdx . '"><is><t>' . $val . '</t></is></c>';
                } else {
                    $styleIdx = ($tipo === 'f') ? ($baseStyle + 1) : $baseStyle;
                    if ($raw === null || (string) $raw === '') {
                        $rowXml .= '<c r="' . $ref . '" s="' . $styleIdx . '"/>';
                    } else {
                        $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="' . $styleIdx . '"><is><t>' . $xmlEsc((string) $raw) . '</t></is></c>';
                    }
                }
            }
            $rowXml .= '</row>';
            fwrite($fh, $rowXml);
            $rowNum++;
        }

        fwrite($fh, '</sheetData></worksheet>');
        fclose($fh);

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1">'
            . '<numFmt numFmtId="164" formatCode="0.000000"/>'
            . '</numFmts>'
            . '<fonts count="3">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Cambria"/></font>'
            . '<font><sz val="8"/><color rgb="FF000000"/><name val="Cambria"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF002060"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFFFFF"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEC5252"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FF000000"/></left>'
            . '<right style="thin"><color rgb="FF000000"/></right>'
            . '<top style="thin"><color rgb="FF000000"/></top>'
            . '<bottom style="thin"><color rgb="FF000000"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" wrapText="0"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" wrapText="0"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" wrapText="0"/></xf>'
            . '<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" wrapText="0"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" wrapText="0"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" wrapText="0"/></xf>'
            . '<xf numFmtId="164" fontId="2" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" wrapText="0"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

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
