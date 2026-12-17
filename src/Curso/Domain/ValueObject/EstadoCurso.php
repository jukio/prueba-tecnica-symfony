<?php

declare(strict_types=1);

namespace App\Curso\Domain\ValueObject;

enum EstadoCurso: string
{
    case Abierto = 'abierto';
    case Cancelado = 'cancelado';
}
