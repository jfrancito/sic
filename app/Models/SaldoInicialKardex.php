<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SaldoInicialKardex
 * Modelo asociado a ALM.SALDO_INICIAL_KARDEX con clave compuesta y guard anti-saldo negativo.
 */
class SaldoInicialKardex extends Model
{
    protected $table      = 'ALM.SALDO_INICIAL_KARDEX';
    public $timestamps    = false;
    public $incrementing  = false;
    protected $keyType    = 'string';
    protected $primaryKey = ['COD_EMPR', 'COD_CENTRO', 'COD_ALMACEN', 'COD_LOTE', 'COD_PRODUCTO', 'NOM_MAQ', 'FEC_ACTIVO'];
    protected $guarded    = [];

    public function getKeyName()
    {
        return $this->primaryKey;
    }

    protected function setKeysForSaveQuery($query)
    {
        $charKeys = ['COD_EMPR', 'COD_CENTRO', 'COD_ALMACEN', 'COD_LOTE', 'COD_PRODUCTO'];
        foreach ($this->primaryKey as $key) {
            $val = $this->getAttribute($key);
            if (in_array($key, $charKeys, true)) {
                $query->whereRaw("[{$key}] = CAST(? AS CHAR(16))", [$val]);
            } elseif ($key === 'FEC_ACTIVO') {
                $query->whereRaw("[{$key}] = CAST(? AS DATE)", [$val]);
            } else {
                $query->where($key, '=', $val);
            }
        }

        return $query;
    }

    public function replicateWithoutPrimaryKeys()
    {
        $clone = $this->replicate();
        foreach ($this->getKeyName() as $key) {
            $clone->$key = null;
        }
        return $clone;
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            if ($model->CAN_FIN_MAT !== null) {
                $val = (float) $model->CAN_FIN_MAT;
                if ($val < -0.0001) {
                    throw new \Exception("Error: No se permite saldo negativo ({$val}) en ALM.SALDO_INICIAL_KARDEX para Producto '{$model->COD_PRODUCTO}', Centro '{$model->COD_CENTRO}', Almacén '{$model->COD_ALMACEN}', Lote '{$model->COD_LOTE}', Proceso '{$model->NOM_MAQ}', Fecha '{$model->FEC_ACTIVO}'. El proceso ha sido cancelado.");
                }
                if ($val < 0) {
                    $model->CAN_FIN_MAT = 0;
                }
            }
        });
    }
}
