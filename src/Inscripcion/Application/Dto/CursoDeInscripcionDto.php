<?php

declare(strict_types=1);

namespace App\Inscripcion\Application\Dto;

/**
 * Cómo ve Inscripcion a un curso: solo lo que necesita para mostrarlo, en su propio lenguaje.
 */
final readonly class CursoDeInscripcionDto
{
    public function __construct(
        public string $id,
        public string $titulo,
        public \DateTimeImmutable $fechaInicio,
    ) {
    }
}
