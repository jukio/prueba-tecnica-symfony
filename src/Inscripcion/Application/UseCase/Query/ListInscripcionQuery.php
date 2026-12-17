<?php

declare(strict_types=1);

namespace App\Inscripcion\Application\UseCase\Query;

use App\Curso\Application\Facade\CursoFacadeInterface;
use App\Inscripcion\Application\Dto\CursoDeInscripcionDto;
use App\Inscripcion\Application\Dto\InscripcionConCursoDto;
use App\Inscripcion\Application\UseCase\Query\Criteria\ListInscripcionCriteria;
use App\Inscripcion\Domain\Entity\Inscripcion;
use App\Inscripcion\Domain\Repository\InscripcionRepositoryInterface;
use App\Inscripcion\Domain\ValueObject\AlumnoId;

/**
 * Caso C. Dos consultas siempre: las inscripciones del alumno y los cursos de todas ellas en lote.
 * El número de queries no depende del número de inscripciones.
 */
final readonly class ListInscripcionQuery
{
    public function __construct(
        private InscripcionRepositoryInterface $inscripciones,
        private CursoFacadeInterface $cursos,
    ) {
    }

    /**
     * @return list<InscripcionConCursoDto>
     */
    public function execute(ListInscripcionCriteria $criteria): array
    {
        $inscripciones = $this->inscripciones->findByAlumno(AlumnoId::fromString($criteria->alumnoId));

        $resumenes = $this->cursos->findResumenes(
            array_map(static fn (Inscripcion $i): string => $i->cursoId()->value(), $inscripciones),
        );

        return array_map(static function (Inscripcion $inscripcion) use ($resumenes): InscripcionConCursoDto {
            $resumen = $resumenes[$inscripcion->cursoId()->value()] ?? null;

            return new InscripcionConCursoDto(
                $inscripcion->id()->value(),
                $inscripcion->estado()->value,
                null === $resumen ? null : new CursoDeInscripcionDto($resumen->id, $resumen->titulo, $resumen->fechaInicio),
            );
        }, $inscripciones);
    }
}
