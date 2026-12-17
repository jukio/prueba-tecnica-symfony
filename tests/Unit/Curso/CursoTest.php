<?php

declare(strict_types=1);

namespace App\Tests\Unit\Curso;

use App\Curso\Domain\Entity\Curso;
use App\Curso\Domain\Event\CursoWasCancelledEvent;
use App\Curso\Domain\Exception\CursoNoAbiertoException;
use App\Curso\Domain\Exception\CursoSinPlazasException;
use App\Curso\Domain\Exception\CursoYaCanceladoException;
use App\Curso\Domain\Exception\PlazasMaximasInvalidasException;
use App\Curso\Domain\Exception\TituloVacioException;
use App\Curso\Domain\ValueObject\CursoId;
use App\Curso\Domain\ValueObject\EstadoCurso;
use App\Curso\Domain\ValueObject\PlazasMaximas;
use App\Curso\Domain\ValueObject\TituloCurso;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CursoTest extends TestCase
{
    #[Test]
    public function should_create_curso_open_and_without_occupied_places_when_data_is_valid(): void
    {
        // Given / When
        $curso = $this->curso(plazas: 3);

        // Then
        self::assertSame(EstadoCurso::Abierto, $curso->estado());
        self::assertSame(3, $curso->plazasLibres());
        self::assertSame(0, $curso->plazasOcupadas());
    }

    #[Test]
    #[DataProvider('titulosVacios')]
    public function should_throw_exception_when_titulo_is_empty(string $titulo): void
    {
        // Given / Then
        $this->expectException(TituloVacioException::class);

        // When
        new TituloCurso($titulo);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function titulosVacios(): iterable
    {
        yield 'cadena vacía' => [''];
        yield 'solo espacios' => ['   '];
    }

    #[Test]
    #[DataProvider('plazasInvalidas')]
    public function should_throw_exception_when_plazas_are_less_than_one(int $plazas): void
    {
        // Given / Then
        $this->expectException(PlazasMaximasInvalidasException::class);

        // When
        new PlazasMaximas($plazas);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function plazasInvalidas(): iterable
    {
        yield 'cero' => [0];
        yield 'negativas' => [-5];
    }

    #[Test]
    public function should_cancel_curso_and_record_event_when_curso_is_open(): void
    {
        // Given
        $curso = $this->curso();

        // When
        $curso->cancel();

        // Then
        self::assertSame(EstadoCurso::Cancelado, $curso->estado());
        $eventos = $curso->pullDomainEvents();
        self::assertCount(1, $eventos);
        self::assertInstanceOf(CursoWasCancelledEvent::class, $eventos[0]);
        self::assertSame($curso->id()->value(), $eventos[0]->cursoId);
        self::assertSame([], $curso->pullDomainEvents());
    }

    #[Test]
    public function should_throw_exception_when_cancelling_an_already_cancelled_curso(): void
    {
        // Given
        $curso = $this->curso();
        $curso->cancel();

        // Then
        $this->expectException(CursoYaCanceladoException::class);

        // When
        $curso->cancel();
    }

    #[Test]
    public function should_occupy_places_when_reserving_until_curso_is_full(): void
    {
        // Given
        $curso = $this->curso(plazas: 2);

        // When
        $curso->reservePlaza();
        $curso->reservePlaza();

        // Then
        self::assertSame(0, $curso->plazasLibres());
        $this->expectException(CursoSinPlazasException::class);
        $curso->reservePlaza();
    }

    #[Test]
    public function should_throw_exception_when_reserving_a_place_in_a_cancelled_curso(): void
    {
        // Given
        $curso = $this->curso();
        $curso->cancel();

        // Then
        $this->expectException(CursoNoAbiertoException::class);

        // When
        $curso->reservePlaza();
    }

    private function curso(int $plazas = 10): Curso
    {
        return Curso::create(
            CursoId::generate(),
            new TituloCurso('Introducción a la cerámica'),
            new \DateTimeImmutable('2027-03-01'),
            new PlazasMaximas($plazas),
        );
    }
}
