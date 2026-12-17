<?php

declare(strict_types=1);

namespace App\Inscripcion\Application\UseCase\Action;

use App\Inscripcion\Application\UseCase\Action\Command\CancelInscripcionesDeCursoCommand;
use App\Inscripcion\Domain\Repository\InscripcionRepositoryInterface;
use App\Inscripcion\Domain\ValueObject\CursoId;

/**
 * Caso B (lado Inscripcion). Idempotente: si no quedan inscripciones activas, no hace nada.
 */
final readonly class CancelInscripcionesDeCursoAction
{
    public function __construct(private InscripcionRepositoryInterface $inscripciones)
    {
    }

    public function execute(CancelInscripcionesDeCursoCommand $command): void
    {
        $activas = $this->inscripciones->findActivasByCurso(CursoId::fromString($command->cursoId));

        foreach ($activas as $inscripcion) {
            $inscripcion->cancel();
        }

        $this->inscripciones->saveAll($activas);
    }
}
