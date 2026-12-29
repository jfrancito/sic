<?php

namespace App\Http\Controllers;

use App\Models\ActivoFijo;
use App\Traits\ActivoFijoTraits;
use App\Traits\GeneralesTraits;
use App\Traits\UserTraits;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;

/**
 * AlmacenActivoFijoTransferidoController
 * Opciones:
 *  - /gestion-almacen-activos-transferidos/{idopcion}
 *  - /mis-transferencias-activos/{idopcion}
 *  - /activos-asignados/{idopcion}
 */
class AlmacenActivoFijoTransferidoController extends Controller
{
    use UserTraits;
    use GeneralesTraits;
    use ActivoFijoTraits;

    private function formatearProductos($rows): array
    {
        $out = [];
        foreach ($rows as $item) {
            $fecEmision = (string) ($item->fecha_emision ?? '');
            $fecReg     = (string) ($item->fecha_registro ?? '');
            $out[] = [
                'id'                  => trim((string) $item->id),
                'item_ple'            => trim((string) ($item->item_ple ?? '')),
                'nombre'              => trim((string) ($item->nombre ?? '')),
                'cad_recibe'          => trim((string) ($item->CAD_RECIBE ?? '')),
                'cad_asigna'          => trim((string) ($item->CAD_ASIGNA ?? '')),
                'cantidad'            => (int) ($item->cantidad ?? 1),
                'fec_emision_ymd'     => substr($fecEmision, 0, 10),
                'fecha_emision'       => $fecEmision !== '' ? date('d/m/Y', strtotime($fecEmision)) : '',
                'fec_registro_ymd'    => substr($fecReg, 0, 10),
                'fecha_registro'      => $fecReg !== '' ? date('d/m/Y', strtotime($fecReg)) : '',
                'factura'             => trim((string) ($item->factura ?? '')),
                'proveedor'           => trim((string) ($item->proveedor ?? '')),
                'estado_depreciacion' => trim((string) ($item->estado_depreciacion ?? '')),
                'estado'              => trim((string) ($item->estado ?? '')),
                'costo'               => number_format((float) ($item->base_de_calculo ?? 0), 2, '.', ''),
            ];
        }
        return $out;
    }

    private function formatearObras($rows): array
    {
        $out = [];
        foreach ($rows as $item) {
            $fecInicio = (string) ($item->fecha_inicio_depreciacion ?? '');
            $fecReg    = (string) ($item->fecha_registro ?? '');
            $out[] = [
                'id'                        => trim((string) $item->id),
                'item_ple'                  => trim((string) ($item->item_ple ?? '')),
                'nombre'                    => trim((string) ($item->nombre ?? '')),
                'cad_recibe'                => trim((string) ($item->CAD_RECIBE ?? '')),
                'fec_inicio_ymd'            => substr($fecInicio, 0, 10),
                'fecha_inicio_depreciacion' => $fecInicio !== '' ? date('d/m/Y', strtotime($fecInicio)) : '',
                'fec_registro_ymd'          => substr($fecReg, 0, 10),
                'fecha_registro'            => $fecReg !== '' ? date('d/m/Y', strtotime($fecReg)) : '',
                'estado_depreciacion'       => trim((string) ($item->estado_depreciacion ?? '')),
                'costo'                     => number_format((float) ($item->base_de_calculo ?? 0), 2, '.', ''),
            ];
        }
        return $out;
    }

    /** Opción: /gestion-almacen-activos-transferidos/{idopcion} */
    public function actionListarActivosFijosTransferidos(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Almacén de Activos Fijos Transferidos');

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $codTrab   = $this->af_nro_documento_usuario();
        $esAdmin   = $this->af_es_admin();

        $qProd = ActivoFijo::where('cod_empresa', '=', $empresaId)
            ->where('modalidad_adquisicion', '=', 'COMPRA')
            ->orderBy('fecha_emision', 'desc');

        $qObra = ActivoFijo::where('modalidad_adquisicion', '=', 'OBRA')
            ->where('cod_empresa', '=', $empresaId)
            ->where('cod_centro', '=', 'CEN0000000000001');

        if (!$esAdmin && $codTrab !== '') {
            $qProd->where('COD_RECIBE', '=', $codTrab);
            $qObra->where('COD_RECIBE', '=', $codTrab);
        }

        return View::make('pages.activos_fijos.almacen_transferidos', [
            'idopcion'  => $idopcion,
            'productos' => $this->formatearProductos($qProd->get()),
            'obras'     => $this->formatearObras($qObra->get()),
        ]);
    }

    /** Opción: /mis-transferencias-activos/{idopcion} */
    public function actionListarMisTransferencias(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Mis Transferencias Realizadas');

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $codTrab   = $this->af_nro_documento_usuario();
        $esAdmin   = $this->af_es_admin();

        $qProd = ActivoFijo::where('cod_empresa', '=', $empresaId)
            ->where('modalidad_adquisicion', '=', 'COMPRA')
            ->orderBy('fecha_emision', 'desc');

        $qObra = ActivoFijo::where('modalidad_adquisicion', '=', 'OBRA')
            ->where('cod_empresa', '=', $empresaId)
            ->where('cod_centro', '=', 'CEN0000000000001');

        if (!$esAdmin && $codTrab !== '') {
            $qProd->where('COD_ASIGNA', '=', $codTrab);
            $qObra->where('COD_ASIGNA', '=', $codTrab);
        }

        return View::make('pages.activos_fijos.mis_transferencias', [
            'idopcion'  => $idopcion,
            'productos' => $this->formatearProductos($qProd->get()),
            'obras'     => $this->formatearObras($qObra->get()),
        ]);
    }

    /** Opción: /activos-asignados/{idopcion} */
    public function actionListarActivosAsignados(string $idopcion)
    {
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl !== 'true') {
            return $validarurl;
        }

        View::share('titulo', 'Reporte General de Activos Fijos Asignados');

        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));

        $productos = ActivoFijo::where('cod_empresa', '=', $empresaId)
            ->where('modalidad_adquisicion', '=', 'COMPRA')
            ->get();

        $obras = ActivoFijo::where('modalidad_adquisicion', '=', 'OBRA')
            ->where('cod_empresa', '=', $empresaId)
            ->get();

        return View::make('pages.activos_fijos.activos_asignados', [
            'idopcion'  => $idopcion,
            'productos' => $this->formatearProductos($productos),
            'obras'     => $this->formatearObras($obras),
        ]);
    }
}
