<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo CategoriaServicioContabilidad (migrado de WEBCategoriaServicioContabilidad de meta).
 * Tabla: WEB.CATEGORIA_SERVICIO_CONTABILIDAD
 */
class CategoriaServicioContabilidad extends Model
{
    protected $table      = 'WEB.CATEGORIA_SERVICIO_CONTABILIDAD';
    protected $primaryKey = 'COD_CAT_SERV_CONT';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
