<?php

declare(strict_types=1);

namespace App\Tests\Unit\Inscripcion;

use App\Inscripcion\Domain\Entity\Inscripcion;
use App\Inscripcion\Domain\Exception\InscripcionYaCanceladaException;
use App\Inscripcion\Domain\ValueObject\AlumnoId;
use App\Inscripcion\Domain\ValueObject\CursoId;
use App\Inscripcion\Domain\ValueObject\EstadoInscripcion;
use App\Inscripcion\Domain\ValueObject\InscripcionId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class InscripcionTest extends TestCase
{
    #[Test]
    public function should_create_inscripcion_active_when_created(): void
    {
        // Given / When
        $inscripcion = $this->inscripcion();

        // Then
        self::assertSame(EstadoInscripcion::Activa, $inscripcion->estado());
        self::assertTrue($inscripcion->isActiva());
    }

    #[Test]
    public function should_cancel_inscripcion_when_it_is_active(): void
    {
        // Given
        $inscripcion = $this->inscripcion();

        // When
        $inscripcion->cancel();

        // Then
        self::assertSame(EstadoInscripcion::Cancelada, $inscripcion->estado());
    }

    #[Test]
    public function should_throw_exception_when_cancelling_an_already_cancelled_inscripcion(): void
    {
        // Given
        $inscripcion = $this->inscripcion();
        $inscripcion->cancel();

        // Then
        $this->expectException(InscripcionYaCanceladaException::class);

        // When
        $inscripcion->cancel();
    }

    private function inscripcion(): Inscripcion
    {
        return Inscripcion::create(InscripcionId::generate(), AlumnoId::generate(), CursoId::generate());
    }
}
