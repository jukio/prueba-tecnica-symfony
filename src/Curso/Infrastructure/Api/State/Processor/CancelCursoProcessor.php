<?php

declare(strict_types=1);

namespace App\Curso\Infrastructure\Api\State\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Curso\Application\UseCase\Action\CancelCursoAction;
use App\Curso\Application\UseCase\Action\Command\CancelCursoCommand;
use App\Curso\Application\UseCase\Query\Criteria\GetCursoCriteria;
use App\Curso\Application\UseCase\Query\GetCursoQuery;
use App\Curso\Infrastructure\Api\Resource\CursoResource;

/**
 * @implements ProcessorInterface<mixed, CursoResource>
 */
final readonly class CancelCursoProcessor implements ProcessorInterface
{
    public function __construct(
        private CancelCursoAction $cancelCurso,
        private GetCursoQuery $getCurso,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): CursoResource
    {
        $id = (string) $uriVariables['id'];

        $this->cancelCurso->execute(new CancelCursoCommand($id));

        return CursoResource::fromDto($this->getCurso->execute(new GetCursoCriteria($id)));
    }
}
