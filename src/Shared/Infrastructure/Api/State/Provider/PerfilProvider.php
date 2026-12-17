<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Api\State\Provider;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Shared\Infrastructure\Api\Resource\PerfilResource;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * @implements ProviderInterface<PerfilResource>
 */
final readonly class PerfilProvider implements ProviderInterface
{
    public function __construct(private Security $security)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?PerfilResource
    {
        $usuario = $this->security->getUser();

        return null === $usuario ? null : new PerfilResource($usuario->getUserIdentifier(), $usuario->getRoles());
    }
}
