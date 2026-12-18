<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo TipoCambio (migrado de App\Modelos\CMPTipoCambio de meta).
 * Tabla: CMP.TIPO_CAMBIO
 */
class TipoCambio extends Model
{
    protected $table      = 'CMP.TIPO_CAMBIO';
    protected $primaryKey = 'FEC_CAMBIO';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
