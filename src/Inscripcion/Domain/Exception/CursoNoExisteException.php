<?php

declare(strict_types=1);

namespace App\Inscripcion\Domain\Exception;

final class CursoNoExisteException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('El curso indicado no existe.');
    }
}
