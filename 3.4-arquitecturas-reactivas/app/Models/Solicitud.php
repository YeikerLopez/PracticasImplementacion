<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Solicitud extends Model
{
    public const CATEGORIAS = ['soporte', 'devoluciones', 'reclamos'];

    protected $table = 'solicitudes';

    protected $fillable = ['asunto', 'descripcion', 'categoria', 'estado', 'correlation_id'];

    /** Reacción del suscriptor RegistrarAuditoria. */
    public function auditoria(): HasMany
    {
        return $this->hasMany(AuditoriaEvento::class);
    }

    /** Reacción del suscriptor NotificarResponsable. */
    public function notificacion(): HasOne
    {
        return $this->hasOne(Notificacion::class);
    }
}
