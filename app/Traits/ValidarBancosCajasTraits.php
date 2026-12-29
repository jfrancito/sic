<?php

namespace App\Traits;

use App\Models\PlanContable;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Validar Bancos Cajas" (gestion-validar-bancos-cajas).
 */
trait ValidarBancosCajasTraits
{
    /**
     * Años con plan contable activo para la empresa.
     */
    private function vbc_array_anio_cuentas_contable(string $empresaId): array
    {
        return PlanContable::where('empresa_id', '=', $empresaId)
            ->where('activo', '=', 1)
            ->groupBy('anio')
            ->orderBy('anio', 'desc')
            ->pluck('anio', 'anio')
            ->toArray();
    }

    /**
     * Obtiene los datos de reconciliación (WEB_DATOS_BAN_CAJ vs SP WEB_CUADRE_CAJA_BANCO)
     * en formato árbol para Tabulator (`dataTree: true`) y plano para Excel.
     */
    private function vbc_get_data_reconciliacion(string $codEmpr, string $anio, string $periodoInicioId, string $periodoFinId): array
    {
        DB::statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');

        $pIni = DB::table('CON.PERIODO')->where('COD_EMPR', $codEmpr)->where('COD_PERIODO', $periodoInicioId)->first();
        $pFin = DB::table('CON.PERIODO')->where('COD_EMPR', $codEmpr)->where('COD_PERIODO', $periodoFinId)->first();

        if (!$pIni || !$pFin) {
            throw new \RuntimeException('Periodos no válidos para la empresa activa.');
        }

        $fInicio = date('Ymd', strtotime($pIni->FEC_INICIO));
        $fFin    = date('Ymd', strtotime($pFin->FEC_FIN));

        $listaPeriodos = DB::table('CON.PERIODO')
            ->where('COD_EMPR', $codEmpr)
            ->where('FEC_INICIO', '>=', $fInicio)
            ->where('FEC_FIN', '<=', $fFin)
            ->pluck('COD_PERIODO')
            ->toArray();

        $datosView = DB::table('WEB_DATOS_BAN_CAJ')
            ->where('COD_EMPR', $codEmpr)
            ->whereIn('COD_PERIODO', $listaPeriodos)
            ->where('anio_cuenta', $anio)
            ->where('empresa_id_cuenta', $codEmpr)
            ->where('anio', $anio)
            ->where('empresa_id', $codEmpr)
            ->get();

        $fInicioSp = date('Y-m-d', strtotime($pIni->FEC_INICIO));
        $fFinSp    = date('Y-m-d', strtotime($pFin->FEC_FIN));

        $resSp = DB::select('SET NOCOUNT ON; EXEC WEB_CUADRE_CAJA_BANCO ?, ?, ?, ?, ?', [
            $fInicioSp, $fFinSp, '', $codEmpr, '',
        ]);

        $agrupadoSp = collect($resSp)->groupBy(function ($item) {
            $arr = (array) $item;
            return trim((string) ($arr['CUENTA_CONTABLE'] ?? ($arr['cuenta_contable'] ?? '')));
        })->map(function ($items) {
            return (float) $items->sum(function ($i) {
                $arr    = (array) $i;
                $saldo  = (float) ($arr['CAN_SALDO'] ?? ($arr['can_saldo'] ?? 0));
                $moneda = (string) ($arr['COD_CATEGORIA_MONEDA'] ?? ($arr['cod_categoria_moneda'] ?? ''));
                if ($moneda === 'MON0000000000002') {
                    $tc = (float) ($arr['CAN_TIPO_CAMBIO'] ?? ($arr['can_tipo_cambio'] ?? 1));
                    $saldo *= $tc;
                }
                return $saldo;
            });
        });

        $saldoFunc = function ($item) {
            return (float) ($item->CAN_DEBE_MN - $item->CAN_HABER_MN);
        };

        $agrupado = $datosView->groupBy('nivel1')->map(function ($n1) use ($saldoFunc, $agrupadoSp) {
            $grupos = $n1->groupBy('nivel2')->map(function ($n2) use ($saldoFunc, $agrupadoSp) {
                $subgrupos = $n2->groupBy('nivel3')->map(function ($n3) use ($saldoFunc, $agrupadoSp) {
                    $empresas = $n3->groupBy('NOMBRE_CUENTA_CONTABLE')->map(function ($emp) use ($saldoFunc, $agrupadoSp) {
                        $first        = $emp->first();
                        $codCuenta    = trim((string) ($first->COD_CUENTA_CONTABLE ?? ''));
                        $saldoGestion = (float) $agrupadoSp->get($codCuenta, 0);

                        return [
                            'saldo'         => (float) $emp->sum($saldoFunc),
                            'saldo_gestion' => $saldoGestion,
                            'cod_cuenta'    => $codCuenta,
                        ];
                    });

                    return [
                        'total'    => (float) $n3->sum($saldoFunc),
                        'saldo_sp' => (float) $empresas->sum('saldo_gestion'),
                        'empresas' => $empresas,
                    ];
                });

                return [
                    'total'     => (float) $n2->sum($saldoFunc),
                    'saldo_sp'  => (float) $subgrupos->sum('saldo_sp'),
                    'subgrupos' => $subgrupos,
                ];
            });

            return [
                'total'    => (float) $n1->sum($saldoFunc),
                'saldo_sp' => (float) $grupos->sum('saldo_sp'),
                'grupos'   => $grupos,
            ];
        });

        $tree = [];
        $flat = [];

        foreach ($agrupado as $nivel1 => $d1) {
            $diff1 = $d1['total'] - $d1['saldo_sp'];
            $node1 = [
                'nivel'          => 1,
                'titulo'         => $nivel1,
                'saldo_contable' => round($d1['total'], 4),
                'saldo_gestion'  => round($d1['saldo_sp'], 4),
                'diferencia'     => round($diff1, 4),
                '_children'      => [],
            ];
            $flat[] = [
                'nivel'          => 1,
                'concepto'       => $nivel1,
                'saldo_contable' => round($d1['total'], 2),
                'saldo_gestion'  => round($d1['saldo_sp'], 2),
                'diferencia'     => round($diff1, 2),
            ];

            foreach ($d1['grupos'] as $nivel2 => $d2) {
                $diff2 = $d2['total'] - $d2['saldo_sp'];
                $node2 = [
                    'nivel'          => 2,
                    'titulo'         => $nivel2,
                    'saldo_contable' => round($d2['total'], 4),
                    'saldo_gestion'  => round($d2['saldo_sp'], 4),
                    'diferencia'     => round($diff2, 4),
                    '_children'      => [],
                ];
                $flat[] = [
                    'nivel'          => 2,
                    'concepto'       => '  ' . $nivel2,
                    'saldo_contable' => round($d2['total'], 2),
                    'saldo_gestion'  => round($d2['saldo_sp'], 2),
                    'diferencia'     => round($diff2, 2),
                ];

                foreach ($d2['subgrupos'] as $nivel3 => $d3) {
                    $diff3 = $d3['total'] - $d3['saldo_sp'];
                    $node3 = [
                        'nivel'          => 3,
                        'titulo'         => $nivel3,
                        'saldo_contable' => round($d3['total'], 4),
                        'saldo_gestion'  => round($d3['saldo_sp'], 4),
                        'diferencia'     => round($diff3, 4),
                        '_children'      => [],
                    ];
                    $flat[] = [
                        'nivel'          => 3,
                        'concepto'       => '    ' . $nivel3,
                        'saldo_contable' => round($d3['total'], 2),
                        'saldo_gestion'  => round($d3['saldo_sp'], 2),
                        'diferencia'     => round($diff3, 2),
                    ];

                    foreach ($d3['empresas'] as $empName => $dEmp) {
                        $diffEmp = $dEmp['saldo'] - $dEmp['saldo_gestion'];
                        $node4 = [
                            'nivel'          => 4,
                            'titulo'         => '[' . $dEmp['cod_cuenta'] . '] ' . $empName,
                            'nivel1'         => $nivel1,
                            'nivel2'         => $nivel2,
                            'nivel3'         => $nivel3,
                            'nom_empresa'    => $empName,
                            'cod_cuenta'     => $dEmp['cod_cuenta'],
                            'saldo_contable' => round($dEmp['saldo'], 4),
                            'saldo_gestion'  => round($dEmp['saldo_gestion'], 4),
                            'diferencia'     => round($diffEmp, 4),
                        ];
                        $node3['_children'][] = $node4;
                        $flat[] = [
                            'nivel'          => 4,
                            'concepto'       => '      [' . $dEmp['cod_cuenta'] . '] ' . $empName,
                            'saldo_contable' => round($dEmp['saldo'], 2),
                            'saldo_gestion'  => round($dEmp['saldo_gestion'], 2),
                            'diferencia'     => round($diffEmp, 2),
                        ];
                    }

                    $node2['_children'][] = $node3;
                }

                $node1['_children'][] = $node2;
            }

            $tree[] = $node1;
        }

        return [
            'tree' => $tree,
            'flat' => $flat,
        ];
    }

