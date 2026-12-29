<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo CategoriaActivoFijo (migrado de WEBCategoriaActivoFijo de meta).
 * Tabla: WEB.categoriaactivofijo
 */
class CategoriaActivoFijo extends Model
{
    protected $table      = 'WEB.categoriaactivofijo';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}

