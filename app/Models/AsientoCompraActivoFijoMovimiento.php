<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo AsientoCompraActivoFijoMovimiento (migrado de WEBAsientoCompraActivoFijoMovimiento de meta).
 * Tabla: WEB.asientoscompraactivosfijosmovimientos
 */
class AsientoCompraActivoFijoMovimiento extends Model
{
    protected $table      = 'WEB.asientoscompraactivosfijosmovimientos';
    protected $primaryKey = 'COD_ASIENTO_MOVIMIENTO';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
