<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo VerificacionPlanilla (migrado de App\Modelos\Verificacion de meta).
 * Tabla: VERIFICACION
 */
class VerificacionPlanilla extends Model
{
    protected $table     = 'VERIFICACION';
    public $incrementing = false;
    public $timestamps   = false;
    protected $keyType   = 'string';
}
