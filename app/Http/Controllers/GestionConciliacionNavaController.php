<?php

namespace App\Http\Controllers;

use App\Models\ConPeriodo;
use App\Traits\GeneralesTraits;
use App\Traits\GestionConciliacionNavaTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para la opción Conciliación Nava - PLE (gestion-de-le-nava / gestion-conciliacion-nava).
 */
class GestionConciliacionNavaController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use GestionConciliacionNavaTraits;

    /**
     * Vista principal de Conciliación Nava - PLE.
     */
    public function actionGestionOgg($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Conciliación Nava - PLE');

        $empresaId       = Session::get('empresa')->COD_EMPR;
        $anio            = date('Y');
        $arrayAnioPc     = $this->gcn_array_anio_cuentas_contable($empresaId);
        $comboAnioPc     = $this->gn_combo_array('SELECCIONE OPCION', '', $arrayAnioPc);
        $comboPeriodo    = $this->gcn_combo_periodo_xanio_xempresa($anio, $empresaId);
        $comboLibro      = ['' => 'SELECCIONE OPCION', 'LD' => 'LIBRO DIARIO'];
        $selTipoAsiento  = 'LD';
        $selPeriodo      = '';

        return view('pages.gestion_conciliacion_nava.lista', [
            'idopcion'           => $idopcion,
            'combo_anio_pc'      => $comboAnioPc,
            'combo_periodo'      => $comboPeriodo,
            'combo_tipo_asiento' => $comboLibro,
            'anio'               => isset($arrayAnioPc[$anio]) ? $anio : '',
            'sel_tipo_asiento'   => $selTipoAsiento,
            'sel_periodo'        => $selPeriodo,
        ]);
    }

    /**
     * Verifica si ya existe carga previa de Nava para la empresa/año/periodo/libro.
     */
    public function actionAjaxVerificarCargaExistente(Request $request)
    {
        $anio          = trim((string) $request->input('anio', ''));
        $periodoId     = trim((string) $request->input('periodo_id', ''));
        $tipoAsientoId = trim((string) $request->input('tipo_asiento_id', ''));
        $empresaId     = Session::get('empresa')->COD_EMPR;

        if ($anio === '' || $periodoId === '' || $tipoAsientoId === '') {
            return response()->json([
                'success' => true,
                'existe'  => false,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }

        try {
            $registro = DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')
                ->where('COD_EMPRESA', $empresaId)
                ->where('ANIO', $anio)
                ->where('PERIODO_ID', $periodoId)
                ->where('TIPO_ASIENTO_ID', $tipoAsientoId)
                ->select('FECHA_CREA', 'USUARIO_CREA', DB::raw('count(*) as total'))
                ->groupBy('FECHA_CREA', 'USUARIO_CREA')
                ->first();

            if ($registro) {
                $fechaFormateada = $registro->FECHA_CREA
                    ? date('d/m/Y H:i', strtotime((string) $registro->FECHA_CREA))
                    : '';

                return response()->json([
                    'success' => true,
                    'existe'  => true,
                    'mensaje' => 'Carga el ' . $fechaFormateada,
                    'total'   => (int) $registro->total,
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            $totalEmpresa = DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')
                ->where('COD_EMPRESA', $empresaId)
                ->count();

            return response()->json([
                'success'       => true,
                'existe'        => false,
                'total_empresa' => (int) $totalEmpresa,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al verificar carga existente Nava', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al verificar carga existente.');
        }
    }

    /**
     * Importa el archivo Excel (.xlsx / .csv) de Nava en WEB.CONCILIACION_NAVA.
     */
    public function actionAjaxImportarExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'anadir');
            if ($validarurl !== 'true') {
                return response()->json([
                    'success' => false,
                    'message' => 'No tiene permisos para importar archivos en esta opción.',
                ], 403);
            }
        }

        $request->validate([
            'anio'            => 'required|string',
            'periodo_id'      => 'required|string',
            'tipo_asiento_id' => 'required|string',
            'excel_nava'      => 'required|file',
        ], [
            'anio.required'            => 'Seleccione un año.',
            'periodo_id.required'      => 'Seleccione un periodo.',
            'tipo_asiento_id.required' => 'Seleccione un libro contable.',
            'excel_nava.required'      => 'Seleccione el archivo Excel de Nava.',
        ]);

        $empresaObj    = Session::get('empresa');
        $empresaId     = $empresaObj->COD_EMPR;
        $txtEmpresa    = $empresaObj->NOM_EMPR ?? '';
        $usuarioObj    = Session::get('usuario');
        $usuarioId     = (string) ($usuarioObj->id ?? '');
        $usuarioNombre = (string) ($usuarioObj->nombre ?? $usuarioObj->name ?? $usuarioId);

        $anio          = (string) $request->input('anio');
        $periodoId     = (string) $request->input('periodo_id');
        $tipoAsientoId = (string) $request->input('tipo_asiento_id');

        $periodoObj = ConPeriodo::where('COD_PERIODO', $periodoId)
            ->where('COD_EMPR', $empresaId)
            ->first();

        if (!$periodoObj) {
            return response()->json([
                'success' => false,
                'message' => 'El periodo seleccionado no corresponde a la empresa activa.',
            ], 422);
        }

        $txtPeriodo = (string) $periodoObj->TXT_NOMBRE;

        $mapaLibros = [
            'LC' => 'REGISTRO DE COMPRAS',
            'LV' => 'REGISTRO DE VENTAS',
            'LD' => 'LIBRO DIARIO',
            'LM' => 'LIBRO MAYOR',
            'PC' => 'PLAN CONTABLE',
        ];
        $tipoAsientoTxt = $mapaLibros[$tipoAsientoId] ?? $tipoAsientoId;

        try {
            $this->gcn_asegurar_tabla_conciliacion();

            $archivo   = $request->file('excel_nava');
            $path      = $archivo->getRealPath();
            $extension = (string) $archivo->getClientOriginalExtension();
            $rows      = $this->gcn_leer_archivo_excel($path, $extension);

            DB::beginTransaction();

            DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')
                ->where('COD_EMPRESA', $empresaId)
                ->where('ANIO', $anio)
                ->where('PERIODO_ID', $periodoId)
                ->where('TIPO_ASIENTO_ID', $tipoAsientoId)
                ->delete();

            $prefijo     = '1CIX';
            $idBaseFull  = $this->gn_crear_id_maestra('WEB.CONCILIACION_NAVA', 'ID', $prefijo);
            $correlativo = (int) substr($idBaseFull, strlen($prefijo));
            $fechaCrea   = Carbon::now()->format('Ymd H:i:s');

            $batchData   = [];
            $totalFilas  = 0;
            $headerFound = false;

            foreach ($rows as $rowData) {
                if (!$headerFound) {
                    if (isset($rowData[0]) && strtoupper(trim((string) $rowData[0])) === 'COMPRO') {
                        $headerFound = true;
                    }
                    continue;
                }

                if (!isset($rowData[0]) || trim((string) $rowData[0]) === '') {
                    continue;
                }

                $fecha  = $this->gcn_formatear_fecha_excel($rowData[1] ?? '');
                $fechao = $this->gcn_formatear_fecha_excel($rowData[25] ?? '');

                $currentId = $prefijo . str_pad((string) $correlativo, 8, '0', STR_PAD_LEFT);
                $correlativo++;

                $batchData[] = [
                    'ID'               => $currentId,
                    'COD_EMPRESA'      => $empresaId,
                    'ANIO'             => (int) $anio,
                    'PERIODO_ID'       => $periodoId,
                    'TIPO_ASIENTO_ID'  => $tipoAsientoId,
                    'COMPRO'           => (string) ($rowData[0] ?? ''),
                    'FECHA'            => $fecha,
                    'GLOSA'            => (string) ($rowData[2] ?? ''),
                    'CODDOC'           => (string) ($rowData[3] ?? ''),
                    'NRODOC'           => (string) ($rowData[4] ?? ''),
                    'CODREF'           => (string) ($rowData[5] ?? ''),
                    'NROREF'           => (string) ($rowData[6] ?? ''),
                    'CUENTA'           => (string) ($rowData[7] ?? ''),
                    'DESCRI'           => (string) ($rowData[8] ?? ''),
                    'ORIGEN'           => (string) ($rowData[9] ?? ''),
                    'NOMORI'           => (string) ($rowData[10] ?? ''),
                    'MES_AS'           => (string) ($rowData[11] ?? ''),
                    'CCOSTO'           => (string) ($rowData[12] ?? ''),
                    'CODSCC'           => (string) ($rowData[13] ?? ''),
                    'CODPOS'           => (string) ($rowData[14] ?? ''),
                    'DEBE'             => (float) ($rowData[15] ?? 0),
                    'HABER'            => (float) ($rowData[16] ?? 0),
                    'CODSNT'           => (string) ($rowData[17] ?? ''),
                    'IDCOMPRO'         => (string) ($rowData[18] ?? ''),
                    'CODSUB'           => (string) ($rowData[19] ?? ''),
                    'IDREFE'           => (string) ($rowData[20] ?? ''),
                    'NOMREF'           => (string) ($rowData[21] ?? ''),
                    'RUCREF'           => (string) ($rowData[22] ?? ''),
                    'MONEDA'           => (string) ($rowData[23] ?? ''),
                    'TIPCAM'           => (float) ($rowData[24] ?? 0),
                    'FECHAO'           => $fechao,
                    'TXT_EMPRESA'      => $txtEmpresa,
                    'TXT_PERIODO'      => $txtPeriodo,
                    'TXT_TIPO_ASIENTO' => $tipoAsientoTxt,
                    'FECHA_CREA'       => $fechaCrea,
                    'USUARIO_CREA'     => $usuarioNombre,
                ];

                $totalFilas++;

                // Lotes de 50 filas (50 * 36 = 1800 parámetros < 2100 límite de SQL Server)
                if (count($batchData) >= 50) {
                    DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')->insert($batchData);
                    $batchData = [];
                }
            }

            if (count($batchData) > 0) {
                DB::connection('sqlsrv')->table('WEB.CONCILIACION_NAVA')->insert($batchData);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Se cargaron con éxito ' . $totalFilas . ' registros para el periodo seleccionado.',
                'total'   => $totalFilas,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al importar Excel Conciliación Nava', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al importar el archivo Excel.');
        }
    }

    /**
     * Devuelve la metadata de consulta PLE para el tipo de libro seleccionado.
     */
    public function actionAjaxBuscarListaPle(Request $request)
    {
        return $this->actionAjaxBuscarListaPleData($request);
    }

    /**
     * Retorna los datos PLE en JSON para Tabulator.
     */
    public function actionAjaxBuscarListaPleData(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $empresaId       = Session::get('empresa')->COD_EMPR;
        $anio            = (string) $request->input('anio', '');
        $tipoAsientoId   = (string) $request->input('tipo_asiento_id', 'LD');
        $periodoInicioId = (string) $request->input('periodo_inicio_id', $request->input('periodo_id', ''));
        $periodoFinId    = (string) $request->input('periodo_fin_id', $periodoInicioId);
        $documento       = (string) $request->input('documento', 'TODOS');

        try {
            $data = $this->gcn_obtener_ple_data($empresaId, $anio, $tipoAsientoId, $periodoInicioId, $periodoFinId, $documento);

            return response()->json([
                'success' => true,
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al buscar lista PLE Nava', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar los datos del libro.');
        }
    }

    /**
     * Genera la conciliación unificada SIC vs NAVA y retorna JSON para renderizar en Tabulator
     * y exportar a .xlsx real mediante ExcelJS en el cliente.
     */
    public function actionDescargarArchivoPle(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'anio'            => 'required|string',
            'periodo_id'      => 'required|string',
            'tipo_asiento_id' => 'required|string',
        ]);

        $empresaId     = Session::get('empresa')->COD_EMPR;
        $anio          = (string) $request->input('anio');
        $periodoId     = (string) $request->input('periodo_id');
        $tipoAsientoId = (string) $request->input('tipo_asiento_id');

        try {
            $resultado = $this->gcn_generar_conciliacion($empresaId, $anio, $periodoId, $tipoAsientoId);

            return response()->json([
                'success'        => true,
                'data'           => $resultado['rows'],
                'resumen'        => $resultado['resumen'],
                'nombre_archivo' => 'AUDITORIA_CONCILIACION_UNIFICADA_' . date('Ymd_His'),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al generar conciliación Nava', [
                'empresa_id' => $empresaId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al generar la conciliación Nava.');
        }
    }
}
