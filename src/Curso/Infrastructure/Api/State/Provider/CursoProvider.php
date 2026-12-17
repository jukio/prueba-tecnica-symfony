<?php

declare(strict_types=1);

namespace App\Curso\Infrastructure\Api\State\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Curso\Application\UseCase\Query\Criteria\GetCursoCriteria;
use App\Curso\Application\UseCase\Query\GetCursoQuery;
use App\Curso\Infrastructure\Api\Resource\CursoResource;

/**
 * @implements ProviderInterface<CursoResource>
 */
final readonly class CursoProvider implements ProviderInterface
{
    public function __construct(private GetCursoQuery $getCurso)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): CursoResource
    {
        return CursoResource::fromDto($this->getCurso->execute(new GetCursoCriteria((string) $uriVariables['id'])));
    }
}
