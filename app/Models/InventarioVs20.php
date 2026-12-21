<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * InventarioVs20
 * Modelo de representación de la opción Inventario vs 20 (migrado desde meta/app/Modelos/InventarioVs20.php).
 */
class InventarioVs20 extends Model
{
    protected $table      = 'WEB.opciones';
    protected $primaryKey = 'id';
    public $timestamps    = false;
    public $incrementing  = false;
    protected $keyType    = 'string';
}
