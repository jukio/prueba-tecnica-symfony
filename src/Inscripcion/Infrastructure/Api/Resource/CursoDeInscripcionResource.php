<?php

declare(strict_types=1);

namespace App\Inscripcion\Infrastructure\Api\Resource;

use Symfony\Component\Serializer\Attribute\Groups;

/**
 * Datos del curso incrustados en una inscripción. No es un recurso de API propio.
 */
final readonly class CursoDeInscripcionResource
{
    public function __construct(
        #[Groups(['inscripcion:read'])]
        public string $id,
        #[Groups(['inscripcion:read'])]
        public string $titulo,
        #[Groups(['inscripcion:read'])]
        public string $fechaInicio,
    ) {
    }
}
