<?php

namespace App\Http\Controllers;

use App\Traits\Conciliar6090Traits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para Gestión de Conciliación 60-90.
 */
class GestionConciliar6090Controller extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use Conciliar6090Traits;

    /**
     * Muestra la vista principal de Conciliación 60-90 agrupada por Cuenta 6 y Cuenta 9.
     */
    public function actionGestion6090($idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Gestión de Conciliación 60-90');

        $listaDatos = $this->c6090_obtener_reporte();
        $arbol      = $this->c6090_construir_arbol($listaDatos);

        return view('pages.conciliar_6090.lista', [
            'idopcion' => $idopcion,
            'lista'    => $arbol,
        ]);
    }

    /**
     * Retorna el detalle de VW_6090 en JSON (para descarga .xlsx vía ExcelJS)
     * o como descarga .xls con BOM UTF-8 cuando se accede directamente.
     */
    public function actionDescargarDetalle6090(Request $request, $cta6, $cta9 = null)
    {
        try {
            $detalles = $this->c6090_obtener_detalle((string) $cta6, $cta9 !== null ? (string) $cta9 : null);
            $titulo   = 'Detalle_6090_' . $cta6 . ($cta9 ? '_' . $cta9 : '');

            if ($request->ajax() || $request->query('formato') === 'json') {
                return response()->json([
                    'success' => true,
                    'titulo'  => $titulo,
                    'data'    => array_map(fn ($r) => (array) $r, $detalles),
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            $html = view('pages.conciliar_6090.excel', ['detalles' => $detalles])->render();

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="' . $titulo . '.xls"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al descargar detalle 60-90', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'cta6'       => $cta6,
                'cta9'       => $cta9,
                'error'      => $e->getMessage(),
            ]);

            if ($request->ajax() || $request->query('formato') === 'json') {
                return $this->gn_error_respuesta($e, 'Error al obtener el detalle 60-90.');
            }

            abort(500, 'Error al descargar el detalle 60-90.');
        }
    }
}
