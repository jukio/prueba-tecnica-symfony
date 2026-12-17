<?php

declare(strict_types=1);

namespace App\Tests\Integration\Curso;

use App\Curso\Application\UseCase\Action\CancelCursoAction;
use App\Curso\Application\UseCase\Action\Command\CancelCursoCommand;
use App\Curso\Application\UseCase\Action\Command\CreateCursoCommand;
use App\Curso\Application\UseCase\Action\CreateCursoAction;
use App\Inscripcion\Application\UseCase\Action\Command\CreateInscripcionCommand;
use App\Inscripcion\Application\UseCase\Action\CreateInscripcionAction;
use App\Inscripcion\Application\UseCase\Query\Criteria\ListInscripcionCriteria;
use App\Inscripcion\Application\UseCase\Query\ListInscripcionQuery;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class CancelCursoCancelaInscripcionesTest extends KernelTestCase
{
    private const string ALUMNO_1 = '3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a02';
    private const string ALUMNO_2 = '3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a03';

    #[Test]
    public function should_cancel_all_active_inscripciones_when_curso_is_cancelled(): void
    {
        // Given un curso con dos alumnos inscritos
        $contenedor = self::getContainer();
        $entityManager = $contenedor->get(EntityManagerInterface::class);
        $cursoId = $contenedor->get(CreateCursoAction::class)->execute(
            new CreateCursoCommand('Cerámica', new \DateTimeImmutable('2027-03-01'), 5),
        );
        $inscribir = $contenedor->get(CreateInscripcionAction::class);
        // Cada paso simula una petición distinta: el EntityManager arranca limpio.
        $entityManager->clear();
        $inscribir->execute(new CreateInscripcionCommand(self::ALUMNO_1, $cursoId));
        $entityManager->clear();
        $inscribir->execute(new CreateInscripcionCommand(self::ALUMNO_2, $cursoId));
        $entityManager->clear();

        // When
        $contenedor->get(CancelCursoAction::class)->execute(new CancelCursoCommand($cursoId));

        // Then
        $entityManager->clear();
        $listar = $contenedor->get(ListInscripcionQuery::class);
        foreach ([self::ALUMNO_1, self::ALUMNO_2] as $alumno) {
            $inscripciones = $listar->execute(new ListInscripcionCriteria($alumno));
            self::assertCount(1, $inscripciones);
            self::assertSame('cancelada', $inscripciones[0]->estado);
        }
    }
}
