<?php

declare(strict_types=1);

namespace App\Inscripcion\Infrastructure\Api\State\Processor;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Inscripcion\Application\UseCase\Action\Command\CreateInscripcionCommand;
use App\Inscripcion\Application\UseCase\Action\CreateInscripcionAction;
use App\Inscripcion\Infrastructure\Api\Resource\InscripcionResource;
use App\Inscripcion\Domain\ValueObject\EstadoInscripcion;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProcessorInterface<InscripcionResource, InscripcionResource>
 */
final readonly class InscripcionProcessor implements ProcessorInterface
{
    public function __construct(
        private CreateInscripcionAction $createInscripcion,
        private Security $security,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): InscripcionResource
    {
        \assert($data instanceof InscripcionResource);

        $alumnoId = $this->security->getUser()?->getUserIdentifier() ?? throw new \LogicException('Usuario no autenticado.');

        $data->id = $this->createInscripcion->execute(new CreateInscripcionCommand($alumnoId, (string) $data->cursoId));
        $data->estado = EstadoInscripcion::Activa->value;

        return $data;
    }
}
