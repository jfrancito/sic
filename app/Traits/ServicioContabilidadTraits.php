<?php

namespace App\Traits;

use App\Models\CategoriaServicioContabilidad;
use App\Models\ServicioContabilidad;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Servicio Contabilidad" (Producto Contabilidad).
 * Migrado de ConfiguracionServicioContabilidadTraits de meta.
 */
trait ServicioContabilidadTraits
{
    /**
     * Lista los servicios de contabilidad (todos o filtrados por categoría),
     * normalizando espacios de columnas CHAR(16) de SQL Server.
     */
    private function sc_listar_servicios(?string $codCategoria = null)
    {
        $codCategoria = trim((string) ($codCategoria ?? ''));

        $query = ServicioContabilidad::leftJoin('users as ucrea', DB::raw('RTRIM(ucrea.id)'), '=', DB::raw('RTRIM(WEB.SERVICIO_CONTABILIDAD.COD_USUARIO_CREA_AUD)'))
            ->leftJoin('users as umod', DB::raw('RTRIM(umod.id)'), '=', DB::raw('RTRIM(WEB.SERVICIO_CONTABILIDAD.COD_USUARIO_MODIF_AUD)'))
            ->select(
                DB::raw('RTRIM(WEB.SERVICIO_CONTABILIDAD.COD_SERV_CONT) as COD_SERV_CONT'),
                DB::raw('RTRIM(WEB.SERVICIO_CONTABILIDAD.COD_CAT_SERV_CONT) as COD_CAT_SERV_CONT'),
                'WEB.SERVICIO_CONTABILIDAD.TXT_CAT_SERV_CONT',
                'WEB.SERVICIO_CONTABILIDAD.NOM_SERVICIO',
                DB::raw('RTRIM(ISNULL(WEB.SERVICIO_CONTABILIDAD.COD_USUARIO_CREA_AUD, \'\')) as COD_USUARIO_CREA_AUD'),
                'ucrea.nombre as TXT_USUARIO_CREA',
                'WEB.SERVICIO_CONTABILIDAD.FEC_USUARIO_CREA_AUD',
                DB::raw('RTRIM(ISNULL(WEB.SERVICIO_CONTABILIDAD.COD_USUARIO_MODIF_AUD, \'\')) as COD_USUARIO_MODIF_AUD'),
                'umod.nombre as TXT_USUARIO_MODIF',
                'WEB.SERVICIO_CONTABILIDAD.FEC_USUARIO_MODIF_AUD',
                'WEB.SERVICIO_CONTABILIDAD.COD_ESTADO'
            )
            ->orderBy('WEB.SERVICIO_CONTABILIDAD.NOM_SERVICIO', 'asc');

        if ($codCategoria !== '') {
            $query->whereRaw('RTRIM(WEB.SERVICIO_CONTABILIDAD.COD_CAT_SERV_CONT) = ?', [$codCategoria]);
        }

        return $query->get();
    }

    /** Obtiene un servicio por su código (ignorando espacios finales CHAR(16)). */
    private function sc_obtener_servicio(string $codServicio): ?ServicioContabilidad
    {
        $cod = trim($codServicio);
        if ($cod === '') {
            return null;
        }
        return ServicioContabilidad::whereRaw('RTRIM(COD_SERV_CONT) = ?', [$cod])->first();
    }

    /** Obtiene una categoría de servicio por su código. */
    private function sc_obtener_categoria(string $codCategoria): ?CategoriaServicioContabilidad
    {
        $cod = trim($codCategoria);
        if ($cod === '') {
            return null;
        }
        return CategoriaServicioContabilidad::whereRaw('RTRIM(COD_CAT_SERV_CONT) = ?', [$cod])->first();
    }

    /**
     * Retorna array [COD_CAT_SERV_CONT (sin espacios) => NOM_CATEGORIA] de categorías activas
     * (incluyendo opcionalmente $incluirId si está inactiva al editar un registro existente).
     */
    private function sc_array_categorias_servicio(?string $incluirId = null): array
    {
        $incluirId = trim((string) ($incluirId ?? ''));

        $rows = CategoriaServicioContabilidad::where(function ($q) use ($incluirId) {
                $q->where('COD_ESTADO', '=', 1);
                if ($incluirId !== '') {
                    $q->orWhereRaw('RTRIM(COD_CAT_SERV_CONT) = ?', [$incluirId]);
                }
            })
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->get(['COD_CAT_SERV_CONT', 'NOM_CATEGORIA']);

        $out = [];
        foreach ($rows as $r) {
            $out[trim((string) $r->COD_CAT_SERV_CONT)] = trim((string) $r->NOM_CATEGORIA);
        }
        return $out;
    }
}
