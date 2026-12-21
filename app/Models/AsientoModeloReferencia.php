<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo AsientoModeloReferencia (migrado de WEBAsientoModeloReferencia de meta).
 * Tabla: WEB.asientomodeloreferencias
 */
class AsientoModeloReferencia extends Model
{
    protected $table      = 'WEB.asientomodeloreferencias';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
