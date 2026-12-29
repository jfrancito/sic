<?php

namespace App\Http\Controllers;

use App\Traits\DocumentosRetencionTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

class DocumentosRetencionController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use DocumentosRetencionTraits;

    public function actionListarDocumentosRetencion($idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Documentos Retención');

        $hoy = date('Y-m-d');

        return view('pages.documentos_retencion.lista', [
            'idopcion'     => $idopcion,
            'fecha_inicio' => $hoy,
            'fecha_fin'    => $hoy,
            'sel_serie'    => '',
            'sel_nrodoc'   => '',
        ]);
    }

    public function actionListarDocumentosRetencionAjax(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'fecha_ini' => 'required|date',
            'fecha_fin' => 'required|date',
        ], [
            'fecha_ini.required' => 'El campo Fecha Inicio es obligatorio.',
            'fecha_fin.required' => 'El campo Fecha Fin es obligatorio.',
        ]);

        try {
            $empresaId = Session::get('empresa')->COD_EMPR;
            Session::save();

            $lista = $this->dr_obtener_documentos_retencion(
                $empresaId,
                (string) $request->input('fecha_ini'),
                (string) $request->input('fecha_fin'),
                (string) ($request->input('serie') ?? ''),
                (string) ($request->input('numero') ?? '')
            );

            return response()->json([
                'success' => true,
                'data'    => $lista,
            ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            Log::error('Error en actionListarDocumentosRetencionAjax', [
                'empresa_id' => Session::get('empresa')->COD_EMPR ?? null,
                'usuario_id' => Session::get('usuario')->id ?? null,
                'error'      => $e->getMessage(),
            ]);

            return $this->gn_error_respuesta($e, 'Error al consultar documentos de retención.');
        }
    }

    public function actionListarDocumentosRetencionExcel(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $request->validate([
            'startDate' => 'required|date',
            'endDate'   => 'required|date',
        ], [
            'startDate.required' => 'El campo Fecha Inicio es obligatorio.',
            'endDate.required'   => 'El campo Fecha Fin es obligatorio.',
        ]);

        $empresaId = Session::get('empresa')->COD_EMPR;
        Session::save();

        $lista = $this->dr_obtener_documentos_retencion(
            $empresaId,
            (string) $request->input('startDate'),
            (string) $request->input('endDate'),
            (string) ($request->input('serie') ?? ''),
            (string) ($request->input('documento') ?? '')
        );

        $archivoTemp = 'Listado_Pagos_Retencion_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('compras/retencion/' . $archivoTemp);
        $this->dr_escribir_xlsx($lista, $path);

        return response()->download($path, 'Listado_Pagos_Retencion.xlsx')->deleteFileAfterSend(true);
    }
}
