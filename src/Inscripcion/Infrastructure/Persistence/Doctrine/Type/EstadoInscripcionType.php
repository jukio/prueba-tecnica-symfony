<?php

declare(strict_types=1);

namespace App\Inscripcion\Infrastructure\Persistence\Doctrine\Type;

use App\Inscripcion\Domain\ValueObject\EstadoInscripcion;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

final class EstadoInscripcionType extends Type
{
    public const string NAME = 'estado_inscripcion';

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL(['length' => 20]);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?EstadoInscripcion
    {
        return null === $value ? null : EstadoInscripcion::from((string) $value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return $value instanceof EstadoInscripcion ? $value->value : null;
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
