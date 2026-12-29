<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinConfiguracion extends Model
{
    protected $table = 'FIN_CONFIGURACION';
    public $timestamps = false;
    protected $primaryKey = 'ID_DOCUMENTO';
    public $incrementing = false;
    public $keyType = 'string';
}
