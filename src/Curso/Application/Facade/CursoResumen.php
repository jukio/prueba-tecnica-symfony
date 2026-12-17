<?php

declare(strict_types=1);

namespace App\Curso\Application\Facade;

/**
 * Datos de un curso que Curso decide compartir con otros BC.
 */
final readonly class CursoResumen
{
    public function __construct(
        public string $id,
        public string $titulo,
        public \DateTimeImmutable $fechaInicio,
    ) {
    }
}
