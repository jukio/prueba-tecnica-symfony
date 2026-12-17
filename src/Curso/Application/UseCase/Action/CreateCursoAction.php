<?php

declare(strict_types=1);

namespace App\Curso\Application\UseCase\Action;

use App\Curso\Application\UseCase\Action\Command\CreateCursoCommand;
use App\Curso\Domain\Entity\Curso;
use App\Curso\Domain\Repository\CursoRepositoryInterface;
use App\Curso\Domain\ValueObject\CursoId;
use App\Curso\Domain\ValueObject\PlazasMaximas;
use App\Curso\Domain\ValueObject\TituloCurso;

final readonly class CreateCursoAction
{
    public function __construct(private CursoRepositoryInterface $cursos)
    {
    }

    /**
     * @return string identificador del curso creado
     */
    public function execute(CreateCursoCommand $command): string
    {
        $curso = Curso::create(
            CursoId::generate(),
            new TituloCurso($command->titulo),
            $command->fechaInicio,
            new PlazasMaximas($command->plazasMaximas),
        );

        $this->cursos->save($curso);

        return $curso->id()->value();
    }
}
