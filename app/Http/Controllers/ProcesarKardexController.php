<?php

namespace App\Http\Controllers;

use App\Models\ProcesarKardex;
use App\Services\ProcesarKardexProcessManager;
use App\Traits\GeneralesTraits;
use App\Traits\ProcesarKardex\CostoCascaraTraits;
use App\Traits\ProcesarKardex\EmpresaAutorizacionTrait;
use App\Traits\ProcesarKardex\GestionHistoricoKardexTrait;
use App\Traits\ProcesarKardex\KardexGastosVinculadosTraits;
use App\Traits\ProcesarKardex\KardexTransferenciaLocalTraits;
use App\Traits\ProcesarKardex\KardexTransitoTemporalTraits;
use App\Traits\ProcesarKardex\ProcesarKardexHelpersTrait;
use App\Traits\ProcesarKardex\ProcesarKardexMotorTrait;
use App\Traits\ProcesarKardex\ValidacionCuentasPTTrait;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * ProcesarKardexController
 * Opción: gestion-procesar-kardex (migrada desde ProcesarKardexController de meta).
 */
class ProcesarKardexController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use EmpresaAutorizacionTrait;
    use ProcesarKardexHelpersTrait;
    use GestionHistoricoKardexTrait;
    use ValidacionCuentasPTTrait;
    use CostoCascaraTraits;
    use KardexGastosVinculadosTraits;
    use KardexTransferenciaLocalTraits;
    use KardexTransitoTemporalTraits;
    use ProcesarKardexMotorTrait;

    private const OPCION_ID = '1CIX00000336';

    /** Verifica permiso sobre la opción 1CIX00000336 (con o sin hash $idopcion). */
    private function pk_verificar_acceso(string $permiso = 'ver', ?string $idopcion = null, bool $esAjax = false)
    {
        if (!empty($idopcion) && $idopcion !== 'opcion') {
            $res = $this->user_url($idopcion, $permiso);
            if ($res === 'true') {
                return 'true';
            }
            return $esAjax
                ? response()->json(['success' => false, 'message' => 'No tiene autorización para ' . $permiso . ' en esta opción.'], 403)
                : $res;
        }

        $usuario = Session::get('usuario');
        if (!$usuario) {
            return $esAjax
                ? response()->json(['success' => false, 'message' => 'Sesión expirada.'], 401)
                : redirect('/login');
        }

        $tiene = DB::table('WEB.rolopciones')
            ->where('opcion_id', '=', self::OPCION_ID)
            ->where('rol_id', '=', $usuario->rol_id)
            ->where(strtolower($permiso), '=', 1)
            ->exists();

        if (!$tiene) {
            return $esAjax
                ? response()->json(['success' => false, 'message' => 'No tiene autorización para ' . $permiso . ' en esta opción.'], 403)
                : redirect()->back()->with('errorurl', 'No tiene autorización para ' . $permiso . ' aquí');
        }

        return 'true';
    }

    /** Vista principal de Procesar Kardex. */
    public function actionListarView(string $idopcion = 'opcion')
    {
        $acceso = $this->pk_verificar_acceso('ver', $idopcion, false);
        if ($acceso !== 'true') {
            return $acceso;
        }

        View::share('titulo', 'Procesar Kardex');

        $empresas = [
            'TOD'              => 'TODAS LAS EMPRESAS',
            'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.',
            'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.',
        ];

        $centros = [
            'TOD'              => 'TODOS LOS CENTROS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA',
        ];

        $meses = [
            1  => 'Enero',
            2  => 'Febrero',
            3  => 'Marzo',
            4  => 'Abril',
            5  => 'Mayo',
            6  => 'Junio',
            7  => 'Julio',
            8  => 'Agosto',
            9  => 'Setiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
        ];

        $anios       = [];
        $currentYear = (int) date('Y');
        for ($y = $currentYear; $y >= 2022; $y--) {
            $anios[$y] = $y;
        }

        $mesActual  = (int) date('n');
        $codEmprSel = Session::get('empresa') ? (string) Session::get('empresa')->COD_EMPR : 'TOD';

        $totalProcesos = ProcesarKardex::count();
        $exitosos      = ProcesarKardex::where('estado', 'EXITOSO')->count();
        $fallidos      = ProcesarKardex::where('estado', 'FALLIDO')->count();
        $ultimoProceso = ProcesarKardex::orderBy('id', 'desc')->first();

        return View::make('pages.procesar_kardex.lista', [
            'idopcion'      => $idopcion,
            'empresas'      => $empresas,
            'centros'       => $centros,
            'meses'         => $meses,
            'anios'         => $anios,
            'mesActual'     => $mesActual,
            'anioActual'    => $currentYear,
            'cod_empr_sel'  => $codEmprSel,
            'totalProcesos' => $totalProcesos,
            'exitosos'      => $exitosos,
            'fallidos'      => $fallidos,
            'ultimoProceso' => $ultimoProceso,
        ]);
    }

    /** Retorna la lista histórica de procesos en JSON para Tabulator. */
    public function actionListarHistorico(Request $request)
    {
        $acceso = $this->pk_verificar_acceso('ver', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        $request->validate([
            'cod_empr'     => 'nullable|string|max:30',
            'cod_centro'   => 'nullable|string|max:30',
            'anio'         => ['nullable', 'regex:/^(TOD|\d{4})$/'],
            'mes'          => ['nullable', 'regex:/^(TOD|0?[1-9]|1[0-2])$/'],
            'estado'       => 'nullable|in:TOD,EN_PROCESO,EXITOSO,FALLIDO',
            'tipo_proceso' => 'nullable|in:TOD,COMPLETO,CASCARA,MAQUILAS',
        ]);

        try {
            $query = ProcesarKardex::orderBy('id', 'desc')
                ->empresa($request->input('cod_empr'))
                ->centro($request->input('cod_centro'))
                ->anio($request->input('anio'))
                ->mes($request->input('mes'))
                ->estado($request->input('estado'));

            $tipoProceso = $request->input('tipo_proceso');
            if (!empty($tipoProceso) && $tipoProceso !== 'TOD') {
                $query->where('tipo_proceso', $tipoProceso);
            }

            $historicos = $query->take(150)->get();

            return response()->json([
                'success' => true,
                'message' => 'Histórico obtenido exitosamente.',
                'data'    => $historicos,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al listar histórico de Procesar Kardex', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al obtener el histórico');
        }
    }

    /** Obtiene el detalle de un proceso histórico específico. */
    public function actionObtenerDetalle($id, Request $request)
    {
        $acceso = $this->pk_verificar_acceso('ver', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        try {
            $proceso = ProcesarKardex::findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Detalle recuperado correctamente.',
                'data'    => $proceso,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró el registro solicitado.',
                'data'    => null,
            ], 404);
        }
    }

    /** Inicia y despacha el procesamiento de Kardex en segundo plano (Artisan CLI). */
    public function actionEjecutarProceso(Request $request)
    {
        $acceso = $this->pk_verificar_acceso('anadir', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        $request->validate([
            'cod_empr'     => 'required|string|max:30',
            'anio'         => 'required|integer|min:2022|max:2100',
            'mes'          => 'required|integer|min:1|max:12',
            'cod_centro'   => 'nullable|string|max:30',
            'tipo_proceso' => 'nullable|in:COMPLETO,CASCARA,MAQUILAS',
        ], [
            'cod_empr.required' => 'Debe seleccionar una empresa.',
            'anio.required'     => 'Debe indicar el año.',
            'mes.required'      => 'Debe seleccionar un mes válido entre 1 y 12.',
        ]);

        $codEmpr     = (string) $request->input('cod_empr');
        $anio        = (int) $request->input('anio');
        $mes         = (int) $request->input('mes');
        $codCentro   = trim((string) $request->input('cod_centro', 'TOD')) ?: 'TOD';
        $tipoProceso = (string) $request->input('tipo_proceso', 'COMPLETO');

        $accesoEmpr = $this->pk_validar_acceso_empresa($codEmpr, true, false);
        if ($accesoEmpr !== 'true') {
            return $accesoEmpr;
        }

        $empresasNombres = [
            'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.',
            'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.',
        ];
        $centrosNombres = [
            'TOD'              => 'TODOS LOS CENTROS',
            'CEN0000000000001' => 'CHICLAYO',
            'CEN0000000000004' => 'RIOJA',
            'CEN0000000000006' => 'BELLAVISTA',
            'CEN0000000000002' => 'LIMA',
        ];

        $enEjecucion = ProcesarKardex::where('estado', 'EN_PROCESO')->orderBy('id', 'desc')->first();
        if ($enEjecucion) {
            return response()->json([
                'success' => false,
                'message' => "Ya existe un proceso de Kardex en ejecución (#{$enEjecucion->id} para {$enEjecucion->nom_empr} - Periodo {$enEjecucion->anio}/" . str_pad((string) $enEjecucion->mes, 2, '0', STR_PAD_LEFT) . '). Por favor espere a que finalice.',
                'data'    => $enEjecucion,
            ]);
        }

        $nomEmpr   = ($codEmpr === 'TOD') ? 'TODAS (COMERCIAL E INTERNACIONAL)' : ($empresasNombres[$codEmpr] ?? $codEmpr);
        $nomCentro = $centrosNombres[$codCentro] ?? $codCentro;
        $fechaIni  = date('Y-m-01', strtotime("{$anio}-{$mes}-01"));
        $fechaFin  = date('Y-m-t', strtotime("{$anio}-{$mes}-01"));

        $usuario = Session::get('usuario');
        if (!$usuario || empty($usuario->id)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesión de usuario inválida o expirada. Inicie sesión nuevamente.',
            ], 401);
        }
        $codUsuario = (string) $usuario->id;
        $nomUsuario = (string) ($usuario->nombre ?? $usuario->name ?? $codUsuario);

        $descTipo = ($tipoProceso === 'COMPLETO')
            ? 'Completo (Cáscara y Maquilas)'
            : (($tipoProceso === 'CASCARA') ? 'Solo Cáscara' : 'Solo Maquilas');
        if ($codCentro !== 'TOD') {
            $descTipo .= " - Centro: {$nomCentro}";
        }

        try {
            $historico = ProcesarKardex::create([
                'cod_empr'          => $codEmpr,
                'nom_empr'          => $nomEmpr,
                'cod_centro'        => $codCentro,
                'nom_centro'        => $nomCentro,
                'anio'              => $anio,
                'mes'               => $mes,
                'fecha_ini'         => $fechaIni,
                'fecha_fin'         => $fechaFin,
                'tipo_proceso'      => $tipoProceso,
                'estado'            => 'EN_PROCESO',
                'etapa_fallo'       => 'INICIO',
                'mensaje'           => "Proceso en cola de ejecución en segundo plano [{$descTipo}]...",
                'motivo_error'      => null,
                'registros_cascara' => 0,
                'registros_maquila' => 0,
                'tiempo_segundos'   => 0,
                'cod_usuario'       => $codUsuario,
                'nom_usuario'       => $nomUsuario,
                'fecha_inicio'      => Carbon::now(),
            ]);

            // Despachar comando Artisan desacoplado usando el binario PHP 8.3 actual
            $php = PHP_BINARY;
            if (!file_exists($php) || stripos($php, 'php') === false) {
                $php = 'php';
            }
            $artisan = base_path('artisan');
            $logPath = storage_path('logs/kardex_cmd_' . $historico->id . '.log');

            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                $cmd = 'cmd /c start /B "" "' . $php . '" "' . $artisan . '" kardex:procesar-fondo ' . (int) $historico->id . ' > "' . $logPath . '" 2>&1';
                pclose(popen($cmd, 'r'));
            } else {
                $cmd = '"' . $php . '" "' . $artisan . '" kardex:procesar-fondo ' . (int) $historico->id . ' > "' . $logPath . '" 2>&1 &';
                exec($cmd);
            }

            return response()->json([
                'success' => true,
                'message' => "Proceso de Kardex (#{$historico->id}) iniciado en segundo plano. Puede navegar libremente sin interrumpirlo.",
                'data'    => $historico,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error al despachar proceso kardex en segundo plano', [
                'empresa_id' => $codEmpr,
                'usuario_id' => $codUsuario,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al despachar el proceso en segundo plano');
        }
    }

    /** Consulta si existe un proceso activo (EN_PROCESO). */
    public function actionConsultarProcesoActivo(Request $request)
    {
        $acceso = $this->pk_verificar_acceso('ver', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        try {
            $activo = ProcesarKardex::where('estado', 'EN_PROCESO')->orderBy('id', 'desc')->first();

            return response()->json([
                'success' => true,
                'message' => $activo ? 'Hay un proceso en ejecución.' : 'No hay procesos activos.',
                'data'    => $activo,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            return $this->gn_error_respuesta($e, 'Error al consultar proceso activo');
        }
    }

    /** Elimina un registro del histórico. */
    public function actionEliminarHistorico($id, Request $request)
    {
        $acceso = $this->pk_verificar_acceso('modificar', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        try {
            $registro = ProcesarKardex::findOrFail($id);

            $accesoEmpr = $this->pk_validar_acceso_empresa((string) $registro->cod_empr, true, true);
            if ($accesoEmpr !== 'true') {
                return $accesoEmpr;
            }

            $registro->delete();

            return response()->json([
                'success' => true,
                'message' => 'Registro de histórico eliminado exitosamente.',
                'data'    => null,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error al eliminar histórico de Procesar Kardex', ['id' => $id, 'error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'No se pudo eliminar el registro');
        }
    }

    /** Valida y concilia compras de Arroz Cáscara (Cuenta 241111 / ruta histórica 201111). */
    public function actionAjaxValidarComprasCuenta201111(Request $request)
    {
        set_time_limit(0);
        $acceso = $this->pk_verificar_acceso('ver', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        $request->validate([
            'cod_empr'  => 'nullable|string|max:30',
            'anio'      => 'nullable|integer|min:2020|max:2100',
            'mes'       => 'nullable|integer|min:1|max:12',
            'fecha_ini' => 'nullable|date',
            'fecha_fin' => 'nullable|date',
        ]);

        try {
            $codEmpr  = (string) $request->input('cod_empr', 'IACHEM0000007086');
            $anio     = (int) $request->input('anio', date('Y'));
            $mes      = (int) $request->input('mes', date('m'));
            $fechaIni = (string) ($request->input('fecha_ini') ?: date('Y-m-01', strtotime("{$anio}-{$mes}-01")));
            $fechaFin = (string) ($request->input('fecha_fin') ?: date('Y-m-t', strtotime("{$anio}-{$mes}-01")));

            $empresas = ($codEmpr === 'TOD')
                ? ['IACHEM0000007086', 'IACHEM0000010394']
                : [$codEmpr];

            $empresasNombres = [
                'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.',
                'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.',
            ];

            $resultadosEmpresas = [];
            foreach ($empresas as $emp) {
                $conciliacion             = $this->ConciliarComprasCuenta201111($emp, $fechaIni, $fechaFin);
                $conciliacion['cod_empr'] = $emp;
                $conciliacion['nom_empr'] = $empresasNombres[$emp] ?? $emp;
                $resultadosEmpresas[$emp] = $conciliacion;
            }

            $html = View::make('pages.procesar_kardex.partials.modal_conciliacion_201111', [
                'resultados' => $resultadosEmpresas,
                'anio'       => $anio,
                'mes'        => $mes,
                'fecha_ini'  => $fechaIni,
                'fecha_fin'  => $fechaFin,
                'cod_empr'   => $codEmpr,
            ])->render();

            return response()->json([
                'success' => true,
                'message' => 'Conciliación de compras generada exitosamente.',
                'data'    => [
                    'html'       => $html,
                    'resultados' => $resultadosEmpresas,
                ],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en validación compras Cáscara (241111)', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al conciliar compras');
        }
    }

    /** Valida y concilia las 5 cuentas de Producto Terminado (201111, 201113, 261111, 261112 y Clase 90). */
    public function actionAjaxValidarCuentasPT(Request $request)
    {
        set_time_limit(0);
        $acceso = $this->pk_verificar_acceso('ver', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        $request->validate([
            'cod_empr'  => 'nullable|string|max:30',
            'anio'      => 'nullable|integer|min:2020|max:2100',
            'mes'       => 'nullable|integer|min:1|max:12',
            'fecha_ini' => 'nullable|date',
            'fecha_fin' => 'nullable|date',
        ]);

        try {
            $codEmpr  = (string) $request->input('cod_empr', 'IACHEM0000007086');
            $anio     = (int) $request->input('anio', date('Y'));
            $mes      = (int) $request->input('mes', date('m'));
            $fechaIni = (string) ($request->input('fecha_ini') ?: date('Y-m-01', strtotime("{$anio}-{$mes}-01")));
            $fechaFin = (string) ($request->input('fecha_fin') ?: date('Y-m-t', strtotime("{$anio}-{$mes}-01")));

            $empresas = ($codEmpr === 'TOD')
                ? ['IACHEM0000007086', 'IACHEM0000010394']
                : [$codEmpr];

            $empresasNombres = [
                'IACHEM0000007086' => 'INDUAMERICA COMERCIAL S.A.C.',
                'IACHEM0000010394' => 'INDUAMERICA INTERNACIONAL S.A.C.',
            ];

            $resultadosEmpresas = [];
            foreach ($empresas as $emp) {
                $nomEmpr = $empresasNombres[$emp] ?? $emp;

                $c201111 = $this->ConciliarComprasCuenta201111PT($emp, $fechaIni, $fechaFin);
                $c201111['cod_empr'] = $emp;
                $c201111['nom_empr'] = $nomEmpr;

                $c201113 = $this->ConciliarComprasCuenta201113PT($emp, $fechaIni, $fechaFin);
                $c201113['cod_empr'] = $emp;
                $c201113['nom_empr'] = $nomEmpr;

                $c261111 = $this->ConciliarComprasCuenta261111PT($emp, $fechaIni, $fechaFin);
                $c261111['cod_empr'] = $emp;
                $c261111['nom_empr'] = $nomEmpr;

                $c261112 = $this->ConciliarComprasCuenta261112PT($emp, $fechaIni, $fechaFin);
                $c261112['cod_empr'] = $emp;
                $c261112['nom_empr'] = $nomEmpr;

                $c90 = $this->ConciliarCuenta90VsOperativo($emp, $anio, $mes);
                $c90['cod_empr'] = $emp;
                $c90['nom_empr'] = $nomEmpr;

                $resultadosEmpresas[$emp] = [
                    'cod_empr'      => $emp,
                    'nom_empr'      => $nomEmpr,
                    'cuenta_201111' => $c201111,
                    'cuenta_201113' => $c201113,
                    'cuenta_261111' => $c261111,
                    'cuenta_261112' => $c261112,
                    'cuenta_90'     => $c90,
                ];
            }

            $html = View::make('pages.procesar_kardex.partials.modal_conciliacion_pt', [
                'resultados' => $resultadosEmpresas,
                'anio'       => $anio,
                'mes'        => $mes,
                'fecha_ini'  => $fechaIni,
                'fecha_fin'  => $fechaFin,
                'cod_empr'   => $codEmpr,
            ])->render();

            return response()->json([
                'success' => true,
                'message' => 'Validación de cuentas de Producto Terminado generada exitosamente.',
                'data'    => [
                    'html'       => $html,
                    'resultados' => $resultadosEmpresas,
                ],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en validación cuentas PT (Clase 90)', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al validar cuentas para PT');
        }
    }

    /** Obtiene registros pendientes y existentes de dbo.Cif_Produccion para una cuenta/periodo. */
    public function actionAjaxObtenerPendientesCif(Request $request)
    {
        $acceso = $this->pk_verificar_acceso('ver', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        $request->validate([
            'cod_empr' => 'required|string|max:30',
            'anio'     => 'required|integer|min:2020|max:2100',
            'mes'      => 'required|integer|min:1|max:12',
            'cuenta'   => 'required|string|max:20',
        ]);

        try {
            $codEmpr     = trim((string) $request->input('cod_empr', ''));
            $anio        = (int) $request->input('anio');
            $mes         = (int) $request->input('mes');
            $cuenta      = trim((string) $request->input('cuenta', ''));
            $fechainicio = sprintf('%04d-%02d-01', $anio, $mes);
            $fechafin    = date('Y-m-t', strtotime($fechainicio));

            $pendientes = DB::connection('sqlsrv')->select("
                SELECT
                    ANIO, MES, FEC_PERIODO, COD_EMPR, TXT_CUENTA_CONTABLE,
                    saldo, nombre, cod_tabla, nombre_tabla, referencia,
                    COD_CENTRO, SERIE_NUMERO, NOMBRE_EMPRESA, RUC_DNI, PROCESO, FECHA_REGISTRO
                FROM dbo.Cif_Produccion (NOLOCK)
                WHERE COD_EMPR = ?
                  AND FEC_PERIODO BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                  AND LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) = ?
                  AND (PROCESO IS NULL OR LTRIM(RTRIM(PROCESO)) = '')
                ORDER BY FECHA_REGISTRO DESC
            ", [$codEmpr, $fechainicio, $fechafin, $cuenta]);

            $todos = DB::connection('sqlsrv')->select("
                SELECT
                    ANIO, MES, FEC_PERIODO, COD_EMPR, TXT_CUENTA_CONTABLE,
                    saldo, nombre, cod_tabla, nombre_tabla, referencia,
                    COD_CENTRO, SERIE_NUMERO, NOMBRE_EMPRESA, RUC_DNI, PROCESO, FECHA_REGISTRO
                FROM dbo.Cif_Produccion (NOLOCK)
                WHERE COD_EMPR = ?
                  AND FEC_PERIODO BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                  AND LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) = ?
                ORDER BY FECHA_REGISTRO DESC
            ", [$codEmpr, $fechainicio, $fechafin, $cuenta]);

            $centros = DB::connection('sqlsrv')->select("
                SELECT COD_CENTRO, NOM_CENTRO
                FROM ALM.CENTRO (NOLOCK)
                WHERE COD_ESTADO = 1
                ORDER BY NOM_CENTRO
            ");

            $procesos = [
                'PILADO', 'EMBOLSADO', 'AÑEJAMIENTO', 'REPROCESO',
                'PERMAI', 'ENERGIA', 'COMPACTADO', 'MEZCLAARTESANAL',
                'ORDEN_COMPRA', 'REMUNERACION',
            ];

            return response()->json([
                'success' => true,
                'message' => 'Registros obtenidos exitosamente.',
                'data'    => [
                    'pendientes' => $pendientes,
                    'todos'      => $todos,
                    'centros'    => $centros,
                    'procesos'   => $procesos,
                ],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al consultar pendientes Cif_Produccion', ['error' => $e->getMessage()]);
            return $this->gn_error_respuesta($e, 'Error al obtener registros de Cif_Produccion');
        }
    }

    /** Guarda o actualiza la asignación de proceso/centro en dbo.Cif_Produccion. */
    public function actionAjaxGuardarAsignacionCif(Request $request)
    {
        $acceso = $this->pk_verificar_acceso('anadir', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        $request->validate([
            'cod_empr'   => 'required|string|max:30',
            'anio'       => 'required|integer|min:2022|max:2100',
            'mes'        => 'required|integer|min:1|max:12',
            'cuenta'     => 'required|string|max:20',
            'cod_centro' => 'required|string|max:20',
            'proceso'    => 'required|string|max:30',
            'saldo'      => 'required|numeric|gt:0',
            'modo'       => 'nullable|in:nuevo,actualizar',
        ]);

        $codEmpr       = trim((string) $request->input('cod_empr'));
        $accesoEmpr    = $this->pk_validar_acceso_empresa($codEmpr, true, false);
        if ($accesoEmpr !== 'true') {
            return $accesoEmpr;
        }
        $anio          = (int) $request->input('anio');
        $mes           = (int) $request->input('mes');
        $cuenta        = trim((string) $request->input('cuenta'));
        $codCentro     = trim((string) $request->input('cod_centro'));
        $proceso       = strtoupper(trim((string) $request->input('proceso')));
        $saldo         = (float) $request->input('saldo');
        $modo          = (string) $request->input('modo', 'nuevo');
        $nombre        = trim((string) $request->input('nombre', ''));
        $serieNumero   = trim((string) $request->input('serie_numero', ''));
        $rucDni        = trim((string) $request->input('ruc_dni', ''));
        $nombreEmpresa = trim((string) $request->input('nombre_empresa', ''));
        $referencia    = trim((string) $request->input('referencia', ''));
        $fechainicio   = sprintf('%04d-%02d-01', $anio, $mes);

        try {
            DB::beginTransaction();

            if ($modo === 'actualizar' && $referencia !== '') {
                DB::connection('sqlsrv')->table('dbo.Cif_Produccion')
                    ->where('COD_EMPR', $codEmpr)
                    ->where('ANIO', (string) $anio)
                    ->where('MES', (string) $mes)
                    ->where('TXT_CUENTA_CONTABLE', $cuenta)
                    ->where('referencia', $referencia)
                    ->update([
                        'PROCESO'        => mb_substr($proceso, 0, 20),
                        'COD_CENTRO'     => mb_substr($codCentro, 0, 20),
                        'FECHA_REGISTRO' => DB::raw('GETDATE()'),
                    ]);

                $msg = "Se actualizó la asignación del registro (Ref: {$referencia}) con el proceso {$proceso}.";
            } else {
                $refGenerada      = $referencia !== '' ? mb_substr($referencia, 0, 16) : ('M_' . date('ymdHis') . random_int(10, 99));
                $codTablaGenerada = 'ASIG_' . date('YmdHis');

                DB::connection('sqlsrv')->table('dbo.Cif_Produccion')->insert([
                    'ANIO'                => (string) $anio,
                    'MES'                 => (string) $mes,
                    'FEC_PERIODO'         => $fechainicio,
                    'COD_EMPR'            => $codEmpr,
                    'TXT_CUENTA_CONTABLE' => $cuenta,
                    'saldo'               => $saldo,
                    'nombre'              => $nombre !== '' ? mb_substr($nombre, 0, 5000) : 'Asignación Manual Cif',
                    'cod_tabla'           => $codTablaGenerada,
                    'nombre_tabla'        => 'WEB.asientos',
                    'referencia'          => mb_substr($refGenerada, 0, 16),
                    'COD_CENTRO'          => mb_substr($codCentro, 0, 20),
                    'SERIE_NUMERO'        => $serieNumero !== '' ? mb_substr($serieNumero, 0, 64) : 'S/N',
                    'NOMBRE_EMPRESA'      => $nombreEmpresa !== '' ? mb_substr($nombreEmpresa, 0, 5000) : '',
                    'RUC_DNI'             => $rucDni !== '' ? mb_substr($rucDni, 0, 20) : '',
                    'PROCESO'             => mb_substr($proceso, 0, 20),
                    'FECHA_REGISTRO'      => DB::raw('GETDATE()'),
                ]);

                $msg = 'Se insertó exitosamente la asignación en Cif_Produccion por S/ ' . number_format($saldo, 2) . " para la cuenta {$cuenta}.";
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $msg,
                'data'    => [
                    'cuenta'     => $cuenta,
                    'proceso'    => $proceso,
                    'cod_centro' => $codCentro,
                    'saldo'      => $saldo,
                    'modo'       => $modo,
                ],
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al guardar asignación en Cif_Produccion', [
                'empresa_id' => $codEmpr,
                'usuario_id' => Session::get('usuario')->id ?? '',
                'cuenta'     => $cuenta,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al guardar la asignación en Cif_Produccion');
        }
    }

    /**
     * Elimina los registros de una cuenta Clase 90 en dbo.Cif_Produccion para una empresa y periodo,
     * cuando a criterio del usuario no corresponde mantenerlos (ej. Saldo Contable = 0.00).
     */
    public function actionAjaxEliminarCif(Request $request)
    {
        $acceso = $this->pk_verificar_acceso('modificar', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        $codEmpr = trim((string) $request->input('cod_empr', ''));
        $cuenta  = trim((string) $request->input('cuenta', ''));

        try {
            $validated = $request->validate([
                'cod_empr' => 'required|string',
                'anio'     => 'required|integer|min:2020|max:2100',
                'mes'      => 'required|integer|min:1|max:12',
                'cuenta'   => 'required|string',
            ]);

            $codEmpr = trim((string) $validated['cod_empr']);
            $anio    = (int) $validated['anio'];
            $mes     = (int) $validated['mes'];
            $cuenta  = trim((string) $validated['cuenta']);

            $accesoEmpr = $this->pk_validar_acceso_empresa($codEmpr, true, false);
            if ($accesoEmpr !== 'true') {
                return $accesoEmpr;
            }

            if (!str_starts_with($cuenta, '90')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo se permite eliminar cuentas de la Clase 90 en Cif_Produccion.',
                    'data'    => null,
                ], 422);
            }

            $fechainicio = sprintf('%04d-%02d-01', $anio, $mes);
            $fechafin    = date('Y-m-t', strtotime($fechainicio));

            $resumen = DB::connection('sqlsrv')->selectOne("
                SELECT COUNT(*) AS cant, ISNULL(SUM(saldo), 0) AS total_saldo
                FROM dbo.Cif_Produccion WITH (NOLOCK)
                WHERE COD_EMPR = ?
                  AND FEC_PERIODO BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                  AND LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) = ?
            ", [$codEmpr, $fechainicio, $fechafin, $cuenta]);

            $cant       = $resumen ? (int) $resumen->cant : 0;
            $totalSaldo = $resumen ? floatval($resumen->total_saldo) : 0.00;

            if ($cant === 0) {
                return response()->json([
                    'success' => false,
                    'message' => "No se encontraron registros en Cif_Produccion para la cuenta {$cuenta} en el periodo {$anio}-" . sprintf('%02d', $mes) . '.',
                    'data'    => null,
                ], 422);
            }

            $eliminados = 0;
            DB::connection('sqlsrv')->transaction(function () use ($codEmpr, $fechainicio, $fechafin, $cuenta, &$eliminados) {
                $eliminados = DB::connection('sqlsrv')->affectingStatement("
                    DELETE FROM dbo.Cif_Produccion
                    WHERE COD_EMPR = ?
                      AND FEC_PERIODO BETWEEN CONVERT(DATE, ?, 120) AND CONVERT(DATE, ?, 120)
                      AND LTRIM(RTRIM(TXT_CUENTA_CONTABLE)) = ?
                ", [$codEmpr, $fechainicio, $fechafin, $cuenta]);
            });

            return response()->json([
                'success' => true,
                'message' => "Se eliminaron {$eliminados} registro(s) en Cif_Produccion para la cuenta {$cuenta} por un total de S/ " . number_format($totalSaldo, 2) . '.',
                'data'    => [
                    'cuenta'          => $cuenta,
                    'anio'            => $anio,
                    'mes'             => $mes,
                    'eliminados'      => $eliminados,
                    'monto_eliminado' => round($totalSaldo, 2),
                ],
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error al eliminar registros en Cif_Produccion', [
                'empresa_id' => $codEmpr,
                'usuario_id' => Session::get('usuario')->id ?? '',
                'cuenta'     => $cuenta,
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al eliminar registros en Cif_Produccion');
        }
    }

    /** Cancela y detiene un proceso en segundo plano, restaurando saldos y limpiando cálculos parciales. */
    public function actionCancelarProceso($id, Request $request)
    {
        $acceso = $this->pk_verificar_acceso('modificar', (string) $request->input('idopcion', ''), true);
        if ($acceso !== 'true') {
            return $acceso;
        }

        $usuario = Session::get('usuario');
        $empresa = Session::get('empresa');
        if (!$usuario || empty($usuario->id) || !$empresa || empty($empresa->COD_EMPR)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesión de usuario o empresa inválida.',
            ], 401);
        }

        try {
            $proceso = ProcesarKardex::findOrFail($id);

            // Validar pertenencia de empresa antes de cancelar (aislamiento multi-empresa)
            $codEmprProceso = trim((string) $proceso->cod_empr);
            $aEmpresa       = ($codEmprProceso === 'TOD')
                ? ['IACHEM0000007086', 'IACHEM0000010394']
                : [$codEmprProceso];

            $accesoEmpr = $this->pk_validar_acceso_empresa($codEmprProceso, true, true);
            if ($accesoEmpr !== 'true') {
                return $accesoEmpr;
            }

            if ($proceso->estado !== 'EN_PROCESO') {
                return response()->json([
                    'success' => false,
                    'message' => "El proceso #{$id} ya se encuentra en estado {$proceso->estado} y no está en ejecución.",
                    'data'    => $proceso,
                ]);
            }

            // Detener el worker y confirmar que realmente finalizó antes de tocar ninguna tabla
            $processManager = app(ProcesarKardexProcessManager::class);
            $resDetencion   = $processManager->detenerYConfirmar((int) $id);

            if (!$resDetencion['detenido']) {
                return response()->json([
                    'success' => false,
                    'message' => "No se pudo confirmar la detención del proceso #{$id}. No se modificaron saldos ni tablas para evitar corrupción de datos. " . $resDetencion['detalle'],
                    'data'    => $proceso,
                ], 409, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
            }

            $mes         = (int) $proceso->mes;
            $anio        = (int) $proceso->anio;
            $fechaIni    = $proceso->fecha_ini ?: date('Y-m-01', strtotime("{$anio}-{$mes}-01"));
            $fechaFin    = $proceso->fecha_fin ?: date('Y-m-t', strtotime("{$anio}-{$mes}-01"));
            $tipoProceso = trim((string) ($proceso->tipo_proceso ?: 'COMPLETO')) ?: 'COMPLETO';

            $codCentro = $proceso->cod_centro ?: 'TOD';
            $aCentro   = ($codCentro !== 'TOD')
                ? [$codCentro]
                : ['CEN0000000000001', 'CEN0000000000004', 'CEN0000000000006', 'CEN0000000000002'];

            // Respetar estrictamente $tipoProceso para no borrar Cáscara al cancelar Maquilas (ni viceversa)
            if (method_exists($this, 'restaurarHistoricoSaldos')) {
                $this->restaurarHistoricoSaldos($mes, $anio, $aEmpresa, $aCentro, $tipoProceso);
            }
            if (method_exists($this, 'limpiarTablasPeriodoKardex')) {
                $this->limpiarTablasPeriodoKardex($fechaIni, $fechaFin, $aEmpresa, $aCentro, $tipoProceso);
            }

            $ahora    = Carbon::now();
            $segundos = 0;
            if ($proceso->fecha_inicio) {
                try {
                    $segundos = $ahora->diffInSeconds(Carbon::parse($proceso->fecha_inicio));
                } catch (\Throwable $t) {
                    $segundos = 0;
                }
            }

            $nomCancela = trim((string) ($usuario->nombre ?? $usuario->name ?? $usuario->id));
            $proceso->update([
                'estado'          => 'FALLIDO',
                'etapa_fallo'     => 'CANCELADO',
                'mensaje'         => "Procesamiento [{$tipoProceso}] cancelado manualmente por {$nomCancela}.",
                'motivo_error'    => "Cancelación manual solicitada por {$nomCancela} (ID: {$usuario->id}). " . $resDetencion['detalle'],
                'fecha_termino'   => $ahora,
                'tiempo_segundos' => $segundos,
            ]);

            return response()->json([
                'success' => true,
                'message' => "El proceso #{$id} ({$tipoProceso}) ha sido cancelado y detenido correctamente.",
                'data'    => $proceso,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error al cancelar proceso de Procesar Kardex', [
                'id'         => $id,
                'usuario_id' => $usuario->id ?? '',
                'error'      => $e->getMessage(),
            ]);
            return $this->gn_error_respuesta($e, 'Error al cancelar el proceso');
        }
    }
}
