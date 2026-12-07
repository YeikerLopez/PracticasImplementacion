<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditoriaEvento extends Model
{
    public $timestamps = false;

    protected $table = 'auditoria_eventos';

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = ['evento', 'solicitud_id', 'correlation_id', 'ejecutado_por', 'proceso', 'registrado_en'];

    protected function casts(): array
    {
        return ['registrado_en' => 'datetime', 'proceso' => 'integer'];
    }
}
