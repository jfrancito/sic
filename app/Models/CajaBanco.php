<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CajaBanco extends Model
{
    protected $table = 'TES.CAJA_BANCO';
    public $timestamps = false;
    protected $primaryKey = 'COD_CAJA_BANCO';
    public $incrementing = false;
    public $keyType = 'string';
}
