<?php

declare(strict_types=1);

namespace App\Inscripcion\Domain\Exception;

final class CursoNoAbiertoException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('El curso no admite inscripciones porque no está abierto.');
    }
}
