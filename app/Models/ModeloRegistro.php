<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Modelo ModeloRegistro (migrado de WEBModeloRegistro de meta).
 * Tabla: WEB.modeloregistros
 */
class ModeloRegistro extends Model
{
    protected $table      = 'WEB.modeloregistros';
    protected $primaryKey = 'ID';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';

    public function asientomodelo()
    {
        return $this->belongsTo(AsientoModelo::class, 'COD_ASIENTO_MODELO', 'id');
    }

    protected static function boot()
    {
        parent::boot();

        static::saved(function ($model) {
            foreach (['sqlsrv_b_2024', 'sqlsrv_r_2024'] as $connName) {
                if (!config("database.connections.{$connName}")) {
                    continue;
                }
                try {
                    $attributes = $model->getAttributes();
                    $exists = DB::connection($connName)
                        ->table('WEB.modeloregistros')
                        ->where('ID', $model->ID)
                        ->exists();

                    if ($exists) {
                        DB::connection($connName)
                            ->table('WEB.modeloregistros')
                            ->where('ID', $model->ID)
                            ->update($attributes);
                    } else {
                        DB::connection($connName)
                            ->table('WEB.modeloregistros')
                            ->insert($attributes);
                    }
                } catch (\Throwable $e) {
                    Log::error("Error replicando ModeloRegistro (save) a {$connName}", [
                        'id'    => $model->ID,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });

        static::deleted(function ($model) {
            foreach (['sqlsrv_b_2024', 'sqlsrv_r_2024'] as $connName) {
                if (!config("database.connections.{$connName}")) {
                    continue;
                }
                try {
                    DB::connection($connName)
                        ->table('WEB.modeloregistros')
                        ->where('ID', $model->ID)
                        ->delete();
                } catch (\Throwable $e) {
                    Log::error("Error replicando ModeloRegistro (delete) a {$connName}", [
                        'id'    => $model->ID,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        });
    }
}
