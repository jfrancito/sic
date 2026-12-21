<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo para la tabla TES.CAJA_BANCO.
 */
class CajaBanco extends Model
{
    protected $table = 'TES.CAJA_BANCO';
    public $timestamps = false;
    protected $primaryKey = 'COD_CAJA_BANCO';
    public $incrementing = false;
    protected $keyType = 'string';

    /**
     * Relación con la cuenta contable asociada en WEB.cuentacontables.
     */
    public function cuentacontable()
    {
        return $this->belongsTo(PlanContable::class, 'TXT_TIPO_REFERENCIA', 'id');
    }
}
