<?php

namespace App\Http\Controllers;

use App\Models\PlanContable;
use App\Traits\GeneralesTraits;
use App\Traits\PlanContableTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * PlanContableController
 * Opción: gestion-plan-contable (migrada desde el proyecto meta).
 * Tabla: WEB.cuentacontables
 */
class PlanContableController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use PlanContableTraits;

    /** Plan contable: pantalla principal. */
    public function actionListarPlanContable(string $idopcion, Request $request)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Plan Contable');

        $empresaId  = Session::get('empresa')->COD_EMPR;
        $arrayAnios = $this->pc_array_anio_cuentas_contable($empresaId);
        $anio       = (int) $request->input('anio', Carbon::now()->year);
        if (!isset($arrayAnios[$anio]) && !empty($arrayAnios)) {
            $anio = (int) max(array_keys($arrayAnios));
        }

        return View::make('pages.plan_contable.lista', [
            'listacuentacontable' => $this->pc_lista_cuentas_contable($empresaId, $anio),
            'combo_anio_pc'       => $arrayAnios,
            'anio'                => $anio,
            'idopcion'            => $idopcion,
        ]);
    }

    /** Tabla de cuentas (JSON para Tabulator) para recargar por AJAX. */
    public function actionAjaxListarPlanContable(Request $request)
    {
        $anio     = (int) $request->input('anio');
        $idopcion = $request->input('idopcion');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->pc_lista_cuentas_contable(Session::get('empresa')->COD_EMPR, $anio),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    /** Contenido del modal (alta 'A' o modificación 'M'). */
    public function actionAjaxConfiguracionPlanContable(Request $request)
    {
        $cuentaId = $request->input('cuenta_contable_id');
        $idopcion = $request->input('idopcion');
        $anio     = (int) $request->input('anio');
        $envio    = $request->input('envio') === 'M' ? 'M' : 'A';

        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos.'], 403);
        }

        $empresaId = Session::get('empresa')->COD_EMPR;

        if ($envio === 'M') {
            $cuenta = PlanContable::where('id', '=', $cuentaId)
                ->where('empresa_id', '=', $empresaId)
                ->first();
            if (!$cuenta) {
                return response()->json(['success' => false, 'message' => 'La cuenta no existe o no pertenece a la empresa activa.'], 404);
            }
            $nroCuentaSuperior = $this->pc_nro_cuenta_superior($cuenta, $empresaId, $anio);
        } else {
            $cuenta            = new PlanContable();
            $nroCuentaSuperior = '';
        }

        $arrayCuentas = $this->pc_array_nro_cuenta_nro_cuenta($empresaId, $anio);

        return View::make('pages.plan_contable.partials.modal', [
            'anio'                         => $anio,
            'idopcion'                     => $idopcion,
            'envio'                        => $envio,
            'cuenta_contable'              => $cuenta,
            'nro_cuenta_superior'          => $nroCuentaSuperior,
            'combo_clase'                  => $this->gn_combo_categoria('CONTABILIDAD_CLASE', 'SELECCIONE CLASE', '', $cuenta->clase_categoria_id),
            'combo_tipo_saldo'             => $this->gn_combo_categoria('CONTABILIDAD_TIPO_SALDO', 'SELECCIONE TIPO', '', $cuenta->tipo_saldo_categoria_id),
            'combo_tipo_cuenta'            => $this->gn_combo_categoria('CONTABILIDAD_TIPO_CUENTA', 'SELECCIONE TIPO', '', $cuenta->tipo_cuenta_categoria_id),
            'combo_tipo_cuenta_balance'    => $this->gn_combo_categoria('CONTABILIDAD_TIPO_CUENTA_BALANCE', 'SELECCIONE TIPO', '', $cuenta->tipo_cuenta_balance_id),
            'combo_tipo_cuenta_funcion'    => $this->gn_combo_categoria('CONTABILIDAD_TIPO_CUENTA_FUNCION', 'SELECCIONE TIPO', '', $cuenta->tipo_cuenta_funcion_id),
            'combo_tipo_cuenta_naturaleza' => $this->gn_combo_categoria('CONTABILIDAD_TIPO_CUENTA_NATURALEZA', 'SELECCIONE TIPO', '', $cuenta->tipo_cuenta_naturaleza_id),
            'combo_tipo_flujo_efectivo'    => $this->gn_combo_categoria('CONTABILIDAD_TIPO_FLUJO_EFECTIVO', 'SELECCIONE TIPO', '', $cuenta->tipo_flujo_efectivo_id),
            'combo_cuenta_tran_debe01'     => $this->gn_combo_array('DESTINO DEBE 01', '', $arrayCuentas),
            'combo_cuenta_tran_debe02'     => $this->gn_combo_array('DESTINO DEBE 02', '', $arrayCuentas),
            'combo_cuenta_tran_haber'      => $this->gn_combo_array('DESTINO HABER', '', $arrayCuentas),
            'combo_cuenta_superior'        => $this->gn_combo_array('CUENTA SUPERIOR', '', $arrayCuentas),
        ]);
    }

    /** Descarga del plan contable en Excel (tabla HTML .xls). */
    public function actionPlanContableExcel(Request $request)
    {
        set_time_limit(0);

        $anio     = (int) $request->input('anio');
        $idopcion = $request->input('idopcion');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return redirect()->back()->with('errorurl', 'No tiene autorización para ver aquí');
        }

        $empresa = Session::get('empresa');
        $lista   = $this->pc_lista_cuentas_contable($empresa->COD_EMPR, $anio);
        $nombre  = 'PLAN_CONTABLE_' . $anio . '(' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $empresa->NOM_EMPR) . ').xls';

        $html = View::make('pages.plan_contable.excel', [
            'listacuentacontable' => $lista,
            'anio'                => $anio,
        ])->render();

        return response("\xEF\xBB\xBF" . $html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
        ]);
    }

    /** Guarda la configuración de una cuenta (alta 'A' o modificación 'M'). */
    public function actionGuardarConfiguracionPlanContable(string $idopcion, Request $request)
    {
        $envio = $request->input('envio') === 'M' ? 'M' : 'A';

        if ($this->user_url($idopcion, $envio === 'M' ? 'modificar' : 'anadir') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para esta acción.'], 403);
        }

        $request->validate([
            'des_cuenta'    => 'required|string|max:255',
            'clase_id'      => 'required',
            'tiposaldo_id'  => 'required',
            'tipocuenta_id' => 'required',
            'nro_cuenta'    => $envio === 'A' ? 'required|string|max:20' : 'nullable',
        ], [
            'des_cuenta.required'    => 'La descripción de la cuenta es obligatoria.',
            'clase_id.required'      => 'Seleccione la clase.',
            'tiposaldo_id.required'  => 'Seleccione el tipo de saldo.',
            'tipocuenta_id.required' => 'Seleccione el tipo de cuenta.',
            'nro_cuenta.required'    => 'El número de cuenta es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $anio      = (int) $request->input('anio');
        $ahora     = Carbon::now()->format('Ymd H:i:s');
        $usuarioId = Session::get('usuario')->id;
        $superior  = $this->pc_id_cuenta_superior($request->input('cuenta_contable_superior'), $empresaId, $anio);

        DB::beginTransaction();
        try {
            if ($envio === 'M') {
                $cuenta = PlanContable::where('id', '=', $request->input('cuenta_contable_id'))
                    ->where('empresa_id', '=', $empresaId)
                    ->first();
                if (!$cuenta) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'La cuenta no existe o no pertenece a la empresa activa.'], 404);
                }
                $cuenta->usuario_mod = $usuarioId;
                $cuenta->fecha_mod   = $ahora;
            } else {
                $nroCuenta = trim($request->input('nro_cuenta'));
                $existe = PlanContable::where('empresa_id', $empresaId)->where('anio', $anio)
                    ->where('nro_cuenta', $nroCuenta)->where('activo', 1)->exists();
                if ($existe) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'El número de cuenta ya existe para este año.'], 422);
                }

                $cuenta = new PlanContable();
                $cuenta->id           = $this->gn_crear_id_maestra('WEB.cuentacontables', 'id');
                $cuenta->anio         = $anio;
                $cuenta->nro_cuenta   = $nroCuenta;
                $cuenta->nivel        = strlen($nroCuenta);
                $cuenta->orden        = PlanContable::where('empresa_id', $empresaId)->where('anio', $anio)->where('activo', 1)->count() + 1;
                $cuenta->empresa_id   = $empresaId;
                $cuenta->activo       = 1;
                $cuenta->usuario_crea = $usuarioId;
                $cuenta->fecha_crea   = $ahora;
                $cuenta->cuenta_contable_transferencia_debe    = '';
                $cuenta->transferencia_debe_porcentaje         = 0;
                $cuenta->cuenta_contable_transferencia_debe02  = '';
                $cuenta->transferencia_debe02_porcentaje       = 0;
                $cuenta->cuenta_contable_transferencia_haber   = '';
                $cuenta->cuenta_contable_transferencia_debe03  = '';
                $cuenta->transferencia_debe03_porcentaje       = 0;
            }

            $cuenta->nombre                      = trim($request->input('des_cuenta'));
            $cuenta->clase_categoria_id          = $request->input('clase_id');
            $cuenta->tipo_saldo_categoria_id     = $request->input('tiposaldo_id');
            $cuenta->tipo_cuenta_categoria_id    = $request->input('tipocuenta_id');
            $cuenta->codigo_migracion            = $request->input('codigo_migracion');
            $cuenta->cuenta_contable_superior_id = $superior;
            $cuenta->tipo_cuenta_balance_id      = $request->input('tipocuenta_balance_id');
            $cuenta->tipo_cuenta_funcion_id      = $request->input('tipocuenta_funcion_id');
            $cuenta->tipo_cuenta_naturaleza_id   = $request->input('tipocuenta_naturaleza_id');
            $cuenta->tipo_flujo_efectivo_id      = $request->input('tipoflujo_efectivo_id');
            $cuenta->save();

            $this->pc_reordenar_plan_contable($anio, $empresaId);

            // Replicar automáticamente entre Internacional (IACHEM0000010394) y Comercial (IACHEM0000007086)
            $paresReplica = [
                'IACHEM0000010394' => 'IACHEM0000007086',
                'IACHEM0000007086' => 'IACHEM0000010394',
            ];
            if (isset($paresReplica[$empresaId])) {
                $empresaReplica  = $paresReplica[$empresaId];
                $superiorReplica = $this->pc_id_cuenta_superior($request->input('cuenta_contable_superior'), $empresaReplica, $anio);

                $cuentaReplica = PlanContable::where('empresa_id', $empresaReplica)
                    ->where('anio', $anio)
                    ->where('nro_cuenta', $cuenta->nro_cuenta)
                    ->where('activo', 1)
                    ->first();

                if ($cuentaReplica) {
                    $cuentaReplica->usuario_mod = $usuarioId;
                    $cuentaReplica->fecha_mod   = $ahora;
                } else {
                    $cuentaReplica = new PlanContable();
                    $cuentaReplica->id           = $this->gn_crear_id_maestra('WEB.cuentacontables', 'id');
                    $cuentaReplica->anio         = $anio;
                    $cuentaReplica->nro_cuenta   = $cuenta->nro_cuenta;
                    $cuentaReplica->nivel        = $cuenta->nivel;
                    $cuentaReplica->orden        = PlanContable::where('empresa_id', $empresaReplica)->where('anio', $anio)->where('activo', 1)->count() + 1;
                    $cuentaReplica->empresa_id   = $empresaReplica;
                    $cuentaReplica->activo       = 1;
                    $cuentaReplica->usuario_crea = $usuarioId;
                    $cuentaReplica->fecha_crea   = $ahora;
                    $cuentaReplica->cuenta_contable_transferencia_debe   = '';
                    $cuentaReplica->transferencia_debe_porcentaje        = 0;
                    $cuentaReplica->cuenta_contable_transferencia_debe02 = '';
                    $cuentaReplica->transferencia_debe02_porcentaje      = 0;
                    $cuentaReplica->cuenta_contable_transferencia_haber  = '';
                    $cuentaReplica->cuenta_contable_transferencia_debe03 = '';
                    $cuentaReplica->transferencia_debe03_porcentaje      = 0;
                }

                $cuentaReplica->nombre                      = $cuenta->nombre;
                $cuentaReplica->clase_categoria_id          = $cuenta->clase_categoria_id;
                $cuentaReplica->tipo_saldo_categoria_id     = $cuenta->tipo_saldo_categoria_id;
                $cuentaReplica->tipo_cuenta_categoria_id    = $cuenta->tipo_cuenta_categoria_id;
                $cuentaReplica->codigo_migracion            = $cuenta->codigo_migracion;
                $cuentaReplica->cuenta_contable_superior_id = $superiorReplica;
                $cuentaReplica->tipo_cuenta_balance_id      = $cuenta->tipo_cuenta_balance_id;
                $cuentaReplica->tipo_cuenta_funcion_id      = $cuenta->tipo_cuenta_funcion_id;
                $cuentaReplica->tipo_cuenta_naturaleza_id   = $cuenta->tipo_cuenta_naturaleza_id;
                $cuentaReplica->tipo_flujo_efectivo_id      = $cuenta->tipo_flujo_efectivo_id;
                $cuentaReplica->save();

                $this->pc_reordenar_plan_contable($anio, $empresaReplica);
            }

            DB::commit();

            $msgReplica = isset($paresReplica[$empresaId])
                ? ' (replicada también en ' . ($empresaId === 'IACHEM0000010394' ? 'Comercial' : 'Internacional') . ')'
                : '';

            return response()->json([
                'success' => true,
                'message' => 'Cuenta Contable ' . $cuenta->nombre . ($envio === 'M' ? ' modificada' : ' registrada') . ' con éxito' . $msgReplica . '.',
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando cuenta contable', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'envio'      => $envio,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo guardar la cuenta contable');
        }
    }

    /** Guarda las cuentas destino (debe 01/02, haber) de una cuenta. */
    public function actionGuardarComprasPlanContable(string $idopcion, Request $request)
    {
        if ($this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar registros.'], 403);
        }

        $request->validate([
            'cuenta_contable_id'            => 'required|string',
            'cuenta_contable_por_debe01_id' => 'nullable|numeric|min:0|max:100',
            'cuenta_contable_por_debe02_id' => 'nullable|numeric|min:0|max:100',
        ], [
            'cuenta_contable_por_debe01_id.numeric' => 'El porcentaje Debe 01 debe ser numérico.',
            'cuenta_contable_por_debe01_id.max'     => 'El porcentaje Debe 01 no puede superar 100%.',
            'cuenta_contable_por_debe02_id.numeric' => 'El porcentaje Debe 02 debe ser numérico.',
            'cuenta_contable_por_debe02_id.max'     => 'El porcentaje Debe 02 no puede superar 100%.',
        ]);

        $porDebe01 = (float) ($request->input('cuenta_contable_por_debe01_id') ?: 0);
        $porDebe02 = (float) ($request->input('cuenta_contable_por_debe02_id') ?: 0);
        if (($porDebe01 + $porDebe02) > 100) {
            return response()->json([
                'success' => false,
                'message' => 'La suma de porcentajes Debe 01 y Debe 02 no puede superar el 100%.',
            ], 422);
        }

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;

        DB::beginTransaction();
        try {
            $cuenta = PlanContable::where('id', '=', $request->input('cuenta_contable_id'))
                ->where('empresa_id', '=', $empresaId)
                ->first();
            if (!$cuenta) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'La cuenta no existe o no pertenece a la empresa activa.'], 404);
            }

            $cuenta->cuenta_contable_transferencia_debe   = $request->input('cuenta_contable_tran_debe01_id') ?? '';
            $cuenta->transferencia_debe_porcentaje        = $porDebe01;
            $cuenta->cuenta_contable_transferencia_debe02 = $request->input('cuenta_contable_tran_debe02_id') ?? '';
            $cuenta->transferencia_debe02_porcentaje      = $porDebe02;
            $cuenta->cuenta_contable_transferencia_haber  = $request->input('cuenta_contable_tran_haber_id') ?? '';
            $cuenta->fecha_mod   = Carbon::now()->format('Ymd H:i:s');
            $cuenta->usuario_mod = $usuarioId;
            $cuenta->save();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Cuentas destino de ' . $cuenta->nombre . ' guardadas con éxito.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error guardando cuentas destino', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'cuenta_id'  => $request->input('cuenta_contable_id'),
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudieron guardar las cuentas destino');
        }
    }

    /** Opciones de cuentas por nivel (JSON {id: "nro - nombre"}). */
    public function actionAjaxComboCuentaContableNivel(Request $request)
    {
        $anio   = (int) $request->input('anio', Carbon::now()->year);
        $nivel  = $request->input('nivel');
        $cuenta = $this->pc_array_nro_cuentas_nombre_xnivel(Session::get('empresa')->COD_EMPR, $nivel, $anio);

        return response()->json([
            'success' => true,
            'options' => $this->gn_combo_array('Seleccione cuenta contable', '', $cuenta),
        ]);
    }
}
