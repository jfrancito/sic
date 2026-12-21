<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * AlmRegistroKardex
 * Modelo con clave compuesta para escritura en ALM.REGISTRO_KARDEX por el motor de Procesar Kardex.
 */
class AlmRegistroKardex extends Model
{
    protected $table      = 'ALM.REGISTRO_KARDEX';
    public $timestamps    = false;
    public $incrementing  = false;
    protected $keyType    = 'string';
    protected $primaryKey = ['COD_REGISTRO_INVENTARIO', 'COD_PRODUCTO', 'COD_CENTRO', 'TIPO_KX', 'TIPO'];

    protected $fillable = [
        'ID',
        'TIPO',
        'TIPO_KX',
        'MES',
        'FEC_EMISION',
        'TIP_DOC',
        'NRO_SERIE',
        'NRO_PROCESO',
        'OPERACION',
        'RUC',
        'CLIENTE',
        'COD_EMPR',
        'COD_CENTRO',
        'CAN_PRODUCTO',
        'CAN_PRECIO_COSTO',
        'COD_PRODUCTO',
        'NOM_PRODUCTO',
        'NOM_CENTRO',
        'COD_MOVIMIENTO',
        'COD_LOTE',
        'COD_ALMACEN',
        'COD_ACTIVO',
        'FEC_USUARIO_CREADO',
        'COD_PRODUCCION',
        'ORDEN_REF',
        'COD_REGISTRO_INVENTARIO',
    ];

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

    public function scopeCentro($query, $centroId)
    {
        if (trim((string) $centroId) !== '') {
            $query->where('COD_CENTRO', '=', $centroId);
        }
        return $query;
    }
}
