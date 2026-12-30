<?php

namespace App\Http\Controllers;

use App\Models\Opcion;
use App\Traits\GeneralesTraits;
use App\Traits\KardexCascaraTraits;
use App\Traits\ProcesarKardex\EmpresaAutorizacionTrait;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * KardexCascaraController
 * Opción: gestion-kardex-cascara (Kardex de Existencias, migrada desde
 * ReporteContabilidadController@actionGestionKardexCascaraContabilidad de meta).
 */
class KardexCascaraController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use KardexCascaraTraits;
    use EmpresaAutorizacionTrait;

    /** Pantalla principal de Kardex de Existencias. */
    public function actionListarKardexCascara(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $codOpcion = $this->user_decodificarmaestra($idopcion, '1CIX');
        $opcion    = $codOpcion ? Opcion::find($codOpcion) : null;
        $titulo    = trim((string) ($opcion->descripcion ?? $opcion->nombre ?? 'Kardex de Existencias')) ?: 'Kardex de Existencias';

        View::share('titulo', $titulo);

        $empresa = Session::get('empresa');

        return View::make('pages.kardex_cascara.lista', [
            'idopcion'      => $idopcion,
            'titulo'        => $titulo,
            'combo_empresa' => [$empresa->COD_EMPR => $empresa->NOM_EMPR],
            'combo_centro'  => $this->kc_combo_centro(),
            'combo_proceso' => $this->kc_combo_tipo_kardex(),
            'combo_emp_sel' => $empresa->COD_EMPR,
            'combo_cen_sel' => 'TOD',
            'combo_pro_sel' => 'CASCARA',
            'fecha_inicio'  => date('Y') . '-01-01',
            'fecha_fin'     => date('Y-m-d'),
        ]);
    }

    /** Consulta AJAX en JSON para visualizar el Kardex y sus resúmenes en Tabulator. */
    public function actionAjaxListarKardexCascara(Request $request)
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
            'cod_proceso' => 'required|string|max:60|not_in:NIN',
        ], [
            'fechainicio.required'    => 'Seleccione una fecha inicio.',
            'fechafin.required'       => 'Seleccione una fecha fin.',
            'fechafin.after_or_equal' => 'La fecha fin no puede ser menor que la fecha inicio.',
            'cod_centro.required'     => 'Seleccione un centro.',
            'cod_proceso.required'    => 'Seleccione un Tipo Kardex.',
            'cod_proceso.not_in'      => 'Seleccione un Tipo Kardex válido (distinto de NINGUNO).',
        ]);

        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $fechaIni   = (string) $request->input('fechainicio');
        $fechaFin   = (string) $request->input('fechafin');
        $codCentro  = (string) $request->input('cod_centro');
        $codProceso = (string) $request->input('cod_proceso');

        try {
            if ($codProceso === 'MATERIALESAUXILIARES') {
                $dataMat = $this->kc_obtener_mat_auxiliares($fechaIni, $codEmpr);

                return response()->json([
                    'success' => true,
                    'modo'    => 'MAT_AUX',
                    'message' => 'Kardex de Materiales Auxiliares cargado correctamente.',
                    'data'    => $dataMat,
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            $dataKx = $this->kc_obtener_kardex_existencias($fechaIni, $fechaFin, $codEmpr, $codCentro, $codProceso);

            if (empty($dataKx['productos'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hay datos de Kardex para los filtros seleccionados.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'modo'    => 'KARDEX',
                'message' => 'Kardex de Existencias cargado correctamente.',
                'data'    => $dataKx,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error al consultar Kardex de Existencias (AJAX)', [
                'empresa_id'  => $codEmpr,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'cod_centro'  => $codCentro,
                'cod_proceso' => $codProceso,
                'fecha_ini'   => $fechaIni,
                'fecha_fin'   => $fechaFin,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar el Kardex de Existencias');
        }
    }

    /** Consulta AJAX JSON para exportación .xlsx real vía ExcelJS (PRT, LIN, LIH, VER, VEH). */
    public function actionAjaxExportarKardexCascara(Request $request)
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
            'tipo'        => 'required|in:PRT,CAS,UNI,LIN,LIH,VER,VEH',
        ]);

        $codEmpr    = Session::get('empresa')->COD_EMPR;
        $fechaIni   = date('Y-m-d', strtotime((string) $request->input('fechainicio')));
        $fechaFin   = date('Y-m-d', strtotime((string) $request->input('fechafin')));
        $codCentro  = (string) $request->input('cod_centro');
        $codProceso = (string) $request->input('cod_proceso');
        $tipo       = (string) $request->input('tipo');

        if (in_array($tipo, ['PRT', 'CAS', 'UNI'], true) && $codProceso === 'NIN') {
            return response()->json(['success' => false, 'message' => 'Seleccione un Tipo Kardex válido.'], 422);
        }

        try {
            if (in_array($tipo, ['LIN', 'LIH', 'VER', 'VEH'], true)) {
                [$cenNorm, $procNorm] = $this->kc_normalizar_centro_proceso($codCentro, $codProceso);
                $empCen = $this->kc_nombre_emp_cen($codEmpr, $cenNorm);
                $filas  = $this->kc_sp_produccion_pl($codEmpr, $procNorm, $fechaIni, $fechaFin, $tipo);
                $pref   = in_array($tipo, ['LIN', 'LIH'], true) ? 'Produccion_Lineal' : 'Produccion_Vertical';

                return response()->json([
                    'success' => true,
                    'modo'    => 'PL',
                    'archivo' => "{$pref}_{$empCen}_{$procNorm}_{$fechaIni}_al_{$fechaFin}",
                    'data'    => $filas,
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            if ($codProceso === 'MATERIALESAUXILIARES') {
                $dataMat = $this->kc_obtener_mat_auxiliares($fechaIni, $codEmpr);

                return response()->json([
                    'success' => true,
                    'modo'    => 'MAT_AUX',
                    'archivo' => $dataMat['archivo'],
                    'data'    => $dataMat,
                ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            $dataKx = $this->kc_obtener_kardex_existencias($fechaIni, $fechaFin, $codEmpr, $codCentro, $codProceso);

            if (empty($dataKx['productos'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hay datos para exportar con los filtros seleccionados.',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'modo'    => 'KARDEX',
                'archivo' => $dataKx['archivo'],
                'data'    => $dataKx,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al exportar Kardex de Existencias', [
                'empresa_id'  => $codEmpr,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'tipo'        => $tipo,
                'cod_centro'  => $codCentro,
                'cod_proceso' => $codProceso,
                'error'       => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al exportar el Kardex de Existencias');
        }
    }

    /** Ruta de respaldo servidor (.xls con BOM UTF-8) para Kardex de Existencias. */
    public function actionDescargarKardexCascara(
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
                ->where('opcion_id', '=', '1CIX00000092')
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

        try {
            if ($codProceso === 'MATERIALESAUXILIARES') {
                $data   = $this->kc_obtener_mat_auxiliares($fIni, $codEmpr);
                $html   = View::make('pages.kardex_cascara.excel_mataux', $data)->render();
                $nombre = $data['archivo'] . '.xls';
            } else {
                $data   = $this->kc_obtener_kardex_existencias($fIni, $fFin, $codEmpr, $codCentro, $codProceso);
                $html   = View::make('pages.kardex_cascara.excel_kardex', $data)->render();
                $nombre = $data['archivo'] . '.xls';
            }

            $nombreLimpio = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $nombre);

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombreLimpio . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en descarga respaldo Kardex de Existencias', [
                'empresa_id'  => $codEmpr,
                'usuario_id'  => Session::get('usuario')->id ?? '',
                'cod_proceso' => $codProceso,
                'error'       => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', $this->pk_mensaje_error_seguro($e, 'Error al descargar el reporte de Kardex de Existencias.'));
        }
    }
}
