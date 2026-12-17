<?php

declare(strict_types=1);

namespace App\Curso\Infrastructure\Persistence\Doctrine\Type;

use App\Curso\Domain\ValueObject\CursoId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\AbstractUuidType;

final class CursoIdType extends AbstractUuidType
{
    public const string NAME = 'curso_id';

    protected function claseId(): string
    {
        return CursoId::class;
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
