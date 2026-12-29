<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo AsientoCompraActivoFijo (migrado de WEBAsientoCompraActivoFijo de meta).
 * Tabla: WEB.asientoscompraactivosfijos
 */
class AsientoCompraActivoFijo extends Model
{
    protected $table      = 'WEB.asientoscompraactivosfijos';
    protected $primaryKey = 'COD_ASIENTO';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
