<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo Asiento (migrado de App\Modelos\WEBAsiento de meta).
 * Tabla: WEB.asientos
 */
class Asiento extends Model
{
    protected $table      = 'WEB.asientos';
    protected $primaryKey = 'COD_ASIENTO';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
