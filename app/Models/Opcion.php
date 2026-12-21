<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo Opcion (migrado de App\Modelos\WEBOpcion de meta).
 * Tabla: WEB.opciones
 */
class Opcion extends Model
{
    protected $table      = 'WEB.opciones';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