    /**
     * Obtiene el cruce completo de asientos (Lado Contable vs Lado Gestión) para una cuenta/entidad.
     */
    private function vbc_obtener_conciliacion_asientos(
        string $codEmpr,
        string $anio,
        string $periodoInicioId,
        string $periodoFinId,
        string $nivel1,
        string $nivel2,
        string $nivel3,
        string $codCuenta
    ): array {
        DB::statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');

        $pIni = DB::table('CON.PERIODO')->where('COD_EMPR', $codEmpr)->where('COD_PERIODO', $periodoInicioId)->first();
        $pFin = DB::table('CON.PERIODO')->where('COD_EMPR', $codEmpr)->where('COD_PERIODO', $periodoFinId)->first();

        if (!$pIni || !$pFin) {
            return [];
        }

        $fInicio = date('Ymd', strtotime($pIni->FEC_INICIO));
        $fFin    = date('Ymd', strtotime($pFin->FEC_FIN));

        $listaPeriodos = DB::table('CON.PERIODO')
            ->where('COD_EMPR', $codEmpr)
            ->where('FEC_INICIO', '>=', $fInicio)
            ->where('FEC_FIN', '<=', $fFin)
            ->pluck('COD_PERIODO')
            ->toArray();

        $asientosIds = DB::table('WEB_DATOS_BAN_CAJ')
            ->where('COD_EMPR', $codEmpr)
            ->whereIn('COD_PERIODO', $listaPeriodos)
            ->where('nivel1', $nivel1)
            ->where('nivel2', $nivel2)
            ->where('nivel3', $nivel3)
            ->where('COD_CUENTA_CONTABLE', $codCuenta)
            ->where('anio', $anio)
            ->distinct()
            ->pluck('COD_ASIENTO')
            ->toArray();

        $listaAsientos = count($asientosIds) > 0
            ? DB::table(DB::raw('WEB.asientos as T WITH (NOLOCK)'))
                ->where('COD_EMPR', $codEmpr)
                ->whereIn('COD_ASIENTO', $asientosIds)
                ->get()
            : collect();

        $resSpRaw = DB::select('SET NOCOUNT ON; EXEC WEB_CUADRE_CAJA_BANCO ?, ?, ?, ?, ?', [
            date('Y-m-d', strtotime($pIni->FEC_INICIO)),
            date('Y-m-d', strtotime($pFin->FEC_FIN)),
            '',
            $codEmpr,
            '',
        ]);

        $resSp = collect($resSpRaw)->map(function ($item) {
            $arr    = (array) $item;
            $saldo  = (float) ($arr['CAN_SALDO'] ?? ($arr['can_saldo'] ?? 0));
            $moneda = (string) ($arr['COD_CATEGORIA_MONEDA'] ?? ($arr['cod_categoria_moneda'] ?? ''));
            if ($moneda === 'MON0000000000002') {
                $tc = (float) ($arr['CAN_TIPO_CAMBIO'] ?? ($arr['can_tipo_cambio'] ?? 1));
                $saldo *= $tc;
            }
            $item->CAN_SALDO = $saldo;
            return $item;
        })->filter(function ($item) use ($codCuenta) {
            $arr = (array) $item;
            $cta = trim((string) ($arr['CUENTA_CONTABLE'] ?? ($arr['cuenta_contable'] ?? '')));
            return $cta === trim($codCuenta);
        });

        $contable = collect($listaAsientos)->map(function ($item) {
            $arr = (array) $item;
            $item->key_cruce = trim((string) ($arr['TXT_REFERENCIA'] ?? '')) . '|'
                . trim((string) ($arr['NRO_SERIE_REF'] ?? '')) . '|'
                . trim((string) ($arr['NRO_DOC_REF'] ?? ''));
            return $item;
        });

        $gestion = collect($resSp)->map(function ($item) {
            $arr = (array) $item;
            $item->key_cruce = trim((string) ($arr['COD_OPERACION'] ?? '')) . '|'
                . trim((string) ($arr['SERIE_ASOC'] ?? '')) . '|'
                . trim((string) ($arr['DOC_ASOC'] ?? ''));
            return $item;
        });

        $keysTodas = $contable->pluck('key_cruce')->merge($gestion->pluck('key_cruce'))->unique();

        $filas = [];
        foreach ($keysTodas as $key) {
            $c = $contable->where('key_cruce', $key)->first();
            $g = $gestion->where('key_cruce', $key)->first();

            $montoC = 0.0;
            if ($c) {
                $montoC = (float) ($c->CAN_TOTAL_DEBE ?? 0);
                if (stripos((string) ($c->TXT_CATEGORIA_TIPO_DOCUMENTO ?? ''), 'EGRESO') !== false) {
                    $montoC *= -1;
                }
            }
            $montoG = $g ? (float) ($g->CAN_SALDO ?? 0) : 0.0;
            $diff   = $montoC - $montoG;

            $filas[] = [
                'cod_asiento'    => $c ? (string) $c->COD_ASIENTO : '',
                'c_referencia'   => $c ? (string) ($c->TXT_REFERENCIA ?? '') : '---',
                'c_empresa'      => $c ? (string) ($c->TXT_EMPR_CLI ?? '') : '---',
                'c_tipo_doc'     => $c ? (string) ($c->TXT_CATEGORIA_TIPO_DOCUMENTO ?? '') : '---',
                'c_serie'        => $c ? (string) ($c->NRO_SERIE_REF ?? '') : '---',
                'c_numero'       => $c ? (string) ($c->NRO_DOC_REF ?? '') : '---',
                'c_fecha'        => ($c && !empty($c->FEC_ASIENTO)) ? date('d/m/Y', strtotime((string) $c->FEC_ASIENTO)) : '---',
                'c_tipo_asiento' => $c ? (string) ($c->TXT_CATEGORIA_TIPO_ASIENTO ?? '') : '---',
                'c_monto'        => round($montoC, 2),
                'g_cod_op'       => $g ? (string) ($g->COD_OPERACION ?? '') : '---',
                'g_serie'        => $g ? (string) ($g->SERIE_ASOC ?? '') : '---',
                'g_doc'          => $g ? (string) ($g->DOC_ASOC ?? '') : '---',
                'g_fecha'        => ($g && !empty($g->FEC_MOVIMIENTO_CAJABANCO)) ? date('d/m/Y', strtotime((string) $g->FEC_MOVIMIENTO_CAJABANCO)) : '---',
                'g_flujo'        => $g ? (string) ($g->FLUJO_CAJA ?? '') : '---',
                'g_saldo'        => round($montoG, 2),
                'diferencia'     => round($diff, 2),
                'es_match'       => ($c && $g && abs($diff) < 0.01),
                'pendiente'      => (!$c || !$g),
            ];
        }

        usort($filas, function ($a, $b) {
            return $b['diferencia'] <=> $a['diferencia'];
        });

        return $filas;
    }

