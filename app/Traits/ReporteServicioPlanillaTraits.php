<?php

namespace App\Traits;

use App\Models\PlanContable;
use App\Models\ServContServOsiris;
use Illuminate\Support\Facades\DB;

/**
 * Lógica y consultas exclusivas de la opción "Servicios en Planilla y Cuentas Contables"
 * (reporte-servicios-planilla).
 * SP: WEB.RPT_SERVICIOS_PLANILLA_CUENTAS | Tabla: WEB.SERV_CONT_SERV_OSIRIS
 */
trait ReporteServicioPlanillaTraits
{
    /**
     * Combo de empresas activas desde STD.EMPRESA con opción inicial para todas.
     */
    private function rsp_combo_empresas(): array
    {
        $rows = DB::connection('sqlsrv')
            ->table('STD.EMPRESA')
            ->where('COD_ESTADO', '=', 1)
            ->orderBy('NOM_EMPR', 'asc')
            ->get(['COD_EMPR', 'NOM_EMPR']);

        $combo = ['' => 'SELECCIONE OPCION'];
        foreach ($rows as $r) {
            $combo[trim((string) $r->COD_EMPR)] = trim((string) $r->NOM_EMPR);
        }

        return $combo;
    }

    /**
     * Combo de filtro por estado de configuración de cuenta contable.
     */
    private function rsp_combo_estado_cuenta(): array
    {
        return [
            ''           => 'SELECCIONE OPCION',
            'CON_CUENTA' => 'SOLO CON CUENTA CONTABLE',
            'SIN_CUENTA' => 'SIN CUENTA (PENDIENTES)',
        ];
    }

    /**
     * Ejecuta WEB.RPT_SERVICIOS_PLANILLA_CUENTAS y normaliza la salida para Tabulator y Excel
     * respetando el orden y columnas exactas de meta:
     * #, EMPRESA, CÓDIGO PRODUCTO, SERVICIO, CATEGORÍA SERVICIO, NRO CUENTA GASTO, ESTADO, ACCIÓN.
     */
    private function rsp_ejecutar_sp_servicios_planilla(
        string $fechaInicio,
        string $fechaFin,
        string $codEmpr = '',
        string $estadoCuenta = 'TODOS'
    ): array {
        $fecInicioSp = str_replace('-', '', trim($fechaInicio));
        $fecFinSp    = str_replace('-', '', trim($fechaFin));
        $codEmprTrim = trim($codEmpr);
        $tsInicio    = strtotime(trim($fechaInicio));
        $ejercicio   = $tsInicio ? (int) date('Y', $tsInicio) : (int) date('Y');

        $rows = DB::connection('sqlsrv')->select(
            'SET NOCOUNT ON; EXEC WEB.RPT_SERVICIOS_PLANILLA_CUENTAS @FEC_INICIO = ?, @FEC_FIN = ?, @COD_EMPR = ?, @EJERCICIO = ?',
            [$fecInicioSp, $fecFinSp, $codEmprTrim, $ejercicio]
        );

        $resultado = [];
        $itemIndex = 1;

        foreach ($rows as $row) {
            $nroCuenta   = trim((string) ($row->NRO_CUENTA ?? ''));
            $tieneCuenta = ($nroCuenta !== '');

            if ($estadoCuenta === 'CON_CUENTA' && !$tieneCuenta) {
                continue;
            }
            if ($estadoCuenta === 'SIN_CUENTA' && $tieneCuenta) {
                continue;
            }

            $resultado[] = [
                'ITEM'               => $itemIndex++,
                'EMPRESA'            => trim((string) ($row->EMPRESA ?? '')),
                'COD_EMPR'           => trim((string) ($row->COD_EMPR ?? '')),
                'COD_PRODUCTO'       => trim((string) ($row->COD_PRODUCTO ?? '')),
                'SERVICIO'           => trim((string) ($row->SERVICIO ?? '')),
                'CATEGORIA_SERVICIO' => trim((string) ($row->CATEGORIA_SERVICIO ?? '')),
                'NRO_CUENTA'         => $nroCuenta,
                'TIENE_CUENTA'       => $tieneCuenta ? 1 : 0,
                'ESTADO'             => $tieneCuenta ? 'CONFIGURADO' : 'SIN CUENTA',
            ];
        }

        return $resultado;
    }

    /**
     * Calcula los contadores resumen sobre el listado filtrado.
     */
    private function rsp_resumen_servicios(array $lista): array
    {
        $conCuenta = 0;
        $sinCuenta = 0;

        foreach ($lista as $item) {
            if (!empty($item['TIENE_CUENTA'])) {
                $conCuenta++;
            } else {
                $sinCuenta++;
            }
        }

        return [
            'total'      => count($lista),
            'con_cuenta' => $conCuenta,
            'sin_cuenta' => $sinCuenta,
        ];
    }

    /**
     * Obtiene el nombre de una empresa desde STD.EMPRESA.
     */
    private function rsp_obtener_nombre_empresa(string $codEmpr): string
    {
        $empresa = DB::connection('sqlsrv')
            ->table('STD.EMPRESA')
            ->where('COD_EMPR', '=', trim($codEmpr))
            ->first(['NOM_EMPR']);

        return $empresa ? trim((string) $empresa->NOM_EMPR) : trim($codEmpr);
    }

    /**
     * Obtiene el registro activo de WEB.SERV_CONT_SERV_OSIRIS para producto + empresa + ejercicio.
     */
    private function rsp_obtener_servicio_osiris(string $codProducto, string $codEmpr, int $ejercicio): ?ServContServOsiris
    {
        return ServContServOsiris::where('COD_PRODUCTO', '=', trim($codProducto))
            ->where('COD_EMPR', '=', trim($codEmpr))
            ->where('EJERCICIO', '=', $ejercicio)
            ->where('COD_ESTADO', '=', 1)
            ->first();
    }

    /**
     * Combo [id => "nro_cuenta - nombre"] de cuentas contables activas de la empresa y ejercicio.
     */
    private function rsp_combo_cuentas_empresa(string $codEmpr, int $ejercicio): array
    {
        $cuentas = PlanContable::where('empresa_id', '=', trim($codEmpr))
            ->where('anio', '=', $ejercicio)
            ->where('activo', '=', 1)
            ->orderBy('nro_cuenta', 'asc')
            ->get(['id', 'nro_cuenta', 'nombre']);

        $combo = ['' => 'SELECCIONE OPCION'];
        foreach ($cuentas as $c) {
            $id  = trim((string) $c->id);
            $nro = trim((string) $c->nro_cuenta);
            $nom = trim((string) $c->nombre);
            $combo[$id] = $nro . ' - ' . $nom;
        }

        return $combo;
    }
}
