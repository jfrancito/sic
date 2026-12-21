<?php

namespace App\Traits;

use App\Models\CategoriaServicioContabilidad;
use Illuminate\Support\Facades\DB;

/**
 * Lógica de datos exclusiva de la opción "Categoría Servicio Contabilidad"
 * (gestion-categoria-servicio-contabilidad).
 * Migrado de ConfiguracionServicioContabilidadTraits de meta.
 */
trait CategoriaServicioContabilidadTraits
{
    /**
     * Lista todas las categorías de servicio de contabilidad,
     * limpiando espacios finales de columnas CHAR(16) de SQL Server.
     */
    private function csc_listar_categorias()
    {
        return CategoriaServicioContabilidad::select(
                DB::raw('RTRIM(COD_CAT_SERV_CONT) as COD_CAT_SERV_CONT'),
                DB::raw('RTRIM(ISNULL(NOM_CATEGORIA, \'\')) as NOM_CATEGORIA'),
                DB::raw('RTRIM(ISNULL(COD_USUARIO_CREA_AUD, \'\')) as COD_USUARIO_CREA_AUD'),
                'FEC_USUARIO_CREA_AUD',
                DB::raw('RTRIM(ISNULL(COD_USUARIO_MODIF_AUD, \'\')) as COD_USUARIO_MODIF_AUD'),
                'FEC_USUARIO_MODIF_AUD',
                'COD_ESTADO'
            )
            ->orderBy('NOM_CATEGORIA', 'asc')
            ->get();
    }

    /** Obtiene una categoría por su código (ignorando espacios finales CHAR(16)). */
    private function csc_obtener_categoria(string $codCategoria): ?CategoriaServicioContabilidad
    {
        $cod = trim($codCategoria);
        if ($cod === '') {
            return null;
        }
        return CategoriaServicioContabilidad::whereRaw('RTRIM(COD_CAT_SERV_CONT) = ?', [$cod])->first();
    }
}
