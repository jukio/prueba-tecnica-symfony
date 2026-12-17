<?php

declare(strict_types=1);

namespace App\Inscripcion\Domain\Repository;

use App\Inscripcion\Domain\Entity\Inscripcion;
use App\Inscripcion\Domain\ValueObject\AlumnoId;
use App\Inscripcion\Domain\ValueObject\CursoId;

interface InscripcionRepositoryInterface
{
    public function save(Inscripcion $inscripcion): void;

    /**
     * Persiste varias inscripciones con un solo flush.
     *
     * @param list<Inscripcion> $inscripciones
     */
    public function saveAll(array $inscripciones): void;

    public function existsActiva(AlumnoId $alumnoId, CursoId $cursoId): bool;

    /**
     * @return list<Inscripcion> activas y canceladas, de la más reciente a la más antigua
     */
    public function findByAlumno(AlumnoId $alumnoId): array;

    /**
     * @return list<Inscripcion>
     */
    public function findActivasByCurso(CursoId $cursoId): array;
}