    /**
     * Genera la matriz horizontal de Excel Detallado (hasta 10 movimientos por asiento).
     */
    private function vbc_generar_excel_detallado(string $codEmpr, string $anio, string $periodoInicioId, string $periodoFinId): array
    {
        DB::statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');

        $pIni = DB::table('CON.PERIODO')->where('COD_EMPR', $codEmpr)->where('COD_PERIODO', $periodoInicioId)->first();
        $pFin = DB::table('CON.PERIODO')->where('COD_EMPR', $codEmpr)->where('COD_PERIODO', $periodoFinId)->first();

        if (!$pIni || !$pFin) {
            throw new \RuntimeException('Periodos no válidos.');
        }

        $fInicio = date('Ymd', strtotime($pIni->FEC_INICIO));
        $fFin    = date('Ymd', strtotime($pFin->FEC_FIN));

        $listaPeriodos = DB::table('CON.PERIODO')
            ->where('COD_EMPR', $codEmpr)
            ->where('FEC_INICIO', '>=', $fInicio)
            ->where('FEC_FIN', '<=', $fFin)
            ->pluck('COD_PERIODO')
            ->toArray();

        $datosView = DB::table('WEB_DATOS_BAN_CAJ')
            ->where('COD_EMPR', $codEmpr)
            ->whereIn('COD_PERIODO', $listaPeriodos)
            ->where('anio_cuenta', $anio)
            ->where('empresa_id_cuenta', $codEmpr)
            ->where('anio', $anio)
            ->where('empresa_id', $codEmpr)
            ->get();

        $codigosAsientos = $datosView->pluck('COD_ASIENTO')->unique()->filter()->values()->toArray();

        $detallesArr = [];
        foreach (array_chunk($codigosAsientos, 1000) as $chunk) {
            $res = DB::table(DB::raw('WEB.asientos as ASI WITH (NOLOCK)'))
                ->join(DB::raw('WEB.asientomovimientos as ASIM WITH (NOLOCK)'), 'ASI.COD_ASIENTO', '=', 'ASIM.COD_ASIENTO')
                ->select(
                    'ASI.COD_ASIENTO',
                    'ASI.TXT_CATEGORIA_TIPO_DOCUMENTO',
                    'ASI.TXT_EMPR_CLI',
                    'ASI.TXT_CATEGORIA_TIPO_ASIENTO',
                    'ASI.FEC_ASIENTO',
                    'ASI.TXT_CATEGORIA_MONEDA',
                    'ASI.TXT_REFERENCIA',
                    'ASI.CAN_TOTAL_DEBE',
                    'ASI.CAN_TOTAL_HABER',
                    'ASIM.TXT_CUENTA_CONTABLE',
                    DB::raw('ASIM.TXT_GLOSA as NOMBRE_CUENTA'),
                    'ASIM.CAN_DEBE_MN',
                    'ASIM.CAN_HABER_MN'
                )
                ->where('ASI.COD_EMPR', $codEmpr)
                ->where('ASI.COD_ESTADO', 1)
                ->where('ASIM.COD_ESTADO', 1)
                ->whereIn('ASI.COD_ASIENTO', $chunk)
                ->orderBy('ASI.COD_ASIENTO')
                ->get();

            foreach ($res as $r) {
                $detallesArr[] = $r;
            }
        }

        $resSp = DB::select('SET NOCOUNT ON; EXEC WEB_CUADRE_CAJA_BANCO ?, ?, ?, ?, ?', [
            date('Y-m-d', strtotime($pIni->FEC_INICIO)),
            date('Y-m-d', strtotime($pFin->FEC_FIN)),
            '',
            $codEmpr,
            '',
        ]);

        $spPorOperacion = [];
        foreach ($resSp as $spRow) {
            $arr   = (array) $spRow;
            $codOp = trim((string) ($arr['COD_OPERACION'] ?? ($arr['cod_operacion'] ?? '')));
            if ($codOp !== '') {
                $spPorOperacion[$codOp] = $arr;
            }
        }

        $agrupadoAsientos = collect($detallesArr)->groupBy('COD_ASIENTO');
        $maxMovimientos   = 0;
        foreach ($agrupadoAsientos as $movs) {
            if (count($movs) > $maxMovimientos) {
                $maxMovimientos = count($movs);
            }
        }
        if ($maxMovimientos > 10) {
            $maxMovimientos = 10;
        }

        $cabecera = [
            'COD_ASIENTO', 'TIPO DOCUMENTO', 'EMPRESA/CLIENTE', 'TIPO ASIENTO',
            'FEC_ASIENTO', 'MONEDA', 'REFERENCIA', 'TOTAL DEBE', 'TOTAL HABER',
            'FLUJO_CAJA', 'ITEM_MOVIMIENTO', 'BANCO',
        ];
        for ($i = 1; $i <= $maxMovimientos; $i++) {
            $cabecera[] = 'CUENTA';
            $cabecera[] = 'NOMBRE';
            $cabecera[] = 'DEBE';
            $cabecera[] = 'HABER';
        }

        $filas = [];
        foreach ($agrupadoAsientos as $movimientos) {
            $first      = $movimientos->first();
            $referencia = trim((string) ($first->TXT_REFERENCIA ?? ''));
            $spMatch    = $spPorOperacion[$referencia] ?? null;

            $fila = [
                (string) $first->COD_ASIENTO,
                (string) ($first->TXT_CATEGORIA_TIPO_DOCUMENTO ?? ''),
                (string) ($first->TXT_EMPR_CLI ?? ''),
                (string) ($first->TXT_CATEGORIA_TIPO_ASIENTO ?? ''),
                date('d/m/Y', strtotime((string) $first->FEC_ASIENTO)),
                (string) ($first->TXT_CATEGORIA_MONEDA ?? ''),
                $referencia,
                round((float) $first->CAN_TOTAL_DEBE, 2),
                round((float) $first->CAN_TOTAL_HABER, 2),
                $spMatch ? (string) ($spMatch['FLUJO_CAJA'] ?? ($spMatch['flujo_caja'] ?? '')) : '',
                $spMatch ? (string) ($spMatch['ITEM_MOVIMIENTO'] ?? ($spMatch['item_movimiento'] ?? '')) : '',
                $spMatch ? (string) ($spMatch['TXT_BANCO'] ?? ($spMatch['txt_banco'] ?? '')) : '',
            ];

            $cont = 0;
            foreach ($movimientos as $m) {
                if ($cont >= $maxMovimientos) {
                    break;
                }
                $fila[] = (string) ($m->TXT_CUENTA_CONTABLE ?? '');
                $fila[] = (string) ($m->NOMBRE_CUENTA ?? '');
                $fila[] = round((float) $m->CAN_DEBE_MN, 2);
                $fila[] = round((float) $m->CAN_HABER_MN, 2);
                $cont++;
            }

            $faltantes = ($maxMovimientos - $cont) * 4;
            for ($j = 0; $j < $faltantes; $j++) {
                $fila[] = '';
            }

            $filas[] = $fila;
        }

        return [
            'cabecera'        => $cabecera,
            'filas'           => $filas,
            'max_movimientos' => $maxMovimientos,
        ];
    }
}
