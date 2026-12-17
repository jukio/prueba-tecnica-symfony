<?php

declare(strict_types=1);

namespace App\Curso\Infrastructure\Persistence\Doctrine\Type;

use App\Curso\Domain\ValueObject\PlazasMaximas;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class PlazasMaximasType extends Type
{
    public const string NAME = 'plazas_maximas';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getIntegerTypeDeclarationSQL($column);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?PlazasMaximas
    {
        return null === $value ? null : new PlazasMaximas((int) $value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?int
    {
        return $value instanceof PlazasMaximas ? $value->value() : null;
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
