<?php

namespace App\Http\Controllers;

use App\Models\Opcion;
use App\Traits\CostoProduccionTraits;
use App\Traits\GeneralesTraits;
use App\Traits\ProcesarKardex\EmpresaAutorizacionTrait;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * CostoProduccionController
 * Opción: gestion-ple-kardex-envases (migrada desde ReporteContabilidadController de meta).
 * Soporta Costos de Producción (CP: HOC, VAL, DET + Modal Lote CU) y Costo Unitario (CU)
 * así como reportes de Producción Lineal / Vertical (LIN, LIH, VER, VEH).
 */
class CostoProduccionController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use CostoProduccionTraits;
    use EmpresaAutorizacionTrait;

    /** Pantalla principal de Costos de Producción / Costo Unitario. */
    public function actionListarCostoProduccion(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $codOpcion = $this->user_decodificarmaestra($idopcion, '1CIX');
        $opcion    = $codOpcion ? Opcion::find($codOpcion) : null;

        $parametros = trim((string) ($opcion->parametros ?? 'CP')) ?: 'CP';
        $titulo     = trim((string) ($opcion->descripcion ?? $opcion->nombre ?? 'Costos de Producción')) ?: 'Costos de Producción';

        View::share('titulo', $titulo);

        $empresa       = Session::get('empresa');
        $comboEmpresa  = [$empresa->COD_EMPR => $empresa->NOM_EMPR];
        $comboCentro   = $this->cp_combo_centro();
        $comboProceso  = $this->cp_combo_proceso($parametros);
        $primerProceso = array_key_first($comboProceso) ?? '';

        return View::make('pages.costo_produccion.lista', [
            'idopcion'          => $idopcion,
            'titulo'            => $titulo,
            'combo_empresa'     => $comboEmpresa,
            'combo_centro'      => $comboCentro,
            'combo_proceso'     => $comboProceso,
            'combo_emp_sel'     => $empresa->COD_EMPR,
            'combo_cen_sel'     => 'TOD',
            'combo_pro_sel'     => $parametros === 'CP' ? 'PILADO' : $primerProceso,
            'esCostoProduccion' => $parametros,
            'nombre_proceso'    => $parametros === 'CP' ? 'Proceso' : 'Tipo Kardex',
            'fecha_inicio'      => date('Y') . '-01-01',
            'fecha_fin'         => date('Y-m-d'),
        ]);
    }

    /** Consulta AJAX en JSON de las 3 pestañas: Costo de Producción (HOC), Validación y Costo Detalle. */
    public function actionAjaxCostoProduccion(Request $request)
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
            'cod_proceso' => 'required|string|max:60',
        ], [
            'fechainicio.required'    => 'Seleccione una fecha inicio.',
            'fechafin.required'       => 'Seleccione una fecha fin.',
            'fechafin.after_or_equal' => 'La fecha fin no puede ser menor que la fecha inicio.',
            'cod_centro.required'     => 'Seleccione un centro.',
            'cod_proceso.required'    => 'Seleccione un proceso.',
        ]);

        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $fechaIni   = (string) $request->input('fechainicio');
        $fechaFin   = (string) $request->input('fechafin');
        $codCentro  = (string) $request->input('cod_centro');
        $codProceso = (string) $request->input('cod_proceso');

        try {
            $dataCosto      = $this->cp_obtener_hoja_trabajo_costo($fechaIni, $fechaFin, $codEmpr, $codCentro, $codProceso, 'HOC');
            $dataValidacion = $this->cp_obtener_validacion($fechaIni, $fechaFin, $codEmpr, $codCentro, $codProceso);
            $dataDetalle    = $this->cp_obtener_detalle_costo($fechaIni, $fechaFin, $codEmpr, $codCentro, $codProceso);

            [$cenNorm, $procNorm] = $this->cp_normalizar_centro_proceso($codCentro, $codProceso);

            return response()->json([
                'success' => true,
                'message' => 'Costo de producción, validación y detalle obtenidos con éxito.',
                'meta'    => [
                    'empresa_centro' => $this->cp_nombre_emp_cen($codEmpr, $cenNorm),
                    'proceso'        => $procNorm,
                    'fecha_inicio'   => date('Y-m-d', strtotime($fechaIni)),
                    'fecha_fin'      => date('Y-m-d', strtotime($fechaFin)),
                ],
                'hoc' => [
                    'filas_resumen' => $dataCosto['filas_resumen'],
                    'excel_mp'      => $dataCosto['excel_mp'],
                    'excel_mo'      => $dataCosto['excel_mo'],
                    'excel_ci'      => $dataCosto['excel_ci'],
                ],
                'validacion' => $dataValidacion['tablas'],
                'detalle'    => [
                    'columnas'    => $dataDetalle['columnas'],
                    'filas_tabla' => $dataDetalle['filas_tabla'],
                ],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Costo de Producción (AJAX)', [
                'empresa_id'  => $codEmpr,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'cod_centro'  => $codCentro,
                'cod_proceso' => $codProceso,
                'fecha_ini'   => $fechaIni,
                'fecha_fin'   => $fechaFin,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al procesar el reporte de Costos de Producción');
        }
    }

    /** Consulta AJAX del desglose matemático de Costo Unitario (CU) de una orden de producción / lote. */
    public function actionAjaxCostoProduccionLote(Request $request)
    {
        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para consultar el desglose del lote.'], 403);
        }

        $request->validate([
            'nro_produccion' => 'required|string|max:80',
        ], [
            'nro_produccion.required' => 'El número de producción es obligatorio.',
        ]);

        $codEmpr       = Session::get('empresa')->COD_EMPR;
        $nroProduccion = trim((string) $request->input('nro_produccion'));

        try {
            $resultado = $this->cp_obtener_detalle_lote($nroProduccion, $codEmpr);

            if ($resultado === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró la orden de producción en el Kardex.',
                ], 404);
            }

            if (!empty($resultado['sin_detalle'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron detalles de costo calculados para esta orden (produccion_id: ' . $resultado['produccion_id'] . ').',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Desglose del lote obtenido correctamente.',
                'data'    => $resultado,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error al obtener desglose del lote Costo Producción', [
                'empresa_id'     => $codEmpr,
                'usuario_id'     => Session::get('usuario')->id ?? '',
                'nro_produccion' => $nroProduccion,
                'error'          => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al obtener el desglose del lote');
        }
    }

    /** Endpoint AJAX JSON para exportación .xlsx real vía ExcelJS (HOC, VAL, DET, LIN, LIH, VER, VEH). */
    public function actionAjaxExportarCostoProduccion(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para exportar este reporte.'], 403);
        }

        $request->validate([
            'fechainicio' => 'required|date',
            'fechafin'    => 'required|date|after_or_equal:fechainicio',
            'cod_centro'  => 'required|string|max:30',
            'cod_proceso' => 'required|string|max:60',
            'tipo'        => 'required|in:HOC,VAL,DET,LIN,LIH,VER,VEH',
        ]);

        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $fechaIni   = date('Y-m-d', strtotime((string) $request->input('fechainicio')));
        $fechaFin   = date('Y-m-d', strtotime((string) $request->input('fechafin')));
        $codCentro  = (string) $request->input('cod_centro');
        $codProceso = (string) $request->input('cod_proceso');
        $tipo       = (string) $request->input('tipo');

        [$cenNorm, $procNorm] = $this->cp_normalizar_centro_proceso($codCentro, $codProceso);
        $empCen = $this->cp_nombre_emp_cen($codEmpr, $cenNorm);

        try {
            if ($tipo === 'HOC') {
                $data = $this->cp_obtener_hoja_trabajo_costo($fechaIni, $fechaFin, $codEmpr, $codCentro, $codProceso, 'HOC');
                return response()->json([
                    'success' => true,
                    'tipo'    => 'HOC',
                    'archivo' => "DETERMINACION_COSTO_PRODUCCION_{$procNorm}_{$empCen}_{$fechaIni}_al_{$fechaFin}",
                    'data'    => [
                        'filas_resumen' => $data['filas_resumen'],
                        'excel_mp'      => $data['excel_mp'],
                        'excel_mo'      => $data['excel_mo'],
                        'excel_ci'      => $data['excel_ci'],
                    ],
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            if ($tipo === 'VAL') {
                $data = $this->cp_obtener_validacion($fechaIni, $fechaFin, $codEmpr, $codCentro, $codProceso);
                return response()->json([
                    'success' => true,
                    'tipo'    => 'VAL',
                    'archivo' => "VALIDACIONES_COSTO_{$procNorm}_{$empCen}_{$fechaIni}_al_{$fechaFin}",
                    'data'    => $data['tablas'],
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            if ($tipo === 'DET') {
                $data = $this->cp_obtener_detalle_costo($fechaIni, $fechaFin, $codEmpr, $codCentro, $codProceso);
                return response()->json([
                    'success' => true,
                    'tipo'    => 'DET',
                    'archivo' => "COSTO_PRODUCCION_DETALLADO_{$procNorm}_{$empCen}_{$fechaIni}_al_{$fechaFin}",
                    'data'    => [
                        'columnas'    => $data['columnas'],
                        'filas_tabla' => $data['filas_tabla'],
                    ],
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            // LIN, LIH, VER, VEH
            $filas = $this->cp_sp_produccion_pl($codEmpr, $procNorm, $fechaIni, $fechaFin, $tipo);
            $pref  = in_array($tipo, ['LIN', 'LIH'], true) ? 'Produccion_Lineal' : 'Produccion_Vertical';

            return response()->json([
                'success' => true,
                'tipo'    => $tipo,
                'archivo' => "{$pref}_{$empCen}_{$procNorm}_{$fechaIni}_al_{$fechaFin}",
                'data'    => $filas,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al exportar Costo de Producción', [
                'empresa_id'  => $codEmpr,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'tipo'        => $tipo,
                'cod_centro'  => $codCentro,
                'cod_proceso' => $codProceso,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al generar el reporte de exportación');
        }
    }

    /** Ruta de respaldo servidor (equivalente a /descargar-kardex-cascara de meta) con BOM UTF-8. */
    public function actionDescargarCostoProduccion(
        Request $request,
        string $fechaIni,
        string $fechaFin,
        string $codEmp,
        string $codCentro,
        string $tipo,
        string $codProceso
    ) {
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
                ->whereIn('opcion_id', ['1CIX00000086', '1CIX00000172'])
                ->where('rol_id', '=', $usuario->rol_id)
                ->where('ver', '=', 1)
                ->exists();
            if (!$tienePermiso) {
                return redirect()->back()->with('errorurl', 'No tiene autorización para descargar este reporte.');
            }
        }

        // Aislamiento multi-empresa obligatorio: siempre usar la empresa de sesión
        $codEmpr  = Session::get('empresa')->COD_EMPR;
        $fIni     = date('Y-m-d', strtotime($fechaIni));
        $fFin     = date('Y-m-d', strtotime($fechaFin));
        [$cenNorm, $procNorm] = $this->cp_normalizar_centro_proceso($codCentro, $codProceso);
        $empCen   = $this->cp_nombre_emp_cen($codEmpr, $cenNorm);

        try {
            if ($tipo === 'HOC' || $tipo === 'CXU') {
                $data   = $this->cp_obtener_hoja_trabajo_costo($fIni, $fFin, $codEmpr, $codCentro, $codProceso, $tipo);
                $html   = View::make('pages.costo_produccion.excel_hoc', $data)->render();
                $nombre = "CostoProduccion_{$procNorm}_{$fIni}_{$fFin}.xls";
            } elseif ($tipo === 'VAL') {
                $data   = $this->cp_obtener_validacion($fIni, $fFin, $codEmpr, $codCentro, $codProceso);
                $html   = View::make('pages.costo_produccion.excel_validacion', $data)->render();
                $nombre = "ValidacionCosto_{$procNorm}_{$fIni}_{$fFin}.xls";
            } elseif ($tipo === 'DET') {
                $data   = $this->cp_obtener_detalle_costo($fIni, $fFin, $codEmpr, $codCentro, $codProceso);
                $html   = View::make('pages.costo_produccion.excel_detalle', $data)->render();
                $nombre = "CostoDetalle_{$procNorm}_{$fIni}_{$fFin}.xls";
            } elseif (in_array($tipo, ['LIN', 'LIH', 'VER', 'VEH'], true)) {
                $filas = $this->cp_sp_produccion_pl($codEmpr, $procNorm, $fIni, $fFin, $tipo);
                $cols  = !empty($filas) ? array_keys($filas[0]) : [];
                $html  = '<!DOCTYPE html><html lang="es"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" /></head><body>';
                $html .= '<table><thead><tr>';
                foreach ($cols as $c) {
                    $html .= '<th style="background:#1d3a6d;color:#fff;border:1px solid #000">' . e($c) . '</th>';
                }
                $html .= '</tr></thead><tbody>';
                foreach ($filas as $r) {
                    $html .= '<tr>';
                    foreach ($cols as $c) {
                        $html .= '<td style="border:1px solid #000">' . e((string) ($r[$c] ?? '')) . '</td>';
                    }
                    $html .= '</tr>';
                }
                $html .= '</tbody></table></body></html>';
                $nombre = "Produccion_{$tipo}_{$empCen}_{$procNorm}_{$fIni}_{$fFin}.xls";
            } else {
                return redirect()->back()->with('error', 'Tipo de reporte no soportado.');
            }

            $nombreLimpio = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $nombre);

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombreLimpio . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en descarga respaldo Costo de Producción', [
                'empresa_id'  => $codEmpr,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'tipo'        => $tipo,
                'cod_proceso' => $codProceso,
                'error'       => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', $this->pk_mensaje_error_seguro($e, 'Error al descargar el reporte de Costo de Producción.'));
        }
    }
}
