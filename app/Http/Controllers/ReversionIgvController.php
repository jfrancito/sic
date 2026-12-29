<?php

namespace App\Http\Controllers;

use App\Models\Asiento;
use App\Traits\GeneralesTraits;
use App\Traits\ReversionIgvTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * ReversionIgvController
 * Opción: /gestion-reversion-igv/{idopcion} (migrada desde ComprasController de meta).
 */
class ReversionIgvController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ReversionIgvTraits;

    /** Pantalla principal de Gestión Reversión IGV. */
    public function actionListarReversionIgv(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reversión de IGV');

        $empresaId  = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $aniosArr   = $this->ri_array_anios($empresaId);
        $anioActual = (int) Carbon::now()->year;
        $anio       = isset($aniosArr[$anioActual]) ? $anioActual : (int) (array_key_first($aniosArr) ?: $anioActual);

        $comboAnio    = ['' => 'SELECCIONE OPCION'] + $aniosArr;
        $comboPeriodo = $this->ri_combo_periodos($anio, $empresaId);

        return View::make('pages.reversion_igv.lista', [
            'idopcion'      => $idopcion,
            'anio'          => $anio,
            'combo_anio_pc' => $comboAnio,
            'combo_periodo' => $comboPeriodo,
        ]);
    }

    /** Combo dependiente de periodos por año. */
    public function actionAjaxComboPeriodos(Request $request)
    {
        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $anio      = (int) ($request->input('anio') ?: Carbon::now()->year);

        return response()->json([
            'success'  => true,
            'periodos' => $this->ri_combo_periodos($anio, $empresaId),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Listado JSON de compras con IGV para reversión (/ajax-reversion-diario). */
    public function actionAjaxReversionDiario(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver aquí.'], 403);
        }

        $request->validate([
            'periodo_id' => 'required|string|max:50',
        ], [
            'periodo_id.required' => 'Seleccione un periodo.',
        ]);

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $periodoId = trim((string) $request->input('periodo_id'));

        try {
            $lista = $this->ri_obtener_compras_igv($empresaId, 'TAS0000000000004', $periodoId);
            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error consultando compras para reversión IGV', ['empresa_id' => $empresaId, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al consultar las compras con IGV');
        }
    }

    /** Detalle de asiento contable para modal (/ajax-modal-detalle-asiento-fijo-reversion). */
    public function actionAjaxModalDetalleAsientoFijoReversion(Request $request)
    {
        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $asientoId = trim((string) $request->input('asiento_id', ''));

        $detalle = $this->ri_detalle_asiento($asientoId, $empresaId);

        if (!$detalle['asiento']) {
            return response()->json(['success' => false, 'message' => 'Asiento no encontrado en la empresa activa.'], 404);
        }

        return response()->json([
            'success'     => true,
            'asiento'     => $detalle['asiento'],
            'movimientos' => $detalle['movimientos'],
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Genera la reversión de IGV para un asiento (/ajax-generar-reversion-igv). */
    public function actionAjaxGenerarReversion(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'anadir') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para generar reversión.'], 403);
        }

        $request->validate([
            'asiento_id' => 'required|string|max:50',
            'periodo_id' => 'required|string|max:50',
        ]);

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $asientoId = trim((string) $request->input('asiento_id'));
        $periodoId = trim((string) $request->input('periodo_id'));

        $asiento = Asiento::where('COD_ASIENTO', '=', $asientoId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$asiento) {
            return response()->json(['success' => false, 'message' => 'Asiento no encontrado en la empresa activa.'], 404);
        }

        try {
            $this->ri_revertir_igv_compra($asientoId);
            $lista = $this->ri_obtener_compras_igv($empresaId, 'TAS0000000000004', $periodoId);

            return response()->json([
                'success' => true,
                'message' => 'Reversión IGV del asiento ' . trim((string) $asiento->NRO_SERIE) . ' - ' . trim((string) $asiento->NRO_DOC) . ' generada con éxito.',
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error generando reversión IGV', ['asiento_id' => $asientoId, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al generar la reversión de IGV');
        }
    }

    /** Anula la reversión de IGV de un asiento (/ajax-quitar-reversion-igv). */
    public function actionAjaxQuitarReversion(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($idopcion !== '' && $this->user_url($idopcion, 'eliminar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para anular reversión.'], 403);
        }

        $request->validate([
            'asiento_id' => 'required|string|max:50',
            'periodo_id' => 'required|string|max:50',
        ]);

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $asientoId = trim((string) $request->input('asiento_id'));
        $periodoId = trim((string) $request->input('periodo_id'));

        $asiento = Asiento::where('COD_ASIENTO', '=', $asientoId)
            ->where('COD_EMPR', '=', $empresaId)
            ->first();

        if (!$asiento) {
            return response()->json(['success' => false, 'message' => 'Asiento de reversión no encontrado en la empresa activa.'], 404);
        }

        try {
            $this->ri_anular_reversion($asientoId);
            $lista = $this->ri_obtener_compras_igv($empresaId, 'TAS0000000000004', $periodoId);

            return response()->json([
                'success' => true,
                'message' => 'Reversión IGV anulada con éxito.',
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error quitando reversión IGV', ['asiento_id' => $asientoId, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al anular la reversión de IGV');
        }
    }
}
