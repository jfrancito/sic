<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Modelo ActivoFijo (migrado de WEBActivoFijo de meta).
 * Tabla: WEB.activosfijos
 */
class ActivoFijo extends Model
{
    protected $table      = 'WEB.activosfijos';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';

    public function categoria()
    {
        return $this->belongsTo(CategoriaActivoFijo::class, 'categoria_activo_fijo_id', 'id');
    }

    public function obtenerAlmacen(): string
    {
        $empresaId = trim((string) (Session::get('empresa')->COD_EMPR ?? ''));
        $almacen   = DB::table('ALM.ALMACEN')
            ->select('COD_ALMACEN')
            ->where('COD_EMPR', '=', $empresaId)
            ->where('COD_ESTADO', '=', '1')
            ->where('COD_ACTIVO', '=', '1')
            ->where('NOM_ALMACEN', 'LIKE', '%FIJO%')
            ->first();

        return $almacen ? trim((string) $almacen->COD_ALMACEN) : '';
    }

    public function obtenerActivoFijoAlmacen(string $productoId, string $documentoId): array
    {
        return DB::select('EXEC WEB.LISTAR_ACTIVOS_FIJOS_NEWPRC ?, ?', [$documentoId, $productoId]);
    }

    public function obtenerCategoriaActivoFijo(object $producto): string
    {
        $consulta = DB::table('CMP.DETALLE_PRODUCTO_AF')
            ->where('COD_TABLA', '=', $producto->COD_TABLA_AF ?? '')
            ->where('COD_PRODUCTO', '=', $producto->COD_PRODUCTO ?? '')
            ->first();

        return $consulta ? trim((string) $consulta->COD_CAT_ACTFIJO) : '';
    }
}
