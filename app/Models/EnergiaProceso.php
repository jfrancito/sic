<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * EnergiaProceso
 * Modelo asociado a CON.ENERGIA_PROCESO.
 */
class EnergiaProceso extends Model
{
    protected $table      = 'CON.ENERGIA_PROCESO';
    public $timestamps    = false;
    protected $primaryKey = 'COD_ENERGIA_PROCESO';
    public $incrementing  = false;
    protected $keyType    = 'string';
}
