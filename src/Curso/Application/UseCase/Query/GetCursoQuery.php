<?php

declare(strict_types=1);

namespace App\Curso\Application\UseCase\Query;

use App\Curso\Application\Dto\CursoDto;
use App\Curso\Application\UseCase\Query\Criteria\GetCursoCriteria;
use App\Curso\Domain\Exception\CursoNoEncontradoException;
use App\Curso\Domain\Repository\CursoRepositoryInterface;
use App\Curso\Domain\ValueObject\CursoId;

final readonly class GetCursoQuery
{
    public function __construct(private CursoRepositoryInterface $cursos)
    {
    }

    public function execute(GetCursoCriteria $criteria): CursoDto
    {
        $curso = CursoId::isValid($criteria->id) ? $this->cursos->findById(CursoId::fromString($criteria->id)) : null;

        if (null === $curso) {
            throw new CursoNoEncontradoException($criteria->id);
        }

        return new CursoDto(
            $curso->id()->value(),
            $curso->titulo()->value(),
            $curso->fechaInicio(),
            $curso->plazasMaximas()->value(),
            $curso->plazasLibres(),
            $curso->estado()->value,
        );
    }
}
