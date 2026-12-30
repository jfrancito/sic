<?php

use App\Services\ProcesarKardexProcessManager;
use App\Traits\CostoProduccionVs90Traits;
use App\Traits\ProcesarKardex\EmpresaAutorizacionTrait;
use App\Traits\ProcesarKardex\GestionHistoricoKardexTrait;

uses(Tests\TestCase::class);

test('GestionHistoricoKardexTrait parametriza filtros IN y separa CASCARA vs MAQUILAS vs COMPLETO', function () {
    $helper = new class {
        use GestionHistoricoKardexTrait;

        public function filtroIn(string $col, array $vals): array
        {
            return $this->pk_construir_filtro_in($col, $vals);
        }

        public function filtrosTipo(string $tipo): array
        {
            return $this->obtenerFiltrosTipoProcesoHistorico($tipo);
        }
    };

    $in = $helper->filtroIn('COD_EMPR', [' IACHEM0000010394 ', '', 'IACHEM0000007086']);
    expect($in['sql'])->toBe(' AND COD_EMPR IN (?, ?)');
    expect($in['bindings'])->toBe(['IACHEM0000010394', 'IACHEM0000007086']);

    $inVacio = $helper->filtroIn('COD_EMPR', ['', '   ']);
    expect($inVacio['sql'])->toBe('');
    expect($inVacio['bindings'])->toBe([]);

    // MAQUILAS debe excluir cáscara (NOT IN)
    $fMaq = $helper->filtrosTipo('MAQUILAS');
    expect($fMaq['alm'])->toContain('NOT IN');
    expect($fMaq['web'])->toContain('NOT IN');

    // CASCARA debe filtrar exclusivamente cáscara (IN)
    $fCas = $helper->filtrosTipo('CASCARA');
    expect($fCas['alm'])->toContain("IN ('CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO')");
    expect($fCas['web'])->toContain("IN ('CASCARA', 'CASCARA_UNION', 'CASCARA CONSOLIDADO')");

    // COMPLETO no restringe por tipo
    $fAll = $helper->filtrosTipo('COMPLETO');
    expect($fAll['alm'])->toBe('');
    expect($fAll['web'])->toBe('');
});

test('ProcesarKardexProcessManager confirma estado detenido para un ID sin worker activo', function () {
    $pm  = new ProcesarKardexProcessManager();
    $res = $pm->detenerYConfirmar(999999999);

    expect($res['detenido'])->toBeTrue();
    expect($res['pids_encontrados'])->toBe([]);
    expect($res['pids_restantes'])->toBe([]);
});

test('CostoProduccionVs90Traits consolida correctamente las variantes de depreciación de Producción', function () {
    $trait = new class {
        use CostoProduccionVs90Traits;

        public function edi(array $map): float
        {
            return $this->cp90_depreciacion_edificaciones_produccion($map);
        }

        public function maq(array $map): float
        {
            return $this->cp90_depreciacion_maquinaria_produccion($map);
        }

        public function div(array $map): float
        {
            return $this->cp90_depreciacion_equipos_diversos_produccion($map);
        }
    };

    $deprMap = [
        'edificaciones'               => 79336.30,
        'edificacion en curso'        => 869.79,
        'maq y equipo explotacion'    => 152892.43,
        'maquinaria en montaje-bella' => 1745.90,
        'maquinaria en montaje-rioja' => 770.73,
        'equipos diversos - otros'    => 231.88,
        'equipos diversos'            => 80.93,
    ];

    expect(round($trait->edi($deprMap), 2))->toBe(80206.09);
    expect(round($trait->maq($deprMap), 2))->toBe(155409.06);
    expect(round($trait->div($deprMap), 2))->toBe(312.81);
});

test('EmpresaAutorizacionTrait oculta detalles técnicos cuando APP_DEBUG es false', function () {
    $helper = new class {
        use EmpresaAutorizacionTrait;

        public function mensaje(\Throwable $e, string $base): string
        {
            return $this->pk_mensaje_error_seguro($e, $base);
        }
    };

    $ex = new \RuntimeException('SQLSTATE[42S02]: Tabla interna confidencial');

    config()->set('app.debug', false);
    expect($helper->mensaje($ex, 'Error al descargar el reporte.'))
        ->toBe('Error al descargar el reporte.');

    config()->set('app.debug', true);
    expect($helper->mensaje($ex, 'Error al descargar el reporte.'))
        ->toContain('SQLSTATE[42S02]');
});
