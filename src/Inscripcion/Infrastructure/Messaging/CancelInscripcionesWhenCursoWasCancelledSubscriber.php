<?php

declare(strict_types=1);

namespace App\Inscripcion\Infrastructure\Messaging;

use App\Curso\Domain\Event\CursoWasCancelledEvent;
use App\Inscripcion\Application\UseCase\Action\CancelInscripcionesDeCursoAction;
use App\Inscripcion\Application\UseCase\Action\Command\CancelInscripcionesDeCursoCommand;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Caso B. Reacciona al evento que Curso publica; Curso no sabe que existe este suscriptor.
 */
#[AsEventListener]
final readonly class CancelInscripcionesWhenCursoWasCancelledSubscriber
{
    public function __construct(private CancelInscripcionesDeCursoAction $cancelInscripciones)
    {
    }

    public function __invoke(CursoWasCancelledEvent $evento): void
    {
        $this->cancelInscripciones->execute(new CancelInscripcionesDeCursoCommand($evento->cursoId));
    }
}
