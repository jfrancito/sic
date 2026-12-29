<?php

namespace App\Http\Controllers;

use App\Models\ConPeriodo;
use App\Traits\GeneralesTraits;
use App\Traits\ReporteContableTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class BalanceComprobacionController extends Controller
{
    use UserTraits, GeneralesTraits, ReporteContableTraits;

    public function actionGestionBalanceComprobacion($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Balance de Comprobación');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio      = (int) date('Y');

        $arrayAnioPc  = $this->rc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc  = $this->gn_combo_array('SELECCIONE OPCION', '', $arrayAnioPc);
        $comboPeriodo = $this->rc_combo_periodo_xanio_xempresa($anio, $empresaId);

        return View::make('pages.balance_comprobacion.lista', [
            'idopcion'      => $idopcion,
            'combo_anio_pc' => $comboAnioPc,
            'combo_periodo' => $comboPeriodo,
            'anio'          => $anio,
            'digitos'       => 2,
        ]);
    }

    public function actionAjaxComboPeriodo(Request $request)
    {
        $anio      = trim((string) $request->input('anio', ''));
        $empresaId = Session::get('empresa')->COD_EMPR;

        $combo = $anio !== ''
            ? $this->rc_combo_periodo_xanio_xempresa($anio, $empresaId)
            : ['' => 'SELECCIONE OPCION'];

        return response()->json([
            'success' => true,
            'data'    => $combo,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function actionAjaxBuscarBalanceComprobacion(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $anio            = trim((string) $request->input('anio', ''));
        $periodoInicioId = trim((string) $request->input('periodo_inicio_id', ''));
        $periodoFinId    = trim((string) $request->input('periodo_fin_id', ''));
        $nivel           = trim((string) $request->input('digitos', '2'));
        $indNivel        = trim((string) $request->input('nivelg', ''));
        $empresaId       = Session::get('empresa')->COD_EMPR;

        if ($anio === '' || $periodoInicioId === '' || $periodoFinId === '') {
            return response()->json(['success' => false, 'message' => 'Seleccione Año, Periodo Inicio y Periodo Fin.'], 422);
        }

        $pIni = ConPeriodo::where('COD_PERIODO', '=', $periodoInicioId)->first();
        $pFin = ConPeriodo::where('COD_PERIODO', '=', $periodoFinId)->first();
        if (!$pIni || !$pFin) {
            return response()->json(['success' => false, 'message' => 'Periodos seleccionados no válidos.'], 422);
        }

        if ($indNivel === '') {
            $nivel = '1';
        }

        try {
            $detail = $this->rc_generar_balance_general($anio, $empresaId, $pIni->COD_MES, $pFin->COD_MES, 'D', $nivel);
            $footer = $this->rc_generar_balance_general($anio, $empresaId, $pIni->COD_MES, $pFin->COD_MES, 'F', $nivel);

            $rows = [];
            $sums = array_fill(0, 12, 0.0);

            foreach ($detail as $d) {
                $vals = [];
                for ($i = 0; $i < 12; $i++) {
                    $v = (float) ($d[$i + 2] ?? 0);
                    $vals[$i] = $v;
                    $sums[$i] += $v;
                }
                $rows[] = [
                    'nro_cuenta'      => trim((string) ($d[0] ?? '')),
                    'nombre'          => trim((string) ($d[1] ?? '')),
                    'si_deudor'       => $vals[0],
                    'si_acreedor'     => $vals[1],
                    'sumas_debe'      => $vals[2],
                    'sumas_haber'     => $vals[3],
                    'sf_deudor'       => $vals[4],
                    'sf_acreedor'     => $vals[5],
                    'bal_activo'      => $vals[6],
                    'bal_pasivo'      => $vals[7],
                    'nat_perdidas'    => $vals[8],
                    'nat_ganancias'   => $vals[9],
                    'fun_perdidas'    => $vals[10],
                    'fun_ganancias'   => $vals[11],
                    'es_footer'       => false,
                ];
            }

            $footerRows = [];
            if ((string) $nivel !== '1') {
                $fun = array_fill(0, 12, 0.0);
                $fun[6]  = $sums[6] < $sums[7] ? ($sums[7] - $sums[6]) : 0.0;
                $fun[7]  = $sums[7] < $sums[6] ? ($sums[6] - $sums[7]) : 0.0;
                $fun[8]  = $sums[8] < $sums[9] ? ($sums[9] - $sums[8]) : 0.0;
                $fun[9]  = $sums[9] < $sums[8] ? ($sums[8] - $sums[9]) : 0.0;
                $fun[10] = $sums[10] < $sums[11] ? ($sums[11] - $sums[10]) : 0.0;
                $fun[11] = $sums[11] < $sums[10] ? ($sums[10] - $sums[11]) : 0.0;

                $bal = $sums;
                for ($i = 6; $i < 12; $i++) {
                    $bal[$i] = $sums[$i] + $fun[$i];
                }

                $ind = 0;
                foreach ($footer as $f) {
                    $src = $ind === 0 ? $sums : ($ind === 1 ? $fun : $bal);
                    $footerRows[] = [
                        'nro_cuenta'    => trim((string) ($f[0] ?? '')),
                        'nombre'        => '',
                        'si_deudor'     => $src[0],
                        'si_acreedor'   => $src[1],
                        'sumas_debe'    => $src[2],
                        'sumas_haber'   => $src[3],
                        'sf_deudor'     => $src[4],
                        'sf_acreedor'   => $src[5],
                        'bal_activo'    => $src[6],
                        'bal_pasivo'    => $src[7],
                        'nat_perdidas'  => $src[8],
                        'nat_ganancias' => $src[9],
                        'fun_perdidas'  => $src[10],
                        'fun_ganancias' => $src[11],
                        'es_footer'     => true,
                    ];
                    $ind++;
                }
            } else {
                foreach ($footer as $f) {
                    $footerRows[] = [
                        'nro_cuenta'    => trim((string) ($f[0] ?? '')),
                        'nombre'        => '',
                        'si_deudor'     => (float) ($f[2] ?? 0),
                        'si_acreedor'   => (float) ($f[3] ?? 0),
                        'sumas_debe'    => (float) ($f[4] ?? 0),
                        'sumas_haber'   => (float) ($f[5] ?? 0),
                        'sf_deudor'     => (float) ($f[6] ?? 0),
                        'sf_acreedor'   => (float) ($f[7] ?? 0),
                        'bal_activo'    => (float) ($f[8] ?? 0),
                        'bal_pasivo'    => (float) ($f[9] ?? 0),
                        'nat_perdidas'  => (float) ($f[10] ?? 0),
                        'nat_ganancias' => (float) ($f[11] ?? 0),
                        'fun_perdidas'  => (float) ($f[12] ?? 0),
                        'fun_ganancias' => (float) ($f[13] ?? 0),
                        'es_footer'     => true,
                    ];
                }
            }

            return response()->json([
                'success' => true,
                'data'    => array_merge($rows, $footerRows),
                'total'   => count($rows),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error buscando Balance de Comprobación', [
                'empresa_id' => $empresaId,
                'anio'       => $anio,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al consultar el Balance de Comprobación.');
        }
    }

    public function actionAjaxGenerarBalanceComprobacion(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $anio            = trim((string) $request->input('anio', ''));
        $periodoInicioId = trim((string) $request->input('periodo_inicio_id', ''));
        $periodoFinId    = trim((string) $request->input('periodo_fin_id', ''));
        $empresaId       = Session::get('empresa')->COD_EMPR;

        if ($anio === '' || $periodoInicioId === '' || $periodoFinId === '') {
            return response()->json(['success' => false, 'message' => 'Seleccione el año y el rango de periodos requeridos.'], 422);
        }

        $pIni = ConPeriodo::where('COD_PERIODO', '=', $periodoInicioId)->first();
        $pFin = ConPeriodo::where('COD_PERIODO', '=', $periodoFinId)->first();
        if (!$pIni || !$pFin) {
            return response()->json(['success' => false, 'message' => 'Los periodos seleccionados no son válidos.'], 422);
        }

        try {
            DB::statement(
                "EXEC WEB.GENERAR_BALANCE_GENERAL_V2
                    @COD_ANIO = ?,
                    @COD_EMPRESA = ?,
                    @COD_PERIODO_INI = ?,
                    @COD_PERIODO_FIN = ?,
                    @ENVIO = 'ALL'",
                [(string) $anio, $empresaId, (string) $pIni->COD_MES, (string) $pFin->COD_MES]
            );

            return response()->json([
                'success' => true,
                'message' => 'Balance de Comprobación generado correctamente.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error generando Balance de Comprobación', [
                'empresa_id' => $empresaId,
                'anio'       => $anio,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al generar el Balance de Comprobación.');
        }
    }

    public function actionAjaxExportarBalanceCustomExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $anio            = trim((string) $request->input('anio', ''));
        $periodoInicioId = trim((string) $request->input('periodo_inicio_id', ''));
        $periodoFinId    = trim((string) $request->input('periodo_fin_id', ''));
        $nivel           = trim((string) $request->input('digitos', ''));
        $indNivel        = trim((string) $request->input('nivelg', ''));
        $empresaId       = Session::get('empresa')->COD_EMPR;

        if ($indNivel === '' || $nivel !== '6') {
            return response()->json([
                'success' => false,
                'message' => 'Para exportar el Balance Personalizado (6 y 9) debe activar Nivel de Cuenta en 6 dígitos.',
            ], 422);
        }

        if ($anio === '' || $periodoInicioId === '' || $periodoFinId === '') {
            return response()->json(['success' => false, 'message' => 'Seleccione Año, Periodo Inicio y Periodo Fin.'], 422);
        }

        $pIni = ConPeriodo::where('COD_PERIODO', '=', $periodoInicioId)->first();
        $pFin = ConPeriodo::where('COD_PERIODO', '=', $periodoFinId)->first();
        if (!$pIni || !$pFin) {
            return response()->json(['success' => false, 'message' => 'Los periodos seleccionados no son válidos.'], 422);
        }

        try {
            $detail = $this->rc_generar_balance_general($anio, $empresaId, $pIni->COD_MES, $pFin->COD_MES, 'D', '6');

            // Mapa nro_cuenta -> cuenta_contable_referencia_id / pcge si existe en WEB.cuentacontables
            $cuentasMap = [];
            try {
                $cuentas = DB::table('WEB.cuentacontables')
                    ->where('empresa_id', '=', $empresaId)
                    ->where('anio', '=', $anio)
                    ->where('activo', '=', 1)
                    ->select('nro_cuenta', 'cuenta_contable_transferencia_debe', 'cuenta_contable_transferencia_haber')
                    ->get();
                foreach ($cuentas as $c) {
                    $cuentasMap[trim((string) $c->nro_cuenta)] = $c;
                }
            } catch (\Throwable $ignore) {
                $cuentasMap = [];
            }

            $resolverPcge = function (string $nroCuenta) use ($cuentasMap): string {
                if ($nroCuenta !== '' && $nroCuenta[0] === '9') {
                    return $nroCuenta;
                }
                $temp    = $nroCuenta;
                $visited = [$temp];
                $found9  = '';
                $last6   = '';

                for ($i = 0; $i < 5; $i++) {
                    if (!isset($cuentasMap[$temp])) {
                        break;
                    }
                    $c     = $cuentasMap[$temp];
                    $debe  = trim((string) ($c->cuenta_contable_transferencia_debe ?? ''));
                    $haber = trim((string) ($c->cuenta_contable_transferencia_haber ?? ''));

                    $next = '';
                    if ($debe !== '' && ($debe[0] === '6' || $debe[0] === '9')) {
                        $next = $debe;
                    } elseif ($haber !== '' && ($haber[0] === '6' || $haber[0] === '9')) {
                        $next = $haber;
                    }

                    if ($next !== '' && !in_array($next, $visited, true)) {
                        if ($next[0] === '9') {
                            $found9 = $next;
                            break;
                        }
                        $last6   = $next;
                        $temp    = $next;
                        $visited[] = $temp;
                    } else {
                        break;
                    }
                }

                if ($found9 !== '') {
                    return $found9;
                }
                if ($last6 !== '') {
                    return $last6;
                }
                return $nroCuenta;
            };

            $balanceRows = [];
            $resumenMap  = [];

            foreach ($detail as $d) {
                $cta = trim((string) ($d[0] ?? ''));
                if (strpos($cta, '6') !== 0 && strpos($cta, '9') !== 0) {
                    continue;
                }
                $pcge = $resolverPcge($cta);
                $natP = (float) ($d[10] ?? 0);
                $natG = (float) ($d[11] ?? 0);
                $funP = (float) ($d[12] ?? 0);

                $balanceRows[] = [
                    'nro_cuenta'    => $cta,
                    'nombre'        => trim((string) ($d[1] ?? '')),
                    'pcge'          => $pcge,
                    'si_deudor'     => (float) ($d[2] ?? 0),
                    'si_acreedor'   => (float) ($d[3] ?? 0),
                    'sumas_debe'    => (float) ($d[4] ?? 0),
                    'sumas_haber'   => (float) ($d[5] ?? 0),
                    'sf_deudor'     => (float) ($d[6] ?? 0),
                    'sf_acreedor'   => (float) ($d[7] ?? 0),
                    'bal_activo'    => (float) ($d[8] ?? 0),
                    'bal_pasivo'    => (float) ($d[9] ?? 0),
                    'nat_perdidas'  => $natP,
                    'nat_ganancias' => $natG,
                    'fun_perdidas'  => $funP,
                    'fun_ganancias' => (float) ($d[13] ?? 0),
                ];

                if (!isset($resumenMap[$pcge])) {
                    $resumenMap[$pcge] = ['pcge' => $pcge, 'nat_perdidas' => 0.0, 'nat_ganancias' => 0.0, 'fun_perdidas' => 0.0];
                }
                $resumenMap[$pcge]['nat_perdidas']  += $natP;
                $resumenMap[$pcge]['nat_ganancias'] += $natG;
                $resumenMap[$pcge]['fun_perdidas']  += $funP;
            }

            $resumenRows = [];
            $descuadrados = [];
            foreach ($resumenMap as $pcge => $r) {
                $dif = round(($r['nat_perdidas'] - $r['nat_ganancias']) - $r['fun_perdidas'], 4);
                $estado = abs($dif) > 0.0001 ? 'DESCUADRADO' : 'OK';
                if ($estado === 'DESCUADRADO') {
                    $descuadrados[$pcge] = true;
                }
                $resumenRows[] = [
                    'pcge'          => $pcge,
                    'nat_perdidas'  => $r['nat_perdidas'],
                    'nat_ganancias' => $r['nat_ganancias'],
                    'fun_perdidas'  => $r['fun_perdidas'],
                    'diferencia'    => $dif,
                    'estado'        => $estado,
                ];
            }

            foreach ($balanceRows as &$br) {
                $br['descuadrado'] = isset($descuadrados[$br['pcge']]);
                $br['es_footer']   = false;
            }
            unset($br);

            // Totales al final de la hoja Balance
            $tot = array_fill(0, 12, 0.0);
            foreach ($balanceRows as $br) {
                $tot[0]  += $br['si_deudor'];
                $tot[1]  += $br['si_acreedor'];
                $tot[2]  += $br['sumas_debe'];
                $tot[3]  += $br['sumas_haber'];
                $tot[4]  += $br['sf_deudor'];
                $tot[5]  += $br['sf_acreedor'];
                $tot[6]  += $br['bal_activo'];
                $tot[7]  += $br['bal_pasivo'];
                $tot[8]  += $br['nat_perdidas'];
                $tot[9]  += $br['nat_ganancias'];
                $tot[10] += $br['fun_perdidas'];
                $tot[11] += $br['fun_ganancias'];
            }
            $res = array_fill(0, 12, 0.0);
            $res[6]  = $tot[6] < $tot[7] ? ($tot[7] - $tot[6]) : 0.0;
            $res[7]  = $tot[7] < $tot[6] ? ($tot[6] - $tot[7]) : 0.0;
            $res[8]  = $tot[8] < $tot[9] ? ($tot[9] - $tot[8]) : 0.0;
            $res[9]  = $tot[9] < $tot[8] ? ($tot[8] - $tot[9]) : 0.0;
            $res[10] = $tot[10] < $tot[11] ? ($tot[11] - $tot[10]) : 0.0;
            $res[11] = $tot[11] < $tot[10] ? ($tot[10] - $tot[11]) : 0.0;

            $totales = [];
            for ($i = 0; $i < 12; $i++) {
                $totales[$i] = $tot[$i] + $res[$i];
            }

            $makeFooter = function (string $label, array $v) {
                return [
                    'nro_cuenta'    => $label,
                    'nombre'        => '',
                    'pcge'          => '',
                    'si_deudor'     => $v[0],
                    'si_acreedor'   => $v[1],
                    'sumas_debe'    => $v[2],
                    'sumas_haber'   => $v[3],
                    'sf_deudor'     => $v[4],
                    'sf_acreedor'   => $v[5],
                    'bal_activo'    => $v[6],
                    'bal_pasivo'    => $v[7],
                    'nat_perdidas'  => $v[8],
                    'nat_ganancias' => $v[9],
                    'fun_perdidas'  => $v[10],
                    'fun_ganancias' => $v[11],
                    'descuadrado'   => false,
                    'es_footer'     => true,
                ];
            };

            $balanceRows[] = $makeFooter('TOTAL', $tot);
            $balanceRows[] = $makeFooter('RESULTADO DEL EJERCICIO O PERIODO', $res);
            $balanceRows[] = $makeFooter('TOTALES', $totales);

            return response()->json([
                'success' => true,
                'balance' => $balanceRows,
                'resumen' => $resumenRows,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error exportando Balance Personalizado', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al generar el Balance Personalizado (6 y 9).');
        }
    }
}
