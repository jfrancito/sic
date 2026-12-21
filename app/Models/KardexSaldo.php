<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * KardexSaldo
 * Modelo asociado a la tabla WEB.kardex_saldo (saldos iniciales de inventario por proceso).
 */
class KardexSaldo extends Model
{
    protected $table      = 'WEB.kardex_saldo';
    protected $primaryKey = 'id';
    public $timestamps    = false;
    public $incrementing  = false;
    protected $keyType    = 'string';
}
