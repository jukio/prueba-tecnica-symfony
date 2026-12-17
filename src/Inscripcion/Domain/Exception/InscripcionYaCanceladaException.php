<?php

declare(strict_types=1);

namespace App\Inscripcion\Domain\Exception;

final class InscripcionYaCanceladaException extends \DomainException
{
    public function __construct()
    {
        parent::__construct('La inscripción ya está cancelada.');
    }
}
