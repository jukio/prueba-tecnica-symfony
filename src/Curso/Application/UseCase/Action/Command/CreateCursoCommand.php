<?php

declare(strict_types=1);

namespace App\Curso\Application\UseCase\Action\Command;

final readonly class CreateCursoCommand
{
    public function __construct(
        public string $titulo,
        public \DateTimeImmutable $fechaInicio,
        public int $plazasMaximas,
    ) {
    }
}
