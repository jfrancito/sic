<?php

namespace App\Http\Controllers;

use App\Models\ActivoFijo;
use App\Traits\ActivoFijoTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * AlmacenActivoFijoController
 * Opción: gestion-almacen-activos (migrada desde AlmacenActivoFijoController de meta).
 * Muestra 3 pestañas: Activos Individuales, Activos Compuestos (Por Factura/OC) y Obras y Proyectos.
 */
class AlmacenActivoFijoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ActivoFijoTraits;

    public function actionListarActivosFijos(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Entrega de Activos Fijos');

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $productosRaw = DB::select("EXEC WEB.LISTAR_ACTIVOS_FIJOS_NEWPRC ' ', ' '");

        $codigosDoc = collect($productosRaw)->pluck('COD_DOCUMENTO_CTBLE')->filter()->unique()->values()->all();
        $docsEmpresa = !empty($codigosDoc)
            ? DB::table('CMP.DOCUMENTO_CTBLE')
                ->whereIn('COD_DOCUMENTO_CTBLE', $codigosDoc)
                ->where('COD_EMPR', '=', $empresaId)
                ->pluck('COD_DOCUMENTO_CTBLE')
                ->map(fn($v) => trim((string) $v))
                ->toArray()
            : [];

        $productosFiltrados = collect($productosRaw)->filter(function ($item) use ($docsEmpresa) {
            $fecEmision = substr((string) ($item->FEC_EMISION ?? ''), 0, 10);
            return in_array(trim((string) ($item->COD_DOCUMENTO_CTBLE ?? '')), $docsEmpresa, true)
                && $fecEmision > '2026-10-31';
        })->values();

        $uitAnuales = DB::table('WEB.uit_anual')->pluck('cuarto_uit', 'anio')->toArray();

        $productos = [];
        foreach ($productosFiltrados as $idx => $item) {
            $fecStr    = (string) ($item->FEC_EMISION ?? '');
            $anioItem  = $fecStr !== '' ? date('Y', strtotime($fecStr)) : date('Y');
            $cuartoUit = isset($uitAnuales[$anioItem]) ? (float) $uitAnuales[$anioItem] : 1337.50;
            $costoUnit = (float) ($item->CAN_PRECIO_UNIT ?? 0);
            $esMenor   = $costoUnit < $cuartoUit;

            $productos[] = [
                'idx'                 => $idx,
                'cod_producto'        => trim((string) ($item->COD_PRODUCTO ?? '')),
                'nom_producto'        => trim((string) ($item->NOM_PRODUCTO ?? '')),
                'stock'               => (int) ($item->STOCK ?? 0),
                'can_producto'        => (int) ($item->CAN_PRODUCTO ?? 0),
                'cant_transferir'     => (int) ($item->CAN_PRODUCTO ?? 1),
                'fec_emision_ymd'     => substr($fecStr, 0, 10),
                'fec_documento'       => $fecStr !== '' ? date('d/m/Y', strtotime($fecStr)) : '',
                'cod_documento_ctble' => trim((string) ($item->COD_DOCUMENTO_CTBLE ?? '')),
                'documento'           => trim((string) ($item->NRO_SERIE ?? '')) . ' - ' . trim((string) ($item->NRO_DOC ?? '')),
                'proveedor'           => trim((string) ($item->NOM_EMPR ?? '')),
                'costo_unit'          => number_format($costoUnit, 2, '.', ''),
                'cuarto_uit'          => number_format($cuartoUit, 2, '.', ''),
                'es_menor_uit'        => $esMenor ? 1 : 0,
                'estado_uit'          => $esMenor ? 'Menor 1/4 UIT' : 'Supera 1/4 UIT',
            ];
        }

        // Pestaña 2: Activos Compuestos agrupados por documento
        $documentosCompuestos = [];
        foreach ($productosFiltrados->groupBy('COD_DOCUMENTO_CTBLE') as $codDoc => $items) {
            $first      = $items->first();
            $fecStr     = (string) ($first->FEC_EMISION ?? '');
            $anioDoc    = $fecStr !== '' ? date('Y', strtotime($fecStr)) : date('Y');
            $cuartoUit  = isset($uitAnuales[$anioDoc]) ? (float) $uitAnuales[$anioDoc] : 1337.50;
            $totalMonto = $items->sum(fn($it) => (float) ($it->CAN_PRECIO_UNIT ?? 0) * (float) ($it->CAN_PRODUCTO ?? 0));
            $superaUit  = $totalMonto >= $cuartoUit;

            $documentosCompuestos[] = [
                'cod_documento_ctble' => trim((string) $codDoc),
                'documento'           => trim((string) ($first->NRO_SERIE ?? '')) . ' - ' . trim((string) ($first->NRO_DOC ?? '')),
                'proveedor'           => trim((string) ($first->NOM_EMPR ?? '')),
                'ruc'                 => trim((string) ($first->NRO_DOCUMENTO ?? '')),
                'fec_emision_ymd'     => substr($fecStr, 0, 10),
                'fec_emision'         => $fecStr !== '' ? date('d/m/Y', strtotime($fecStr)) : '',
                'total_items'         => $items->count(),
                'total_monto'         => number_format($totalMonto, 2, '.', ''),
                'cuarto_uit'          => number_format($cuartoUit, 2, '.', ''),
                'supera_uit'          => $superaUit ? 1 : 0,
                'estado_uit'          => $superaUit ? 'Supera 1/4 UIT' : 'Menor 1/4 UIT',
            ];
        }

        // Pestaña 3: Obras y Proyectos
        $obrasRaw = ActivoFijo::where('modalidad_adquisicion', '=', 'OBRA')
            ->where('cod_empresa', '=', $empresaId)
            ->orderBy('fecha_registro', 'desc')
            ->get();

        $obras = [];
        foreach ($obrasRaw as $ob) {
            $fecReg = (string) ($ob->fecha_registro ?? '');
            $obras[] = [
                'id'                       => trim((string) $ob->id),
                'item_ple'                 => trim((string) ($ob->item_ple ?? '')),
                'nombre'                   => trim((string) ($ob->nombre ?? '')),
                'responsable'              => trim((string) ($ob->CAD_RECIBE ?? '')),
                'fec_registro_ymd'         => substr($fecReg, 0, 10),
                'fecha_registro'           => $fecReg !== '' ? date('d/m/Y', strtotime($fecReg)) : '',
                'estado'                   => trim((string) ($ob->estado ?? '')),
                'estado_depreciacion'      => trim((string) ($ob->estado_depreciacion ?? '')),
                'categoria_activo_fijo_id' => trim((string) ($ob->categoria_activo_fijo_id ?? '')),
                'costo_acumulado'          => number_format((float) ($ob->base_de_calculo ?? 0), 2, '.', ''),
            ];
        }

        return View::make('pages.activos_fijos.almacen_activos', [
            'idopcion'                    => $idopcion,
            'productos'                   => $productos,
            'documentos_compuestos'       => $documentosCompuestos,
            'obras'                       => $obras,
            'combo_categoria_activo_fijo' => $this->af_combo_categoria_activo_fijo('SELECCIONE OPCION'),
        ]);
    }

    public function actionAjaxConsultaRecibeObra(Request $request)
    {
        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $variable  = trim((string) $request->input('variable', ''));

        $activo = ActivoFijo::where('id', '=', $variable)
            ->where('cod_empresa', '=', $empresaId)
            ->first();

        return response($activo ? trim((string) ($activo->COD_RECIBE ?? '')) : '');
    }
}
