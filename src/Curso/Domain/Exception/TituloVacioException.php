<?php

declare(strict_types=1);

namespace App\Curso\Domain\Exception;

final class TituloVacioException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('El título del curso no puede estar vacío.');
    }
}
