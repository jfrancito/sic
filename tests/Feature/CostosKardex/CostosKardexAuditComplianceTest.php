<?php

use Illuminate\Support\Facades\Artisan;

/**
 * Gate automatizado de auditoría Valtx para el módulo Costo de Producción y Kardex.
 * Garantiza que ningún cambio futuro reintroduzca dd(), catch vacíos, rutas Route::any,
 * interpolación SQL en el historial ni cancelación sin tipo_proceso.
 */

function costosKardexPhpFiles(): array
{
    $base = base_path();

    return array_merge(
        glob($base . '/app/Traits/ProcesarKardex/*.php') ?: [],
        [
            $base . '/app/Http/Controllers/CostoProduccionController.php',
            $base . '/app/Http/Controllers/KardexCascaraController.php',
            $base . '/app/Http/Controllers/ResumenCostoController.php',
            $base . '/app/Http/Controllers/CostoProduccionVs90Controller.php',
            $base . '/app/Http/Controllers/CostoServicioVs70Controller.php',
            $base . '/app/Http/Controllers/SaldoKardexProcesosController.php',
            $base . '/app/Http/Controllers/InventarioVs20Controller.php',
            $base . '/app/Http/Controllers/Distribucion90Controller.php',
            $base . '/app/Http/Controllers/ProcesarKardexController.php',
            $base . '/app/Traits/CostoProduccionTraits.php',
            $base . '/app/Traits/KardexCascaraTraits.php',
            $base . '/app/Traits/ResumenCostoTraits.php',
            $base . '/app/Traits/CostoProduccionVs90Traits.php',
            $base . '/app/Traits/CostoServicioVs70Traits.php',
            $base . '/app/Traits/SaldoKardexProcesosTraits.php',
            $base . '/app/Traits/InventarioVs20Traits.php',
            $base . '/app/Traits/Distribucion90Traits.php',
            $base . '/app/Traits/Console/DescargarReporteHelpersTrait.php',
            $base . '/app/Services/DropboxReportesSyncService.php',
            $base . '/app/Services/ProcesarKardexProcessManager.php',
            $base . '/app/Support/ExcelSpreadsheetXmlWriter.php',
            $base . '/app/Console/Commands/ProcesarKardexFondoCommand.php',
            $base . '/app/Console/Commands/DescargarReporteCostoCommand.php',
            $base . '/app/Console/Commands/DescargarReporteCostoDetalleCommand.php',
            $base . '/app/Console/Commands/DescargarReporteValidacionCommand.php',
            $base . '/app/Console/Commands/DescargarReporteEcuacionCostoCommand.php',
            $base . '/app/Console/Commands/DescargarReporteKardexCommand.php',
        ]
    );
}

function stripPhpComments(string $source): string
{
    $clean = '';
    foreach (token_get_all($source) as $token) {
        if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            $clean .= str_repeat("\n", substr_count($token[1], "\n"));
        } else {
            $clean .= is_array($token) ? $token[1] : $token;
        }
    }

    return $clean;
}

function hasActiveDebugCall(string $source): bool
{
    $tokens = token_get_all($source);
    $count  = count($tokens);

    for ($i = 0; $i < $count; $i++) {
        $tok = $tokens[$i];
        if (is_array($tok) && $tok[0] === T_STRING && in_array(strtolower($tok[1]), ['dd', 'dump', 'print_r'], true)) {
            // Verificar que no sea un método de objeto (->dd()) ni definición (function dd())
            $prevIdx = $i - 1;
            while ($prevIdx >= 0 && is_array($tokens[$prevIdx]) && $tokens[$prevIdx][0] === T_WHITESPACE) {
                $prevIdx--;
            }
            if ($prevIdx >= 0 && is_array($tokens[$prevIdx]) && in_array($tokens[$prevIdx][0], [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION], true)) {
                continue;
            }

            $nextIdx = $i + 1;
            while ($nextIdx < $count && is_array($tokens[$nextIdx]) && $tokens[$nextIdx][0] === T_WHITESPACE) {
                $nextIdx++;
            }
            if ($nextIdx < $count && $tokens[$nextIdx] === '(') {
                return true;
            }
        }
    }

    return false;
}

