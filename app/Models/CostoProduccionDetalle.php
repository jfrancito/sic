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
        // Enlace explícito a VARCHAR para evitar CONVERT_IMPLICIT y habilitar Clustered Index Seek en PK_costo_produccion_detalle_1
        $varcharMap = [
            'produccion_id' => 'VARCHAR(16)',
            'tipo'          => 'VARCHAR(2)',
            'tipo_det'      => 'VARCHAR(3)',
            'producto_id'   => 'VARCHAR(100)',
        ];
        foreach ($this->primaryKey as $key) {
            $val = $this->getAttribute($key);
            if (isset($varcharMap[$key])) {
                $query->whereRaw("[{$key}] = CAST(? AS {$varcharMap[$key]})", [$val]);
            } else {
                $query->where($key, '=', $val);
            }
        }

        return $query;
    }
}
