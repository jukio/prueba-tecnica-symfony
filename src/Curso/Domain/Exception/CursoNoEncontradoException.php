<?php

declare(strict_types=1);

namespace App\Curso\Domain\Exception;

final class CursoNoEncontradoException extends \DomainException
{
    public function __construct(string $id)
    {
        parent::__construct(sprintf('No existe el curso "%s".', $id));
    }
}
