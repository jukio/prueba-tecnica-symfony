<?php

declare(strict_types=1);

namespace App\Tests\Unit\Inscripcion;

use App\Curso\Application\Facade\CursoFacadeInterface;
use App\Curso\Application\Facade\ReservaPlazaResultado;
use App\Inscripcion\Application\UseCase\Action\Command\CreateInscripcionCommand;
use App\Inscripcion\Application\UseCase\Action\CreateInscripcionAction;
use App\Inscripcion\Domain\Entity\Inscripcion;
use App\Inscripcion\Domain\Exception\CursoNoAbiertoException;
use App\Inscripcion\Domain\Exception\CursoNoExisteException;
use App\Inscripcion\Domain\Exception\CursoSinPlazasException;
use App\Inscripcion\Domain\Exception\InscripcionDuplicadaException;
use App\Inscripcion\Domain\Repository\InscripcionRepositoryInterface;
use App\Inscripcion\Domain\ValueObject\AlumnoId;
use App\Inscripcion\Domain\ValueObject\CursoId;
use App\Shared\Application\Transaction\TransactionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CreateInscripcionActionTest extends TestCase
{
    private const string ALUMNO = '3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a02';
    private const string CURSO = '0193a1f0-2b4d-7d0a-8a51-9e7b1c4f6a20';

    #[Test]
    public function should_create_active_inscripcion_when_plaza_is_reserved(): void
    {
        // Given
        $repositorio = new InMemoryInscripcionRepository();
        $action = $this->action($repositorio, ReservaPlazaResultado::Reservada);

        // When
        $id = $action->execute(new CreateInscripcionCommand(self::ALUMNO, self::CURSO));

        // Then
        self::assertCount(1, $repositorio->todas);
        self::assertSame($id, $repositorio->todas[0]->id()->value());
        self::assertTrue($repositorio->todas[0]->isActiva());
    }

    /**
     * @param class-string<\Throwable> $excepcion
     */
    #[Test]
    #[DataProvider('rechazos')]
    public function should_throw_exception_and_not_save_when_curso_rejects_the_reservation(ReservaPlazaResultado $resultado, string $excepcion): void
    {
        // Given
        $repositorio = new InMemoryInscripcionRepository();
        $action = $this->action($repositorio, $resultado);

        // Then
        $this->expectException($excepcion);

        // When
        try {
            $action->execute(new CreateInscripcionCommand(self::ALUMNO, self::CURSO));
        } finally {
            self::assertSame([], $repositorio->todas);
        }
    }

    /**
     * @return iterable<string, array{ReservaPlazaResultado, class-string<\Throwable>}>
     */
    public static function rechazos(): iterable
    {
        yield 'curso inexistente' => [ReservaPlazaResultado::CursoNoExiste, CursoNoExisteException::class];
        yield 'curso cancelado' => [ReservaPlazaResultado::CursoNoAbierto, CursoNoAbiertoException::class];
        yield 'sin plazas' => [ReservaPlazaResultado::SinPlazas, CursoSinPlazasException::class];
    }

    #[Test]
    public function should_throw_exception_when_alumno_already_has_an_active_inscripcion_in_the_curso(): void
    {
        // Given
        $repositorio = new InMemoryInscripcionRepository();
        $action = $this->action($repositorio, ReservaPlazaResultado::Reservada);
        $action->execute(new CreateInscripcionCommand(self::ALUMNO, self::CURSO));

        // Then
        $this->expectException(InscripcionDuplicadaException::class);

        // When
        $action->execute(new CreateInscripcionCommand(self::ALUMNO, self::CURSO));
    }

    #[Test]
    public function should_allow_new_inscripcion_when_the_previous_one_was_cancelled(): void
    {
        // Given
        $repositorio = new InMemoryInscripcionRepository();
        $action = $this->action($repositorio, ReservaPlazaResultado::Reservada);
        $action->execute(new CreateInscripcionCommand(self::ALUMNO, self::CURSO));
        $repositorio->todas[0]->cancel();

        // When
        $action->execute(new CreateInscripcionCommand(self::ALUMNO, self::CURSO));

        // Then
        self::assertCount(2, $repositorio->todas);
    }

    private function action(InMemoryInscripcionRepository $repositorio, ReservaPlazaResultado $resultado): CreateInscripcionAction
    {
        $cursos = new class($resultado) implements CursoFacadeInterface {
            public function __construct(private readonly ReservaPlazaResultado $resultado)
            {
            }

            public function reservarPlaza(string $cursoId): ReservaPlazaResultado
            {
                return $this->resultado;
            }

            public function findResumenes(array $cursoIds): array
            {
                return [];
            }
        };

        $transaction = new class implements TransactionInterface {
            public function run(callable $operacion): mixed
            {
                return $operacion();
            }
        };

        return new CreateInscripcionAction($repositorio, $cursos, $transaction);
    }
}

final class InMemoryInscripcionRepository implements InscripcionRepositoryInterface
{
    /** @var list<Inscripcion> */
    public array $todas = [];

    public function save(Inscripcion $inscripcion): void
    {
        $this->todas[] = $inscripcion;
    }

    public function saveAll(array $inscripciones): void
    {
    }

    public function existsActiva(AlumnoId $alumnoId, CursoId $cursoId): bool
    {
        foreach ($this->todas as $inscripcion) {
            if ($inscripcion->isActiva() && $inscripcion->alumnoId()->equals($alumnoId) && $inscripcion->cursoId()->equals($cursoId)) {
                return true;
            }
        }

        return false;
    }

    public function findByAlumno(AlumnoId $alumnoId): array
    {
        return array_values(array_filter($this->todas, static fn (Inscripcion $i): bool => $i->alumnoId()->equals($alumnoId)));
    }

    public function findActivasByCurso(CursoId $cursoId): array
    {
        return array_values(array_filter($this->todas, static fn (Inscripcion $i): bool => $i->isActiva() && $i->cursoId()->equals($cursoId)));
    }
}
