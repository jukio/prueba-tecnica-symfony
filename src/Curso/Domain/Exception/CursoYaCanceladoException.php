<?php

declare(strict_types=1);

namespace App\Curso\Domain\Exception;

final class CursoYaCanceladoException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('El curso ya está cancelado.');
    }
}
