<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empresa extends Model
{
    protected $table = 'STD.EMPRESA';
    public $timestamps = false;
    protected $primaryKey = 'COD_EMPR';
    public $incrementing = false;
    public $keyType = 'string';
}
