<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use App\Traits\ValidacionBalanceEEFFTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para Auditoría y Validación de Balance vs Estados Financieros.
 */
class ValidacionBalanceEEFFController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ValidacionBalanceEEFFTraits;

    /**
     * Muestra la pantalla principal de Auditoría y Validación de Balance vs EEFF.
     */
    public function actionListarValidacionBalanceEEFF($idopcion = '')
    {
        if ($idopcion !== '') {
            $validarurl = $this->user_url($idopcion, 'ver');
            if ($validarurl !== 'true') {
                return $validarurl;
            }
        }

        View::share('titulo', 'Auditoría y Validación de Balance vs Estados Financieros');

        $empresaId  = Session::get('empresa')->COD_EMPR;
        $comboAnio  = $this->vbe_combo_anios($empresaId);
        $selAnio    = date('Y');
        if (!array_key_exists($selAnio, $comboAnio)) {
            $selAnio = (string) array_key_first($comboAnio);
        }

        $comboMeses = [
            1  => '01 - ENERO',
            2  => '02 - FEBRERO',
            3  => '03 - MARZO',
            4  => '04 - ABRIL',
            5  => '05 - MAYO',
            6  => '06 - JUNIO',
            7  => '07 - JULIO',
            8  => '08 - AGOSTO',
            9  => '09 - SETIEMBRE',
            10 => '10 - OCTUBRE',
            11 => '11 - NOVIEMBRE',
            12 => '12 - DICIEMBRE',
        ];

        $comboNivel = [
            6 => 'Cuentas de Registro (6 Dígitos) - Recomendado',
            4 => 'Subcuentas (4 Dígitos)',
            3 => 'Cuentas Principales (3 Dígitos)',
            2 => 'Cuentas Mayores (2 Dígitos)',
            1 => 'Todos los Niveles',
        ];

        $comboFiltro = [
            0 => 'Todas las Cuentas del Balance',
            1 => 'Solo Cuentas con Observaciones/Inconsistencias',
        ];

        return view('pages.validacion_balance_eeff.lista', [
            'idopcion'             => $idopcion,
            'combo_anio'           => $comboAnio,
            'sel_anio'             => $selAnio,
            'combo_meses'          => $comboMeses,
            'sel_mes_ini'          => 1,
            'sel_mes_fin'          => 12,
            'combo_nivel'          => $comboNivel,
            'sel_nivel'            => 6,
            'combo_filtro'         => $comboFiltro,
            'sel_inconsistencias'  => 0,
        ]);
    }

    /**
     * Ejecuta la validación del Balance vs EEFF y retorna los 3 bloques en JSON.
     */
    public function actionAjaxBuscarValidacionBalanceEEFF(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'anio'                 => 'required|digits:4',
            'mes_ini'              => 'required|integer|min:1|max:12',
            'mes_fin'              => 'required|integer|min:1|max:12|gte:mes_ini',
            'nivel'                => 'required|integer|in:1,2,3,4,6',
            'solo_inconsistencias' => 'nullable|integer|in:0,1',
        ], [
            'anio.required'   => 'Seleccione un año.',
            'mes_fin.gte'     => 'El mes inicial no puede ser mayor que el mes final.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            $usuarioId = Session::get('usuario')->id ?? null;
            session_write_close();

            $anio                = (string) $request->input('anio', date('Y'));
            $mesIni              = (int) $request->input('mes_ini', 1);
            $mesFin              = (int) $request->input('mes_fin', (int) date('m'));
            $nivel               = (int) $request->input('nivel', 6);
            $soloInconsistencias = (int) $request->input('solo_inconsistencias', 0);

            $resultado = $this->vbe_ejecutar_auditoria(
                $empresaId,
                $anio,
                $mesIni,
                $mesFin,
                $nivel,
                $soloInconsistencias
            );

            return response()->json([
                'success'      => true,
                'resumen'      => $resultado['resumen'],
                'diagnosticos' => $resultado['diagnosticos'],
                'cuentas'      => $resultado['cuentas'],
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en auditoría y validación de Balance vs EEFF', [
                'empresa_id' => $empresaId ?? null,
                'usuario_id' => $usuarioId ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al ejecutar la validación de Balance vs EEFF.');
        }
    }

    /**
     * Retorna el HTML del modal con el detalle de movimientos de un asiento observado.
     */
    public function actionAjaxVerDetalleAsiento(Request $request)
    {
        $request->validate([
            'cod_asiento' => 'required|string',
        ], [
            'cod_asiento.required' => 'Código de asiento requerido.',
        ]);

        $empresaId  = Session::get('empresa')->COD_EMPR;
        $codAsiento = trim((string) $request->input('cod_asiento'));
        $detalle    = $this->vbe_detalle_asiento($codAsiento, $empresaId);

        if (!$detalle['asiento']) {
            return response()->json([
                'success' => false,
                'message' => 'Asiento contable no encontrado para la empresa activa.',
            ], 404);
        }

        $html = view('pages.validacion_balance_eeff.partials.modal_detalle', [
            'asiento'     => $detalle['asiento'],
            'movimientos' => $detalle['movimientos'],
        ])->render();

        return response()->json([
            'success' => true,
            'html'    => $html,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }
}
