<?php

namespace App\Http\Controllers;

use App\Models\CajaBanco;
use App\Traits\AsociarBancoCajaTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para la opción Asociar Banco y Caja.
 */
class AsociarBancoCajaController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use AsociarBancoCajaTraits;

    /**
     * Muestra la vista principal con el listado de Cajas y Bancos.
     */
    public function actionListarBancoCaja($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Asociar Banco y Caja');

        $empresaId = Session::get('empresa')->COD_EMPR;
        $lista     = $this->abc_lista_banco_caja($empresaId);

        return view('pages.asociar_banco_caja.lista', [
            'idopcion' => $idopcion,
            'lista'    => $lista,
        ]);
    }

    /**
     * Retorna el HTML del modal de asociación de cuenta contable para una Caja/Banco.
     */
    public function actionAjaxModalAsociarBancoCaja(Request $request)
    {
        $request->validate([
            'banco_caja_id' => 'required|string',
            'idopcion'      => 'required|string',
        ]);

        $empresaId   = Session::get('empresa')->COD_EMPR;
        $bancoCajaId = (string) $request->input('banco_caja_id');
        $idopcion    = (string) $request->input('idopcion');
        $anio        = date('Y');

        $cajabanco = CajaBanco::where('COD_CAJA_BANCO', '=', $bancoCajaId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (is_null($cajabanco)) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró la caja o banco seleccionado.',
            ], 404);
        }

        $comboCuentaContable = $this->abc_combo_cuenta_contable($empresaId, $anio);

        $html = view('pages.asociar_banco_caja.partials.modal_asociar', [
            'idopcion'              => $idopcion,
            'banco_caja_id'         => $bancoCajaId,
            'cajabanco'             => $cajabanco,
            'combo_cuenta_contable' => $comboCuentaContable,
        ])->render();

        return response()->json([
            'success' => true,
            'html'    => $html,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Guarda la asociación de cuenta contable para una Caja o Banco.
     */
    public function actionGuardarAsociacionCajaBanco($idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'modificar');
        if ($validarurl !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para modificar esta opción.',
            ], 403);
        }

        $request->validate([
            'caja_banco_id'      => 'required|string',
            'cuenta_contable_id' => 'required|string',
        ], [
            'cuenta_contable_id.required' => 'Seleccione una cuenta contable.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;

        try {
            DB::beginTransaction();

            $bancocaja = CajaBanco::where('COD_CAJA_BANCO', '=', (string) $request->input('caja_banco_id'))
                ->where('COD_EMPR', '=', $empresaId)
                ->first();

            if (is_null($bancocaja)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró la caja o banco para la empresa activa.',
                ], 404);
            }

            $bancocaja->TXT_TIPO_REFERENCIA   = (string) $request->input('cuenta_contable_id');
            $bancocaja->FEC_USUARIO_MODIF_AUD = Carbon::now()->format('Ymd H:i:s');
            $bancocaja->COD_USUARIO_MODIF_AUD = $usuarioId;
            $bancocaja->save();

            DB::commit();

            $nombre = ((string) $bancocaja->IND_CAJA === '1')
                ? trim((string) $bancocaja->TXT_CAJA_BANCO)
                : trim((string) $bancocaja->TXT_BANCO);

            return response()->json([
                'success' => true,
                'message' => 'Caja y Banco ' . $nombre . ' asociado con éxito.',
                'data'    => $this->abc_lista_banco_caja($empresaId),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al guardar asociación de caja y banco', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al asociar la caja y banco.');
        }
    }
}
