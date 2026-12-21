<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo Trabajador (migrado de App\Modelos\Trabajador de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: trabajadores
 */
class Trabajador extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'trabajadores';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
