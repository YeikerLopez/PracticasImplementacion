<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * EVENTO DE DOMINIO: "se creó una solicitud".
 *
 * Lleva solo lo necesario para reaccionar: el id de la solicitud, la fecha y el
 * correlation_id de la operación. El productor no sabe quién lo escucha.
 *
 * ShouldDispatchAfterCommit: si se publica dentro de una transacción, Laravel lo
 * entrega recién cuando la transacción se confirma; si se revierte, no se publica.
 */
final class SolicitudCreada implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public readonly int $solicitudId,
        public readonly string $fecha,
        public readonly string $correlationId,
    ) {}
}
