<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo DepreciacionActivoFijo (migrado de WEBDepreciacionActivoFijo de meta).
 * Tabla: WEB.depreciacionesactivosfijos
 */
class DepreciacionActivoFijo extends Model
{
    protected $table      = 'WEB.depreciacionesactivosfijos';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';

    public function activo()
    {
        return $this->belongsTo(ActivoFijo::class, 'activo_fijo_id', 'id');
    }
}
