<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Centro extends Model
{
    protected $table = 'ALM.CENTRO';
    public $timestamps = false;
    protected $primaryKey = 'COD_CENTRO';
    public $incrementing = false;
    public $keyType = 'string';
}
