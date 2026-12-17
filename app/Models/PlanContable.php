<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo PlanContable (migrado de App\Modelos\WEBCuentaContable de meta).
 * Tabla: WEB.cuentacontables
 */
class PlanContable extends Model
{
    protected $table      = 'WEB.cuentacontables';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
