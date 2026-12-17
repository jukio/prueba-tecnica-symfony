<?php

declare(strict_types=1);

namespace App\Inscripcion\Infrastructure\Persistence\Doctrine\Type;

use App\Inscripcion\Domain\ValueObject\InscripcionId;
use App\Shared\Infrastructure\Persistence\Doctrine\Type\AbstractUuidType;

final class InscripcionIdType extends AbstractUuidType
{
    public const string NAME = 'inscripcion_id';

    protected function claseId(): string
    {
        return InscripcionId::class;
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
