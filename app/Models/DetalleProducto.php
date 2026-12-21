<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * DetalleProducto
 * Modelo asociado a CMP.DETALLE_PRODUCTO.
 */
class DetalleProducto extends Model
{
    protected $table      = 'CMP.DETALLE_PRODUCTO';
    public $timestamps    = false;
    protected $primaryKey = 'COD_TABLA';
    public $incrementing  = false;
    protected $keyType    = 'string';
}
