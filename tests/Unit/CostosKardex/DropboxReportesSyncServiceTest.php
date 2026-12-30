<?php

use App\Services\DropboxReportesSyncService;

uses(Tests\TestCase::class);

test('crea carpeta YYYYMMDD, copia y reemplaza archivos de forma atómica sin residuos .tmp', function () {
    $baseTmp     = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sic_test_dropbox_' . uniqid();
    $origenDir   = $baseTmp . DIRECTORY_SEPARATOR . 'origen';
    $dropboxRoot = $baseTmp . DIRECTORY_SEPARATOR . 'dropbox';
    mkdir($origenDir, 0777, true);
    mkdir($dropboxRoot, 0777, true);

    $archivoOrigen = $origenDir . DIRECTORY_SEPARATOR . 'Reporte_Kardex_Test.xls';
    file_put_contents($archivoOrigen, 'contenido-version-1');

    $service = new DropboxReportesSyncService();

    // 1. Primera copia: crea subcarpeta y archivo
    $res1 = $service->sincronizar([$archivoOrigen], 'reportes_kardex', '20261229', $dropboxRoot);
    expect($res1['errores'])->toBe(0);
    expect($res1['copiados'])->toBe(1);
    expect($res1['reemplazados'])->toBe(0);

    $destinoEsperado = $dropboxRoot . DIRECTORY_SEPARATOR . 'reportes_kardex' . DIRECTORY_SEPARATOR . '20261229' . DIRECTORY_SEPARATOR . 'Reporte_Kardex_Test.xls';
    expect(is_file($destinoEsperado))->toBeTrue();
    expect(file_get_contents($destinoEsperado))->toBe('contenido-version-1');

    // 2. Segunda copia con nuevo contenido: reemplaza limpiamente
    file_put_contents($archivoOrigen, 'contenido-version-2-actualizado');
    $res2 = $service->sincronizar([$archivoOrigen], 'reportes_kardex', '20261229', $dropboxRoot);
    expect($res2['errores'])->toBe(0);
    expect($res2['copiados'])->toBe(1);
    expect($res2['reemplazados'])->toBe(1);
    expect(file_get_contents($destinoEsperado))->toBe('contenido-version-2-actualizado');

    // Verificar que no quedan archivos temporales .tmp_*
    $tmps = glob(dirname($destinoEsperado) . DIRECTORY_SEPARATOR . '*.tmp_*');
    expect($tmps)->toBeEmpty();

    // Limpieza
    @unlink($destinoEsperado);
    @unlink($archivoOrigen);
    @rmdir($dropboxRoot . DIRECTORY_SEPARATOR . 'reportes_kardex' . DIRECTORY_SEPARATOR . '20261229');
    @rmdir($dropboxRoot . DIRECTORY_SEPARATOR . 'reportes_kardex');
    @rmdir($dropboxRoot);
    @rmdir($origenDir);
    @rmdir($baseTmp);
});

test('reporta error controlado si la ruta base de Dropbox no existe o no es accesible', function () {
    $baseTmp       = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sic_test_dropbox_fail_' . uniqid();
    $archivoOrigen = $baseTmp . DIRECTORY_SEPARATOR . 'demo.xls';
    mkdir($baseTmp, 0777, true);
    file_put_contents($archivoOrigen, 'demo');

    $service = new DropboxReportesSyncService();
    $res     = $service->sincronizar(
        [$archivoOrigen],
        'reportes_kardex',
        '20261229',
        $baseTmp . DIRECTORY_SEPARATOR . 'ruta_que_no_existe_jamas'
    );

    expect($res['copiados'])->toBe(0);
    expect($res['errores'])->toBeGreaterThan(0);
    expect($res['mensajes_error'])->not->toBeEmpty();

    @unlink($archivoOrigen);
    @rmdir($baseTmp);
});
