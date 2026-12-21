<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo AsientoMovimiento (migrado de App\Modelos\WEBAsientoMovimiento de meta).
 * Tabla: WEB.asientomovimientos
 */
class AsientoMovimiento extends Model
{
    protected $table      = 'WEB.asientomovimientos';
    protected $primaryKey = 'COD_ASIENTO_MOVIMIENTO';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
