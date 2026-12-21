<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo para la tabla CMP.TIPO_CAMBIO.
 */
class TipoCambio extends Model
{
    protected $table = 'CMP.TIPO_CAMBIO';
    public $timestamps = false;
    protected $primaryKey = 'FEC_CAMBIO';
    public $incrementing = false;
    protected $keyType = 'string';
}
