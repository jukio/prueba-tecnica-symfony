<?php

declare(strict_types=1);

namespace App\Inscripcion\Domain\Exception;

final class CursoSinPlazasException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('El curso no tiene plazas libres.');
    }
}
