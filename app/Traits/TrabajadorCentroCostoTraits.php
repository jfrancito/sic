<?php

namespace App\Traits;

use App\Models\CargoPlanilla;
use App\Models\ConPeriodo;
use App\Models\PeriodoPlanilla;
use App\Models\Trabajador;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Lógica y consultas exclusivas de la opción "Distribución de Costo y Gasto / Trabajador Centro Costo"
 * (gestion-trabajador-centro-costo y gestion-configuracion-centro-costo-trabajador).
 * Conexiones: sqlsrv (CON.PERIODO) y sqlsrv_p (BDPLAINDUMOL: trabajadores, cargos, periodos, SP sp_plame_planilla_meta_personal).
 */
trait TrabajadorCentroCostoTraits
{
    /**
     * Equivalente a gn_planilla_cod_empresa de meta + soporte para todas las empresas vinculadas en BDPLAINDUMOL.
     */
    private function tcc_planilla_cod_empresa(?string $codEmprOsiris = null): string
    {
        $codEmpr = trim((string) ($codEmprOsiris ?? (Session::get('empresa')->COD_EMPR ?? '')));
        if ($codEmpr === '') {
            return '';
        }

        if ($codEmpr === 'IACHEM0000007086') {
            return 'PRMAECEN000000000004';
        }
        if ($codEmpr === 'IACHEM0000010394') {
            return 'PRMAECEN000000000003';
        }

        $empPla = DB::connection('sqlsrv_p')
            ->table('empresas')
            ->where('empresa_osiris_id', '=', $codEmpr)
            ->value('id');

        return $empPla ? trim((string) $empPla) : '';
    }

