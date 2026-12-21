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

class ResultadoFuncionController extends Controller
{
    use UserTraits, GeneralesTraits, ReporteContableTraits;

    public function actionGestionResultadoFuncion($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Estado de Resultados por Función');

        $empresaId    = Session::get('empresa')->COD_EMPR;
        $anio         = (int) date('Y');
        $arrayAnioPc  = $this->rc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc  = $this->gn_combo_array('SELECCIONE OPCION', '', $arrayAnioPc);
        $comboPeriodo = $this->rc_combo_periodo_xanio_xempresa($anio, $empresaId);

        return View::make('pages.resultado_funcion.lista', [
            'idopcion'      => $idopcion,
            'combo_anio_pc' => $comboAnioPc,
            'combo_periodo' => $comboPeriodo,
            'anio'          => $anio,
        ]);
    }

    public function actionAjaxBuscarResultadoFuncion(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $anio            = trim((string) $request->input('anio', ''));
        $periodoInicioId = trim((string) $request->input('periodo_inicio_id', ''));
        $periodoFinId    = trim((string) $request->input('periodo_fin_id', ''));
        $empresaId       = Session::get('empresa')->COD_EMPR;

        if ($anio === '' || $periodoInicioId === '' || $periodoFinId === '') {
            return response()->json(['success' => false, 'message' => 'Seleccione Año, Periodo Inicio y Periodo Fin.'], 422);
        }

        $rango = $this->rc_obtener_rango_periodos($anio, $empresaId, $periodoInicioId, $periodoFinId);
        if (empty($rango['codigos'])) {
            return response()->json(['success' => false, 'message' => 'No se encontraron periodos en el rango seleccionado.'], 422);
        }

        try {
            $raw = $this->rc_generar_estado_resultado($empresaId, $rango['cadena_comillas'], 'F', '');

            $periodosMeta = [];
            foreach ($rango['periodos'] as $p) {
                $periodosMeta[] = [
                    'cod'   => $p->COD_PERIODO,
                    'label' => trim((string) $p->TXT_NOMBRE) . ' / ' . $p->COD_ANIO,
                ];
            }

            $ventas = 0.0;
            $rows   = [];

            foreach ($raw as $item) {
                $indCab = trim((string) ($item['IND_CAB'] ?? ''));
                if (!in_array($indCab, ['B', 'G', 'H'], true)) {
                    continue;
                }
                $titulo = trim((string) ($item['TITULO'] ?? ''));
                $row = [
                    'IND_CAB' => $indCab,
                    'TITULO'  => $titulo,
                ];

                $acumulado = 0.0;
                foreach ($rango['periodos'] as $p) {
                    $cod = $p->COD_PERIODO;
                    $val = (float) ($item[$cod] ?? 0);
                    $row[$cod] = $val;
                    if ($titulo === 'VENTAS') {
                        $ventas += $val;
                    } else {
                        $acumulado += $val;
                    }
                }

                if ($titulo === 'VENTAS') {
                    $acumulado  = $ventas;
                    $acumuladop = 1.0;
                } else {
                    $acumuladop = ($ventas != 0.0) ? (($acumulado * 100.0) / $ventas) / 100.0 : 0.0;
                }

                $row['ACUMULADO_IMPORTE']    = $acumulado;
                $row['ACUMULADO_PORCENTAJE'] = $acumuladop;
                $rows[] = $row;
            }

            return response()->json([
                'success'  => true,
                'periodos' => $periodosMeta,
                'data'     => $rows,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error buscando Resultado por Función', [
                'empresa_id' => $empresaId,
                'anio'       => $anio,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al consultar el Estado de Resultados por Función.');
        }
    }

    public function actionAjaxGenerarEstadoResultados(Request $request)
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
                "EXEC WEB.CREAR_ESTADO_DE_RESULTADOS_V2
                    @CADENA_PERIODO = ?,
                    @COD_EMPRESA = ?,
                    @CLASE_REPORTE = 'ALL',
                    @TIPO_REPORTE = 'ALL',
                    @COD_ANIO = ?",
                [$rango['cadena_simple'], $empresaId, (int) $anio]
            );

            return response()->json([
                'success' => true,
                'message' => 'Estado de Resultados generado correctamente.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error generando Estado de Resultados', [
                'empresa_id' => $empresaId,
                'anio'       => $anio,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al generar el Estado de Resultados.');
        }
    }

    public function actionAjaxExportarResultadoFuncionExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $anio            = trim((string) $request->input('anio', ''));
        $periodoInicioId = trim((string) $request->input('periodo_inicio_id', ''));
        $periodoFinId    = trim((string) $request->input('periodo_fin_id', ''));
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
                $periodosMeta[] = [
                    'cod'   => $p->COD_PERIODO,
                    'label' => $mesTitle,
                    'short' => mb_substr($mesTitle, 0, 3, 'UTF-8') . '-' . substr((string) $p->COD_ANIO, 2, 2),
                ];
            }

            $tsIni = strtotime((string) ($rango['p_ini']->FEC_INICIO ?? date('Y-m-d')));
            $tsFin = strtotime((string) ($rango['p_fin']->FEC_FIN ?? date('Y-m-d')));
            $textoAl = 'Del ' . date('d', $tsIni) . ' de ' . ($mesesEs[(int) date('n', $tsIni)] ?? '') . ' del ' . date('Y', $tsIni)
                . ' Al ' . date('d', $tsFin) . ' de ' . ($mesesEs[(int) date('n', $tsFin)] ?? '') . ' del ' . date('Y', $tsFin);

            return response()->json([
                'success'         => true,
                'filename'        => 'ESTADO_RESULTADOS_FUNCION(' . $nomEmpr . ')(' . $textoAl . ')',
                'empresa'         => $nomEmpr,
                'subtitulo'       => $textoAl,
                'acumulado_label' => 'Acumulado ' . ($mesesEs[(int) date('n', $tsFin)] ?? '') . ' ' . date('Y', $tsFin),
                'periodos'        => $periodosMeta,
                'egyp'            => $this->rc_generar_estado_resultado($empresaId, $rango['cadena_comillas'], 'F', ''),
                'anexo'           => $this->rc_generar_estado_resultado($empresaId, $rango['cadena_comillas'], 'F', 'D'),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error exportando Resultado por Función Excel', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al exportar el Estado de Resultados por Función.');
        }
    }
}
