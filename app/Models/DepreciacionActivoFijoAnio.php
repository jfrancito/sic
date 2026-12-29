<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo DepreciacionActivoFijoAnio (migrado de WEBDepreciacionActivosFijosAnio de meta).
 * Tabla: WEB.depreciacionactivosfijosanio
 */
class DepreciacionActivoFijoAnio extends Model
{
    protected $table      = 'WEB.depreciacionactivosfijosanio';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
