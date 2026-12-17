<?php

declare(strict_types=1);

namespace App\Curso\Application\UseCase\Query\Criteria;

final readonly class GetCursoCriteria
{
    public function __construct(public string $id)
    {
    }
}
