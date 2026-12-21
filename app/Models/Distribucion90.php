<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Distribucion90
 * Modelo asociado a la tabla WEB.COSTO_PRODUCCION_DETALLE (migrado desde meta/app/Modelos/Distribucion90.php).
 */
class Distribucion90 extends Model
{
    protected $table     = 'WEB.COSTO_PRODUCCION_DETALLE';
    public $timestamps   = false;
    public $incrementing = false;
    protected $keyType   = 'string';

    protected $fillable = [
        'produccion_id',
        'tipo',
        'tipo_det',
        'producto_id',
        'nro_item',
        'can_kg',
        'costo',
        'valor',
        'fecha_mod',
        'activo',
        'fecha',
        'servicio',
    ];
}
