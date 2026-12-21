<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * CostoProduccionDetalle
 * Modelo con clave compuesta para WEB.costo_produccion_detalle usado por el motor de costeo.
 */
class CostoProduccionDetalle extends Model
{
    protected $table      = 'web.costo_produccion_detalle';
    public $timestamps    = false;
    public $incrementing  = false;
    protected $keyType    = 'string';
    protected $primaryKey = ['produccion_id', 'tipo', 'tipo_det', 'producto_id', 'nro_item', 'activo'];

    public function getKeyName()
    {
        return $this->primaryKey;
    }

    protected function setKeysForSaveQuery($query)
    {
        foreach ($this->primaryKey as $key) {
            $query->where($key, '=', $this->getAttribute($key));
        }

        return $query;
    }
}
