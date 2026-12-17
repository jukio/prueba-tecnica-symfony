<?php

declare(strict_types=1);

namespace App\Inscripcion\Application\UseCase\Action;

use App\Curso\Application\Facade\CursoFacadeInterface;
use App\Curso\Application\Facade\ReservaPlazaResultado;
use App\Inscripcion\Application\UseCase\Action\Command\CreateInscripcionCommand;
use App\Inscripcion\Domain\Entity\Inscripcion;
use App\Inscripcion\Domain\Exception\CursoNoAbiertoException;
use App\Inscripcion\Domain\Exception\CursoNoExisteException;
use App\Inscripcion\Domain\Exception\CursoSinPlazasException;
use App\Inscripcion\Domain\Exception\InscripcionDuplicadaException;
use App\Inscripcion\Domain\Repository\InscripcionRepositoryInterface;
use App\Inscripcion\Domain\ValueObject\AlumnoId;
use App\Inscripcion\Domain\ValueObject\CursoId;
use App\Inscripcion\Domain\ValueObject\InscripcionId;
use App\Shared\Application\Transaction\TransactionInterface;

/**
 * Caso A. Reserva la plaza en Curso (que bloquea la fila del curso) y después comprueba duplicados:
 * con el bloqueo tomado, dos peticiones del mismo alumno se serializan y la segunda ve a la primera.
 * Todo ocurre en una transacción: si algo falla, la plaza reservada se deshace.
 */
final readonly class CreateInscripcionAction
{
    public function __construct(
        private InscripcionRepositoryInterface $inscripciones,
        private CursoFacadeInterface $cursos,
        private TransactionInterface $transaction,
    ) {
    }

    /**
     * @return string identificador de la inscripción creada
     *
     * @throws CursoNoExisteException
     * @throws CursoNoAbiertoException
     * @throws CursoSinPlazasException
     * @throws InscripcionDuplicadaException
     */
    public function execute(CreateInscripcionCommand $command): string
    {
        return $this->transaction->run(function () use ($command): string {
            $resultado = $this->cursos->reservarPlaza($command->cursoId);

            match ($resultado) {
                ReservaPlazaResultado::Reservada => null,
                ReservaPlazaResultado::CursoNoExiste => throw new CursoNoExisteException(),
                ReservaPlazaResultado::CursoNoAbierto => throw new CursoNoAbiertoException(),
                ReservaPlazaResultado::SinPlazas => throw new CursoSinPlazasException(),
            };

            $alumnoId = AlumnoId::fromString($command->alumnoId);
            $cursoId = CursoId::fromString($command->cursoId);

            if ($this->inscripciones->existsActiva($alumnoId, $cursoId)) {
                throw new InscripcionDuplicadaException();
            }

            $inscripcion = Inscripcion::create(InscripcionId::generate(), $alumnoId, $cursoId);
            $this->inscripciones->save($inscripcion);

            return $inscripcion->id()->value();
        });
    }
}
