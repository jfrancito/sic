<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo ConPeriodo (migrado de App\Modelos\CONPeriodo de meta).
 * Conexión: sqlsrv | Tabla: CON.PERIODO
 */
class ConPeriodo extends Model
{
    protected $table      = 'CON.PERIODO';
    protected $primaryKey = 'COD_PERIODO';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
