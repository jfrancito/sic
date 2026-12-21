<?php

namespace App\Http\Controllers;

use App\Models\TipoCambio;
use App\Traits\ConfiguracionTipoCambioTraits;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para la Configuración de Tipo de Cambio.
 */
class ConfiguracionTipoCambioController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use PlanContableTraits;
    use ConfiguracionTipoCambioTraits;

    /**
     * Muestra la vista principal de Configuración de Tipo de Cambio.
     */
    public function actionListarTipoCambio($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Configuración de tipo de cambio');

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $arrayAnioPc = $this->pc_array_anio_cuentas_contable($empresaId);
        $comboAnioPc = $this->gn_combo_array('Seleccione año', '', $arrayAnioPc);
        $comboMes    = $this->tc_combo_meses('Seleccione mes');

        $anio = (int) date('Y');
        $mes  = (int) date('m');

        $lista = $this->tc_listar_por_anio_mes($anio, $mes);

        return view('pages.configuracion_tipo_cambio.lista', [
            'idopcion'      => $idopcion,
            'combo_anio_pc' => $comboAnioPc,
            'combo_mes'     => $comboMes,
            'anio'          => (string) $anio,
            'mes'           => (string) $mes,
            'lista'         => $lista,
        ]);
    }

    /**
     * Retorna el listado de tipo de cambio por año y mes en formato JSON para Tabulator.
     */
    public function actionAjaxListarTipoCambio(Request $request)
    {
        $request->validate([
            'anio' => 'required|integer|min:2000|max:2100',
            'mes'  => 'required|integer|min:1|max:12',
        ]);

        $anio  = (int) $request->input('anio');
        $mes   = (int) $request->input('mes');
        $lista = $this->tc_listar_por_anio_mes($anio, $mes);

        return response()->json([
            'success' => true,
            'data'    => $lista,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Guarda las modificaciones de CAN_COMPRA_SBS y CAN_VENTA_SBS para las filas editadas.
     */
    public function actionAjaxGuardarTipoCambio(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para modificar tipos de cambio.',
            ], 403);
        }

        $request->validate([
            'anio'                                 => 'required|integer|min:2000|max:2100',
            'mes'                                  => 'required|integer|min:1|max:12',
            'data_tipo_cambio'                     => 'required|array|min:1',
            'data_tipo_cambio.*.fecha_tipo_cambio' => 'required|date',
            'data_tipo_cambio.*.can_compra_sbs'    => 'required|numeric|min:0',
            'data_tipo_cambio.*.can_venta_sbs'     => 'required|numeric|min:0',
        ]);

        $anioFiltro = (int) $request->input('anio');
        $mesFiltro  = (int) $request->input('mes');
        $filas      = $request->input('data_tipo_cambio', []);
        $usuarioId  = Session::get('usuario')->id;
        $ahora      = Carbon::now()->format('Ymd H:i:s');

        try {
            DB::beginTransaction();

            foreach ($filas as $row) {
                $ts           = strtotime((string) $row['fecha_tipo_cambio']);
                $dia          = (int) date('d', $ts);
                $mes          = (int) date('m', $ts);
                $anio         = (int) date('Y', $ts);
                $canCompraSbs = (float) $row['can_compra_sbs'];
                $canVentaSbs  = (float) $row['can_venta_sbs'];

                DB::connection('sqlsrv')->table('CMP.TIPO_CAMBIO')
                    ->whereRaw('DAY(FEC_CAMBIO) = ?', [$dia])
                    ->whereRaw('MONTH(FEC_CAMBIO) = ?', [$mes])
                    ->whereRaw('YEAR(FEC_CAMBIO) = ?', [$anio])
                    ->update([
                        'CAN_COMPRA_SBS'        => $canCompraSbs,
                        'CAN_VENTA_SBS'         => $canVentaSbs,
                        'COD_USUARIO_MODIF_AUD' => $usuarioId,
                        'FEC_USUARIO_MODIF_AUD' => $ahora,
                    ]);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Tipos de cambio actualizados correctamente.',
                'data'    => $this->tc_listar_por_anio_mes($anioFiltro, $mesFiltro),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al guardar tipo de cambio', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al guardar los tipos de cambio.');
        }
    }

    /**
     * Importa tipos de cambio desde archivo Excel (.xlsx) o CSV.
     */
    public function actionMigrarTCImport($idopcion, Request $request)
    {
        if ($this->user_url($idopcion, 'anadir') !== 'true' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para importar tipos de cambio.',
            ], 403);
        }

        $request->validate([
            'select_file' => 'required|file|mimes:xlsx,csv,txt',
            'anio'        => 'nullable|integer|min:2000|max:2100',
            'mes'         => 'nullable|integer|min:1|max:12',
        ], [
            'select_file.required' => 'Seleccione un archivo Excel (.xlsx) o CSV.',
            'select_file.mimes'    => 'El archivo debe tener formato .xlsx o .csv.',
        ]);

        $archivo   = $request->file('select_file');
        $usuarioId = Session::get('usuario')->id;
        $ahora     = Carbon::now()->format('Ymd H:i:s');

        try {
            $datos = $this->tc_leer_archivo_excel($archivo->getRealPath(), $archivo->getClientOriginalExtension());
            $procesados = 0;

            DB::beginTransaction();

            foreach ($datos as $value) {
                $fechaRaw = $value['fecha'] ?? null;
                $ts       = $this->tc_parsear_fecha_excel($fechaRaw);
                if ($ts === null) {
                    continue;
                }

                $fechaYmd = date('Ymd', $ts);
                $compra   = (float) ($value['tipo_cambio_compra'] ?? 0);
                $venta    = (float) ($value['tipo_cambio_venta'] ?? 0);

                $tipoCambio = TipoCambio::where('FEC_CAMBIO', '=', $fechaYmd)
                    ->where('COD_ESTADO', '=', 1)
                    ->first();

                if (!$tipoCambio) {
                    $tipoCambio                            = new TipoCambio();
                    $tipoCambio->COD_CATEGORIA_MONEDA_ORIG = 'MON0000000000001';
                    $tipoCambio->COD_CATEGORIA_MONEDA_DEST = 'MON0000000000002';
                    $tipoCambio->FEC_CAMBIO                = $fechaYmd;
                    $tipoCambio->IND_DIARIO_MENSUAL        = 'D';
                    $tipoCambio->NRO_ANIO                  = (int) date('Y', $ts);
                    $tipoCambio->NRO_MES                   = (int) date('m', $ts);
                    $tipoCambio->COD_USUARIO_CREA_AUD      = 'SBS';
                    $tipoCambio->FEC_USUARIO_CREA_AUD      = $ahora;
                    $tipoCambio->COD_ESTADO                = 1;
                    $tipoCambio->CAN_COMPRA                = $compra;
                    $tipoCambio->CAN_VENTA                 = $venta;
                }

                $tipoCambio->COD_USUARIO_MODIF_AUD = 'SBS';
                $tipoCambio->FEC_USUARIO_MODIF_AUD = $ahora;
                $tipoCambio->CAN_COMPRA_SBS        = $compra;
                $tipoCambio->CAN_VENTA_SBS         = $venta;
                $tipoCambio->save();
                $procesados++;
            }

            DB::commit();

            $anio = (int) $request->input('anio', date('Y'));
            $mes  = (int) $request->input('mes', date('m'));

            return response()->json([
                'success' => true,
                'message' => "Se importaron {$procesados} registros de tipo de cambio correctamente.",
                'data'    => $this->tc_listar_por_anio_mes($anio, $mes),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al importar archivo de tipo de cambio', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al importar el archivo de tipo de cambio.');
        }
    }

    /**
     * Descarga la plantilla Excel de migración de Tipo de Cambio.
     */
    public function actionDescargarFormatoTCMigracion()
    {
        $ruta = storage_path('exports/Formato_Migracion_TC.xlsx');
        if (!file_exists($ruta)) {
            abort(404, 'No se encontró el archivo de formato de migración.');
        }

        return response()->download($ruta, 'Formato_Migracion_TC.xlsx');
    }
}
