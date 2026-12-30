<?php

namespace App\Support;

use RuntimeException;
use XMLWriter;

/**
 * ExcelSpreadsheetXmlWriter
 * Generador streaming de archivos Excel (.xls formato SpreadsheetML 2003 XML) con
 * múltiples hojas reales, estilos, anchos de columna, celdas combinadas y tipos numéricos nativos.
 * No requiere paquetes externos ni ext-zip (usa XMLWriter nativo de PHP 8.3).
 */
class ExcelSpreadsheetXmlWriter
{
    private XMLWriter $xml;
    private bool $sheetOpen = false;
    private bool $closed = false;

    /** @var array<string, bool> */
    private array $usedSheetNames = [];

    public function __construct(string $filePath)
    {
        $dir = dirname($filePath);
        if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
            throw new RuntimeException("No se pudo crear el directorio de salida: {$dir}");
        }

        $this->xml = new XMLWriter();
        if (!$this->xml->openURI($filePath)) {
            throw new RuntimeException("No se pudo abrir el archivo Excel para escritura: {$filePath}");
        }

        $this->xml->startDocument('1.0', 'UTF-8');
        $this->xml->writePi('mso-application', 'progid="Excel.Sheet"');

        $this->xml->startElement('Workbook');
        $this->xml->writeAttribute('xmlns', 'urn:schemas-microsoft-com:office:spreadsheet');
        $this->xml->writeAttribute('xmlns:o', 'urn:schemas-microsoft-com:office:office');
        $this->xml->writeAttribute('xmlns:x', 'urn:schemas-microsoft-com:office:excel');
        $this->xml->writeAttribute('xmlns:ss', 'urn:schemas-microsoft-com:office:spreadsheet');
        $this->xml->writeAttribute('xmlns:html', 'http://www.w3.org/TR/REC-html40');

