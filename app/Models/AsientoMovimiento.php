<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo para la tabla WEB.asientomovimientos.
 */
class AsientoMovimiento extends Model
{
    protected $table = 'WEB.asientomovimientos';
    public $timestamps = false;
    protected $primaryKey = 'COD_ASIENTO_MOVIMIENTO';
    public $incrementing = false;
    protected $keyType = 'string';
}
