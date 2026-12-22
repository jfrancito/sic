<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva para "Operaciones Caja Bancos sin Provisionar".
 */
trait CajaBancoSinProvisionarTraits
{
    /**
     * Retorna el combo de años con plan contable activo de la empresa [anio => anio].
     */
    private function cbsp_combo_anios(string $empresaId): array
    {
        $anios = DB::table('WEB.cuentacontables')
            ->where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->groupBy('anio')
            ->orderBy('anio', 'desc')
            ->pluck('anio', 'anio')
            ->toArray();

        if (empty($anios)) {
            $anioActual = date('Y');
            $anios = [$anioActual => $anioActual];
        }

        return ['' => 'Seleccione año'] + $anios;
    }

    /**
     * Retorna el combo de periodos contables de la empresa para un año dado.
     */
    private function cbsp_combo_periodos(string $empresaId, string $anio): array
    {
        $periodos = DB::table('CON.PERIODO')
            ->where('COD_ESTADO', '=', 1)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ANIO', '=', $anio)
            ->orderBy('COD_MES', 'desc')
            ->pluck('TXT_NOMBRE', 'COD_PERIODO')
            ->toArray();

        return ['TODO' => 'TODOS LOS PERIODOS (AÑO COMPLETO)'] + $periodos;
    }

    /**
     * Retorna el COD_PERIODO actual según año y mes, o 'TODO' si no existe.
     */
    private function cbsp_periodo_actual(string $empresaId, string $anio, string $mes): string
    {
        $periodo = DB::table('CON.PERIODO')
            ->where('COD_ESTADO', '=', 1)
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ANIO', '=', $anio)
            ->where('COD_MES', '=', (int) $mes)
            ->value('COD_PERIODO');

        return $periodo ? (string) $periodo : 'TODO';
    }

    /**
     * Retorna el combo de tipos de asiento Caja y Bancos.
     */
    private function cbsp_combo_tipo_asiento(): array
    {
        $tipos = DB::table('CMP.CATEGORIA')
            ->where('COD_ESTADO', '=', 1)
            ->where('TXT_GRUPO', '=', 'TIPO_ASIENTO')
            ->where(function ($q) {
                $q->whereIn('COD_CATEGORIA', ['TAS0000000000001', 'TAS0000000000002'])
                  ->orWhere('NOM_CATEGORIA', 'like', '%CAJA%')
                  ->orWhere('NOM_CATEGORIA', 'like', '%BANCO%');
            })
            ->pluck('NOM_CATEGORIA', 'COD_CATEGORIA')
            ->toArray();

        return ['TODO' => 'TODOS (CAJA Y BANCOS)'] + $tipos;
    }

    /**
     * Consulta los asientos de Caja y Bancos directos a cuenta 10 sin documento de provisión
     * y clasifica sus líneas contables (exactamente igual a meta).
     */
    private function cbsp_buscar_sin_provisionar(string $empresaId, array $filtros): array
    {
        $tipoAsientoId = trim((string) ($filtros['tipo_asiento_id'] ?? 'TODO'));
        $anio          = trim((string) ($filtros['anio'] ?? date('Y')));
        $periodoId     = trim((string) ($filtros['periodo_id'] ?? ''));
        $dia           = trim((string) ($filtros['dia'] ?? ''));
        $cuenta        = trim((string) ($filtros['cuenta'] ?? ''));
        $codigoAsiento = trim((string) ($filtros['codigo_asiento'] ?? ''));
        $naturaleza    = strtoupper(trim((string) ($filtros['naturaleza'] ?? '')));

        $query = DB::table('WEB.asientos as AST')
            ->leftJoin('STD.EMPRESA as EMP', 'EMP.COD_EMPR', '=', 'AST.COD_EMPR_CLI')
            ->where('AST.COD_EMPR', '=', $empresaId)
            ->where('AST.COD_ESTADO', '=', 1)
            ->whereIn('AST.COD_CATEGORIA_TIPO_ASIENTO', ['TAS0000000000001', 'TAS0000000000002'])
            ->whereRaw(
                "NOT EXISTS (
                    SELECT 1 FROM WEB.asientomovimientos AS M_REF
                    WHERE M_REF.COD_ASIENTO = AST.COD_ASIENTO
                      AND LEN(RTRIM(LTRIM(ISNULL(M_REF.DOCUMENTO_REF, '')))) > 0
                )"
            );

