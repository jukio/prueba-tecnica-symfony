<?php

declare(strict_types=1);

namespace App\Inscripcion\Domain\Entity;

use App\Inscripcion\Domain\Exception\InscripcionYaCanceladaException;
use App\Inscripcion\Domain\ValueObject\AlumnoId;
use App\Inscripcion\Domain\ValueObject\CursoId;
use App\Inscripcion\Domain\ValueObject\EstadoInscripcion;
use App\Inscripcion\Domain\ValueObject\InscripcionId;

/**
 * Solo guarda el identificador del curso: sus datos pertenecen al BC Curso.
 */
class Inscripcion
{
    private function __construct(
        private readonly InscripcionId $id,
        private readonly AlumnoId $alumnoId,
        private readonly CursoId $cursoId,
        private EstadoInscripcion $estado,
    ) {
    }

    public static function create(InscripcionId $id, AlumnoId $alumnoId, CursoId $cursoId): self
    {
        return new self($id, $alumnoId, $cursoId, EstadoInscripcion::Activa);
    }

    /**
     * @throws InscripcionYaCanceladaException
     */
    public function cancel(): void
    {
        if (!$this->isActiva()) {
            throw new InscripcionYaCanceladaException();
        }

        $this->estado = EstadoInscripcion::Cancelada;
    }

    public function id(): InscripcionId
    {
        return $this->id;
    }

    public function alumnoId(): AlumnoId
    {
        return $this->alumnoId;
    }

    public function cursoId(): CursoId
    {
        return $this->cursoId;
    }

    public function estado(): EstadoInscripcion
    {
        return $this->estado;
    }

    public function isActiva(): bool
    {
        return EstadoInscripcion::Activa === $this->estado;
    }
}
