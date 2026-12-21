<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ReporteContableTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class SituacionFinancieraController extends Controller
{
    use UserTraits, GeneralesTraits, ReporteContableTraits;

    public function actionGestionSituacionFinanciera($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Estado de Situación Financiera');

        $empresaId    = Session::get('empresa')->COD_EMPR;
        $anio         = (int) date('Y');
        $arrayAnioPc  = $this->rc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc  = $this->gn_combo_array('SELECCIONE OPCION', '', $arrayAnioPc);
        $comboPeriodo = $this->rc_combo_periodo_xanio_xempresa($anio, $empresaId);
        $comboReporte = ['' => 'SELECCIONE OPCION', 'DETALLADO' => 'DETALLADO', 'CONSOLIDADO' => 'CONSOLIDADO'];

        return View::make('pages.situacion_financiera.lista', [
            'idopcion'      => $idopcion,
            'combo_anio_pc' => $comboAnioPc,
            'combo_periodo' => $comboPeriodo,
            'combo_reporte' => $comboReporte,
            'anio'          => $anio,
        ]);
    }

    public function actionAjaxBuscarSituacionFinanciera(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $anio            = trim((string) $request->input('anio', ''));
        $periodoInicioId = trim((string) $request->input('periodo_inicio_id', ''));
        $periodoFinId    = trim((string) $request->input('periodo_fin_id', ''));
        $reporte         = trim((string) $request->input('reporte', 'DETALLADO')) ?: 'DETALLADO';
        $empresaId       = Session::get('empresa')->COD_EMPR;

        if ($anio === '' || $periodoInicioId === '' || $periodoFinId === '') {
            return response()->json(['success' => false, 'message' => 'Seleccione Año, Periodo Inicio y Periodo Fin.'], 422);
        }

        $rango = $this->rc_obtener_rango_periodos($anio, $empresaId, $periodoInicioId, $periodoFinId);
        if (empty($rango['codigos'])) {
            return response()->json(['success' => false, 'message' => 'No se encontraron periodos en el rango seleccionado.'], 422);
        }

        try {
            $indicador = ($reporte === 'DETALLADO') ? 'D' : '';
            $raw = $this->rc_generar_estado_situacion_financiera($empresaId, $rango['cadena_comillas'], $indicador);

            $periodosMeta = [];
            foreach ($rango['periodos'] as $p) {
                $periodosMeta[] = [
                    'cod'   => $p->COD_PERIODO,
                    'label' => trim((string) $p->TXT_NOMBRE) . ' / ' . $p->COD_ANIO,
                ];
            }

            $validInd = ($reporte === 'DETALLADO') ? ['D', 'E', 'F', 'G', 'H'] : ['D', 'F', 'G', 'H'];
            $rows = [];
            foreach ($raw as $item) {
                $indCab = trim((string) ($item['IND_CAB'] ?? ''));
                if (!in_array($indCab, ['B', 'C', 'D', 'E', 'F', 'G', 'H'], true)) {
                    continue;
                }
                if ($reporte !== 'DETALLADO' && $indCab === 'E') {
                    continue;
                }

                $row = [
                    'IND_CAB' => $indCab,
                    'TITULO'  => trim((string) ($item['TITULO'] ?? '')),
                ];

                $totalRow = 0.0;
                $esNumerico = in_array($indCab, $validInd, true);
                foreach ($rango['periodos'] as $p) {
                    $cod = $p->COD_PERIODO;
                    if ($esNumerico) {
                        $val = (float) ($item[$cod] ?? 0);
                        $row[$cod] = $val;
                        $totalRow += $val;
                    } else {
                        $row[$cod] = null;
                    }
                }
                $row['TOTAL'] = $esNumerico ? $totalRow : null;
                $rows[] = $row;
            }

            return response()->json([
                'success'  => true,
                'periodos' => $periodosMeta,
                'reporte'  => $reporte,
                'data'     => $rows,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error buscando Situación Financiera', [
                'empresa_id' => $empresaId,
                'anio'       => $anio,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al consultar el Estado de Situación Financiera.');
        }
    }

    public function actionAjaxGenerarSituacionFinanciera(Request $request)
    {
        set_time_limit(0);

        $anio            = trim((string) $request->input('anio', ''));
        $periodoInicioId = trim((string) $request->input('periodo_inicio_id', ''));
        $periodoFinId    = trim((string) $request->input('periodo_fin_id', ''));
        $empresaId       = Session::get('empresa')->COD_EMPR;

        if ($anio === '' || $periodoInicioId === '' || $periodoFinId === '') {
            return response()->json(['success' => false, 'message' => 'Por favor seleccione el Año, Periodo Inicio y Periodo Fin.'], 422);
        }

        $rango = $this->rc_obtener_rango_periodos($anio, $empresaId, $periodoInicioId, $periodoFinId);
        if (empty($rango['codigos'])) {
            return response()->json(['success' => false, 'message' => 'No se encontraron periodos en el rango seleccionado.'], 422);
        }

        try {
            DB::statement(
                'EXEC WEB.CREAR_ESTADO_FINANCIERO_AUXILIAR_V2
                    @CADENA_PERIODO = ?,
                    @COD_EMPRESA = ?,
                    @COD_ANIO = ?',
                [$rango['cadena_simple'], $empresaId, (int) $anio]
            );

            return response()->json([
                'success' => true,
                'message' => 'Estado de Situación Financiera generado correctamente.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error generando Situación Financiera', [
                'empresa_id' => $empresaId,
                'anio'       => $anio,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al generar el Estado de Situación Financiera.');
        }
    }

    public function actionAjaxExportarSituacionFinancieraExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $anio            = trim((string) $request->input('anio', ''));
        $periodoInicioId = trim((string) $request->input('periodo_inicio_id', ''));
        $periodoFinId    = trim((string) $request->input('periodo_fin_id', ''));
        $reporte         = trim((string) $request->input('reporte', 'DETALLADO')) ?: 'DETALLADO';
        $empresa         = Session::get('empresa');
        $empresaId       = $empresa->COD_EMPR;
        $nomEmpr         = trim((string) ($empresa->NOM_EMPR ?? 'EMPRESA'));

        if ($anio === '' || $periodoInicioId === '' || $periodoFinId === '') {
            return response()->json(['success' => false, 'message' => 'Seleccione Año, Periodo Inicio y Periodo Fin.'], 422);
        }

        $rango = $this->rc_obtener_rango_periodos($anio, $empresaId, $periodoInicioId, $periodoFinId);
        if (empty($rango['codigos'])) {
            return response()->json(['success' => false, 'message' => 'No se encontraron periodos en el rango seleccionado.'], 422);
        }

        try {
            $mesesEs = [
                1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
            ];

            $periodosMeta = [];
            foreach ($rango['periodos'] as $p) {
                $nomMes = trim((string) $p->TXT_NOMBRE);
                $posPar = strpos($nomMes, ')');
                $soloMes = ($posPar !== false) ? trim(substr($nomMes, $posPar + 1)) : $nomMes;
                $mesTitle = mb_convert_case($soloMes, MB_CASE_TITLE, 'UTF-8');
                $mesCorto = mb_substr($mesTitle, 0, 3, 'UTF-8') . '-' . substr((string) $p->COD_ANIO, 2, 2);

                $periodosMeta[] = [
                    'cod'   => $p->COD_PERIODO,
                    'label' => $mesTitle,
                    'short' => $mesCorto,
                ];
            }

            $lista = $this->rc_generar_estado_situacion_financiera($empresaId, $rango['cadena_comillas'], '');

            $makeBlank = function () use ($rango) {
                $aux = ['INDICADOR' => '0.0000000000000000', 'IND_CAB' => '', 'TITULO' => ''];
                foreach ($rango['periodos'] as $p) {
                    $aux[$p->COD_PERIODO] = 0;
                }
                return $aux;
            };

            $listacuentacontablefinal = [];
            $activosaux = [];
            $pasivosaux = [];
            $currentD   = null;

            foreach ($lista as $index => $cuentacontable) {
                if ($index > 0 && ($lista[$index - 1]['IND_CAB'] ?? '') === 'E' && in_array($cuentacontable['IND_CAB'] ?? '', ['D', 'F', 'G', 'H'], true)) {
                    if ($currentD) {
                        $ultimoD = $currentD;
                        $ultimoD['TITULO']  = '';
                        $ultimoD['IND_CAB'] = 'F';
                        $listacuentacontablefinal[] = $ultimoD;
                        $blank = $makeBlank();
                        $blank['IND_CAB'] = 'D';
                        $listacuentacontablefinal[] = $blank;
                    }
                }

                if (($cuentacontable['IND_CAB'] ?? '') === 'D') {
                    $currentD = $cuentacontable;
                }

                if (in_array($cuentacontable['IND_CAB'] ?? '', ['F', 'G', 'H'], true)) {
                    $blank = $makeBlank();
                    $blank['IND_CAB'] = 'D';
                    $listacuentacontablefinal[] = $blank;
                }

                $listacuentacontablefinal[] = $cuentacontable;

                if (in_array($cuentacontable['IND_CAB'] ?? '', ['F', 'G', 'H'], true)) {
                    $blank = $makeBlank();
                    $blank['IND_CAB'] = 'D';
                    $listacuentacontablefinal[] = $blank;
                }

                $cons = $cuentacontable;
                $indVal = (float) ($cons['INDICADOR'] ?? 0);
                if ($indVal == 3.10591 && ($cons['IND_CAB'] ?? '') === 'D') {
                    $cons['IND_CAB'] = 'E';
                } elseif ($indVal > 3.10591 && strpos((string) ($cons['INDICADOR'] ?? ''), '3.1059') === 0 && ($cons['IND_CAB'] ?? '') === 'E') {
                    $cons['IND_CAB'] = 'D';
                }

                if (in_array($cons['IND_CAB'] ?? '', ['B', 'C', 'D', 'F', 'G', 'H'], true)) {
                    if ($indVal >= 1.0 && $indVal < 2.0) {
                        $activosaux[] = $cons;
                    } else {
                        $pasivosaux[] = $cons;
                    }
                }
            }

            $activos = [];
            $pasivos = [];
            if (count($activosaux) > count($pasivosaux)) {
                $activos = $activosaux;
                $diff = count($activosaux) - count($pasivosaux);
                foreach ($pasivosaux as $pa) {
                    if ((float) ($pa['INDICADOR'] ?? 0) >= 3.0 && ($pa['IND_CAB'] ?? '') === 'B') {
                        for ($i = 0; $i < $diff; $i++) {
                            $pasivos[] = $makeBlank();
                        }
                    }
                    $pasivos[] = $pa;
                }
            } else {
                $pasivos = $pasivosaux;
                $diff = count($pasivosaux) - count($activosaux);
                foreach ($activosaux as $ac) {
                    if ((float) ($ac['INDICADOR'] ?? 0) >= 1.2 && ($ac['IND_CAB'] ?? '') === 'C') {
                        for ($i = 0; $i < $diff; $i++) {
                            $activos[] = $makeBlank();
                        }
                    }
                    $activos[] = $ac;
                }
            }

            $tsIni = strtotime((string) ($rango['p_ini']->FEC_INICIO ?? date('Y-m-d')));
            $tsFin = strtotime((string) ($rango['p_fin']->FEC_FIN ?? date('Y-m-d')));
            $textoAl = 'Del ' . date('d', $tsIni) . ' de ' . ($mesesEs[(int) date('n', $tsIni)] ?? date('F', $tsIni)) . ' del ' . date('Y', $tsIni)
                . ' Al ' . date('d', $tsFin) . ' de ' . ($mesesEs[(int) date('n', $tsFin)] ?? date('F', $tsFin)) . ' del ' . date('Y', $tsFin);

            $filename = 'SITUACION_FINANCIERA(' . $nomEmpr . ')(' . $textoAl . ')';

            $egyp = null;
            if ($reporte === 'CONSOLIDADO') {
                $egyp = [
                    'fun'      => $this->rc_generar_estado_resultado($empresaId, $rango['cadena_comillas'], 'F', ''),
                    'fun_det'  => $this->rc_generar_estado_resultado($empresaId, $rango['cadena_comillas'], 'F', 'D'),
                    'nat'      => $this->rc_generar_estado_resultado($empresaId, $rango['cadena_comillas'], 'N', ''),
                    'nat_det'  => $this->rc_generar_estado_resultado($empresaId, $rango['cadena_comillas'], 'N', 'D'),
                    'acumulado_label' => 'Acumulado ' . ($mesesEs[(int) date('n', $tsFin)] ?? '') . ' ' . date('Y', $tsFin),
                ];
            }

            return response()->json([
                'success'   => true,
                'filename'  => $filename,
                'empresa'   => $nomEmpr,
                'subtitulo' => $textoAl,
                'reporte'   => $reporte,
                'periodos'  => $periodosMeta,
                'activos'   => $activos,
                'pasivos'   => $pasivos,
                'anexo_sf'  => $listacuentacontablefinal,
                'egyp'      => $egyp,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error exportando Situación Financiera Excel', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al preparar el Excel de Situación Financiera.');
        }
    }
}
