<?php

namespace App\Http\Controllers;

use App\Traits\GeneralesTraits;
use App\Traits\ProcesarKardex\EmpresaAutorizacionTrait;
use App\Traits\SaldoKardexProcesosTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;

/**
 * SaldoKardexProcesosController
 * Opción: gestion-saldo-kardex-procesos (migrada desde SaldoKardexProcesosController de meta).
 */
class SaldoKardexProcesosController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use SaldoKardexProcesosTraits;
    use EmpresaAutorizacionTrait;

    /** Pantalla principal de Saldos Kardex por Procesos a la Fecha. */
    public function actionListarSaldoKardexProcesos(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Saldos Kardex por Procesos a la Fecha');

        $empresa    = Session::get('empresa');
        $codEmpr    = (string) $empresa->COD_EMPR;
        $nomEmpr    = (string) ($empresa->NOM_EMPR ?? $codEmpr);
        $fechahasta = date('Y-m-d');

        $comboEmpresas = $this->skp_combo_empresas($codEmpr, $nomEmpr);
        $comboCentros  = $this->skp_combo_centros();
        $comboProcesos = $this->skp_combo_procesos();

        return View::make('pages.saldo_kardex_procesos.lista', [
            'fechahasta'     => $fechahasta,
            'cod_empr'       => $codEmpr,
            'combo_empresas' => $comboEmpresas,
            'combo_centros'  => $comboCentros,
            'combo_procesos' => $comboProcesos,
            'idopcion'       => $idopcion,
        ]);
    }

    /** Consulta AJAX JSON para poblar Tabulator y generar ExcelJS multi-hoja. */
    public function actionAjaxBuscarSaldoKardexProcesos(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para consultar este reporte.',
            ], 403);
        }

        $request->validate([
            'fechahasta' => 'required|date',
            'cod_empr'   => 'nullable|string|max:30',
            'cod_centro' => 'nullable|string|max:30',
            'proceso'    => 'nullable|string|max:60',
        ], [
            'fechahasta.required' => 'La Fecha Hasta es obligatoria.',
            'fechahasta.date'     => 'La Fecha Hasta no tiene un formato de fecha válido.',
        ]);

        $fechahastaRaw  = (string) $request->input('fechahasta');
        $fechahastaDb   = date('Y-m-d', strtotime($fechahastaRaw));
        $fechahastaDisp = date('d-m-Y', strtotime($fechahastaRaw));
        $empresaSesion  = Session::get('empresa');
        $codEmpr        = trim((string) $request->input('cod_empr', '')) ?: (string) $empresaSesion->COD_EMPR;
        $accesoEmpr     = $this->pk_validar_acceso_empresa($codEmpr, true, false);
        if ($accesoEmpr !== 'true') {
            return $accesoEmpr;
        }
        $codCentro      = trim((string) $request->input('cod_centro', ''));
        $proceso        = trim((string) $request->input('proceso', '')) ?: 'TODOS';

        try {
            $textoEmpresa = $this->skp_nombre_empresa($codEmpr);
            $resultado    = $this->skp_calcular_saldo_procesos_a_fecha($fechahastaDb, $codEmpr, $codCentro, $proceso);
            $archivo      = 'SALDOS_KARDEX_PROCESOS_' . str_replace(' ', '_', $textoEmpresa) . '_' . $fechahastaDb;

            return response()->json([
                'success'         => true,
                'message'         => 'Saldos de Kardex por procesos cargados con éxito.',
                'empresa'         => $textoEmpresa,
                'fechahasta_db'   => $fechahastaDb,
                'fechahasta_disp' => $fechahastaDisp,
                'proceso'         => $proceso,
                'data'            => $resultado['filas'],
                'resumen'         => $resultado['resumen'],
                'totales'         => $resultado['totales'],
                'archivo'         => $archivo,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Error en Saldos Kardex por Procesos (AJAX)', [
                'empresa_id' => $codEmpr,
                'usuario_id' => Session::get('usuario')->id ?? '',
                'cod_centro' => $codCentro,
                'proceso'    => $proceso,
                'fechahasta' => $fechahastaDb,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar Saldos Kardex por Procesos');
        }
    }

    /** Ruta de respaldo servidor (.xls con BOM UTF-8 — equivalente de ruta de meta). */
    public function actionDescargarSaldoKardexProcesosExcel(Request $request)
    {
        set_time_limit(0);

        $idopcion = (string) $request->input('idopcion', '');
        if ($this->user_url($idopcion, 'ver') !== 'true') {
            return redirect()->back()->with('errorurl', 'No tiene autorización para ver aquí');
        }

        $fechahastaRaw  = (string) $request->input('fechahasta', date('Y-m-d'));
        $fechahastaDb   = date('Y-m-d', strtotime($fechahastaRaw));
        $fechahastaDisp = date('d-m-Y', strtotime($fechahastaRaw));
        $empresaSesion  = Session::get('empresa');
        $codEmpr        = trim((string) $request->input('cod_empr', '')) ?: (string) $empresaSesion->COD_EMPR;
        $accesoEmpr     = $this->pk_validar_acceso_empresa($codEmpr, false, false);
        if ($accesoEmpr !== 'true') {
            return $accesoEmpr;
        }
        $codCentro      = trim((string) $request->input('cod_centro', ''));
        $proceso        = trim((string) $request->input('proceso', '')) ?: 'TODOS';

        try {
            $textoEmpresa = $this->skp_nombre_empresa($codEmpr);
            $resultado    = $this->skp_calcular_saldo_procesos_a_fecha($fechahastaDb, $codEmpr, $codCentro, $proceso);

            if ($proceso === 'TODOS' || $proceso === 'TODOS LOS PROCESOS') {
                $html = View::make('pages.saldo_kardex_procesos.excel_resumen', [
                    'listaresumen' => $resultado['resumen'],
                    'listasaldos'  => $resultado['filas'],
                    'fechahasta'   => $fechahastaDisp,
                    'empresa'      => $textoEmpresa,
                    'proceso'      => 'TODOS LOS PROCESOS',
                ])->render();
            } else {
                $html = View::make('pages.saldo_kardex_procesos.excel', [
                    'listasaldos' => $resultado['filas'],
                    'fechahasta'  => $fechahastaDisp,
                    'empresa'     => $textoEmpresa,
                    'proceso'     => $proceso,
                ])->render();
            }

            $nombre = preg_replace(
                '/[^A-Za-z0-9_\-\.]/',
                '_',
                'SALDOS_KARDEX_PROCESOS_' . str_replace(' ', '_', $textoEmpresa) . '_' . $fechahastaDb
            ) . '.xls';

            return response("\xEF\xBB\xBF" . $html, 200, [
                'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $nombre . '"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en descarga Excel Saldos Kardex por Procesos', [
                'empresa_id' => $codEmpr,
                'usuario_id' => Session::get('usuario')->id ?? '',
                'cod_centro' => $codCentro,
                'proceso'    => $proceso,
                'fechahasta' => $fechahastaDb,
                'error'      => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', $this->pk_mensaje_error_seguro($e, 'Error al descargar el Excel de Saldos Kardex por Procesos.'));
        }
    }
}
