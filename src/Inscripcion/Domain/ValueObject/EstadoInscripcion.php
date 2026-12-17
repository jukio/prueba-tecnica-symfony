<?php

declare(strict_types=1);

namespace App\Inscripcion\Domain\ValueObject;

enum EstadoInscripcion: string
{
    case Activa = 'activa';
    case Cancelada = 'cancelada';
}
