<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo CmpDetalleProductoAF (migrado de CMPDetalleProductoAF de meta).
 * Tabla: CMP.DETALLE_PRODUCTO_AF
 */
class CmpDetalleProductoAF extends Model
{
    protected $table      = 'CMP.DETALLE_PRODUCTO_AF';
    protected $primaryKey = 'COD_TABLA';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
