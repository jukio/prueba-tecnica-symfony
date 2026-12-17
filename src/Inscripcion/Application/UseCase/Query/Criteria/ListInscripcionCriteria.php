<?php

declare(strict_types=1);

namespace App\Inscripcion\Application\UseCase\Query\Criteria;

final readonly class ListInscripcionCriteria
{
    public function __construct(public string $alumnoId)
    {
    }
}
