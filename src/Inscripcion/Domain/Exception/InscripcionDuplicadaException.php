<?php

declare(strict_types=1);

namespace App\Inscripcion\Domain\Exception;

final class InscripcionDuplicadaException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('El alumno ya tiene una inscripción activa en este curso.');
    }
}
