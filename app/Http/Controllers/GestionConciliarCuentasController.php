<?php

namespace App\Http\Controllers;

use App\Models\GvyConciliacionCuenta;
use App\Traits\ConciliarCuentasTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * Controlador para Gestión de Conciliar Cuentas (SIC vs SIEMPRESOFT).
 */
class GestionConciliarCuentasController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ConciliarCuentasTraits;

    /**
     * Muestra la vista principal de Conciliación de Cuentas.
     */
    public function actionGestionGvy($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Gestión de Conciliar Cuentas - Gvy');

        $empresaId          = Session::get('empresa')->COD_EMPR;
        $listaConciliacion  = $this->gvy_listar_conciliacion($empresaId);
        $reporteConciliado  = $this->gvy_obtener_conciliacion_unificada($empresaId);

        return view('pages.conciliar_cuentas.lista', [
            'idopcion'           => $idopcion,
            'lista_conciliacion' => $listaConciliacion,
            'reporte_conciliado' => $reporteConciliado,
        ]);
    }

    /**
     * Importa el archivo Excel (.xlsx / .csv) de SiempreSoft, reemplaza los registros de la empresa
     * y devuelve la data actualizada en JSON para Tabulator.
     */
    public function actionImportExcel($idopcion, Request $request)
    {
        if ($this->user_url($idopcion, 'anadir') !== 'true' && $this->user_url($idopcion, 'modificar') !== 'true') {
            return response()->json([
                'success' => false,
                'message' => 'No tiene permisos para importar archivos de conciliación.',
            ], 403);
        }

        $request->validate([
            'select_file' => 'required|file|mimes:xlsx,csv,txt',
        ], [
            'select_file.required' => 'Por favor seleccione un archivo Excel (.xlsx) o CSV.',
            'select_file.mimes'    => 'El archivo debe tener formato .xlsx o .csv.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        $usuarioId = Session::get('usuario')->id;
        $ahora     = Carbon::now()->format('Ymd H:i:s');
        $archivo   = $request->file('select_file');

        try {
            $filas = $this->gvy_leer_archivo_excel($archivo->getRealPath(), $archivo->getClientOriginalExtension());
            $procesados = 0;

            DB::beginTransaction();

            GvyConciliacionCuenta::where('COD_EMPR', '=', $empresaId)->delete();

            foreach ($filas as $row) {
                $this->gvy_guardar_conciliacion([
                    'dia_as' => $row['dia_as'] ?? null,
                    'mes_as' => $row['mes_as'] ?? null,
                    'ano_as' => $row['ano_as'] ?? null,
                    'compro' => $row['compro'] ?? null,
                    'origen' => $row['origen'] ?? null,
                    'cuenta' => $row['cuenta'] ?? null,
                    'ccosto' => $row['ccosto'] ?? null,
                    'coddoc' => $row['coddoc'] ?? null,
                    'nrodoc' => $row['nrodoc'] ?? null,
                    'docref' => $row['docref'] ?? null,
                    'nroref' => $row['nroref'] ?? null,
                    'fvenci' => $row['fvenci'] ?? ($row['fvencl'] ?? null),
                    'idrefe' => $row['idrefe'] ?? null,
                    'nomref' => $row['nomref'] ?? null,
                    'rucref' => $row['rucref'] ?? null,
                    'glosa'  => $row['glosa'] ?? null,
                    'tmovim' => $row['tmovim'] ?? null,
                    'debe'   => $row['debe'] ?? 0,
                    'haber'  => $row['haber'] ?? 0,
                ], $empresaId, $ahora);
                $procesados++;
            }

            DB::commit();

            return response()->json([
                'success'            => true,
                'message'            => "Excel importado correctamente ({$procesados} registros procesados).",
                'reporte_conciliado' => $this->gvy_obtener_conciliacion_unificada($empresaId),
                'lista_conciliacion' => $this->gvy_listar_conciliacion($empresaId),
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error al importar Excel de conciliación de cuentas', [
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Ocurrió un error al importar el archivo de conciliación.');
        }
    }
}
