<?php

declare(strict_types=1);

namespace App\Curso\Domain\Exception;

final class PlazasMaximasInvalidasException extends \DomainException
{
    public function __construct(int $plazas)
    {
        parent::__construct(sprintf('Las plazas máximas deben ser al menos 1, se recibió %d.', $plazas));
    }
}
