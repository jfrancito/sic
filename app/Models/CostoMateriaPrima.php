<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * CostoMateriaPrima
 * Modelo con clave compuesta para web.costo_materia_prima.
 */
class CostoMateriaPrima extends Model
{
    protected $table      = 'web.costo_materia_prima';
    public $timestamps    = false;
    public $incrementing  = false;
    protected $keyType    = 'string';
    protected $primaryKey = ['empresa_id', 'centro_id', 'producto_id', 'proceso', 'produccion_id', 'fecha', 'activo'];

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
