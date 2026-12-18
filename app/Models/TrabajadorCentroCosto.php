<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo TrabajadorCentroCosto (migrado de App\Modelos\TrabajadorCentroCosto de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: trabajador_centro_costo
 */
class TrabajadorCentroCosto extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'trabajador_centro_costo';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
