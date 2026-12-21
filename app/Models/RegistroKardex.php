<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Modelo RegistroKardex (migrado de App\Modelos\ALMRegistroKardex de meta).
 * Tabla: ALM.REGISTRO_KARDEX
 */
class RegistroKardex extends Model
{
    protected $table      = 'ALM.REGISTRO_KARDEX';
    protected $primaryKey = 'ID';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';

    /** Filtro opcional por centro (idéntico a scopeCentro de meta). */
    public function scopeCentro(Builder $query, ?string $centroId): Builder
    {
        if (trim((string) $centroId) !== '') {
            $query->where('COD_CENTRO', '=', trim((string) $centroId));
        }

        return $query;
    }
}
