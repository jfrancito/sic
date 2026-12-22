<?php

namespace App\Http\Controllers;

use App\Traits\FormatoVentasTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para la opción Formato Asientos Ventas (Registro Ventas).
 */
class FormatoVentasController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use FormatoVentasTraits;

    /**
     * Muestra la vista principal de Registro Ventas (Formato Asientos Ventas).
     */
    public function actionListarAsientoFormatoVentas($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Registro Ventas');

        $hoy = date('Y-m-d');

        return view('pages.formato_ventas.lista', [
            'idopcion'     => $idopcion,
            'fecha_inicio' => $hoy,
            'fecha_fin'    => $hoy,
            'lista'        => [],
        ]);
    }

    /**
     * Consulta los registros de ventas emitidas en el rango de fechas en JSON para Tabulator.
     */
    public function actionAjaxListarAsientoFormatoVentas(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ], [
            'fecha_inicio.required'    => 'Seleccione una fecha de inicio.',
            'fecha_fin.required'       => 'Seleccione una fecha fin.',
            'fecha_fin.after_or_equal' => 'La fecha fin debe ser mayor o igual a la fecha de inicio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $usuarioId = Session::get('usuario')->id ?? null;
            session_write_close();

            $fechaInicio = (string) $request->input('fecha_inicio');
            $fechaFin    = (string) $request->input('fecha_fin');

            $listaEmitidas = $this->fv_obtener_tabla_formato_ventas($fechaInicio, $fechaFin, $empresaId, 'E');

            return response()->json([
                'success' => true,
                'data'    => $listaEmitidas,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al consultar formato de ventas', [
                'empresa_id' => $empresaId ?? null,
                'usuario_id' => $usuarioId ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al consultar el registro de ventas.');
        }
    }
}