        $this->writeStyles();
    }

    /** Inicia una nueva hoja (pestaña) en el libro Excel. */
    public function beginSheet(string $name, array $columnWidths = []): void
    {
        if ($this->sheetOpen) {
            $this->endSheet();
        }

        $safeName = $this->sanitizeSheetName($name);

        $this->xml->startElement('Worksheet');
        $this->xml->writeAttribute('ss:Name', $safeName);
        $this->xml->startElement('Table');

        foreach ($columnWidths as $width) {
            $this->xml->startElement('Column');
            $this->xml->writeAttribute('ss:AutoFitWidth', '0');
            $this->xml->writeAttribute('ss:Width', (string) round((float) $width * 6.2, 2));
            $this->xml->endElement();
        }

        $this->sheetOpen = true;
    }

    /**
     * Agrega una fila a la hoja actual.
     * Cada elemento de $cells puede ser:
     *  - escalar (string|int|float|null): se escribe con estilo 'text' o 'num2' según tipo
     *  - array: ['v'|'value' => mixed, 't'|'type' => 'String'|'Number', 's'|'style' => string, 'mergeAcross' => int, 'mergeDown' => int, 'index' => int]
     */
    public function addRow(array $cells, ?float $height = null): void
    {
        if (!$this->sheetOpen) {
            throw new RuntimeException('Debe llamar a beginSheet() antes de agregar filas.');
        }

        $this->xml->startElement('Row');
        if ($height !== null) {
            $this->xml->writeAttribute('ss:Height', (string) $height);
        }

        foreach ($cells as $cell) {
            if (!is_array($cell)) {
                $isNum = is_int($cell) || is_float($cell);
                $cell  = [
                    'v' => $cell,
                    't' => $isNum ? 'Number' : 'String',
                    's' => $isNum ? 'num2' : 'text',
                ];
            }

            $value       = $cell['v'] ?? ($cell['value'] ?? '');
            $type        = $cell['t'] ?? ($cell['type'] ?? ((is_int($value) || is_float($value)) ? 'Number' : 'String'));
            $style       = $cell['s'] ?? ($cell['style'] ?? ($type === 'Number' ? 'num2' : 'text'));
            $mergeAcross = (int) ($cell['mergeAcross'] ?? 0);
            $mergeDown   = (int) ($cell['mergeDown'] ?? 0);
            $index       = isset($cell['index']) ? (int) $cell['index'] : null;

            $this->xml->startElement('Cell');
            if ($index !== null && $index > 0) {
                $this->xml->writeAttribute('ss:Index', (string) $index);
            }
            if ($style !== '') {
                $this->xml->writeAttribute('ss:StyleID', $style);
            }
            if ($mergeAcross > 0) {
                $this->xml->writeAttribute('ss:MergeAcross', (string) $mergeAcross);
            }
            if ($mergeDown > 0) {
                $this->xml->writeAttribute('ss:MergeDown', (string) $mergeDown);
            }

            if ($value !== null && $value !== '') {
                $this->xml->startElement('Data');
                if ($type === 'Number' && is_numeric($value)) {
                    $num = (float) $value;
                    if (!is_finite($num)) {
                        $num = 0.0;
                    }
                    $this->xml->writeAttribute('ss:Type', 'Number');
                    $this->xml->text((string) $num);
                } else {
                    $this->xml->writeAttribute('ss:Type', 'String');
                    $this->xml->text($this->cleanXmlString((string) $value));
                }
                $this->xml->endElement();
            }

            $this->xml->endElement(); // Cell
        }

        $this->xml->endElement(); // Row
    }

    /** Agrega una fila vacía separadora. */
    public function addEmptyRow(): void
    {
        if ($this->sheetOpen) {
            $this->xml->startElement('Row');
            $this->xml->endElement();
        }
    }

    /** Cierra la hoja actual. */
    public function endSheet(): void
    {
        if (!$this->sheetOpen) {
            return;
        }
        $this->xml->endElement(); // Table
        $this->xml->endElement(); // Worksheet
        $this->sheetOpen = false;
    }

    /** Finaliza y guarda el libro Excel en disco. */
    public function close(): void
    {
        if ($this->closed) {
            return;
        }
        if ($this->sheetOpen) {
            $this->endSheet();
        }
        $this->xml->endElement(); // Workbook
        $this->xml->endDocument();
        $this->xml->flush();
        $this->xml    = new XMLWriter(); // Libera el handle de archivo en Windows inmediatamente
        $this->closed = true;
    }

    /** Helpers rápidos de celda para reducir verbosidad en los comandos. */
    public static function str($value, string $style = 'text', int $mergeAcross = 0, int $mergeDown = 0, ?int $index = null): array
    {
        return [
            'v'           => $value === null ? '' : (string) $value,
            't'           => 'String',
            's'           => $style,
            'mergeAcross' => $mergeAcross,
            'mergeDown'   => $mergeDown,
            'index'       => $index,
        ];
    }

    public static function num($value, string $style = 'num2', ?int $index = null): array
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return ['v' => '', 't' => 'String', 's' => $style, 'index' => $index];
        }

        return [
            'v'     => (float) $value,
            't'     => 'Number',
            's'     => $style,
            'index' => $index,
        ];
    }

    /** Elimina caracteres de control no permitidos en XML 1.0. */
    private function cleanXmlString(string $text): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text);
        if ($clean === null) {
            $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text) ?? '';
        }
        return $clean;
    }

    /** Garantiza un nombre de hoja Excel válido (≤ 31 chars, sin caracteres prohibidos ni duplicados). */
    private function sanitizeSheetName(string $name): string
    {
        $clean = str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $this->cleanXmlString($name));
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? '');
        if ($clean === '') {
            $clean = 'Hoja';
        }

        $base      = mb_substr($clean, 0, 31, 'UTF-8');
        $candidate = $base;
        $counter   = 2;

        while (isset($this->usedSheetNames[mb_strtolower($candidate, 'UTF-8')])) {
            $suffix    = '_' . $counter;
            $candidate = mb_substr($base, 0, 31 - strlen($suffix), 'UTF-8') . $suffix;
            $counter++;
        }

        $this->usedSheetNames[mb_strtolower($candidate, 'UTF-8')] = true;
        return $candidate;
    }

    /** Escribe la paleta de estilos SpreadsheetML. */
    private function writeStyles(): void
    {
        $this->xml->startElement('Styles');

        $styles = [
            'Default'           => ['font' => ['Calibri', 10, '#0f172a', false], 'align' => ['Left', 'Center', false], 'border' => false],
            'title'             => ['font' => ['Calibri', 12, '#ffffff', true],  'fill' => '#1d3a6d', 'align' => ['Left', 'Center', false], 'border' => true],
            'subtitle'          => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#e2e8f0', 'align' => ['Left', 'Center', false], 'border' => true],
            'header'            => ['font' => ['Calibri', 10, '#ffffff', true],  'fill' => '#1d3a6d', 'align' => ['Center', 'Center', true], 'border' => true],
            'subheader'         => ['font' => ['Calibri', 10, '#ffffff', true],  'fill' => '#334155', 'align' => ['Center', 'Center', true], 'border' => true],
            'header_light'      => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#ccecff', 'align' => ['Center', 'Center', true], 'border' => true],
            'header_gray'       => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#c9c9c9', 'align' => ['Center', 'Center', true], 'border' => true],
            'header_green'      => ['font' => ['Calibri', 10, '#ffffff', true],  'fill' => '#166534', 'align' => ['Center', 'Center', true], 'border' => true],
            'header_dark'       => ['font' => ['Calibri', 10, '#ffffff', true],  'fill' => '#0f172a', 'align' => ['Center', 'Center', true], 'border' => true],
            'section'           => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#e2e8f0', 'align' => ['Left', 'Center', false], 'border' => true],
            'subsection'        => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#f8fafc', 'align' => ['Left', 'Center', false], 'border' => true],
            'label'             => ['font' => ['Calibri', 10, '#0f172a', false], 'fill' => '#fce4d6', 'align' => ['Left', 'Center', false], 'border' => true],
            'label_bold'        => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#fce4d6', 'align' => ['Left', 'Center', false], 'border' => true],
            'subtotal'          => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#cbd5e1', 'align' => ['Left', 'Center', false], 'border' => true],
            'subtotal_num2'     => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#cbd5e1', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.00'],
            'subtotal_det'      => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#fff2cc', 'align' => ['Left', 'Center', false], 'border' => true],
            'subtotal_det_num2' => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#fff2cc', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.00'],
            'total'             => ['font' => ['Calibri', 10, '#ffffff', true],  'fill' => '#1e293b', 'align' => ['Left', 'Center', false], 'border' => true],
            'total_num2'        => ['font' => ['Calibri', 10, '#ffffff', true],  'fill' => '#1e293b', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.00'],
            'total_det'         => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#e2efda', 'align' => ['Left', 'Center', false], 'border' => true],
            'total_det_num2'    => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#e2efda', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.00'],
            'total_cv'          => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#f4b084', 'align' => ['Left', 'Center', false], 'border' => true],
            'total_cv_num4'     => ['font' => ['Calibri', 10, '#0f172a', true],  'fill' => '#f4b084', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.0000'],
            'discount'          => ['font' => ['Calibri', 10, '#991b1b', true],  'fill' => '#fee2e2', 'align' => ['Left', 'Center', false], 'border' => true],
            'discount_num2'     => ['font' => ['Calibri', 10, '#991b1b', true],  'fill' => '#fee2e2', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.00'],
            'ok_num2'           => ['font' => ['Calibri', 10, '#006100', true],  'fill' => '#c6efce', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.00'],
            'ok_num4'           => ['font' => ['Calibri', 10, '#006100', true],  'fill' => '#c6efce', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.0000'],
            'warn_num2'         => ['font' => ['Calibri', 10, '#9c6500', true],  'fill' => '#ffeb9c', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.00'],
            'error_num2'        => ['font' => ['Calibri', 10, '#9c0006', true],  'fill' => '#ffc7ce', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.00'],
            'error_num4'        => ['font' => ['Calibri', 10, '#9c0006', true],  'fill' => '#ffc7ce', 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.0000'],
            'text'              => ['font' => ['Calibri', 10, '#0f172a', false], 'align' => ['Left', 'Center', false], 'border' => true],
            'text_bold'         => ['font' => ['Calibri', 10, '#0f172a', true],  'align' => ['Left', 'Center', false], 'border' => true],
            'text_center'       => ['font' => ['Calibri', 10, '#0f172a', false], 'align' => ['Center', 'Center', false], 'border' => true],
            'num2'              => ['font' => ['Calibri', 10, '#0f172a', false], 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.00'],
            'num2_bold'         => ['font' => ['Calibri', 10, '#0f172a', true],  'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.00'],
            'num4'              => ['font' => ['Calibri', 10, '#0f172a', false], 'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.0000'],
            'num4_bold'         => ['font' => ['Calibri', 10, '#0f172a', true],  'align' => ['Right', 'Center', false], 'border' => true, 'format' => '#,##0.0000'],
        ];

        foreach ($styles as $id => $cfg) {
            $this->xml->startElement('Style');
            $this->xml->writeAttribute('ss:ID', $id);

            [$horiz, $vert, $wrap] = $cfg['align'];
            $this->xml->startElement('Alignment');
            $this->xml->writeAttribute('ss:Horizontal', $horiz);
            $this->xml->writeAttribute('ss:Vertical', $vert);
            if ($wrap) {
                $this->xml->writeAttribute('ss:WrapText', '1');
            }
            $this->xml->endElement();

            if (!empty($cfg['border'])) {
                $this->xml->startElement('Borders');
                foreach (['Bottom', 'Left', 'Right', 'Top'] as $pos) {
                    $this->xml->startElement('Border');
                    $this->xml->writeAttribute('ss:Position', $pos);
                    $this->xml->writeAttribute('ss:LineStyle', 'Continuous');
                    $this->xml->writeAttribute('ss:Weight', '1');
                    $this->xml->writeAttribute('ss:Color', '#475569');
                    $this->xml->endElement();
                }
                $this->xml->endElement();
            }

            [$fontName, $fontSize, $fontColor, $bold] = $cfg['font'];
            $this->xml->startElement('Font');
            $this->xml->writeAttribute('ss:FontName', $fontName);
            $this->xml->writeAttribute('ss:Size', (string) $fontSize);
            $this->xml->writeAttribute('ss:Color', $fontColor);
            if ($bold) {
                $this->xml->writeAttribute('ss:Bold', '1');
            }
            $this->xml->endElement();

            if (!empty($cfg['fill'])) {
                $this->xml->startElement('Interior');
                $this->xml->writeAttribute('ss:Color', $cfg['fill']);
                $this->xml->writeAttribute('ss:Pattern', 'Solid');
                $this->xml->endElement();
            }

            if (!empty($cfg['format'])) {
                $this->xml->startElement('NumberFormat');
                $this->xml->writeAttribute('ss:Format', $cfg['format']);
                $this->xml->endElement();
            }

            $this->xml->endElement(); // Style
        }

        $this->xml->endElement(); // Styles
    }
}
