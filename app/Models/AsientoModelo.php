<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo AsientoModelo (migrado de WEBAsientoModelo de meta).
 * Tabla: WEB.asientomodelos
 */
class AsientoModelo extends Model
{
    protected $table      = 'WEB.asientomodelos';
    protected $primaryKey = 'id';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';

    public function tipoasiento()
    {
        return $this->belongsTo(Categoria::class, 'tipo_asiento_id', 'COD_CATEGORIA');
    }

    public function moneda()
    {
        return $this->belongsTo(Categoria::class, 'moneda_id', 'COD_CATEGORIA');
    }

    public function scopeTipoasiento($query, $tipoasiento)
    {
        if (trim((string) $tipoasiento) !== '' && trim((string) $tipoasiento) !== 'TODO') {
            $query->where('tipo_asiento_id', '=', $tipoasiento);
        }
        return $query;
    }
}
