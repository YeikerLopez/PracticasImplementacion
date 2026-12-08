<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Dato de prueba para comprobar qué persiste entre contenedores. */
class Visita extends Model
{
    protected $table = 'visitas';

    protected $fillable = ['hostname'];
}
