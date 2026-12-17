<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo: Categoria
 * Tabla: CMP.CATEGORIA (SQL Server — BD operativa)
 *
 * Representa las clasificaciones generales usadas en el Plan de Cuentas.
 */
class Categoria extends Model
{
    protected $table      = 'CMP.CATEGORIA';
    protected $primaryKey = 'COD_CATEGORIA';
    public    $timestamps = false;
    public    $incrementing = false;
    public    $keyType    = 'string';

    protected $fillable = [
        'COD_CATEGORIA',
        'TXT_GRUPO',
        'TXT_PREFIJO',
        'COD_CATEGORIA_SUP',
        'NOM_CATEGORIA',
        'TXT_ABREVIATURA',
        'TXT_GLOSA',
        'COD_CTBLE',
        'CODIGO_SUNAT',
        'NRO_ORDEN',
        'COD_ESTADO',
        'IND_ACTIVO',
    ];

    // ─── Scopes ───────────────────────────────────────────────

    /**
     * Filtra categorías activas.
     */
    public function scopeActivas($query)
    {
        return $query->where('COD_ESTADO', 1);
    }

    /**
     * Filtra por un grupo de categorías contables (ej: CONTABILIDAD_TIPO_CUENTA).
     */
    public function scopeDelGrupo($query, string $grupo)
    {
        return $query->where('TXT_GRUPO', $grupo);
    }
}
