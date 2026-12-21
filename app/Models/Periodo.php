<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo para la tabla CON.PERIODO.
 */
class Periodo extends Model
{
    protected $table = 'CON.PERIODO';
    public $timestamps = false;
    protected $primaryKey = 'COD_PERIODO';
    public $incrementing = false;
    protected $keyType = 'string';
}
