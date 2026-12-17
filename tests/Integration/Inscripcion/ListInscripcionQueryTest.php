<?php

declare(strict_types=1);

namespace App\Tests\Integration\Inscripcion;

use App\Curso\Application\UseCase\Action\Command\CreateCursoCommand;
use App\Curso\Application\UseCase\Action\CreateCursoAction;
use App\Inscripcion\Application\UseCase\Action\Command\CreateInscripcionCommand;
use App\Inscripcion\Application\UseCase\Action\CreateInscripcionAction;
use App\Inscripcion\Application\UseCase\Query\Criteria\ListInscripcionCriteria;
use App\Inscripcion\Application\UseCase\Query\ListInscripcionQuery;
use Doctrine\Bundle\DoctrineBundle\Middleware\BacktraceDebugDataHolder;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ListInscripcionQueryTest extends KernelTestCase
{
    private const string ALUMNO_1 = '3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a02';
    private const string ALUMNO_2 = '3f0c2f0e-6a55-4c0e-9d0b-0d2a6f6f1a03';

    #[Test]
    public function should_run_the_same_number_of_queries_when_alumno_has_more_inscripciones(): void
    {
        // Given un alumno con una inscripción y otro con cinco
        $this->inscribir(self::ALUMNO_1, 1);
        $this->inscribir(self::ALUMNO_2, 5);

        // When se listan las inscripciones de cada uno
        $consultasConUna = $this->contarConsultas(self::ALUMNO_1);
        $consultasConCinco = $this->contarConsultas(self::ALUMNO_2);

        // Then el número de consultas es el mismo
        self::assertSame($consultasConUna, $consultasConCinco);
        self::assertSame(2, $consultasConCinco);
    }

    private function inscribir(string $alumnoId, int $cantidad): void
    {
        $contenedor = self::getContainer();
        for ($i = 0; $i < $cantidad; ++$i) {
            $cursoId = $contenedor->get(CreateCursoAction::class)->execute(
                new CreateCursoCommand('Curso '.$i, new \DateTimeImmutable('2027-03-01'), 5),
            );
            $contenedor->get(EntityManagerInterface::class)->clear();
            $contenedor->get(CreateInscripcionAction::class)->execute(new CreateInscripcionCommand($alumnoId, $cursoId));
            $contenedor->get(EntityManagerInterface::class)->clear();
        }
    }

    private function contarConsultas(string $alumnoId): int
    {
        $contenedor = self::getContainer();
        $contenedor->get(EntityManagerInterface::class)->clear();
        $registro = $contenedor->get('doctrine.debug_data_holder');
        \assert($registro instanceof BacktraceDebugDataHolder);
        $registro->reset();

        $contenedor->get(ListInscripcionQuery::class)->execute(new ListInscripcionCriteria($alumnoId));

        return \count($registro->getData()['default'] ?? []);
    }
}
