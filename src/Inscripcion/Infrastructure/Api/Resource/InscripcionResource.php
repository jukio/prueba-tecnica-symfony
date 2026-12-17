<?php

declare(strict_types=1);

namespace App\Inscripcion\Infrastructure\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\NotExposed;
use ApiPlatform\Metadata\Post;
use App\Inscripcion\Infrastructure\Api\State\Processor\InscripcionProcessor;
use App\Inscripcion\Infrastructure\Api\State\Provider\InscripcionProvider;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    shortName: 'Inscripcion',
    operations: [
        new Post(
            uriTemplate: '/inscripciones',
            security: "is_granted('ROLE_ALUMNO')",
            normalizationContext: ['groups' => ['inscripcion:created']],
            denormalizationContext: ['groups' => ['inscripcion:write']],
            processor: InscripcionProcessor::class,
        ),
        new GetCollection(
            uriTemplate: '/inscripciones',
            security: "is_granted('ROLE_ALUMNO')",
            paginationEnabled: false,
            normalizationContext: ['groups' => ['inscripcion:read']],
            provider: InscripcionProvider::class,
        ),
        // Solo para que API Platform pueda generar el IRI de una inscripción; no hay GET individual.
        new NotExposed(uriTemplate: '/inscripciones/{id}'),
    ],
)]
final class InscripcionResource
{
    #[ApiProperty(writable: false, identifier: true)]
    #[Groups(['inscripcion:read', 'inscripcion:created'])]
    public ?string $id = null;

    #[ApiProperty(writable: false)]
    #[Groups(['inscripcion:read', 'inscripcion:created'])]
    public ?string $estado = null;

    #[Assert\NotBlank]
    #[Assert\Uuid]
    #[Groups(['inscripcion:write', 'inscripcion:created'])]
    public ?string $cursoId = null;

    #[ApiProperty(writable: false)]
    #[Groups(['inscripcion:read'])]
    public ?CursoDeInscripcionResource $curso = null;
}
