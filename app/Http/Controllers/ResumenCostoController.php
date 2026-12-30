<?php

namespace App\Http\Controllers;

use App\Models\Opcion;
use App\Traits\GeneralesTraits;
use App\Traits\ProcesarKardex\EmpresaAutorizacionTrait;
use App\Traits\ResumenCostoTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * ResumenCostoController
 * Opción: gestion-resumen-costo (migrada desde ResumenCostoProduccionTraits /
 * EcuacionCostoVentaTraits / ComparacionCostoProduccionTraits de meta).
 * Soporta los 3 parámetros de WEB.opciones: EC, RC y CC.
 */
class ResumenCostoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ResumenCostoTraits;
    use EmpresaAutorizacionTrait;

    /** Pantalla principal de Ecuación Costo Venta (EC) / Resumen Costo Producción (RC) / Comparación Costos (CC). */
    public function actionListarResumenCosto(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $codOpcion = $this->user_decodificarmaestra($idopcion, '1CIX');
        $opcion    = $codOpcion ? Opcion::find($codOpcion) : null;

        $tipo   = strtoupper(trim((string) ($opcion->parametros ?? 'EC'))) ?: 'EC';
        $titulo = trim((string) ($opcion->descripcion ?? $opcion->nombre ?? 'Resumen Costo Producción')) ?: 'Resumen Costo Producción';

        View::share('titulo', $titulo);

        // Fechas por defecto idénticas a listaresumenCostoProduccion.blade.php de meta
        if ($tipo === 'EC') {
            $fechaInicio = Carbon::now()->subMonth()->startOfMonth()->format('Y-m-d');
            $fechaFin    = Carbon::now()->subMonth()->endOfMonth()->format('Y-m-d');
        } else {
            $fechaInicio = date('Y') . '-01-01';
            $fechaFin    = date('Y-m-d');
        }

        return View::make('pages.resumen_costo.lista', [
            'idopcion'      => $idopcion,
            'titulo'        => $titulo,
            'tipo'          => $tipo,
            'combo_centro'  => $this->rc_combo_centro(),
            'combo_cen_sel' => 'TOD',
            'fecha_inicio'  => $fechaInicio,
            'fecha_fin'     => $fechaFin,
        ]);
    }

    /** Consulta AJAX en JSON para los 3 modos (EC, RC, CC) — sirve tanto para Tabulator como para ExcelJS. */
    public function actionAjaxResumenCosto(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para consultar este reporte.'], 403);
        }

        $request->validate([
            'fechainicio' => 'required|date',
            'fechafin'    => 'required|date|after_or_equal:fechainicio',
            'cod_centro'  => 'required|string|max:30',
            'tipo'        => 'required|in:EC,RC,CC',
        ], [
            'fechainicio.required'    => 'Seleccione una fecha inicio.',
            'fechafin.required'       => 'Seleccione una fecha fin.',
            'fechafin.after_or_equal' => 'La fecha fin no puede ser menor que la fecha inicio.',
            'cod_centro.required'     => 'Seleccione un centro.',
            'tipo.in'                 => 'Tipo de reporte no soportado.',
        ]);

        $codEmpr   = Session::get('empresa')->COD_EMPR;
        $fechaIni  = (string) $request->input('fechainicio');
        $fechaFin  = (string) $request->input('fechafin');
        $codCentro = (string) $request->input('cod_centro');
        $tipo      = (string) $request->input('tipo');

        try {
            if ($tipo === 'EC') {
                $data = $this->rc_obtener_ecuacion_costo_venta($fechaIni, $fechaFin, $codEmpr, $codCentro);
                $msg  = 'Ecuación de costo de venta generada con éxito.';
            } elseif ($tipo === 'RC') {
                $data = $this->rc_obtener_resumen_costo_produccion($fechaIni, $fechaFin, $codEmpr, $codCentro);
                $msg  = 'Resumen de costo de producción generado con éxito.';
            } else {
                $data = $this->rc_obtener_comparacion_costos($fechaIni, $fechaFin, $codEmpr, $codCentro);
                $msg  = 'Comparación de costos generada con éxito.';
            }

            return response()->json([
                'success' => true,
                'tipo'    => $tipo,
                'message' => $msg,
                'data'    => $data,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Resumen / Ecuación de Costos (AJAX)', [
                'empresa_id' => $codEmpr,
                'usuario_id' => Session::get('usuario')->id ?? '',
                'tipo'       => $tipo,
                'cod_centro' => $codCentro,
                'fecha_ini'  => $fechaIni,
                'fecha_fin'  => $fechaFin,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al procesar el reporte de costos');
        }
    }

    /** Ruta de respaldo servidor (.xls con BOM UTF-8 — equivalente a /descargar-resumen-costo de meta). */
    public function actionDescargarResumenCosto(Request $request, string $fechaIni, string $fechaFin, string $codCentro, string $tipo)
    {
        set_time_limit(0);

        // Control explícito de permisos (auditoría OWASP A01)
        $idopcion = (string) $request->query('idopcion', '');
        if ($idopcion !== '') {
            $validar = $this->user_url($idopcion, 'ver');
            if ($validar !== 'true') {
                return $validar;
            }
        } else {
            $usuario = Session::get('usuario');
            if (!$usuario || empty($usuario->rol_id)) {
                return redirect('/login');
            }
            $tienePermiso = DB::table('WEB.rolopciones')
                ->whereIn('opcion_id', ['1CIX00000188', '1CIX00000190', '1CIX00000194'])
                ->where('rol_id', '=', $usuario->rol_id)
                ->where('ver', '=', 1)
                ->exists();
            if (!$tienePermiso) {
                return redirect()->back()->with('errorurl', 'No tiene autorización para descargar este reporte.');
            }
        }

        $codEmpr = Session::get('empresa')->COD_EMPR;
        $fIni    = date('Y-m-d', strtotime($fechaIni));
        $fFin    = date('Y-m-d', strtotime($fechaFin));
        $tipo    = strtoupper(trim($tipo));

        try {
            if ($tipo === 'EC') {
                $data   = $this->rc_obtener_ecuacion_costo_venta($fIni, $fFin, $codEmpr, $codCentro);
                $html   = View::make('pages.resumen_costo.excel_ec', $data)->render();
                $nombre = $data['archivo'] . '.xls';
            } elseif ($tipo === 'RC') {
                $data   = $this->rc_obtener_resumen_costo_produccion($fIni, $fFin, $codEmpr, $codCentro);
                $html   = View::make('pages.resumen_costo.excel_rc', $data)->render();
                $nombre = $data['archivo'] . '.xls';
            } elseif ($tipo === 'CC') {
                $data   = $this->rc_obtener_comparacion_costos($fIni, $fFin, $codEmpr, $codCentro);
                $html   = View::make('pages.resumen_costo.excel_cc', $data)->render();
                $nombre = $data['archivo'] . '.xls';
            } else {
                return redirect()->back()->with('error', 'Tipo de reporte no soportado.');
            }

            $nombreLimpio = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $nombre);

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombreLimpio . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en descarga respaldo Resumen Costo', [
                'empresa_id' => $codEmpr,
                'usuario_id' => Session::get('usuario')->id ?? '',
                'tipo'       => $tipo,
                'error'      => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', $this->pk_mensaje_error_seguro($e, 'Error al descargar el reporte de Resumen de Costos.'));
        }
    }
}
