<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo ServContServOsiris (migrado de App\Modelos\WEBServContServOsiris de meta).
 * Tabla: WEB.SERV_CONT_SERV_OSIRIS
 */
class ServContServOsiris extends Model
{
    protected $table      = 'WEB.SERV_CONT_SERV_OSIRIS';
    protected $primaryKey = 'COD_SERV_CONT_SERV_OSIRIS';
    public $incrementing  = false;
    public $timestamps    = false;
    protected $keyType    = 'string';
}
