<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * WebKardexSaldo
 * Modelo con clave compuesta y guard anti-negativos para WEB.kardex_saldo usado por el motor de costeo.
 */
class WebKardexSaldo extends Model
{
    protected $table      = 'WEB.kardex_saldo';
    public $timestamps    = false;
    public $incrementing  = false;
    protected $keyType    = 'string';
    protected $primaryKey = ['empresa_id', 'centro_id', 'producto_id', 'proceso', 'fecha', 'activo'];

    protected $fillable = [
        'producto_id',
        'empresa_id',
        'centro_id',
        'proceso',
        'fecha',
        'cantidad',
        'costo_uni',
        'total',
        'fec_mod',
        'activo',
    ];

    public function getKeyName()
    {
        return $this->primaryKey;
    }

    protected function setKeysForSaveQuery($query)
    {
        $varchar16Keys = ['empresa_id', 'centro_id', 'producto_id'];
        foreach ($this->primaryKey as $key) {
            $val = $this->getAttribute($key);
            if (in_array($key, $varchar16Keys, true)) {
                $query->whereRaw("[{$key}] = CAST(? AS VARCHAR(16))", [$val]);
            } elseif ($key === 'proceso') {
                $query->whereRaw("[{$key}] = CAST(? AS VARCHAR(60))", [$val]);
            } elseif ($key === 'fecha') {
                $query->whereRaw("[{$key}] = CAST(? AS DATE)", [$val]);
            } else {
                $query->where($key, '=', $val);
            }
        }

        return $query;
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            if ($model->cantidad !== null) {
                $cant = (float) $model->cantidad;
                if ($cant < -0.0001) {
                    throw new \Exception("Error: No se permite saldo negativo ({$cant}) en WEB.kardex_saldo para Producto '{$model->producto_id}', Centro '{$model->centro_id}', Proceso '{$model->proceso}', Fecha '{$model->fecha}'. El proceso ha sido cancelado.");
                }
                if ($cant < 0) {
                    $model->cantidad = 0;
                }
            }
            if ($model->costo_uni !== null && (float) $model->costo_uni < 0) {
                throw new \Exception("Error: Se detectó costo unitario negativo ({$model->costo_uni}) en WEB.kardex_saldo para el Producto '{$model->producto_id}', Centro '{$model->centro_id}', Proceso '{$model->proceso}', Fecha '{$model->fecha}'. El proceso ha sido cancelado.");
            }
        });
    }
}
