<?php

declare(strict_types=1);

namespace App\Inscripcion\Infrastructure\Persistence\Doctrine\Type;

use App\Inscripcion\Domain\ValueObject\CursoId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\AbstractUuidType;

final class CursoIdType extends AbstractUuidType
{
    public const string NAME = 'inscripcion_curso_id';

    protected function claseId(): string
    {
        return CursoId::class;
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
