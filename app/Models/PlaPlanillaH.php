<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo PlaPlanillaH (migrado de App\Modelos\PLAplanillaH de meta).
 * Conexión: sqlsrv_p (BDPLAINDUMOL) | Tabla: plaplanillah
 */
class PlaPlanillaH extends Model
{
    protected $connection = 'sqlsrv_p';
    protected $table      = 'plaplanillah';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
