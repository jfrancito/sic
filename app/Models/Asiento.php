<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo para la tabla WEB.asientos.
 */
class Asiento extends Model
{
    protected $table = 'WEB.asientos';
    public $timestamps = false;
    protected $primaryKey = 'COD_ASIENTO';
    public $incrementing = false;
    protected $keyType = 'string';
}
