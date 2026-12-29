<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo GvyConciliacionCuenta (migrado de App\Modelos\GvyConciliacionCuenta de meta).
 * Conexión: sqlsrv | Tabla: WEB.gvy_conciliacion_cuentas
 */
class GvyConciliacionCuenta extends Model
{
    protected $table      = 'WEB.gvy_conciliacion_cuentas';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
