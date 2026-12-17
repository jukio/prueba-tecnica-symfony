<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Api\Resource;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use App\Shared\Infrastructure\Api\State\Provider\PerfilProvider;

#[ApiResource(
    shortName: 'Perfil',
    operations: [
        new Get(uriTemplate: '/perfil', provider: PerfilProvider::class),
    ],
)]
final readonly class PerfilResource
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        public string $id,
        public array $roles,
    ) {
    }
}
