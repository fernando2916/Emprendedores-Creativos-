<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionTienda extends Model
{
    protected $table = 'configuracion_tienda';

    protected $fillable = [
        'titular_cuenta',
        'banco',
        'clabe',
        'numero_cuenta',
        'tipo_cuenta',
    ];
}