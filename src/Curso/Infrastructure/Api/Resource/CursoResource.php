<?php

declare(strict_types=1);

namespace App\Curso\Infrastructure\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use App\Curso\Application\Dto\CursoDto;
use App\Curso\Infrastructure\Api\State\Processor\CancelCursoProcessor;
use App\Curso\Infrastructure\Api\State\Processor\CursoProcessor;
use App\Curso\Infrastructure\Api\State\Provider\CursoProvider;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    shortName: 'Curso',
    operations: [
        new Post(
            uriTemplate: '/cursos',
            security: "is_granted('ROLE_GESTOR')",
            processor: CursoProcessor::class,
        ),
        new Get(
            uriTemplate: '/cursos/{id}',
            security: "is_granted('ROLE_GESTOR') or is_granted('ROLE_ALUMNO')",
            provider: CursoProvider::class,
        ),
        new Post(
            uriTemplate: '/cursos/{id}/cancelacion',
            status: 200,
            security: "is_granted('ROLE_GESTOR')",
            read: false,
            deserialize: false,
            validate: false,
            processor: CancelCursoProcessor::class,
            name: 'curso_cancelacion',
        ),
    ],
)]
final class CursoResource
{
    #[ApiProperty(writable: false, identifier: true)]
    public ?string $id = null;

    #[Assert\NotBlank]
    #[Assert\Type('string')]
    #[Assert\Length(max: 255)]
    public ?string $titulo = null;

    #[Assert\NotBlank]
    #[Assert\Date]
    public ?string $fechaInicio = null;

    #[Assert\NotNull]
    #[Assert\Type('int')]
    #[Assert\GreaterThanOrEqual(1)]
    #[Assert\LessThanOrEqual(65535)]
    public ?int $plazasMaximas = null;

    #[ApiProperty(writable: false)]
    public ?int $plazasLibres = null;

    #[ApiProperty(writable: false)]
    public ?string $estado = null;

    public static function fromDto(CursoDto $curso): self
    {
        $resource = new self();
        $resource->id = $curso->id;
        $resource->titulo = $curso->titulo;
        $resource->fechaInicio = $curso->fechaInicio->format('Y-m-d');
        $resource->plazasMaximas = $curso->plazasMaximas;
        $resource->plazasLibres = $curso->plazasLibres;
        $resource->estado = $curso->estado;

        return $resource;
    }
}
