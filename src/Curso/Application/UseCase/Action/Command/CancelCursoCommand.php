<?php

declare(strict_types=1);

namespace App\Curso\Application\UseCase\Action\Command;

final readonly class CancelCursoCommand
{
    public function __construct(public string $id)
    {
    }
}
