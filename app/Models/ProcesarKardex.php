<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * ProcesarKardex
 * Histórico de ejecuciones de Procesar Kardex (WEB.historico_proceso_kardex).
 */
class ProcesarKardex extends Model
{
    protected $table      = 'WEB.historico_proceso_kardex';
    protected $primaryKey = 'id';
    public $timestamps    = true;
    protected $dateFormat = 'Y-m-d\TH:i:s';

    protected $casts = [
        'fecha_inicio'  => 'datetime',
        'fecha_termino' => 'datetime',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    protected $fillable = [
        'cod_empr',
        'nom_empr',
        'cod_centro',
        'nom_centro',
        'anio',
        'mes',
        'fecha_ini',
        'fecha_fin',
        'tipo_proceso',
        'estado',
        'etapa_fallo',
        'mensaje',
        'motivo_error',
        'registros_cascara',
        'registros_maquila',
        'tiempo_segundos',
        'cod_usuario',
        'nom_usuario',
        'fecha_inicio',
        'fecha_termino',
        'created_at',
        'updated_at',
    ];

    /** Formato compatible con SQL Server (ISO 8601 sin zona) al guardar. */
    public function fromDateTime($value)
    {
        return empty($value) ? $value : $this->asDateTime($value)->format('Y-m-d\TH:i:s');
    }

    /** Parsea fechas de SQL Server tolerando milisegundos (.000) y formatos con espacio. */
    protected function asDateTime($value)
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        if (is_numeric($value)) {
            return Carbon::createFromTimestamp($value);
        }

        if (is_string($value)) {
            $value = trim($value);
            $value = (string) preg_replace('/\.\d+$/', '', $value);
            try {
                return Carbon::parse($value);
            } catch (\Throwable $e) {
                return parent::asDateTime($value);
            }
        }

        return parent::asDateTime($value);
    }

    /** Serialización limpia de fechas en JSON (YYYY-MM-DD HH:MM:SS). */
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }

    public function scopeEmpresa($query, $codEmpr)
    {
        if (!empty($codEmpr) && $codEmpr !== 'TOD') {
            $query->where('cod_empr', '=', $codEmpr);
        }
        return $query;
    }

    public function scopeAnio($query, $anio)
    {
        if (!empty($anio) && $anio !== 'TOD') {
            $query->where('anio', '=', (int) $anio);
        }
        return $query;
    }

    public function scopeMes($query, $mes)
    {
        if (!empty($mes) && $mes !== 'TOD') {
            $query->where('mes', '=', (int) $mes);
        }
        return $query;
    }

    public function scopeEstado($query, $estado)
    {
        if (!empty($estado) && $estado !== 'TOD') {
            $query->where('estado', '=', $estado);
        }
        return $query;
    }

    public function scopeCentro($query, $codCentro)
    {
        if (!empty($codCentro) && $codCentro !== 'TOD') {
            $query->where('cod_centro', '=', $codCentro);
        }
        return $query;
    }
}
