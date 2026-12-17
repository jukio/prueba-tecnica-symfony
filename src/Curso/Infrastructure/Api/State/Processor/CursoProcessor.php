<?php

declare(strict_types=1);

namespace App\Curso\Infrastructure\Api\State\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Curso\Application\UseCase\Action\Command\CreateCursoCommand;
use App\Curso\Application\UseCase\Action\CreateCursoAction;
use App\Curso\Application\UseCase\Query\Criteria\GetCursoCriteria;
use App\Curso\Application\UseCase\Query\GetCursoQuery;
use App\Curso\Infrastructure\Api\Resource\CursoResource;

/**
 * @implements ProcessorInterface<CursoResource, CursoResource>
 */
final readonly class CursoProcessor implements ProcessorInterface
{
    public function __construct(
        private CreateCursoAction $createCurso,
        private GetCursoQuery $getCurso,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CursoResource
    {
        \assert($data instanceof CursoResource);

        $id = $this->createCurso->execute(new CreateCursoCommand(
            (string) $data->titulo,
            new \DateTimeImmutable((string) $data->fechaInicio),
            (int) $data->plazasMaximas,
        ));

        return CursoResource::fromDto($this->getCurso->execute(new GetCursoCriteria($id)));
    }
}
