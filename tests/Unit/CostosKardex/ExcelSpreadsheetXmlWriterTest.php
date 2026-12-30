<?php

use App\Support\ExcelSpreadsheetXmlWriter;

test('genera libro Excel SpreadsheetML multi-hoja válido con nombres sanitizados y únicos', function () {
    $tmpDir  = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sic_test_excel_' . uniqid();
    $tmpFile = $tmpDir . DIRECTORY_SEPARATOR . 'prueba_multihoja.xls';

    $writer = new ExcelSpreadsheetXmlWriter($tmpFile);

    // Dos hojas que al truncarse a 31 caracteres y limpiar símbolos prohibidos colisionan
    $nombreLargo = 'ARROZ/CASCARA?CON*CARACTERES[PROHIBIDOS]:LARGO_EXCEDIDO_12345';
    $writer->beginSheet($nombreLargo, [25, 15]);
    $writer->addRow([
        ExcelSpreadsheetXmlWriter::str('Producto', 'header'),
        ExcelSpreadsheetXmlWriter::str('Total', 'header'),
    ]);
    $writer->addRow([
        ExcelSpreadsheetXmlWriter::str("Lote\x00con\x07control & <xml>", 'text'),
        ExcelSpreadsheetXmlWriter::num(12345.67, 'num2'),
    ]);
    $writer->endSheet();

    $writer->beginSheet($nombreLargo, [25, 15]);
    $writer->addRow([
        ExcelSpreadsheetXmlWriter::str('Segunda hoja', 'text'),
        ExcelSpreadsheetXmlWriter::num(99.5, 'num4'),
    ]);
    $writer->endSheet();
    $writer->close();

    expect(is_file($tmpFile))->toBeTrue();

    libxml_use_internal_errors(true);
    $xml = simplexml_load_file($tmpFile);
    expect($xml)->not->toBeFalse();

    $ns     = 'urn:schemas-microsoft-com:office:spreadsheet';
    $sheets = [];
    foreach ($xml->Worksheet as $ws) {
        $attrs    = $ws->attributes($ns);
        $sheets[] = (string) $attrs['Name'];
    }

    expect($sheets)->toHaveCount(2);
    expect(mb_strlen($sheets[0], 'UTF-8'))->toBeLessThanOrEqual(31);
    expect(mb_strlen($sheets[1], 'UTF-8'))->toBeLessThanOrEqual(31);
    expect($sheets[0])->not->toBe($sheets[1]);
    expect($sheets[1])->toEndWith('_2');

    // Verificar tipos nativos Number y limpieza de caracteres de control XML
    $primeraHoja = $xml->Worksheet[0];
    $segundaFila = $primeraHoja->Table->Row[1];
    expect((string) $segundaFila->Cell[0]->Data)->toBe('Loteconcontrol & <xml>');
    expect((string) $segundaFila->Cell[1]->Data->attributes($ns)['Type'])->toBe('Number');
    expect((float) $segundaFila->Cell[1]->Data)->toBe(12345.67);

    unset($xml, $writer);
    @unlink($tmpFile);
    @rmdir($tmpDir);
});
