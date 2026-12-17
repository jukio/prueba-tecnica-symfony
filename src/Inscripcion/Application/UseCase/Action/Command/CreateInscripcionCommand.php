<?php

declare(strict_types=1);

namespace App\Inscripcion\Application\UseCase\Action\Command;

final readonly class CreateInscripcionCommand
{
    public function __construct(
        public string $alumnoId,
        public string $cursoId,
    ) {
    }
}
