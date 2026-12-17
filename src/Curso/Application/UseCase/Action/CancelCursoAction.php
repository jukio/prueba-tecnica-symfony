<?php

declare(strict_types=1);

namespace App\Curso\Application\UseCase\Action;

use App\Curso\Application\UseCase\Action\Command\CancelCursoCommand;
use App\Curso\Domain\Exception\CursoNoEncontradoException;
use App\Curso\Domain\Repository\CursoRepositoryInterface;
use App\Curso\Domain\ValueObject\CursoId;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Transaction\TransactionInterface;

/**
 * Cancela el curso y publica CursoWasCancelledEvent dentro de la misma transacción: si un
 * suscriptor de otro BC falla, el curso tampoco queda cancelado.
 */
final readonly class CancelCursoAction
{
    public function __construct(
        private CursoRepositoryInterface $cursos,
        private EventBusInterface $eventBus,
        private TransactionInterface $transaction,
    ) {
    }

    public function execute(CancelCursoCommand $command): void
    {
        $this->transaction->run(function () use ($command): void {
            $id = CursoId::isValid($command->id) ? CursoId::fromString($command->id) : null;
            $curso = null === $id ? null : $this->cursos->findByIdForUpdate($id);

            if (null === $curso) {
                throw new CursoNoEncontradoException($command->id);
            }

            $curso->cancel();
            $this->cursos->save($curso);
            $this->eventBus->publish(...$curso->pullDomainEvents());
        });
    }
}
