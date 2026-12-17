<?php

declare(strict_types=1);

namespace App\Tests\Integration\Curso;

use App\Curso\Application\UseCase\Action\CancelCursoAction;
use App\Curso\Application\UseCase\Action\Command\CancelCursoCommand;
use App\Curso\Application\UseCase\Action\Command\CreateCursoCommand;
use App\Curso\Application\UseCase\Action\CreateCursoAction;
use App\Curso\Application\UseCase\Query\Criteria\GetCursoCriteria;
use App\Curso\Application\UseCase\Query\GetCursoQuery;
use App\Curso\Domain\Event\CursoWasCancelledEvent;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class CancelCursoSeDeshaceSiFallaUnSuscriptorTest extends KernelTestCase
{
    #[Test]
    public function should_keep_curso_open_when_a_subscriber_of_the_cancellation_fails(): void
    {
        // Given un curso abierto y un suscriptor del evento de cancelación que falla
        $contenedor = self::getContainer();
        $cursoId = $contenedor->get(CreateCursoAction::class)->execute(
            new CreateCursoCommand('Cerámica', new \DateTimeImmutable('2027-03-01'), 5),
        );
        $entityManager = $contenedor->get(EntityManagerInterface::class);
        $entityManager->clear();
        $contenedor->get(EventDispatcherInterface::class)->addListener(
            CursoWasCancelledEvent::class,
            static function (): never {
                throw new \RuntimeException('El suscriptor falla.');
            },
            100,
        );

        // When se cancela el curso
        try {
            $contenedor->get(CancelCursoAction::class)->execute(new CancelCursoCommand($cursoId));
            self::fail('La cancelación debería haber fallado.');
        } catch (\RuntimeException) {
        }

        // Then la transacción se deshace y el curso sigue abierto
        $entityManager->clear();
        $curso = $contenedor->get(GetCursoQuery::class)->execute(new GetCursoCriteria($cursoId));
        self::assertSame('abierto', $curso->estado);
    }
}