        if ($codigoAsiento !== '') {
            $query->where('AST.COD_ASIENTO', '=', $codigoAsiento);
        } else {
            if ($periodoId !== '' && $periodoId !== 'TODO') {
                $query->where('AST.COD_PERIODO', '=', $periodoId);
            } elseif ($anio !== '') {
                $periodosAnio = DB::table('CON.PERIODO')
                    ->where('COD_EMPR', '=', $empresaId)
                    ->where('COD_ANIO', '=', $anio)
                    ->pluck('COD_PERIODO')
                    ->toArray();

                if (empty($periodosAnio)) {
                    return [];
                }
                $query->whereIn('AST.COD_PERIODO', $periodosAnio);
            }

            if ($tipoAsientoId !== '' && $tipoAsientoId !== 'TODO') {
                $query->where('AST.COD_CATEGORIA_TIPO_ASIENTO', '=', $tipoAsientoId);
            }

            if ($dia !== '' && (int) $dia > 0) {
                $query->whereRaw('DAY(AST.FEC_ASIENTO) = ?', [(int) $dia]);
            }

            if ($cuenta !== '') {
                $query->whereRaw(
                    "EXISTS (
                        SELECT 1 FROM WEB.asientomovimientos AS M_CTA
                        WHERE M_CTA.COD_ASIENTO = AST.COD_ASIENTO
                          AND M_CTA.TXT_CUENTA_CONTABLE LIKE ?
                    )",
                    [$cuenta . '%']
                );
            }
        }

        $asientos = $query
            ->select(
                'AST.COD_ASIENTO',
                'AST.FEC_ASIENTO',
                'AST.TXT_CATEGORIA_TIPO_ASIENTO as TIPO_LIBRO',
                'AST.NRO_ASIENTO',
                'AST.TXT_GLOSA',
                'AST.CAN_TOTAL_DEBE',
                'AST.CAN_TOTAL_HABER',
                'EMP.NRO_DOCUMENTO as RUC',
                'AST.TXT_EMPR_CLI as RAZON_SOCIAL'
            )
            ->orderBy('AST.FEC_ASIENTO', 'asc')
            ->orderBy('AST.COD_ASIENTO', 'asc')
            ->get();

        if ($asientos->isEmpty()) {
            return [];
        }

        // Cargar movimientos en bloques de 1500
        $codAsientos = $asientos->pluck('COD_ASIENTO')->toArray();
        $movimientosPorAsiento = [];
        foreach (array_chunk($codAsientos, 1500) as $lote) {
            $movs = DB::table('WEB.asientomovimientos')
                ->select(
                    'COD_ASIENTO_MOVIMIENTO',
                    'COD_ASIENTO',
                    'TXT_CUENTA_CONTABLE',
                    'CAN_DEBE_MN',
                    'CAN_HABER_MN',
                    'TXT_GLOSA'
                )
                ->whereIn('COD_ASIENTO', $lote)
                ->where('COD_ESTADO', '=', 1)
                ->orderBy('NRO_LINEA', 'asc')
                ->get();

            foreach ($movs as $m) {
                $movimientosPorAsiento[$m->COD_ASIENTO][] = $m;
            }
        }

        $resultado = [];
        foreach ($asientos as $ast) {
            $lineas = $movimientosPorAsiento[$ast->COD_ASIENTO] ?? [];
            $cuentas10 = [];
            $cuentasContra = [];
            $tipoOperacion = 'OPERACIÓN DIRECTA';
            $montoOperacion = 0.0;
            $totalDebe = 0.0;
            $totalHaber = 0.0;
            $listaLineas = [];

            foreach ($lineas as $ln) {
                $cta   = trim((string) ($ln->TXT_CUENTA_CONTABLE ?? ''));
                $debe  = (float) ($ln->CAN_DEBE_MN ?? 0);
                $haber = (float) ($ln->CAN_HABER_MN ?? 0);

                $totalDebe  += $debe;
                $totalHaber += $haber;

                $listaLineas[] = [
                    'cod_movimiento' => trim((string) ($ln->COD_ASIENTO_MOVIMIENTO ?? '')),
                    'cuenta'         => $cta,
                    'debe'           => $debe,
                    'haber'          => $haber,
                    'glosa'          => trim((string) ($ln->TXT_GLOSA ?? '')),
                ];

                if (substr($cta, 0, 2) === '10') {
                    if ($cta !== '') {
                        $cuentas10[] = $cta;
                    }
                    if ($haber > 0) {
                        $tipoOperacion  = 'EGRESO / PAGO DIRECTO';
                        $montoOperacion = $haber;
                    } elseif ($debe > 0) {
                        $tipoOperacion  = 'INGRESO / COBRO DIRECTO';
                        $montoOperacion = $debe;
                    }
                } else {
                    if ($cta !== '') {
                        $cuentasContra[] = $cta;
                    }
                    if ($montoOperacion == 0.0) {
                        $montoOperacion = ($debe > 0) ? $debe : $haber;
                    }
                }
            }

            if ($montoOperacion == 0.0) {
                $montoOperacion = (float) ($ast->CAN_TOTAL_DEBE ?? 0);
            }

            // Filtro naturaleza en PHP (igual que meta)
            if ($naturaleza === 'INGRESO' && strpos($tipoOperacion, 'INGRESO') === false) {
                continue;
            }
            if ($naturaleza === 'EGRESO' && strpos($tipoOperacion, 'EGRESO') === false) {
                continue;
            }

            $cuentas10Unicas     = array_values(array_unique($cuentas10));
            $cuentasContraUnicas = array_values(array_unique($cuentasContra));

            $resultado[] = [
                'FEC_ASIENTO'       => !empty($ast->FEC_ASIENTO) ? date('d/m/Y', strtotime((string) $ast->FEC_ASIENTO)) : '-',
                'COD_ASIENTO'       => trim((string) $ast->COD_ASIENTO),
                'TIPO_LIBRO'        => trim((string) ($ast->TIPO_LIBRO ?? '-')),
                'CTA_BANCO'         => !empty($cuentas10Unicas) ? implode(', ', $cuentas10Unicas) : '-',
                'CTA_CONTRAPARTIDA' => !empty($cuentasContraUnicas) ? implode(', ', $cuentasContraUnicas) : '-',
                'TIPO_OPERACION'    => $tipoOperacion,
                'MONTO_TOTAL'       => number_format($montoOperacion, 2, '.', ','),
                'MONTO_TOTAL_RAW'   => round($montoOperacion, 2),
                'TOTAL_DEBE_RAW'    => round($totalDebe, 2),
                'TOTAL_HABER_RAW'   => round($totalHaber, 2),
                'RUC'               => trim((string) ($ast->RUC ?? '')) ?: '-',
                'RAZON_SOCIAL'      => trim((string) ($ast->RAZON_SOCIAL ?? '')) ?: '-',
                'GLOSA'             => trim((string) ($ast->TXT_GLOSA ?? '')) ?: '-',
                'NRO_LINEAS'        => count($listaLineas),
                'LISTA_LINEAS'      => $listaLineas,
            ];
        }

        return $resultado;
    }
}
