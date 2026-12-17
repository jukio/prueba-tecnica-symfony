<?php

declare(strict_types=1);

namespace App\Curso\Application\Dto;

final readonly class CursoDto
{
    public function __construct(
        public string $id,
        public string $titulo,
        public \DateTimeImmutable $fechaInicio,
        public int $plazasMaximas,
        public int $plazasLibres,
        public string $estado,
    ) {
    }
}