test('ningún archivo de Costo de Producción y Kardex tiene dd(), dump(), print_r() ni catch vacíos activos', function () {
    $violacionesDd    = [];
    $violacionesCatch = [];

    foreach (costosKardexPhpFiles() as $path) {
        expect(is_file($path))->toBeTrue("Falta archivo esperado: {$path}");

        $source         = (string) file_get_contents($path);
        $sinComentarios = stripPhpComments($source);

        if (hasActiveDebugCall($source)) {
            $violacionesDd[] = basename($path);
        }

        if (preg_match('/catch\s*\([^)]+\)\s*\{\s*\}/s', $sinComentarios)) {
            $violacionesCatch[] = basename($path);
        }
    }

    expect($violacionesDd)->toBe([]);
    expect($violacionesCatch)->toBe([]);
});

test('GestionHistoricoKardexTrait no interpola valores literales en consultas SQL', function () {
    $src = (string) file_get_contents(base_path('app/Traits/ProcesarKardex/GestionHistoricoKardexTrait.php'));
    preg_match_all('/\'\{\$[a-zA-Z0-9_]+\}\'|\'\$[a-zA-Z0-9_]+\'/', $src, $matches);

    expect($matches[0])->toBe([]);
});

test('ProcesarKardexController valida detención, empresa y tipoProceso al cancelar', function () {
    $src      = (string) file_get_contents(base_path('app/Http/Controllers/ProcesarKardexController.php'));
    $srcTrait = (string) file_get_contents(base_path('app/Traits/ProcesarKardex/EmpresaAutorizacionTrait.php'));

    expect($src)->toContain('ProcesarKardexProcessManager');
    expect($src)->toContain('detenerYConfirmar');
    expect($src)->toContain('restaurarHistoricoSaldos($mes, $anio, $aEmpresa, $aCentro, $tipoProceso)');
    expect($src)->toContain('limpiarTablasPeriodoKardex($fechaIni, $fechaFin, $aEmpresa, $aCentro, $tipoProceso)');
    expect($src)->toContain('pk_validar_acceso_empresa');
    expect($srcTrait)->toContain('WEB.userempresacentros');
    expect($src)->not->toContain("DB::table('WEB.userempresacentro')");
});

test('ningún controlador de Costo de Producción y Kardex expone getMessage() directamente en redirect error', function () {
    $controladores = [
        'CostoProduccionController.php',
        'CostoProduccionVs90Controller.php',
        'CostoServicioVs70Controller.php',
        'Distribucion90Controller.php',
        'InventarioVs20Controller.php',
        'KardexCascaraController.php',
        'ProcesarKardexController.php',
        'ResumenCostoController.php',
        'SaldoKardexProcesosController.php',
    ];

    $violaciones = [];
    foreach ($controladores as $archivo) {
        $src = (string) file_get_contents(base_path('app/Http/Controllers/' . $archivo));
        if (preg_match('/redirect\(\)->back\(\)->with\([^\n;]*getMessage\(\)/', $src)) {
            $violaciones[] = $archivo;
        }
    }

    expect($violaciones)->toBe([]);
});

test('las rutas de Costo de Producción y Kardex no usan Route::any', function () {
    $lines  = file(base_path('routes/web.php')) ?: [];
    $badAny = [];

    foreach ($lines as $idx => $line) {
        if (preg_match('/CostoProduccion|KardexCascara|ResumenCosto|CostoServicio|SaldoKardex|InventarioVs20|Distribucion90|ProcesarKardex/', $line)
            && preg_match('/Route::any\s*\(/i', $line)) {
            $badAny[] = 'L' . ($idx + 1) . ': ' . trim($line);
        }
    }

    expect($badAny)->toBe([]);
});

test('todos los comandos Artisan de Kardex y Descargar están registrados', function () {
    $commands = array_keys(Artisan::all());

    expect($commands)->toContain('kardex:procesar-fondo');
    expect($commands)->toContain('kardex:descargar-reporte-costo');
    expect($commands)->toContain('kardex:descargar-reporte-costo-detalle');
    expect($commands)->toContain('kardex:descargar-reporte-validacion');
    expect($commands)->toContain('kardex:descargar-reporte-ecuacion-costo');
    expect($commands)->toContain('kardex:descargar-reporte-kardex');
});
