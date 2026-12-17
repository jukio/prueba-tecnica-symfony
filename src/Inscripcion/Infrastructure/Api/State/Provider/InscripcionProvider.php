<?php

declare(strict_types=1);

namespace App\Inscripcion\Infrastructure\Api\State\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Inscripcion\Application\Dto\InscripcionConCursoDto;
use App\Inscripcion\Application\UseCase\Query\Criteria\ListInscripcionCriteria;
use App\Inscripcion\Application\UseCase\Query\ListInscripcionQuery;
use App\Inscripcion\Infrastructure\Api\Resource\CursoDeInscripcionResource;
use App\Inscripcion\Infrastructure\Api\Resource\InscripcionResource;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProviderInterface<InscripcionResource>
 */
final readonly class InscripcionProvider implements ProviderInterface
{
    public function __construct(
        private ListInscripcionQuery $listInscripcion,
        private Security $security,
    ) {
    }

    /**
     * @return list<InscripcionResource>
     */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $alumnoId = $this->security->getUser()?->getUserIdentifier() ?? throw new \LogicException('Usuario no autenticado.');

        return array_map(
            static function (InscripcionConCursoDto $dto): InscripcionResource {
                $resource = new InscripcionResource();
                $resource->id = $dto->id;
                $resource->estado = $dto->estado;
                $resource->curso = null === $dto->curso ? null : new CursoDeInscripcionResource(
                    $dto->curso->id,
                    $dto->curso->titulo,
                    $dto->curso->fechaInicio->format('Y-m-d'),
                );

                return $resource;
            },
            $this->listInscripcion->execute(new ListInscripcionCriteria($alumnoId)),
        );
    }
}
