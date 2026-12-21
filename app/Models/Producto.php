<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo Producto (migrado de App\Modelos\ALMProducto de meta).
 * Tabla: ALM.PRODUCTO
 */
class Producto extends Model
{
    protected $table      = 'ALM.PRODUCTO';
    protected $primaryKey = 'COD_PRODUCTO';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
