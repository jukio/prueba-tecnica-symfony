<?php

declare(strict_types=1);

namespace App\Inscripcion\Infrastructure\Persistence\Doctrine\Type;

use App\Inscripcion\Domain\ValueObject\AlumnoId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\AbstractUuidType;

final class AlumnoIdType extends AbstractUuidType
{
    public const string NAME = 'alumno_id';

    protected function claseId(): string
    {
        return AlumnoId::class;
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
