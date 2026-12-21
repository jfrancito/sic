<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Helpers genéricos compartidos por todos los módulos migrados
 * (combos, formatos). La lógica propia de cada opción va en su propio Trait.
 */
trait GeneralesTraits
{
    /**
     * Combo a partir de un array [valor => texto] con un título inicial.
     */
    public function gn_combo_array(string $titulo, string $todo, array $array): array
    {
        if ($todo === 'TODO') {
            return ['' => $titulo, $todo => $todo] + $array;
        }
        return ['' => $titulo] + $array;
    }

    /**
     * Combo a partir de un grupo de CMP.CATEGORIA.
     * Si se pasa $incluirId (ej. en edición), incluye ese registro aunque esté inactivo (COD_ESTADO=0)
     * para que el select no quede vacío al modificar registros históricos.
     */
    public function gn_combo_categoria(string $txt_grupo, string $titulo, string $todo = '', ?string $incluirId = null): array
    {
        $incluirId = trim((string) ($incluirId ?? ''));

        $query = DB::table('CMP.CATEGORIA')
            ->where('TXT_GRUPO', '=', $txt_grupo)
            ->where(function ($q) use ($incluirId) {
                $q->where('COD_ESTADO', '=', 1);
                if ($incluirId !== '') {
                    $q->orWhere('COD_CATEGORIA', '=', $incluirId);
                }
            });

        $array = $query->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')->toArray();

        return $this->gn_combo_array($titulo, $todo, $array);
    }

    /**
     * Combo genérico desde cualquier tabla con COD_ESTADO = 1 (ej. STD.TIPO_DOCUMENTO).
     */
    public function gn_combo_tabla(string $tabla, string $colId, string $colTexto, string $titulo = '', string $todo = ''): array
    {
        $rows = DB::table($tabla)
            ->where('COD_ESTADO', '=', 1)
            ->orderBy($colTexto, 'asc')
            ->get([$colId, $colTexto]);

        $array = [];
        foreach ($rows as $r) {
            $array[trim((string) $r->$colId)] = trim((string) $r->$colTexto);
        }

        if ($titulo === '') {
            return $array;
        }
        return $this->gn_combo_array($titulo, $todo, $array);
    }

    /** Combo estándar Tipo de Cliente (Tercero / Relacionada). */
    public function gn_combo_tipo_cliente(): array
    {
        return [
            ''  => 'Seleccione tipo de cliente',
            '0' => 'Tercero',
            '1' => 'Relacionada',
        ];
    }

    /**
     * Genera un ID maestro estilo 1CIX00000001 (SQL Server) para una tabla.
     */
    public function gn_crear_id_maestra(string $tabla, string $columna = 'id', string $prefijo = '1CIX'): string
    {
        $max   = DB::table($tabla)->selectRaw("max(SUBSTRING($columna,5,8)) as id")->value('id');
        $suma  = (int) $max + 1;
        return $prefijo . str_pad((string) $suma, 8, '0', STR_PAD_LEFT);
    }

    /**
     * Respuesta JSON estándar para excepciones capturadas en try/catch.
     * En desarrollo (APP_DEBUG=true) incluye el detalle exacto del error;
     * en producción (APP_DEBUG=false) muestra solo el mensaje amigable.
     */
    public function gn_error_respuesta(\Throwable $e, string $mensajeBase = 'Ocurrió un error al guardar.'): \Illuminate\Http\JsonResponse
    {
        $detalle = config('app.debug') ? (' — ' . $e->getMessage()) : '';

        return response()->json([
            'success' => false,
            'message' => $mensajeBase . $detalle,
        ], 500, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Genera un archivo .xlsx real en streaming (ZipArchive) con estilos corporativos SIC.
     * $cols: array de [titulo, campo, tipo ('s'|'n'|'i')]
     */
    public function gn_escribir_xlsx(array $cols, array $lista, string $path, string $sheetName = 'Datos', int $decimales = 2): void
    {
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

        $dec = max(0, min(10, $decimales));
        $numFmt = $dec > 0 ? ('#,##0.' . str_repeat('0', $dec)) : '#,##0';
        $safeSheet = preg_replace('/[\\\\\\/?*\\[\\]:]/', '', substr($sheetName, 0, 31)) ?: 'Datos';

        $sheetXmlPath = $path . '.sheet.xml';
        $fh = fopen($sheetXmlPath, 'w');
        fwrite($fh, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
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
        foreach ($lista as $index => $item) {
            $rowXml = '<row r="' . $rowNum . '">';
            foreach ($cols as $ci => $col) {
                $ref = $colLetter($ci) . $rowNum;
                $tipo = $col[2] ?? 's';
                if ($tipo === 'i') {
                    $rowXml .= '<c r="' . $ref . '"><v>' . ($index + 1) . '</v></c>';
                    continue;
                }
                $raw = $item[$col[1]] ?? '';
                $str = trim((string) $raw);
                if ($str === '' || strcasecmp($str, 'null') === 0) {
                    continue;
                }
                $esColFecha = $tipo === 'd'
                    || preg_match('/(FECHA|FEC_|DESEMBOLSO|VENCIMIENTO)/i', (string) $col[0] . ' ' . (string) $col[1]) === 1;
                if ($esColFecha) {
                    $serial = $toExcelDate($str);
                    if ($serial !== null) {
                        $rowXml .= '<c r="' . $ref . '" s="3"><v>' . $serial . '</v></c>';
                        continue;
                    }
                }
                if ($tipo === 'n' && is_numeric($str)) {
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
            . '<sheets><sheet name="' . htmlspecialchars($safeSheet, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '" sheetId="1" r:id="rId1"/></sheets>'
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
