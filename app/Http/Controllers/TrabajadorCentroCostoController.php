<?php

namespace App\Http\Controllers;

use App\Models\CargoPlanilla;
use App\Traits\GeneralesTraits;
use App\Traits\TrabajadorCentroCostoTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * TrabajadorCentroCostoController
 * Opción: gestion-trabajador-centro-costo (migrada desde PlanillaController de meta).
 * Incluye también:
 *  - gestion-configuracion-centro-costo-trabajador/{idopcion}/{idperiodo}
 *  - ajax-modificar-cargos-masivo
 */
class TrabajadorCentroCostoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use TrabajadorCentroCostoTraits;

    /** Pantalla principal: Lista de Trabajadores y Distribución de Costo / Gasto. */
    public function actionListarTrabajador(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Lista de Trabajadores - Centro de Costo');

        $codEmprOsiris    = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaPlanilla  = $this->tcc_planilla_cod_empresa($codEmprOsiris);
        $listaTrabajadores = [];

        try {
            $listaTrabajadores = $this->tcc_listar_trabajadores($empresaPlanilla);
        } catch (\Throwable $e) {
            Log::error('Error cargando lista de trabajadores centro de costo', [
                'empresa_id'          => $codEmprOsiris,
                'empresa_planilla_id' => $empresaPlanilla,
                'error'               => $e->getMessage(),
            ]);
        }

        $combosFiltros = $this->tcc_combos_filtros_trabajadores($listaTrabajadores);

        return View::make('pages.trabajador_centro_costo.lista', [
            'idopcion'            => $idopcion,
            'listatrabajadores'   => $listaTrabajadores,
            'resumen'             => $this->tcc_resumen_trabajadores($listaTrabajadores),
            'combo_estado'        => $combosFiltros['estados'],
            'combo_sede'          => $combosFiltros['sedes'],
            'combo_centro_costo'  => $combosFiltros['ccostos'],
            'combo_grupo_cc'      => $combosFiltros['grupos'],
            'tiene_empresa_pla'   => ($empresaPlanilla !== ''),
        ]);
    }

    /** Recarga AJAX JSON de la lista de trabajadores para Tabulator. */
    public function actionAjaxListarTrabajador(Request $request)
    {
        $idopcion = trim((string) $request->input('idopcion', ''));
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para consultar trabajadores.'], 403);
        }

        $codEmprOsiris   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaPlanilla = $this->tcc_planilla_cod_empresa($codEmprOsiris);

        try {
            $lista = $this->tcc_listar_trabajadores($empresaPlanilla);

            return response()->json([
                'success' => true,
                'data'    => $lista,
                'resumen' => $this->tcc_resumen_trabajadores($lista),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error AJAX listando trabajadores centro de costo', [
                'empresa_id'          => $codEmprOsiris,
                'empresa_planilla_id' => $empresaPlanilla,
                'usuario_id'          => Session::get('usuario')->id ?? '',
                'error'               => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudo obtener la lista de trabajadores');
        }
    }

    /** Pantalla de Configuración Centro Costo por Trabajador para un periodo contable. */
    public function actionConfiguracionCentroCostoTrabajador(string $idopcion, string $idperiodo)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        $codEmprOsiris   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaPlanilla = $this->tcc_planilla_cod_empresa($codEmprOsiris);
        $periodo         = $this->tcc_obtener_periodo_contable($idperiodo, $codEmprOsiris);

        if (!$periodo) {
            return redirect('/bienvenido')->with('errorurl', 'El periodo seleccionado no existe o no pertenece a la empresa activa.');
        }

        View::share('titulo', 'Configuración Centro Costo por Trabajador - ' . trim((string) $periodo->TXT_NOMBRE));

        $datosPlanilla = [];
        $combosMasivos = ['distribucion' => ['' => 'SELECCIONE OPCION'], 'grupo' => ['' => 'SELECCIONE OPCION']];

        try {
            $datosPlanilla = $this->tcc_listar_configuracion_periodo($periodo, $empresaPlanilla);
            $combosMasivos = $this->tcc_combos_edicion_masiva();
        } catch (\Throwable $e) {
            Log::error('Error cargando configuración centro costo por trabajador', [
                'empresa_id'          => $codEmprOsiris,
                'empresa_planilla_id' => $empresaPlanilla,
                'periodo_id'          => $idperiodo,
                'error'               => $e->getMessage(),
            ]);
        }

        $combosFiltros = $this->tcc_combos_filtros_configuracion($datosPlanilla);

        return View::make('pages.trabajador_centro_costo.configuracion_periodo', [
            'idopcion'           => $idopcion,
            'idperiodo'          => trim($idperiodo),
            'periodo'            => $periodo,
            'datosplanilla'      => $datosPlanilla,
            'combo_distribucion' => $combosMasivos['distribucion'],
            'combo_grupo'        => $combosMasivos['grupo'],
            'combo_filtro_cargo' => $combosFiltros['cargos'],
            'combo_filtro_cc'    => $combosFiltros['centros'],
            'combo_filtro_grupo' => $combosFiltros['grupos'],
        ]);
    }

    /** Recarga AJAX JSON de la configuración de trabajadores por periodo sin recargar toda la página. */
    public function actionAjaxListarConfiguracionPeriodo(Request $request)
    {
        $idopcion  = trim((string) $request->input('idopcion', ''));
        $idperiodo = trim((string) $request->input('idperiodo', ''));

        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para ver esta configuración.'], 403);
        }

        $codEmprOsiris   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaPlanilla = $this->tcc_planilla_cod_empresa($codEmprOsiris);
        $periodo         = $this->tcc_obtener_periodo_contable($idperiodo, $codEmprOsiris);

        if (!$periodo) {
            return response()->json(['success' => false, 'message' => 'Periodo contable no encontrado en la empresa activa.'], 404);
        }

        try {
            $datos = $this->tcc_listar_configuracion_periodo($periodo, $empresaPlanilla);

            return response()->json([
                'success' => true,
                'data'    => $datos,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error AJAX en configuración centro costo trabajador', [
                'empresa_id' => $codEmprOsiris,
                'periodo_id' => $idperiodo,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al recargar la lista del periodo');
        }
    }

    /** Modificación masiva de Centro de Costo (distribución) y Grupo Centro Costo por Cargo en BDPLAINDUMOL. */
    public function actionModificarCargosMasivo(Request $request)
    {
        $idopcion = trim((string) $request->input('idopcion', ''));
        if ($idopcion !== '' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json(['success' => false, 'message' => 'No tiene permisos para modificar cargos.'], 403);
        }

        $request->validate([
            'cargos_ids'         => 'required|array|min:1',
            'cargos_ids.*'       => 'required|string|max:250',
            'distribucion'       => 'nullable|string|max:150',
            'grupo_centro_costo' => 'nullable|string|max:150',
        ], [
            'cargos_ids.required' => 'Por favor, seleccione al menos un trabajador.',
            'cargos_ids.min'      => 'Por favor, seleccione al menos un trabajador.',
        ]);

        $distribucion      = trim((string) $request->input('distribucion', ''));
        $grupoCentroCosto  = trim((string) $request->input('grupo_centro_costo', ''));
        $cargosDescripciones = array_values(array_unique(array_filter(array_map(
            fn($c) => trim((string) $c),
            (array) $request->input('cargos_ids', [])
        ))));

        if ($distribucion === '' && $grupoCentroCosto === '') {
            return response()->json([
                'success' => false,
                'message' => 'Seleccione al menos un Centro de Costo (Distribución) o un Grupo Centro Costo para actualizar.',
            ], 422);
        }

        $codEmprOsiris   = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $empresaPlanilla = $this->tcc_planilla_cod_empresa($codEmprOsiris);
        $usuarioId       = trim((string) (Session::get('usuario')->id ?? ''));

        if ($empresaPlanilla === '') {
            return response()->json([
                'success' => false,
                'message' => 'La empresa en sesión no tiene una empresa equivalente configurada en Planillas.',
            ], 422);
        }

        $camposActualizar = [
            'ctrl_user_up' => $usuarioId,
            'ctrl_date_up' => Carbon::now()->format('Ymd H:i:s'),
        ];
        if ($distribucion !== '') {
            $camposActualizar['distribucion'] = $distribucion;
        }
        if ($grupoCentroCosto !== '') {
            $camposActualizar['grupo_centro_costo'] = $grupoCentroCosto;
        }

        $connPla = DB::connection('sqlsrv_p');
        $connPla->beginTransaction();
        try {
            // Aislamiento multi-empresa obligatorio: filtrar por codempresa de la sesión activa
            $afectados = CargoPlanilla::whereIn('descripcion', $cargosDescripciones)
                ->where('codempresa', '=', $empresaPlanilla)
                ->update($camposActualizar);

            $connPla->commit();

            return response()->json([
                'success'   => true,
                'result'    => 'ok',
                'afectados' => $afectados,
                'message'   => 'Cargos actualizados correctamente (' . count($cargosDescripciones) . ' cargo(s) procesado(s)).',
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            $connPla->rollBack();
            throw $e;
        } catch (\Throwable $e) {
            $connPla->rollBack();
            Log::error('Error modificando cargos masivo en Planillas', [
                'empresa_id'          => $codEmprOsiris,
                'empresa_planilla_id' => $empresaPlanilla,
                'usuario_id'          => $usuarioId,
                'cargos'              => $cargosDescripciones,
                'error'               => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'No se pudieron actualizar los cargos seleccionados');
        }
    }
}
