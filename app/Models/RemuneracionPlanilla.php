<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo RemuneracionPlanilla (migrado de App\Modelos\Remuneracion de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: remuneracions
 */
class RemuneracionPlanilla extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'remuneracions';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
