<?php

declare(strict_types=1);

namespace App\Inscripcion\Application\Dto;

final readonly class InscripcionConCursoDto
{
    public function __construct(
        public string $id,
        public string $estado,
        public ?CursoDeInscripcionDto $curso,
    ) {
    }
}
