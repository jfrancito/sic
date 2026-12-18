<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo AjustePlame (migrado de App\Modelos\AjustePlame de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: ajusteplame
 */
class AjustePlame extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'ajusteplame';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