    /**
     * Lista de trabajadores con sus centros de costo (equivalente exacto a actionListarTrabajador en meta).
     * Columnas de meta (alistatrabajadores.blade.php):
     * 1. Item | 2. Dni | 3. Trabajador | 4. Estado Trabajador | 5. Fecha Ingreso |
     * 6. Sede | 7. Gerencia | 8. Area | 9. Cargo | 10. Centro Costo | 11. Centro Costo Conta | 12. Grupo Centro Costo
     */
    private function tcc_listar_trabajadores(string $empresaPlanillaId): array
    {
        if (trim($empresaPlanillaId) === '') {
            return [];
        }

        $rows = Trabajador::join('cargos', 'cargos.id', '=', 'trabajadores.cargo_id')
            ->join('locales', 'locales.id', '=', 'trabajadores.local_id')
            ->join('gerencias', 'gerencias.id', '=', 'trabajadores.gerencia_id')
            ->join('areas', 'areas.id', '=', 'trabajadores.area_id')
            ->join('centrocostos', 'centrocostos.id', '=', 'cargos.centrocostos_id')
            ->join('situaciones', 'situaciones.id', '=', 'trabajadores.situacion_id')
            ->join('grupocentrocostos', 'grupocentrocostos.id', '=', 'centrocostos.grupocentrocostos_id')
            ->where('trabajadores.codempresa', '=', $empresaPlanillaId)
            ->orderBy('apellidopaterno', 'asc')
            ->selectRaw("trabajadores.id,
                apellidopaterno,
                apellidomaterno,
                nombres,
                fechaingreso,
                dni,
                cargos.descripcion as cargo,
                gerencias.descripcion as gerencia,
                areas.descripcion as area,
                locales.nombre as sede,
                centrocostos.descripcion as centrocosto,
                grupocentrocostos.descripcion as grupocentrocosto,
                situaciones.descripcionabreviada as estadotrabajador,
                (
                    SELECT TOP 1 CENTROCOSTO
                    FROM centrocostosconta
                    WHERE centrocostosconta.dni = trabajadores.dni
                      AND EMPRESA_ID = ?
                ) AS CentroCostoConta", [$empresaPlanillaId])
            ->get();

        $resultado = [];
        $itemIndex = 1;

        foreach ($rows as $r) {
            $paterno    = trim((string) ($r->apellidopaterno ?? ''));
            $materno    = trim((string) ($r->apellidomaterno ?? ''));
            $nombres    = trim((string) ($r->nombres ?? ''));
            $trabajador = trim(preg_replace('/\s+/', ' ', $paterno . ' ' . $materno . ' ' . $nombres));

            $resultado[] = [
                'item'               => $itemIndex++,
                'id'                 => trim((string) ($r->id ?? '')),
                'dni'                => trim((string) ($r->dni ?? '')),
                'trabajador'         => $trabajador,
                'estadotrabajador'   => trim((string) ($r->estadotrabajador ?? '')),
                'fechaingreso'       => trim((string) ($r->fechaingreso ?? '')),
                'sede'               => trim((string) ($r->sede ?? '')),
                'gerencia'           => trim((string) ($r->gerencia ?? '')),
                'area'               => trim((string) ($r->area ?? '')),
                'cargo'              => trim((string) ($r->cargo ?? '')),
                'centrocosto'        => trim((string) ($r->centrocosto ?? '')),
                'CentroCostoConta'   => trim((string) ($r->CentroCostoConta ?? '')),
                'grupocentrocosto'   => trim((string) ($r->grupocentrocosto ?? '')),
            ];
        }

        return $resultado;
    }

    /**
     * Extrae combos únicos de filtrado rápido para la vista principal de trabajadores.
     */
    private function tcc_combos_filtros_trabajadores(array $lista): array
    {
        $estados = ['' => 'SELECCIONE OPCION'];
        $sedes   = ['' => 'SELECCIONE OPCION'];
        $ccostos = ['' => 'SELECCIONE OPCION'];
        $grupos  = ['' => 'SELECCIONE OPCION'];

        foreach ($lista as $row) {
            if ($row['estadotrabajador'] !== '') {
                $estados[$row['estadotrabajador']] = $row['estadotrabajador'];
            }
            if ($row['sede'] !== '') {
                $sedes[$row['sede']] = $row['sede'];
            }
            if ($row['centrocosto'] !== '') {
                $ccostos[$row['centrocosto']] = $row['centrocosto'];
            }
            if ($row['grupocentrocosto'] !== '') {
                $grupos[$row['grupocentrocosto']] = $row['grupocentrocosto'];
            }
        }

        return [
            'estados' => $estados,
            'sedes'   => $sedes,
            'ccostos' => $ccostos,
            'grupos'  => $grupos,
        ];
    }

    /**
     * Resumen estadístico de trabajadores por estado.
     */
    private function tcc_resumen_trabajadores(array $lista): array
    {
        $activos = 0;
        $bajas   = 0;

        foreach ($lista as $row) {
            $est = strtoupper($row['estadotrabajador']);
            if (str_contains($est, 'BAJA')) {
                $bajas++;
            } else {
                $activos++;
            }
        }

        return [
            'total'   => count($lista),
            'activos' => $activos,
            'bajas'   => $bajas,
        ];
    }

    /**
     * Obtiene el periodo contable CON.PERIODO validando pertenencia a la empresa activa.
     */
    private function tcc_obtener_periodo_contable(string $idPeriodo, string $codEmpr): ?ConPeriodo
    {
        return ConPeriodo::where('COD_PERIODO', '=', trim($idPeriodo))
            ->where('COD_EMPR', '=', trim($codEmpr))
            ->first();
    }

    /**
     * Ejecuta sp_plame_planilla_meta_personal en sqlsrv_p para configurar centro de costo por trabajador y periodo.
     * Columnas de meta (listatrabajadorcc.blade.php):
     * 1. Check | 2. Item | 3. Dni | 4. Trabajador | 5. Sede | 6. Cargo | 7. Centro Costo | 8. Grupo Centro Costo | 9. Situacion
     */
    private function tcc_listar_configuracion_periodo(ConPeriodo $periodo, string $empresaPlanillaId): array
    {
        if (trim($empresaPlanillaId) === '') {
            return [];
        }

        $periodoPla = PeriodoPlanilla::where('anio', '=', (int) $periodo->COD_ANIO)
            ->where('mes', '=', (int) $periodo->COD_MES)
            ->where('codempresa', '=', $empresaPlanillaId)
            ->first();

        if (!$periodoPla) {
            return [];
        }

        $rows = DB::connection('sqlsrv_p')->select(
            'SET NOCOUNT ON; EXEC sp_plame_planilla_meta_personal ?, ?',
            [trim((string) $periodoPla->id), $empresaPlanillaId]
        );

        $resultado = [];
        $itemIndex = 1;

        foreach ($rows as $item) {
            $estadoPeriodo = strtoupper(trim((string) ($item->EstadoPeriodo ?? '')));
            $sede          = $item->Sede ?? ($item->sede ?? '');

            $resultado[] = [
                'item'             => $itemIndex++,
                'dni'              => trim((string) ($item->C ?? '')),
                'trabajador'       => trim((string) ($item->B ?? '')),
                'sede'             => trim((string) $sede),
                'cargo'            => trim((string) ($item->Cargo ?? '')),
                'centro_costo'     => trim((string) ($item->CentroCosto ?? '')),
                'grupo_cc'         => trim((string) ($item->GrupoCentroCosto ?? '')),
                'situacion'        => trim((string) ($item->Situacion ?? '')),
                'estado_periodo'   => $estadoPeriodo,
                'es_liquidado'     => ($estadoPeriodo === 'LIQUIDADO') ? 1 : 0,
            ];
        }

        return $resultado;
    }

    /**
     * Combos únicos de Distribución y Grupo Centro Costo desde cargos (BDPLAINDUMOL) para edición masiva.
     */
    private function tcc_combos_edicion_masiva(): array
    {
        $listaDist = CargoPlanilla::select('distribucion')
            ->distinct()
            ->whereNotNull('distribucion')
            ->where('distribucion', '<>', '')
            ->orderBy('distribucion', 'asc')
            ->pluck('distribucion')
            ->toArray();

        $listaGrupo = CargoPlanilla::select('grupo_centro_costo')
            ->distinct()
            ->whereNotNull('grupo_centro_costo')
            ->where('grupo_centro_costo', '<>', '')
            ->orderBy('grupo_centro_costo', 'asc')
            ->pluck('grupo_centro_costo')
            ->toArray();

        $comboDist = ['' => 'SELECCIONE OPCION'];
        foreach ($listaDist as $d) {
            $v = trim((string) $d);
            if ($v !== '') {
                $comboDist[$v] = $v;
            }
        }

        $comboGrupo = ['' => 'SELECCIONE OPCION'];
        foreach ($listaGrupo as $g) {
            $v = trim((string) $g);
            if ($v !== '') {
                $comboGrupo[$v] = $v;
            }
        }

        return [
            'distribucion' => $comboDist,
            'grupo'        => $comboGrupo,
        ];
    }

    /**
     * Combos de filtrado rápido para la pantalla de configuración por periodo.
     */
    private function tcc_combos_filtros_configuracion(array $datosPlanilla): array
    {
        $cargos  = ['' => 'SELECCIONE OPCION'];
        $centros = ['' => 'SELECCIONE OPCION'];
        $grupos  = ['' => 'SELECCIONE OPCION'];

        $arrCargos  = [];
        $arrCentros = [];
        $arrGrupos  = [];

        foreach ($datosPlanilla as $row) {
            if ($row['cargo'] !== '') {
                $arrCargos[$row['cargo']] = $row['cargo'];
            }
            if ($row['centro_costo'] !== '') {
                $arrCentros[$row['centro_costo']] = $row['centro_costo'];
            }
            if ($row['grupo_cc'] !== '') {
                $arrGrupos[$row['grupo_cc']] = $row['grupo_cc'];
            }
        }

        ksort($arrCargos);
        ksort($arrCentros);
        ksort($arrGrupos);

        return [
            'cargos'  => $cargos + $arrCargos,
            'centros' => $centros + $arrCentros,
            'grupos'  => $grupos + $arrGrupos,
        ];
    }
}
