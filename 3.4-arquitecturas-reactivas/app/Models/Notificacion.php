<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notificacion extends Model
{
    public $timestamps = false;

    protected $table = 'notificaciones';

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = ['solicitud_id', 'destinatario', 'mensaje', 'canal', 'correlation_id', 'ejecutado_por', 'proceso', 'enviada_en'];

    protected function casts(): array
    {
        return ['enviada_en' => 'datetime', 'proceso' => 'integer'];
    }
}
