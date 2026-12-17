<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo ServicioContabilidad (migrado de WEBServicioContabilidad de meta).
 * Tabla: WEB.SERVICIO_CONTABILIDAD
 */
class ServicioContabilidad extends Model
{
    protected $table      = 'WEB.SERVICIO_CONTABILIDAD';
    protected $primaryKey = 'COD_SERV_CONT';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
