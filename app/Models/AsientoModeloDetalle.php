<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo AsientoModeloDetalle (migrado de WEBAsientoModeloDetalle de meta).
 * Tabla: WEB.asientomodelodetalles
 */
class AsientoModeloDetalle extends Model
{
    protected $table      = 'WEB.asientomodelodetalles';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';

    public function cuentacontable()
    {
        return $this->belongsTo(PlanContable::class, 'cuenta_contable_id', 'id');
    }
}
