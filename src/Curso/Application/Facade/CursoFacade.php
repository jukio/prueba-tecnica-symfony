<?php

declare(strict_types=1);

namespace App\Curso\Application\Facade;

use App\Curso\Domain\Exception\CursoNoAbiertoException;
use App\Curso\Domain\Exception\CursoSinPlazasException;
use App\Curso\Domain\Repository\CursoRepositoryInterface;
use App\Curso\Domain\ValueObject\CursoId;

final readonly class CursoFacade implements CursoFacadeInterface
{
    public function __construct(private CursoRepositoryInterface $cursos)
    {
    }

    public function reservarPlaza(string $cursoId): ReservaPlazaResultado
    {
        $curso = CursoId::isValid($cursoId) ? $this->cursos->findByIdForUpdate(CursoId::fromString($cursoId)) : null;

        if (null === $curso) {
            return ReservaPlazaResultado::CursoNoExiste;
        }

        try {
            $curso->reservePlaza();
        } catch (CursoNoAbiertoException) {
            return ReservaPlazaResultado::CursoNoAbierto;
        } catch (CursoSinPlazasException) {
            return ReservaPlazaResultado::SinPlazas;
        }

        $this->cursos->save($curso);

        return ReservaPlazaResultado::Reservada;
    }

    public function findResumenes(array $cursoIds): array
    {
        $ids = array_map(
            CursoId::fromString(...),
            array_values(array_filter(array_unique($cursoIds), CursoId::isValid(...))),
        );

        $resumenes = [];
        foreach ($this->cursos->findByIds($ids) as $curso) {
            $resumenes[$curso->id()->value()] = new CursoResumen(
                $curso->id()->value(),
                $curso->titulo()->value(),
                $curso->fechaInicio(),
            );
        }

        return $resumenes;
    }
}
