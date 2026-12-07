<?php

namespace App\Exceptions;

use RuntimeException;

/** La categoría de la solicitud no tiene a quién notificar. */
class SinResponsable extends RuntimeException
{
    public function __construct(string $mensaje, public readonly ?int $solicitudId = null)
    {
        parent::__construct($mensaje);
    }
}
