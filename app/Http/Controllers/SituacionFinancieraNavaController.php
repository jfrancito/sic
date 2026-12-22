<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\SituacionFinancieraNavaTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para la opción Estado de Situación Financiera Nava (reporte-sf-nava).
 */
class SituacionFinancieraNavaController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use SituacionFinancieraNavaTraits;

    /**
     * Vista principal del Estado de Situación Financiera Nava.
     */
    public function actionGestionSituacionFinanciera($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Estado de situación financiera Nava');

        $empresaId    = Session::get('empresa')->COD_EMPR;
        $anio         = date('Y');
        $arrayAnioPc  = $this->sfn_array_anio_cuentas_contable($empresaId);
        $comboAnioPc  = $this->gn_combo_array('SELECCIONE OPCION', '', $arrayAnioPc);
        $comboPeriodo = $this->sfn_combo_periodo_xanio_xempresa($anio, $empresaId);
        $comboReporte = [
            ''            => 'SELECCIONE OPCION',
            'DETALLADO'   => 'DETALLADO',
            'CONSOLIDADO' => 'CONSOLIDADO',
        ];

        return view('pages.situacion_financiera_nava.lista', [
            'idopcion'      => $idopcion,
            'combo_anio_pc' => $comboAnioPc,
            'combo_periodo' => $comboPeriodo,
            'combo_reporte' => $comboReporte,
            'anio'          => $anio,
            'sel_periodo'   => '',
        ]);
    }

    /**
     * Busca y cruza el Estado de Situación Financiera con el archivo Excel subido.
     * Retorna JSON para las pestañas Reporte y Datos Excel (Tabulator).
     */
    public function actionAjaxBuscarSituacionFinanciera(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'anio'              => 'required|string',
            'periodo_inicio_id' => 'required|string',
            'periodo_fin_id'    => 'required|string',
            'reporte'           => 'required|string',
            'file_excel'        => 'required|file',
        ], [
            'anio.required'              => 'Seleccione un año.',
            'periodo_inicio_id.required' => 'Seleccione un periodo inicio.',
            'periodo_fin_id.required'    => 'Seleccione un periodo fin.',
            'file_excel.required'        => 'Debe importar un archivo Excel antes de buscar.',
        ]);

        $empresaId       = Session::get('empresa')->COD_EMPR;
        $anio            = (string) $request->input('anio');
        $periodoInicioId = (string) $request->input('periodo_inicio_id');
        $periodoFinId    = (string) $request->input('periodo_fin_id');
        $reporte         = (string) $request->input('reporte', 'DETALLADO');

        try {
            $file      = $request->file('file_excel');
            $excelInfo = $this->sfn_leer_excel_nava($file->getRealPath(), (string) $file->getClientOriginalExtension());
            $dataExcel = $excelInfo['map'];
            $fullExcel = $excelInfo['full'];

            $rango         = $this->sfn_obtener_periodos_rango($empresaId, $anio, $periodoInicioId, $periodoFinId);
            $listaPeriodos = $rango['periodos'];
            $cadena        = $rango['cadena'];

            if ($listaPeriodos->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron periodos válidos para el rango seleccionado.',
                ], 422);
            }

            $indicador = ($reporte === 'DETALLADO') ? 'D' : '';
            $listaSp   = $this->sfn_generar_estado_situacion_financiera($empresaId, $cadena, $indicador);
            $filas     = $this->sfn_formatear_filas_reporte($listaSp, $listaPeriodos, $dataExcel, $reporte);

            $periodosMeta = [];
            foreach ($listaPeriodos as $p) {
                $periodosMeta[] = [
                    'cod'   => $p->COD_PERIODO,
                    'label' => trim((string) $p->TXT_NOMBRE) . ' / ' . trim((string) $p->COD_ANIO),
                ];
            }

            return response()->json([
                'success'     => true,
                'periodos'    => $periodosMeta,
                'reporte'     => $filas,
                'datos_excel' => $fullExcel,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al buscar Situación Financiera Nava', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al generar el Estado de Situación Financiera Nava.');
        }
    }

    /**
     * Genera los datos completos para el Excel multi-hoja (.xlsx real vía ExcelJS):
     * SF, Anexo SF y (si CONSOLIDADO) EGyP Fun, Anexo EGyP Fun, EGyP Nat, Anexo EGyP Nat.
     */
    public function actionSituacionFinancieraExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'anio'              => 'required|string',
            'periodo_inicio_id' => 'required|string',
            'periodo_fin_id'    => 'required|string',
            'reporte'           => 'required|string',
            'file_excel'        => 'required|file',
        ]);

        $empresaObj      = Session::get('empresa');
        $empresaId       = $empresaObj->COD_EMPR;
        $textoEmpresa    = (string) ($empresaObj->NOM_EMPR ?? '');
        $anio            = (string) $request->input('anio');
        $periodoInicioId = (string) $request->input('periodo_inicio_id');
        $periodoFinId    = (string) $request->input('periodo_fin_id');
        $reporte         = (string) $request->input('reporte', 'DETALLADO');

        try {
            $file      = $request->file('file_excel');
            $excelInfo = $this->sfn_leer_excel_nava($file->getRealPath(), (string) $file->getClientOriginalExtension());
            $dataExcel = $excelInfo['map'];

            $rango         = $this->sfn_obtener_periodos_rango($empresaId, $anio, $periodoInicioId, $periodoFinId);
            $listaPeriodos = $rango['periodos'];
            $cadena        = $rango['cadena'];

            if ($listaPeriodos->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron periodos válidos para exportar.',
                ], 422);
            }

            $pPrimero = $listaPeriodos->first();
            $pUltimo  = $listaPeriodos->last();
            $subtitulo = 'Del ' . Carbon::parse($pPrimero->FEC_INICIO)->format('d/m/Y')
                . ' Al ' . Carbon::parse($pUltimo->FEC_FIN)->format('d/m/Y');

            $periodosMeta = [];
            foreach ($listaPeriodos as $p) {
                $periodosMeta[] = [
                    'cod'   => $p->COD_PERIODO,
                    'label' => trim((string) $p->TXT_NOMBRE) . ' / ' . trim((string) $p->COD_ANIO),
                ];
            }

            $listaSf      = $this->sfn_generar_estado_situacion_financiera($empresaId, $cadena, '');
            $listaSfDet   = $this->sfn_generar_estado_situacion_financiera($empresaId, $cadena, 'D');

            $hojas = [
                [
                    'nombre' => 'SF',
                    'titulo' => 'ESTADO DE SITUACIÓN FINANCIERA NAVA',
                    'rows'   => $this->sfn_formatear_filas_reporte($listaSf, $listaPeriodos, $dataExcel, 'CONSOLIDADO'),
                ],
                [
                    'nombre' => 'Anexo SF',
                    'titulo' => 'ANEXO ESTADO DE SITUACIÓN FINANCIERA NAVA',
                    'rows'   => $this->sfn_formatear_filas_reporte($listaSfDet, $listaPeriodos, $dataExcel, 'DETALLADO'),
                ],
            ];

            if ($reporte === 'CONSOLIDADO') {
                $listaEstado         = $this->sfn_generar_estado_resultado($empresaId, $cadena, 'F', '');
                $listaEstadoDetalle  = $this->sfn_generar_estado_resultado($empresaId, $cadena, 'F', 'D');
                $listaEstador        = $this->sfn_generar_estado_resultado($empresaId, $cadena, 'N', '');
                $listaEstadoDetaller = $this->sfn_generar_estado_resultado($empresaId, $cadena, 'N', 'D');

                $hojas[] = [
                    'nombre' => 'EGyP Fun',
                    'titulo' => 'ESTADO DE RESULTADOS POR FUNCIÓN',
                    'rows'   => $this->sfn_formatear_filas_reporte($listaEstado, $listaPeriodos, [], 'CONSOLIDADO'),
                ];
                $hojas[] = [
                    'nombre' => 'Anexo EGyP Fun',
                    'titulo' => 'ANEXO ESTADO DE RESULTADOS POR FUNCIÓN',
                    'rows'   => $this->sfn_formatear_filas_reporte($listaEstadoDetalle, $listaPeriodos, [], 'DETALLADO'),
                ];
                $hojas[] = [
                    'nombre' => 'EGyP Nat',
                    'titulo' => 'ESTADO DE RESULTADOS POR NATURALEZA',
                    'rows'   => $this->sfn_formatear_filas_reporte($listaEstador, $listaPeriodos, [], 'CONSOLIDADO'),
                ];
                $hojas[] = [
                    'nombre' => 'Anexo EGyP Nat',
                    'titulo' => 'ANEXO ESTADO DE RESULTADOS POR NATURALEZA',
                    'rows'   => $this->sfn_formatear_filas_reporte($listaEstadoDetaller, $listaPeriodos, [], 'DETALLADO'),
                ];
            }

            return response()->json([
                'success'        => true,
                'empresa'        => $textoEmpresa,
                'subtitulo'      => $subtitulo,
                'periodos'       => $periodosMeta,
                'hojas'          => $hojas,
                'nombre_archivo' => 'SITUACION_FINANCIERA_NAVA_' . date('Ymd_His'),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al exportar Excel Situación Financiera Nava', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al exportar el Estado de Situación Financiera Nava.');
        }
    }
}
