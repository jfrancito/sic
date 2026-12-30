<?php

namespace App\Http\Controllers;

use App\Traits\Distribucion90Traits;
use App\Traits\GeneralesTraits;
use App\Traits\ProcesarKardex\EmpresaAutorizacionTrait;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * Distribucion90Controller
 * Opción: gestion-distribucion-90 (migrada desde Distribucion90Controller de meta).
 */
class Distribucion90Controller extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use Distribucion90Traits;
    use EmpresaAutorizacionTrait;

    /** Pantalla principal de Distribución 90 (fechas por defecto: Enero del año corriente). */
    public function actionGestionDistribucion90(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Distribución 90');

        $fechainicio = date('Y-01-01');
        $fechafin    = date('Y-01-31');

        return View::make('pages.distribucion_90.lista', [
            'fechainicio'  => $fechainicio,
            'fechafin'     => $fechafin,
            'combo_centro' => $this->d90_combo_centros(),
            'idopcion'     => $idopcion,
        ]);
    }

    /** Consulta AJAX JSON con Tabla 1 (Elementos del Costo), Total 90 y Tabla 2 (Servicios Prorrateados). */
    public function actionAjaxBuscarDistribucion90(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para consultar este reporte.'], 403);
        }

        // Normalizar fechas si vienen en d/m/Y o d-m-Y
        foreach (['fechainicio', 'fechafin'] as $campo) {
            $raw = (string) $request->input($campo, '');
            if ($raw !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
                $ts = strtotime(str_replace('/', '-', $raw));
                if ($ts !== false) {
                    $request->merge([$campo => date('Y-m-d', $ts)]);
                }
            }
        }

        $request->validate([
            'fechainicio' => 'required|date_format:Y-m-d',
            'fechafin'    => 'required|date_format:Y-m-d|after_or_equal:fechainicio',
            'cod_centro'  => 'nullable|string|max:30',
        ], [
            'fechainicio.required'    => 'La fecha de inicio es obligatoria.',
            'fechainicio.date_format' => 'El formato de fecha de inicio debe ser YYYY-MM-DD.',
            'fechafin.required'       => 'La fecha fin es obligatoria.',
            'fechafin.date_format'    => 'El formato de fecha fin debe ser YYYY-MM-DD.',
            'fechafin.after_or_equal' => 'La fecha fin debe ser posterior o igual a la fecha de inicio.',
        ]);

        $fechainicio = (string) $request->input('fechainicio');
        $fechafin    = (string) $request->input('fechafin');
        $codCentro   = trim((string) $request->input('cod_centro', 'TOD')) ?: 'TOD';

        $empresa     = Session::get('empresa');
        $empresaId   = (string) $empresa->COD_EMPR;
        $comboCentro = $this->d90_combo_centros();
        $nomCentro   = $comboCentro[$codCentro] ?? 'TODOS';

        try {
            $matrizElementos = $this->d90_obtener_matriz_elementos_costo($fechainicio, $fechafin, $empresaId, $codCentro);
            $matrizDist      = $this->d90_obtener_matriz_distribucion($fechainicio, $fechafin, $empresaId, $codCentro);
            $total90         = $this->d90_obtener_resumen_clase_90($empresaId, $fechainicio, $fechafin);

            return response()->json([
                'success'     => true,
                'message'     => 'Carga de datos exitosa.',
                'empresa_id'  => $empresaId,
                'empresa'     => (string) $empresa->NOM_EMPR,
                'cod_centro'  => $codCentro,
                'centro'      => $nomCentro,
                'fechainicio' => $fechainicio,
                'fechafin'    => $fechafin,
                'archivo'     => 'DISTRIBUCION_90_' . str_replace(' ', '_', (string) $empresa->NOM_EMPR) . '_' . $fechafin,
                'elementos'   => $matrizElementos,
                'total_90'    => $total90,
                'distribucion' => $matrizDist,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Distribución 90 (AJAX)', [
                'empresa_id'  => $empresaId,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'cod_centro'  => $codCentro,
                'fechainicio' => $fechainicio,
                'fechafin'    => $fechafin,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar Distribución 90');
        }
    }

    /** Ruta de respaldo servidor (.xls con BOM UTF-8 — equivalente de ruta de meta). */
    public function actionDescargarDistribucion90Excel(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return redirect()->back()->with('errorurl', 'No tiene autorización para ver aquí');
        }

        $fechainicio = (string) $request->input('fechainicio', date('Y-01-01'));
        $fechafin    = (string) $request->input('fechafin', date('Y-01-31'));
        $codCentro   = trim((string) $request->input('cod_centro', 'TOD')) ?: 'TOD';

        $empresa     = Session::get('empresa');
        $empresaId   = (string) $empresa->COD_EMPR;
        $comboCentro = $this->d90_combo_centros();
        $nomCentro   = $comboCentro[$codCentro] ?? 'TODOS';

        try {
            $matrizElementos = $this->d90_obtener_matriz_elementos_costo($fechainicio, $fechafin, $empresaId, $codCentro);
            $matrizDist      = $this->d90_obtener_matriz_distribucion($fechainicio, $fechafin, $empresaId, $codCentro);
            $total90         = $this->d90_obtener_resumen_clase_90($empresaId, $fechainicio, $fechafin);

            $html = View::make('pages.distribucion_90.excel', [
                'elementos_procesos' => $matrizElementos['procesos'],
                'elementos_centros'  => $matrizElementos['centros'],
                'elementos_filas'    => $matrizElementos['filas'],
                'totales_centros'    => $matrizElementos['totales_centros'],
                'total_general_elem' => $matrizElementos['total_general'],
                'total_90'           => $total90,
                'servicios'          => $matrizDist['servicios'],
                'procesos'           => $matrizDist['procesos'],
                'totales_procesos'   => $matrizDist['totales_procesos'],
                'gran_total'         => $matrizDist['gran_total'],
                'fechainicio'        => $fechainicio,
                'fechafin'           => $fechafin,
                'empresa'            => (string) $empresa->NOM_EMPR,
                'centro'             => $nomCentro,
            ])->render();

            $nombre = preg_replace(
                '/[^A-Za-z0-9_\-\.]/',
                '_',
                'DISTRIBUCION_90_' . str_replace(' ', '_', (string) $empresa->NOM_EMPR) . '_' . $fechafin
            ) . '.xls';

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en descarga Excel Distribución 90', [
                'empresa_id'  => $empresaId,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'cod_centro'  => $codCentro,
                'fechainicio' => $fechainicio,
                'fechafin'    => $fechafin,
                'error'       => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', $this->pk_mensaje_error_seguro($e, 'Error al descargar el Excel de Distribución 90.'));
        }
    }
}
